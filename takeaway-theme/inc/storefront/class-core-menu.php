<?php
/** Public, branch-specific menu projection for the existing home page components. */
defined('ABSPATH') || exit;

final class TT_Core_Menu {
	private static $catalogue = null;

	private static function contents(string $file): string {
		return is_readable($file) ? (string) file_get_contents($file) : '';
	}

	public static function read(): array {
		if (self::$catalogue !== null) return self::$catalogue;
		self::$catalogue = array('paused' => true, 'items' => array());
		$branch = TOS_CORE_THEME_BRANCH;
		$uploads = wp_get_upload_dir();
		if (!empty($uploads['error'])) return self::$catalogue;
		$dir = $uploads['basedir'] . '/tos-static/';
		$manifest = json_decode(self::contents($dir . "manifest-$branch.json"), true);
		$hash = $manifest['version_hash'] ?? '';
		if (($manifest['branch_id'] ?? null) !== $branch || !is_string($hash) || !preg_match('/^[a-f0-9]{64}$/D', $hash)) return self::$catalogue;
		$json = self::contents($dir . "menu-$branch.v$hash.json");
		if (!$json || hash('sha256', $json) !== $hash) return self::$catalogue;
		$menu = json_decode($json, true);
		$status = json_decode(self::contents($dir . "status-$branch.json"), true);
		if (($menu['branch']['id'] ?? null) !== $branch || ($status['branch_id'] ?? null) !== $branch
			|| !is_array($menu['items'] ?? null) || !is_array($status['snoozed_item_ids'] ?? null)) return self::$catalogue;
		$dishes = array();
		foreach ($menu['items'] as $item) {
			if ($item['branch_id'] !== $branch || $item['type'] !== 'ITEM' || !$item['is_active'] || !$item['allergen_reviewed']) continue;
			$id = 'core-' . $item['id'];
			$image = (string) $item['image_path'];
			$dishes[$id] = array(
				'id' => $id, 'pid' => 0, 'category_ids' => array(), 'simple' => false, 'product_url' => '',
				'name' => $item['name'], 'word' => $item['name'], 'cat' => $item['category_slug'],
				'price' => $item['base_price_pence'], 'desc' => (string) $item['description'],
				'img' => $image, 'cut' => $image, 'taster' => $image, 'badge' => '',
				'sold' => $item['is_snoozed'] || in_array($item['id'], $status['snoozed_item_ids'], true),
				'left' => 0, 'position' => $item['sort_order'],
			);
		}
		uasort($dishes, static function ($a, $b) { return $a['position'] <=> $b['position']; });
		self::$catalogue = array('paused' => ($status['is_paused'] ?? true) !== false || $menu['branch']['is_paused'], 'items' => $dishes, 'bilingual' => ($menu['branch']['bilingual_menu'] ?? false) === true);
		return self::$catalogue;
	}

	/** Links use actual branch switches. Never run a Woo feature renderer in exclusive mode. */
	public static function links(): array {
		static $links = null;
		if ($links !== null) return $links;
		$links = array();
		if (!TT_Routes::native_core() || TT_Store::reviewing_recipe()) return $links;
		try {
			$service = new \Inkfire\TakeawayOS\WordPress\Services(\Inkfire\TakeawayOS\WordPress\Config::fromConstants());
			$service->requireSchema();
			$settings = (new \Inkfire\TakeawayOS\Operations\BranchSettings($service->pdo(), $service->prefix()))->get(TOS_CORE_THEME_BRANCH);
			$modules = (new \Inkfire\TakeawayOS\Operations\Modules($service->pdo(), $service->prefix()))->states(TOS_CORE_THEME_BRANCH);
			if (!empty($modules['meal_deals'])) $links[] = array('meal-deals', 'mealDeals');
			if (!empty($settings['loyalty_enabled']) || !empty($modules['stamp_cards'])) $links[] = array('rewards', 'rewardsTitle');
		} catch (Throwable $error) {
			return array();
		}
		return $links;
	}

	public static function page_url(string $slug): string {
		$tag = $slug === 'rewards' ? 'takeaway_rewards' : 'takeaway_meal_deals';
		$page = get_page_by_path($slug);
		if ($page && $page->post_status === 'publish' && !$page->post_password && has_shortcode($page->post_content, $tag)) {
			return (string) get_permalink($page);
		}
		return add_query_arg('tos_view', $slug, home_url($slug === 'rewards' ? '/account/' : '/menu/'));
	}

	public static function screen(): string {
		if (is_page('driver') || TT_Routes::native_path()==='driver') return 'driver';
		$account = is_page(array('account', 'my-account', 'takeaway-my-account', 'tracker')) || in_array(TT_Routes::native_path(),array('account','tracker'),true);
		foreach (self::links() as $link) {
			$slug = $link[0];
			if (is_page($slug) || (($_GET['tos_view'] ?? null) === $slug && is_page($slug === 'rewards' ? 'account' : 'menu'))) return $slug;
		}
		return $account || is_page('rewards') ? 'account' : 'menu';
	}

	public static function legacy_page(): bool {
		foreach (array('rewards' => 'takeaway_rewards', 'meal-deals' => 'takeaway_meal_deals') as $slug => $tag) {
			if (!is_page($slug) || post_password_required() || !has_shortcode((string) get_post_field('post_content', get_queried_object_id()), $tag)) continue;
			$callback = $GLOBALS['shortcode_tags'][$tag] ?? null;
			return is_array($callback) && ($callback[0] ?? null) instanceof \Inkfire\TakeawayOS\WordPress\Bootstrap;
		}
		return false;
	}

	public static function delivery_enabled(): bool {
		try {
			$service = new \Inkfire\TakeawayOS\WordPress\Services(\Inkfire\TakeawayOS\WordPress\Config::fromConstants());
			$service->requireSchema();
			$delivery = new \Inkfire\TakeawayOS\Orders\Delivery($service->pdo(), $service->prefix());
			return !empty($delivery->zones(TOS_CORE_THEME_BRANCH)['zones']);
		} catch (Throwable $error) {
			return false;
		}
	}

	/** Only the same moderated, anonymous public projection used on the menu. */
	public static function reviews(): array {
		static $published = null;
		if ($published !== null) return $published;
		$published = array();
		try {
			$service = new \Inkfire\TakeawayOS\WordPress\Services(\Inkfire\TakeawayOS\WordPress\Config::fromConstants());
			$service->requireSchema();
			$source = new \Inkfire\TakeawayOS\Customer\FoodReviews($service->pdo(), $service->prefix());
			foreach ($source->listing(TOS_CORE_THEME_BRANCH)['reviews'] as $row) {
				$published[] = array(
					'name' => __('Verified customer', 'takeaway-theme'),
					'text' => (string) $row['comment'],
					'rating' => (int) $row['rating'],
					'src' => (int) $row['rating'] . '/5',
				);
			}
		} catch (Throwable $error) {
			$published = array();
		}
		return $published;
	}

	public static function bind(array $site): array {
		$site['home']['reviews'] = self::reviews();
		$site['home']['reels'] = TT_Core_Content::reels($site['home']);
		$dishes = self::read()['items'];
		$popular = array();
		$slides = array();
		foreach ($dishes as $id => $dish) {
			if ($dish['sold']) continue;
			$popular[] = $id;
			if ($dish['img'] !== '' && count($slides) < 4) $slides[] = array('id' => $id, 'word' => $dish['name'], 'img' => '');
		}
		$site['home']['rotator'] = $slides;
		$site['home']['popular'] = array_slice($popular, 0, 4);
		return TT_Core_Content::localise($site);
	}
}
