<?php

defined('ABSPATH') || exit;

/**
 * Production polish layer: checkout, handover, go-live, logs and owner-safe operations.
 */
final class TTOS_Operations {
    public static function hooks(): void {
        add_action('admin_menu', array(__CLASS__, 'menu'), 25);
        add_action('admin_init', array(__CLASS__, 'handle_posts'));
        add_action('admin_menu', array(__CLASS__, 'client_menu_lockdown'), 999);
        add_filter('body_class', array(__CLASS__, 'front_body_class'));

        add_action('template_redirect', array(__CLASS__, 'handle_fulfilment_selection'), 5);
        add_action('wp', array(__CLASS__, 'maybe_hide_product_purchase'));
        add_action('woocommerce_checkout_update_order_review', array(__CLASS__, 'sync_checkout_method'), 5);
        add_filter('woocommerce_cart_needs_shipping', array(__CLASS__, 'needs_delivery_shipping'));
        add_filter('woocommerce_package_rates', array(__CLASS__, 'delivery_shipping_rates'));
        add_filter('woocommerce_checkout_fields', array(__CLASS__, 'checkout_fields'));
        add_filter('woocommerce_checkout_get_value', array(__CLASS__, 'checkout_postcode'), 10, 2);
        add_filter('woocommerce_update_order_review_fragments', array(__CLASS__, 'checkout_time_fragment'));
        add_filter('woocommerce_add_to_cart_validation', array(__CLASS__, 'validate_add_to_cart_window'), 5, 3);
        add_action('woocommerce_checkout_process', array(__CLASS__, 'sync_posted_checkout_method'), 5);
        add_action('woocommerce_checkout_process', array(__CLASS__, 'validate_checkout'));
        add_action('woocommerce_store_api_checkout_update_order_from_request', array(__CLASS__, 'validate_store_api_ordering'));
        add_action('woocommerce_after_checkout_validation', array(__CLASS__, 'validate_delivery_destination'), 10, 2);
        add_action('woocommerce_after_checkout_validation', array(__CLASS__, 'validate_shipping_service'), 10, 2);
        add_action('woocommerce_checkout_create_order', array(__CLASS__, 'save_order_meta'), 20, 2);
        add_action('woocommerce_admin_order_data_after_billing_address', array(__CLASS__, 'admin_order_meta'));
        add_filter('woocommerce_email_order_meta_fields', array(__CLASS__, 'email_order_meta'), 20, 3);
        add_filter('woocommerce_order_get_shipping_method', array(__CLASS__, 'shipping_method_label'), 20, 2);

        add_action('woocommerce_order_status_changed', array(__CLASS__, 'log_order_status'), 30, 4);
        add_action('woocommerce_new_order', array(__CLASS__, 'log_new_order'), 30, 2);

        add_shortcode('takeaway_go_live_checklist', array(__CLASS__, 'shortcode_go_live'));
        add_shortcode('takeaway_open_status', array(__CLASS__, 'shortcode_open_status'));
    }

    public static function defaults(): array {
        return array(
            'checkout' => array(
                'force_choice' => '1',
                'default_method' => 'delivery',
                'time_mode' => 'asap_or_slot',
                'slot_interval' => '15',
                'slot_limit' => '0',
                'lead_time_delivery' => '35',
                'lead_time_collection' => '20',
                'max_days_ahead' => '2',
                'preorder_enabled' => '0',
                'delivery_label' => 'Delivery',
                'collection_label' => 'Collection',
            ),
            'handover' => array(
                'client_mode' => '0',
                'hide_wordpress_menus' => '1',
                'show_woo_to_owner' => '0',
                'lock_notice' => 'This site is in client mode. Contact your developer to change paid modules or advanced WordPress settings.',
            ),
            'go_live' => array(
                'test_order_done' => '0',
                'test_email_done' => '0',
                'test_payment_done' => '0',
                'legal_pages_done' => '0',
                'allergens_done' => '0',
                'domain_done' => '0',
                'backup_done' => '0',
            ),
        );
    }

    public static function get(string $section = '', $key = null) {
        $settings = wp_parse_args(get_option('ttos_operations_settings', array()), self::defaults());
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
        update_option('ttos_operations_settings', $settings, false);
    }

    public static function menu(): void {
        add_submenu_page('takeaway-os', 'Operations', 'Operations', 'ttos_manage_settings', 'takeaway-os-operations', array(__CLASS__, 'page_operations'));
        add_submenu_page('takeaway-os', 'Go Live', 'Go Live', 'ttos_modules', 'takeaway-os-golive', array(__CLASS__, 'page_go_live'));
    }

    public static function handle_posts(): void {
        if (!is_admin() || empty($_POST['ttos_action'])) return;
        if (!current_user_can('ttos_manage_settings')) return;
        $action = sanitize_key(wp_unslash($_POST['ttos_action']));
        if (strpos($action, 'operations_') !== 0 && strpos($action, 'golive_') !== 0) return;
        if (strpos($action, 'golive_') === 0 && !current_user_can('ttos_modules')) return;
        check_admin_referer('ttos_' . $action);

        if ($action === 'operations_save_checkout') {
            $raw = wp_unslash($_POST['operations']['checkout'] ?? array());
            self::update_section('checkout', array(
                'force_choice' => !empty($raw['force_choice']) ? '1' : '0',
                'default_method' => in_array(($raw['default_method'] ?? 'delivery'), array('delivery','collection'), true) ? $raw['default_method'] : 'delivery',
                'time_mode' => in_array(($raw['time_mode'] ?? 'asap_or_slot'), array('asap','slot','asap_or_slot'), true) ? $raw['time_mode'] : 'asap_or_slot',
                'slot_limit' => (string) min(999, absint($raw['slot_limit'] ?? 0)),
                'slot_interval' => (string) max(5, absint($raw['slot_interval'] ?? 15)),
                'lead_time_delivery' => (string) max(0, absint($raw['lead_time_delivery'] ?? 35)),
                'lead_time_collection' => (string) max(0, absint($raw['lead_time_collection'] ?? 20)),
                'max_days_ahead' => (string) max(0, absint($raw['max_days_ahead'] ?? 2)),
                'preorder_enabled' => !empty($raw['preorder_enabled']) ? '1' : '0',
                'delivery_label' => sanitize_text_field($raw['delivery_label'] ?? 'Delivery'),
                'collection_label' => sanitize_text_field($raw['collection_label'] ?? 'Collection'),
            ));
            self::redirect('checkout-saved', 'checkout');
        }

        if ($action === 'operations_save_handover' && current_user_can('manage_options')) {
            $raw = wp_unslash($_POST['operations']['handover'] ?? array());
            self::update_section('handover', array(
                'client_mode' => !empty($raw['client_mode']) ? '1' : '0',
                'hide_wordpress_menus' => !empty($raw['hide_wordpress_menus']) ? '1' : '0',
                'show_woo_to_owner' => !empty($raw['show_woo_to_owner']) ? '1' : '0',
                'lock_notice' => sanitize_textarea_field($raw['lock_notice'] ?? ''),
            ));
            self::redirect('handover-saved', 'handover');
        }

        if ($action === 'golive_save') {
            $raw = wp_unslash($_POST['golive'] ?? array());
            $clean = array();
            foreach (self::defaults()['go_live'] as $key => $default) $clean[$key] = !empty($raw[$key]) ? '1' : '0';
            self::update_section('go_live', $clean);
            self::redirect('golive-saved', '', 'takeaway-os-golive');
        }

        if ($action === 'golive_clear_logs' && current_user_can('manage_options')) {
            delete_option('ttos_operations_log');
            delete_option('ttos_integration_log');
            self::redirect('logs-cleared', 'logs', 'takeaway-os-golive');
        }
    }

