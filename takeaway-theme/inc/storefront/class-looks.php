<?php
/**
 * The approved preset recipes (assets/looks/{key}.json).
 * Shared interface strings live in assets/looks/ui.json and are merged into every look's `ui`.
 */

defined('ABSPATH') || exit;

final class TT_Looks {
	/** @var array<string, array>|null */
	private static $all = null;

	public static function dir(): string {
		return defined('TT_LOOKS_DIR') ? TT_LOOKS_DIR : trailingslashit(get_template_directory()) . 'assets/looks/';
	}

	/** Strongest designs first, everywhere presets are listed. Anything not named here follows in label order. */
	const ORDER = array('ecuador', 'taqueria', 'chaat', 'donut', 'hotdog', 'sandwich', 'bakery', 'subs', 'icecream', 'noodle', 'pies', 'bubble', 'hot-fold', 'chippy', 'burger', 'parlour', 'pizza', 'neon', 'korean', 'chicken', 'pub', 'curry', 'crispy-wok');

	/** @return array<string, array> keyed by look key, in ORDER. */
	public static function all(): array {
		if (self::$all === null) {
			self::$all = array();
			foreach ((array) glob(self::dir() . '*.json') as $file) {
				$key = basename((string) $file, '.json');
				$look = self::get($key);
				if ($look && $key !== 'chinese') {
					self::$all[$key] = $look;
				}
			}
			uasort(self::$all, static function ($a, $b) {
				$at = static function ($look) { $n = array_search($look['key'], self::ORDER, true); return $n === false ? 99 : $n; };
				return $at($a) <=> $at($b) ?: strcmp((string) $a['label'], (string) $b['label']);
			});
		}
		return self::$all;
	}

	public static function get(string $key): ?array {
		static $cache = array();
		if (!preg_match('/^[a-z0-9-]+$/', $key) || in_array($key, array('roles-fixtures', 'ui', 'glyphs'), true)) {
			return null;
		}
		if (!array_key_exists($key, $cache)) {
			$file = self::dir() . ($key === 'foundation' ? 'foundation/base' : $key) . '.json';
			$look = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
			if (!is_array($look) || ($look['key'] ?? '') !== $key || !isset($look['site'], $look['brand'])) {
				$look = null;
			} else {
				$look['ui'] = array_merge(self::shared_ui(), (array) ($look['ui'] ?? array()));
			}
			$cache[$key] = $look;
		}
		return $cache[$key];
	}

	private static function shared_ui(): array {
		static $ui = null;
		if ($ui === null) {
			$file = self::dir() . 'ui.json';
			$ui = is_readable($file) ? (array) json_decode((string) file_get_contents($file), true) : array();
		}
		return $ui;
	}
}
