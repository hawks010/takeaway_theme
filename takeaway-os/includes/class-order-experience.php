<?php

defined('ABSPATH') || exit;

/** Optional checkout fees and private order feedback share WooCommerce's own session and order data. */
final class TTOS_Order_Experience {
    private const TIP = 'ttos_order_tip';
    private const FEEDBACK = '_ttos_customer_feedback';

    public static function hooks(): void {
        add_action('woocommerce_checkout_after_customer_details', array(__CLASS__, 'tip_field'), 25);
        add_action('woocommerce_checkout_update_order_review', array(__CLASS__, 'update_tip'));
        add_action('woocommerce_before_checkout_process', array(__CLASS__, 'check_submitted_tip'));
        add_action('woocommerce_cart_calculate_fees', array(__CLASS__, 'apply_tip'), 25);
        add_action('woocommerce_checkout_create_order_fee_item', array(__CLASS__, 'mark_tip_line'), 10, 4);
        add_action('woocommerce_checkout_order_processed', array(__CLASS__, 'clear_tip'));
        add_action('woocommerce_cart_emptied', array(__CLASS__, 'clear_tip'));
        add_action('admin_post_ttos_order_feedback', array(__CLASS__, 'save_feedback'));
        add_action('admin_post_nopriv_ttos_order_feedback', array(__CLASS__, 'save_feedback'));
    }

    public static function tip_amount($value): int {
        return TTOS_Settings::get('trading', 'tips_enabled') === '1'
            && is_scalar($value) && in_array((string) $value, array('1','2','3'), true) ? (int) $value : 0;
    }

    public static function tip_field(): void {
        if (TTOS_Settings::get('trading', 'tips_enabled') !== '1' || !WC()->session) {
            return;
        }
        $selected = self::tip_amount(WC()->session->get(self::TIP));
        echo '<fieldset class="tt-order-tip" data-order-tip><legend>' . esc_html__('Tip the team', 'takeaway-os') . '</legend><div class="tt-order-choices">';
        foreach (array(0, 1, 2, 3) as $amount) {
            $label = $amount ? wp_strip_all_tags(wc_price($amount)) : __('No tip', 'takeaway-os');
            echo '<label><input type="radio" name="' . self::TIP . '" value="' . (int) $amount . '" ' . checked($selected, $amount, false)
                . '><span>' . esc_html(html_entity_decode($label, ENT_QUOTES, 'UTF-8')) . '</span></label>';
        }
        echo '</div>';
        $policy = trim((string) TTOS_Settings::get('trading', 'tips_policy'));
        echo '<p class="tt-order-tip-policy">' . esc_html($policy !== '' ? $policy : __('All tips go to the team who made and delivered your order.', 'takeaway-os')) . '</p>';
        echo '</fieldset>';
    }

    /** Tips are staff money, not sales: tag the order line so reports can keep them apart. */
    public static function mark_tip_line($item, $fee_key, $fee, $order): void {
        if (($fee->id ?? '') === 'tip' || ($fee->name ?? '') === __('Tip', 'takeaway-os')) $item->add_meta_data('_ttos_tip', '1', true);
    }

    public static function is_tip($fee_item): bool {
        return $fee_item->get_meta('_ttos_tip') === '1' || $fee_item->get_name() === __('Tip', 'takeaway-os') || $fee_item->get_name() === 'Tip';
    }

    public static function update_tip(string $serialized): void {
        parse_str($serialized, $details);
        if (WC()->session && array_key_exists(self::TIP, $details)) {
            WC()->session->set(self::TIP, self::tip_amount($details[self::TIP]));
        }
    }

    public static function check_submitted_tip(): void {
        if (!WC()->session || !WC()->cart) {
            return;
        }
        $value = self::tip_amount(wp_unslash($_POST[self::TIP] ?? '0'));
        if ((int) WC()->session->get(self::TIP) !== $value) {
            WC()->session->set(self::TIP, $value);
            WC()->cart->calculate_totals();
        }
    }

    public static function apply_tip($cart): void {
        $value = WC()->session ? self::tip_amount(WC()->session->get(self::TIP)) : 0;
        if ($value > 0 && !$cart->is_empty()) {
            $cart->add_fee(__('Tip', 'takeaway-os'), $value, false);
        }
    }

    public static function clear_tip(): void {
        if (WC()->session) {
            WC()->session->set(self::TIP, 0);
        }
    }

