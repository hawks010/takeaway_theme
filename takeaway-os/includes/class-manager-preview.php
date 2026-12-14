<?php
if (!defined('ABSPATH')) exit;

final class TTOS_Manager_Preview {
    private const ASSETS = 'assets/manager-preview/';
    private const ROUTE = '/manager/orders';
    private const TODAY_ROUTE = '/manager/today';
    private const WEBSITE_ROUTE = '/manager/website';
    private const CUSTOMER_ROUTE = '/manager/customer-lookup';
    private const CUSTOMER_DIRECTORY = '/manager/customers';
    private const CUSTOMER_NOTE = '/manager/customer-note';
    private const PAGE_SIZE = 25;
    private static $hook = '';


    public static function available(): bool {
        return (!defined('TTOS_ENABLE_MANAGER_PREVIEW') || TTOS_ENABLE_MANAGER_PREVIEW === true)
            && defined('TTOS_DIR') && is_readable(TTOS_DIR . self::ASSETS . 'manager.js')
            && is_readable(TTOS_DIR . self::ASSETS . 'manager.css')
            && is_readable(TTOS_DIR . self::ASSETS . 'manager-vendor.js');
    }

    public static function primary(): bool {
        return self::available() && self::permission() && (!current_user_can('manage_options') || ($_GET['ttos_classic'] ?? '') !== '1');
    }

    public static function hooks(): void {
        if (!self::available()) return;
        add_action('admin_menu', array(__CLASS__, 'menu'), 20);
        add_action('admin_enqueue_scripts', array(__CLASS__, 'assets'));
        add_action('rest_api_init', array(__CLASS__, 'routes'));
    }

    public static function permission(): bool {
        return current_user_can('ttos_access') && current_user_can('ttos_view_orders');
    }

    public static function customer_permission(): bool {
        return self::permission() && current_user_can('ttos_view_reports');
    }

    public static function website_permission(): bool {
        return self::permission() && current_user_can('ttos_manage_settings');
    }

    public static function setup_permission(): bool {
        return self::website_permission() && current_user_can('ttos_modules');
    }

    public static function menu(): void {
        if (!self::permission()) return;
        self::$hook = (string) add_submenu_page(null, 'Takeaway Manager', 'Takeaway Manager',
            'ttos_view_orders', 'takeaway-os-manager-preview', array(__CLASS__, 'render'));
    }

    public static function is_screen(string $hook): bool {
        return (self::$hook !== '' && $hook === self::$hook) || ($hook === 'toplevel_page_takeaway-os' && self::primary());
    }

    public static function assets(string $hook): void {
        if (!self::is_screen($hook) || !self::permission()) return;
        $js = self::ASSETS . 'manager.js';
        $css = self::ASSETS . 'manager.css';
        if (function_exists('wp_enqueue_media')) wp_enqueue_media();
        wp_enqueue_style('ttos-manager-preview', TTOS_URL . $css, array(), (string) filemtime(TTOS_DIR . $css));
        $vendor = self::ASSETS . 'manager-vendor.js';
        wp_enqueue_script('ttos-manager-vendor', TTOS_URL . $vendor, array(), (string) filemtime(TTOS_DIR . $vendor), true);
        wp_enqueue_script('ttos-manager-preview', TTOS_URL . $js, array('ttos-manager-vendor'), (string) filemtime(TTOS_DIR . $js), true);
    }

