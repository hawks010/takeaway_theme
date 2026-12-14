<?php

defined('ABSPATH') || exit;

/**
 * Production feature layer for Takeaway OS.
 *
 * This class keeps the paid/optional modules out of the core setup wizard while
 * still making each feature testable in a normal WordPress/WooCommerce install.
 */
final class TTOS_Features {
    private const DELIVERY_QUOTE = 'ttos_reviewed_delivery_quote';

    public const MEAL_PARTS = array('main', 'side', 'drink');
    public static function hooks(): void {
        add_filter('woocommerce_coupon_is_valid', array(__CLASS__, 'valid_promotion'), 20, 2);
        add_action('admin_menu', array(__CLASS__, 'menu'), 20);
        add_action('admin_init', array(__CLASS__, 'handle_posts'));
        add_action('admin_post_ttos_export_orders_csv', array(__CLASS__, 'export_orders_csv'));
        add_action('admin_post_ttos_export_customers_csv', array(__CLASS__, 'export_customers_csv'));
        add_filter('cron_schedules', array(__CLASS__, 'cron_schedules'));
        add_action('ttos_retry_integrations', array(__CLASS__, 'retry_queue_handler'));
        if (!wp_next_scheduled('ttos_retry_integrations')) {
            wp_schedule_event(time() + 300, 'ttos_every_five_minutes', 'ttos_retry_integrations');
        }

        add_shortcode('takeaway_meal_deals', array(__CLASS__, 'shortcode_meal_deals'));
        add_shortcode('takeaway_home_blocks', array(__CLASS__, 'shortcode_home_blocks'));
        add_action('woocommerce_checkout_after_customer_details', array(__CLASS__, 'sms_field'), 26);
        add_action('woocommerce_checkout_create_order', array(__CLASS__, 'save_sms_preference'));
        add_shortcode('takeaway_rewards', array(__CLASS__, 'shortcode_rewards'));

        add_filter('woocommerce_add_to_cart_validation', array(__CLASS__, 'validate_meal_deal_add_to_cart'), 20, 6);
        add_filter('woocommerce_add_cart_item_data', array(__CLASS__, 'add_meal_deal_cart_item_data'), 20, 4);
        add_filter('woocommerce_store_api_add_to_cart_data', array(__CLASS__, 'store_api_meal_deal_data'), 20, 2);
        add_filter('woocommerce_get_item_data', array(__CLASS__, 'display_meal_deal_cart_item_data'), 15, 2);
        add_action('woocommerce_checkout_create_order_line_item', array(__CLASS__, 'save_meal_deal_order_item_meta'), 20, 4);

        add_action('woocommerce_new_order', array(__CLASS__, 'order_created_integrations'), 20, 2);
        add_action('woocommerce_order_status_changed', array(__CLASS__, 'order_status_integrations'), 20, 4);
        add_action('ttos_kitchen_status_changed', array(__CLASS__, 'order_status_integrations'), 20, 4);
        add_action('woocommerce_order_status_completed', array(__CLASS__, 'award_rewards'), 20, 1);
        add_action('woocommerce_cart_calculate_fees', array(__CLASS__, 'apply_advanced_zone_fee'), 30);
        add_filter('woocommerce_package_rates', array(__CLASS__, 'zone_replaces_shipping_rates'), 20, 2);
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_delivery_review'), 30);
        add_action('woocommerce_checkout_before_order_review', array(__CLASS__, 'delivery_review_status'));
        add_filter('woocommerce_update_order_review_fragments', array(__CLASS__, 'remember_delivery_quote'), 20);
        add_action('woocommerce_cart_calculate_fees', array(__CLASS__, 'redeem_points'), 40);
        add_action('woocommerce_checkout_update_order_review', array(__CLASS__, 'read_points_choice'));
        add_action('woocommerce_review_order_before_payment', array(__CLASS__, 'points_control'));
        add_action('woocommerce_checkout_order_processed', array(__CLASS__, 'spend_points'), 20, 1);
        add_action('woocommerce_cart_totals_after_order_total', array(__CLASS__, 'earn_line'));
        add_action('woocommerce_review_order_after_order_total', array(__CLASS__, 'earn_line'));
        add_action('woocommerce_after_checkout_validation', array(__CLASS__, 'validate_advanced_zone_checkout'), 20, 2);

        add_action('init', array(__CLASS__, 'account_endpoint'));
        add_action('woocommerce_account_takeaway-rewards_endpoint', array(__CLASS__, 'account_rewards_endpoint'));
    }

    public static function menu(): void {
        add_submenu_page('takeaway-os', 'Feature Builder', 'Feature Builder', 'ttos_modules', 'takeaway-os-features', array(__CLASS__, 'page_features'));
    }

    public static function defaults(): array {
        return array(
            'loyalty' => array(
                'points_per_pound' => '1',
                'redeem_rate_pence' => '1',
                'stamp_target' => '5',
                'reward_coupon_amount' => '5.00',
            ),
            'sms' => array(
                'provider' => 'twilio',
                'twilio_sid' => '',
                'twilio_token' => '',
                'twilio_from' => '',
                'test_phone' => '',
                'send_on_accepted' => '1',
                'send_on_ready' => '1',
                'send_on_out' => '1',
                'send_on_cancelled' => '0',
                'accepted_template' => 'Your order #{order_id} has been accepted. Estimated total: {total}.',
                'ready_template' => 'Your order #{order_id} is ready. Thank you for ordering direct.',
                'out_template' => 'Your order #{order_id} is out for delivery.',
                'cancelled_template' => 'Sorry, order #{order_id} could not be accepted. Please contact us for help.',
            ),
            'printer' => array(
                'profile' => 'generic_webhook',
                'endpoint' => '',
                'api_key' => '',
                'send_on_new_order' => '1',
                'send_on_status_change' => '0',
                'timeout' => '15',
                'max_retries' => '3',
                'retry_delay' => '5',
                'ticket_format' => 'kitchen_ticket',
            ),
            'epos' => array(
                'profile' => 'generic_webhook',
                'endpoint' => '',
                'api_key' => '',
                'send_on_new_order' => '1',
                'send_on_status_change' => '1',
                'timeout' => '15',
                'max_retries' => '3',
                'retry_delay' => '5',
                'status_map' => "processing=processing\nttos-accepted=accepted\nttos-prepping=preparing\nttos-ready=ready\nttos-out=out_for_delivery\ncompleted=completed\ncancelled=cancelled",
            ),
            'accounting' => array(
                'vat_rate' => '20',
                'daily_email' => get_option('admin_email'),
            ),
            'advanced_zones' => array(
                'rules' => "Local|MK18|1.50|12.00|30.00\nNearby|MK17,OX27|3.00|18.00|45.00",
            ),
            'content' => array(
                'hero_eyebrow' => 'Order direct',
                'hero_title' => 'Fresh food, straight from us.',
                'hero_text' => 'Skip the middleman. Order collection or delivery direct from the restaurant.',
                'offer_title' => 'Free delivery on your first order',
                'offer_text' => 'Available on selected postcodes and order values.',
                'cta_label' => 'Order now',
                'cta_url' => '/menu/',
            ),
        );
    }

    public static function get(string $section = '', $key = null) {
        $settings = wp_parse_args(get_option('ttos_feature_settings', array()), self::defaults());
        foreach (self::defaults() as $default_key => $default_value) {
            $settings[$default_key] = wp_parse_args($settings[$default_key] ?? array(), $default_value);
        }
        if ($section === '') return $settings;
        if ($key === null) return $settings[$section] ?? array();
        return $settings[$section][$key] ?? null;
    }

    public static function update_section(string $section, array $values): void {
        $settings = self::get();
        $settings[$section] = wp_parse_args($values, self::defaults()[$section] ?? array());
        update_option('ttos_feature_settings', $settings, false);
    }

    /** Only constrain codes created by the scheduled offer form. */
    public static function valid_promotion($valid, $coupon): bool {
        if (!$valid) return false;
        $rule = $coupon->get_meta('_ttos_promotion');
        if ($rule === '' || $rule === null) return true;
        $now = time();
        if (!is_array($rule) || !TTOS_Feature_Registry::enabled('promo_engine') || !empty($rule['paused'])
            || empty($rule['start']) || $now < $rule['start'] || $now >= ($rule['end'] ?? 0)) return false;
        if (empty($rule['first'])) return true;
        $user = wp_get_current_user();
        if (!$user->ID || !$user->user_email) return false;
        // Include guest purchases made with the same account email.
        foreach (array($user->ID, $user->user_email) as $customer) {
            if (wc_get_orders(array('customer' => $customer, 'limit' => 1, 'return' => 'ids',
                'status' => array('processing', 'completed', 'on-hold', 'refunded')))) return false;
        }
        return true;
    }

    public static function handle_posts(): void {
        if (!is_admin() || empty($_POST['ttos_action'])) return;
        $action = is_string($_POST['ttos_action']) ? sanitize_key(wp_unslash($_POST['ttos_action'])) : '';
        if (strpos($action, 'feature_') !== 0) return;
        $deal_action = in_array($action, array('feature_save_deal', 'feature_delete_deal'), true);
        if ($deal_action && !TTOS_Feature_Registry::enabled('meal_deals')) wp_die('Meal deals are switched off.', '', array('response' => 403));
        if (!current_user_can('ttos_modules') && !($action === 'feature_save_deal' && current_user_can('ttos_manage_menu')
            && TTOS_Feature_Registry::enabled('meal_deals'))) return;
        check_admin_referer('ttos_' . $action);

        if ($action === 'feature_save_settings') {
            $raw = wp_unslash($_POST['feature_settings'] ?? array());
            $owners = array('loyalty' => 'loyalty', 'sms' => 'sms_updates', 'printer' => 'printer',
                'epos' => 'epos_connector', 'accounting' => 'accounting', 'advanced_zones' => 'advanced_zones', 'content' => 'content_manager');
            if (!is_array($raw) || count($raw) !== 1) wp_die('Reload this screen before saving.');
            $section = array_key_first($raw);
            $enabled = isset($owners[$section]) && TTOS_Feature_Registry::enabled($owners[$section]);
            if ($section === 'loyalty' && TTOS_Feature_Registry::enabled('stamp_cards')) $enabled = true;
            if (!$enabled || !is_array($raw[$section])) wp_die('This feature is unavailable.', '', array('response' => 403));
            $clean = self::sanitize_feature_section($section, $raw[$section]);
            if ($section === 'loyalty') {
                $points = array('points_per_pound', 'redeem_rate_pence');
                $stamps = array('stamp_target', 'reward_coupon_amount');
                $fields = ($_GET['tool'] ?? '') === 'stamp_cards' ? $stamps : $points;
                if (!TTOS_Feature_Registry::enabled($fields === $stamps ? 'stamp_cards' : 'loyalty')) wp_die('Rewards are disabled.');
                $clean = array_replace(self::get('loyalty'), array_intersect_key($clean, array_flip($fields)));
            }
            self::update_section($section, $clean);
            self::redirect('feature-settings-saved');
        }

        if ($deal_action) {
            $menu = ($_POST['ttos_deal_return'] ?? '') === 'menu' || !current_user_can('ttos_modules');
            $deal_id = is_string($_POST['deal_id'] ?? null) ? sanitize_text_field(wp_unslash($_POST['deal_id'])) : '';
            $notice = 'meal-busy';
            if (TTOS_Lock::acquire('meal-deals')) {
                try {
                    if ($action === 'feature_save_deal') {
                        $raw = wp_unslash($_POST['deal'] ?? array());
                        $notice = is_array($raw) && self::save_meal_deal($raw, $deal_id) ? 'meal-saved' : 'meal-invalid';
                    } else {
                        self::delete_meal_deal($deal_id);
                        $notice = 'meal-deleted';
                    }
                } finally {
                    TTOS_Lock::release('meal-deals');
                }
            }
            $url = add_query_arg(array('page' => $menu ? 'takeaway-os-menu' : 'takeaway-os-features', 'ttos_notice' => $notice), admin_url('admin.php'));
            if (in_array($notice, array('meal-invalid', 'meal-busy'), true) && $deal_id !== '') $url = add_query_arg('meal', $deal_id, $url);
            wp_safe_redirect($url . '#meal-deals');
            exit;
        }

        if ($action === 'feature_save_inventory') {
            if (!TTOS_Feature_Registry::enabled('inventory_lite')) wp_die('Inventory is switched off.', '', array('response' => 403));
            self::save_inventory_rows(wp_unslash($_POST['inventory'] ?? array()));
            self::redirect('inventory-saved', 'inventory');
        }

        if ($action === 'feature_send_test_hooks') {
            self::redirect(self::send_test_hooks() ? 'integration-test-accepted' : 'integration-test-failed', 'integrations');
        }

        if ($action === 'feature_send_test_sms') {
            if (!TTOS_Feature_Registry::enabled('sms_updates')) wp_die('SMS is switched off.', '', array('response' => 403));
            self::redirect(self::send_test_sms() ? 'integration-test-accepted' : 'integration-test-failed', 'integrations');
        }

        if ($action === 'feature_retry_integrations') {
            self::process_retry_queue(true);
            self::redirect('integration-queue-retried', 'integrations');
        }

        if ($action === 'feature_clear_integration_log') {
            update_option('ttos_integration_log', array(), false);
            update_option('ttos_integration_queue', array(), false);
            self::redirect('integration-log-cleared', 'integrations');
        }
    }

