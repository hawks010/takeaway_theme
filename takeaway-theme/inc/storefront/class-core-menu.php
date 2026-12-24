<?php
/** Public, branch-specific menu projection for the existing home page components. */
defined('ABSPATH') || exit;

final class TT_Core_Menu {
	private static $catalogue = null;

	/** Share one Core connection for all public projections during this request. */
	private static function service(): \Inkfire\TakeawayOS\WordPress\Services {
		static $service = null;
		if ($service === null) {
			$candidate = method_exists('Inkfire\\TakeawayOS\\WordPress\\Services', 'forRequest')
				? \Inkfire\TakeawayOS\WordPress\Services::forRequest()
				: new \Inkfire\TakeawayOS\WordPress\Services(\Inkfire\TakeawayOS\WordPress\Config::fromConstants());
			$candidate->requireSchema();
			$service = $candidate;
		}
		return $service;
	}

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
		self::$catalogue = array('paused' => ($status['is_paused'] ?? true) !== false || $menu['branch']['is_paused'], 'items' => $dishes, 'timezone' => $menu['branch']['timezone'] ?? '', 'hours' => $menu['branch']['ordering_hours'] ?? array(), 'preorders' => ($menu['branch']['preorders_when_closed'] ?? false) === true, 'bilingual' => ($menu['branch']['bilingual_menu'] ?? false) === true);
		// Old or incomplete snapshots fall back to the existing live discovery reads.
		$flags = array('meal_deals', 'loyalty_enabled', 'stamp_cards', 'reviews_enabled', 'social_enabled');
		$metadata = array_intersect_key($menu['branch'], array_fill_keys($flags, true));
		$codes = $menu['branch']['delivery_outward_codes'] ?? null;
		if (count($metadata) === count($flags) && count(array_filter($metadata, 'is_bool')) === count($flags)
			&& is_array($codes) && array_is_list($codes) && count($codes) <= 200
			&& count(array_filter($codes, static fn($code) => is_string($code) && preg_match('/^[A-Z]{1,2}[0-9][0-9A-Z]?$|^GIR$/D', $code))) === count($codes)) {
			self::$catalogue['discovery'] = $metadata + array('delivery_outward_codes' => $codes);
		}
		return self::$catalogue;
	}

	public static function discovery(): ?array {
		return self::read()['discovery'] ?? null;
	}

	/** Links use actual branch switches. Never run a Woo feature renderer in exclusive mode. */
	public static function links(): array {
		static $links = null;
		if ($links !== null) return $links;
		$links = array();
		if (!TT_Routes::native_core() || TT_Store::reviewing_recipe()) return $links;
		if (TT_Routes::public_shell()) {
			$metadata = self::discovery();
			if ($metadata['meal_deals']) $links[] = array('meal-deals', 'mealDeals');
			if ($metadata['loyalty_enabled'] || $metadata['stamp_cards']) $links[] = array('rewards', 'rewardsTitle');
			return $links;
		}
		try {
			$service = self::service();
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
        $path = TT_Routes::native_path();
        if (is_page('driver') || $path === 'driver') return 'driver';
        $account_paths = array('account', 'my-account', 'takeaway-my-account', 'tracker', 'order-tracker', 'rewards');
        $account = is_page($account_paths) || in_array($path, $account_paths, true) || (function_exists('is_account_page') && is_account_page());
        foreach (self::links() as $link) {
            $slug = $link[0];
            $parent = $slug === 'rewards' ? 'account' : 'menu';
            if ($path === $slug || is_page($slug) || (($_GET['tos_view'] ?? null) === $slug && ($path === $parent || is_page($parent)))) return $slug;
        }
        return $account ? 'account' : 'menu';
	}

	public static function legacy_page(): bool {
		foreach (array('rewards' => 'takeaway_rewards', 'meal-deals' => 'takeaway_meal_deals') as $slug => $tag) {
			if (!is_page($slug) || post_password_required() || !has_shortcode((string) get_post_field('post_content', get_queried_object_id()), $tag)) continue;
			$callback = $GLOBALS['shortcode_tags'][$tag] ?? null;
			return is_array($callback) && ($callback[0] ?? null) instanceof \Inkfire\TakeawayOS\WordPress\Bootstrap;
		}
		return false;
	}

	public static function delivery_zones(): array {
		static $zones = null;
		if ($zones !== null) return $zones;
		$zones = array();
		if (TT_Routes::public_shell()) {
			return $zones = array_map(static fn($code) => array('outward_code' => $code), self::discovery()['delivery_outward_codes']);
		}
		try {
			$service = self::service();
			$delivery = new \Inkfire\TakeawayOS\Orders\Delivery($service->pdo(), $service->prefix());
			$zones = $delivery->zones(TOS_CORE_THEME_BRANCH)['zones'];
		} catch (Throwable $error) { /* Fail closed if the live delivery rules are unavailable. */ }
		return $zones;
	}

	public static function delivery_enabled(): bool {
		return self::delivery_zones() !== array();
	}

	/** The public menu projection already contains Core's actual branch-local trading hours. */
	public static function clock(): ?DateTimeImmutable {
		try {
			return new DateTimeImmutable('now', new DateTimeZone(self::read()['timezone'] ?? ''));
		} catch (Throwable $error) {
			return null;
		}
	}

	public static function ordering_mode(): string {
		$catalogue = self::read();
		$clock = self::clock();
		if ($catalogue['paused'] || !$clock || count($catalogue['hours'] ?? array()) !== 7) return 'closed';
		$time = $clock->format('H:i');
		foreach ($catalogue['hours'][(int) $clock->format('N') - 1] as $range) {
			if (is_array($range) && count($range) === 2 && $time >= $range[0] && $time < $range[1]) return 'open';
		}
		return $catalogue['preorders'] ? 'preorder' : 'closed';
	}

	public static function hours(): array {
		$days = array(__('Monday', 'takeaway-theme'), __('Tuesday', 'takeaway-theme'), __('Wednesday', 'takeaway-theme'), __('Thursday', 'takeaway-theme'), __('Friday', 'takeaway-theme'), __('Saturday', 'takeaway-theme'), __('Sunday', 'takeaway-theme'));
		$hours = self::read()['hours'] ?? array();
		return array_map(static function ($day, $index) use ($hours) {
			$ranges = $hours[$index] ?? array();
			return array($day, $ranges[0][0] ?? '', $ranges[0][1] ?? '', $ranges);
		}, $days, array_keys($days));
	}

	/** Only the same moderated, anonymous public projection used on the menu. */
	public static function reviews(): array {
		static $published = null;
		if ($published !== null) return $published;
		$published = array();
		try {
			$service = self::service();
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

	/** Preset claims are illustrative until a venue has supplied its own details. */
	public static function unconfigured_claims(array $site, array $look): array {
		$fields = array('biz.google.rating'=>'', 'biz.google.count'=>'', 'biz.ta.rating'=>'', 'biz.ta.count'=>'', 'biz.hygiene'=>'');
		if (($look['key'] ?? '') === 'van') {
			$fields += array('biz.street'=>'', 'biz.town'=>'', 'biz.postcode'=>'', 'biz.phone'=>'', 'biz.email'=>'', 'biz.map'=>array(), 'biz.van'=>array(), 'biz.since'=>'', 'biz.diet'=>array(), 'biz.facilities'=>array(), 'biz.company'=>array(), 'biz.social'=>array(), 'biz.tripadvisor'=>'', 'biz.apps'=>array(), 'home.lede'=>__('See the published service stops and browse the menu.', 'takeaway-theme'), 'home.marquee'=>'', 'home.aboutTitle'=>__('Our food truck', 'takeaway-theme'), 'home.aboutText'=>'', 'home.locTitle'=>__('Find the food truck', 'takeaway-theme'), 'home.sticker'=>'', 'about.title'=>__('Our food truck', 'takeaway-theme'), 'about.lede'=>'', 'about.story'=>'', 'about.story2'=>'', 'about.values'=>array(), 'about.quote'=>'', 'about.quoteBy'=>'', 'about.peopleText'=>'', 'story.steps'=>array(), 'story.points'=>array(), 'story.quote'=>'', 'story.by'=>'', 'story.dish'=>'', 'story.cap'=>'', 'story.more'=>'', 'faq'=>array(), 'contact.lede'=>__('Get in touch with the shop.', 'takeaway-theme'), 'menuPage.lede'=>__('Explore the menu and order for collection.', 'takeaway-theme'), 'menuPage.area'=>'', 'promo.on'=>false);
		}
		$claims = array();
		$saved = TT_Store::data()['site'];
		foreach ($fields as $path => $fallback) {
			$current = $site;
			$sample = $look['site'] ?? array();
			foreach (explode('.', $path) as $key) {
				$current = is_array($current) ? ($current[$key] ?? null) : null;
				$sample = is_array($sample) ? ($sample[$key] ?? null) : null;
			}
			// Whole-block saves may contain unchanged template text alongside one edit.
			// Keep only the authored parts of the venue's sample list.
			if (in_array($path, array('story.steps', 'story.points', 'about.values', 'faq'), true) && is_array($current) && is_array($sample)) {
				$clean = array();
				foreach ($current as $index => $row) {
					if (!is_array($row) || in_array($row, $sample, true)) continue;
					$title = (string) ($row[0] ?? '');
					$text = (string) ($row[1] ?? '');
					if (in_array($text, array_column($sample, 1), true)) $text = '';
					if ($path === 'faq') {
						if ($title === '' || $text === '') continue;
					} elseif (in_array($title, array_column($sample, 0), true)) {
						$title = '';
					}
					if ($title !== '' || $text !== '') $clean[$index] = array($title, $text);
				}
				if ($clean !== $current) $claims[$path] = $clean;
				continue;
			}
			// A sibling or ancestor edit is not confirmation of this individual claim.
			if (array_key_exists($path, $saved)) continue;
			if ($sample !== null && $current === $sample && $current !== $fallback) $claims[$path] = $fallback;
		}
		return $claims;
	}

	public static function bind(array $site): array {
		foreach (self::unconfigured_claims($site, TT_Store::look() ?? array()) as $path => $fallback) {
			$target =& $site;
			foreach (explode('.', $path) as $key) $target =& $target[$key];
			$target = $fallback;
			unset($target);
		}
		$site['biz']['hours'] = self::hours();
		$site['biz']['zones'] = implode(', ', array_column(self::delivery_zones(), 'outward_code'));
		// Editorial subpages do not display the home review carousel or social feed.
		$home = TT_Routes::view() === 'home';
		$site['home']['reviews'] = $home && !TT_Routes::public_shell() ? self::reviews() : array();
		$site['home']['reels'] = $home ? TT_Core_Content::reels($site['home']) : array();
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