    private static function redirect(string $notice, string $anchor = '', string $page = 'takeaway-os-operations'): void {
        $url = add_query_arg(array('page' => $page, 'ttos_notice' => $notice), admin_url('admin.php'));
        if ($anchor) $url .= '#' . sanitize_key($anchor);
        wp_safe_redirect($url);
        exit;
    }

    public static function page_operations(): void {
        $staff = current_user_can('ttos_modules');
        self::shell_start($staff ? 'Operations' : 'Checkout & preorders', 'Set service times and how far ahead customers can order.', 'takeaway-os-operations');
        self::checkout_panel();
        if ($staff) {
            self::handover_panel();
            self::status_panel();
            self::system_check_panel();
        }
        self::shell_end();
    }

    public static function page_go_live(): void {
        self::shell_start('Go Live', 'Final launch checklist, system status, logs and export links.', 'takeaway-os-golive');
        self::go_live_panel();
        self::logs_panel();
        self::shell_end();
    }

    private static function shell_start(string $title, string $subtitle = '', string $active = 'takeaway-os-operations'): void {
        TTOS_Admin_Shell::render_start(array(
            'title' => $title,
            'subtitle' => $subtitle,
            'active' => $active,
        ));
        if (!empty($_GET['ttos_notice'])) echo '<div class="ttos-notice">' . esc_html(ucfirst(str_replace('-', ' ', sanitize_key($_GET['ttos_notice'])))) . '</div>';
    }

    private static function shell_end(): void { TTOS_Admin_Shell::render_end(); }

    private static function nav(): void {
        TTOS_Admin_Shell::render_primary_nav(TTOS_Admin_Shell::current_page());
    }

    private static function checkout_panel(): void {
        $s = self::get('checkout');
        echo '<section id="checkout" class="ttos-card"><h2>Takeaway checkout flow</h2><p class="ttos-muted">Adds delivery/collection and requested time fields to WooCommerce checkout, then saves them onto the order for kitchen, email and integrations.</p><form method="post">';
        wp_nonce_field('ttos_operations_save_checkout');
        echo '<input type="hidden" name="ttos_action" value="operations_save_checkout"><div class="ttos-grid ttos-grid-3">';
        self::select('Default method', 'operations[checkout][default_method]', $s['default_method'], array('delivery'=>'Delivery','collection'=>'Collection'));
        self::select('Time mode', 'operations[checkout][time_mode]', $s['time_mode'], array('asap_or_slot'=>'ASAP or selected time','asap'=>'ASAP only','slot'=>'Selected time only'));
        self::field('Orders per 15 minutes (0 for unlimited)', 'operations[checkout][slot_limit]', $s['slot_limit'], 'number');
        echo '<p>With a limit, delivery and collection share timed slots. Customers must choose a time. ASAP and the interval below apply only without a limit.</p>';
        self::field('Slot interval minutes', 'operations[checkout][slot_interval]', $s['slot_interval'], 'number');
        self::field('Delivery lead time mins', 'operations[checkout][lead_time_delivery]', $s['lead_time_delivery'], 'number');
        self::field('Collection lead time mins', 'operations[checkout][lead_time_collection]', $s['lead_time_collection'], 'number');
        self::field('Max days ahead', 'operations[checkout][max_days_ahead]', $s['max_days_ahead'], 'number');
        self::field('Delivery label', 'operations[checkout][delivery_label]', $s['delivery_label']);
        self::field('Collection label', 'operations[checkout][collection_label]', $s['collection_label']);
        echo '</div><label class="ttos-check"><input type="checkbox" name="operations[checkout][force_choice]" value="1" ' . checked($s['force_choice'], '1', false) . '> Require customer to choose delivery or collection</label>';
        echo '<label class="ttos-check"><input type="checkbox" name="operations[checkout][preorder_enabled]" value="1" ' . checked($s['preorder_enabled'], '1', false) . '> Allow customers to place preorders when the shop is currently closed</label><button class="ttos-button">Save checkout flow</button></form></section>';
    }

    private static function handover_panel(): void {
        if (!current_user_can('manage_options')) return;
        $s = self::get('handover');
        echo '<section id="handover" class="ttos-card"><h2>Client handover mode</h2><p class="ttos-muted">Keeps restaurant users inside the Takeaway OS cockpit. Full Administrators can still access WordPress.</p><form method="post">';
        wp_nonce_field('ttos_operations_save_handover');
        echo '<input type="hidden" name="ttos_action" value="operations_save_handover">';
        echo '<label class="ttos-check"><input type="checkbox" name="operations[handover][client_mode]" value="1" ' . checked($s['client_mode'], '1', false) . '> Enable client mode</label>';
        echo '<label class="ttos-check"><input type="checkbox" name="operations[handover][hide_wordpress_menus]" value="1" ' . checked($s['hide_wordpress_menus'], '1', false) . '> Hide normal WordPress/Woo menus for non-admin restaurant users</label>';
        echo '<label class="ttos-check"><input type="checkbox" name="operations[handover][show_woo_to_owner]" value="1" ' . checked($s['show_woo_to_owner'], '1', false) . '> Allow owner role to see WooCommerce menus</label>';
        echo '<label>Client-mode notice<textarea name="operations[handover][lock_notice]" rows="3">' . esc_textarea($s['lock_notice']) . '</textarea></label>';
        echo '<button class="ttos-button">Save handover mode</button></form></section>';
    }

    private static function status_panel(): void {
        echo '<section class="ttos-card"><h2>Operational status</h2><div class="ttos-grid ttos-grid-4">';
        $state = self::ordering_state();
        self::metric('WooCommerce', TTOS_WooCommerce::active() ? 'Active' : 'Missing');
        self::metric('Checkout pages', self::page_ready_count() . ' ready');
        self::metric('Client mode', self::get('handover','client_mode') === '1' ? 'On' : 'Off');
        self::metric('Open status', $state['label']);
        echo '</div></section>';
    }

