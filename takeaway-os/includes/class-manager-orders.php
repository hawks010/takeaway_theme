<?php
defined('ABSPATH') || exit;

/**
 * Order Desk in the Manager. Reads active orders with the fields the desk needs
 * and moves them only through TTOS_Admin::transition_order (one lock, one table).
 */
final class TTOS_Manager_Orders {
    public const ROUTE = '/manager/orders';
    public const ACTION_ROUTE = '/manager/orders/(?P<id>\d+)';
    private const PAGE_SIZE = 25;
    private const VIEWS = array(
        'new' => array('pending', 'processing', 'on-hold', 'ttos-accepted'),
        'cooking' => array('ttos-prepping'),
        'ready' => array('ttos-ready', 'ttos-out'),
    );

    public static function action_permission(): bool {
        return TTOS_Manager_Preview::permission() && current_user_can('ttos_update_orders');
    }

    public static function routes(): void {
        register_rest_route('ttos/v1', self::ROUTE, array(
            'methods' => 'GET',
            'permission_callback' => array('TTOS_Manager_Preview', 'permission'),
            'callback' => array(__CLASS__, 'listing'),
            'args' => array(
                'board' => array('type' => 'boolean', 'default' => false),
                'page' => array('type' => 'integer', 'default' => 1, 'minimum' => 1, 'maximum' => 400),
                'view' => array('type' => 'string', 'enum' => array('all', 'new', 'cooking', 'ready'), 'default' => 'all'),
                'service' => array('type' => 'string', 'enum' => array('all', 'delivery', 'collection'), 'default' => 'all'),
            ),
        ));
        register_rest_route('ttos/v1', self::ACTION_ROUTE, array(
            'methods' => WP_REST_Server::CREATABLE,
            'permission_callback' => array(__CLASS__, 'action_permission'),
            'callback' => array(__CLASS__, 'act'),
            'args' => array(
                'id' => array('type' => 'integer', 'minimum' => 1, 'required' => true),
                'status' => array('type' => 'string', 'maxLength' => 20),
                'expected_stage' => array('type' => 'string', 'maxLength' => 20),
                'prep_minutes' => array('type' => 'integer', 'minimum' => 1, 'maximum' => 600),
                'assign_driver' => array('type' => 'boolean'),
                'driver_id' => array('type' => 'integer', 'minimum' => 0),
            ),
        ));
    }

    private static function view_of(string $stage): string {
        foreach (self::VIEWS as $view => $stages) {
            if (in_array($stage, $stages, true)) return $view;
        }
        return '';
    }

    public static function display_postcode(string $postcode): string {
        $compact = TTOS_Delivery_ETA::normalise_postcode($postcode);
        return strlen($compact) >= 5 ? substr($compact, 0, -3) . ' ' . substr($compact, -3) : $compact;
    }

    /**
     * Payment state for the board, so staff never cook an unpaid online order by mistake.
     * awaiting = online payment not finished; check = needs a manual check (bank transfer, on hold);
     * cash = collect money on handover; paid = taken online.
     */
    public static function pay_state($order): string {
        $status = $order->get_status();
        if (in_array($status, array('pending', 'failed'), true)) return 'awaiting';
        if ($status === 'on-hold') return 'check';
        $method = (string) $order->get_payment_method();
        if (in_array($method, array('cod', 'cash'), true) || stripos((string) $order->get_payment_method_title(), 'cash') !== false) return 'cash';
        if (in_array($method, array('bacs', 'cheque'), true) && !$order->get_date_paid()) return 'check';
        return 'paid';
    }

