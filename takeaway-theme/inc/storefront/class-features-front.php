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
		add_filter('pre_do_shortcode_tag', array(__CLASS__, 'preset_details_on'), 99, 2);
		add_filter('do_shortcode_tag', array(__CLASS__, 'preset_details_off'), 1, 2);
	}

	public static function enabled(string $module): bool {
		return class_exists('TTOS_Feature_Registry') && TTOS_Feature_Registry::enabled($module);
	}

	public static function on(string $module, ?string $show_key = null): bool {
		$show_key = $show_key ?? (self::MODULES[$module] ?? '');
		if (in_array($module, array('loyalty', 'stamp_cards'), true) && !is_user_logged_in() && !TT_Store::reviewing_recipe()) {
			return false;
		}
		// Deals belong to the shop's own menu, so a preset preview has none to offer.
		if ($module === 'meal_deals' && TT_Store::reviewing_recipe()) {
			return false;
		}
		return self::enabled($module) && $show_key !== '' && TT_Store::shown($show_key);
	}

	/** Policy pages name the preset being previewed, not the master shop. Only while that shortcode runs. */
	public static function preset_details_on($output, string $tag) {
		if ($output === false && self::preset_details_tag($tag)) {
			add_filter('option_ttos_site_content', array(__CLASS__, 'preset_details'));
		}
		return $output;
	}

	public static function preset_details_off($output, string $tag) {
		if (self::preset_details_tag($tag)) {
			remove_filter('option_ttos_site_content', array(__CLASS__, 'preset_details'));
		}
		return $output;
	}

	private static function preset_details_tag(string $tag): bool {
		return in_array($tag, array('takeaway_policy', 'takeaway_policies', 'takeaway_allergens'), true) && TT_Store::reviewing_recipe();
	}

	public static function preset_details($content) {
		$content = is_array($content) ? $content : array();
		$biz = (array) (TT_Store::site()['biz'] ?? array());
		$name = (string) TT_Store::brand()['name'];
		$content['business_info'] = array(
			'business_name'  => $name,
			'trading_name'   => $name,
			'address_1'      => (string) ($biz['street'] ?? ''),
			'town'           => (string) ($biz['town'] ?? ''),
			'postcode'       => (string) ($biz['postcode'] ?? ''),
			'phone'          => (string) ($biz['phone'] ?? ''),
			'email'          => (string) ($biz['email'] ?? ''),
			'company_number' => (string) ($biz['company']['no'] ?? ''),
			'hygiene_rating' => (string) ($biz['hygiene'] ?? ''),
		) + (array) ($content['business_info'] ?? array());
		return $content;
	}

	public static function meal_deals_shortcode($output, string $tag) {
		if (TT_Routes::native_core() || $output !== false || $tag !== 'takeaway_meal_deals' || !TT_Store::look()) {
			return $output;
		}
		$renderer = new TT_Renderer();
		return $renderer->feature('meal_deals', 'deals') . $renderer->feature('meal_deals', 'meal-builder');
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
		$coupon_pence = (int) round(100 * (float) self::feature('loyalty', 'reward_coupon_amount', 0));
		return array('count' => max(0, min($count, $target)), 'target' => $target, 'coupon_pence' => max(0, $coupon_pence));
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

	/** Attach choices from the native menu and omit deals that cannot be built. */
	public static function available_deals(): array {
		if (!self::on('meal_deals') || TT_Store::reviewing_recipe()) return array();
		$choice_cache = array();
		$items = array_filter(TT_Menu_Source::items(), static function (array $item): bool {
			return !empty($item['simple']) && !$item['sold'];
		});
		$deals = array();
		foreach (self::deals() as $deal) {
			$product = wc_get_product((int) $deal['product_id']);
			if (!$product || $product->get_status() !== 'publish' || !$product->is_purchasable() || !$product->is_in_stock()) continue;
			$choices = array();
			foreach (TTOS_Features::MEAL_PARTS as $part) {
				$categories = (array) ($deal[$part . '_cats'] ?? array());
				if (!$categories) continue;
				$choices[$part] = array();
				foreach ($items as $item) {
					if (!array_intersect($categories, $item['category_ids'])) continue;
					$pid = $item['pid'];
					$choice_cache[$pid] = $choice_cache[$pid] ?? wc_get_product($pid);
					if (TTOS_Features::meal_component_available($choice_cache[$pid], $categories)) {
						$choices[$part][$pid] = $item['name'];
					}
				}
				if (!$choices[$part]) continue 2;
			}
			$deal['choices'] = $choices;
			$deal['price'] = (float) $product->get_price();
			$deals[$deal['id']] = $deal;
		}
		return $deals;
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