    private static function sanitize_feature_section(string $section, array $raw): array {
        switch ($section) {
            case 'loyalty':
                return array(
                    'points_per_pound' => self::decimal($raw['points_per_pound'] ?? 1),
                    'redeem_rate_pence' => self::decimal($raw['redeem_rate_pence'] ?? 1),
                    'stamp_target' => (string) max(1, absint($raw['stamp_target'] ?? 5)),
                    'reward_coupon_amount' => self::decimal($raw['reward_coupon_amount'] ?? '5.00'),
                );
            case 'sms':
                return array(
                    'provider' => sanitize_key($raw['provider'] ?? 'twilio'),
                    'twilio_sid' => sanitize_text_field($raw['twilio_sid'] ?? ''),
                    'twilio_token' => sanitize_text_field($raw['twilio_token'] ?? ''),
                    'twilio_from' => sanitize_text_field($raw['twilio_from'] ?? ''),
                    'test_phone' => sanitize_text_field($raw['test_phone'] ?? ''),
                    'send_on_accepted' => !empty($raw['send_on_accepted']) ? '1' : '0',
                    'send_on_ready' => !empty($raw['send_on_ready']) ? '1' : '0',
                    'send_on_out' => !empty($raw['send_on_out']) ? '1' : '0',
                    'send_on_cancelled' => !empty($raw['send_on_cancelled']) ? '1' : '0',
                    'accepted_template' => sanitize_textarea_field($raw['accepted_template'] ?? ''),
                    'ready_template' => sanitize_textarea_field($raw['ready_template'] ?? ''),
                    'out_template' => sanitize_textarea_field($raw['out_template'] ?? ''),
                    'cancelled_template' => sanitize_textarea_field($raw['cancelled_template'] ?? ''),
                );
            case 'printer':
                return array(
                    'profile' => sanitize_key($raw['profile'] ?? 'generic_webhook'),
                    'endpoint' => esc_url_raw($raw['endpoint'] ?? ''),
                    'api_key' => sanitize_text_field($raw['api_key'] ?? ''),
                    'send_on_new_order' => !empty($raw['send_on_new_order']) ? '1' : '0',
                    'send_on_status_change' => !empty($raw['send_on_status_change']) ? '1' : '0',
                    'timeout' => (string) min(60, max(5, absint($raw['timeout'] ?? 15))),
                    'max_retries' => (string) min(10, max(0, absint($raw['max_retries'] ?? 3))),
                    'retry_delay' => (string) min(120, max(1, absint($raw['retry_delay'] ?? 5))),
                    'ticket_format' => sanitize_key($raw['ticket_format'] ?? 'kitchen_ticket'),
                );
            case 'epos':
                return array(
                    'profile' => sanitize_key($raw['profile'] ?? 'generic_webhook'),
                    'endpoint' => esc_url_raw($raw['endpoint'] ?? ''),
                    'api_key' => sanitize_text_field($raw['api_key'] ?? ''),
                    'send_on_new_order' => !empty($raw['send_on_new_order']) ? '1' : '0',
                    'send_on_status_change' => !empty($raw['send_on_status_change']) ? '1' : '0',
                    'timeout' => (string) min(60, max(5, absint($raw['timeout'] ?? 15))),
                    'max_retries' => (string) min(10, max(0, absint($raw['max_retries'] ?? 3))),
                    'retry_delay' => (string) min(120, max(1, absint($raw['retry_delay'] ?? 5))),
                    'status_map' => sanitize_textarea_field($raw['status_map'] ?? ''),
                );
            case 'accounting':
                return array(
                    'vat_rate' => self::decimal($raw['vat_rate'] ?? 20),
                    'daily_email' => sanitize_email($raw['daily_email'] ?? get_option('admin_email')),
                );
            case 'advanced_zones':
                return array('rules' => sanitize_textarea_field($raw['rules'] ?? ''));
            case 'content':
                return array(
                    'hero_eyebrow' => sanitize_text_field($raw['hero_eyebrow'] ?? ''),
                    'hero_title' => sanitize_text_field($raw['hero_title'] ?? ''),
                    'hero_text' => sanitize_textarea_field($raw['hero_text'] ?? ''),
                    'offer_title' => sanitize_text_field($raw['offer_title'] ?? ''),
                    'offer_text' => sanitize_textarea_field($raw['offer_text'] ?? ''),
                    'cta_label' => sanitize_text_field($raw['cta_label'] ?? ''),
                    'cta_url' => esc_url_raw($raw['cta_url'] ?? ''),
                );
        }
        return array_map('sanitize_text_field', $raw);
    }

    private static function redirect(string $notice, string $anchor = ''): void {
        $url = add_query_arg(array('page' => 'takeaway-os-features', 'ttos_notice' => $notice), admin_url('admin.php'));
        if (isset($_GET['tool'])) $url = add_query_arg('tool', sanitize_key(wp_unslash($_GET['tool'])), $url);
        if ($anchor) $url .= '#' . sanitize_key($anchor);
        wp_safe_redirect($url);
        exit;
    }

    public static function page_features(): void {
        $tools = array(
            'meal_deals' => 'meal_deals_panel', 'loyalty' => 'loyalty_panel', 'stamp_cards' => 'loyalty_panel',
            'inventory_lite' => 'inventory_panel', 'advanced_zones' => 'delivery_zones_panel',
            'analytics_pro' => 'analytics_panel', 'crm_pro' => 'crm_panel', 'accounting' => 'accounting_panel',
            'printer' => 'integrations_panel', 'epos_connector' => 'integrations_panel', 'sms_updates' => 'integrations_panel',
        );
        $tool = sanitize_key(wp_unslash($_GET['tool'] ?? ''));
        if (isset($tools[$tool]) && TTOS_Feature_Registry::enabled($tool)) {
            self::shell_start(TTOS_Feature_Registry::get($tool)['label'], '');
            self::{$tools[$tool]}();
        } else {
            self::shell_start('Add-on settings', 'Choose an enabled add-on to configure.');
            foreach ($tools as $key => $callback) {
                if (!TTOS_Feature_Registry::enabled($key)) continue;
                echo '<p><a class="ttos-button" href="' . esc_url(admin_url('admin.php?page=takeaway-os-features&tool=' . $key)) . '">' . esc_html(TTOS_Feature_Registry::get($key)['label']) . '</a></p>';
            }
            self::content_panel();
        }
        self::shell_end();
    }

    private static function shell_start(string $title, string $subtitle = '', array $secondary_nav = array()): void {
        TTOS_Admin_Shell::render_start(array(
            'title' => $title,
            'subtitle' => $subtitle,
            'active' => 'takeaway-os-features',
            'secondary_nav' => $secondary_nav,
            'secondary_nav_label' => 'Sections',
            'secondary_nav_aria_label' => 'Feature Builder sections',
        ));
        $notice = is_string($_GET['ttos_notice'] ?? null) ? sanitize_key(wp_unslash($_GET['ttos_notice'])) : '';
        if ($notice === 'integration-test-failed') {
            echo '<div class="ttos-notice is-error" role="alert">' . esc_html__('The connection did not confirm the test. Check the integration log before retrying.', 'takeaway-os') . '</div>';
        } elseif ($notice === 'integration-test-accepted') {
            echo '<div class="ttos-notice" role="status">' . esc_html__('The connection accepted the test. Confirm it arrived on the receiving device or service.', 'takeaway-os') . '</div>';
        } elseif ($notice !== '' && !in_array($notice, array('meal-saved', 'meal-invalid', 'meal-deleted', 'meal-busy'), true)) {
            echo '<div class="ttos-notice">Saved. Feature systems updated.</div>';
        }
    }

    private static function shell_end(): void { TTOS_Admin_Shell::render_end(); }

    private static function secondary_nav_items(): array {
        return array(
            array('label' => 'Matrix', 'url' => '#matrix', 'active' => false),
            array('label' => 'Meal deals', 'url' => '#meal-deals', 'active' => false),
            array('label' => 'Loyalty', 'url' => '#loyalty', 'active' => false),
            array('label' => 'Inventory', 'url' => '#inventory', 'active' => false),
            array('label' => 'Delivery zones', 'url' => '#delivery-zones', 'active' => false),
            array('label' => 'Analytics', 'url' => '#analytics-pro', 'active' => false),
            array('label' => 'CRM Pro', 'url' => '#crm-pro', 'active' => false),
            array('label' => 'Content', 'url' => '#content-manager', 'active' => false),
            array('label' => 'Integrations', 'url' => '#integrations', 'active' => false),
            array('label' => 'Accounting', 'url' => '#accounting', 'active' => false),
        );
    }

    private static function module_badge(string $slug): string {
        return TTOS_Feature_Registry::enabled($slug) ? '<span class="ttos-good">Enabled</span>' : '<span class="ttos-warn">Locked/off</span>';
    }

    private static function feature_matrix(array $modules): void {
        $items = class_exists('TTOS_Admin') && method_exists('TTOS_Admin', 'module_catalog') ? TTOS_Admin::module_catalog() : array();
        echo '<section id="matrix" class="ttos-card"><h2>Feature matrix</h2><p class="ttos-muted">These are the planned modules turned into testable surfaces. Anything unfinished is marked honestly here and kept out of client roles by default.</p><div class="ttos-feature-matrix">';
        foreach ($items as $slug => $item) {
            echo '<div><strong>' . esc_html($item['name']) . '</strong><p>' . esc_html($item['description']) . '</p><p class="ttos-muted">' . esc_html($item['note']) . '</p><p><span class="ttos-mini">' . esc_html($item['status']) . '</span> ' . self::module_badge($slug) . '</p></div>';
        }
        echo '</div></section>';
    }

    public static function meal_deals_panel(bool $menu = false): void {
        if (!TTOS_WooCommerce::active()) return;
        $deals = self::meal_deals();
        $cats = TTOS_WooCommerce::get_product_categories();
        $editing_id = is_string($_GET['meal'] ?? null) ? sanitize_text_field(wp_unslash($_GET['meal'])) : '';
        $editing = $deals[$editing_id] ?? array();
        $page = $menu ? 'takeaway-os-menu' : 'takeaway-os-features';
        $list_url = add_query_arg('page', $page, admin_url('admin.php'));
        $notices = array(
            'meal-saved' => 'Meal deal saved.',
            'meal-invalid' => 'The deal could not be saved. Enter a name, a valid price and at least one category.',
            'meal-deleted' => 'Meal deal removed.',
            'meal-busy' => 'Someone else is updating meal deals. Try saving again.',
        );
        $notice = is_string($_GET['ttos_notice'] ?? null) ? ($_GET['ttos_notice']) : '';
        echo '<section id="meal-deals" class="ttos-card"><h2>Meal deals ' . self::module_badge('meal_deals') . '</h2>';
        if (isset($notices[$notice])) {
            echo '<p class="ttos-callout" role="status">' . esc_html($notices[$notice]) . '</p>';
        }
        echo '<p>Set the price for the meal, then choose which categories can fill each part. Customers get the choices set on each menu item. Any priced extras are added to the meal price.</p>';
        echo '<form method="post" class="ttos-stack ttos-meal-editor"><h3>' . ($editing ? 'Edit ' . esc_html($editing['name']) : 'Create a meal deal') . '</h3>';
        wp_nonce_field('ttos_feature_save_deal');
        echo '<input type="hidden" name="ttos_action" value="feature_save_deal"><input type="hidden" name="ttos_deal_return" value="' . ($menu ? 'menu' : 'features') . '"><input type="hidden" name="deal_id" value="' . esc_attr($editing['id'] ?? '') . '">';
        echo '<div class="ttos-grid ttos-grid-2">';
        echo '<label>Deal name<input name="deal[name]" value="' . esc_attr($editing['name'] ?? '') . '" placeholder="e.g. Burger meal" required></label>';
        echo '<label>Meal price (£)<input type="number" name="deal[price]" min="0" step="0.01" value="' . esc_attr($editing['price'] ?? '') . '" placeholder="9.99" required></label>';
        self::field('Short description', 'deal[description]', $editing['description'] ?? '');
        self::media_field('Deal image', 'deal[image_id]', (int) ($editing['image_id'] ?? 0), 'Choose deal image');
        echo '</div><p class="ttos-muted">Tick one or more categories per part. Leave a part unticked to skip it.</p><div class="ttos-grid ttos-grid-3">';
        foreach (self::MEAL_PARTS as $part) {
            $field = $part . '_cats';
            $selected = array_map('intval', (array) ($editing[$field] ?? array()));
            echo '<fieldset class="ttos-mini-card"><legend>' . esc_html(ucfirst($part)) . '</legend>';
            foreach ($cats as $cat) {
                $id = (int) $cat->term_id;
                echo '<label class="ttos-check"><input type="checkbox" name="deal[' . esc_attr($field) . '][]" value="' . esc_attr((string) $id) . '"' . checked(in_array($id, $selected, true), true, false) . '> ' . esc_html($cat->name) . '</label>';
            }
            echo '</fieldset>';
        }
        echo '</div><div><label class="ttos-check"><input type="checkbox" name="deal[active]" value="1"' . checked(!$editing || !empty($editing['active']), true, false) . '> Show this meal deal</label>';
        echo '<label class="ttos-check"><input type="checkbox" name="deal[upgrade]" value="1"' . checked(self::meal_can_upgrade($editing), true, false) . '> Offer “Make it a meal” on eligible mains</label>';
        echo '<button class="ttos-button">' . ($editing ? 'Save meal deal' : 'Create meal deal') . '</button>';
        if ($editing) echo ' <a href="' . esc_url($list_url . '#meal-deals') . '">Cancel edit</a>';
        echo '</div></form>';
        if ($deals) echo '<h3>Current deals</h3><div class="ttos-grid ttos-grid-3">';
        foreach ($deals as $deal) {
            $edit_url = add_query_arg('meal', $deal['id'], $list_url) . '#meal-deals';
            echo '<article class="ttos-mini-card"><h3>' . esc_html($deal['name']) . '</h3><p>' . esc_html(self::money($deal['price'])) . ' · ' . (!empty($deal['active']) ? 'Visible' : 'Hidden') . '</p>';
            echo '<div class="ttos-table-actions"><a class="ttos-mini" href="' . esc_url($edit_url) . '" aria-label="' . esc_attr('Edit ' . $deal['name']) . '">Edit</a>';
            if (current_user_can('ttos_modules')) {
                echo '<form method="post">';
                wp_nonce_field('ttos_feature_delete_deal');
                echo '<input type="hidden" name="ttos_action" value="feature_delete_deal"><input type="hidden" name="ttos_deal_return" value="' . ($menu ? 'menu' : 'features') . '"><input type="hidden" name="deal_id" value="' . esc_attr($deal['id']) . '"><button class="ttos-mini ttos-button-dark" aria-label="' . esc_attr('Delete ' . $deal['name']) . '">Delete</button></form>';
            }
            echo '</div></article>';
        }
        if ($deals) echo '</div>';
        echo '</section>';
    }