    public static function row($order): array {
        $date = $order->get_date_created();
        $stage = TTOS_WooCommerce::kitchen_status($order);
        $method = TTOS_WooCommerce::order_fulfilment_method($order);
        $preference = $order->get_meta('_ttos_fulfilment_method');
        $driver_id = (int) $order->get_meta('_ttos_driver_id');
        $eta = '';
        if ($method === 'delivery' && TTOS_Feature_Registry::surface_visible('desk.eta')
            && in_array($stage, array('pending', 'processing', 'on-hold', 'ttos-accepted', 'ttos-prepping', 'ttos-ready', 'ttos-out'), true)) {
            $estimate = TTOS_Delivery_ETA::for_order($order);
            if ($estimate) $eta = $estimate['label'];
        }
        $postcode = (string) ($method === 'delivery' ? ($order->get_shipping_postcode() ?: $order->get_billing_postcode()) : '');
        return array(
            'id' => $order->get_id(),
            'age_minutes' => TTOS_Feature_Registry::enabled('kds_pro') && $date ? max(0, (int) floor((time() - $date->getTimestamp()) / 60)) : null,
            'earlier' => $date && wp_date('Y-m-d', $date->getTimestamp()) !== wp_date('Y-m-d'),
            'received' => $date ? wp_date('j M, H:i', $date->getTimestamp()) : '',
            'woo_status' => wc_get_order_status_name($order->get_status()),
            'kitchen_stage' => in_array($stage, array('ttos-accepted', 'ttos-prepping', 'ttos-ready', 'ttos-out'), true) ? $stage : '',
            'stage' => $stage,
            'method' => $method,
            'payment' => sanitize_text_field((string) $order->get_payment_method_title()),
            'pay' => self::pay_state($order),
            'placed_ts' => $date ? $date->getTimestamp() : null,
            'note' => is_callable(array($order, 'get_customer_note')) ? sanitize_textarea_field((string) $order->get_customer_note()) : '',
            'service_preference' => in_array($preference, array('delivery', 'collection'), true) ? $preference : '',
            'total' => $order->get_total(),
            'currency' => $order->get_currency(),
            'items' => array_values(array_map(static function ($item): array {
                return array(
                    'id' => $item->get_id(),
                    'name' => $item->get_name(),
                    'quantity' => $item->get_quantity(),
                    'choices' => TTOS_WooCommerce::order_item_choices($item),
                );
            }, $order->get_items())),
            'customer' => sanitize_text_field((string) ($order->get_shipping_first_name() ?: $order->get_billing_first_name())),
            'postcode' => $postcode !== '' ? self::display_postcode($postcode) : '',
            'due' => ($due = TTOS_WooCommerce::active_prep_due($order)) ? wp_date('H:i', $due) : '',
            'driver' => $driver_id ? array('id' => $driver_id, 'name' => TTOS_Drivers::driver_name($driver_id)) : null,
            'eta' => $eta,
            'actions' => current_user_can('ttos_update_orders') ? TTOS_Admin::next_statuses($order) : array(),
            'can_assign' => current_user_can('ttos_update_orders') && TTOS_Drivers::can_assign($order),
        );
    }

    /** A bounded, read-only recap. Never let a history failure hide live tickets. */
    private static function recent_completions(string $service): ?array {
        try {
            $start = (new DateTimeImmutable('today', wp_timezone()))->getTimestamp();
            $batch = wc_get_orders(array(
                'type' => 'shop_order', 'status' => array('completed'), 'date_completed' => '>=' . $start,
                'limit' => 25, 'orderby' => 'modified', 'order' => 'DESC', 'return' => 'objects',
            ));
            if (!is_array($batch)) return null;
            $rows = array();
            foreach ($batch as $order) {
                $method = TTOS_WooCommerce::order_fulfilment_method($order);
                if ($service !== 'all' && $service !== $method) continue;
                $finished = $order->get_date_completed();
                if (!$finished || $finished->getTimestamp() < $start) continue;
                $rows[] = array(
                    'id' => $order->get_id(), 'method' => $method,
                    'total' => $order->get_total(), 'currency' => $order->get_currency(),
                    'time' => wp_date('H:i', $finished->getTimestamp()),
                );
            }
            usort($rows, static function ($a, $b) { return strcmp($b['time'], $a['time']); });
            return array_slice($rows, 0, 6);
        } catch (Throwable $error) {
            return null;
        }
    }

