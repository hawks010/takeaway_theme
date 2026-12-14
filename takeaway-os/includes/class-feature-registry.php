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
            'online_ordering' => $f('Online ordering', 'core', 'core', 'ready', array('menu.ordering', 'page.basket', 'page.checkout')),
            'content_manager' => $f('Content manager', 'core', 'core', 'ready', array('admin.content_manager')),
            'drivers' => $f('Drivers', 'operations', 'core', 'ready', array('desk.assign_driver', 'page.driver', 'tracker.driver_stage', 'driver.eta')),
            'delivery_eta' => $f('Predicted delivery time', 'operations', 'core', 'ready', array('checkout.eta', 'tracker.eta', 'desk.eta', 'driver.eta')),
            'reviews' => $f('Reviews', 'social', 'core', 'ready', array('home.reviews', 'footer.review_links', 'order.review_request')),
            'social' => $f('Social links and video', 'social', 'core', 'ready', array('header.social_links', 'footer.social_links', 'home.videos', 'home.social_feed')),
            // Add-ons: off until switched on.
            'loyalty' => $f('Loyalty points', 'growth', 'addon', 'ready', array_merge($rewards, array('account.points_balance', 'checkout.loyalty_points'))),
            'stamp_cards' => $f('Stamp cards', 'growth', 'addon', 'ready', array_merge($rewards, array('account.stamp_card'))),
            'meal_deals' => $f('Meal deal builder', 'ordering', 'addon', 'ready', array('nav.meal_deals', 'page.meal_deals', 'shortcode.takeaway_meal_deals', 'menu.meal_deals'), array('online_ordering')),
            'crm_pro' => $f('CRM Pro', 'growth', 'addon', 'ready', array('admin.crm_segments', 'admin.campaigns')),
            'accounting' => $f('Accounting export', 'operations', 'addon', 'ready', array('admin.accounting_export')),
            'advanced_zones' => $f('Advanced delivery zones', 'ordering', 'addon', 'ready', array('checkout.zone_fee', 'admin.zones')),
            'allergen_filters' => $f('Allergen filtering', 'ordering', 'addon', 'ready', array('menu.allergen_filter')),
            'inventory_lite' => $f('Inventory Lite', 'operations', 'addon', 'ready', array('menu.stock_limits', 'admin.inventory')),
            'analytics_pro' => $f('Analytics Pro', 'operations', 'addon', 'ready', array('admin.analytics_pro')),
            'promo_engine' => $f('Promo engine', 'growth', 'addon', 'ready', array('checkout.promotions', 'admin.promotions')),
            // Integrations: wait for provider proof and an Inkfire release flag.
            'sms_updates' => $f('SMS updates', 'integration', 'addon', 'ready', array('checkout.sms_opt_in', 'admin.sms')),
            'printer' => $f('Kitchen printer', 'integration', 'addon', 'ready', array('admin.printer')),
            'kds_pro' => $f('Kitchen Display Pro', 'integration', 'addon', 'ready', array('admin.kds_pro')),
            'epos_connector' => $f('EPOS connector', 'integration', 'addon', 'ready', array('admin.epos')),
            // Roadmap: never on in this release.
            'multi_location' => $f('Multi-location', 'operations', 'addon', 'roadmap', array('admin.locations')),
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

    public static function can_view_addons(): bool {
        return TTOS_Manager_Preview::permission() && (current_user_can('ttos_manage_settings') || current_user_can('ttos_modules'));
    }

    public static function can_switch(): bool {
        return self::can_view_addons() && current_user_can('ttos_modules') && TTOS_Admin::modules_unlocked();
    }

    private static function selection(array $modules): array {
        $selection = array();
        foreach (self::definitions() as $key => $def) {
            if ($def['tier'] === 'addon' && $def['status'] !== 'roadmap') $selection[$key] = !empty($modules[$key]);
        }
        return $selection;
    }

    /** Included is not the same as working: connections need an account or device first. */
    public static function setup_state(string $key): array {
        if (!class_exists('TTOS_Features')) return array('ready' => true, 'note' => '');
        $has = static fn($section, $field) => trim((string) TTOS_Features::get($section, $field)) !== '';
        switch ($key) {
            case 'sms_updates':
                return $has('sms', 'twilio_sid') && $has('sms', 'twilio_token') && $has('sms', 'twilio_from')
                    ? array('ready' => true, 'note' => '')
                    : array('ready' => false, 'note' => 'Needs a text message account (Twilio) and sender number before customers get texts.');
            case 'printer':
                return $has('printer', 'endpoint')
                    ? array('ready' => true, 'note' => '')
                    : array('ready' => false, 'note' => 'Needs your kitchen printer connected before tickets print.');
            case 'epos_connector':
                return $has('epos', 'endpoint')
                    ? array('ready' => true, 'note' => '')
                    : array('ready' => false, 'note' => 'Needs your till connected before orders appear on it.');
        }
        return array('ready' => true, 'note' => '');
    }

    public static function addons() {
        $catalog = TTOS_Admin::module_catalog();
        $selection = self::selection(TTOS_Settings::modules());
        $staff = current_user_can('ttos_modules');
        $items = array();
        foreach (self::definitions() as $key => $def) {
            if ($def['tier'] !== 'addon') continue;
            $active = self::enabled($key);
            if (!$staff && !$active) continue;
            $blocked = array_values(array_filter($def['requires'], static fn($dep) => !self::enabled($dep)));
            $items[] = array(
                'key' => $key, 'label' => $def['label'], 'group' => $def['group'],
                'description' => $catalog[$key]['description'] ?? '',
                'selected' => $selection[$key] ?? false, 'active' => $active,
                'switchable' => isset($selection[$key]) && !empty($catalog[$key]['toggleable']),
                'requires' => array_map(static fn($dep) => self::get($dep)['label'], $blocked),
                'setup' => self::setup_state($key),
            );
        }
        $response = new WP_REST_Response(array('items' => $items, 'editable' => self::can_switch(),
            'revision' => hash('sha256', serialize($selection))));
        $response->header('Cache-Control', 'private, no-store');
        return $response;
    }

    public static function switch_addon(WP_REST_Request $request) {
        if (!self::can_switch()) return new WP_Error('ttos_locked', 'Add-ons are locked.', array('status' => 403));
        $key = $request->get_param('key');
        $on = $request->get_param('enabled');
        $revision = $request->get_param('revision');
        $def = self::get($key);
        if (!is_bool($on) || !$def || $def['tier'] !== 'addon' || $def['status'] !== 'ready'
            || empty(TTOS_Admin::module_catalog()[$key]['toggleable'])) {
            return new WP_Error('ttos_invalid_addon', 'Choose an available add-on.', array('status' => 400));
        }
        $saved = TTOS_Atomic_Option::update('ttos_settings', static function ($settings) use ($key, $on, $revision, $def) {
            $modules = $settings['modules'] ?? array();
            if (!hash_equals(hash('sha256', serialize(self::selection($modules))), $revision))
                return new WP_Error('ttos_changed', 'Another person changed the add-ons. Refresh before trying again.', array('status' => 409));
            foreach ($def['requires'] as $dep) {
                if ($on && (!self::enabled($dep) || (isset($modules[$dep]) && !$modules[$dep])))
                    return new WP_Error('ttos_dependency', 'Enable ' . self::get($dep)['label'] . ' first.', array('status' => 409));
            }
            $settings['modules'][$key] = $on;
            return $settings;
        });
        if (is_wp_error($saved)) return $saved;
        do_action('ttos_addon_changed', $key, $on);
        do_action('litespeed_purge_all');
        return self::addons();
    }

    public static function register_routes(): void {
        register_rest_route('ttos/v1', '/manager/addons', array(
            array('methods' => WP_REST_Server::READABLE, 'permission_callback' => array(__CLASS__, 'can_view_addons'),
                'callback' => array(__CLASS__, 'addons')),
            array('methods' => WP_REST_Server::CREATABLE, 'permission_callback' => array(__CLASS__, 'can_switch'),
                'callback' => array(__CLASS__, 'switch_addon'), 'args' => array(
                    'key' => array('type' => 'string', 'required' => true),
                    'enabled' => array('type' => 'boolean', 'required' => true),
                    'revision' => array('type' => 'string', 'required' => true, 'pattern' => '^[a-f0-9]{64}$'),
                )),
        ));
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
