<?php
/**
 * The menu the looks render, read from WooCommerce products in the prototype's item shape.
 * Takeaway OS product meta supplies badges, allergens and the hero word; `_tt_cut_id` is an
 * optional cut-out image used by the stage hero.
 */

defined('ABSPATH') || exit;

final class TT_Menu_Source {
	/** @var array<string, array>|null keyed by item id (product slug) */
	private static $items = null;
	/** @var array|null */
	private static $cats = null;

	public static function flush(): void {
		self::$items = null;
		self::$cats = null;
	}

	/** @return array<int, array{0:string,1:string,2:string}> [slug, name, description], categories with items only. */
	public static function cats(): array {
		if (TT_Routes::native_core() && !TT_Store::reviewing_recipe()) {
			$cats = array();
			foreach (self::items() as $dish) {
				$slug = $dish['cat'];
				$cats[$slug] = array($slug, ucwords(str_replace(array('-', '_'), ' ', $slug)), '');
			}
			return array_values($cats);
		}
		if (TT_Store::reviewing_recipe()) {
			return array_map(static function (array $category): array {
				return array((string) $category[0], (string) $category[1], (string) ($category[2] ?? ''));
			}, TT_Store::look()['menu']['categories']);
		}
		if (self::$cats === null) {
			$used = array();
			foreach (self::items() as $it) {
				$used[$it['cat']] = true;
			}
			self::$cats = array();
			foreach (self::terms() as $t) {
				if (isset($used[$t->slug])) {
					self::$cats[] = array((string) $t->slug, (string) $t->name, wp_strip_all_tags((string) $t->description));
				}
			}
		}
		return self::$cats;
	}