    private static function loyalty_panel(): void {
        $s = self::get('loyalty');
        $stamps = ($_GET['tool'] ?? '') === 'stamp_cards';
        echo '<section id="loyalty" class="ttos-card"><h2>' . ($stamps ? 'Stamp rewards' : 'Points per order') . '</h2><form method="post">';
        wp_nonce_field('ttos_feature_save_settings');
        echo '<input type="hidden" name="ttos_action" value="feature_save_settings">';

        echo '<div class="ttos-grid ttos-grid-2">';
        if (!$stamps) {
        self::field('Points per £1', 'feature_settings[loyalty][points_per_pound]', $s['points_per_pound'], 'number');
        self::field('Pence value per point', 'feature_settings[loyalty][redeem_rate_pence]', $s['redeem_rate_pence'], 'number');
        } else {
        self::field('Stamps needed', 'feature_settings[loyalty][stamp_target]', $s['stamp_target'], 'number');
        self::field('Reward coupon amount (£)', 'feature_settings[loyalty][reward_coupon_amount]', $s['reward_coupon_amount'], 'number');
        }
        echo '</div><button class="ttos-button">Save rewards</button></form></section>';
    }

    private static function inventory_panel(): void {
        echo '<section id="inventory" class="ttos-card"><h2>Inventory Lite ' . self::module_badge('inventory_lite') . '</h2><p class="ttos-muted">This is availability and limited-count stock, not ingredient-level EPOS stock. Perfect for “wings sold out” and “12 cheesecakes left”.</p>';
        if (!TTOS_WooCommerce::active()) { echo '<p>WooCommerce required.</p></section>'; return; }
        $q = new WP_Query(array('post_type' => 'product', 'posts_per_page' => 60, 'post_status' => array('publish','draft'), 'orderby' => 'title', 'order' => 'ASC'));
        echo '<form method="post"><table class="ttos-table"><thead><tr><th>Item</th><th>Available</th><th>Limited qty</th><th>Hidden</th></tr></thead><tbody>';
        while ($q->have_posts()) { $q->the_post(); $id = get_the_ID();
            $stock = get_post_meta($id, '_stock_status', true); $manage = get_post_meta($id, '_manage_stock', true); $qty = $manage === 'yes' ? get_post_meta($id, '_stock', true) : '';
            echo '<tr><td><strong>' . esc_html(get_the_title()) . '</strong><input type="hidden" name="inventory[' . esc_attr((string) $id) . '][id]" value="' . esc_attr((string) $id) . '"></td><td><input type="checkbox" name="inventory[' . esc_attr((string) $id) . '][available]" value="1" ' . checked($stock !== 'outofstock', true, false) . '></td><td><input type="number" name="inventory[' . esc_attr((string) $id) . '][qty]" value="' . esc_attr((string) $qty) . '" placeholder="blank = unlimited"></td><td><input type="checkbox" name="inventory[' . esc_attr((string) $id) . '][hidden]" value="1" ' . checked(get_post_status($id) === 'draft', true, false) . '></td></tr>';
        }
        wp_reset_postdata();
        echo '</tbody></table>';
        wp_nonce_field('ttos_feature_save_inventory');
        echo '<input type="hidden" name="ttos_action" value="feature_save_inventory"><button class="ttos-button">Save inventory changes</button></form></section>';
    }

    private static function delivery_zones_panel(): void {
        $s = self::get('advanced_zones');
        echo '<section id="delivery-zones" class="ttos-card"><h2>Advanced delivery zones ' . self::module_badge('advanced_zones') . '</h2><p class="ttos-muted">One rule per line: <code>Name|postcode prefixes|fee|min order|free over</code>. Example: <code>Local|MK18|1.50|12.00|30.00</code></p><form method="post">';
        echo '<p class="ttos-muted">These optional non-taxable fees are added to native WooCommerce shipping, not used instead of it. Minimum and free-delivery thresholds use the item subtotal before discounts and tax. For native-only pricing, leave this module off and configure Shipping in WooCommerce. Collection preference does not select Local pickup automatically.</p>';
        wp_nonce_field('ttos_feature_save_settings');
        echo '<input type="hidden" name="ttos_action" value="feature_save_settings">';

        echo '<label>Zone rules<textarea name="feature_settings[advanced_zones][rules]" rows="7">' . esc_textarea($s['rules']) . '</textarea></label><button class="ttos-button">Save zone rules</button></form></section>';
    }

    private static function analytics_panel(): void {
        $stats = self::analytics_snapshot();
        echo '<section id="analytics-pro" class="ttos-card"><h2>Analytics Pro ' . self::module_badge('analytics_pro') . '</h2><div class="ttos-grid ttos-grid-4">';
        self::metric('30-day orders', $stats['orders']); self::metric('30-day revenue', self::money($stats['revenue'])); self::metric('Average order', self::money($stats['aov'])); self::metric('Busiest hour', $stats['busy_hour']);
        echo '</div><div class="ttos-grid ttos-grid-2"><div><h3>Top items</h3><ol class="ttos-list">';
        foreach ($stats['top_items'] as $name => $qty) echo '<li><span>' . esc_html($name) . '</span><strong>' . esc_html((string) $qty) . '</strong></li>';
        if (!$stats['top_items']) echo '<li>No order data yet.</li>';
        echo '</ol></div><div><h3>Order statuses</h3><ol class="ttos-list">';
        foreach ($stats['statuses'] as $name => $qty) echo '<li><span>' . esc_html($name) . '</span><strong>' . esc_html((string) $qty) . '</strong></li>';
        echo '</ol></div></div></section>';
    }

