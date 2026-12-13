<?php

defined('ABSPATH') || exit;

/**
 * Drivers without an app: a ttos_driver role, an "Assign driver" control on
 * the Order Desk and a phone-friendly /driver/ page. Driver actions go
 * through the same locked stage rules as the Order Desk, so the desk,
 * kitchen, tracker and driver always agree. Payment status is never changed
 * by a driver.
 */
final class TTOS_Drivers {
    public const ROLE = 'ttos_driver';
    public const CAP = 'ttos_driver_deliveries';
    private const ACTIONS = array(
        'on_my_way' => array('status' => 'ttos-out', 'from' => 'ttos-ready'),
        'delivered' => array('status' => 'completed', 'from' => 'ttos-out'),
    );
    private const ASSIGNABLE_STAGES = array('ttos-accepted', 'ttos-prepping', 'ttos-ready');

    public static function hooks(): void {
        add_action('init', array(__CLASS__, 'ensure_role'));
        add_action('init', array(__CLASS__, 'add_rewrite'));
        add_filter('query_vars', array(__CLASS__, 'query_vars'));
        add_action('template_redirect', array(__CLASS__, 'render_page'));
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }

    public static function role_capabilities(): array {
        return array('read' => true, self::CAP => true);
    }

    public static function ensure_role(): void {
        if (function_exists('get_role') && !get_role(self::ROLE)) {
            add_role(self::ROLE, __('Takeaway driver', 'takeaway-os'), self::role_capabilities());
        }
    }

    /* ---------- Assigning ---------- */

    public static function assign(int $order_id, int $driver_id): array {
        if (!TTOS_Feature_Registry::enabled('drivers')) return self::result(false, 404, __('Drivers are switched off.', 'takeaway-os'));
        if (!current_user_can('ttos_update_orders')) return self::result(false, 403, __('You cannot assign drivers.', 'takeaway-os'));
        $order = function_exists('wc_get_order') ? wc_get_order($order_id) : null;
        if (!$order) return self::result(false, 404, __('Order not found.', 'takeaway-os'));
        if (TTOS_WooCommerce::order_fulfilment_method($order) !== 'delivery') {
            return self::result(false, 400, __('Only delivery orders can be given to a driver.', 'takeaway-os'));
        }
        if ($driver_id !== 0 && !self::is_driver($driver_id)) {
            return self::result(false, 400, __('Choose a user with the driver role.', 'takeaway-os'));
        }
        $order->update_meta_data('_ttos_driver_id', $driver_id);
        $order->update_meta_data('_ttos_driver_assigned_at', $driver_id ? time() : 0);
        $order->save();
        do_action('ttos_driver_assigned', $order_id, $driver_id);
        return self::result(true, 200, $driver_id ? sprintf(__('Order #%d given to %s.', 'takeaway-os'), $order_id, self::driver_name($driver_id)) : sprintf(__('Driver removed from order #%d.', 'takeaway-os'), $order_id));
    }

    public static function is_driver(int $user_id): bool {
        $user = get_userdata($user_id);
        return $user && in_array(self::ROLE, (array) ($user->roles ?? array()), true);
    }

    public static function driver_name(int $user_id): string {
        $user = get_userdata($user_id);
        return $user ? (string) ($user->display_name ?? '') : '';
    }

    /** @return array<int,string> driver id => name, for the Order Desk select. */
    public static function drivers(): array {
        if (!function_exists('get_users')) return array();
        $out = array();
        foreach ((array) get_users(array('role' => self::ROLE, 'orderby' => 'display_name', 'fields' => array('ID', 'display_name'))) as $user) {
            $out[(int) $user->ID] = (string) $user->display_name;
        }
        return $out;
    }

    public static function can_assign($order): bool {
        return TTOS_Feature_Registry::surface_visible('desk.assign_driver')
            && TTOS_WooCommerce::order_fulfilment_method($order) === 'delivery'
            && in_array(TTOS_WooCommerce::kitchen_status($order), self::ASSIGNABLE_STAGES, true);
    }

    /* ---------- Driver view ---------- */

