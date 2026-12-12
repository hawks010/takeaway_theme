<?php
/**
 * Paid Takeaway OS modules on the storefront. A block renders only when its module is switched on
 * (Inkfire controls that, see TTOS_Admin save_modules and the module lock) AND its show toggle is on.
 * Scripts load only for modules that are on.
 *
 * @package TakeawayTheme
 */

defined('ABSPATH') || exit;

final class TT_Features_Front {
	/** Module => the show toggle that hides its block. */
	const MODULES = array(
		'loyalty'          => 'show.features.points',
		'stamp_cards'      => 'show.features.stamps',
		'meal_deals'       => 'show.features.deals',
		'allergen_filters' => 'show.features.allergens',
		'inventory_lite'   => 'show.features.stock',
		'advanced_zones'   => 'show.features.zones',
		'promo_engine'     => 'show.features.offers',
	);

	/** Module => [script handle, path from the theme root]. */
	const SCRIPTS = array(
		'advanced_zones'   => array('tt-fx-zones', 'assets/js/features/zones.js'),
		'allergen_filters' => array('tt-fx-allergens', 'assets/js/features/allergens.js'),
	);

	public static function init(): void {
		add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'), 22);
		add_filter('pre_do_shortcode_tag', array(__CLASS__, 'meal_deals_shortcode'), 10, 2);
	}

	public static function enabled(string $module): bool {
		return class_exists('TTOS_Feature_Registry') && TTOS_Feature_Registry::enabled($module);
	}

	public static function on(string $module, ?string $show_key = null): bool {
		$show_key = $show_key ?? (self::MODULES[$module] ?? '');
		if (in_array($module, array('loyalty', 'stamp_cards'), true) && !is_user_logged_in()) {
			return false;
		}
		return self::enabled($module) && $show_key !== '' && TT_Store::shown($show_key);
	}

	public static function meal_deals_shortcode($output, string $tag) {
		if ($output !== false || $tag !== 'takeaway_meal_deals' || !TT_Store::look()) {
			return $output;
		}
		return (new TT_Renderer())->feature('meal_deals', 'deals');
	}

	/** handle => theme-relative path, for modules that are on. */
	public static function assets(): array {
		$out = array();
		foreach (self::SCRIPTS as $module => $s) {
			if (self::enabled($module)) {
				$out[$s[0]] = $s[1];
			}
		}
		return $out;
	}

	public static function enqueue(): void {
		if (!class_exists('TT_Routes') || TT_Routes::view() === '' || !TT_Store::look()) {
			return;
		}
		$ver = defined('TTHEME_VERSION') ? TTHEME_VERSION : null;
		foreach (self::assets() as $handle => $path) {
			wp_enqueue_script($handle, trailingslashit(get_template_directory_uri()) . $path, array('tt-storefront'), $ver, array('in_footer' => true, 'strategy' => 'defer'));
		}
	}

	/* ---------- Data from Takeaway OS ---------- */

	private static function feature(string $section, string $key, $default) {
		return class_exists('TTOS_Features') ? TTOS_Features::get($section, $key) : $default;
	}

	private static function email(): string {
		return function_exists('is_user_logged_in') && is_user_logged_in() ? strtolower((string) wp_get_current_user()->user_email) : '';
	}

	/** The signed-in customer's stamp card. */
	public static function stamps(): array {
		$target = max(1, (int) self::feature('loyalty', 'stamp_target', 8));
		$all = get_option('ttos_stamp_cards', array());
		$email = self::email();
		$count = $email !== '' && is_array($all) ? (int) ($all[$email]['count'] ?? 0) : 0;
		return array('count' => min($count, $target), 'target' => $target);
	}

	/** Points per £1 and the signed-in customer's balance (null for guests). */
	public static function points(): array {
		$email = self::email();
		return array(
			'per_pound' => (float) self::feature('loyalty', 'points_per_pound', 1),
			'balance'   => $email !== '' && class_exists('TTOS_Features') ? max(0, TTOS_Features::loyalty_balance($email)) : null,
		);
	}

	public static function deals(): array {
		$deals = class_exists('TTOS_Features') ? TTOS_Features::meal_deals() : array();
		return array_values(array_filter($deals, static function ($d) { return is_array($d) && !empty($d['active']) && !empty($d['product_id']); }));
	}

	/** [{name, prefixes[], fee, min, free}] in pounds. */
	public static function zones(): array {
		return class_exists('TTOS_Features') ? TTOS_Features::delivery_rules() : array();
	}

	public static function offers(): array {
		$o = class_exists('TTOS_Site_Content') ? (array) TTOS_Site_Content::get('offers') : array();
		return array_values(array_filter((array) ($o['items'] ?? array()), 'is_array'));
	}

	public static function allergens(): array {
		return class_exists('TTOS_WooCommerce') ? TTOS_WooCommerce::allergen_list() : array();
	}
}