    public static function feedback($order): string {
        if (!$order instanceof WC_Order || !$order->has_status('completed')) {
            return '';
        }
        if ($order->get_meta(self::FEEDBACK)) {
            return '<p id="order-feedback">' . esc_html__('Thanks for sharing your feedback.', 'takeaway-os') . '</p>';
        }
        $key = $order->get_customer_id() ? '' : $order->get_order_key();
        $id = $order->get_id();
        return '<section id="order-feedback" class="tt-order-feedback"><details><summary>' . esc_html__('How was your order?', 'takeaway-os') . '</summary>'
            . '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">'
            . wp_nonce_field('ttos_order_feedback_' . $id, '_wpnonce', false, false)
            . '<input type="hidden" name="action" value="ttos_order_feedback"><input type="hidden" name="order" value="' . esc_attr((string) $id) . '">'
            . '<input type="hidden" name="key" value="' . esc_attr($key) . '">'
            . '<label>' . esc_html__('Rating', 'takeaway-os') . '<select name="score" required>'
            . '<option value="">' . esc_html__('Choose a rating', 'takeaway-os') . '</option>'
            . '<option value="5">' . esc_html__('5 out of 5', 'takeaway-os') . '</option>'
            . '<option value="4">' . esc_html__('4 out of 5', 'takeaway-os') . '</option>'
            . '<option value="3">' . esc_html__('3 out of 5', 'takeaway-os') . '</option>'
            . '<option value="2">' . esc_html__('2 out of 5', 'takeaway-os') . '</option>'
            . '<option value="1">' . esc_html__('1 out of 5', 'takeaway-os') . '</option></select></label>'
            . '<label>' . esc_html__('Anything you’d like us to know? (optional)', 'takeaway-os') . '<textarea name="comment" maxlength="1000" rows="3"></textarea></label>'
            . '<button class="ttos-order-btn" type="submit">' . esc_html__('Send private feedback', 'takeaway-os') . '</button></form></details></section>';
    }

    public static function save_feedback(): void {
        $id = isset($_POST['order']) && is_string($_POST['order']) ? absint($_POST['order']) : 0;
        $order = $id ? wc_get_order($id) : null;
        $key = isset($_POST['key']) && is_string($_POST['key']) ? wp_unslash($_POST['key']) : '';
        $nonce = isset($_POST['_wpnonce']) && is_string($_POST['_wpnonce']) ? wp_unslash($_POST['_wpnonce']) : '';
        $guest = $order instanceof WC_Order && !$order->get_customer_id() && $key !== '' && hash_equals($order->get_order_key(), $key);
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$order instanceof WC_Order || !$order->has_status('completed')
            || !wp_verify_nonce($nonce, 'ttos_order_feedback_' . $id)
            || (!$guest && !TTOS_WooCommerce::customer_owns_order($order))) {
            wp_die(esc_html__('Feedback is available from the completed order’s tracking link.', 'takeaway-os'), '', array('response' => 403));
        }
        $score = $_POST['score'] ?? '';
        $comment = isset($_POST['comment']) && is_string($_POST['comment']) ? sanitize_textarea_field(wp_unslash($_POST['comment'])) : '';
        if (!in_array($score, array('1','2','3','4','5'), true) || mb_strlen($comment) > 1000) {
            wp_die(esc_html__('Choose a rating from 1 to 5 and keep comments under 1,000 characters.', 'takeaway-os'), '', array('response' => 400));
        }
        $lock = 'order-feedback-' . $id;
        if (!TTOS_Lock::acquire($lock, 2)) {
            wp_die(esc_html__('Feedback is being processed. Refresh the order and try again.', 'takeaway-os'), '', array('response' => 409));
        }
        try {
            $order->read_meta_data(true);
            if (!$order->get_meta(self::FEEDBACK)) {
                $order->update_meta_data(self::FEEDBACK, array('score' => (int) $score, 'comment' => $comment));
                $order->save_meta_data();
                $order->add_order_note(sprintf(__('Customer feedback: %d out of 5', 'takeaway-os'), (int) $score)
                    . ($comment !== '' ? "\n" . $comment : ''));
            }
        } finally {
            TTOS_Lock::release($lock);
        }
        wp_safe_redirect(TTOS_WooCommerce::order_tracking_url($order) . '#order-feedback');
        exit;
    }
}
