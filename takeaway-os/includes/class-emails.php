<?php

defined('ABSPATH') || exit;

/** One branded shell for WooCommerce and Takeaway messages. WooCommerce still owns order and account email events. */
final class TTOS_Emails {
    public const PAGE = 'takeaway-os-emails';
    private const CAP = 'ttos_manage_settings';
    private const UPDATES = 'ttos_email_tracking_updates';
    private const STAGE_JOB = 'ttos_mail_kitchen_update';
    private const SHOP_INBOX = 'ttos_client_shop_inbox';
    private const SHOP_EVENTS = array('new_order', 'cancelled_order', 'failed_order');

    public static function hooks(): void {
        TTOS_Mail_Log::hooks();
        add_filter('wc_get_template', array(__CLASS__, 'template'), 30, 2);
        add_filter('woocommerce_email_styles', array(__CLASS__, 'styles'), 30);
        add_filter('woocommerce_email_from_name', array(__CLASS__, 'from_name'), 30);
        add_filter('woocommerce_email_from_address', array(__CLASS__, 'from_address'), 30);
        add_filter('woocommerce_email_headers', array(__CLASS__, 'customer_reply_to'), 30, 4);
        foreach (self::SHOP_EVENTS as $event) {
            add_filter('woocommerce_email_recipient_' . $event, array(__CLASS__, 'hold_inherited_recipient'), 30);
        }
        foreach (array('customer_processing_order', 'customer_completed_order', 'customer_on_hold_order', 'customer_refunded_order') as $event) {
            add_filter('woocommerce_email_additional_content_' . $event, array(__CLASS__, 'additional_content'), 30, 3);
        }
        add_action('woocommerce_email_after_order_table', array(__CLASS__, 'order_action'), 30, 4);
        add_action('woocommerce_email_sent', array(__CLASS__, 'record_woo'), 10, 3);
        // Match WooCommerce's native new-order transitions, including paid retries.
        foreach (array('pending', 'failed', 'cancelled') as $previous) {
            foreach (array('processing', 'completed', 'on-hold') as $current) {
                add_action('woocommerce_order_status_' . $previous . '_to_' . $current, array(__CLASS__, 'expect_shop_email'), 5, 2);
            }
        }
        add_action('ttos_kitchen_status_changed', array(__CLASS__, 'schedule_stage'), 20, 4);
        add_action(self::STAGE_JOB, array(__CLASS__, 'send_stage'), 10, 2);
        add_action('rest_api_init', array(__CLASS__, 'register_health_route'));
        add_action('admin_menu', array(__CLASS__, 'menu'), 24);
        add_action('admin_post_ttos_email_preview', array(__CLASS__, 'preview'));
        add_action('admin_post_ttos_email_settings', array(__CLASS__, 'save_settings'));
        add_action('admin_post_ttos_launchpad_email_test', array(__CLASS__, 'launchpad_test'));
    }

    public static function brand(): array {
        $business = TTOS_Settings::get('business');
        $public = get_option(TTOS_Site_Content::OPTION, array());
        $details = is_array($public) ? (array) ($public['business_info'] ?? array()) : array();
        $setup = TTOS_Settings::get('branding');
        $record = (array) get_option('ttos_storefront', array());
        $recipe = (array) get_option('tt_client_recipe', array());
        $preset = !empty($record['look']) && ($recipe['key'] ?? '') === $record['look'] ? (array) ($recipe['brand'] ?? array()) : array();
        $design = array_replace($preset, (array) ($record['brand'] ?? array()));
        $address = array();
        foreach (array('address_1', 'address_2', 'town', 'postcode') as $key) {
            $value = sanitize_text_field((string) ($details[$key] ?? '')) ?: sanitize_text_field((string) ($business[$key] ?? ''));
            if ($value !== '') {
                $address[] = $value;
            }
        }
        return array(
            'name' => sanitize_text_field((string) ($details['business_name'] ?? ''))
                ?: sanitize_text_field((string) ($business['restaurant_name'] ?? ''))
                ?: sanitize_text_field((string) ($design['name'] ?? ''))
                ?: sanitize_text_field(get_bloginfo('name')),
            'primary' => sanitize_hex_color((string) ($design['brand'] ?? $setup['primary'] ?? '')) ?: '#d83a16',
            'logo' => self::image($design['logo'] ?? null, 'medium') ?: self::image($setup['logo_id'] ?? null, 'medium'),
            'image' => self::image($setup['hero_image_id'] ?? null, 'large'),
            'address' => implode(', ', $address),
            'phone' => sanitize_text_field((string) ($details['phone'] ?? '')) ?: sanitize_text_field((string) ($business['phone'] ?? '')),
            'email' => sanitize_email((string) ($details['email'] ?? '')) ?: sanitize_email((string) ($business['email'] ?? '')),
        );
    }