    private static function go_live_panel(): void {
        $s = self::get('go_live');
        $items = array(
            'test_order_done' => 'Place a full test order', 'test_email_done' => 'Confirm order emails deliver', 'test_payment_done' => 'Confirm card/cash payment setup',
            'legal_pages_done' => 'Terms, privacy, cookies and accessibility checked', 'allergens_done' => 'Allergens checked on menu items', 'domain_done' => 'Domain/SSL/live URL checked', 'backup_done' => 'Backup/snapshot taken before launch'
        );
        echo '<section class="ttos-card"><h2>Launch checklist</h2><form method="post">';
        wp_nonce_field('ttos_golive_save');
        echo '<input type="hidden" name="ttos_action" value="golive_save"><div class="ttos-check-grid ttos-golive-grid">';
        foreach ($items as $key => $label) echo '<label><input type="checkbox" name="golive[' . esc_attr($key) . ']" value="1" ' . checked($s[$key], '1', false) . '> ' . esc_html($label) . '</label>';
        echo '</div><button class="ttos-button">Save checklist</button></form></section>';
        self::go_live_score($s, count($items));
        self::system_check_panel();
    }

    private static function go_live_score(array $s, int $total): void {
        $done = 0; foreach (self::defaults()['go_live'] as $key => $v) if (!empty($s[$key]) && $s[$key] === '1') $done++;
        $pct = $total ? round(($done / $total) * 100) : 0;
        echo '<section class="ttos-card"><h2>Launch readiness</h2><div class="ttos-big-progress"><span style="width:' . esc_attr((string) $pct) . '%"></span></div><p><strong>' . esc_html((string) $pct) . '% ready</strong> · ' . esc_html((string) $done) . ' of ' . esc_html((string) $total) . ' launch checks complete.</p></section>';
    }

    private static function logs_panel(): void {
        $ops = get_option('ttos_operations_log', array()); if (!is_array($ops)) $ops = array();
        $integrations = get_option('ttos_integration_log', array()); if (!is_array($integrations)) $integrations = array();
        echo '<section id="logs" class="ttos-card"><h2>Logs</h2><p class="ttos-muted">Latest order, printer, SMS and EPOS events. Useful when testing with Codex or a staging site.</p><div class="ttos-grid ttos-grid-2"><div><h3>Operations</h3>';
        self::log_table(array_reverse(array_slice($ops, -20)));
        echo '</div><div><h3>Integrations</h3>';
        self::log_table(array_reverse(array_slice($integrations, -20)));
        echo '</div></div>';
        if (current_user_can('manage_options')) { echo '<form method="post">'; wp_nonce_field('ttos_golive_clear_logs'); echo '<input type="hidden" name="ttos_action" value="golive_clear_logs"><button class="ttos-button ttos-button-dark">Clear logs</button></form>'; }
        echo '</section>';
    }

    private static function log_table(array $rows): void {
        if (!$rows) { echo '<p class="ttos-muted">No logs yet.</p>'; return; }
        echo '<table class="ttos-table"><thead><tr><th>Time</th><th>Type</th><th>Message</th></tr></thead><tbody>';
        foreach ($rows as $row) echo '<tr><td>' . esc_html(date_i18n('d M H:i', (int) ($row['time'] ?? time()))) . '</td><td>' . esc_html($row['type'] ?? 'log') . '</td><td>' . esc_html($row['message'] ?? '') . '</td></tr>';
        echo '</tbody></table>';
    }

    public static function checkout_fields(array $fields): array {
        if (!TTOS_WooCommerce::active()) return $fields;
        $checkout = self::get('checkout');
        $trading = TTOS_Settings::get('trading');
        $options = array();
        if ($trading['delivery_enabled'] === '1') $options['delivery'] = $checkout['delivery_label'];
        if ($trading['collection_enabled'] === '1') $options['collection'] = $checkout['collection_label'];
        if (!$options) return $fields;
        $method = self::current_checkout_method(array_keys($options));
        $fields['order']['ttos_fulfilment_method'] = array(
            'type' => 'select', 'label' => __('Delivery or collection', 'takeaway-os'), 'required' => $checkout['force_choice'] === '1',
            'options' => $options, 'default' => $method, 'priority' => 5,
            'class' => array('form-row-wide', 'update_totals_on_change'),
        );

        $state = self::ordering_state($method);
        $time_options = self::time_slot_options($checkout, $method, $state);
        if (TTOS_Manager_Today::busy_minutes()) {
            $fields['order']['ttos_fulfilment_method']['description'] = __('The kitchen is busy. Allow 15 extra minutes for ASAP orders. Scheduled times already include the delay.', 'takeaway-os');
        }
        $requires_preorder = !empty($state['preorder_required']);
        if ($checkout['time_mode'] !== 'asap' || $requires_preorder || !empty($checkout['slot_limit'])) {
            $fields['order']['ttos_requested_time'] = array(
                'type'     => 'select',
                'label'    => $requires_preorder ? __('Preorder time', 'takeaway-os') : __('Requested time', 'takeaway-os'),
                'required' => $requires_preorder || $checkout['time_mode'] === 'slot' || !empty($checkout['slot_limit']),
                'options'  => $time_options,
                'priority' => 6,
            );
        } else {
            $fields['order']['ttos_requested_time'] = array('type'=>'hidden','default'=>'asap','priority'=>6);
        }
        return $fields;
    }

    public static function checkout_time_fragment(array $fragments): array {
        if (!TTOS_WooCommerce::active() || !WC()->cart || WC()->cart->is_empty()) return $fragments;
        $fields = self::checkout_fields(array());
        $field = $fields['order']['ttos_requested_time'] ?? null;
        if (!$field) return $fragments;

        // WooCommerce has validated the review nonce and saved the method before this filter.
        $posted = array();
        if (is_string($_POST['post_data'] ?? null)) {
            parse_str(wp_unslash($_POST['post_data']), $posted);
        }
        $value = $field['default'] ?? '';
        $requested = $posted['ttos_requested_time'] ?? null;
        if ($field['type'] === 'select' && is_string($requested) && isset($field['options'][$requested])) {
            $value = $requested;
        }
        $field['return'] = true;
        $fragments['#ttos_requested_time_field'] = woocommerce_form_field('ttos_requested_time', $field, $value);
        return $fragments;
    }

    public static function sync_posted_checkout_method(): void {
        self::set_fulfilment_method(wp_unslash($_POST['ttos_fulfilment_method'] ?? ''));
    }