    public static function listing(WP_REST_Request $request) {
        if (!TTOS_WooCommerce::active()) {
            return new WP_Error('ttos_orders_unavailable', __('Order data is unavailable.', 'takeaway-os'), array('status' => 503));
        }
        $page = max(1, (int) $request->get_param('page'));
        $view = (string) ($request->get_param('view') ?? 'all');
        $service = (string) ($request->get_param('service') ?? 'all');
        try {
            // Active orders are a small set; read them all so stage filters and counts agree.
            $active = array();
            for ($batch_page = 1; ; $batch_page++) {
                $batch = wc_get_orders(array(
                    'type' => 'shop_order', 'status' => TTOS_WooCommerce::ACTIVE_ORDER_STATUSES,
                    'limit' => 100, 'page' => $batch_page, 'orderby' => 'ID', 'order' => 'DESC', 'return' => 'objects',
                ));
                if (!is_array($batch)) throw new RuntimeException('WooCommerce order query did not return a list.');
                foreach ($batch as $order) $active[] = $order;
                if (count($batch) < 100) break;
            }
            $counts = array('all' => 0, 'new' => 0, 'cooking' => 0, 'ready' => 0);
            $matching = array();
            foreach ($active as $order) {
                $method = TTOS_WooCommerce::order_fulfilment_method($order);
                if ($service !== 'all' && $method !== $service) continue;
                $order_view = self::view_of(TTOS_WooCommerce::kitchen_status($order));
                $counts['all']++;
                if ($order_view !== '') $counts[$order_view]++;
                if ($view === 'all' || $view === $order_view) $matching[] = $order;
            }
            $slice = array_slice($matching, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE);
            $orders = array_map(array(__CLASS__, 'row'), $slice);
        } catch (Throwable $error) {
            return new WP_Error('ttos_orders_unavailable', __('Order data is unavailable.', 'takeaway-os'), array('status' => 503));
        }
        $drivers = array();
        if (current_user_can('ttos_update_orders') && TTOS_Feature_Registry::surface_visible('desk.assign_driver')) {
            foreach (TTOS_Drivers::drivers() as $id => $name) $drivers[] = array('id' => $id, 'name' => $name);
        }
        return self::response(array(
            'orders' => $orders,
            'done' => $view === 'all' && $request->get_param('board') ? self::recent_completions($service) : array(),
            'page' => $page,
            'has_more' => $page < min(400, (int) ceil(count($matching) / self::PAGE_SIZE)),
            'counts' => $counts,
            'drivers' => $drivers,
            'checked_at' => wp_date('H:i:s'),
            'server_ts' => time(),
        ));
    }

    public static function act(WP_REST_Request $request) {
        if (!TTOS_WooCommerce::active()) {
            return new WP_Error('ttos_orders_unavailable', __('Order data is unavailable.', 'takeaway-os'), array('status' => 503));
        }
        $id = (int) $request->get_param('id');
        if (!wc_get_order($id)) {
            return new WP_Error('ttos_order_missing', __('This order is no longer available.', 'takeaway-os'), array('status' => 404));
        }
        $payload = array('order_id' => $id);
        if ($request->get_param('assign_driver')) {
            $payload['assign_driver'] = '1';
            $payload['driver_id'] = (int) $request->get_param('driver_id');
        } else {
            $payload['status'] = (string) $request->get_param('status');
            $payload['expected_stage'] = (string) $request->get_param('expected_stage');
            if ($request->get_param('prep_minutes') !== null) $payload['prep_minutes'] = (int) $request->get_param('prep_minutes');
        }
        $result = TTOS_Admin::transition_order($payload);
        if (empty($result['ok'])) {
            return new WP_Error('ttos_order_action', (string) $result['message'], array('status' => (int) ($result['code'] ?? 400)));
        }
        $order = wc_get_order($id);
        return self::response(array('message' => (string) $result['message'], 'order' => $order ? self::row($order) : null));
    }

    private static function response(array $data): WP_REST_Response {
        $response = new WP_REST_Response($data);
        $response->header('Cache-Control', 'private, no-store, max-age=0');
        return $response;
    }
}