	/** @return array<string, array> */
	public static function items(): array {
		if (TT_Routes::native_core() && !TT_Store::reviewing_recipe()) return TT_Core_Menu::read()['items'];
		if (self::$items !== null) {
			return self::$items;
		}
		self::$items = array();
		if (TT_Store::reviewing_recipe()) {
			$renderer = new TT_Renderer();
			foreach (TT_Store::look()['menu']['items'] as $item) {
				$image = (string) ($item['img'] ?? '');
				$cut = (string) ($item['cut'] ?? '') ?: self::bundled_cut($image);
				$item['img'] = $renderer->src($image);
				$item['cut'] = $renderer->src($cut ?: $image);
				$item['taster'] = $renderer->src($item['taster'] ?? '');
				$item['badge'] = $item['tag'] ?? '';
				$item['allergens'] = (array) ($item['allergens'] ?? array());
				$item['allergen_ids'] = self::allergen_ids($item['allergens']);
				$item['sold'] = false;
				$item['left'] = 0;
				$item['pid'] = 0;
				self::$items[$item['id']] = $item;
			}
			return self::$items;
		}
		if (!function_exists('wc_get_products')) {
			return self::$items;
		}
		$slugs = array();
		foreach (self::terms() as $t) {
			$slugs[(int) $t->term_id] = (string) $t->slug;
		}
		$limits = class_exists('TTOS_Feature_Registry') && TTOS_Feature_Registry::enabled('inventory_lite');
		$products = wc_get_products(array('status' => 'publish', 'limit' => -1, 'orderby' => 'menu_order', 'order' => 'ASC'));
		foreach ((array) $products as $p) {
			if (class_exists('TTOS_Features') ? TTOS_Features::is_meal_deal_product($p) : $p->get_meta('_ttos_is_meal_deal') === '1') continue;
			$id = (string) $p->get_slug();
			if ($id === '' || isset(self::$items[$id])) {
				continue;
			}
			$cat = '';
			$category_ids = (array) $p->get_category_ids();
			foreach ($category_ids as $cid) {
				if (isset($slugs[(int) $cid])) {
					$cat = $slugs[(int) $cid];
					break;
				}
			}
			$desc = wp_strip_all_tags((string) $p->get_short_description());
			if ($desc === '') {
				$desc = wp_strip_all_tags((string) $p->get_description());
			}
			$badges = array_values(array_filter(array_map('trim', explode(',', (string) $p->get_meta('_ttos_badges')))));
			$word = trim((string) $p->get_meta('_tt_hero_word'));
			$over = $limits && $p->managing_stock() && (int) $p->get_stock_quantity() <= 0 && !$p->backorders_allowed();
			$allergens = self::allergens($p);
			self::$items[$id] = array(
				'id'        => $id,
				'pid'       => (int) $p->get_id(),
				'category_ids' => $category_ids,
				'simple'    => $p->is_type('simple'),
				'product_url' => $p->is_type('variable') ? $p->get_permalink() : '',
				'name'      => (string) $p->get_name(),
				'cat'       => $cat,
				'price'     => (int) round((float) $p->get_price() * 100),
				'img'       => self::image((int) $p->get_image_id(), (string) $p->get_meta('_ttos_image_url')),
				'cut'       => self::image((int) $p->get_meta('_tt_cut_id'), ''),
				'desc'      => $desc,
				'badge'     => $badges[0] ?? '',
				'allergens' => $allergens,
				'allergen_ids' => self::allergen_ids($allergens),
				'word'      => $word !== '' ? $word : (string) $p->get_name(),
				'sold'      => !$p->is_in_stock() || $over,
				'left'      => $limits && $p->managing_stock() && !$over && (int) $p->get_stock_quantity() > 0 && (int) $p->get_stock_quantity() <= 5 ? (int) $p->get_stock_quantity() : 0,
			);
		}
        // Only the unprovisioned master uses illustrative artwork for its sample products.
        if (TT_Store::master_preview_host() && TT_Store::draft_look_key() === 'foundation') {
            $photos = array(
                'Spicy Chicken Burger' => 'burger-b-cut.webp', 'Chicken Fillet Burger' => 'burger-b-cut.webp',
                'Fish and Chips' => 'golden-haddock/haddock.webp', 'Classic Burger' => 'burger-a-cut.webp',
                'Mixed Doner Kebab' => 'ember/doner.webp', 'Chicken Shish Kebab' => 'ember/shish.webp',
                'Margherita Pizza' => 'pizza-a-cut.webp', 'Pepperoni Pizza' => 'late-plate/pepperoni.webp',
                'Chips' => 'diner-b-cut.webp',
            );
            foreach (self::$items as $key => $dish) {
                $photo = $photos[$dish['name']] ?? '';
                if ($photo && !$dish['img'] && is_file(TT_Looks::dir() . 'img/' . $photo)) {
                    self::$items[$key]['img'] = trailingslashit(get_template_directory_uri()) . 'assets/looks/img/' . $photo;
                }
            }
        }
        return self::$items;
    }

    public static function item(string $id): ?array {
		return self::items()[$id] ?? null;
	}

	/** A preset preview's sample dishes open and add like real ones, into a basket kept in the browser. */
	public static function orderable(array $item): bool {
		return TT_Store::reviewing_recipe() || $item['pid'] > 0;
	}

	/**
	 * The choices a customer can make for a dish. Every menu button and dialog reads them here,
	 * so a different ordering system only has to return this shape.
	 *
	 * @return array<int, array{name:string, type:string, required:bool, min:int, max:int, options:array}>
	 */
	public static function option_groups(array $item): array {
		if (!TT_Store::reviewing_recipe()) {
			return class_exists('TTOS_WooCommerce') ? TTOS_WooCommerce::get_option_groups((int) $item['pid']) : array();
		}
		$groups = array();
		$choice = array_values((array) ($item['choice'] ?? array()));
		if (count($choice) > 1) {
			$groups[] = array('name' => $choice[0], 'type' => 'single', 'required' => true, 'min' => 1, 'max' => 1, 'options' => array_map(static function ($label) {
				return array('label' => (string) $label, 'price' => 0);
			}, array_slice($choice, 1)));
		}
		$extras = (array) ($item['extras'] ?? array());
		if ($extras) {
			$groups[] = array('name' => __('Extras', 'takeaway-theme'), 'type' => 'multiple', 'required' => false, 'min' => 0, 'max' => 0, 'options' => array_map(static function ($extra) {
				return array('label' => (string) $extra[0], 'price' => (int) $extra[1] / 100);
			}, $extras));
		}
		return $groups;
	}