    public static function render(): void {
        if (!self::permission()) wp_die(esc_html__('You do not have access to this screen.', 'takeaway-os'), '', array('response' => 403));
        $orders = admin_url('admin.php?page=takeaway-os-orders');
        $business = TTOS_Settings::business_profile();
        $branding = TTOS_Settings::get('branding');
        $logo = (int) ($branding['logo_id'] ?? 0);
        ?>
        <div id="ttos-manager-root"
            data-shop="<?php echo esc_attr($business['restaurant_name'] ?: get_bloginfo('name')); ?>"
            data-town="<?php echo esc_attr($business['town'] ?? ''); ?>"
            data-brand="<?php echo esc_attr(sanitize_hex_color($branding['primary'] ?? '')); ?>"
            data-logo="<?php echo esc_url($logo ? wp_get_attachment_image_url($logo, 'medium') : ''); ?>"
            <?php if (TTOS_Feature_Registry::can_view_addons()): ?>
                data-addons-endpoint="<?php echo esc_url(rest_url('ttos/v1/manager/addons')); ?>"
            <?php endif; ?>
            <?php if (self::setup_permission()): ?>
                data-presets-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-modules&presets=1')); ?>"
                data-features-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-features')); ?>"
                data-launchpad-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-launchpad')); ?>"
            <?php endif; ?>
            <?php if (current_user_can('manage_options')): ?>
            data-classic-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os&ttos_classic=1')); ?>"
            <?php else: ?>
            data-logout-url="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>"
            <?php endif; ?>
            <?php if (TTOS_Feature_Registry::enabled('kds_pro')): ?> data-kds="1" <?php endif; ?>
            data-storefront-url="<?php echo esc_url(home_url('/')); ?>"
            <?php if (class_exists('TT_Set_Wizard') && TT_Set_Wizard::allowed()): ?>
                data-setup-endpoint="<?php echo esc_url(rest_url(TT_Set_Wizard::ROUTE)); ?>"
            <?php endif; ?>
            data-orders-endpoint="<?php echo esc_url(rest_url('ttos/v1' . self::ROUTE)); ?>"
            data-today-endpoint="<?php echo esc_url(rest_url('ttos/v1' . self::TODAY_ROUTE)); ?>"
            data-nonce="<?php echo esc_attr(wp_create_nonce('wp_rest')); ?>"
            data-orders-url="<?php echo esc_url($orders); ?>"
            <?php if (TTOS_Manager_Menu::permission()): ?>
                data-menu-endpoint="<?php echo esc_url(rest_url('ttos/v1' . TTOS_Manager_Menu::ROUTE)); ?>"
                data-vat-registered="<?php echo class_exists('TTOS_Vat') && TTOS_Vat::registered() ? '1' : '0'; ?>"
                data-menu-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-menu')); ?>"
                data-menu-categories="<?php echo esc_url(rest_url('ttos/v1' . TTOS_Manager_Menu::ROUTE . '/categories')); ?>"
                data-menu-order="<?php echo esc_url(rest_url('ttos/v1' . TTOS_Manager_Menu::ROUTE . '/order')); ?>"
            <?php endif; ?>
            <?php if (self::website_permission()): ?>
                data-operations-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-operations')); ?>"
                data-payment-status-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-payments')); ?>"
                data-emails-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-emails')); ?>"
                data-content-endpoint="<?php echo esc_url(rest_url('ttos/v1' . TTOS_Content_Drafts::ROUTE)); ?>"
                data-website-endpoint="<?php echo esc_url(rest_url('ttos/v1' . self::WEBSITE_ROUTE)); ?>"
                data-website-branding-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-settings')); ?>"
                data-website-content-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-site-content&tab=homepage')); ?>"
                <?php if (class_exists('TT_Editor_API') && TT_Editor_API::permission()): ?>
                    data-edit-url="<?php echo esc_url(TT_Editor_API::edit_url(home_url('/'))); ?>"
                    <?php if (TT_Schema::can_design()): ?>
                        data-builder-url="<?php echo esc_url(TT_Editor_API::edit_url(home_url('/'), true)); ?>"
                    <?php endif; ?>
                <?php endif; ?>
                data-launch-fulfilment-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-delivery')); ?>"
            <?php endif; ?>
            <?php if (self::setup_permission()): ?>
                data-intake-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-client-intake')); ?>"
                data-go-live-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-golive')); ?>"
                data-production-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-production')); ?>"
                data-health-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-setup-health')); ?>"
                data-launch-endpoint="<?php echo esc_url(rest_url('ttos/v1' . TTOS_Manager_Launch::ROUTE)); ?>"
                data-launch-hours-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-site-content&tab=opening_times')); ?>"
                data-launch-payments-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-payments')); ?>"
            <?php endif; ?>
            <?php if (self::customer_permission()): ?>
                <?php if (TTOS_Feature_Registry::enabled('crm_pro')): ?> data-segments="1" <?php endif; ?>
                <?php if (TTOS_Feature_Registry::enabled('accounting')): ?>
                    data-close-url="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=ttos_export_daily_close_csv'), 'ttos_export_daily_close_csv')); ?>"
                <?php endif; ?>
                <?php if (TTOS_Feature_Registry::enabled('promo_engine') || TTOS_Feature_Registry::enabled('crm_pro')): ?>
                    data-campaign-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-customers&campaigns=1')); ?>"
                <?php endif; ?>
                data-overview-endpoint="<?php echo esc_url(rest_url('ttos/v1/manager/overview')); ?>"
                data-today-reports-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-reports&ttos_range=today')); ?>"
                data-customers-endpoint="<?php echo esc_url(rest_url('ttos/v1' . self::CUSTOMER_ROUTE)); ?>"
                data-customer-directory="<?php echo esc_url(rest_url('ttos/v1' . self::CUSTOMER_DIRECTORY)); ?>"
                data-customer-note="<?php echo esc_url(rest_url('ttos/v1' . self::CUSTOMER_NOTE)); ?>"
                data-customers-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-customers')); ?>"
            <?php endif; ?>
            <?php if (TTOS_Growth_Drafts::permission()): ?>
                data-growth-drafts="<?php echo esc_url(rest_url('ttos/v1' . TTOS_Growth_Drafts::DRAFTS)); ?>"
                data-growth-audience="<?php echo esc_url(rest_url('ttos/v1' . TTOS_Growth_Drafts::AUDIENCE)); ?>"
                data-growth-price-decimals="<?php echo esc_attr((string) wc_get_price_decimals()); ?>"
                data-growth-currency="<?php echo esc_attr(get_woocommerce_currency()); ?>"
            <?php endif; ?>
            <?php if (class_exists('TTOS_Drivers') && TTOS_Drivers::staff_permission() && TTOS_Feature_Registry::enabled('drivers')): ?>
                data-drivers-endpoint="<?php echo esc_url(rest_url('ttos/v1/manager/drivers')); ?>"
            <?php endif; ?>
            data-kitchen-url="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-kitchen')); ?>">
            <p><?php esc_html_e('Loading Takeaway Manager...', 'takeaway-os'); ?>
                <a href="<?php echo esc_url($orders); ?>"><?php esc_html_e('Open Orders', 'takeaway-os'); ?></a>
            </p>
        </div>
        <?php
    }

