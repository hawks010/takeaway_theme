<?php
if (!defined('ABSPATH')) exit;

final class TTOS_Manager_Menu {
    public const ROUTE = '/manager/menu';
    private const PAGE_SIZE = 25;

    public static function permission(): bool {
        return TTOS_Manager_Preview::permission() && current_user_can('ttos_manage_menu');
    }

    public static function routes(): void {
        $id = array('type' => 'integer', 'minimum' => 1);
        $permission = array(__CLASS__, 'permission');
        register_rest_route('ttos/v1', self::ROUTE, array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'permission_callback' => $permission,
                'callback' => array(__CLASS__, 'read'),
                'args' => array('id' => $id, 'page' => array('type' => 'integer', 'minimum' => 1, 'default' => 1)),
            ),
            array(
                'methods' => WP_REST_Server::CREATABLE,
                'permission_callback' => $permission,
                'callback' => array(__CLASS__, 'save'),
                'args' => array(
                    'id' => $id + array('required' => true),
                    'revision' => array('type' => 'string', 'pattern' => '^[0-9a-f]{64}$', 'required' => true),
                    'name' => array('type' => 'string', 'maxLength' => 200),
                    'price' => array('type' => 'string', 'maxLength' => 32),
                    'available' => array('type' => 'boolean'),
                ),
            ),
        ));
    }

    public static function read(WP_REST_Request $request) {
        if (!TTOS_WooCommerce::active()) return self::unavailable();
        try {
            $id = (int) $request->get_param('id');
            if ($id) {
                $product = wc_get_product($id);
                return self::included($product)
                    ? self::response(array('item' => self::item($product)))
                    : self::missing();
            }
            $page = (int) $request->get_param('page');
            $catalogue = wc_get_products(array(
                'status' => array('publish', 'draft'),
                'limit' => self::PAGE_SIZE,
                'page' => $page,
                'orderby' => 'ID',
                'order' => 'ASC',
                'paginate' => true,
            ));
            return self::response(array(
                'items' => array_map(array(__CLASS__, 'item'), $catalogue->products),
                'page' => $page,
                'has_more' => $page < (int) $catalogue->max_num_pages,
                'currency' => get_woocommerce_currency(),
            ));
        } catch (Throwable $error) {
            return self::unavailable();
        }
    }

    public static function save(WP_REST_Request $request) {
        if (!TTOS_WooCommerce::active()) return self::unavailable();
        global $wpdb;
        $id = (int) $request->get_param('id');
        // Serialize preview writes to the same WooCommerce product until its new revision is visible.
        $lock = 'ttos-menu-' . substr(hash('sha256', DB_NAME . '|' . $wpdb->posts . '|' . $id), 0, 48);
        $acquired = (string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 2)', $lock));
        if ($acquired === '0') {
            return new WP_Error('ttos_menu_busy', __('This item is being saved. Try again shortly.', 'takeaway-os'), array('status' => 423));
        }
        if ($acquired !== '1') return self::unavailable();
        try {
            $product = wc_get_product($id);
            if (!self::included($product)) return self::missing();
            $item = self::item($product);
            if (!hash_equals($item['revision'], $request->get_param('revision'))) {
                return new WP_Error('ttos_menu_conflict', __('This item changed while you were editing. Load the saved version before trying again.', 'takeaway-os'), array('status' => 409));
            }
            $changes = self::changes($request, $item);
            if (is_wp_error($changes)) return $changes;
            if (isset($changes['name'])) $product->set_name($changes['name']);
            if (isset($changes['price'])) $product->set_regular_price($changes['price']);
            if (isset($changes['available'])) $product->set_stock_status($changes['available'] ? 'instock' : 'outofstock');
            if ($changes && !$product->save()) return self::unavailable();
            return self::response(array('item' => self::item($product)));
        } catch (Throwable $error) {
            return self::unavailable();
        } finally {
            $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
        }
    }

    private static function changes(WP_REST_Request $request, array $item) {
        if (!$item['editable']) {
            return self::invalid('product', __('This product type is managed in the WooCommerce product editor.', 'takeaway-os'));
        }
        $changes = array();
        $name = $request->get_param('name');
        if ($name !== null) {
            $name = sanitize_text_field($name);
            if ($name === '') return self::invalid('name', __('Enter a display name.', 'takeaway-os'));
            if ($name !== $item['name']) $changes['name'] = $name;
        }
        $price = $request->get_param('price');
        if ($price !== null) {
            if (!$item['price_editable']) return self::invalid('price', __('Edit products with sale pricing in the native Menu Builder.', 'takeaway-os'));
            $decimals = wc_get_price_decimals();
            $fraction = $decimals > 0 ? '(?:\.[0-9]{1,' . $decimals . '})?' : '';
            if (!preg_match('/\A[0-9]{1,12}' . $fraction . '\z/', $price)) {
                return self::invalid('price', sprintf(
                    __('Enter a price of zero or more, with up to %d decimal places.', 'takeaway-os'),
                    $decimals
                ));
            }
            $price = wc_format_decimal($price, $decimals);
            if ($item['price'] === '' || wc_format_decimal($item['price'], $decimals) !== $price) $changes['price'] = $price;
        }
        $available = $request->get_param('available');
        if ($available !== null) {
            if (!$item['availability_editable']) {
                return self::invalid('available', __('Manage stock and backorders in the WooCommerce product editor.', 'takeaway-os'));
            }
            if ($available !== ($item['stock'] === 'instock')) $changes['available'] = $available;
        }
        return $changes;
    }

    private static function included($product): bool {
        return $product && !$product->is_type('variation') && in_array($product->get_status('edit'), array('publish', 'draft'), true);
    }

    private static function item($product): array {
        $editable = $product->is_type('simple');
        $sale_price = $product->get_sale_price('edit');
        $sale_start = $product->get_date_on_sale_from('edit');
        $sale_end = $product->get_date_on_sale_to('edit');
        $stock = $product->get_stock_status('edit');
        $item = array(
            'id' => $product->get_id(),
            'name' => $product->get_name('edit'),
            'price' => $product->get_regular_price('edit'),
            'current_price' => $product->get_price('edit'),
            'stock' => $stock,
            'published' => $product->get_status('edit') === 'publish',
            'editable' => $editable,
            'price_editable' => $editable && $sale_price === '' && !$sale_start && !$sale_end,
            'availability_editable' => $editable && !$product->get_manage_stock('edit')
                && $product->get_backorders('edit') === 'no' && in_array($stock, array('instock', 'outofstock'), true),
        );
        $revision = array($item, $product->get_type(), $sale_price, $sale_start ? $sale_start->getTimestamp() : null,
            $sale_end ? $sale_end->getTimestamp() : null, $product->get_manage_stock('edit'), $product->get_backorders('edit'),
            wc_get_price_decimals(), get_woocommerce_currency());
        $item['revision'] = hash('sha256', wp_json_encode($revision));
        return $item;
    }

    private static function response(array $data): WP_REST_Response {
        $response = new WP_REST_Response($data);
        $response->header('Cache-Control', 'private, no-store, max-age=0');
        return $response;
    }

    private static function invalid(string $field, string $message): WP_Error {
        return new WP_Error('ttos_menu_invalid', $message, array('status' => 400, 'field' => $field));
    }

    private static function missing(): WP_Error {
        return new WP_Error('ttos_menu_missing', __('This menu item is no longer available here.', 'takeaway-os'), array('status' => 404));
    }

    private static function unavailable(): WP_Error {
        return new WP_Error('ttos_menu_unavailable', __('The menu could not be loaded or saved. Check the current item before retrying.', 'takeaway-os'), array('status' => 503));
    }
}
