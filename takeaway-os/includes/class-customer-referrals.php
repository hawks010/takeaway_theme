<?php

defined('ABSPATH') || exit;

/** The shop issues a WooCommerce discount when a referral becomes a paying customer. */
final class TTOS_Customer_Referrals {
    private const TOKEN = '_ttos_referral_token';
    private const REFERRER = '_ttos_referrer_id';
    private const REWARD = '_ttos_referral_reward_id';
    private const RECIPIENT = '_ttos_referral_reward_customer';

    public static function hooks(): void {
        add_filter('woocommerce_get_sections_advanced', array(__CLASS__, 'add_section'));
        add_filter('woocommerce_get_settings_advanced', array(__CLASS__, 'settings'), 10, 2);
        add_action('template_redirect', array(__CLASS__, 'capture'));
        add_action('woocommerce_checkout_create_order', array(__CLASS__, 'attach'));
        add_action('woocommerce_store_api_checkout_update_order_meta', array(__CLASS__, 'attach'));
        add_action('woocommerce_order_status_completed', array(__CLASS__, 'award'));
        add_action('ttos_retry_referral_reward', array(__CLASS__, 'award'));
        add_filter('woocommerce_coupon_is_valid', array(__CLASS__, 'validate_coupon'), 10, 2);
    }

    public static function add_section(array $sections): array {
        $sections['ttos_referrals'] = __('Customer referrals', 'takeaway-os');
        return $sections;
    }

    public static function settings(array $settings, string $section): array {
        if ($section !== 'ttos_referrals') return $settings;
        return array(
            array('type' => 'title', 'id' => 'ttos_customer_referrals', 'title' => __('Customer referrals', 'takeaway-os'),
                'desc' => __('A customer earns one single-use order discount when a friend completes their first paid order through a referral link.', 'takeaway-os')),
            array('type' => 'checkbox', 'id' => 'ttos_referral_enabled', 'title' => __('Enable customer referrals', 'takeaway-os'), 'default' => 'no'),
            array('type' => 'number', 'id' => 'ttos_referral_amount', 'title' => sprintf(__('Discount amount (%s)', 'takeaway-os'), get_woocommerce_currency()),
                'default' => '5', 'custom_attributes' => array('min' => '0.01', 'step' => '0.01')),
            array('type' => 'sectionend', 'id' => 'ttos_customer_referrals'),
        );
    }

    public static function enabled(): bool {
        return function_exists('wc_coupons_enabled') && get_option('ttos_referral_enabled', 'no') === 'yes' && wc_coupons_enabled() && self::amount() > 0;
    }

    public static function amount(): float {
        return max(0, (float) wc_format_decimal(get_option('ttos_referral_amount', '5'), wc_get_price_decimals()));
    }

    public static function visible(int $user_id): bool {
        return self::eligible_customer($user_id) && (self::enabled() || (bool) get_user_meta($user_id, self::TOKEN, true));
    }

    public static function share_url(int $user_id): string {
        if (!self::enabled() || !self::eligible_customer($user_id)) return '';
        $token = (string) get_user_meta($user_id, self::TOKEN, true);
        if ($token === '') {
            $lock = 'customer-referral-token-' . $user_id;
            if (!TTOS_Lock::acquire($lock)) return '';
            try {
                $token = (string) get_user_meta($user_id, self::TOKEN, true);
                if ($token === '') {
                    $token = bin2hex(random_bytes(16));
                    if (!add_user_meta($user_id, self::TOKEN, $token, true)) return '';
                }
            } finally {
                TTOS_Lock::release($lock);
            }
        }
        return add_query_arg('tt_ref', $token, home_url('/'));
    }

    private static function eligible_customer(int $user_id): bool {
        $user = $user_id ? get_userdata($user_id) : false;
        return $user && in_array('customer', $user->roles, true) && !user_can($user, 'manage_woocommerce');
    }