    private static function image($value, string $size): string {
        $url = is_numeric($value) ? (string) wp_get_attachment_image_url(absint($value), $size) : (is_string($value) ? $value : '');
        return preg_match('~^https://[^\s?]+\.(?:png|jpe?g|gif)(?:\?[^\s]*)?$~i', $url) ? esc_url_raw($url, array('https')) : '';
    }

    public static function from_name(string $name): string {
        return self::brand()['name'] ?: $name;
    }

    private static function client_setup(): bool {
        return class_exists('TT_Provisioning') && !empty(TT_Provisioning::state()['started']) && !TT_Site_Guard::is_master();
    }

    private static function saved_inbox(): string {
        $record = (array) get_option(self::SHOP_INBOX, array());
        return ($record['site'] ?? '') === home_url('/') ? (string) ($record['email'] ?? '') : '';
    }

    /** The first Business details save on a clone replaces its copied shop recipients. */
    public static function sync_client_inbox(string $candidate): void {
        if (!self::client_setup() || is_wp_error(TT_Site_Guard::check())) {
            return;
        }
        $email = is_email(trim($candidate)) ? trim($candidate) : '';
        $previous = self::saved_inbox();
        if ($email === '' || $previous === $email) {
            return;
        }
        foreach (self::SHOP_EVENTS as $event) {
            $key = 'woocommerce_' . $event . '_settings';
            $settings = (array) get_option($key, array());
            $current = (string) ($settings['recipient'] ?? '');
            if ($previous === '' || $current === '' || $current === $previous) {
                $settings['recipient'] = $email;
                if ($previous === '') {
                    unset($settings['cc'], $settings['bcc']);
                }
                update_option($key, $settings, false);
            }
        }
        update_option(self::SHOP_INBOX, array('site' => home_url('/'), 'email' => $email), false);
    }

    public static function hold_inherited_recipient(string $recipient): string {
        return self::client_setup() && TT_Provisioning::pending() && self::saved_inbox() === '' ? '' : $recipient;
    }

    public static function from_address(string $address): string {
        $sender = (string) get_option('smtp2go_from_address', '');
        return self::client_setup() && is_email($sender) && TTOS_Setup_Health::smtp2go_ready() ? $sender : $address;
    }

    public static function customer_reply_to($headers, string $id, $object, $email) {
        if (!is_string($headers) || !self::client_setup() || !$email instanceof WC_Email || !$email->is_customer_email()
            || !TTOS_Setup_Health::smtp2go_ready()
            || ($email->get_reply_to_enabled() && is_email($email->get_reply_to_address()))) {
            return $headers;
        }
        $reply = self::brand()['email'];
        if (!is_email($reply)) {
            return $headers;
        }
        $headers = preg_replace('/^Reply-To:[^\r\n]*(?:\r\n|\n|$)/im', '', $headers);
        return rtrim((string) $headers, "\r\n") . "\r\nReply-To: " . $reply . "\r\n";
    }

    public static function template(string $path, string $template): string {
        $files = array('emails/email-header.php' => 'header.php', 'emails/email-footer.php' => 'footer.php');
        return isset($files[$template]) ? TTOS_DIR . 'views/emails/' . $files[$template] : $path;
    }

    public static function additional_content(string $content, $object, $email): string {
        $default = $email->get_default_additional_content();
        return strpos($default, '{site_url}') !== false && $email->get_option('additional_content') === $default ? '' : $content;
    }