    private static function crm_panel(): void {
        $customers = self::customer_snapshot();
        echo '<section id="crm-pro" class="ttos-card"><h2>Customer CRM Pro ' . self::module_badge('crm_pro') . '</h2><p class="ttos-muted">Top spenders, last-order dates and dormant customers from WooCommerce order history.</p><p><a class="ttos-button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=ttos_export_customers_csv'), 'ttos_export_customers_csv')) . '">Export customers CSV</a></p><table class="ttos-table"><thead><tr><th>Customer</th><th>Email</th><th>Orders</th><th>LTV</th><th>Last order</th><th>Status</th></tr></thead><tbody>';
        foreach ($customers as $email => $c) {
            echo '<tr><td>' . esc_html($c['name']) . '</td><td>' . esc_html($email) . '</td><td>' . esc_html((string) $c['orders']) . '</td><td>' . esc_html(self::money($c['total'])) . '</td><td>' . esc_html($c['last']) . '</td><td>' . ($c['dormant'] ? '<span class="ttos-warn">Dormant</span>' : '<span class="ttos-good">Active</span>') . '</td></tr>';
        }
        if (!$customers) echo '<tr><td colspan="6">No customers yet.</td></tr>';
        echo '</tbody></table></section>';
    }

    private static function content_panel(): void {
        $s = self::get('content');
        echo '<section id="content-manager" class="ttos-card"><h2>Owner-safe content manager ' . self::module_badge('content_manager') . '</h2><p class="ttos-muted">Use <code>[takeaway_home_blocks]</code> in the theme/homepage so owners can safely update offer text without touching Elementor or WordPress internals.</p><form method="post">';
        wp_nonce_field('ttos_feature_save_settings');
        echo '<input type="hidden" name="ttos_action" value="feature_save_settings">';

        echo '<div class="ttos-grid ttos-grid-2">';
        self::field('Hero eyebrow', 'feature_settings[content][hero_eyebrow]', $s['hero_eyebrow']); self::field('Hero title', 'feature_settings[content][hero_title]', $s['hero_title']);
        echo '</div><label>Hero text<textarea name="feature_settings[content][hero_text]" rows="3">' . esc_textarea($s['hero_text']) . '</textarea></label><div class="ttos-grid ttos-grid-2">';
        self::field('Offer title', 'feature_settings[content][offer_title]', $s['offer_title']); self::field('CTA label', 'feature_settings[content][cta_label]', $s['cta_label']);
        echo '</div><label>Offer text<textarea name="feature_settings[content][offer_text]" rows="3">' . esc_textarea($s['offer_text']) . '</textarea></label>'; self::field('CTA URL', 'feature_settings[content][cta_url]', $s['cta_url'], 'url');
        echo '<button class="ttos-button">Save content blocks</button></form></section>';
    }

    private static function integrations_panel(): void {
        $sms = self::get('sms');
        $printer = self::get('printer');
        $epos = self::get('epos');
        $queue = self::integration_queue();
        $logs = get_option('ttos_integration_log', array()); if (!is_array($logs)) $logs = array();

        $tool = sanitize_key(wp_unslash($_GET['tool'] ?? ''));
        echo '<section id="integrations" class="ttos-card ttos-integration-suite">';
        echo '<form method="post">';
        wp_nonce_field('ttos_feature_save_settings');
        echo '<input type="hidden" name="ttos_action" value="feature_save_settings">';


        echo '<div class="ttos-grid ttos-grid-1">';

        if ($tool === 'sms_updates') {
        echo '<div class="ttos-integration-card"><h3>SMS updates</h3><p class="ttos-muted">Twilio-powered customer status texts. Leave credentials empty during staging to log “would send” messages.</p>';
        echo '<div class="ttos-grid ttos-grid-1">';
        self::field('Twilio SID', 'feature_settings[sms][twilio_sid]', $sms['twilio_sid']);
        self::field('Twilio token', 'feature_settings[sms][twilio_token]', $sms['twilio_token'], 'password');
        self::field('Twilio from number', 'feature_settings[sms][twilio_from]', $sms['twilio_from']);
        self::field('Test phone number', 'feature_settings[sms][test_phone]', $sms['test_phone']);
        echo '</div><div class="ttos-check-grid">';
        echo '<label><input type="checkbox" name="feature_settings[sms][send_on_accepted]" value="1" ' . checked($sms['send_on_accepted'], '1', false) . '> Accepted</label>';
        echo '<label><input type="checkbox" name="feature_settings[sms][send_on_ready]" value="1" ' . checked($sms['send_on_ready'], '1', false) . '> Ready</label>';
        echo '<label><input type="checkbox" name="feature_settings[sms][send_on_out]" value="1" ' . checked($sms['send_on_out'], '1', false) . '> Out for delivery</label>';
        echo '<label><input type="checkbox" name="feature_settings[sms][send_on_cancelled]" value="1" ' . checked($sms['send_on_cancelled'], '1', false) . '> Cancelled</label>';
        echo '</div>';
        echo '<label>Accepted template<textarea name="feature_settings[sms][accepted_template]" rows="2">' . esc_textarea($sms['accepted_template']) . '</textarea></label>';
        echo '<label>Ready template<textarea name="feature_settings[sms][ready_template]" rows="2">' . esc_textarea($sms['ready_template']) . '</textarea></label>';
        echo '<label>Out for delivery template<textarea name="feature_settings[sms][out_template]" rows="2">' . esc_textarea($sms['out_template']) . '</textarea></label>';
        echo '<label>Cancelled template<textarea name="feature_settings[sms][cancelled_template]" rows="2">' . esc_textarea($sms['cancelled_template']) . '</textarea></label></div>';

        }
        if ($tool === 'printer') {
        echo '<div class="ttos-integration-card"><h3>Printer connector</h3><p class="ttos-muted">Use a generic relay, PrintNode bridge or ESC/POS middleware endpoint. Failed sends are retried automatically.</p>';
        echo '<label>Connector profile<select name="feature_settings[printer][profile]">';
        foreach (self::printer_profiles() as $key => $label) echo '<option value="' . esc_attr($key) . '" ' . selected($printer['profile'], $key, false) . '>' . esc_html($label) . '</option>';
        echo '</select></label>';
        self::field('Printer/webhook endpoint', 'feature_settings[printer][endpoint]', $printer['endpoint'], 'url');
        self::field('Printer API key', 'feature_settings[printer][api_key]', $printer['api_key'], 'password');
        echo '<label>Ticket format<select name="feature_settings[printer][ticket_format]"><option value="kitchen_ticket" ' . selected($printer['ticket_format'], 'kitchen_ticket', false) . '>Kitchen ticket</option><option value="compact" ' . selected($printer['ticket_format'], 'compact', false) . '>Compact</option><option value="json_only" ' . selected($printer['ticket_format'], 'json_only', false) . '>JSON only</option></select></label>';
        echo '<div class="ttos-grid ttos-grid-3">';
        self::field('Timeout sec', 'feature_settings[printer][timeout]', $printer['timeout'], 'number');
        self::field('Max retries', 'feature_settings[printer][max_retries]', $printer['max_retries'], 'number');
        self::field('Retry delay min', 'feature_settings[printer][retry_delay]', $printer['retry_delay'], 'number');
        echo '</div><label class="ttos-check"><input type="checkbox" name="feature_settings[printer][send_on_new_order]" value="1" ' . checked($printer['send_on_new_order'], '1', false) . '> Send new orders to printer relay</label>';
        echo '<label class="ttos-check"><input type="checkbox" name="feature_settings[printer][send_on_status_change]" value="1" ' . checked($printer['send_on_status_change'], '1', false) . '> Send status changes to printer relay</label></div>';

        }
        if ($tool === 'epos_connector') {
        echo '<div class="ttos-integration-card"><h3>EPOS connector</h3><p class="ttos-muted">Generic JSON webhook now includes connector profiles and status mapping for EPOS middleware.</p>';
        echo '<label>Connector profile<select name="feature_settings[epos][profile]">';
        foreach (self::epos_profiles() as $key => $label) echo '<option value="' . esc_attr($key) . '" ' . selected($epos['profile'], $key, false) . '>' . esc_html($label) . '</option>';
        echo '</select></label>';
        self::field('EPOS webhook endpoint', 'feature_settings[epos][endpoint]', $epos['endpoint'], 'url');
        self::field('EPOS API key', 'feature_settings[epos][api_key]', $epos['api_key'], 'password');
        echo '<div class="ttos-grid ttos-grid-3">';
        self::field('Timeout sec', 'feature_settings[epos][timeout]', $epos['timeout'], 'number');
        self::field('Max retries', 'feature_settings[epos][max_retries]', $epos['max_retries'], 'number');
        self::field('Retry delay min', 'feature_settings[epos][retry_delay]', $epos['retry_delay'], 'number');
        echo '</div><label class="ttos-check"><input type="checkbox" name="feature_settings[epos][send_on_new_order]" value="1" ' . checked($epos['send_on_new_order'], '1', false) . '> Send new orders to EPOS</label>';
        echo '<label class="ttos-check"><input type="checkbox" name="feature_settings[epos][send_on_status_change]" value="1" ' . checked($epos['send_on_status_change'], '1', false) . '> Send status changes to EPOS</label>';
        echo '<label>Status map<textarea name="feature_settings[epos][status_map]" rows="7">' . esc_textarea($epos['status_map']) . '</textarea></label></div>';

        }
        echo '</div><button class="ttos-button">Save integration settings</button></form>';

        echo '<div class="ttos-integration-actions">';
        if ($tool !== 'sms_updates') { echo '<form method="post">'; wp_nonce_field('ttos_feature_send_test_hooks'); echo '<input type="hidden" name="ttos_action" value="feature_send_test_hooks"><button class="ttos-button ttos-button-dark">Send test to this connector</button></form>'; }
        if ($tool === 'sms_updates') { echo '<form method="post">'; wp_nonce_field('ttos_feature_send_test_sms'); echo '<input type="hidden" name="ttos_action" value="feature_send_test_sms"><button class="ttos-button ttos-button-dark">Send/log test SMS</button></form>'; }
        echo '<form method="post">'; wp_nonce_field('ttos_feature_retry_integrations'); echo '<input type="hidden" name="ttos_action" value="feature_retry_integrations"><button class="ttos-button">Retry failed queue now</button></form>';
        if (current_user_can('manage_options')) { echo '<form method="post">'; wp_nonce_field('ttos_feature_clear_integration_log'); echo '<input type="hidden" name="ttos_action" value="feature_clear_integration_log"><button class="ttos-button ttos-button-dark">Clear integration logs</button></form>'; }
        echo '</div>';

        echo '<div class="ttos-grid ttos-grid-2"><div><h3>Retry queue</h3>';
        self::integration_queue_table($queue);
        echo '</div><div><h3>Latest integration logs</h3>';
        self::integration_log_table(array_reverse(array_slice($logs, -15)));
        echo '</div></div></section>';
    }

    private static function accounting_panel(): void {
        $s = self::get('accounting');
        echo '<section id="accounting" class="ttos-card"><h2>Accounting export ' . self::module_badge('accounting') . '</h2><form method="post">'; wp_nonce_field('ttos_feature_save_settings'); echo '<input type="hidden" name="ttos_action" value="feature_save_settings">';
        echo '<div class="ttos-grid ttos-grid-2">'; echo '<p>Tax is read from WooCommerce orders. This screen never calculates or changes tax rates.</p>'; self::field('Owner/accountant email', 'feature_settings[accounting][daily_email]', $s['daily_email'], 'email'); echo '</div><button class="ttos-button">Save accounting settings</button></form>';
        $daily = self::daily_close_snapshot();
        echo '<div class="ttos-grid ttos-grid-4">'; self::metric('Today gross', self::money($daily['gross'])); self::metric('Non-cash', self::money($daily['card'])); self::metric('Cash', self::money($daily['cash'])); self::metric('Recorded tax', self::money($daily['vat'])); echo '</div>';
        echo '<p><a class="ttos-button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=ttos_export_orders_csv'), 'ttos_export_orders_csv')) . '">Export orders CSV</a></p>';
        self::accounting_export_log_table();
        echo '</section>';
    }

    private static function field(string $label, string $name, $value = '', string $type = 'text'): void {
        echo '<label>' . esc_html($label) . '<input type="' . esc_attr($type) . '" name="' . esc_attr($name) . '" value="' . esc_attr((string) $value) . '"></label>';
    }

    private static function media_field(string $label, string $name, int $value = 0, string $button = 'Choose image'): void {
        $id = 'ttos-media-' . md5($name . wp_rand());
        $thumb = $value ? wp_get_attachment_image_url($value, 'medium') : '';
        echo '<label class="ttos-media-field">' . esc_html($label) . '<input type="hidden" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr((string) $value) . '"><span class="ttos-media-preview" data-empty="No image selected">';
        echo $thumb ? '<img src="' . esc_url($thumb) . '" alt="">' : '<em>No image selected</em>';
        echo '</span><span class="ttos-media-actions"><button type="button" class="ttos-mini ttos-pick-media" data-target="#' . esc_attr($id) . '">' . esc_html($button) . '</button><button type="button" class="ttos-mini ttos-clear-media" data-target="#' . esc_attr($id) . '">Remove</button></span></label>';
    }

    private static function metric(string $label, $value): void { echo '<section class="ttos-metric"><span>' . esc_html($label) . '</span><strong>' . esc_html((string) $value) . '</strong></section>'; }
    private static function money($amount): string { return function_exists('wc_price') ? wp_strip_all_tags(wc_price((float) $amount)) : '£' . number_format((float) $amount, 2); }
    private static function decimal($value): string { return function_exists('wc_format_decimal') ? wc_format_decimal($value) : number_format((float) $value, 2, '.', ''); }

    public static function meal_deals(): array {
        $deals = get_option('ttos_meal_deals', array());
        return is_array($deals) ? $deals : array();
    }

    /** Imported deals can predate the Woo product marker. The saved recipe still owns that product. */
    public static function is_meal_deal_product($product): bool {
        if (!$product) return false;
        if ($product->get_meta('_ttos_is_meal_deal') === '1') return true;
        return in_array($product->get_id(), array_map('intval', array_column(self::meal_deals(), 'product_id')), true);
    }

    public static function meal_can_upgrade(array $deal): bool {
        return !isset($deal['upgrade']) || (bool) $deal['upgrade'];
    }

    private static function save_meal_deal(array $raw, string $id): bool {
        if (!TTOS_WooCommerce::active()) return false;
        $deals = self::meal_deals();
        if ($id !== '' && !isset($deals[$id])) return false;
        if ($id === '') $id = 'deal_' . strtolower(wp_generate_password(8, false, false));
        $name = sanitize_text_field($raw['name'] ?? '');
        $price = self::decimal($raw['price'] ?? '');
        if ($name === '' || !is_numeric($price) || (float) $price < 0) return false;

        $valid_categories = array_map('intval', wp_list_pluck(TTOS_WooCommerce::get_product_categories(), 'term_id'));
        $categories = array();
        foreach (self::MEAL_PARTS as $part) {
            $field = $part . '_cats';
            $categories[$field] = array_values(array_intersect($valid_categories, array_map('absint', (array) ($raw[$field] ?? array()))));
        }
        if (!array_filter($categories)) return false;

        $existing = (int) ($deals[$id]['product_id'] ?? 0);
        $description = sanitize_textarea_field($raw['description'] ?? '');
        $image_id = absint($raw['image_id'] ?? 0);
        $product_id = self::create_or_update_deal_product($existing, $name, $price, $description, $image_id);
        if (!$product_id) return false;
        $deals[$id] = array_replace($deals[$id] ?? array(), array(
            'id' => $id,
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'image_id' => $image_id,
            'active' => !empty($raw['active']),
            'upgrade' => !empty($raw['upgrade']),
            'product_id' => $product_id,
        ), $categories);
        update_option('ttos_meal_deals', $deals, false);
        return true;
    }

    private static function delete_meal_deal(string $deal_id): void {
        $deals = self::meal_deals();
        if (isset($deals[$deal_id])) {
            if (!empty($deals[$deal_id]['product_id'])) wp_trash_post((int) $deals[$deal_id]['product_id']);
            unset($deals[$deal_id]);
            update_option('ttos_meal_deals', $deals, false);
        }
    }

    private static function create_or_update_deal_product(int $product_id, string $name, string $price, string $description, int $image_id): int {
        $product = $product_id ? wc_get_product($product_id) : new WC_Product_Simple();
        if (!$product || !$product->is_type('simple') || ($product_id && !self::is_meal_deal_product($product))) return 0;
        try {
            $product->set_name($name);
            $product->set_description($description);
            $product->set_short_description($description);
            $product->set_regular_price($price);
            $product->set_price($price);
            $product->set_image_id($image_id);
            if (!$product_id) {
                $product->set_status('publish');
                $product->set_catalog_visibility('hidden');
                $product->update_meta_data('_ttos_menu_item', '1');
            }
            $product->update_meta_data('_ttos_is_meal_deal', '1');
            return (int) $product->save();
        } catch (WC_Data_Exception $error) {
            return 0;
        }
    }

    private static function products_for_cats(array $cat_ids): array {
        if (!$cat_ids || !TTOS_WooCommerce::active()) return array();
        $q = new WP_Query(array('post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 100, 'tax_query' => array(array('taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => array_map('absint', $cat_ids)))));
        $out = array();
        while ($q->have_posts()) { $q->the_post(); $id = get_the_ID(); if (self::is_meal_deal_product(wc_get_product($id))) continue; $out[$id] = get_the_title(); }
        wp_reset_postdata();
        return $out;
    }

    public static function shortcode_meal_deals(): string {
        if (!TTOS_Feature_Registry::surface_visible('shortcode.takeaway_meal_deals') || !TTOS_WooCommerce::active()) return '';
        $deals = array_filter(self::meal_deals(), function($d){ return !empty($d['active']) && !empty($d['product_id']); });
        ob_start(); echo '<div class="ttos-meal-deals"><h2>Meal deals</h2><div class="ttos-product-grid">';
        foreach ($deals as $deal) {
            $img = !empty($deal['image_id']) ? wp_get_attachment_image_url((int) $deal['image_id'], 'medium_large') : get_the_post_thumbnail_url((int) $deal['product_id'], 'medium_large');
            echo '<article class="ttos-product ttos-meal-deal">'; if ($img) echo '<img src="' . esc_url($img) . '" alt="' . esc_attr($deal['name']) . '">';
            echo '<div class="ttos-product-body"><div class="ttos-product-title"><h4>' . esc_html($deal['name']) . '</h4><strong>' . esc_html(self::money($deal['price'])) . '</strong></div><p>' . esc_html($deal['description']) . '</p><form method="post" class="ttos-config-form"><input type="hidden" name="add-to-cart" value="' . esc_attr((string) $deal['product_id']) . '"><input type="hidden" name="ttos_meal_deal_add" value="1"><input type="hidden" name="ttos_meal_deal_id" value="' . esc_attr($deal['id']) . '">';
            wp_nonce_field('ttos_meal_deal_' . $deal['id'], 'ttos_meal_deal_nonce');
            foreach (array('main' => 'Choose main', 'side' => 'Choose side', 'drink' => 'Choose drink') as $part => $label) {
                $products = self::products_for_cats((array) ($deal[$part . '_cats'] ?? array()));
                if (!$products) continue;
                echo '<label>' . esc_html($label) . '<select name="ttos_meal_parts[' . esc_attr($part) . ']" required><option value="">Choose…</option>'; foreach ($products as $id => $title) echo '<option value="' . esc_attr((string) $id) . '">' . esc_html($title) . '</option>'; echo '</select></label>';
            }
            echo '<button class="ttos-order-btn">Add deal</button></form></div></article>';
        }
        if (!$deals) echo '<div class="ttos-front-card">No meal deals are live yet.</div>';
        echo '</div></div>'; return ob_get_clean();
    }

    /** The same product and category rules apply to every entry point for a meal. */
    public static function meal_component_available($product, array $categories, int $quantity = 1): bool {
        return $product && $product->is_type('simple') && $product->get_status() === 'publish'
            && $product->is_purchasable() && $product->is_in_stock() && $product->has_enough_stock($quantity)
            && (!$product->is_sold_individually() || $quantity === 1)
            && !self::is_meal_deal_product($product)
            && (bool) array_intersect($categories, $product->get_category_ids());
    }

    /** Resolve IDs, availability, modifiers and pricing from the current menu. */
    public static function prepare_meal_deal(int $product_id, string $deal_id, array $parts, array $configuration, int $quantity): array {
        $unavailable = __('This meal deal is unavailable.', 'takeaway-os');
        $deal = self::meal_deals()[$deal_id] ?? array();
        if (!TTOS_Feature_Registry::enabled('meal_deals') || empty($deal['active'])
            || (int) ($deal['product_id'] ?? 0) !== $product_id) {
            return array('error' => $unavailable);
        }

        $expected = array_filter(self::MEAL_PARTS, static function ($part) use ($deal) {
            return !empty($deal[$part . '_cats']);
        });
        if (array_diff(array_keys($parts), $expected) || array_diff(array_keys($configuration), $expected)) {
            return array('error' => __('Please review the items in this meal deal.', 'takeaway-os'));
        }

        $choices = array();
        $extra = 0.0;
        $counts = array_count_values(array_filter($parts, static function ($id) {
            return is_int($id) || (is_string($id) && ctype_digit($id));
        }));
        foreach ($expected as $part) {
            $pid = $parts[$part] ?? 0;
            $pid = is_int($pid) || (is_string($pid) && ctype_digit($pid)) ? (int) $pid : 0;
            $choice = $pid > 0 ? wc_get_product($pid) : false;
            if (!self::meal_component_available($choice, (array) $deal[$part . '_cats'], max(1, $quantity) * ($counts[$pid] ?? 1))) {
                return array('error' => __('Please choose an available dish for each part of the meal.', 'takeaway-os'));
            }
            $fields = $configuration[$part] ?? array();
            $options = is_array($fields) ? ($fields['options'] ?? array()) : null;
            $note = is_array($fields) ? ($fields['note'] ?? '') : null;
            if (!is_array($options) || !is_string($note)) {
                return array('error' => __('Please review the options for each part of the meal.', 'takeaway-os'));
            }
            $validated = TTOS_WooCommerce::validate_selected_options($pid, $options);
            if ($validated['errors']) {
                return array('error' => sprintf('%s — %s', $choice->get_name(), implode(' ', $validated['errors'])));
            }
            $choices[$part] = array('title' => $choice->get_name()) + TTOS_WooCommerce::configuration_data($validated, $note);
            $extra += $validated['extra_total'];
            $parts[$part] = $pid;
        }
        return array(
            'ttos_meal_deal_id' => $deal_id,
            'ttos_meal_parts' => $parts,
            'ttos_meal_configuration' => $choices,
            'ttos_extra_total' => $extra,
        );
    }

    private static function posted_meal_deal(int $product_id, int $quantity): array {
        $deal_id = is_string($_POST['ttos_meal_deal_id'] ?? null) ? sanitize_text_field(wp_unslash($_POST['ttos_meal_deal_id'])) : '';
        $nonce = $_POST['ttos_meal_deal_nonce'] ?? null;
        if (empty($_POST['ttos_meal_deal_add']) || !is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'ttos_meal_deal_' . $deal_id)) {
            return array('error' => __('Choose your meal deal components from the Meal deals page.', 'takeaway-os'));
        }
        $parts = wp_unslash($_POST['ttos_meal_parts'] ?? array());
        $configuration = wp_unslash($_POST['ttos_meal_configuration'] ?? array());
        if (!is_array($parts) || !is_array($configuration)) {
            return array('error' => __('Please review the items in this meal deal.', 'takeaway-os'));
        }
        return self::prepare_meal_deal($product_id, $deal_id, $parts, $configuration, $quantity);
    }

    public static function validate_meal_deal_add_to_cart(bool $passed, int $product_id, $quantity, int $variation_id = 0, array $variation = array(), array $cart_item_data = array()): bool {
        if (!$passed) return false;
        $product = wc_get_product($product_id);
        if (!self::is_meal_deal_product($product)) {
            return empty($_POST['ttos_meal_deal_add']);
        }
        // The Store API has already resolved the current recipe and validated every component.
        if (isset($cart_item_data['ttos_meal_deal_id'], $cart_item_data['ttos_meal_configuration'])) return true;
        $data = self::posted_meal_deal($product_id, (int) $quantity);
        if (!isset($data['error'])) return true;
        wc_add_notice($data['error'], 'error');
        return false;
    }

    public static function store_api_meal_deal_data(array $data, WP_REST_Request $request): array {
        $product_id = (int) ($data['id'] ?? 0);
        $product = wc_get_product($product_id);
        if (!self::is_meal_deal_product($product)) return $data;
        $id = $request->get_param('ttos_meal_deal_id');
        $parts = $request->get_param('ttos_meal_parts');
        $configuration = $request->get_param('ttos_meal_configuration') ?? array();
        $meal = is_string($id) && is_array($parts) && is_array($configuration)
            ? self::prepare_meal_deal($product_id, sanitize_text_field($id), $parts, $configuration, (int) ($data['quantity'] ?? 1))
            : array('error' => __('Choose your meal deal components from the Meal deals page.', 'takeaway-os'));
        if (isset($meal['error'])) {
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException('ttos_invalid_meal_deal', $meal['error'], 400);
        }
        $data['cart_item_data'] = array_merge($data['cart_item_data'], $meal, array('ttos_unique_key' => wp_generate_uuid4()));
        return $data;
    }

    public static function add_meal_deal_cart_item_data(array $cart_item_data, int $product_id, int $variation_id, $quantity = 1): array {
        if (empty($_POST['ttos_meal_deal_add'])) return $cart_item_data;
        $data = self::posted_meal_deal($product_id, (int) $quantity);
        if (isset($data['error'])) throw new Exception($data['error']);
        return array_merge($cart_item_data, $data, array('ttos_unique_key' => wp_generate_uuid4()));
    }

    private static function meal_line_components(array $cart_item): array {
        $components = array();
        foreach ((array) ($cart_item['ttos_meal_parts'] ?? array()) as $part => $pid) {
            if (!$pid) continue;
            $configuration = $cart_item['ttos_meal_configuration'][$part] ?? array();
            $components[] = array(
                'label' => ucfirst($part),
                'title' => $configuration['title'] ?? get_the_title((int) $pid),
                'choices' => TTOS_WooCommerce::display_configured_cart_item_data(array(), $configuration),
            );
        }
        return $components;
    }

    public static function display_meal_deal_cart_item_data(array $item_data, array $cart_item): array {
        foreach (self::meal_line_components($cart_item) as $component) {
            $title = $component['title'];
            $details = array();
            $choices = '';
            foreach ($component['choices'] as $choice) {
                $details[] = $choice['name'] . ': ' . $choice['value'];
                $choices .= '<li><span>' . esc_html($choice['name']) . ':</span> ' . esc_html($choice['value']) . '</li>';
            }
            $item_data[] = array(
                'key' => $component['label'],
                'value' => $title . ($details ? ' · ' . implode(' · ', $details) : ''),
                'display' => '<div class="ttos-meal-choice"><strong>' . esc_html($title) . '</strong>'
                    . ($choices !== '' ? '<ul>' . $choices . '</ul>' : '') . '</div>',
            );
        }
        return $item_data;
    }

    public static function save_meal_deal_order_item_meta($item, string $cart_item_key, array $values, $order): void {
        foreach (self::meal_line_components($values) as $component) {
            $label = 'Meal deal ' . $component['label'];
            $item->add_meta_data($label, $component['title']);
            foreach ($component['choices'] as $choice) {
                $item->add_meta_data($label . ' · ' . $choice['name'], $choice['value']);
            }
        }
    }

    private static function save_inventory_rows(array $rows): void {
        foreach ($rows as $row) {
            if (!is_array($row)) { continue; }
            $product = wc_get_product(absint($row['id'] ?? 0));
            if (!$product) { continue; }
            $qty = isset($row['qty']) && $row['qty'] !== '' ? max(0, absint($row['qty'])) : null;
            $product->set_status(!empty($row['hidden']) ? 'draft' : 'publish');
            $product->set_manage_stock($qty !== null);
            $product->set_stock_quantity($qty);
            $product->set_stock_status(!empty($row['available']) && ($qty === null || $qty > 0) ? 'instock' : 'outofstock');
            $product->save();
        }
    }

    public static function analytics_snapshot(): array {
        $range = TTOS_Analytics::range('30days');
        $report = TTOS_Analytics::report($range['start'], $range['end']);
        $items = array();
        foreach ($report['top_items'] as $item) $items[$item['name']] = $item['qty'];
        $statuses = array();
        foreach ($report['statuses'] as $name => $row) $statuses[$name] = $row['orders'];
        $hour = $report['busiest_hour']['hour'];
        return array('orders' => $report['summary']['orders'], 'revenue' => $report['summary']['gross'],
            'aov' => $report['summary']['aov'], 'busy_hour' => $hour === null ? '—' : sprintf('%02d:00', $hour),
            'top_items' => $items, 'statuses' => $statuses);
    }

    private static function customer_snapshot(): array {
        // Both owner screens and CSV exports use the same complete, paid-history definition.
        $customers = TTOS_Admin::customer_snapshot_enhanced();
        foreach ($customers as &$customer) $customer['dormant'] = $customer['status'] === 'dormant';
        unset($customer);
        return $customers;
    }

    private static function daily_close_snapshot(): array {
        $range = TTOS_Analytics::range('today');
        $summary = TTOS_Analytics::report($range['start'], $range['end'])['summary'];
        return array('gross' => $summary['gross'], 'card' => $summary['card'],
            'cash' => $summary['cash'], 'vat' => $summary['tax']);
    }

    public static function delivery_rules(): array {
        $raw = (string) self::get('advanced_zones', 'rules'); $rules = array();
        foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
            $line = trim($line); if ($line === '') continue; $p = array_map('trim', explode('|', $line)); if (count($p) < 5) continue;
            $rules[] = array('name'=>$p[0], 'prefixes'=>array_filter(array_map('strtoupper', array_map('trim', explode(',', $p[1])))), 'fee'=>(float) $p[2], 'min'=>(float) $p[3], 'free'=>(float) $p[4]);
        }
        return $rules;
    }

    private static function zone_for_postcode(string $postcode): ?array {
        $pc = strtoupper(preg_replace('/\s+/', '', $postcode)); if ($pc === '') return null;
        foreach (self::delivery_rules() as $rule) foreach ($rule['prefixes'] as $prefix) if (TTOS_Operations::postcode_matches($pc, $prefix)) return $rule;
        return null;
    }

    /**
     * When a postcode zone prices the delivery, it is the only delivery charge.
     * WooCommerce's own delivery rates drop to £0 so the customer is never charged twice.
     */
    public static function zone_replaces_shipping_rates(array $rates, array $package = array()): array {
        if (!TTOS_Feature_Registry::enabled('advanced_zones') || self::current_fulfilment_method() !== 'delivery') return $rates;
        $postcode = (string) ($package['destination']['postcode'] ?? (WC()->customer ? WC()->customer->get_shipping_postcode() : ''));
        if (!self::zone_for_postcode($postcode)) return $rates;
        foreach ($rates as $rate) {
            if (in_array($rate->get_method_id(), array('local_pickup', 'pickup_location'), true)) continue;
            $rate->set_cost('0');
            $rate->set_taxes(array());
        }
        return $rates;
    }

    private static function current_fulfilment_method(): string {
        return TTOS_Operations::current_checkout_method();
    }

    private static function delivery_zone_fee(array $zone, $cart): float {
        if ($zone['free'] > 0 && (float) $cart->get_subtotal() >= $zone['free']) return 0.0;
        return max(0.0, (float) $zone['fee']);
    }

    private static function delivery_zone_fee_name(array $zone): string {
        return 'Delivery zone: ' . $zone['name'];
    }

    public static function apply_advanced_zone_fee($cart): void {
        if (!TTOS_Feature_Registry::enabled('advanced_zones') || is_admin() && !defined('DOING_AJAX') || !$cart) return;
        if (self::current_fulfilment_method() !== 'delivery') return;
        $zone = self::zone_for_postcode(WC()->customer ? WC()->customer->get_shipping_postcode() : '');
        if (!$zone) return;
        $fee = self::delivery_zone_fee($zone, $cart);
        // The shop enters the customer-facing fee including VAT.
        if ($fee > 0) $cart->add_fee(self::delivery_zone_fee_name($zone), TTOS_Vat::net_of_vat($fee), true, '');
    }

    public static function enqueue_delivery_review(): void {
        if (!TTOS_Feature_Registry::enabled('advanced_zones') || !is_checkout() || is_wc_endpoint_url()
            || !wp_script_is('wc-checkout', 'enqueued')) return;
        $file = 'assets/checkout-delivery.js';
        wp_enqueue_script('ttos-checkout-delivery', TTOS_URL . $file, array('wc-checkout'), (string) filemtime(TTOS_DIR . $file), true);
    }

    public static function delivery_review_status(): void {
        if (!TTOS_Feature_Registry::enabled('advanced_zones')) return;
        echo '<div id="ttos-delivery-review" data-checking="' . esc_attr__('Checking order totals…', 'takeaway-os')
            . '" data-failed="' . esc_attr__('Order totals could not be confirmed. Retry before placing the order.', 'takeaway-os')
            . '"><p role="status" aria-atomic="true"></p><button type="button" class="button" hidden>'
            . esc_html__('Retry totals', 'takeaway-os') . '</button></div>';
    }

    private static function delivery_quote(string $postcode, array $zone, $cart): string {
        $destination = strtoupper(preg_replace('/\s+/', '', $postcode));
        $fee = wc_format_decimal(self::delivery_zone_fee($zone, $cart), wc_get_price_decimals());
        return hash('sha256', $destination . '|' . $fee . '|' . $zone['name']);
    }

    /** Persist prices from WooCommerce's nonce-checked checkout refresh. */
    public static function remember_delivery_quote(array $fragments): array {
        if (!TTOS_Feature_Registry::enabled('advanced_zones') || !WC()->session || !WC()->cart) return $fragments;
        $postcode = WC()->customer ? WC()->customer->get_shipping_postcode() : '';
        $zone = self::current_fulfilment_method() === 'delivery' ? self::zone_for_postcode($postcode) : null;
        WC()->session->set(self::DELIVERY_QUOTE, $zone ? self::delivery_quote($postcode, $zone, WC()->cart) : '');
        return $fragments;
    }

    /** Check WooCommerce's totals before order creation and payment. */
    private static function zone_charge_matches(array $zone, $cart): bool {
        $expected = self::delivery_zone_fee($zone, $cart);
        $actual = 0.0;
        foreach ($cart->get_fees() as $fee) {
            if ($fee->name === self::delivery_zone_fee_name($zone)) {
                $actual += (float) $fee->total + (float) $fee->tax;
            }
        }
        $decimals = wc_get_price_decimals();
        return round($actual, $decimals) === round($expected, $decimals)
            && round((float) $cart->get_shipping_total() + (float) $cart->get_shipping_tax(), $decimals) === 0.0;
    }

    public static function validate_advanced_zone_checkout(array $data, $errors): void {
        if (!TTOS_Feature_Registry::enabled('advanced_zones') || !function_exists('WC')
            || self::current_fulfilment_method() !== 'delivery') return;
        $postcode = TTOS_Operations::checkout_delivery_postcode($data);
        $zone = self::zone_for_postcode($postcode);
        if (!$zone || !WC()->cart || !WC()->session) return;
        $cart = WC()->cart;
        if ((float) $cart->get_subtotal() < (float) $zone['min']) {
            $errors->add('ttos_zone_minimum', sprintf('Minimum delivery order for %s is %s.', $zone['name'], self::money($zone['min'])));
            return;
        }
        if (!self::zone_charge_matches($zone, $cart)) {
            wc_get_logger()->error('Checkout blocked because the zone fee and shipping charges did not match the expected total.', array('source' => 'takeaway-os'));
            $errors->add('ttos_delivery_charge', __('We could not confirm the delivery charge. Please try again or contact the shop.', 'takeaway-os'));
        } elseif (!hash_equals(self::delivery_quote($postcode, $zone, $cart), (string) WC()->session->get(self::DELIVERY_QUOTE, ''))) {
            WC()->session->set('refresh_totals', true);
            $errors->add('ttos_delivery_quote_changed', __('Delivery totals changed. Review the updated total before placing the order.', 'takeaway-os'));
        }
    }

    public static function award_rewards(int $order_id): void {
        if (!TTOS_Feature_Registry::enabled('loyalty') && !TTOS_Feature_Registry::enabled('stamp_cards')) return;
        $order = wc_get_order($order_id); if (!$order || $order->get_meta('_ttos_rewards_awarded')) return;
        $customer_id = (int) $order->get_customer_id();
        $customer = $customer_id > 0 ? get_user_by('id', $customer_id) : false;
        if (!$customer || empty($customer->user_email)) return;
        $email = strtolower($customer->user_email);
        $points = (int) floor((float) $order->get_total() * (float) self::get('loyalty','points_per_pound'));
        if (TTOS_Feature_Registry::enabled('loyalty')) self::ledger_add($email, $points, 'Order #' . $order_id);
        if (TTOS_Feature_Registry::enabled('stamp_cards')) self::add_stamp($email, $order_id);
        $order->update_meta_data('_ttos_rewards_awarded', '1'); $order->save();
    }

    private static function ledger_add(string $email, int $points, string $note): void {
        $ledger = get_option('ttos_loyalty_ledger', array()); if (!is_array($ledger)) $ledger = array();
        $ledger[] = array('email'=>$email,'points'=>$points,'note'=>$note,'time'=>time()); update_option('ttos_loyalty_ledger', array_slice($ledger, -1000), false);
    }

    /* ---------- Points redemption (loyalty) ---------- */

    private static function session() {
        return function_exists('WC') && WC() && !empty(WC()->session) ? WC()->session : null;
    }

    /** The signed-in customer's email; guests have no points to spend. */
    private static function customer_email(): string {
        if (!function_exists('is_user_logged_in') || !is_user_logged_in()) return '';
        return strtolower((string) wp_get_current_user()->user_email);
    }

    /** Points the customer can spend on this cart, and the discount in pence. */
    public static function points_offer(float $subtotal): array {
        $email = self::customer_email();
        $rate = max(0, (int) self::get('loyalty', 'redeem_rate_pence'));
        $balance = $email !== '' ? max(0, self::loyalty_balance($email)) : 0;
        if (!$rate || !$balance) return array('points' => 0, 'pence' => 0);
        $pence = min($balance * $rate, (int) round($subtotal * 100));
        return array('points' => (int) ceil($pence / $rate), 'pence' => $pence);
    }

    /** Applies "Use my points" as a negative fee, capped at the subtotal. */
    public static function redeem_points($cart): void {
        $session = self::session();
        if (!$session || !$cart) return;
        $session->set('ttos_points_used', 0);
        if (!TTOS_Feature_Registry::enabled('loyalty') || (string) $session->get('ttos_use_points') !== '1') return;
        $offer = self::points_offer((float) $cart->get_subtotal());
        if ($offer['pence'] <= 0) return;
        $cart->add_fee(__('Points discount', 'takeaway-os'), -$offer['pence'] / 100, false);
        $session->set('ttos_points_used', $offer['points']);
    }

    /** Classic checkout posts its fields on every totals refresh. */
    public static function read_points_choice($post_data): void {
        $session = self::session(); if (!$session) return;
        parse_str((string) $post_data, $fields);
        $session->set('ttos_use_points', !empty($fields['ttos_use_points']) ? '1' : '');
    }

    public static function points_control(): void {
        if (!TTOS_Feature_Registry::enabled('loyalty') || !function_exists('WC') || !WC()->cart) return;
        $offer = self::points_offer((float) WC()->cart->get_subtotal());
        if ($offer['pence'] <= 0) return;
        $session = self::session();
        $on = $session && (string) $session->get('ttos_use_points') === '1';
        echo '<p class="ttos-points form-row update_totals_on_change"><label class="checkbox"><input type="checkbox" class="input-checkbox" name="ttos_use_points" value="1"' . ($on ? ' checked' : '') . '> '
            . esc_html(sprintf(__('Use %1$s points (save %2$s)', 'takeaway-os'), number_format_i18n($offer['points']), self::money($offer['pence'] / 100))) . '</label></p>';
    }

    /** Takes the spent points off the balance once the order exists. Runs once per order. */
    public static function spend_points($order_id): void {
        $session = self::session();
        $used = $session ? (int) $session->get('ttos_points_used') : 0;
        $order = function_exists('wc_get_order') ? wc_get_order((int) $order_id) : null;
        if (!$order || $used <= 0 || $order->get_meta('_ttos_points_spent')) return;
        $email = self::customer_email(); if ($email === '') return;
        self::ledger_add($email, -$used, 'Redeemed on order #' . (int) $order_id);
        $order->update_meta_data('_ttos_points_spent', $used); $order->save();
        $session->set('ttos_use_points', ''); $session->set('ttos_points_used', 0);
    }

    /** "You'll earn N points" on the basket and checkout totals. */
    public static function earn_line(): void {
        if (!TTOS_Feature_Registry::enabled('loyalty') || self::customer_email() === '' || !function_exists('WC') || !WC()->cart) return;
        $points = (int) floor((float) WC()->cart->get_total('edit') * (float) self::get('loyalty', 'points_per_pound'));
        if ($points <= 0) return;
        echo '<tr class="ttos-earn"><th>' . esc_html__('Points', 'takeaway-os') . '</th><td>' . esc_html(sprintf(_n('You’ll earn %s point', 'You’ll earn %s points', $points, 'takeaway-os'), number_format_i18n($points))) . '</td></tr>';
    }

    public static function loyalty_balance(string $email): int {
        $ledger = get_option('ttos_loyalty_ledger', array()); $balance = 0; if (is_array($ledger)) foreach ($ledger as $row) if (($row['email'] ?? '') === strtolower($email)) $balance += (int) ($row['points'] ?? 0); return $balance;
    }


    public static function manual_loyalty_adjustment(string $email, int $points, string $note = 'Manual CRM adjustment'): void {
        $email = strtolower(sanitize_email($email));
        if ($email === '' || $points === 0) return;
        self::ledger_add($email, $points, $note);
    }

    private static function add_stamp(string $email, int $order_id): void {
        $stamps = get_option('ttos_stamp_cards', array()); if (!is_array($stamps)) $stamps = array(); $count = (int) ($stamps[$email]['count'] ?? 0) + 1; $target = max(1, (int) self::get('loyalty','stamp_target'));
        $stamps[$email] = array('count'=>$count,'last_order'=>$order_id); if ($count >= $target && TTOS_WooCommerce::active()) { $stamps[$email]['count'] = 0; $stamps[$email]['last_coupon'] = self::create_reward_coupon($email); }
        update_option('ttos_stamp_cards', $stamps, false);
    }

    private static function create_reward_coupon(string $email): string {
        if (!post_type_exists('shop_coupon')) return '';
        $code = 'DIRECT-' . strtoupper(wp_generate_password(6, false, false)); $amount = self::get('loyalty','reward_coupon_amount');
        $id = wp_insert_post(array('post_title'=>$code,'post_type'=>'shop_coupon','post_status'=>'publish','post_excerpt'=>'Takeaway OS stamp card reward for ' . $email));
        if ($id && !is_wp_error($id)) { update_post_meta($id,'_ttos_generated_coupon','1'); update_post_meta($id,'discount_type','fixed_cart'); update_post_meta($id,'coupon_amount',$amount); update_post_meta($id,'usage_limit','1'); update_post_meta($id,'customer_email',array($email)); }
        return $code;
    }

    public static function shortcode_rewards(): string {
        if (!TTOS_Feature_Registry::surface_visible('shortcode.takeaway_rewards')) return '';
        if (!is_user_logged_in()) return '<div class="ttos-front-card"><h2>Rewards</h2><p>Please log in to view your rewards.</p></div>';
        $user = wp_get_current_user(); $email = strtolower($user->user_email); $balance = self::loyalty_balance($email); $stamps = get_option('ttos_stamp_cards', array()); $count = is_array($stamps) ? (int) ($stamps[$email]['count'] ?? 0) : 0; $target = max(1, (int) self::get('loyalty','stamp_target'));
        $points = TTOS_Feature_Registry::enabled('loyalty') ? '<p><strong>' . esc_html((string) $balance) . '</strong> points</p>' : '';
        $card = TTOS_Feature_Registry::enabled('stamp_cards') ? '<p>Stamp card: ' . esc_html((string) $count) . ' / ' . esc_html((string) $target) . '</p>' : '';
        return '<div class="ttos-front-card"><h2>Your rewards</h2>' . $points . $card . '</div>';
    }

    public static function account_endpoint(): void { if (!TTOS_Feature_Registry::surface_visible('account.rewards')) return; add_rewrite_endpoint('takeaway-rewards', EP_ROOT | EP_PAGES); }
    /** My account > Rewards. Themes can override myaccount/takeaway-rewards.php; the shortcode is the fallback. */
    public static function account_rewards_endpoint(): void {
        if (!TTOS_Feature_Registry::surface_visible('account.rewards')) return;
        $tpl = function_exists('locate_template') ? locate_template(array('woocommerce/myaccount/takeaway-rewards.php')) : '';
        if ($tpl && is_user_logged_in()) {
            $user = wp_get_current_user(); $email = strtolower($user->user_email); $stamps = get_option('ttos_stamp_cards', array());
            $ttos_rewards = array(
                'loyalty' => TTOS_Feature_Registry::enabled('loyalty'), 'stamps_on' => TTOS_Feature_Registry::enabled('stamp_cards'),
                'balance' => max(0, self::loyalty_balance($email)), 'per_pound' => (float) self::get('loyalty','points_per_pound'), 'rate' => (int) self::get('loyalty','redeem_rate_pence'),
                'stamps' => is_array($stamps) ? (int) ($stamps[$email]['count'] ?? 0) : 0, 'target' => max(1, (int) self::get('loyalty','stamp_target')),
                'coupon' => is_array($stamps) ? (string) ($stamps[$email]['last_coupon'] ?? '') : '',
            );
            include $tpl;
            return;
        }
        echo do_shortcode('[takeaway_rewards]');
    }

    public static function cron_schedules(array $schedules): array {
        $schedules['ttos_every_five_minutes'] = array('interval' => 300, 'display' => 'Every five minutes for Takeaway OS');
        return $schedules;
    }

    public static function retry_queue_handler(): void {
        self::process_retry_queue(false);
    }

    private static function printer_profiles(): array {
        return array(
            'generic_webhook' => 'Generic webhook / relay',
            'printnode_bridge' => 'PrintNode bridge',
            'escpos_bridge' => 'ESC/POS bridge',
            'email_to_print' => 'Email-to-print relay',
        );
    }

    private static function epos_profiles(): array {
        return array(
            'generic_webhook' => 'Generic JSON webhook',
            'square_bridge' => 'Square bridge / middleware',
            'icrtouch_bridge' => 'ICRTouch bridge / middleware',
            'deliverect_bridge' => 'Deliverect bridge',
            'custom' => 'Custom connector',
        );
    }

    private static function integration_health_label(string $type, array $settings): string {
        if (empty($settings['endpoint'])) return 'Not configured';
        $queue = self::integration_queue();
        $waiting = 0;
        foreach ($queue as $item) if (($item['type'] ?? '') === $type) $waiting++;
        return $waiting ? 'Configured · ' . $waiting . ' retry' . ($waiting === 1 ? '' : 'ies') : 'Configured';
    }

    private static function sms_health_label(array $settings): string {
        if (empty($settings['twilio_sid']) || empty($settings['twilio_token']) || empty($settings['twilio_from'])) return 'Staging/log only';
        return 'Configured';
    }

    private static function integration_queue(): array {
        $queue = get_option('ttos_integration_queue', array());
        return is_array($queue) ? $queue : array();
    }

    private static function queue_webhook(string $type, array $settings, array $payload, string $error, int $code = 0): void {
        $max = max(0, absint($settings['max_retries'] ?? 3));
        if ($max <= 0) return;
        $delay = max(1, absint($settings['retry_delay'] ?? 5));
        $queue = self::integration_queue();
        $queue[] = array(
            'id' => uniqid('ttos_', true),
            'type' => $type,
            'profile' => sanitize_key($settings['profile'] ?? 'generic_webhook'),
            'endpoint' => esc_url_raw($settings['endpoint'] ?? ''),
            'settings' => $settings,
            'payload' => $payload,
            'attempts' => 0,
            'max_attempts' => $max,
            'next_run' => time() + ($delay * MINUTE_IN_SECONDS),
            'last_error' => $error,
            'last_code' => $code,
            'created' => time(),
        );
        update_option('ttos_integration_queue', array_slice($queue, -80), false);
        self::log($type, 'Queued retry: ' . $error . ($code ? ' · HTTP ' . $code : ''));
    }

    private static function process_retry_queue(bool $manual = false): void {
        $queue = self::integration_queue();
        if (!$queue) { return; }
        $now = time();
        $remaining = array();
        $processed = 0;
        foreach ($queue as $item) {
            $due = $manual || (int) ($item['next_run'] ?? 0) <= $now;
            if (!$due) { $remaining[] = $item; continue; }
            $type = sanitize_key($item['type'] ?? 'webhook');
            $module = array('epos' => 'epos_connector', 'printer' => 'printer')[$type] ?? '';
            if (!$module || !TTOS_Feature_Registry::enabled($module)) {
                $remaining[] = $item;
                continue;
            }
            $processed++;
            $settings = is_array($item['settings'] ?? null) ? $item['settings'] : array('endpoint' => $item['endpoint'] ?? '');
            $payload = is_array($item['payload'] ?? null) ? $item['payload'] : array();
            $ok = self::post_webhook($type, $settings, $payload, 'retry', false);
            if (!$ok) {
                $item['attempts'] = (int) ($item['attempts'] ?? 0) + 1;
                $max = (int) ($item['max_attempts'] ?? 3);
                if ($item['attempts'] < $max) {
                    $delay = max(1, absint($settings['retry_delay'] ?? 5));
                    $item['next_run'] = time() + ($delay * MINUTE_IN_SECONDS);
                    $remaining[] = $item;
                } else {
                    self::log($type, 'Retry abandoned after ' . $max . ' attempts for ' . self::redact_url($item['endpoint'] ?? ''));
                }
            }
        }
        update_option('ttos_integration_queue', array_values($remaining), false);
        self::log('retry', 'Processed ' . $processed . ' queued integration item' . ($processed === 1 ? '' : 's') . '.');
    }

    private static function integration_queue_table(array $queue): void {
        if (!$queue) { echo '<p class="ttos-muted">No failed sends waiting. Tiny calm island.</p>'; return; }
        echo '<table class="ttos-table ttos-integration-table"><thead><tr><th>Type</th><th>Attempts</th><th>Next run</th><th>Last error</th></tr></thead><tbody>';
        foreach (array_reverse(array_slice($queue, -15)) as $item) {
            echo '<tr><td>' . esc_html(strtoupper($item['type'] ?? 'webhook')) . '<br><span class="ttos-muted">' . esc_html($item['profile'] ?? '') . '</span></td><td>' . esc_html((string) ($item['attempts'] ?? 0)) . ' / ' . esc_html((string) ($item['max_attempts'] ?? 0)) . '</td><td>' . esc_html(date_i18n('d M H:i', (int) ($item['next_run'] ?? time()))) . '</td><td>' . esc_html($item['last_error'] ?? '') . '</td></tr>';
        }
        echo '</tbody></table>';
    }

    private static function integration_log_table(array $rows): void {
        if (!$rows) { echo '<p class="ttos-muted">No integration logs yet.</p>'; return; }
        echo '<table class="ttos-table ttos-integration-table"><thead><tr><th>Time</th><th>Type</th><th>Message</th></tr></thead><tbody>';
        foreach ($rows as $row) echo '<tr><td>' . esc_html(date_i18n('d M H:i', (int) ($row['time'] ?? time()))) . '</td><td>' . esc_html(strtoupper($row['type'] ?? 'log')) . '</td><td>' . esc_html($row['message'] ?? '') . '</td></tr>';
        echo '</tbody></table>';
    }

    private static function redact_url(string $url): string {
        if (!$url) return '';
        $parts = wp_parse_url($url);
        if (!$parts || empty($parts['host'])) return '(invalid endpoint)';
        return ($parts['scheme'] ?? 'https') . '://' . $parts['host'];
    }

    private static function mapped_epos_status(string $status): string {
        $map = array();
        foreach (preg_split('/\r\n|\r|\n/', (string) self::get('epos', 'status_map')) as $line) {
            if (strpos($line, '=') === false) continue;
            list($from, $to) = array_map('trim', explode('=', $line, 2));
            if ($from !== '') $map[$from] = $to;
        }
        return $map[$status] ?? $status;
    }

    private static function send_test_sms(): bool {
        $settings = self::get('sms');
        $phone = trim((string) ($settings['test_phone'] ?? ''));
        if (!$phone) { self::log('sms', 'No test phone number set.'); return false; }
        return self::send_sms_message($phone, 'Takeaway OS test SMS. If this arrived, SMS delivery is working.', 'test');
    }

    private static function order_payload($order, string $event): array {
        $items = array();
        foreach ($order->get_items() as $item) {
            $meta = array();
            foreach ($item->get_meta_data() as $m) {
                $data = $m->get_data();
                $key = (string) ($data['key'] ?? '');
                if ($key === '' || strpos($key, '_') === 0) continue;
                $meta[] = array('key' => $key, 'value' => wp_strip_all_tags(is_scalar($data['value'] ?? '') ? (string) $data['value'] : wp_json_encode($data['value'])));
            }
            foreach (TTOS_WooCommerce::order_item_allergen_rows($item) as $row) {
                $meta[] = array('key' => $row['key'], 'value' => $row['value']);
            }
            $items[] = array(
                'name' => $item->get_name(),
                'qty' => $item->get_quantity(),
                'subtotal' => $item->get_subtotal(),
                'total' => $item->get_total(),
                'meta' => $meta,
            );
        }
        $status = $order->get_status();
        return array(
            'source' => 'Takeaway OS',
            'version' => TTOS_VERSION,
            'event' => $event,
            'order_id' => $order->get_id(),
            'status' => $status,
            'kitchen_status' => TTOS_WooCommerce::kitchen_status($order),
            'epos_status' => self::mapped_epos_status(TTOS_WooCommerce::kitchen_status($order)),
            'total' => $order->get_total(),
            'currency' => $order->get_currency(),
            'payment_method' => $order->get_payment_method(),
            'payment_method_title' => $order->get_payment_method_title(),
            'fulfilment' => array(
                'method' => $order->get_meta('_ttos_fulfilment_method') ?: 'unknown',
                'requested_time' => $order->get_meta('_ttos_requested_time') ?: 'asap',
                'is_preorder' => $order->get_meta('_ttos_is_preorder') === '1',
                'prep_minutes' => $order->get_meta('_ttos_prep_minutes'),
                'due_ts' => TTOS_WooCommerce::active_prep_due($order) ? $order->get_meta('_ttos_due_ts') : '',
            ),
            'customer' => array(
                'name' => $order->get_formatted_billing_full_name(),
                'phone' => $order->get_billing_phone(),
                'email' => $order->get_billing_email(),
            ),
            'billing_address' => $order->get_formatted_billing_address(),
            'shipping_address' => $order->get_formatted_shipping_address(),
            'items' => $items,
            'notes' => array(
                'customer_note' => $order->get_customer_note(),
                'kitchen_note' => $order->get_meta('_ttos_kitchen_note'),
            ),
            'created' => $order->get_date_created() ? $order->get_date_created()->date('c') : '',
        );
    }

    public static function resend_order_integrations(int $order_id, string $event = 'manual_resend'): bool {
        $order = function_exists('wc_get_order') ? wc_get_order($order_id) : null;
        if (!$order) {
            self::log('manual', 'Order #' . $order_id . ' not found for resend.');
            return false;
        }
        $results = array();
        $connectors = array_filter(array('printer' => 'printer', 'epos' => 'epos_connector'), array('TTOS_Feature_Registry', 'enabled'));
        if ($connectors) {
            $payload = self::order_payload($order, $event);
            foreach (array_keys($connectors) as $type) {
                $results[] = self::post_webhook($type, self::get($type), $payload, 'manual', true);
            }
        }
        if (TTOS_Feature_Registry::enabled('sms_updates')) {
            $sms = self::send_order_sms($order, TTOS_WooCommerce::kitchen_status($order));
            if ($sms !== null) $results[] = $sms;
        }
        if (!$results) self::log('manual', 'No applicable integration for order #' . $order_id . '.');
        return $results && !in_array(false, $results, true);
    }

    public static function order_created_integrations($order_id, $order = null): void {
        $order = $order ?: wc_get_order($order_id); if (!$order) return; $payload = self::order_payload($order, 'new_order');
        if (TTOS_Feature_Registry::enabled('printer') && self::get('printer','send_on_new_order') === '1') self::post_webhook('printer', self::get('printer'), $payload, 'new_order', true);
        if (TTOS_Feature_Registry::enabled('epos_connector') && self::get('epos','send_on_new_order') === '1') self::post_webhook('epos', self::get('epos'), $payload, 'new_order', true);
    }

    public static function order_status_integrations(int $order_id, string $old_status, string $new_status, $order): void {
        if (!$order) return; $payload = self::order_payload($order, 'status_changed'); $payload['old_status'] = $old_status; $payload['new_status'] = $new_status;
        if (TTOS_Feature_Registry::enabled('printer') && self::get('printer','send_on_status_change') === '1') self::post_webhook('printer', self::get('printer'), $payload, 'status_changed', true);
        if (TTOS_Feature_Registry::enabled('epos_connector') && self::get('epos','send_on_status_change') === '1') self::post_webhook('epos', self::get('epos'), $payload, 'status_changed', true);
        if (TTOS_Feature_Registry::enabled('sms_updates')) self::send_order_sms($order, $new_status);
    }

    private static function post_webhook(string $type, array $settings, array $payload, string $context = 'live', bool $queue_on_fail = true): bool {
        $endpoint = esc_url_raw($settings['endpoint'] ?? '');
        if (!$endpoint) { self::log($type, 'No endpoint set.'); return false; }
        if (wp_parse_url($endpoint, PHP_URL_SCHEME) !== 'https') {
            self::log($type, 'Delivery blocked. Configure an HTTPS endpoint for this connection.');
            return false;
        }
        $headers = array('Content-Type'=>'application/json', 'X-Takeaway-OS-Version' => TTOS_VERSION, 'X-Takeaway-OS-Event' => (string) ($payload['event'] ?? $context));
        if (!empty($settings['api_key'])) $headers['Authorization'] = 'Bearer ' . $settings['api_key'];
        $payload['connector'] = array('type' => $type, 'profile' => sanitize_key($settings['profile'] ?? 'generic_webhook'), 'context' => $context);
        $res = wp_safe_remote_post($endpoint, array(
            'timeout' => min(30, max(5, absint($settings['timeout'] ?? 15))),
            'redirection' => 0,
            'limit_response_size' => 4096,
            'headers' => $headers,
            'body' => wp_json_encode($payload),
        ));
        if (is_wp_error($res)) {
            $err = 'Connection failed (' . sanitize_key($res->get_error_code()) . ')';
            self::log($type, strtoupper($context) . ' failed: ' . $err . ' → ' . self::redact_url($endpoint));
            if ($queue_on_fail) self::queue_webhook($type, $settings, $payload, $err);
            return false;
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        $ok = $code >= 200 && $code < 300;
        $message = strtoupper($context) . ' HTTP ' . $code . ' → ' . self::redact_url($endpoint);
        self::log($type, $message);
        if (!$ok && $queue_on_fail) self::queue_webhook($type, $settings, $payload, 'HTTP ' . $code, $code);
        return $ok;
    }

    public static function sms_available(): bool {
        if (!TTOS_Feature_Registry::enabled('sms_updates')) return false;
        $settings = self::get('sms');
        if (self::sms_health_label($settings) !== 'Configured') return false;
        foreach (array('accepted', 'ready', 'out', 'cancelled') as $stage) {
            if ($settings['send_on_' . $stage] === '1' && trim($settings[$stage . '_template']) !== '') return true;
        }
        return false;
    }

    public static function sms_field(): void {
        if (!self::sms_available()) return;
        echo '<p class="form-row form-row-wide"><label><input type="checkbox" name="ttos_sms_updates" value="1"> '
            . esc_html__('Text me updates about this order using my billing phone number.', 'takeaway-os') . '</label></p>';
    }

    public static function save_sms_preference($order): void {
        $opted = ($_POST['ttos_sms_updates'] ?? '') === '1' && self::sms_available();
        $order->update_meta_data('_ttos_sms_updates', $opted ? '1' : '0');
    }

    private static function send_order_sms($order, string $status): ?bool {
        if ($order->get_meta('_ttos_sms_updates') !== '1' || !self::sms_available()) return null;
        $phone = $order->get_billing_phone();
        if (!$phone) return null;
        $settings = self::get('sms');
        $template = '';
        if ($status === 'ttos-accepted' && $settings['send_on_accepted'] === '1') $template = $settings['accepted_template'];
        if ($status === 'ttos-ready' && $settings['send_on_ready'] === '1') $template = $settings['ready_template'];
        if ($status === 'ttos-out' && $settings['send_on_out'] === '1') $template = $settings['out_template'];
        if (in_array($status, array('cancelled','failed'), true) && $settings['send_on_cancelled'] === '1') $template = $settings['cancelled_template'];
        if (!$template) return null;
        $message = str_replace(array('{order_id}','{total}','{status}','{name}'), array($order->get_id(), self::money($order->get_total()), wc_get_order_status_name($status), $order->get_billing_first_name()), $template);
        return self::send_sms_message($phone, $message, $status);
    }

    private static function send_sms_message(string $phone, string $message, string $context = 'sms'): bool {
        $settings = self::get('sms');
        if (empty($settings['twilio_sid']) || empty($settings['twilio_token']) || empty($settings['twilio_from'])) { self::log('sms', 'Missing Twilio credentials. No text was sent.'); return false; }
        $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($settings['twilio_sid']) . '/Messages.json';
        $res = wp_safe_remote_post($url, array('timeout'=>15, 'redirection'=>0, 'limit_response_size'=>4096, 'headers'=>array('Authorization'=>'Basic ' . base64_encode($settings['twilio_sid'] . ':' . $settings['twilio_token'])), 'body'=>array('From'=>$settings['twilio_from'], 'To'=>$phone, 'Body'=>$message)));
        if (is_wp_error($res)) { self::log('sms', strtoupper($context) . ' failed (' . sanitize_key($res->get_error_code()) . ').'); return false; }
        $code = (int) wp_remote_retrieve_response_code($res);
        self::log('sms', strtoupper($context) . ' HTTP ' . $code);
        return $code >= 200 && $code < 300;
    }

    private static function log(string $type, string $message): void {
        $log = get_option('ttos_integration_log', array()); if (!is_array($log)) $log = array(); $log[] = array('type'=>$type,'message'=>$message,'time'=>time()); update_option('ttos_integration_log', array_slice($log, -200), false);
    }

    private static function send_test_hooks(): bool {
        $payload = array(
            'source' => 'Takeaway OS',
            'version' => TTOS_VERSION,
            'event' => 'test',
            'order_id' => 0,
            'status' => 'test',
            'epos_status' => 'test',
            'total' => '12.50',
            'currency' => function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : 'GBP',
            'fulfilment' => array('method' => 'collection', 'requested_time' => 'asap'),
            'customer' => array('name'=>'Test Customer','phone'=>'07123456789','email'=>'test@example.com'),
            'items' => array(array('name'=>'Test burger','qty'=>1,'total'=>'8.50','meta'=>array(array('key'=>'Sauce','value'=>'Garlic'))), array('name'=>'Chips','qty'=>1,'total'=>'4.00','meta'=>array())),
        );
        $tool = $_GET['tool'] ?? '';
        if ($tool === 'printer' && TTOS_Feature_Registry::enabled('printer')) return self::post_webhook('printer', self::get('printer'), $payload, 'test', true);
        if ($tool === 'epos_connector' && TTOS_Feature_Registry::enabled('epos_connector')) return self::post_webhook('epos', self::get('epos'), $payload, 'test', true);
        self::log('test', 'No enabled printer or EPOS connection selected.');
        return false;
    }

    public static function shortcode_home_blocks(): string {
        $s = self::get('content');
        return '<section class="ttos-home-blocks"><p class="ttos-eyebrow">' . esc_html($s['hero_eyebrow']) . '</p><h1>' . esc_html($s['hero_title']) . '</h1><p>' . esc_html($s['hero_text']) . '</p><div class="ttos-home-offer"><strong>' . esc_html($s['offer_title']) . '</strong><span>' . esc_html($s['offer_text']) . '</span></div><a class="ttos-order-btn" href="' . esc_url($s['cta_url']) . '">' . esc_html($s['cta_label']) . '</a></section>';
    }

    /** Native pages, not a silently truncated 1000-order snapshot. */
    private static function exportable_orders(): \Generator {
        for ($page = 1; ; $page++) {
  $orders = wc_get_orders(array('type' => 'shop_order', 'limit' => 100, 'page' => $page,
      'return' => 'objects', 'orderby' => 'ID', 'order' => 'ASC'));
  if (!is_array($orders)) throw new RuntimeException('WooCommerce orders could not be loaded.');
  foreach ($orders as $order) yield $order;
  if (count($orders) < 100) break;
        }
    }

    public static function export_orders_csv(): void {
        if (!TTOS_Feature_Registry::enabled('accounting') || !current_user_can('ttos_view_reports') || !check_admin_referer('ttos_export_orders_csv')) wp_die('Not allowed.');
        $rows = array();
        if (TTOS_WooCommerce::active()) {
            foreach (self::exportable_orders() as $o) {
                if (!$o instanceof WC_Order) continue;
                $rows[] = array(
                    $o->get_id(),
                    $o->get_date_created() ? $o->get_date_created()->date('Y-m-d H:i:s') : '',
                    $o->get_status(),
                    $o->get_formatted_billing_full_name(),
                    $o->get_billing_email(),
                    $o->get_billing_phone(),
                    sanitize_key((string) $o->get_meta('_ttos_fulfilment_method')),
                    (string) $o->get_meta('_ttos_requested_time'),
                    $o->get_meta('_ttos_is_preorder') === '1' ? 'yes' : 'no',
                    $o->get_payment_method_title(),
                    $o->get_total(),
                    $o->get_total_tax(),
                    $o->get_shipping_total(),
                );
            }
        }
        self::record_accounting_export($rows ? 'success' : 'warning', sprintf('Orders export generated with %d row(s).', count($rows)), array('rows' => count($rows)));
        self::export_csv('takeaway-orders-' . gmdate('Y-m-d') . '.csv', array('order_id','date','status','customer','email','phone','fulfilment','requested_time','preorder','payment','total','tax','shipping'), $rows);
    }

    public static function export_customers_csv(): void {
        if (!TTOS_Feature_Registry::enabled('crm_pro') || !current_user_can('ttos_view_reports') || !check_admin_referer('ttos_export_customers_csv')) wp_die('Not allowed.');
        $rows = array();
        foreach (self::customer_snapshot() as $email => $c) {
            $rows[] = array($c['name'], $email, $c['orders'], $c['total'], $c['last'], $c['dormant'] ? 'yes' : 'no');
        }
        self::record_accounting_export($rows ? 'success' : 'warning', sprintf('Customers export generated with %d row(s).', count($rows)), array('rows' => count($rows)));
        self::export_csv('takeaway-customers-' . gmdate('Y-m-d') . '.csv', array('name','email','orders','lifetime_value','last_order','dormant'), $rows);
    }

    private static function export_csv(string $filename, array $headers, array $rows): void {
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . sanitize_file_name($filename) . '"');
        $out = fopen('php://output', 'w');
        TTOS_Accounting::write_csv_row($out, $headers);
        foreach ($rows as $row) {
            TTOS_Accounting::write_csv_row($out, $row);
        }
        fclose($out);
        exit;
    }

    private static function record_accounting_export(string $status, string $message, array $context = array()): void {
        $log = get_option('ttos_accounting_export_log', array());
        if (!is_array($log)) {
            $log = array();
        }
        $log[] = array(
            'time'    => time(),
            'status'  => sanitize_key($status),
            'message' => sanitize_text_field($message),
            'context' => $context,
        );
        update_option('ttos_accounting_export_log', array_slice($log, -50), false);
    }

    private static function accounting_export_log_table(): void {
        $log = get_option('ttos_accounting_export_log', array());
        if (!is_array($log) || !$log) {
            echo '<p class="ttos-muted">No accounting exports logged yet.</p>';
            return;
        }
        echo '<h3>Recent export activity</h3><table class="ttos-table"><thead><tr><th>Time</th><th>Status</th><th>Message</th></tr></thead><tbody>';
        foreach (array_reverse(array_slice($log, -5)) as $row) {
            $status = (string) ($row['status'] ?? 'info');
            $class = $status === 'success' ? 'ttos-good' : ($status === 'warning' ? 'ttos-warn' : 'ttos-bad');
            echo '<tr><td>' . esc_html(date_i18n('d M Y H:i', (int) ($row['time'] ?? time()))) . '</td><td><span class="' . esc_attr($class) . '">' . esc_html(ucfirst($status)) . '</span></td><td>' . esc_html((string) ($row['message'] ?? '')) . '</td></tr>';
        }
        echo '</tbody></table>';
    }
}
