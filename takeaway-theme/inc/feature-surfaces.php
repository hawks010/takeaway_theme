<?php
/**
 * Theme side of the Takeaway OS feature registry: anything a feature owns is
 * shown only when Takeaway OS says that feature is on. Without the plugin no
 * feature surface is shown, so the theme never links to pages that cannot work.
 */

defined('ABSPATH') || exit;

/**
 * @param bool|null $registry_available Override for tests; null detects the plugin.
 */
function ttheme_surface_visible(string $surface, ?bool $registry_available = null): bool {
    $available = $registry_available ?? function_exists('ttos_surface_visible');
    return $available ? (bool) ttos_surface_visible($surface) : false;
}

/** Primary fallback nav, with feature links only when their feature is on. */
function ttheme_primary_nav_keys(): array {
    $keys = array('menu' => __('Menu', 'takeaway-theme'));
    if (ttheme_surface_visible('nav.meal_deals')) $keys['meal_deals'] = __('Meal Deals', 'takeaway-theme');
    if (ttheme_surface_visible('nav.rewards')) $keys['rewards'] = __('Rewards', 'takeaway-theme');
    $keys['contact'] = __('Contact', 'takeaway-theme');
    return $keys;
}

/** Feature pages created by Takeaway OS, keyed by the nav surface they belong to. */
function ttheme_feature_page_surfaces(): array {
    return array(
        'nav.meal_deals' => absint(get_option('ttos_page_meal_deals', 0)),
        'nav.rewards' => absint(get_option('ttos_page_rewards', 0)),
    );
}

/** Drop registered menu items that point at a page whose feature is off. */
function ttheme_filter_feature_menu_items(array $items): array {
    $hidden = array();
    foreach (ttheme_feature_page_surfaces() as $surface => $page_id) {
        if ($page_id && !ttheme_surface_visible($surface)) $hidden[] = $page_id;
    }
    if (!$hidden) return $items;
    return array_values(array_filter($items, static function ($item) use ($hidden) {
        return !(isset($item->object) && $item->object === 'page' && in_array((int) $item->object_id, $hidden, true));
    }));
}
