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
        add_action('admin_init', array(__CLASS__, 'keep_out_of_admin'), 1);
        add_filter('show_admin_bar', array(__CLASS__, 'hide_admin_bar'), 20);
    }

    private const LINK_DAYS = 7;

    /** A login that only drives: no CRM, no WordPress. */
    public static function driver_only(?WP_User $user = null): bool {
        $user = $user ?: wp_get_current_user();
        return $user && $user->exists() && in_array(self::ROLE, (array) $user->roles, true) && !$user->has_cap('ttos_access') && !$user->has_cap('edit_posts');
    }

    public static function keep_out_of_admin(): void {
        if (wp_doing_ajax() || (defined('DOING_CRON') && DOING_CRON) || !self::driver_only()) return;
        wp_safe_redirect(home_url('/driver/'));
        exit;
    }

    public static function hide_admin_bar($show) {
        return self::driver_only() ? false : $show;
    }

    /** One-tap sign-in link for a driver. Works once, for seven days; a new link replaces the old one. */
    public static function issue_link(int $user_id): string {
        $token = wp_generate_password(40, false, false);
        update_user_meta($user_id, 'ttos_driver_link', array('hash' => hash_hmac('sha256', $token, wp_salt('auth')), 'expires' => time() + self::LINK_DAYS * DAY_IN_SECONDS));
        return add_query_arg('k', $user_id . '.' . $token, home_url('/driver/'));
    }

    private static function link_user(string $key): ?WP_User {
        if (!preg_match('/^(\d+)\.([A-Za-z0-9]{40})$/', $key, $m)) return null;
        $user = get_userdata((int) $m[1]);
        $saved = $user ? get_user_meta($user->ID, 'ttos_driver_link', true) : null;
        if (!$user || !is_array($saved) || (int) ($saved['expires'] ?? 0) < time()) return null;
        if (!hash_equals((string) ($saved['hash'] ?? ''), hash_hmac('sha256', $m[2], wp_salt('auth')))) return null;
        return in_array(self::ROLE, (array) $user->roles, true) ? $user : null;
    }

    /** GET shows a Sign in button (link scanners only GET, so they cannot use up the link); POST signs in. */
    private static function handle_link(string $key): void {
        nocache_headers();
        header('Referrer-Policy: no-referrer');
        $user = self::link_user($key);
        if ($user && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            delete_user_meta($user->ID, 'ttos_driver_link');
            wp_clear_auth_cookie();
            wp_set_current_user($user->ID);
            wp_set_auth_cookie($user->ID, true, is_ssl());
            wp_safe_redirect(home_url('/driver/'));
            exit;
        }
        $shop = get_bloginfo('name');
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>' . esc_html($shop) . '</title>';
        echo '<link rel="stylesheet" href="' . esc_url(TTOS_URL . 'assets/driver.css?ver=' . rawurlencode(TTOS_VERSION)) . '"></head><body><main class="drv-signin">';
        echo '<p class="drv-shop">' . esc_html($shop) . '</p>';
        if ($user) {
            echo '<h1>' . esc_html(sprintf(__('Hi %s', 'takeaway-os'), $user->first_name ?: $user->display_name)) . '</h1>';
            echo '<p>' . esc_html__('Sign in to see your deliveries on this phone. You stay signed in, so add the page to your home screen afterwards.', 'takeaway-os') . '</p>';
            echo '<form method="post" action=""><button class="drv-btn drv-primary" type="submit">' . esc_html__('Sign in', 'takeaway-os') . '</button></form>';
        } else {
            echo '<h1>' . esc_html__('This link has expired', 'takeaway-os') . '</h1>';
            echo '<p>' . esc_html__('Sign-in links work once and last seven days. Ask the shop to send you a new one.', 'takeaway-os') . '</p>';
        }
        echo '</main></body></html>';
        exit;
    }

    private static function send_link_email(WP_User $user, string $link): bool {
        if (!is_email($user->user_email)) return false;
        $shop = get_bloginfo('name');
        return (bool) wp_mail($user->user_email, sprintf(__('Your %s delivery login', 'takeaway-os'), $shop),
            sprintf(__("Hi %1\$s,\n\nTap this link on your phone to see your deliveries for %2\$s:\n%3\$s\n\nIt works once and lasts 7 days. You stay signed in afterwards.", 'takeaway-os'), $user->first_name ?: $user->display_name, $shop, $link));
    }

    private static function share_text(WP_User $user, string $link): string {
        return sprintf(__('Hi %1$s, here is your %2$s delivery login. Tap it on your phone: %3$s', 'takeaway-os'), $user->first_name ?: $user->display_name, get_bloginfo('name'), $link);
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

    /** Cash a driver took on delivery today, minus refunds: what they should hand in. */
    public static function cash_today(int $driver_id = 0): array {
        $start = (new DateTimeImmutable('today', wp_timezone()))->getTimestamp();
        $out = array();
        $orders = wc_get_orders(array('limit' => 500, 'type' => 'shop_order', 'status' => array('completed'), 'date_completed' => '>=' . $start, 'return' => 'objects'));
        foreach ((array) $orders as $order) {
            $id = (int) $order->get_meta('_ttos_driver_id');
            if (!$id || ($driver_id && $id !== $driver_id)) continue;
            if (!class_exists('TTOS_Manager_Orders') || TTOS_Manager_Orders::pay_state($order) !== 'cash') continue;
            $out[$id]['amount'] = ($out[$id]['amount'] ?? 0) + (float) $order->get_total() - (float) $order->get_total_refunded();
            $out[$id]['count'] = ($out[$id]['count'] ?? 0) + 1;
        }
        return $out;
    }

    /** Last seven days of finished deliveries: where the minutes went, and who was late. */
    private static function delivery_stats(): array {
        $since = time() - 7 * DAY_IN_SECONDS;
        $orders = wc_get_orders(array('limit' => 1000, 'type' => 'shop_order', 'status' => array('completed'), 'date_completed' => '>=' . $since, 'return' => 'objects'));
        $sum = array('total' => array(), 'kitchen' => array(), 'road' => array());
        $late = 0; $promised = 0; $per = array();
        foreach ((array) $orders as $order) {
            if (TTOS_WooCommerce::order_fulfilment_method($order) !== 'delivery') continue;
            $t = TTOS_Manager_Orders::stage_times($order);
            if (!$t['placed'] || !$t['done']) continue;
            $sum['total'][] = ($t['done'] - $t['placed']) / 60;
            if ($t['ready'] && ($t['accepted'] ?: $t['placed'])) $sum['kitchen'][] = ($t['ready'] - ($t['accepted'] ?: $t['placed'])) / 60;
            if ($t['out']) $sum['road'][] = ($t['done'] - $t['out']) / 60;
            $by = TTOS_Manager_Orders::promised_by($order);
            if ($by) { $promised++; if ($t['done'] > $by) $late++; }
            $driver = (int) $order->get_meta('_ttos_driver_id');
            if ($driver && $t['out']) $per[$driver][] = ($t['done'] - $t['out']) / 60;
        }
        $avg = static function (array $list): ?int { return $list ? (int) round(array_sum($list) / count($list)) : null; };
        $drivers = array();
        foreach ($per as $id => $list) $drivers[$id] = array('count' => count($list), 'road' => $avg($list));
        return array(
            'delivered' => count($sum['total']),
            'total' => $avg($sum['total']), 'kitchen' => $avg($sum['kitchen']), 'road' => $avg($sum['road']),
            'late' => $late, 'promised' => $promised, 'drivers' => $drivers,
        );
    }

    public static function accounts() {
        $counts = self::active_counts();
        $cash = self::cash_today();
        $stats = self::delivery_stats();
        $rows = array();
        foreach (get_users(array('role' => self::ROLE, 'orderby' => 'display_name')) as $user) {
            $row = self::account_row($user, $counts);
            $row['cash_today'] = round((float) ($cash[$user->ID]['amount'] ?? 0), 2);
            $row['cash_orders'] = (int) ($cash[$user->ID]['count'] ?? 0);
            $row['week'] = $stats['drivers'][$user->ID] ?? null;
            $rows[] = $row;
        }
        unset($stats['drivers']);
        return rest_ensure_response(array(
            'enabled' => TTOS_Feature_Registry::enabled('drivers'),
            'page_url' => home_url('/driver/'),
            'currency' => get_woocommerce_currency(),
            'stats' => $stats,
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
        if ($email === '' && $phone === '') return self::error('ttos_driver_contact', __('Add a mobile number or an email so you can send the login link.', 'takeaway-os'), 400, 'phone');
        if ($email !== '' && !is_email($email)) return self::error('ttos_driver_email', __('That email does not look right.', 'takeaway-os'), 400, 'email');
        if ($phone !== '' && strlen(preg_replace('/\D/', '', $phone)) < 10) return self::error('ttos_driver_phone', __('Enter the full mobile number.', 'takeaway-os'), 400, 'phone');
        $existing = $email !== '' ? get_user_by('email', $email) : false;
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
        $user = get_userdata($id);
        $link = self::issue_link($id);
        $emailed = $email !== '' && self::send_link_email($user, $link);
        return rest_ensure_response(array('ok' => true, 'driver' => self::account_row($user, array()), 'link' => $link,
            'share' => self::share_text($user, $link), 'phone' => $phone,
            'message' => $emailed
                ? sprintf(__('%1$s added. We emailed the sign-in link to %2$s. You can also text it below.', 'takeaway-os'), $name, $email)
                : sprintf(__('%s added. Send them the sign-in link below by text or WhatsApp.', 'takeaway-os'), $name)));
    }

    public static function update_account(WP_REST_Request $request) {
        $id = (int) $request['id'];
        $user = get_userdata($id);
        if (!$user || !in_array(self::ROLE, (array) $user->roles, true)) return self::error('ttos_driver_missing', __('That driver is not on your list.', 'takeaway-os'), 404);
        $action = (string) $request['action'];
        if ($action === 'resend') {
            $link = self::issue_link($id);
            $emailed = self::send_link_email($user, $link);
            return rest_ensure_response(array('ok' => true, 'link' => $link, 'share' => self::share_text($user, $link),
                'phone' => (string) get_user_meta($id, 'ttos_driver_phone', true),
                'message' => $emailed ? sprintf(__('New sign-in link emailed to %s. The old link no longer works.', 'takeaway-os'), $user->user_email)
                    : __('New sign-in link ready below. The old link no longer works.', 'takeaway-os')));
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
            delete_user_meta($id, 'ttos_driver_link');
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
        return self::sort_run($cards);
    }

    /** Orders on the road first, then a nearest-next run from the shop, so the list is the drop order. */
    private static function sort_run(array $cards): array {
        $shop = TTOS_Delivery_ETA::settings()['shop_postcode'];
        $here = $shop !== '' ? TTOS_Delivery_ETA::geocode($shop) : null;
        $groups = array('ttos-out' => array(), 'ttos-ready' => array(), 'other' => array());
        foreach ($cards as $card) $groups[isset($groups[$card['stage']]) ? $card['stage'] : 'other'][] = $card;
        $sorted = array();
        foreach ($groups as $group) {
            $points = array();
            foreach ($group as $index => $card) $points[$index] = $card['postcode'] !== '' ? TTOS_Delivery_ETA::geocode($card['postcode']) : null;
            $from = $here;
            while ($group) {
                $best = null; $best_km = INF;
                foreach ($group as $index => $card) {
                    $p = $points[$index];
                    // No shop postcode set: start from the first stop we can place, then chain.
                    $km = $p ? ($from ? TTOS_Delivery_ETA::distance_km($from['lat'], $from['lng'], $p['lat'], $p['lng']) : 0) : 9999;
                    if ($km < $best_km) { $best_km = $km; $best = $index; }
                }
                $sorted[] = $group[$best];
                if ($points[$best]) $from = $points[$best];
                unset($group[$best]);
            }
        }
        return $sorted;
    }

    /** One satnav link for the whole run (Google Maps takes up to nine stops in between). */
    public static function route_url(array $cards): string {
        $stops = array_values(array_filter(array_map(static function ($card) {
            return $card['stage'] === 'ttos-out' || $card['stage'] === 'ttos-ready' ? ($card['address'] ?: $card['postcode']) : '';
        }, $cards)));
        if (count($stops) < 2) return '';
        $stops = array_slice($stops, 0, 10);
        $last = array_pop($stops);
        return 'https://www.google.com/maps/dir/?api=1&travelmode=driving&destination=' . rawurlencode($last) . '&waypoints=' . rawurlencode(implode('|', $stops));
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
                $orders = self::orders_for(get_current_user_id());
                $cash = self::cash_today(get_current_user_id())[get_current_user_id()] ?? array('amount' => 0, 'count' => 0);
                $response = new WP_REST_Response(array('orders' => $orders, 'time' => time(), 'route' => self::route_url($orders),
                    'cash' => $cash['count'] ? html_entity_decode(wp_strip_all_tags(wc_price($cash['amount']))) : '', 'cash_count' => (int) $cash['count']), 200);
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
        if (isset($_GET['k'])) self::handle_link(sanitize_text_field(wp_unslash($_GET['k'])));
        if (!is_user_logged_in()) {
            // Drivers sign in with the link the shop sends, not a password.
            nocache_headers();
            $shop = get_bloginfo('name');
            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>' . esc_html($shop) . '</title>';
            echo '<link rel="stylesheet" href="' . esc_url(TTOS_URL . 'assets/driver.css?ver=' . rawurlencode(TTOS_VERSION)) . '"></head><body><main class="drv-signin">';
            echo '<p class="drv-shop">' . esc_html($shop) . '</p><h1>' . esc_html__('Deliveries', 'takeaway-os') . '</h1>';
            echo '<p>' . esc_html__('You are signed out on this phone. Ask the shop to send you a new sign-in link, then tap it here.', 'takeaway-os') . '</p>';
            echo '<p><a href="' . esc_url(wp_login_url(home_url('/driver/'))) . '">' . esc_html__('I have a password', 'takeaway-os') . '</a></p>';
            echo '</main></body></html>';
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

