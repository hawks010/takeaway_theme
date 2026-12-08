<?php

defined('ABSPATH') || exit;

/**
 * Single source of truth for which features are on, and which public
 * surfaces they own. The plugin, theme, Manager, setup wizard and sales page
 * all read from here so a switch in the back office always matches the site.
 *
 * Switching a feature off hides its surfaces and refuses its actions. It never
 * deletes data, so switching it back on restores the earlier state.
 */
final class TTOS_Feature_Registry {
    /** Surfaces shown when ANY owning feature is on (all others need every owner on). */
    private const ANY_SURFACES = array('account.rewards', 'nav.rewards', 'page.rewards', 'shortcode.takeaway_rewards');

    private static ?array $definitions = null;

    public static function hooks(): void {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }

    /** @return array<string,array> */
    public static function definitions(): array {
        if (self::$definitions !== null) return self::$definitions;
        $f = static function (string $label, string $group, string $tier, string $status, array $surfaces, array $requires = array()): array {
            return compact('label', 'group', 'tier', 'status', 'surfaces', 'requires');
        };
        $rewards = array('account.rewards', 'nav.rewards', 'page.rewards', 'shortcode.takeaway_rewards');
        self::$definitions = array(
            // Core: included with every site, on unless switched off.
            'content_manager' => $f('Content manager', 'core', 'core', 'ready', array('admin.content_manager')),
            'drivers' => $f('Drivers', 'operations', 'core', 'ready', array('desk.assign_driver', 'page.driver', 'tracker.driver_stage', 'driver.eta')),
            'delivery_eta' => $f('Predicted delivery time', 'operations', 'core', 'ready', array('checkout.eta', 'tracker.eta', 'desk.eta', 'driver.eta')),
            'reviews' => $f('Reviews', 'social', 'core', 'ready', array('home.reviews', 'footer.review_links', 'order.review_request')),
            'social' => $f('Social links and video', 'social', 'core', 'ready', array('header.social_links', 'footer.social_links', 'home.videos', 'home.social_feed')),
            // Add-ons: off until switched on.
            'loyalty' => $f('Loyalty points', 'growth', 'addon', 'ready', array_merge($rewards, array('account.points_balance', 'checkout.loyalty_points'))),
            'stamp_cards' => $f('Stamp cards', 'growth', 'addon', 'ready', array_merge($rewards, array('account.stamp_card'))),
            'meal_deals' => $f('Meal deal builder', 'ordering', 'addon', 'ready', array('nav.meal_deals', 'page.meal_deals', 'shortcode.takeaway_meal_deals', 'menu.meal_deals')),
            'crm_pro' => $f('CRM Pro', 'growth', 'addon', 'ready', array('admin.crm_segments', 'admin.campaigns')),
            'accounting' => $f('Accounting export', 'operations', 'addon', 'ready', array('admin.accounting_export')),
            'advanced_zones' => $f('Advanced delivery zones', 'ordering', 'addon', 'ready', array('checkout.zone_fee', 'admin.zones')),
            'allergen_filters' => $f('Allergen filtering', 'ordering', 'addon', 'ready', array('menu.allergen_filter')),
            'inventory_lite' => $f('Inventory Lite', 'operations', 'addon', 'ready', array('menu.stock_limits', 'admin.inventory')),
            'analytics_pro' => $f('Analytics Pro', 'operations', 'addon', 'ready', array('admin.analytics_pro')),
            'promo_engine' => $f('Promo engine', 'growth', 'addon', 'ready', array('checkout.promotions', 'admin.promotions')),
            // Integrations: wait for provider proof and an Inkfire release flag.
            'sms_updates' => $f('SMS updates', 'integration', 'addon', 'early_access', array('checkout.sms_opt_in', 'admin.sms')),
            'printer' => $f('Kitchen printer', 'integration', 'addon', 'early_access', array('admin.printer')),
            'kds_pro' => $f('Kitchen Display Pro', 'integration', 'addon', 'early_access', array('admin.kds_pro')),
            'epos_connector' => $f('EPOS connector', 'integration', 'addon', 'early_access', array('admin.epos')),
            // Roadmap: never on in this release.
            'multi_location' => $f('Multi-location', 'operations', 'addon', 'roadmap', array('admin.locations')),
            'qr_ordering' => $f('QR table ordering', 'ordering', 'addon', 'roadmap', array('menu.table_ordering')),
        );
        return self::$definitions;
    }

    public static function get(string $key): ?array {
        $all = self::definitions();
        return isset($all[$key]) ? $all[$key] + array('key' => $key) : null;
    }

    public static function enabled(string $key): bool {
        $def = self::get($key);
        if ($def === null || $def['status'] === 'roadmap') return false;
        $modules = class_exists('TTOS_Settings') ? TTOS_Settings::modules() : (array) (get_option('ttos_settings', array())['modules'] ?? array());
        $on = array_key_exists($key, $modules) ? !empty($modules[$key]) : $def['tier'] === 'core';
        if ($on && $def['status'] === 'early_access') {
            $released = (array) get_option('ttos_early_access_released', array());
            $on = !empty($released[$key]);
        }
        if ($on) {
            foreach ($def['requires'] as $needed) {
                if (!self::enabled($needed)) { $on = false; break; }
            }
        }
        return (bool) apply_filters('ttos_feature_enabled', $on, $key);
    }

    /** Features that claim a surface. */
    public static function owners(string $surface): array {
        $owners = array();
        foreach (self::definitions() as $key => $def) {
            if (in_array($surface, $def['surfaces'], true)) $owners[] = $key;
        }
        return $owners;
    }

    public static function surface_visible(string $surface): bool {
        $owners = self::owners($surface);
        if (!$owners) return true;
        $states = array_map(array(__CLASS__, 'enabled'), $owners);
        return in_array($surface, self::ANY_SURFACES, true) ? in_array(true, $states, true) : !in_array(false, $states, true);
    }

    /** Safe public view for Manager, the setup wizard and the storefront. */
    public static function public_payload(): array {
        $out = array();
        foreach (self::definitions() as $key => $def) {
            $out[$key] = array('key' => $key, 'label' => $def['label'], 'group' => $def['group'], 'tier' => $def['tier'], 'status' => $def['status'], 'enabled' => self::enabled($key));
        }
        return $out;
    }

    public static function register_routes(): void {
        register_rest_route('ttos/v1', '/features', array(
            'methods' => WP_REST_Server::READABLE,
            'permission_callback' => '__return_true',
            'callback' => static function () {
                return new WP_REST_Response(array('features' => array_values(self::public_payload())), 200);
            },
        ));
    }
}

if (!function_exists('ttos_feature_enabled')) {
    function ttos_feature_enabled(string $key): bool {
        return TTOS_Feature_Registry::enabled($key);
    }
}
if (!function_exists('ttos_surface_visible')) {
    function ttos_surface_visible(string $surface): bool {
        return TTOS_Feature_Registry::surface_visible($surface);
    }
}