    public static function routes(): void {
        register_rest_route('ttos/v1', '/manager/overview', array(
            'methods' => WP_REST_Server::READABLE,
            'permission_callback' => array(__CLASS__, 'customer_permission'),
            'callback' => array('TTOS_Admin', 'manager_overview'),
        ));
        TTOS_Growth_Drafts::routes();
        TTOS_Manager_Menu::routes();
        TTOS_Manager_Launch::routes();
        register_rest_route('ttos/v1', self::TODAY_ROUTE, array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'permission_callback' => array(__CLASS__, 'permission'),
                'callback' => array(__CLASS__, 'today'),
            ),
            array(
                'methods' => WP_REST_Server::CREATABLE,
                'permission_callback' => array('TTOS_Manager_Today', 'write_permission'),
                'callback' => array('TTOS_Manager_Today', 'update'),
                'args' => array(
                    'revision' => array('type' => 'string', 'pattern' => '^[0-9a-f]{64}$', 'required' => true),
                    'paused' => array('type' => 'boolean'),
                    'busy' => array('type' => 'boolean'),
                    'slot_limit' => array('type' => 'integer', 'minimum' => 0, 'maximum' => 999),
                    'override' => array('type' => 'string', 'maxLength' => 20),
                ),
            ),
        ));
        register_rest_route('ttos/v1', self::WEBSITE_ROUTE, array(
            'methods' => WP_REST_Server::READABLE,
            'permission_callback' => array(__CLASS__, 'website_permission'),
            'callback' => array(__CLASS__, 'website'),
        ));
        TTOS_Manager_Orders::routes();
        TTOS_Content_Drafts::routes();
        // Use a request body so a lookup email is never part of the URL.
        $email = array('type' => 'string', 'format' => 'email', 'maxLength' => 190, 'required' => true);
        register_rest_route('ttos/v1', self::CUSTOMER_ROUTE, array(
            'methods' => WP_REST_Server::CREATABLE,
            'permission_callback' => array(__CLASS__, 'customer_permission'),
            'callback' => array(__CLASS__, 'customer'),
            'args' => array('email' => $email),
        ));
        register_rest_route('ttos/v1', self::CUSTOMER_DIRECTORY, array(
            'methods' => WP_REST_Server::CREATABLE,
            'permission_callback' => array(__CLASS__, 'customer_permission'),
            'callback' => array(__CLASS__, 'customer_directory'),
            'args' => array(
                'page' => array('type' => 'integer', 'minimum' => 1, 'default' => 1),
                'search' => array('type' => 'string', 'maxLength' => 190, 'default' => ''),
                'segment' => array('type' => 'string', 'enum' => array('all', 'new', 'regular', 'vip', 'dormant', 'marketing'), 'default' => 'all'),
            ),
        ));
        register_rest_route('ttos/v1', self::CUSTOMER_NOTE, array(
            'methods' => WP_REST_Server::CREATABLE,
            'permission_callback' => array(__CLASS__, 'customer_permission'),
            'callback' => array(__CLASS__, 'save_customer_note'),
            'args' => array(
                'email' => $email,
                'note' => array('type' => 'string', 'maxLength' => 4000, 'required' => true),
                'revision' => array('type' => 'integer', 'minimum' => 0, 'required' => true),
            ),
        ));
    }

    private static function private_response(array $data): WP_REST_Response {
        $response = new WP_REST_Response($data);
        $response->header('Cache-Control', 'private, no-store, max-age=0');
        return $response;
    }

    public static function today(): WP_REST_Response {
        $now = time();
        $has_woo = TTOS_WooCommerce::active();
        $trading = TTOS_Settings::get('trading');
        $paused = TTOS_Production::is_paused();
        $services = array();
        foreach (array('collection', 'delivery') as $method) {
            if (!$has_woo || ($trading[$method . '_enabled'] ?? '0') !== '1') {
                $services[$method] = array('state' => 'unavailable', 'detail' => $has_woo
                    ? __('This service is disabled in checkout settings.', 'takeaway-os')
                    : __('WooCommerce is unavailable.', 'takeaway-os'));
                continue;
            }
            $native = TTOS_Operations::ordering_state($method, $now);
            if ($paused) {
                $state = 'paused';
                $detail = (string) $native['message'];
            } elseif ($native['open']) {
                $state = 'open';
                $detail = $native['label'];
            } elseif ($native['preorder_required']) {
                $state = 'preorder';
                $detail = __('Customers must choose a scheduled time.', 'takeaway-os');
            } else {
                $state = 'closed';
                $detail = $native['label'];
            }
            $services[$method] = array('state' => $state, 'detail' => $detail);
        }

        $data = array(
            'date' => wp_date('l j F Y', $now),
            'checked_at' => wp_date('H:i:s T', $now),
            'paused' => $paused,
            'services' => $services,
            'prep_minutes' => (int) ($trading['prep_time'] ?? 0) + TTOS_Manager_Today::busy_minutes(),
            'zones' => TTOS_Feature_Registry::enabled('advanced_zones') ? count(TTOS_Features::delivery_rules()) : null,
        ) + TTOS_Manager_Today::controls();
        if (current_user_can('ttos_view_reports')) {
            $data['paid_web_orders'] = null;
            if ($has_woo && function_exists('wc_get_orders')) {
                $range = TTOS_Analytics::range('today');
                $report = TTOS_Analytics::report($range['start'], $range['end']);
                $data['paid_web_orders'] = $report['summary']['orders'];
                $data['gross'] = $report['summary']['gross'] - ($report['summary']['tips'] ?? 0);
                $data['currency'] = get_woocommerce_currency();
            }
        }
        return self::private_response($data);
    }

    public static function website(): WP_REST_Response {
        $business = TTOS_Settings::business_profile();
        $homepage = TTOS_Site_Content::get('homepage');
        $branding = TTOS_Settings::get('branding');
        $tokens = TTOS_Settings::brand_tokens();
        $assets = array(
            'logo' => $branding['logo_id'],
            'hero_image' => $homepage['hero_image_id'] ?: $branding['hero_image_id'],
            'hero_background' => $homepage['hero_bg_image_id'],
        );
        foreach ($assets as $key => $id) {
            $assets[$key] = $id > 0 && (bool) wp_get_attachment_image_url((int) $id, 'full');
        }
        return self::private_response(array(
            'identity' => array(
                'name' => $business['restaurant_name'] ?: get_bloginfo('name'),
                'primary' => $tokens['primary'],
                'accent' => $tokens['accent'],
                'logo' => $assets['logo'],
            ),
            'hero' => array(
                'eyebrow' => $homepage['hero_eyebrow'],
                'title' => $homepage['hero_title'],
                'subtitle' => $homepage['hero_subtitle'],
                'image' => $assets['hero_image'],
                'background' => $assets['hero_background'],
            ),
        ));
    }

    private static function unavailable_customer(): WP_Error {
        return new WP_Error('ttos_customer_unavailable', __('Customer data is unavailable.', 'takeaway-os'), array('status' => 503));
    }

    private static function customer_fields(array $customer): array {
        return array(
            'name' => $customer['name'],
            'orders' => (int) $customer['orders'],
            'paid_spend' => wc_format_decimal($customer['total'], wc_get_price_decimals()),
            'currency' => get_woocommerce_currency(),
            'last_order' => $customer['last'],
        );
    }

    private static function note_fields(array $profile): array {
        $note = TTOS_Customer_Profiles::note($profile);
        foreach ($note['audit'] as &$event) {
            $actor = $event['actor'] ? get_userdata($event['actor']) : false;
            $event['actor_name'] = $actor ? $actor->display_name : '';
        }
        unset($event);
        return $note;
    }

    public static function customer_directory(WP_REST_Request $request) {
        if (!TTOS_WooCommerce::active()) return self::unavailable_customer();
        $page = (int) $request->get_param('page');
        try {
            if (!in_array($request->get_param('segment'), array('all', 'marketing'), true) && !TTOS_Feature_Registry::enabled('crm_pro')) {
                return new WP_Error('ttos_segments_disabled', 'Customer groups are switched off.', array('status' => 403));
            }
            $customers = TTOS_Admin::customer_directory($request->get_param('segment'), sanitize_text_field($request->get_param('search')));
        } catch (Throwable $error) {
            return self::unavailable_customer();
        }
        $total = count($customers);
        $pages = (int) ceil($total / self::PAGE_SIZE);
        $directory = array();
        if ($page <= $pages) {
            foreach (array_slice($customers, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE, true) as $email => $customer) {
                $directory[] = self::customer_fields($customer) + array('email' => $email, 'segment' => $customer['status']);
            }
        }
        return self::private_response(array('customers' => $directory, 'page' => $page, 'total' => $total, 'has_more' => $page < $pages));
    }

    public static function customer(WP_REST_Request $request) {
        if (!TTOS_WooCommerce::active()) return self::unavailable_customer();
        $email = strtolower($request->get_param('email'));
        try {
            $customer = TTOS_Admin::customer_snapshot_enhanced(1, $email, false)[$email] ?? null;
        } catch (Throwable $error) {
            return self::unavailable_customer();
        }
        return self::private_response(array(
            'customer' => $customer ? self::customer_fields($customer) : null,
            'note' => $customer ? self::note_fields(TTOS_Customer_Profiles::get($email)) : null,
        ));
    }

    public static function save_customer_note(WP_REST_Request $request) {
        if (!TTOS_WooCommerce::active()) return self::unavailable_customer();
        $email = strtolower($request->get_param('email'));
        try {
            $has_paid_history = !empty(TTOS_Admin::customer_snapshot_enhanced(1, $email, false)[$email]['orders']);
        } catch (Throwable $error) {
            return self::unavailable_customer();
        }
        $text = sanitize_textarea_field($request->get_param('note'));
        $revision = (int) $request->get_param('revision');
        $saved = TTOS_Customer_Profiles::update($email, static function ($profile, $exists) use ($has_paid_history, $text, $revision) {
            if ((!$exists || TTOS_Customer_Profiles::suppression_only($profile)) && !$has_paid_history) {
                return new WP_Error('ttos_customer_missing', __('This customer is no longer available.', 'takeaway-os'), array('status' => 404));
            }
            return TTOS_Customer_Profiles::edit_note($profile, $text, 'manager', $revision);
        });
        return is_wp_error($saved) ? $saved : self::private_response(array('note' => self::note_fields($saved)));
    }

    public static function orders(WP_REST_Request $request) {
        return TTOS_Manager_Orders::listing($request);
    }
}