	/** Each bundled photo can have a transparent companion with the same basename. */
	public static function bundled_cut(string $image): string {
		if (!preg_match('#^([a-z0-9-]+(?:/[a-z0-9-]+)*)(?:\.(?:webp|jpe?g|png))?$#D', $image, $name)) {
			return '';
		}
		$cut = $name[1] . '-cut.webp';
		return is_file(TT_Looks::dir() . 'img/' . $cut) ? $cut : '';
	}

	/** Category images uploaded in WooCommerce, keyed by slug. */
	public static function category_images(): array {
		$images = array();
		if (!TT_Store::reviewing_recipe() && function_exists('get_term_meta')) {
			foreach (self::terms() as $term) {
				$image = self::image((int) get_term_meta($term->term_id, 'thumbnail_id', true), '');
				if ($image !== '') {
					$images[$term->slug] = $image;
				}
			}
		}
		return $images;
	}

	/** The stage hero needs a cut-out for every dish it will show. Sold-out dishes are skipped. */
	public static function hero_ready(array $rotator): bool {
		$shown = 0;
		foreach ($rotator as $r) {
			$it = self::item((string) ($r['id'] ?? ''));
			if (!$it || $it['sold']) {
				continue;
			}
			if ($it['cut'] === '') {
				return false;
			}
			$shown++;
		}
		return $shown > 0;
	}

	private static function terms(): array {
		if (!function_exists('get_terms')) {
			return array();
		}
		$t = get_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'term_order'));
		return is_array($t) ? $t : array();
	}

	private static function image(int $id, string $fallback): string {
		if ($id > 0) {
			$url = wp_get_attachment_image_url($id, 'large');
			if ($url) {
				return (string) $url;
			}
		}
		return $fallback !== '' ? esc_url_raw($fallback) : '';
	}

	/** Canonical filter IDs, including older starter menu labels. */
	private static function allergen_ids(array $labels): array {
		$aliases = array('gluten' => 'cereals-gluten', 'egg' => 'eggs', 'soy' => 'soya', 'sulphur-dioxide-sulphites' => 'sulphites');
		$known = class_exists('TTOS_WooCommerce') ? TTOS_WooCommerce::allergen_list() : array();
		foreach ($known as $id => $label) {
			$aliases[sanitize_title($label)] = $id;
		}
		$ids = array();
		foreach ($labels as $label) {
			$slug = sanitize_title($label);
			$ids[] = $aliases[$slug] ?? $slug;
		}
		return array_values(array_unique(array_filter($ids)));
	}

	/** Allergen labels: the ttos_allergen terms when present, else the _ttos_allergens list. */
	private static function allergens($p): array {
		if (function_exists('taxonomy_exists') && taxonomy_exists('ttos_allergen')) {
			$names = wp_get_object_terms($p->get_id(), 'ttos_allergen', array('fields' => 'names'));
			if (is_array($names) && $names) {
				$labels = class_exists('TTOS_WooCommerce') ? TTOS_WooCommerce::allergen_list() : array();
				return array_values(array_map(static fn($name) => $labels[(string) $name] ?? (string) $name, $names));
			}
		}
		$raw = $p->get_meta('_ttos_allergens');
		$list = is_array($raw) ? $raw : explode(',', (string) $raw);
		$labels = class_exists('TTOS_WooCommerce') ? TTOS_WooCommerce::allergen_list() : array();
		$out = array();
		foreach ($list as $a) {
			$a = trim((string) $a);
			if ($a !== '') {
				$out[] = $labels[$a] ?? $a;
			}
		}
		return $out;
	}
}