    public static function orders_for(int $driver_id): array {
        if (!TTOS_Feature_Registry::enabled('drivers') || $driver_id < 1) return array();
        $cards = array();
        for ($page = 1; ; $page++) {
            $batch = wc_get_orders(array('limit' => 100, 'page' => $page, 'orderby' => 'ID', 'order' => 'ASC', 'type' => 'shop_order', 'status' => TTOS_WooCommerce::ACTIVE_ORDER_STATUSES, 'return' => 'objects'));
            foreach ((array) $batch as $order) {
                if ((int) $order->get_meta('_ttos_driver_id') !== $driver_id) continue;
                if (!in_array(TTOS_WooCommerce::kitchen_status($order), array_merge(self::ASSIGNABLE_STAGES, array('ttos-out')), true)) continue;
                $cards[] = self::card($order);
            }
            if (count((array) $batch) < 100) break;
        }
        return $cards;
    }

    /** Only what a driver needs for the run: no email, account or history. */
    private static function card($order): array {
        $get = static function (string $method) use ($order): string {
            return method_exists($order, $method) ? trim((string) $order->$method()) : '';
        };
        $first = $get('get_shipping_first_name') ?: $get('get_billing_first_name');
        if ($first === '') $first = strtok($get('get_formatted_billing_full_name'), ' ') ?: '';
        $postcode = $get('get_shipping_postcode') ?: $get('get_billing_postcode');
        $address = implode(', ', array_filter(array($get('get_shipping_address_1') ?: $get('get_billing_address_1'), $get('get_shipping_address_2') ?: $get('get_billing_address_2'), $get('get_shipping_city') ?: $get('get_billing_city'), $postcode)));
        $eta = TTOS_Feature_Registry::surface_visible('driver.eta') ? TTOS_Delivery_ETA::for_order($order) : null;
        return array(
            'id' => (int) $order->get_id(),
            'stage' => TTOS_WooCommerce::kitchen_status($order),
            'first_name' => $first,
            'phone' => $get('get_shipping_phone') ?: $get('get_billing_phone'),
            'address' => $address,
            'postcode' => $postcode,
            'notes' => $get('get_customer_note'),
            'total' => function_exists('wc_price') ? html_entity_decode(wp_strip_all_tags(wc_price((float) $order->get_total(), array('currency' => $order->get_currency()))), ENT_QUOTES) : number_format((float) $order->get_total(), 2),
            'paid' => (bool) $order->is_paid(),
            'eta' => $eta,
        );
    }

    /** A driver flags a delivery problem; it shows on the order's history in the Manager. */
    public static function problem(int $order_id, string $text): array {
        $order = function_exists('wc_get_order') ? wc_get_order($order_id) : null;
        if (!$order || !current_user_can(self::CAP) || (int) $order->get_meta('_ttos_driver_id') !== get_current_user_id()) {
            return self::result(false, 403, __('This delivery is not assigned to you.', 'takeaway-os'));
        }
        $text = trim(mb_substr($text, 0, 500));
        if ($text === '') return self::result(false, 400, __('Say what went wrong.', 'takeaway-os'));
        $order->add_order_note('Issue: Delivery problem — ' . $text . ' (driver ' . wp_get_current_user()->display_name . ')', 0, false);
        $order->update_meta_data('_ttos_issue_count', (int) $order->get_meta('_ttos_issue_count') + 1);
        $order->save();
        return self::result(true, 200, __('Problem sent to the shop.', 'takeaway-os'));
    }

    public static function act(int $order_id, string $action): array {
        if (!TTOS_Feature_Registry::enabled('drivers')) return self::result(false, 404, __('Drivers are switched off.', 'takeaway-os'));
        if (!isset(self::ACTIONS[$action])) return self::result(false, 400, __('Unknown action.', 'takeaway-os'));
        $driver = get_current_user_id();
        $order = function_exists('wc_get_order') ? wc_get_order($order_id) : null;
        if (!$order || !current_user_can(self::CAP) || (int) $order->get_meta('_ttos_driver_id') !== $driver) {
            return self::result(false, 403, __('This delivery is not assigned to you.', 'takeaway-os'));
        }
        $result = TTOS_Admin::transition_order(array('order_id' => $order_id, 'status' => self::ACTIONS[$action]['status']));
        if (empty($result['ok'])) return self::result(false, (int) ($result['code'] ?? 409), (string) $result['message']);
        // Departure and trip time are stamped inside TTOS_Admin::transition_order for every route.
        return self::result(true, 200, (string) $result['message']);
    }