    public static function styles(string $css): string {
        return $css . '
.ttos-mail-content h1.ttos-mail-heading {color:#201d19;font-family:Arial,Helvetica,sans-serif;font-weight:700;text-shadow:none;}
.ttos-mail-content p {color:#201d19;font-size:16px;line-height:1.6;margin:0 0 16px;}
.ttos-mail-content h2,.ttos-mail-content h3 {color:#201d19;line-height:1.25;margin:22px 0 10px;}
.ttos-mail-content h2 {font-size:21px;}
.ttos-mail-content a {text-decoration:underline;}
.ttos-mail-content .ttos-mail-action {color:#fff !important;background:#201d19;text-decoration:underline;}
.ttos-mail-content table.td {width:100%;border:0;border-collapse:collapse;}
.ttos-mail-content th.td,.ttos-mail-content td.td {border:0;border-bottom:1px solid #e9e4db;color:#201d19;font-size:14px;padding:10px 8px;overflow-wrap:anywhere;}
.ttos-mail-content th.td {background:#faf8f4;}
.ttos-mail-content th.td[scope=col]:last-child,.ttos-mail-content td.td:last-child {text-align:right;}
.ttos-mail-content address.address {border:0;background:#faf8f4;color:#201d19;font-style:normal;}';
    }

    public static function render(string $email_heading, string $content): string {
        ob_start();
        require TTOS_DIR . 'views/emails/header.php';
        echo $content; // Generated by the email renderer. Dynamic text and URLs are escaped before composition.
        require TTOS_DIR . 'views/emails/footer.php';
        return (string) ob_get_clean();
    }

    private static function button(string $url, string $label): string {
        $url = esc_url($url, array('https', 'http'));
        return $url === '' ? '' : '<p style="margin:16px 0"><a class="ttos-mail-action" href="' . $url
            . '" style="display:inline-block;background:#201d19;color:#fff;padding:12px 18px;border-radius:6px;font-size:16px;font-weight:bold;line-height:1.35;text-decoration:underline">'
            . esc_html($label) . '</a></p>';
    }

    public static function order_action($order, bool $admin, bool $plain, $email): void {
        if (!$order instanceof WC_Order || !$email instanceof WC_Email) {
            return;
        }
        if (!$admin && in_array($email->id, array('customer_processing_order','customer_on_hold_order','customer_completed_order','customer_invoice'), true)) {
            $business = TTOS_Settings::business_profile();
            $phone = trim((string) ($business['phone'] ?? ''));
            $message = __('If you have a food allergy, check with the shop before eating.', 'takeaway-os');
            $url = get_permalink(TTOS_Page_Manager::get_page_id('contact') ?: -1);
            if ($plain) {
                echo "\n" . wp_strip_all_tags($message . ' ' . ($phone ?: $url)) . "\n";
            } else {
                echo '<p>' . esc_html($message . ' ' . $phone) . ' ' . wp_kses_post(TTOS_WooCommerce::allergen_contact_link()) . '</p>';
            }
        }
        if ($admin && $email->id === 'new_order') {
            $url = admin_url('admin.php?page=takeaway-os-orders');
            $label = __('Open the order board', 'takeaway-os');
        } elseif (!$admin && in_array($email->id, array('customer_processing_order', 'customer_invoice', 'customer_on_hold_order'), true)
            && $order->has_status(array('processing', 'on-hold', 'completed'))) {
            $url = TTOS_WooCommerce::order_tracking_url($order);
            $label = __('Track your order', 'takeaway-os');
        } else {
            return;
        }
        if ($plain) {
            echo "\n" . esc_html($label) . ': ' . esc_url_raw($url) . "\n";
        } else {
            echo self::button($url, $label);
        }
    }

    public static function expect_shop_email(int $order_id, $order): void {
        if ($order instanceof WC_Order && !$order->get_new_order_email_sent()) {
            TTOS_Mail_Log::expect_new_order($order_id);
        }
    }

    public static function record_woo(bool $accepted, string $event, $email): void {
        $is_customer = $email instanceof WC_Email && $email->is_customer_email();
        $item = $email->object ?? null;
        $order_id = $item instanceof WC_Order ? $item->get_id() : 0;
        TTOS_Mail_Log::record($is_customer ? 'customer' : 'shop', $event, $accepted, $order_id);
    }

    /** Returns the mail transport's immediate result. This is separate from SMTP2GO delivery events. */
    public static function send(string $audience, string $event, string $to, string $subject, string $body, array $headers = array(), int $order_id = 0): bool {
        $managed_sender = self::client_setup() && TTOS_Setup_Health::smtp2go_ready();
        if ($managed_sender) {
            add_filter('wp_mail_from', array(__CLASS__, 'from_address'), 30);
            add_filter('wp_mail_from_name', array(__CLASS__, 'from_name'), 30);
        }
        try {
            $accepted = wp_mail($to, $subject, $body, $headers);
        } finally {
            if ($managed_sender) {
                remove_filter('wp_mail_from', array(__CLASS__, 'from_address'), 30);
                remove_filter('wp_mail_from_name', array(__CLASS__, 'from_name'), 30);
            }
        }
        TTOS_Mail_Log::record($audience, $event, $accepted, $order_id);
        return $accepted;
    }

    public static function offer(string $heading, string $intro, string $code, string $unsubscribe): string {
        $brand = self::brand();
        $image = $brand['image'] === '' ? '' : '<img src="' . esc_url($brand['image']) . '" alt="" width="550" style="display:block;width:100%;max-width:550px;height:auto;margin:0 0 16px;border:0">';
        $menu = function_exists('wc_get_page_permalink') && wc_get_page_id('shop') > 0 ? wc_get_page_permalink('shop') : home_url('/menu/');
        $content = $image . '<p>' . esc_html($intro) . '</p>'
            . '<p><strong>' . esc_html__('Offer code', 'takeaway-os') . ':</strong> ' . esc_html($code) . '</p>'
            . self::button($menu, __('Browse the menu', 'takeaway-os'))
            . '<p><a style="color:#28241e;text-decoration:underline" href="' . esc_url($unsubscribe) . '">' . esc_html__('Unsubscribe from offers', 'takeaway-os') . '</a></p>';
        return self::render($heading, $content);
    }

    public static function schedule_stage(int $order_id, string $previous, string $stage, $order): void {
        if (get_option(self::UPDATES) !== 'yes' || $previous === $stage || !$order instanceof WC_Order || !function_exists('as_enqueue_async_action')) {
            return;
        }
        if (self::stage_heading($stage, $order) !== '') {
            as_enqueue_async_action(self::STAGE_JOB, array($order_id, $stage), 'takeaway-mail', true);
        }
    }

    private static function stage_heading(string $stage, WC_Order $order): string {
        $collection = TTOS_WooCommerce::order_fulfilment_method($order) === 'collection';
        if ($stage === 'ttos-ready' && $collection) {
            return __('Your order is ready for collection', 'takeaway-os');
        }
        if ($stage === 'ttos-out' && !$collection) {
            return __('Your delivery is on its way', 'takeaway-os');
        }
        return '';
    }

    public static function send_stage(int $order_id, string $stage): void {
        if (get_option(self::UPDATES) !== 'yes' || !in_array($stage, array('ttos-ready', 'ttos-out'), true)) {
            return;
        }
        $lock = 'mail-stage-' . $order_id . '-' . $stage;
        if (!TTOS_Lock::acquire($lock, 0)) {
            return;
        }
        try {
            $order = wc_get_order($order_id);
            if (!$order instanceof WC_Order || !$order->has_status(array('processing', 'on-hold'))
                || TTOS_WooCommerce::kitchen_status($order) !== $stage) {
                return;
            }
            $flag = '_ttos_mail_stage_' . $stage;
            $heading = self::stage_heading($stage, $order);
            $recipient = $order->get_billing_email();
            if ($heading === '' || $order->get_meta($flag)) {
                return;
            }
            if (!is_email($recipient)) {
                TTOS_Mail_Log::record('customer', $stage, false, $order_id);
                return;
            }
            $content = '<p>' . sprintf(esc_html__('Order #%s', 'takeaway-os'), esc_html($order->get_order_number()))
                . '</p>' . self::button(TTOS_WooCommerce::order_tracking_url($order), __('Track your order', 'takeaway-os'));
            if (self::send('customer', $stage, $recipient, $heading, self::render($heading, $content), self::html_headers(), $order_id)) {
                $order->update_meta_data($flag, gmdate('c'));
                $order->save_meta_data();
            }
        } finally {
            TTOS_Lock::release($lock);
        }
    }

    public static function html_headers(): array {
        $brand = self::brand();
        $headers = array('Content-Type: text/html; charset=UTF-8');
        if (is_email($brand['email'])) {
            $headers[] = 'Reply-To: ' . $brand['email'];
        }
        return $headers;
    }

    public static function register_health_route(): void {
        register_rest_route('ttos/v1', '/email-health', array(
            'methods' => 'GET',
            'permission_callback' => '__return_true',
            'callback' => array(__CLASS__, 'health'),
        ));
    }

    public static function health(): WP_REST_Response {
        do_action('litespeed_control_set_nocache', 'Takeaway email health');
        $emails = TTOS_WooCommerce::active() ? WC()->mailer()->get_emails() : array();
        $shop = $emails['WC_Email_New_Order'] ?? null;
        $ok = TTOS_Mail_Log::ready() && $shop && $shop->is_enabled() && $shop->get_recipient() !== ''
            && TTOS_Setup_Health::mail_transport_ready() && !TTOS_Mail_Log::unresolved_shop_failure();
        $response = new WP_REST_Response(array('ok' => (bool) $ok), $ok ? 200 : 503);
        $response->header('Cache-Control', 'no-store');
        return $response;
    }

    public static function menu(): void {
        add_submenu_page('takeaway-os', __('Emails', 'takeaway-os'), __('Emails', 'takeaway-os'), self::CAP, self::PAGE, array(__CLASS__, 'admin_page'));
    }

    private static function request(string $key): string {
        return isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : '';
    }

    private static function samples(): array {
        return array(
            'receipt' => __('Order received and tracking', 'takeaway-os'),
            'new-order' => __('Shop new order', 'takeaway-os'),
            'invoice' => __('Order invoice', 'takeaway-os'),
            'refund' => __('Order refund', 'takeaway-os'),
            'account' => __('Account and password reset', 'takeaway-os'),
            'ready' => __('Ready for collection', 'takeaway-os'),
            'out' => __('Out for delivery', 'takeaway-os'),
            'offer' => __('Marketing offer', 'takeaway-os'),
        );
    }

    private static function sample(string $name): string {
        $heading = self::samples()[$name];
        if ($name === 'offer') {
            return self::offer($heading, __('A thank-you for ordering direct.', 'takeaway-os'), 'EXAMPLE10', home_url('/'));
        }
        $content = '<p>' . esc_html__('Preview with example details.', 'takeaway-os') . '</p>';
        if ($name === 'account') {
            return self::render($heading, $content . self::button(home_url('/'), __('Reset your password', 'takeaway-os')));
        }
        $content .= '<h2 style="font-size:21px">' . esc_html__('Order #1042', 'takeaway-os') . '</h2>';
        if (in_array($name, array('receipt', 'new-order', 'invoice', 'refund'), true)) {
            $content .= '<table width="100%" cellspacing="0" cellpadding="8" border="0" style="border-collapse:collapse;border:1px solid #ddd">'
                . '<thead><tr><th scope="col" align="left">' . esc_html__('Item', 'takeaway-os') . '</th><th scope="col" align="right">' . esc_html__('Amount', 'takeaway-os') . '</th></tr></thead>'
                . '<tbody><tr><td style="border-top:1px solid #ddd">' . esc_html__('Kitchen special × 1', 'takeaway-os')
                . '</td><td align="right" style="border-top:1px solid #ddd">£12.50</td></tr></tbody></table>';
        }
        $action = array(
            'new-order' => __('Open the order board', 'takeaway-os'),
            'invoice' => __('View order details', 'takeaway-os'),
            'refund' => __('View order details', 'takeaway-os'),
        );
        return self::render($heading, $content . self::button(home_url('/'), $action[$name] ?? __('Track your order', 'takeaway-os')));
    }

    public static function preview(): void {
        if (!current_user_can(self::CAP)) {
            wp_die('', '', array('response' => 403));
        }
        check_admin_referer('ttos_email_preview');
        $name = self::request('sample');
        if (!isset(self::samples()[$name])) {
            wp_die('', '', array('response' => 404));
        }
        nocache_headers();
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src https:");
        header('Content-Type: text/html; charset=utf-8');
        echo self::sample($name);
        exit;
    }

    private static function shop_test_inbox(): string {
        return self::client_setup() ? self::saved_inbox() : self::brand()['email'];
    }

    /** A test is an explicit operator action, to the saved inbox only. */
    public static function send_test(string $email): string {
        if (!is_email($email)) {
            return 'email-missing';
        }
        if (!TTOS_Setup_Health::mail_transport_ready()) {
            return 'email-not-configured';
        }
        $subject = sprintf(__('%s order email test', 'takeaway-os'), self::brand()['name']);
        $body = self::render($subject, '<p>' . esc_html__('If you received this, the shop inbox can receive messages from this site.', 'takeaway-os') . '</p>');
        return self::send('test', 'setup_health', $email, $subject, $body, self::html_headers()) ? 'email-sent' : 'email-failed';
    }

    public static function launchpad_test(): void {
        if (!current_user_can(self::CAP)) {
            wp_die('', '', array('response' => 403));
        }
        check_admin_referer('ttos_launchpad_email_test');
        $result = self::send_test(self::shop_test_inbox());
        wp_safe_redirect(add_query_arg(
            array('page' => 'takeaway-os-launchpad', 'ttos_email_test' => $result),
            admin_url('admin.php')
        ) . '#golive');
        exit;
    }

    public static function launchpad_card(): void {
        $inbox = self::shop_test_inbox();
        $ready = TTOS_Setup_Health::mail_transport_ready();
        $messages = array(
            'email-sent' => __('The mail provider accepted the test. Check the shop inbox.', 'takeaway-os'),
            'email-failed' => __('The test failed. Check the email log.', 'takeaway-os'),
            'email-not-configured' => __('The mail connection needs attention from Inkfire.', 'takeaway-os'),
            'email-missing' => __('Save the shop email in Business details first.', 'takeaway-os'),
        );
        $result = self::request('ttos_email_test');
        require TTOS_DIR . 'views/emails/launchpad.php';
    }

    public static function save_settings(): void {
        if (!current_user_can(self::CAP)) {
            wp_die('', '', array('response' => 403));
        }
        check_admin_referer('ttos_email_settings');
        update_option(self::UPDATES, isset($_POST['tracking_updates']) ? 'yes' : 'no', false);
        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE . '&updated=1'));
        exit;
    }

    public static function admin_page(): void {
        if (!current_user_can(self::CAP)) {
            return;
        }
        $audience = self::request('audience');
        $outcome = self::request('outcome');
        $order_id = absint(self::request('order_id'));
        $page = max(1, absint(self::request('mail_page')));
        $logs = TTOS_Mail_Log::rows($audience, $outcome, $order_id, $page);
        $more = count($logs) > 25;
        $samples = self::samples();
        $sample = self::request('sample');
        $sample = isset($samples[$sample]) ? $sample : 'receipt';
        $preview = wp_nonce_url(add_query_arg(array('action' => 'ttos_email_preview', 'sample' => $sample), admin_url('admin-post.php')), 'ttos_email_preview');
        $link = admin_url('admin.php?page=' . self::PAGE);
        $shop_issue = TTOS_Mail_Log::unresolved_shop_failure();
        TTOS_Admin_Shell::render_start(array('title' => __('Emails', 'takeaway-os'), 'subtitle' => __('Preview your branded messages and check recent email handoffs.', 'takeaway-os')));
        require TTOS_DIR . 'views/emails/admin.php';
        TTOS_Admin_Shell::render_end();
    }
}
