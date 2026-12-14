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
                'args' => array('id' => $id, 'page' => array('type' => 'integer', 'minimum' => 1, 'default' => 1),
                    'search' => array('type' => 'string', 'maxLength' => 80, 'default' => ''),
                    'show' => array('type' => 'string', 'enum' => array('', 'all', 'selling', 'soldout', 'hidden'), 'default' => '')),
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
                    'sale_price' => array('type' => 'string', 'maxLength' => 32),
                    'available' => array('type' => 'boolean'),
                    'description' => array('type' => 'string', 'maxLength' => 4000),
                    'category_ids' => array('type' => 'array', 'items' => array('type' => 'integer'), 'maxItems' => 20),
                    'image_id' => array('type' => 'integer', 'minimum' => 0),
                    'allergens' => array('type' => 'array', 'items' => array('type' => 'string'), 'maxItems' => 30),
                    'option_groups' => array('type' => 'array', 'maxItems' => 20),
                    'sort_order' => array('type' => 'integer'),
                    'hidden' => array('type' => 'boolean'),
                    'limited_qty' => array('type' => 'string', 'maxLength' => 6),
                    'spice' => array('type' => 'string', 'maxLength' => 2),
                    'badges' => array('type' => 'string', 'maxLength' => 120),
                    'cold' => array('type' => 'boolean'),
                ),
            ),
        ));
        register_rest_route('ttos/v1', self::ROUTE . '/categories', array(
            'methods' => WP_REST_Server::READABLE,
            'permission_callback' => $permission,
            'callback' => array(__CLASS__, 'categories'),
        ));
        register_rest_route('ttos/v1', self::ROUTE . '/order', array(
            'methods' => WP_REST_Server::CREATABLE,
            'permission_callback' => $permission,
            'callback' => array(__CLASS__, 'reorder'),
            'args' => array(
                'ids' => array('type' => 'array', 'items' => array('type' => 'integer'), 'required' => true, 'maxItems' => 200),
                'start' => array('type' => 'integer', 'minimum' => 0, 'default' => 0),
            ),
        ));
    }

    /** @return array<int,array{id:int,name:string,count:int}> */
    private static function category_list(): array {
        $terms = get_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name'));
        $out = array();
        if (is_array($terms)) foreach ($terms as $term) {
            $out[] = array('id' => (int) $term->term_id, 'name' => (string) $term->name, 'count' => (int) $term->count);
        }
        return $out;
    }

    public static function categories() {
        return self::response(array('categories' => self::category_list()));
    }

    public static function reorder(WP_REST_Request $request) {
        if (!TTOS_WooCommerce::active()) return self::unavailable();
        $ids = array_values(array_unique(array_map('intval', (array) $request->get_param('ids'))));
        $start = max(0, (int) $request->get_param('start'));
        $products = array();
        foreach ($ids as $id) {
            $product = wc_get_product($id);
            if (!self::included($product)) return self::invalid('ids', __('One of these items is no longer on the menu. Reload and try again.', 'takeaway-os'));
            $products[] = $product;
        }
        if (!TTOS_Lock::acquire('menu-order')) {
            return new WP_Error('ttos_menu_busy', __('The menu order is being saved. Try again shortly.', 'takeaway-os'), array('status' => 423));
        }
        try {
            foreach ($products as $index => $product) {
                $position = ($start + $index + 1) * 10;
                if ((int) $product->get_menu_order('edit') === $position) continue;
                $product->set_menu_order($position);
                $product->save();
            }
        } finally {
            TTOS_Lock::release('menu-order');
        }
        return self::response(array('ids' => $ids));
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
            // Owner filters: find a dish by name, or show only what is selling, sold out or hidden.
            $search = trim(sanitize_text_field((string) $request->get_param('search')));
            $show = sanitize_key((string) $request->get_param('show'));
            $query = array();
            if ($search !== '') $query['s'] = $search;
            if ($show === 'selling' || $show === 'soldout') { $query['status'] = array('publish'); $query['stock_status'] = $show === 'selling' ? 'instock' : 'outofstock'; }
            if ($show === 'hidden') $query['status'] = array('draft');
            $catalogue = wc_get_products($query + array(
                'status' => array('publish', 'draft'),
                'limit' => self::PAGE_SIZE,
                'page' => $page,
                'orderby' => array('menu_order' => 'ASC', 'ID' => 'ASC'),
                'paginate' => true,
            ));
            return self::response(array(
                'items' => array_map(array(__CLASS__, 'item'), $catalogue->products),
                'page' => $page,
                'has_more' => $page < (int) $catalogue->max_num_pages,
                'currency' => get_woocommerce_currency(),
                'total' => (int) $catalogue->total,
                'filtered' => $search !== '' || in_array($show, array('selling', 'soldout', 'hidden'), true),
            ));
        } catch (Throwable $error) {
            return self::unavailable();
        }
    }

    public static function save(WP_REST_Request $request) {
        if (!TTOS_WooCommerce::active()) return self::unavailable();
        $id = (int) $request->get_param('id');
        // Serialize writes to the same WooCommerce product until its new revision is visible.
        if (!TTOS_Lock::acquire('menu-' . $id)) {
            return new WP_Error('ttos_menu_busy', __('This item is being saved. Try again shortly.', 'takeaway-os'), array('status' => 423));
        }
        try {
            $product = wc_get_product($id);
            if (!self::included($product)) return self::missing();
            $item = self::item($product);
            if (!hash_equals($item['revision'], $request->get_param('revision'))) {
                return new WP_Error('ttos_menu_conflict', __('This item changed while you were editing. Load the saved version before trying again.', 'takeaway-os'), array('status' => 409));
            }
            $changes = self::changes($request, $item);
            if (is_wp_error($changes)) return $changes;
            self::apply($product, $changes);
            if ($changes && !$product->save()) return self::unavailable();
            if (isset($changes['allergens']) && taxonomy_exists('ttos_allergen')) {
                wp_set_object_terms($product->get_id(), $changes['allergens'], 'ttos_allergen', false);
            }
            return self::response(array('item' => self::item($product)));
        } catch (Throwable $error) {
            return self::unavailable();
        } finally {
            TTOS_Lock::release('menu-' . $id);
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
        $details = $item['details'];
        $sale = $request->get_param('sale_price');
        if ($sale !== null) {
            if (!$item['price_editable']) return self::invalid('sale_price', __('This item has a scheduled sale. Edit it in the WooCommerce product editor.', 'takeaway-os'));
            if ($sale !== '') {
                if (!preg_match('/\A[0-9]{1,12}(?:\.[0-9]{1,' . max(1, wc_get_price_decimals()) . '})?\z/', $sale)) {
                    return self::invalid('sale_price', __('Enter a sale price of zero or more, or leave it empty.', 'takeaway-os'));
                }
                $sale = wc_format_decimal($sale, wc_get_price_decimals());
                $base = $changes['price'] ?? $item['price'];
                if ($base !== '' && (float) $sale >= (float) $base) return self::invalid('sale_price', __('The sale price must be lower than the base price.', 'takeaway-os'));
            }
            if ($sale !== $details['sale_price']) $changes['sale_price'] = $sale;
        }
        $description = $request->get_param('description');
        if ($description !== null) {
            $description = wp_kses_post($description);
            if ($description !== $details['description']) $changes['description'] = $description;
        }
        $categories = $request->get_param('category_ids');
        if ($categories !== null) {
            $known = array_column(self::category_list(), 'id');
            $categories = array_values(array_unique(array_map('intval', (array) $categories)));
            if (array_diff($categories, $known)) return self::invalid('category_ids', __('Choose an existing menu category.', 'takeaway-os'));
            if ($categories !== $details['category_ids']) $changes['category_ids'] = $categories;
        }
        $image = $request->get_param('image_id');
        if ($image !== null) {
            $image = (int) $image;
            if ($image > 0 && !wp_attachment_is_image($image)) return self::invalid('image_id', __('Choose an image from the media library.', 'takeaway-os'));
            if ($image !== (int) ($details['image']['id'] ?? 0)) $changes['image_id'] = $image;
        }
        $allergens = $request->get_param('allergens');
        if ($allergens !== null) {
            $known = array_keys(TTOS_WooCommerce::allergen_list());
            $allergens = array_values(array_intersect(array_unique(array_map('sanitize_key', (array) $allergens)), $known));
            if ($allergens !== $details['allergens']) $changes['allergens'] = $allergens;
        }
        $groups = $request->get_param('option_groups');
        if ($groups !== null) {
            $json = TTOS_WooCommerce::sanitise_option_groups(wp_json_encode(array_values((array) $groups)));
            if ($json !== wp_json_encode($details['option_groups'])) $changes['option_groups'] = $json;
        }
        $sort = $request->get_param('sort_order');
        if ($sort !== null && (int) $sort !== $details['sort_order']) $changes['sort_order'] = (int) $sort;
        $hidden = $request->get_param('hidden');
        if ($hidden !== null && (bool) $hidden !== !$item['published']) $changes['hidden'] = (bool) $hidden;
        $limit = $request->get_param('limited_qty');
        if ($limit !== null) {
            if ($limit !== '' && !ctype_digit((string) $limit)) return self::invalid('limited_qty', __('Enter how many are left as a whole number, or leave it empty.', 'takeaway-os'));
            $limit = $limit === '' ? '' : (string) (int) $limit;
            if ($limit !== $details['limited_qty']) $changes['limited_qty'] = $limit;
        }
        foreach (array('spice' => 2, 'badges' => 120) as $field => $max) {
            $value = $request->get_param($field);
            if ($value === null) continue;
            $value = substr(sanitize_text_field($value), 0, $max);
            if ($value !== $details[$field]) $changes[$field] = $value;
        }
        $cold = $request->get_param('cold');
        if ($cold !== null && (bool) $cold !== $details['cold']) $changes['cold'] = (bool) $cold;
        return $changes;
    }

    private static function apply($product, array $changes): void {
        if (isset($changes['name'])) $product->set_name($changes['name']);
        if (isset($changes['price'])) $product->set_regular_price($changes['price']);
        if (array_key_exists('sale_price', $changes)) $product->set_sale_price($changes['sale_price']);
        if (isset($changes['description'])) {
            $product->set_description($changes['description']);
            $product->set_short_description($changes['description']);
        }
        if (isset($changes['category_ids'])) $product->set_category_ids($changes['category_ids']);
        if (isset($changes['image_id'])) $product->set_image_id($changes['image_id']);
        if (isset($changes['allergens'])) {
            $note = trim((string) $product->get_meta('_ttos_allergens', true, 'edit'));
            if ($note === '' || !array_diff(array_map('trim', explode(',', $note)), array_keys(TTOS_WooCommerce::allergen_list()))) {
                $product->update_meta_data('_ttos_allergens', implode(',', $changes['allergens']));
            }
        }
        if (isset($changes['option_groups'])) $product->update_meta_data('_ttos_option_groups', $changes['option_groups']);
        if (isset($changes['sort_order'])) $product->set_menu_order($changes['sort_order']);
        if (isset($changes['hidden'])) $product->set_status($changes['hidden'] ? 'draft' : 'publish');
        if (array_key_exists('limited_qty', $changes)) {
            $qty = $changes['limited_qty'] === '' ? null : (int) $changes['limited_qty'];
            $product->set_manage_stock($qty !== null);
            $product->set_stock_quantity($qty);
            $product->set_stock_status($qty !== null && $qty < 1 ? 'outofstock' : 'instock');
        }
        if (isset($changes['available'])) $product->set_stock_status($changes['available'] ? 'instock' : 'outofstock');
        foreach (array('spice', 'badges') as $field) {
            if (isset($changes[$field])) $product->update_meta_data('_ttos_' . $field, $changes[$field]);
        }
        if (isset($changes['cold'])) $product->set_tax_class($changes['cold'] ? TTOS_Vat::ZERO_CLASS : '');
        if ($changes) $product->update_meta_data('_ttos_menu_item', '1');
    }

    private static function details($product): array {
        $image_id = (int) $product->get_image_id('edit');
        $allergens = array_values(array_filter(array_map('sanitize_key', explode(',', (string) $product->get_meta('_ttos_allergens', true, 'edit')))));
        if (function_exists('get_the_terms')) {
            $terms = get_the_terms($product->get_id(), 'ttos_allergen');
            if (is_array($terms)) $allergens = wp_list_pluck($terms, 'slug');
        }
        $groups = json_decode((string) $product->get_meta('_ttos_option_groups', true, 'edit'), true);
        return array(
            'description' => (string) $product->get_description('edit'),
            'sale_price' => (string) $product->get_sale_price('edit'),
            'category_ids' => array_values(array_map('intval', (array) $product->get_category_ids('edit'))),
            'image' => $image_id ? array('id' => $image_id, 'url' => (string) wp_get_attachment_image_url($image_id, 'thumbnail')) : null,
            'allergens' => $allergens,
            'option_groups' => is_array($groups) ? $groups : array(),
            'sort_order' => (int) $product->get_menu_order('edit'),
            'limited_qty' => $product->get_manage_stock('edit') ? (string) (int) $product->get_stock_quantity('edit') : '',
            'spice' => (string) $product->get_meta('_ttos_spice', true, 'edit'),
            'badges' => (string) $product->get_meta('_ttos_badges', true, 'edit'),
            'cold' => class_exists('TTOS_Vat') && TTOS_Vat::is_cold($product),
        );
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
            // Sale prices are edited here now; only a scheduled sale stays in the WooCommerce editor.
            'price_editable' => $editable && !$sale_start && !$sale_end,
            'availability_editable' => $editable && !$product->get_manage_stock('edit')
                && $product->get_backorders('edit') === 'no' && in_array($stock, array('instock', 'outofstock'), true),
            'details' => self::details($product),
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
