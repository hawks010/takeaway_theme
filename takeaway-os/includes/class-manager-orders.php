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

    /** Money back to customers: owners and managers, never kitchen or driver logins. */
    public static function refund_permission(): bool {
        return self::action_permission() && (current_user_can('ttos_view_reports') || current_user_can('manage_woocommerce'));
    }

    public const ISSUE_TYPES = array(
        'missing' => 'Missing item', 'wrong' => 'Wrong item', 'late' => 'Late', 'quality' => 'Food quality',
        'allergy' => 'Allergy concern', 'delivery' => 'Delivery problem', 'other' => 'Other',
    );

    public static function routes(): void {
        $id = array('id' => array('type' => 'integer', 'minimum' => 1, 'required' => true));
        register_rest_route('ttos/v1', self::ACTION_ROUTE . '/detail', array(
            'methods' => 'GET', 'permission_callback' => array('TTOS_Manager_Preview', 'permission'),
            'callback' => array(__CLASS__, 'detail'), 'args' => $id,
        ));
        register_rest_route('ttos/v1', self::ACTION_ROUTE . '/issue', array(
            'methods' => WP_REST_Server::CREATABLE, 'permission_callback' => array(__CLASS__, 'action_permission'),
            'callback' => array(__CLASS__, 'issue'),
            'args' => $id + array(
                'type' => array('type' => 'string', 'enum' => array_keys(self::ISSUE_TYPES), 'required' => true),
                'text' => array('type' => 'string', 'maxLength' => 1000, 'default' => ''),
            ),
        ));
        register_rest_route('ttos/v1', self::ACTION_ROUTE . '/refund', array(
            'methods' => WP_REST_Server::CREATABLE, 'permission_callback' => array(__CLASS__, 'refund_permission'),
            'callback' => array(__CLASS__, 'refund'),
            'args' => $id + array(
                'amount' => array('type' => 'number', 'minimum' => 0.01, 'required' => true),
                'lines' => array('type' => 'array', 'default' => array(), 'items' => array('type' => 'object')),
                'reason' => array('type' => 'string', 'maxLength' => 300, 'default' => ''),
                'to_card' => array('type' => 'boolean', 'default' => false),
                'expected_refunded' => array('type' => 'number', 'minimum' => 0, 'required' => true),
            ),
        ));
        register_rest_route('ttos/v1', self::ACTION_ROUTE . '/replacement', array(
            'methods' => WP_REST_Server::CREATABLE, 'permission_callback' => array(__CLASS__, 'action_permission'),
            'callback' => array(__CLASS__, 'replacement'),
            'args' => $id + array(
                'lines' => array('type' => 'array', 'required' => true, 'minItems' => 1, 'maxItems' => 50, 'items' => array('type' => 'object')),
                'reason' => array('type' => 'string', 'maxLength' => 300, 'default' => ''),
            ),
        ));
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
        if ((int) $order->get_meta('_ttos_replacement_of')) return 'replacement';
        $status = $order->get_status();
        if (in_array($status, array('pending', 'failed'), true)) return 'awaiting';
        if ($status === 'on-hold') return 'check';
        $method = (string) $order->get_payment_method();
        if (in_array($method, array('cod', 'cash'), true) || stripos((string) $order->get_payment_method_title(), 'cash') !== false) return 'cash';
        if (in_array($method, array('bacs', 'cheque'), true) && !$order->get_date_paid()) return 'check';
        return 'paid';
    }

    /** Use the checkout snapshot even when the dish has changed or been deleted. */
    private static function disclosures($item): array {
        $rows = TTOS_WooCommerce::order_item_allergen_rows($item);
        return array_map(static function ($row) {
            return $row['key'] === __('Recorded allergens', 'takeaway-os') ? $row['value'] : $row['key'] . ' · ' . $row['value'];
        }, $rows ?: array(array('key' => 'Allergens', 'value' => 'No order record. Check with the kitchen.')));
    }

    public static function order_allergens($order): array {
        $names = array();
        foreach ($order->get_items() as $item) {
            foreach (self::disclosures($item) as $text) $names[$text] = $text;
        }
        return array_values($names);
    }

    public static function mentions_allergy(string $text): bool {
        return (bool) preg_match('/allerg|anaphyla|coeliac|celiac|gluten|nut|peanut|sesame|dairy|lactose|shellfish|epipen|intoleran/i', $text);
    }

    private static function find(int $id) {
        $order = function_exists('wc_get_order') ? wc_get_order($id) : null;
        return $order && $order->get_type() === 'shop_order' ? $order : null;
    }

    private static function money_round(float $value): float {
        return round($value, (int) wc_get_price_decimals());
    }

    /** Can this order be refunded straight back to the customer's card by its payment provider? */
    private static function card_refund_possible($order): bool {
        if (!$order->is_paid() && !$order->get_date_paid()) return false;
        $gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
        $gateway = $gateways[$order->get_payment_method()] ?? null;
        return $gateway && $gateway->supports('refunds') && !in_array($order->get_payment_method(), array('cod', 'bacs', 'cheque'), true);
    }

    public static function detail(WP_REST_Request $request) {
        $order = self::find((int) $request['id']);
        if (!$order) return new WP_Error('ttos_order_missing', __('Order not found.', 'takeaway-os'), array('status' => 404));
        $manager = current_user_can('ttos_view_reports') || current_user_can('manage_woocommerce');
        $items = array();
        foreach ($order->get_items() as $item_id => $item) {
            $qty = (int) $item->get_quantity();
            $line = (float) $item->get_total() + (float) $item->get_total_tax();

            $items[] = array(
                'id' => $item_id, 'name' => $item->get_name(), 'quantity' => $qty,
                'refunded_qty' => abs((int) $order->get_qty_refunded_for_item($item_id)),
                'line_total' => self::money_round($line),
                'unit' => $qty ? self::money_round($line / $qty) : 0,
                'choices' => TTOS_WooCommerce::order_item_choices($item),
                'allergens' => implode(' / ', self::disclosures($item)),
            );
        }
        $notes = array();
        foreach (wc_get_order_notes(array('order_id' => $order->get_id(), 'limit' => 40)) as $note) {
            $notes[] = array(
                'text' => wp_strip_all_tags((string) $note->content),
                'when' => $note->date_created ? wp_date('j M, H:i', $note->date_created->getTimestamp()) : '',
                'by' => (string) $note->added_by,
                'customer' => (bool) $note->customer_note,
                'issue' => strpos((string) $note->content, 'Issue: ') === 0,
            );
        }
        $refunds = array();
        foreach ($order->get_refunds() as $refund) {
            $refunds[] = array(
                'amount' => (float) $refund->get_amount(), 'reason' => (string) $refund->get_reason(),
                'when' => $refund->get_date_created() ? wp_date('j M, H:i', $refund->get_date_created()->getTimestamp()) : '',
                'to_card' => (bool) $refund->get_refunded_payment(),
            );
        }
        $method = TTOS_WooCommerce::order_fulfilment_method($order);
        $address = $method === 'delivery' ? implode(', ', array_filter(array(
            $order->get_shipping_address_1() ?: $order->get_billing_address_1(),
            $order->get_shipping_address_2() ?: $order->get_billing_address_2(),
            $order->get_shipping_city() ?: $order->get_billing_city(),
            $order->get_shipping_postcode() ?: $order->get_billing_postcode(),
        ))) : '';
        $replacements = array_map('intval', (array) $order->get_meta('_ttos_replacements'));
        return rest_ensure_response(self::row($order) + array(
            'name' => trim($order->get_formatted_billing_full_name()) ?: (string) $order->get_billing_first_name(),
            'email' => $manager ? sanitize_email((string) $order->get_billing_email()) : '',
            'address' => $address,
            'detail_items' => $items,
            'notes' => $notes,
            'refunds' => $refunds,
            'refundable' => self::money_round((float) $order->get_total() - (float) $order->get_total_refunded()),
            'can_refund' => $manager && current_user_can('ttos_update_orders'),
            'card_refund' => self::card_refund_possible($order),
            'status_label' => wc_get_order_status_name($order->get_status()),
            'replacements' => array_values(array_filter($replacements)),
            'issue_types' => self::ISSUE_TYPES,
        ));
    }

    private static function log_issue($order, string $type, string $text): void {
        $label = self::ISSUE_TYPES[$type] ?? 'Other';
        $order->add_order_note('Issue: ' . $label . ($text !== '' ? ' — ' . $text : '') . ' (' . wp_get_current_user()->display_name . ')', 0, false);
        $order->update_meta_data('_ttos_issue_count', (int) $order->get_meta('_ttos_issue_count') + 1);
        $order->save();
    }

    public static function issue(WP_REST_Request $request) {
        $order = self::find((int) $request['id']);
        if (!$order) return new WP_Error('ttos_order_missing', __('Order not found.', 'takeaway-os'), array('status' => 404));
        self::log_issue($order, (string) $request['type'], sanitize_textarea_field((string) $request['text']));
        return rest_ensure_response(array('ok' => true, 'message' => sprintf(__('Issue saved on order #%d.', 'takeaway-os'), $order->get_id())));
    }

    public static function refund(WP_REST_Request $request) {
        $id = (int) $request['id'];
        if (!TTOS_Lock::acquire('order-' . $id)) return new WP_Error('ttos_busy', __('Someone else is updating this order.', 'takeaway-os'), array('status' => 423));
        try {
            $order = self::find($id);
            if (!$order) return new WP_Error('ttos_order_missing', __('Order not found.', 'takeaway-os'), array('status' => 404));
            $already = self::money_round((float) $order->get_total_refunded());
            if (abs($already - (float) $request['expected_refunded']) > 0.001) {
                return new WP_Error('ttos_conflict', __('A refund was already made on this order. Check it before refunding again.', 'takeaway-os'), array('status' => 409));
            }
            $amount = self::money_round((float) $request['amount']);
            $left = self::money_round((float) $order->get_total() - $already);
            if ($amount <= 0 || $amount > $left + 0.001) {
                return new WP_Error('ttos_refund_too_much', sprintf(__('You can refund up to %s on this order.', 'takeaway-os'), html_entity_decode(wp_strip_all_tags(wc_price($left, array('currency' => $order->get_currency()))))), array('status' => 400));
            }
            $lines = array();
            foreach ((array) $request['lines'] as $line) {
                $item_id = absint($line['id'] ?? 0);
                $qty = absint($line['qty'] ?? 0);
                $item = $item_id ? $order->get_item($item_id) : null;
                if (!$item || !$qty) continue;
                $max = (int) $item->get_quantity() - abs((int) $order->get_qty_refunded_for_item($item_id));
                $qty = min($qty, max(0, $max));
                if (!$qty) continue;
                $unit = ((float) $item->get_total() + (float) $item->get_total_tax()) / max(1, (int) $item->get_quantity());
                $lines[$item_id] = array('qty' => $qty, 'refund_total' => self::money_round($unit * $qty), 'refund_tax' => array());
            }
            $to_card = (bool) $request['to_card'] && self::card_refund_possible($order);
            $reason = sanitize_text_field((string) $request['reason']);
            $refund = wc_create_refund(array(
                'order_id' => $id, 'amount' => $amount, 'reason' => $reason ?: __('Refund from Takeaway Manager', 'takeaway-os'),
                'line_items' => $lines, 'refund_payment' => $to_card, 'restock_items' => false,
            ));
            if (is_wp_error($refund)) return new WP_Error('ttos_refund_failed', $refund->get_error_message(), array('status' => 400));
            $price = html_entity_decode(wp_strip_all_tags(wc_price($amount, array('currency' => $order->get_currency()))));
            $message = $to_card
                ? sprintf(__('%s refunded to the customer\'s card. It can take a few days to show.', 'takeaway-os'), $price)
                : sprintf(__('%s refund recorded. Give the money back to the customer yourself (cash or bank transfer).', 'takeaway-os'), $price);
            if (class_exists('TTOS_Admin') && is_callable(array('TTOS_Admin', 'log_operation'))) TTOS_Admin::log_operation('order', 'Order #' . $id . ' refund ' . $amount . ($to_card ? ' to card' : ' recorded manually') . '.');
            return rest_ensure_response(array('ok' => true, 'message' => $message));
        } finally {
            TTOS_Lock::release('order-' . $id);
        }
    }

    /** A free follow-up order for missing or wrong items. It goes to the kitchen like any new order. */
    public static function replacement(WP_REST_Request $request) {
        $original = self::find((int) $request['id']);
        if (!$original) return new WP_Error('ttos_order_missing', __('Order not found.', 'takeaway-os'), array('status' => 404));
        $new = wc_create_order(array('customer_id' => $original->get_customer_id(), 'created_via' => 'takeaway-os-replacement'));
        if (is_wp_error($new)) return new WP_Error('ttos_replacement_failed', $new->get_error_message(), array('status' => 500));
        $added = 0;
        foreach ((array) $request['lines'] as $line) {
            $item = $original->get_item(absint($line['id'] ?? 0));
            $qty = min(absint($line['qty'] ?? 0), $item ? (int) $item->get_quantity() : 0);
            if (!$item || !$qty) continue;
            $product = $item->get_product();
            $copy = new WC_Order_Item_Product();
            $copy->set_props(array('name' => $item->get_name(), 'product_id' => $item->get_product_id(), 'variation_id' => $item->get_variation_id(),
                'quantity' => $qty, 'subtotal' => 0, 'total' => 0));
            foreach ($item->get_meta_data() as $meta) $copy->add_meta_data($meta->key, $meta->value, false);
            $new->add_item($copy);
            $added++;
        }
        if (!$added) {
            $new->delete(true);
            return new WP_Error('ttos_replacement_empty', __('Choose at least one dish to send again.', 'takeaway-os'), array('status' => 400));
        }
        $new->set_address($original->get_address('billing'), 'billing');
        $new->set_address($original->get_address('shipping'), 'shipping');
        $new->set_currency($original->get_currency());
        $new->set_payment_method('');
        $new->set_payment_method_title(__('Replacement, no charge', 'takeaway-os'));
        $reason = sanitize_text_field((string) $request['reason']);
        $new->set_customer_note(trim(sprintf(__('Replacement for order #%d.', 'takeaway-os'), $original->get_id()) . ' ' . $reason));
        $new->update_meta_data('_ttos_fulfilment_method', TTOS_WooCommerce::order_fulfilment_method($original));
        $new->update_meta_data('_ttos_replacement_of', $original->get_id());
        $new->calculate_totals(false);
        $new->set_status('processing', sprintf(__('Replacement for order #%d.', 'takeaway-os'), $original->get_id()));
        $new->save();
        $list = array_map('intval', (array) $original->get_meta('_ttos_replacements'));
        $list[] = $new->get_id();
        $original->update_meta_data('_ttos_replacements', array_values(array_unique($list)));
        $original->save();
        self::log_issue($original, 'missing', sprintf(__('Replacement order #%d sent to the kitchen', 'takeaway-os'), $new->get_id()) . ($reason !== '' ? ': ' . $reason : ''));
        return rest_ensure_response(array('ok' => true, 'order_id' => $new->get_id(),
            'message' => sprintf(__('Replacement order #%d is on the board as a new order.', 'takeaway-os'), $new->get_id())));
    }

    /** When each stage happened (unix seconds or null). Placed is when the order was created. */
    public static function stage_times($order): array {
        $created = $order->get_date_created();
        $times = array('placed' => $created ? $created->getTimestamp() : null);
        foreach (array('accepted', 'cooking', 'ready', 'out', 'done') as $key) {
            $value = (int) $order->get_meta('_ttos_ts_' . $key);
            $times[$key] = $value ?: null;
        }
        if (!$times['done'] && $order->get_status() === 'completed' && $order->get_date_completed()) $times['done'] = $order->get_date_completed()->getTimestamp();
        return $times;
    }

    /** End of the arrival window the customer was shown at checkout, if any. */
    public static function promised_by($order): ?int {
        $saved = $order->get_meta('_ttos_eta_checkout');
        return is_array($saved) && !empty($saved['to']) ? (int) $saved['to'] : null;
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
            ...(current_user_can('ttos_manage_settings') ? array('phone' => sanitize_text_field((string) ($order->get_shipping_phone() ?: $order->get_billing_phone()))) : array()),
            'requested_time' => sanitize_text_field((string) $order->get_meta('_ttos_requested_time')),
            'allergens' => self::order_allergens($order),
            'allergy_note' => self::mentions_allergy(is_callable(array($order, 'get_customer_note')) ? (string) $order->get_customer_note() : ''),
            'issues' => (int) $order->get_meta('_ttos_issue_count'),
            'refunded' => (float) $order->get_total_refunded(),
            'replacement_of' => (int) $order->get_meta('_ttos_replacement_of') ?: null,
            'times' => self::stage_times($order),
            'promised_by' => self::promised_by($order),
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
            $waiting = array();
            foreach ($active as $order) {
                if (self::view_of(TTOS_WooCommerce::kitchen_status($order)) === 'new' && self::pay_state($order) !== 'awaiting') {
                    $placed = $order->get_date_created();
                    $waiting[] = array('id' => $order->get_id(), 'placed' => $placed ? $placed->getTimestamp() : 0);
                }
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
            'waiting' => $waiting,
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
            if ($request->get_param('paid_confirmed')) $payload['paid_confirmed'] = '1';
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