    private static function result(bool $ok, int $code, string $message): array {
        return array('ok' => $ok, 'code' => $code, 'message' => $message);
    }

    /* ---------- REST ---------- */

    public static function register_routes(): void {
        register_rest_route('ttos/v1', '/driver/orders', array(
            'methods' => WP_REST_Server::READABLE,
            'permission_callback' => static function () { return current_user_can(self::CAP); },
            'callback' => static function () {
                if (!TTOS_Feature_Registry::enabled('drivers')) return new WP_REST_Response(array('message' => 'Drivers are switched off.'), 404);
                $response = new WP_REST_Response(array('orders' => self::orders_for(get_current_user_id()), 'time' => time()), 200);
                $response->header('Cache-Control', 'no-store, private');
                return $response;
            },
        ));
        register_rest_route('ttos/v1', '/driver/orders/(?P<id>\d+)', array(
            'methods' => WP_REST_Server::CREATABLE,
            'permission_callback' => static function () { return current_user_can(self::CAP); },
            'callback' => static function (WP_REST_Request $request) {
                $action = sanitize_key((string) $request->get_param('action'));
                $r = $action === 'problem'
                    ? self::problem(absint($request->get_param('id')), sanitize_textarea_field((string) $request->get_param('text')))
                    : self::act(absint($request->get_param('id')), $action);
                return new WP_REST_Response(array('ok' => $r['ok'], 'message' => $r['message']), $r['code']);
            },
        ));
        register_rest_route('ttos/v1', '/orders/(?P<id>\d+)/driver', array(
            'methods' => WP_REST_Server::CREATABLE,
            'permission_callback' => static function () { return current_user_can('ttos_update_orders'); },
            'callback' => static function (WP_REST_Request $request) {
                $r = self::assign(absint($request->get_param('id')), absint($request->get_param('driver_id')));
                return new WP_REST_Response(array('ok' => $r['ok'], 'message' => $r['message']), $r['code']);
            },
        ));
    }

    /* ---------- /driver/ page ---------- */

    public static function add_rewrite(): void {
        add_rewrite_rule('^driver/?$', 'index.php?ttos_driver=page', 'top');
        add_rewrite_rule('^driver/manifest\.webmanifest$', 'index.php?ttos_driver=manifest', 'top');
        if (get_option('ttos_driver_rewrite') !== '1') {
            flush_rewrite_rules(false);
            update_option('ttos_driver_rewrite', '1', false);
        }
    }

    public static function query_vars(array $vars): array {
        $vars[] = 'ttos_driver';
        return $vars;
    }

    public static function render_page(): void {
        $view = function_exists('get_query_var') ? (string) get_query_var('ttos_driver') : '';
        if ($view === '') return;
        if (!TTOS_Feature_Registry::surface_visible('page.driver')) {
            status_header(404);
            return;
        }
        nocache_headers();
        if ($view === 'manifest') {
            header('Content-Type: application/manifest+json; charset=utf-8');
            echo wp_json_encode(array(
                'name' => get_bloginfo('name') . ' deliveries',
                'short_name' => 'Deliveries',
                'start_url' => home_url('/driver/'),
                'scope' => home_url('/driver/'),
                'display' => 'standalone',
                'background_color' => '#111111',
                'theme_color' => '#111111',
            ));
            exit;
        }
        if (!is_user_logged_in()) {
            wp_safe_redirect(wp_login_url(home_url('/driver/')));
            exit;
        }
        if (!current_user_can(self::CAP)) {
            status_header(403);
            wp_die(esc_html__('This page is for delivery drivers.', 'takeaway-os'), '', array('response' => 403));
        }
        $config = array(
            'root' => esc_url_raw(rest_url('ttos/v1/driver/orders')),
            'nonce' => wp_create_nonce('wp_rest'),
            'shop' => get_bloginfo('name'),
            'logout' => wp_logout_url(home_url('/driver/')),
        );
        header('Content-Type: text/html; charset=utf-8');
        include TTOS_DIR . 'templates/driver.php';
        exit;
    }
}