    private static function time_slot_options(array $checkout, string $method, array $state, ?int $now = null): array {
        $now = $now ?? time();
        $limit = (int) ($checkout['slot_limit'] ?? 0);
        $busy = TTOS_Manager_Today::busy_minutes();
        $include_asap = !$limit && $checkout['time_mode'] !== 'slot' && !empty($state['open']) && empty($state['preorder_required']);
        $options = $include_asap ? array('asap' => $busy ? 'ASAP · allow an extra 15 minutes' : 'ASAP') : array('' => __('Choose a time', 'takeaway-os'));
        if (empty($state['open']) && empty($state['preorder_enabled'])) {
            return $options;
        }
        $interval = $limit ? 15 : max(5, (int) $checkout['slot_interval']);
        $days = max(0, (int) $checkout['max_days_ahead']);
        $lead_key = $method === 'collection' ? 'lead_time_collection' : 'lead_time_delivery';
        $start = $now + ((max(0, (int) $checkout[$lead_key]) + $busy) * MINUTE_IN_SECONDS);
        $start = (int) ceil($start / ($interval * 60)) * ($interval * 60);
        $today = (new DateTimeImmutable('@' . $now))->setTimezone(wp_timezone())->setTime(0, 0);
        $end = $today->modify('+' . ($days + 1) . ' days')->getTimestamp();
        $windows = self::service_windows($method, $days + 1, $now);
        $loads = $limit ? self::slot_loads($start, $end) : array();
        for ($ts = $start; $ts < $end && count($options) < 160; $ts += $interval * 60) {
            $inside = false;
            foreach ($windows as $window) {
                if ($ts >= $window['start'] && $ts < $window['end']) { $inside = true; break; }
            }
            if (!$inside) { continue; }
            $key = wp_date('Y-m-d\TH:i', $ts, wp_timezone());
            if ($limit && ($loads[$key] ?? 0) >= $limit) continue;
            $options[$key] = wp_date('D j M, H:i', $ts, wp_timezone());
        }
        return $options;
    }

    /** One query across both services. Include pending payments until WooCommerce releases them. */
    private static function slot_loads(int $start, int $end): array {
        $format = 'Y-m-d\TH:i';
        $range = array(wp_date($format, $start, wp_timezone()), wp_date($format, $end, wp_timezone()));
        $status = array_diff(array_keys(wc_get_order_statuses()), array('wc-cancelled','wc-failed','wc-refunded','wc-checkout-draft'));
        $meta = array(array('key' => '_ttos_requested_time', 'value' => $range, 'compare' => 'BETWEEN'));
        if (class_exists('Automattic\\WooCommerce\\Utilities\\OrderUtil') && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()) {
            $ids = wc_get_orders(array('type' => 'shop_order', 'limit' => -1, 'return' => 'ids', 'status' => array_values($status), 'meta_query' => $meta));
        } else {
            $ids = get_posts(array('post_type' => 'shop_order', 'posts_per_page' => -1, 'fields' => 'ids', 'post_status' => array_values($status), 'meta_query' => $meta));
        }
        $loads = array();
        foreach ($ids as $id) {
            $order = wc_get_order($id);
            if (!$order) continue;
            $key = (string) $order->get_meta('_ttos_requested_time');
            $minute = (int) substr($key, -2);
            $key = substr($key, 0, -2) . sprintf('%02d', $minute - $minute % 15);
            $loads[$key] = ($loads[$key] ?? 0) + 1;
        }
        return $loads;
    }

    public static function validate_checkout(): void {
        if (!TTOS_Feature_Registry::enabled('online_ordering')) {
            wc_add_notice(self::online_ordering_unavailable(), 'error');
            return;
        }
        $trading = TTOS_Settings::get('trading');
        $method = sanitize_key(wp_unslash($_POST['ttos_fulfilment_method'] ?? ''));
        if ($method === '') {
            if (self::get('checkout', 'force_choice') === '1') {
                wc_add_notice(__('Please choose delivery or collection.', 'takeaway-os'), 'error');
                return;
            }
            $method = self::current_checkout_method();
        }
        if (!in_array($method, array('delivery', 'collection'), true)) {
            wc_add_notice(__('Please choose delivery or collection.', 'takeaway-os'), 'error');
            return;
        }
        $state = self::ordering_state($method);
        if ($method === 'delivery' && $trading['delivery_enabled'] !== '1') wc_add_notice(__('Delivery is currently unavailable.', 'takeaway-os'), 'error');
        if ($method === 'collection' && $trading['collection_enabled'] !== '1') wc_add_notice(__('Collection is currently unavailable.', 'takeaway-os'), 'error');
        if (empty($state['open']) && empty($state['preorder_enabled'])) {
            wc_add_notice(self::closed_notice_message($state), 'error');
        }
        if ($method === 'delivery' && function_exists('WC') && WC()->cart) {
            $min = (float) ($trading['min_order'] ?? 0);
            if ($min > 0 && (float) WC()->cart->get_subtotal() < $min) wc_add_notice(sprintf(__('Minimum delivery order is £%s.', 'takeaway-os'), number_format($min, 2)), 'error');
        }
        $time = sanitize_text_field(wp_unslash($_POST['ttos_requested_time'] ?? 'asap'));
        if (!empty($state['preorder_required']) && ($time === '' || $time === 'asap')) {
            wc_add_notice(__('Please choose a preorder time before placing this order.', 'takeaway-os'), 'error');
        }
        if ((self::get('checkout', 'time_mode') === 'slot' || self::get('checkout', 'slot_limit')) && ($time === '' || $time === 'asap')) {
            wc_add_notice(__('Please choose a requested time.', 'takeaway-os'), 'error');
        }
        if ($time !== '' && $time !== 'asap') {
            $options = self::time_slot_options(self::get('checkout'), $method, $state);
            if (!isset($options[$time])) {
                wc_add_notice(__('That requested time is no longer available. Please choose another slot.', 'takeaway-os'), 'error');
            }
        }
    }

    public static function validate_store_api_ordering(): void {
        if (!TTOS_Feature_Registry::enabled('online_ordering')) {
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException('ttos_ordering_disabled', self::online_ordering_unavailable(), 403);
        }
        // Delivery area, minimums, opening hours, requested time and the kitchen ticket details are all
        // checked and saved by the checkout page. A direct API order would skip them, so it is refused
        // unless this shop has deliberately switched to the block checkout.
        if (!self::store_api_checkout_allowed()) {
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException('ttos_use_checkout_page', __('Please place your order on the checkout page.', 'takeaway-os'), 403);
        }
    }

    public static function store_api_checkout_allowed(): bool {
        $page = function_exists('wc_get_page_id') ? (int) wc_get_page_id('checkout') : 0;
        return (bool) apply_filters('ttos_allow_store_api_checkout', $page > 0 && has_block('woocommerce/checkout', $page));
    }

