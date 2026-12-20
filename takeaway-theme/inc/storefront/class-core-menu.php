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
		self::$catalogue = array('paused' => ($status['is_paused'] ?? true) !== false || $menu['branch']['is_paused'], 'items' => $dishes);
		return self::$catalogue;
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

	public static function bind(array $site): array {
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
		return $site;
	}
}