    public static function capture(): void {
        $token = $_GET['tt_ref'] ?? '';
        if (!is_string($token) || !preg_match('/\A[a-f0-9]{32}\z/D', $token) || !self::enabled() || !WC()->session) return;
        $owners = get_users(array('meta_key' => self::TOKEN, 'meta_value' => $token, 'number' => 1, 'fields' => 'ID'));
        $owner = (int) ($owners[0] ?? 0);
        if (!$owner || $owner === get_current_user_id() || !self::eligible_customer($owner)) return;
        if (!WC()->session->get(self::REFERRER)) {
            WC()->session->set_customer_session_cookie(true);
            WC()->session->set(self::REFERRER, $owner);
        }
        nocache_headers();
        wp_safe_redirect(remove_query_arg('tt_ref'));
        exit;
    }

    public static function attach(WC_Order $order): void {
        if (!self::enabled() || !WC()->session || $order->get_meta(self::REFERRER)) return;
        $owner = (int) WC()->session->get(self::REFERRER);
        $buyer = (int) $order->get_customer_id();
        if ($owner && $owner !== $buyer && self::eligible_customer($owner) && self::eligible_customer($buyer)) {
            $order->update_meta_data(self::REFERRER, $owner);
        }
    }

    public static function award(int $order_id): void {
        if (!self::enabled()) return;
        $order = wc_get_order($order_id);
        if (!$order || !$order->has_status('completed') || !$order->get_date_paid()
            || (float) $order->get_total() <= (float) $order->get_total_refunded()) return;
        $owner = (int) $order->get_meta(self::REFERRER);
        $buyer = (int) $order->get_customer_id();
        if ($owner === $buyer || !self::eligible_customer($owner) || !self::eligible_customer($buyer)) return;
        $owner_email = (string) get_userdata($owner)->user_email;
        if (strcasecmp($owner_email, $order->get_billing_email()) === 0) return;
        $lock = 'customer-referral-reward-' . $buyer;
        if (!TTOS_Lock::acquire($lock)) {
            if (function_exists('as_schedule_single_action')) as_schedule_single_action(time() + MINUTE_IN_SECONDS, 'ttos_retry_referral_reward', array($order_id), 'takeaway-os', true);
            return;
        }
        try {
            $code = 'refer-' . substr(hash_hmac('sha256', get_current_blog_id() . '|' . $buyer, wp_salt('auth')), 0, 24);
            if (get_user_meta($buyer, self::REWARD, true) || wc_get_coupon_id_by_code($code)) return;
            $prior = wc_get_orders(array(
                'customer' => array($buyer, get_userdata($buyer)->user_email, $order->get_billing_email()),
                'date_paid' => '<' . $order->get_date_paid()->getTimestamp(),
                'type' => 'shop_order', 'limit' => 1, 'return' => 'ids',
            ));
            if ($prior) return;
            $coupon = new WC_Coupon();
            $coupon->set_code($code);
            $coupon->set_description(__('Customer referral reward', 'takeaway-os'));
            $coupon->set_discount_type('fixed_cart');
            $coupon->set_amount(self::amount());
            $coupon->set_usage_limit(1);
            $coupon->set_individual_use(true);
            $coupon->update_meta_data(self::RECIPIENT, $owner);
            $coupon_id = $coupon->save();
            if ($coupon_id) update_user_meta($buyer, self::REWARD, $coupon_id);
        } catch (Exception $error) {
            wc_get_logger()->error($error->getMessage(), array('source' => 'ttos-referrals'));
        } finally {
            TTOS_Lock::release($lock);
        }
    }

    public static function validate_coupon(bool $valid, WC_Coupon $coupon): bool {
        $recipient = (int) $coupon->get_meta(self::RECIPIENT);
        return $valid && (!$recipient || $recipient === get_current_user_id());
    }

    public static function rewards(int $user_id): array {
        $ids = get_posts(array(
            'post_type' => 'shop_coupon', 'post_status' => 'publish', 'posts_per_page' => -1,
            'fields' => 'ids', 'meta_key' => self::RECIPIENT, 'meta_value' => $user_id,
        ));
        $rewards = array();
        foreach ($ids as $id) {
            $coupon = new WC_Coupon($id);
            if ($coupon->get_usage_count() < $coupon->get_usage_limit()
                && (!$coupon->get_date_expires() || $coupon->get_date_expires()->getTimestamp() >= time())) {
                $rewards[] = array('code' => $coupon->get_code(), 'amount' => $coupon->get_amount());
            }
        }
        return $rewards;
    }
}