    public static function maybe_hide_product_purchase(): void {
        if (!TTOS_Feature_Registry::enabled('online_ordering') && function_exists('is_product') && is_product()) {
            remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);
        }
    }

    private static function online_ordering_unavailable(): string {
        return __('This shop does not take online orders.', 'takeaway-os');
    }

    /** Validate the destination WooCommerce resolved, not inactive fields in the form. */
    public static function validate_delivery_destination(array $data, $errors): void {
        if (self::current_checkout_method() !== 'delivery') return;
        if (self::covers_delivery_postcode(self::checkout_delivery_postcode($data))) return;
        $errors->add('ttos_delivery_area', __('Sorry, this postcode is outside the current delivery area.', 'takeaway-os'));
    }

    public static function covers_delivery_postcode(string $postcode): bool {
        $allowed = self::postcode_prefixes();
        if (!$allowed) return true;
        foreach ($allowed as $prefix) {
            if (self::postcode_matches($postcode, $prefix)) return true;
        }
        return false;
    }

    /**
     * Does a UK postcode fall under an area the owner typed?
     * "MK" covers every MK district, "MK18" covers MK18 only (not MK1 8AB or MK180),
     * "MK18 1" covers that sector, and a full postcode matches itself.
     */
    public static function postcode_matches(string $postcode, string $prefix): bool {
        $pc = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $postcode));
        $raw = strtoupper(trim(preg_replace('/\s+/', ' ', $prefix)));
        $compact = str_replace(' ', '', $raw);
        if ($pc === '' || $compact === '' || strpos($pc, $compact) !== 0) return false;
        $full = '/^([A-Z]{1,2}[0-9][A-Z0-9]?)([0-9][A-Z]{2})$/';
        // Full postcodes end in digit + two letters; the outward code is the rest.
        $outward = preg_match($full, $pc, $m) ? $m[1] : $pc;
        if (preg_match($full, $compact)) return $pc === $compact;          // "MK18 1AB"
        if (strpos($raw, ' ') !== false) {                                  // sector, "MK18 1"
            return explode(' ', $raw, 2)[0] === $outward;
        }
        if (ctype_alpha($compact)) return preg_replace('/[0-9].*$/', '', $outward) === $compact; // area, "MK"
        return $compact === $outward;                                       // district, "MK18"
    }

    public static function needs_delivery_shipping(bool $needs_shipping): bool {
        return $needs_shipping && self::current_checkout_method() !== 'collection';
    }

    public static function delivery_shipping_rates(array $rates): array {
        if (self::current_checkout_method() !== 'delivery') return $rates;
        return array_filter($rates, static fn($rate) => !in_array($rate->get_method_id(), array('local_pickup', 'pickup_location'), true));
    }

    /** Keep WooCommerce rates and totals authoritative while rejecting incompatible native rates. */
    public static function validate_shipping_service(array $data, $errors): void {
        if (!WC()->cart || !WC()->cart->needs_shipping() || !WC()->session) return;
        $collection = self::current_checkout_method() === 'collection';
        $incompatible = $collection ? array('flat_rate', 'free_shipping') : array('local_pickup', 'pickup_location');
        $chosen = WC()->session->get('chosen_shipping_methods', array());
        foreach (WC()->shipping()->get_packages() as $index => $package) {
            $rate = $package['rates'][$chosen[$index] ?? ''] ?? null;
            if (!$rate || !in_array($rate->get_method_id(), $incompatible, true)) continue;
            $errors->add('ttos_shipping_service', $collection
                ? __('Choose a collection shipping option for this order, or switch to delivery.', 'takeaway-os')
                : __('Choose a delivery shipping option for this order, or switch to collection.', 'takeaway-os'));
            return;
        }
    }

    /** The native checkout has already selected/copied billing or shipping fields. */
    public static function checkout_delivery_postcode(array $data): string {
        $value = $data['shipping_postcode'] ?? '';
        return is_string($value) ? strtoupper(preg_replace('/\s+/', '', $value)) : '';
    }

    private static function basic_postcodes(string $raw): array {
        $out = array();
        foreach (preg_split('/[,\n\r]+/', $raw) as $part) {
            // Keep one space: "MK18 1" is a sector of MK18, "MK181" would be read as a district.
            $part = strtoupper(preg_replace('/\s+/', ' ', trim($part)));
            if ($part && preg_match('/^[A-Z]{1,2}[0-9]/', $part)) $out[] = $part;
        }
        return array_unique($out);
    }

    /** Public accessor for the configured delivery postcode prefixes. */
    public static function postcode_prefixes(): array {
        $trading = TTOS_Settings::get('trading');
        return self::basic_postcodes((string) ($trading['delivery_postcodes'] ?? ''));
    }

    public static function save_order_meta($order, array $data): void {
        $method = sanitize_key(wp_unslash($_POST['ttos_fulfilment_method'] ?? ''));
        $time = sanitize_text_field(wp_unslash($_POST['ttos_requested_time'] ?? 'asap'));
        // Re-check under a lock through the first order save, so concurrent checkouts cannot take the last place.
        $limit = (int) self::get('checkout', 'slot_limit');
        if ($limit) {
            $slot = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $time, wp_timezone());
            if (!$slot || $slot->format('Y-m-d\TH:i') !== $time || (int) $slot->format('i') % 15 !== 0) {
                throw new Exception(__('Please choose a time slot.', 'takeaway-os'));
            }
            $lock = 'slot-' . $time;
            if (!TTOS_Lock::acquire($lock)) throw new Exception(__('The slot is being booked. Please try again.', 'takeaway-os'));
            $unlock = static function () use ($lock) { TTOS_Lock::release($lock); };
            add_action('woocommerce_checkout_order_created', $unlock, 1, 0);
            add_action('shutdown', $unlock, 1, 0);
            $loads = self::slot_loads($slot->getTimestamp(), $slot->getTimestamp() + 899);
            if (($loads[$time] ?? 0) >= $limit) {
                $unlock();
                throw new Exception(__('That slot just filled up. Please choose another time.', 'takeaway-os'));
            }
        }
        if ($method) $order->update_meta_data('_ttos_fulfilment_method', $method);
        if ($time) $order->update_meta_data('_ttos_requested_time', $time);
        if ($time !== '' && $time !== 'asap') {
            $order->update_meta_data('_ttos_is_preorder', '1');
            $order->update_meta_data('_ttos_preorder_for', $time);
        } else {
            $order->delete_meta_data('_ttos_is_preorder');
            $order->delete_meta_data('_ttos_preorder_for');
        }
    }

    public static function admin_order_meta($order): void {
        $method = $order->get_meta('_ttos_fulfilment_method'); $time = $order->get_meta('_ttos_requested_time');
        $preorder = $order->get_meta('_ttos_is_preorder');
        if ($method || $time || $preorder) echo '<p><strong>Takeaway:</strong><br>' . esc_html(ucfirst($method ?: '')) . ($time ? ' · ' . esc_html(self::format_time_value($time)) : '') . ($preorder === '1' ? ' · ' . esc_html__('Pre-order', 'takeaway-os') : '') . '</p>';
    }

    public static function email_order_meta(array $fields, bool $sent_to_admin, $order): array {
        $method = $order->get_meta('_ttos_fulfilment_method'); $time = $order->get_meta('_ttos_requested_time');
        if ($method) $fields['ttos_fulfilment_method'] = array('label'=>'Delivery/collection', 'value'=>ucfirst($method));
        if ($time) $fields['ttos_requested_time'] = array('label'=>'Requested time', 'value'=>self::format_time_value($time));
        if ($order->get_meta('_ttos_is_preorder') === '1') $fields['ttos_preorder'] = array('label'=>'Order type', 'value'=>__('Pre-order', 'takeaway-os'));
        return $fields;
    }

    public static function shipping_method_label(string $label, $order): string {
        if (!$order instanceof WC_Order) return $label;
        $method = $order->get_meta('_ttos_fulfilment_method');
        // Native shipping lines remain visible; fulfilment has its own order meta.
        if ($label !== '') return $label;
        if ($method === 'collection') return 'Collection';
        if ($method === 'delivery') return 'Delivery';
        return $label;
    }

    private static function format_time_value(string $value): string {
        if ($value === 'asap') return 'ASAP';
        $ts = strtotime($value);
        return $ts ? date_i18n('D j M H:i', $ts) : $value;
    }

    public static function log_new_order($order_id, $order = null): void {
        $order = $order ?: (function_exists('wc_get_order') ? wc_get_order($order_id) : null);
        self::log('order', 'New order #' . $order_id . ($order ? ' · ' . wp_strip_all_tags($order->get_formatted_order_total()) : ''));
    }

    public static function log_order_status(int $order_id, string $old, string $new, $order): void {
        self::log('status', 'Order #' . $order_id . ' changed from ' . $old . ' to ' . $new);
    }

    private static function log(string $type, string $message): void {
        $log = get_option('ttos_operations_log', array()); if (!is_array($log)) $log = array();
        $log[] = array('type'=>$type, 'message'=>$message, 'time'=>time());
        update_option('ttos_operations_log', array_slice($log, -200), false);
    }

    public static function client_menu_lockdown(): void {
        if (!is_admin() || current_user_can('manage_options')) return;
        if (self::get('handover','client_mode') !== '1' || self::get('handover','hide_wordpress_menus') !== '1') return;
        remove_menu_page('index.php'); remove_menu_page('edit.php'); remove_menu_page('upload.php'); remove_menu_page('edit.php?post_type=page'); remove_menu_page('edit-comments.php');
        remove_menu_page('themes.php'); remove_menu_page('plugins.php'); remove_menu_page('users.php'); remove_menu_page('tools.php'); remove_menu_page('options-general.php');
        if (self::get('handover','show_woo_to_owner') !== '1') { remove_menu_page('woocommerce'); remove_menu_page('edit.php?post_type=product'); }
    }

    public static function front_body_class(array $classes): array {
        $classes[] = 'takeaway-os-enabled';
        return $classes;
    }

    public static function shortcode_go_live(): string {
        $s = self::get('go_live'); $total = count(self::defaults()['go_live']); $done = 0; foreach (self::defaults()['go_live'] as $k=>$v) if (($s[$k] ?? '0') === '1') $done++;
        return '<div class="ttos-front-card"><h2>Launch readiness</h2><p>' . esc_html((string) $done) . ' / ' . esc_html((string) $total) . ' checks complete.</p></div>';
    }

    public static function shortcode_open_status(): string {
        $state = self::ordering_state();
        $class = !empty($state['open']) ? 'is-open' : (!empty($state['preorder_required']) || !empty($state['preorder_enabled']) ? 'is-preorder' : 'is-closed');
        return '<span class="ttos-open-status ' . esc_attr($class) . '">' . esc_html($state['label']) . '</span>';
    }

    public static function ordering_state(string $method = '', ?int $now = null): array {
        $checkout = self::get('checkout');
        $hours = function_exists('ttos_get_opening_hours') ? ttos_get_opening_hours() : array();
        $method = self::normalise_method($method !== '' ? $method : self::current_checkout_method());
        $preorder_enabled = ($checkout['preorder_enabled'] ?? '0') === '1';
        $state = array(
            'method'            => $method,
            'open'              => false,
            'preorder_enabled'  => $preorder_enabled,
            'preorder_required' => false,
            'next_open_ts'      => 0,
            'label'             => __('Closed right now', 'takeaway-os'),
            'message'           => __('We are currently closed.', 'takeaway-os'),
        );

        if (!TTOS_Feature_Registry::enabled('online_ordering')) {
            $state['preorder_enabled'] = false;
            $state['label'] = self::online_ordering_unavailable();
            return $state;
        }

        if (TTOS_Production::is_paused()) {
            $state['preorder_enabled'] = false;
            $state['label'] = __('Ordering paused', 'takeaway-os');
            $state['message'] = (string) TTOS_Production::get('pause_message');
            return $state;
        }
        $trading = TTOS_Settings::get('trading');
        if (($trading[$method . '_enabled'] ?? '0') !== '1') {
            $state['preorder_enabled'] = false;
            $state['message'] = __('This fulfilment method is unavailable.', 'takeaway-os');
            return $state;
        }
        if (($hours['temporary_closure'] ?? '0') === '1') {
            $state['preorder_enabled'] = false;
            $message = trim((string) ($hours['temporary_closure_message'] ?? ''));
            if ($message !== '') {
                $state['label'] = $message;
                $state['message'] = $message;
            }
            return $state;
        }

        $override = sanitize_key((string) ($hours['override'] ?? 'normal'));
        if ($override === 'force_open') {
            $state['open'] = true;
            $state['label'] = __('Open now', 'takeaway-os');
            $state['message'] = __('We are currently accepting orders.', 'takeaway-os');
            return $state;
        }
        if ($override === 'preorder') {
            $state['preorder_enabled'] = true;
            $state['preorder_required'] = true;
            $state['label'] = __('Pre-order open', 'takeaway-os');
            $state['message'] = __('Please choose a scheduled time for your order.', 'takeaway-os');
            return $state;
        }
        if ($override === 'force_closed') {
            $state['label'] = __('Closed today', 'takeaway-os');
            $state['message'] = __('We are not taking orders right now.', 'takeaway-os');
            $state['preorder_enabled'] = false;
            return $state;
        }

        $now = $now ?? time();
        $windows = self::service_windows($method, 8, $now);
        foreach ($windows as $window) {
            if ($now >= $window['start'] && $now < $window['end']) {
                $state['open'] = true;
                $state['label'] = sprintf(__('Open until %s', 'takeaway-os'), wp_date('H:i', $window['end'], wp_timezone()));
                $state['message'] = __('We are currently accepting orders.', 'takeaway-os');
                return $state;
            }
            if ($window['start'] > $now) {
                $state['next_open_ts'] = (int) $window['start'];
                break;
            }
        }

        if ($state['next_open_ts'] > 0) {
            $state['label'] = sprintf(__('Next opening: %s', 'takeaway-os'), wp_date('D j M, H:i', $state['next_open_ts'], wp_timezone()));
            $state['message'] = sprintf(__('We reopen at %s.', 'takeaway-os'), wp_date('D j M, H:i', $state['next_open_ts'], wp_timezone()));
        }

        if (!$state['open'] && $state['preorder_enabled']) {
            $state['preorder_required'] = true;
            $state['label'] = __('Pre-order open', 'takeaway-os');
            $state['message'] = __('We are closed for immediate orders, but preorders are available.', 'takeaway-os');
        }

        return $state;
    }

    public static function can_accept_menu_orders(): bool {
        $state = self::ordering_state();
        return !empty($state['open']) || !empty($state['preorder_enabled']);
    }

    public static function validate_add_to_cart_window(bool $passed, int $product_id, int $quantity): bool {
        $state = self::ordering_state();
        if (!empty($state['open']) || !empty($state['preorder_enabled'])) {
            return $passed;
        }
        if (function_exists('wc_add_notice')) {
            wc_add_notice(TTOS_Feature_Registry::enabled('online_ordering') ? self::closed_notice_message($state) : self::online_ordering_unavailable(), 'error');
        }
        return false;
    }

    private static function is_open_now(): bool {
        $state = self::ordering_state();
        return !empty($state['open']);
    }

    private static function page_ready_count(): string {
        $count = 0;
        foreach (array('woocommerce_cart_page_id','woocommerce_checkout_page_id','woocommerce_myaccount_page_id') as $opt) {
            if ((int) get_option($opt) > 0) {
                $count++;
            }
        }
        return $count . '/3';
    }

    private static function system_check_panel(): void {
        if (!class_exists('TTOS_Hardening')) {
            return;
        }
        $checks = TTOS_Hardening::system_checks();
        echo '<section class="ttos-card"><h2>Critical system check</h2><p class="ttos-muted">Pre-flight checks for client handover. Fix anything marked critical before launch.</p><table class="ttos-table"><thead><tr><th>Status</th><th>Check</th><th>Detail</th></tr></thead><tbody>';
        foreach ($checks as $check) {
            $state = $check['status'] ?? 'warn';
            $class = $state === 'ok' ? 'ttos-good' : ($state === 'critical' ? 'ttos-bad' : 'ttos-warn');
            $label = $state === 'ok' ? 'OK' : ($state === 'critical' ? 'Critical' : 'Warning');
            echo '<tr><td><span class="' . esc_attr($class) . '">' . esc_html($label) . '</span></td><td><strong>' . esc_html($check['label'] ?? '') . '</strong></td><td>' . esc_html($check['message'] ?? '') . '</td></tr>';
        }
        echo '</tbody></table></section>';
    }

    private static function metric(string $label, string $value): void { echo '<section class="ttos-metric"><span>' . esc_html($label) . '</span><strong>' . esc_html($value) . '</strong></section>'; }
    private static function field(string $label, string $name, $value = '', string $type = 'text'): void { echo '<label>' . esc_html($label) . '<input type="' . esc_attr($type) . '" name="' . esc_attr($name) . '" value="' . esc_attr((string) $value) . '"></label>'; }
    private static function select(string $label, string $name, string $value, array $options): void { echo '<label>' . esc_html($label) . '<select name="' . esc_attr($name) . '">'; foreach ($options as $k=>$v) echo '<option value="' . esc_attr($k) . '" ' . selected($value, $k, false) . '>' . esc_html($v) . '</option>'; echo '</select></label>'; }

    private static function normalise_method(string $method): string {
        return $method === 'collection' ? 'collection' : 'delivery';
    }

    /** The same available choices used by checkout and the menu form. */
    public static function available_fulfilment_methods(): array {
        if (!TTOS_Feature_Registry::enabled('online_ordering')) return array();
        $trading = TTOS_Settings::get('trading');
        $methods = array();
        foreach (array('delivery', 'collection') as $method) {
            if (($trading[$method . '_enabled'] ?? '0') === '1') $methods[] = $method;
        }
        return $methods;
    }

    /** Read the existing WooCommerce session; do not create a session on page views. */
    public static function current_checkout_method(array $allowed = array()): string {
        $allowed = $allowed ?: self::available_fulfilment_methods();
        if (!$allowed) return '';
        $method = is_string($_POST['ttos_fulfilment_method'] ?? null)
            ? wp_unslash($_POST['ttos_fulfilment_method']) : '';
        if (!in_array($method, $allowed, true) && function_exists('WC') && WC()->session) {
            $method = WC()->session->get('ttos_fulfilment_method', '');
        }
        if (!in_array($method, $allowed, true) && function_exists('ttos_get_opening_hours')) {
            $hours = ttos_get_opening_hours();
            $method = $hours['default_fulfilment'] ?? '';
        }
        if (!in_array($method, $allowed, true)) $method = self::get('checkout', 'default_method');
        return in_array($method, $allowed, true) ? $method : (string) reset($allowed);
    }

    /** Writes only our existing preference, never shipping rates, totals or payments. */
    public static function set_fulfilment_method($method): bool {
        if (!is_string($method) || !in_array($method, self::available_fulfilment_methods(), true)
            || !function_exists('WC') || !WC()->session) return false;
        if (WC()->session->get('ttos_fulfilment_method') !== $method) {
            WC()->session->__unset('ttos_confirmed_fulfilment');
        }
        WC()->session->set('ttos_fulfilment_method', $method);
        return true;
    }

    public static function confirmed_fulfilment(): string {
        if (!function_exists('WC') || !WC()->session) return '';
        $method = (string) WC()->session->get('ttos_confirmed_fulfilment', '');
        if (!in_array($method, self::available_fulfilment_methods(), true)) return '';
        $state = self::ordering_state($method);
        if (!$state['open'] && !$state['preorder_enabled']) return '';
        if ($method === 'collection') return $method;
        $postcode = (string) WC()->session->get('ttos_order_postcode', '');
        return $postcode !== '' && self::covers_delivery_postcode($postcode) ? $method : '';
    }

    /** WooCommerce has already checked its own update-order-review nonce. */
    public static function sync_checkout_method($post_data): void {
        if (!is_string($post_data)) return;
        $posted = array();
        parse_str($post_data, $posted);
        self::set_fulfilment_method($posted['ttos_fulfilment_method'] ?? null);
    }

    /** Ordinary POST/redirect/GET: it also works with JavaScript disabled. */
    public static function handle_fulfilment_selection(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || ($_POST['ttos_action'] ?? '') !== 'select_fulfilment') return;
        $nonce = is_string($_POST['ttos_fulfilment_nonce'] ?? null)
            ? wp_unslash($_POST['ttos_fulfilment_nonce']) : '';
        if (!wp_verify_nonce($nonce, 'ttos_select_fulfilment')) {
            wp_die(__('Your selection was not saved. Return to the menu, reload it and try again.', 'takeaway-os'), '', array('response' => 403));
        }
        if (!function_exists('WC') || !WC()->session) {
            wp_die(__('Ordering is temporarily unavailable. Please try again.', 'takeaway-os'), '', array('response' => 503));
        }
        $method = is_string($_POST['ttos_fulfilment_method'] ?? null)
            ? wp_unslash($_POST['ttos_fulfilment_method']) : null;
        if (!in_array($method, self::available_fulfilment_methods(), true)) {
            self::fulfilment_error('unavailable_method', __('This order type is unavailable. Please choose another option.', 'takeaway-os'));
        }
        $confirm = ($_POST['ttos_confirm'] ?? '') === '1';
        $postcode = '';
        if ($method === 'delivery' && is_string($_POST['ttos_postcode'] ?? null)) {
            $country = wc_get_base_location()['country'] ?? '';
            $postcode = wc_format_postcode(wp_unslash($_POST['ttos_postcode']), $country);
            if ($postcode !== '' && !WC_Validation::is_postcode($postcode, $country)) {
                self::fulfilment_error('invalid_postcode', __('Enter a valid delivery postcode.', 'takeaway-os'));
            }
        }
        if ($confirm && $method === 'delivery' && $postcode === '') {
            self::fulfilment_error('invalid_postcode', __('Enter a valid delivery postcode.', 'takeaway-os'));
        }
        if ($postcode !== '' && !self::covers_delivery_postcode($postcode)) {
            $message = in_array('collection', self::available_fulfilment_methods(), true)
                ? __('We do not deliver to this postcode. You can choose collection instead.', 'takeaway-os')
                : __('We do not deliver to this postcode.', 'takeaway-os');
            self::fulfilment_error('outside_delivery_area', $message);
        }
        if ($confirm) {
            $state = self::ordering_state($method);
            if (!$state['open'] && !$state['preorder_enabled']) {
                self::fulfilment_error('closed', self::closed_notice_message($state));
            }
        }
        if (!self::set_fulfilment_method($method)) {
            self::fulfilment_error('unavailable_method', __('This order type is unavailable. Please choose another option.', 'takeaway-os'));
        }
        if ($postcode !== '') {
            WC()->session->set('ttos_order_postcode', $postcode);
        }
        if ($confirm || $method === 'collection' || $postcode !== '') {
            WC()->session->set('ttos_confirmed_fulfilment', $method);
        }
        // Retain a guest's choice even before their first item is added.
        WC()->session->set_customer_session_cookie(true);
        nocache_headers();
        if (($_POST['ttos_async'] ?? '') === '1') {
            wp_send_json_success(array('method' => $method));
        }
        $destination = wc_get_page_permalink('shop');
        if (($_POST['ttos_menu_entry'] ?? '') === '1' && class_exists('TT_Renderer')) {
            $renderer = new TT_Renderer();
            $must_sign_in = !is_user_logged_in() && get_option('woocommerce_enable_guest_checkout') === 'no';
            $destination = $must_sign_in ? add_query_arg('tt_from', 'order', $renderer->url('account')) : $renderer->url('browse');
        }
        wp_safe_redirect($destination, 303);
        exit;
    }

    private static function fulfilment_error(string $code, string $message): void {
        nocache_headers();
        if (($_POST['ttos_async'] ?? '') === '1') {
            wp_send_json_error(array('code' => $code, 'message' => $message), 400);
        }
        wp_die(esc_html($message), '', array('response' => 400, 'back_link' => true));
    }

    /** Use the postcode entered at the start of this delivery without updating the customer's saved address. */
    public static function checkout_postcode($value, string $input) {
        if (($input === 'billing_postcode' || $input === 'shipping_postcode') && $value === null
            && function_exists('WC') && WC()->session && self::current_checkout_method() === 'delivery') {
            $postcode = (string) WC()->session->get('ttos_order_postcode', '');
            if ($postcode !== '') return $postcode;
        }
        return $value;
    }

    private static function closed_notice_message(array $state): string {
        if (!empty($state['next_open_ts'])) {
            return sprintf(__('We are currently closed. Next opening time: %s.', 'takeaway-os'), wp_date('D j M, H:i', (int) $state['next_open_ts'], wp_timezone()));
        }
        return __('We are currently closed and not accepting orders right now.', 'takeaway-os');
    }

    private static function time_is_inside_service_window(int $timestamp, string $method): bool {
        foreach (self::service_windows($method, 8) as $window) {
            if ($timestamp >= $window['start'] && $timestamp < $window['end']) {
                return true;
            }
        }
        return false;
    }

    public static function has_service_hours(string $method): bool {
        return (bool) self::service_windows($method, 7);
    }

    private static function service_windows(string $method, int $days_ahead = 8, ?int $now = null): array {
        if (!function_exists('ttos_get_opening_hours')) {
            return array();
        }
        $hours = ttos_get_opening_hours();
        $days = is_array($hours['days'] ?? null) ? $hours['days'] : array();
        $timezone = wp_timezone();
        $base = (new DateTimeImmutable('@' . ($now ?? time())))->setTimezone($timezone)->setTime(0, 0);
        $windows = array();

        for ($offset = -1; $offset <= $days_ahead; $offset++) {
            $day = $base->modify(($offset >= 0 ? '+' : '') . $offset . ' day');
            $key = strtolower($day->format('l'));
            $row = is_array($days[$key] ?? null) ? $days[$key] : array();
            if (($row['closed'] ?? '0') === '1') {
                continue;
            }
            $open = '';
            $close = '';
            if ($method === 'collection' && !empty($row['collection_open']) && !empty($row['collection_close'])) {
                $open = (string) $row['collection_open'];
                $close = (string) $row['collection_close'];
            } elseif ($method === 'delivery' && !empty($row['delivery_open']) && !empty($row['delivery_close'])) {
                $open = (string) $row['delivery_open'];
                $close = (string) $row['delivery_close'];
            } else {
                $open = (string) ($row['open'] ?? '');
                $close = (string) ($row['close'] ?? '');
            }
            if ($open === '' || $close === '') {
                continue;
            }
            $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $day->format('Y-m-d') . ' ' . $open, $timezone);
            $end = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $day->format('Y-m-d') . ' ' . $close, $timezone);
            if (!$start || !$end) {
                continue;
            }
            if ($end <= $start) {
                $end = $end->modify('+1 day');
            }
            $windows[] = array(
                'start' => $start->getTimestamp(),
                'end'   => $end->getTimestamp(),
            );
        }

        usort($windows, function (array $a, array $b): int {
            return $a['start'] <=> $b['start'];
        });
        return $windows;
    }
}
