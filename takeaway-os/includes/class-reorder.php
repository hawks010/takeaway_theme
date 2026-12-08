<?php

defined('ABSPATH') || exit;

final class TTOS_Reorder {
    private static $order_id = 0;

    public static function hooks(): void {
        add_action('woocommerce_load_cart_from_session', array(__CLASS__, 'capture_request'));
        add_action('template_redirect', array(__CLASS__, 'add_repeat'), 5);
    }

    /** Keep the native Order again link, but let WooCommerce load the existing basket first. */
    public static function capture_request(): void {
        $nonce = $_GET['_wpnonce'] ?? null;
        $order_id = $_GET['order_again'] ?? null;
        if (!is_string($order_id) || !is_string($nonce) || !is_user_logged_in()
            || !wp_verify_nonce(wp_unslash($nonce), 'woocommerce-order_again')) {
            return;
        }
        self::$order_id = absint($order_id);
        unset($_GET['order_again']);
    }

    public static function add_repeat(): void {
        if (!self::$order_id || !WC()->cart) return;

        $order_id = self::$order_id;
        self::$order_id = 0;
        $order = wc_get_order($order_id);
        $statuses = apply_filters('woocommerce_valid_order_statuses_for_order_again', array('completed'));
        if (!$order || !$order->has_status($statuses) || !current_user_can('order_again', $order_id)) {
            self::reject(__('This order is unavailable to repeat.', 'takeaway-os'));
        }

        $order_items = $order->get_items();
        $lines = array();
        foreach ($order_items as $item) {
            $product_id = (int) apply_filters('woocommerce_add_to_cart_product_id', $item->get_product_id());
            $variation_id = $item->get_variation_id();
            $product = wc_get_product($variation_id ?: $product_id);
            if (!$product || !$product->is_purchasable() || !$product->is_in_stock()
                || ($variation_id && !$product->is_type('variation'))) {
                self::reject(sprintf(__('%s is currently unavailable.', 'takeaway-os'), $item->get_name()));
            }
            $configuration = self::resolve_options($product_id, $item);
            if ($configuration === null) {
                self::reject(sprintf(__('Choose your options again for %s. The choices on your previous order no longer match the menu.', 'takeaway-os'), $item->get_name()), true);
            }
            $attributes = array();
            if ($variation_id) {
                foreach ($product->get_variation_attributes() as $key => $value) {
                    $historical = (string) $item->get_meta(substr($key, strlen('attribute_')));
                    if ($historical === '' || ($value !== '' && $value !== $historical)) {
                        self::reject(sprintf(__('Choose your options again for %s. The previous variation could not be matched.', 'takeaway-os'), $item->get_name()), true);
                    }
                    $attributes[$key] = wp_slash($historical);
                }
            }
            $data = apply_filters('woocommerce_order_again_cart_item_data', array(), $item, $order);
            if ($configuration['items']) {
                $data['ttos_options'] = $configuration['items'];
                $data['ttos_extra_total'] = $configuration['extra_total'];
                $data['ttos_unique_key'] = wp_generate_uuid4();
            }
            $note = sanitize_textarea_field($item->get_meta('Item note'));
            if ($note !== '') {
                $data['ttos_item_note'] = $note;
            }
            $quantity = $item->get_quantity();
            if (!apply_filters('woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $attributes, $data)) {
                self::reject(sprintf(__('%s could not be added right now.', 'takeaway-os'), $item->get_name()));
            }
            $lines[] = array($product_id, $quantity, $variation_id, $attributes, $data);
        }
        if (!$lines) self::reject(__('This order has no items to repeat.', 'takeaway-os'));

        $cart = WC()->cart;
        $original = $cart->get_cart();
        $persist = new WC_Cart_Session($cart);
        $completed = 0;
        $added = false;
        $defer_save = static function () { return false; };
        add_filter('woocommerce_persistent_cart_enabled', $defer_save, PHP_INT_MAX);
        try {
            foreach ($lines as $line) {
                if (!$cart->add_to_cart(...$line)) break;
                $completed++;
            }
            $added = $completed === count($lines);
        } finally {
            remove_filter('woocommerce_persistent_cart_enabled', $defer_save, PHP_INT_MAX);
            if (!$added) {
                $cart->set_cart_contents($original);
                $cart->calculate_totals();
                $persist->set_session();
            }
            $persist->persistent_cart_update();
        }
        if (!$added) self::reject(__('Some items from this order could not be added.', 'takeaway-os'));

        wc_add_notice(__('Added to your basket at current menu prices. Check your delivery or collection details at checkout.', 'takeaway-os'), 'success');
        wp_safe_redirect(wc_get_cart_url());
        exit;
    }

    /** Resolve saved names to current choices. Only the current product sets prices. */
    private static function resolve_options(int $product_id, $item): ?array {
        $groups = TTOS_WooCommerce::get_option_groups($product_id);
        $saved = $item->meta_exists('_ttos_reorder_options') ? $item->get_meta('_ttos_reorder_options') : null;
        if ($saved === null) {
            $saved = self::legacy_choices($groups, $item, get_post_meta($product_id, '_ttos_menu_item', true) === '1');
        }
        if (!is_array($saved)) return null;

        $posted = array();
        $indexes = array_map(static function ($group) { return $group['name'] ?? null; }, $groups);
        foreach ($saved as $choice) {
            $matches = array_keys($indexes, $choice['group'] ?? null, true);
            if (count($matches) !== 1 || !is_string($choice['label'] ?? null)) return null;
            $posted[$matches[0]][] = $choice['label'];
        }
        $current = TTOS_WooCommerce::validate_selected_options($product_id, $posted);
        return !$current['errors'] && count($current['items']) === count($saved) ? $current : null;
    }

    /** Older lines have display labels and may have retained only one selection per group. */
    private static function legacy_choices(array $groups, $item, bool $is_menu_item): ?array {
        if (!$groups && !$is_menu_item) return array();
        $saved = array();
        foreach ($item->get_meta_data() as $meta) {
            $key = $meta->key;
            if ($key === 'Item note' || (isset($key[0]) && $key[0] === '_')) continue;
            $matching = array_values(array_filter($groups, static function ($group) use ($key) {
                return ($group['name'] ?? '') === $key;
            }));
            if (count($matching) !== 1) return null;
            $group = $matching[0];
            if (($group['type'] ?? '') !== 'single' && (int) ($group['max'] ?? 0) !== 1) return null;
            if (!is_string($meta->value)) return null;
            $display = html_entity_decode($meta->value, ENT_QUOTES, get_bloginfo('charset'));
            $labels = array_filter(array_column($group['options'], 'label'), static function ($label) use ($display) {
                return $display === $label || preg_match('/^' . preg_quote($label, '/') . ' \\+.*[0-9].*$/uD', $display);
            });
            if (count($labels) !== 1) return null;
            $saved[] = array('group' => $key, 'label' => reset($labels));
        }
        return $saved;
    }

    private static function reject(string $message, bool $link_to_menu = false): void {
        $notice = esc_html($message . ' ' . __('Your basket is unchanged.', 'takeaway-os'));
        if ($link_to_menu) {
            $notice .= ' <a href="' . esc_url(wc_get_page_permalink('shop')) . '">' . esc_html__('Browse the menu', 'takeaway-os') . '</a>';
        }
        wc_add_notice($notice, 'error');
        wp_safe_redirect(wc_get_cart_url());
        exit;
    }
}
