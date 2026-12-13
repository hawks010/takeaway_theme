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
        add_filter('login_redirect', array(__CLASS__, 'login_redirect'), 20, 3);
    }

    /** Drivers land on their deliveries, never in wp-admin. */
    public static function login_redirect($to, $requested, $user) {
        if ($user instanceof WP_User && in_array(self::ROLE, (array) $user->roles, true) && !$user->has_cap('ttos_access')) {
            return home_url('/driver/');
        }
        return $to;
    }

    /* ---------- Driver accounts (Manager > Settings > Drivers) ---------- */

    /** Owners and managers look after their own drivers. Kitchen and driver logins cannot. */
    public static function staff_permission(): bool {
        return current_user_can('ttos_update_orders') && (current_user_can('ttos_view_reports') || current_user_can('manage_options'));
    }

    private static function active_counts(): array {
        $counts = array();
        if (!function_exists('wc_get_orders')) return $counts;
        $orders = wc_get_orders(array('limit' => 300, 'type' => 'shop_order', 'status' => TTOS_WooCommerce::ACTIVE_ORDER_STATUSES, 'return' => 'objects'));
        foreach ((array) $orders as $order) {
            $id = (int) $order->get_meta('_ttos_driver_id');
            if ($id) $counts[$id] = ($counts[$id] ?? 0) + 1;
        }
        return $counts;
    }

    private static function account_row(WP_User $user, array $counts): array {
        return array(
            'id' => (int) $user->ID,
            'name' => (string) $user->display_name,
            'email' => (string) $user->user_email,
            'phone' => (string) get_user_meta($user->ID, 'ttos_driver_phone', true),
            'active' => (int) ($counts[$user->ID] ?? 0),
            'added' => $user->user_registered ? wp_date('j M Y', strtotime($user->user_registered . ' UTC')) : '',
        );
    }

    public static function accounts() {
        $counts = self::active_counts();
        $rows = array();
        foreach (get_users(array('role' => self::ROLE, 'orderby' => 'display_name')) as $user) $rows[] = self::account_row($user, $counts);
        return rest_ensure_response(array(
            'enabled' => TTOS_Feature_Registry::enabled('drivers'),
            'page_url' => home_url('/driver/'),
            'drivers' => $rows,
        ));
    }

    private static function error(string $code, string $message, int $status, string $field = '') {
        return new WP_Error($code, $message, array('status' => $status, 'field' => $field));
    }

    public static function create_account(WP_REST_Request $request) {
        $name = sanitize_text_field((string) $request['name']);
        $email = sanitize_email((string) $request['email']);
        $phone = sanitize_text_field((string) $request['phone']);
        if ($name === '') return self::error('ttos_driver_name', __('Enter the driver\'s name.', 'takeaway-os'), 400, 'name');
        if (!is_email($email)) return self::error('ttos_driver_email', __('Enter a working email address. The login link is sent there.', 'takeaway-os'), 400, 'email');
        $existing = get_user_by('email', $email);
        if ($existing) {
            return in_array(self::ROLE, (array) $existing->roles, true)
                ? self::error('ttos_driver_exists', __('This driver is already on your list.', 'takeaway-os'), 409, 'email')
                : self::error('ttos_driver_taken', __('That email already belongs to another account on this site. Use a different email for the driver.', 'takeaway-os'), 409, 'email');
        }
        $base = sanitize_user(strtolower(str_replace(' ', '.', remove_accents($name))), true) ?: 'driver';
        $login = $base;
        for ($n = 2; username_exists($login); $n++) $login = $base . $n;
        $id = wp_insert_user(array(
            'user_login' => $login, 'user_email' => $email, 'user_pass' => wp_generate_password(32, true, true),
            'display_name' => $name, 'first_name' => strtok($name, ' ') ?: $name, 'role' => self::ROLE,
        ));
        if (is_wp_error($id)) return self::error('ttos_driver_failed', $id->get_error_message(), 400);
        if ($phone !== '') update_user_meta($id, 'ttos_driver_phone', $phone);
        update_user_meta($id, 'show_admin_bar_front', 'false');
        wp_new_user_notification($id, null, 'user');
        return rest_ensure_response(array('ok' => true, 'driver' => self::account_row(get_userdata($id), array()),
            'message' => sprintf(__('%1$s added. We emailed %2$s a link to set a password, then they sign in at the driver page.', 'takeaway-os'), $name, $email)));
    }

    public static function update_account(WP_REST_Request $request) {
        $id = (int) $request['id'];
        $user = get_userdata($id);
        if (!$user || !in_array(self::ROLE, (array) $user->roles, true)) return self::error('ttos_driver_missing', __('That driver is not on your list.', 'takeaway-os'), 404);
        $action = (string) $request['action'];
        if ($action === 'resend') {
            $sent = retrieve_password($user->user_login);
            if (is_wp_error($sent)) return self::error('ttos_driver_mail', __('The email could not be sent. Check the site can send email, then try again.', 'takeaway-os'), 500);
            return rest_ensure_response(array('ok' => true, 'message' => sprintf(__('New login link sent to %s.', 'takeaway-os'), $user->user_email)));
        }
        if ($action === 'remove') {
            $freed = 0;
            foreach ((array) wc_get_orders(array('limit' => 300, 'type' => 'shop_order', 'status' => TTOS_WooCommerce::ACTIVE_ORDER_STATUSES, 'return' => 'objects')) as $order) {
                if ((int) $order->get_meta('_ttos_driver_id') !== $id) continue;
                $order->update_meta_data('_ttos_driver_id', 0);
                $order->add_order_note(sprintf('Driver %s removed from staff; delivery needs a new driver.', $user->display_name), 0, false);
                $order->save();
                $freed++;
            }
            $user->remove_role(self::ROLE);
            WP_Session_Tokens::get_instance($id)->destroy_all();
            return rest_ensure_response(array('ok' => true, 'message' => $freed
                ? sprintf(_n('%1$s removed. %2$d delivery needs a new driver.', '%1$s removed. %2$d deliveries need a new driver.', $freed, 'takeaway-os'), $user->display_name, $freed)
                : sprintf(__('%s removed and signed out.', 'takeaway-os'), $user->display_name)));
        }
        $name = sanitize_text_field((string) $request['name']);
        if ($name === '') return self::error('ttos_driver_name', __('Enter the driver\'s name.', 'takeaway-os'), 400, 'name');
        wp_update_user(array('ID' => $id, 'display_name' => $name));
        update_user_meta($id, 'ttos_driver_phone', sanitize_text_field((string) $request['phone']));
        return rest_ensure_response(array('ok' => true, 'message' => sprintf(__('%s saved.', 'takeaway-os'), $name)));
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
            // WooCommerce calls every processing order "paid", cash on delivery included. Use the desk's payment state.
            'pay' => $pay = (class_exists('TTOS_Manager_Orders') ? TTOS_Manager_Orders::pay_state($order) : ((bool) $order->is_paid() ? 'paid' : 'cash')),
            'paid' => in_array($pay, array('paid', 'replacement'), true),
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
        register_rest_route('ttos/v1', '/manager/drivers', array(
            array('methods' => 'GET', 'permission_callback' => array(__CLASS__, 'staff_permission'), 'callback' => array(__CLASS__, 'accounts')),
            array('methods' => WP_REST_Server::CREATABLE, 'permission_callback' => array(__CLASS__, 'staff_permission'), 'callback' => array(__CLASS__, 'create_account'),
                'args' => array(
                    'name' => array('type' => 'string', 'maxLength' => 80, 'default' => ''),
                    'email' => array('type' => 'string', 'maxLength' => 100, 'default' => ''),
                    'phone' => array('type' => 'string', 'maxLength' => 30, 'default' => ''),
                )),
        ));
        register_rest_route('ttos/v1', '/manager/drivers/(?P<id>\d+)', array(
            'methods' => WP_REST_Server::CREATABLE, 'permission_callback' => array(__CLASS__, 'staff_permission'), 'callback' => array(__CLASS__, 'update_account'),
            'args' => array(
                'id' => array('type' => 'integer', 'minimum' => 1, 'required' => true),
                'action' => array('type' => 'string', 'enum' => array('save', 'resend', 'remove'), 'default' => 'save'),
                'name' => array('type' => 'string', 'maxLength' => 80, 'default' => ''),
                'phone' => array('type' => 'string', 'maxLength' => 30, 'default' => ''),
            ),
        ));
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

