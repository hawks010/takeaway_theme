<?php
if (!defined('ABSPATH')) exit;

final class TTOS_Manager_Launch {
    public const ROUTE = '/manager/launch-setup';

    public static function routes(): void {
        register_rest_route('ttos/v1', self::ROUTE, array(
            'methods' => WP_REST_Server::READABLE,
            'permission_callback' => array('TTOS_Manager_Preview', 'website_permission'),
            'callback' => array(__CLASS__, 'read'),
        ));
    }

    public static function read() {
        $stored = get_option('ttos_settings', array());
        $brand = (string) TTOS_Site_Content::get('business_info', 'business_name', '');
        if (trim($brand) === '') {
            $brand = (string) ($stored['business']['restaurant_name'] ?? '');
        }
        $trading = TTOS_Settings::get('trading');
        $services = array();
        foreach (array('collection', 'delivery') as $method) {
            $services[$method] = array(
                'enabled' => $trading[$method . '_enabled'] === '1',
                'hours' => TTOS_Operations::has_service_hours($method),
            );
        }

        $woocommerce = TTOS_WooCommerce::active();
        try {
            $menu = $woocommerce ? self::has_menu_item() : null;
            $gateway_enabled = $woocommerce ? self::gateway_enabled() : null;
        } catch (Throwable $error) {
            return new WP_Error('ttos_launch_unavailable', __('The setup summary is temporarily unavailable.', 'takeaway-os'), array('status' => 503));
        }
        $response = new WP_REST_Response(array(
            'business_name_saved' => trim($brand) !== '',
            'logo_available' => TTOS_Setup_Health::branding_logo_present(),
            'has_menu_item' => $menu,
            'services' => $services,
            'payments' => array(
                'gateway_enabled' => $gateway_enabled,
                'verification' => 'not_verified',
            ),
        ));
        $response->header('Cache-Control', 'private, no-store, max-age=0');
        return $response;
    }

    private static function has_menu_item(): bool {
        $categories = array();
        foreach (TTOS_WooCommerce::get_product_categories() as $category) {
            if ($category->slug !== 'uncategorized') $categories[] = $category->slug;
        }
        if (!$categories) return false;
        return (bool) wc_get_products(array(
            'status' => 'publish',
            'stock_status' => 'instock',
            'category' => $categories,
            'limit' => 1,
            'return' => 'ids',
        ));
    }

    private static function gateway_enabled(): bool {
        // Read the enabled flag only. Never treat availability, orders or credentials as proof of a test.
        foreach (TTOS_Setup_Health::payment_gateways() as $gateway) {
            if (($gateway->enabled ?? 'no') === 'yes') return true;
        }
        return false;
    }
}
