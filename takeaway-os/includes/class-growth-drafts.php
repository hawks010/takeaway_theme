<?php

defined('ABSPATH') || exit;

/** Private planning records with no connection to campaign delivery or coupon creation. */
final class TTOS_Growth_Drafts {
    public const DRAFTS = '/manager/growth-drafts';
    public const AUDIENCE = '/manager/growth-audience';
    private const OPTION = 'ttos_growth_drafts';
    private const SEGMENTS = array('marketing', 'regular', 'vip', 'dormant');
    private const PAGE_SIZE = 25;

    public static function permission(): bool {
        return TTOS_Manager_Preview::customer_permission()
            && current_user_can('ttos_manage_settings')
            && TTOS_WooCommerce::active()
            && TTOS_Feature_Registry::enabled('crm_pro')
            && apply_filters('ttos_growth_drafts_entitled', false) === true;
    }

    public static function routes(): void {
        $permission = array(__CLASS__, 'permission');
        $segment = array('type' => 'string', 'enum' => self::SEGMENTS, 'required' => true);
        register_rest_route('ttos/v1', self::AUDIENCE, array(
            'methods' => WP_REST_Server::CREATABLE,
            'permission_callback' => $permission,
            'callback' => array(__CLASS__, 'audience'),
            'args' => array('segment' => $segment),
        ));
        register_rest_route('ttos/v1', self::DRAFTS, array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'permission_callback' => $permission,
                'callback' => array(__CLASS__, 'listing'),
                'args' => array('page' => array('type' => 'integer', 'minimum' => 1, 'default' => 1)),
            ),
            array(
                'methods' => WP_REST_Server::CREATABLE,
                'permission_callback' => $permission,
                'callback' => array(__CLASS__, 'save'),
                'args' => array(
                    'id' => array('type' => 'string', 'format' => 'uuid', 'required' => true),
                    'name' => array('type' => 'string', 'minLength' => 1, 'maxLength' => 100, 'required' => true),
                    'segment' => $segment,
                    'offer_type' => array('type' => 'string', 'enum' => array('percentage', 'fixed'), 'required' => true),
                    'amount' => array('type' => 'number', 'minimum' => 0, 'exclusiveMinimum' => true, 'maximum' => 500, 'required' => true),
                    'expiry_days' => array('type' => 'integer', 'minimum' => 1, 'maximum' => 90, 'required' => true),
                ),
            ),
        ));
    }

    private static function response(array $data): WP_REST_Response {
        $response = new WP_REST_Response($data);
        $response->header('Cache-Control', 'private, no-store, max-age=0');
        return $response;
    }

    private static function count_audience(string $segment) {
        $error = new WP_Error('ttos_growth_unavailable', __('Audience data is unavailable. Try again.', 'takeaway-os'), array('status' => 503));
        if (!TTOS_WooCommerce::active()) return $error;
        try {
            // These consent values already include the native customer opt-out veto.
            $customers = TTOS_Admin::customer_directory($segment, '');
            return count(array_filter($customers, static function (array $customer): bool {
                return ($customer['marketing_ok'] ?? '0') === '1';
            }));
        } catch (Throwable $failure) {
            return $error;
        }
    }

    public static function audience(WP_REST_Request $request) {
        $count = self::count_audience($request->get_param('segment'));
        return is_wp_error($count) ? $count : self::response(array('eligible' => $count));
    }

    public static function listing(WP_REST_Request $request): WP_REST_Response {
        $drafts = get_option(self::OPTION, array());
        $drafts = is_array($drafts) ? array_reverse(array_values($drafts)) : array();
        $page = (int) $request->get_param('page');
        $pages = max(1, (int) ceil(count($drafts) / self::PAGE_SIZE));
        return self::response(array(
            'drafts' => $page <= $pages ? array_slice($drafts, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE) : array(),
            'pages' => $pages,
        ));
    }

    public static function save(WP_REST_Request $request) {
        $id = strtolower($request->get_param('id'));
        $name = sanitize_text_field($request->get_param('name'));
        $type = $request->get_param('offer_type');
        $amount = (float) $request->get_param('amount');
        if ($name === '' || ($type === 'percentage' && $amount > 100)) {
            return new WP_Error('ttos_growth_invalid', __('Enter a name and a valid offer amount.', 'takeaway-os'), array('status' => 400));
        }
        if (!TTOS_WooCommerce::active()) {
            return new WP_Error('ttos_growth_unavailable', __('WooCommerce is unavailable.', 'takeaway-os'), array('status' => 503));
        }
        $precision = $type === 'fixed' ? wc_get_price_decimals() : 2;
        if (round($amount, $precision) !== $amount) {
            return new WP_Error('ttos_growth_invalid_amount', __('Enter the discount amount with fewer decimal places.', 'takeaway-os'), array('status' => 400));
        }
        $currency = get_woocommerce_currency();
        $details = array(
            'id' => $id,
            'name' => $name,
            'segment' => $request->get_param('segment'),
            'offer_type' => $type,
            'amount' => wc_format_decimal($amount, $precision),
            'expiry_days' => (int) $request->get_param('expiry_days'),
            'currency' => $currency,
            'author' => get_current_user_id(),
        );
        $saved = TTOS_Atomic_Option::update(self::OPTION, static function (array $drafts) use ($id, $details) {
            if (isset($drafts[$id])) {
                if (array_intersect_key($drafts[$id], $details) === $details) return $drafts;
                return new WP_Error('ttos_growth_conflict', __('This draft has already been saved with different details.', 'takeaway-os'), array('status' => 409));
            }

            $eligible = self::count_audience($details['segment']);
            if (is_wp_error($eligible)) return $eligible;
            if (!$eligible) {
                return new WP_Error('ttos_growth_empty', __('No customers in this audience currently have marketing permission.', 'takeaway-os'), array('status' => 422));
            }
            $drafts[$id] = $details + array('eligible_at_save' => $eligible, 'created' => time());
            return $drafts;
        });
        return is_wp_error($saved) ? $saved : self::response(array('draft' => $saved[$id]));
    }
}
