<?php
/**
 * The storefront record: which look is on, and only what the owner changed.
 *
 * Option `ttos_storefront` = {look:'', site:{path:value}, ui:{key:value}, brand:{key:value}, show:{key:bool}}.
 * Read order: look defaults, then saved edits, then Takeaway OS business details (a non-empty
 * Takeaway OS value always wins). Edits to those details are written to Takeaway OS, so there is
 * one source for the address, phone, hours, ratings and socials.
 */

defined('ABSPATH') || exit;

final class TT_Store {
	const OPTION = 'ttos_storefront';
	const MAX_LIST = 60;

	/** site path => [Takeaway OS section, key]. */
	const OVERLAY = array(
		'biz.street'           => array('business_info', 'address_1'),
		'biz.town'             => array('business_info', 'town'),
		'biz.postcode'         => array('business_info', 'postcode'),
		'biz.phone'            => array('business_info', 'phone'),
		'biz.email'            => array('business_info', 'email'),
		'biz.hygiene'          => array('business_info', 'hygiene_rating'),
		'biz.google.rating'    => array('business_info', 'google_rating'),
		'biz.google.count'     => array('business_info', 'google_review_count'),
		'biz.ta.rating'        => array('business_info', 'tripadvisor_rating'),
		'biz.ta.count'         => array('business_info', 'tripadvisor_review_count'),
		'biz.tripadvisor'      => array('business_info', 'tripadvisor_url'),
		'biz.social.instagram' => array('social_links', 'instagram'),
		'biz.social.facebook'  => array('social_links', 'facebook'),
		'biz.social.tiktok'    => array('social_links', 'tiktok'),
		'biz.map.lat'          => array('contact_map', 'lat'),
		'biz.map.lng'          => array('contact_map', 'lng'),
		'biz.company.no'       => array('business_info', 'company_number'),
		'biz.company.vat'      => array('business_info', 'vat_number'),
	);

	const DAYS = array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');

	/** @var array|null */
	private static $site = null;

	public static function flush(): void {
		self::$site = null;
	}

	/** Saved record, normalised. */
	public static function data(): array {
		$d = get_option(self::OPTION, array());
		$d = is_array($d) ? $d : array();
		$out = array('look' => is_string($d['look'] ?? null) ? $d['look'] : '');
		foreach (array('site', 'ui', 'brand', 'show') as $part) {
			$out[$part] = isset($d[$part]) && is_array($d[$part]) ? $d[$part] : array();
		}
		return $out;
	}

	/** The active look. Admins can preview another look with ?tt_look={key}; that is never saved. */
	public static function look(): ?array {
		if (isset($_GET['tt_look']) && current_user_can('manage_options')) {
			return TT_Looks::get(sanitize_key(wp_unslash((string) $_GET['tt_look'])));
		}
		$key = self::data()['look'];
		return $key !== '' ? TT_Looks::get($key) : null;
	}

	public static function site(): array {
		if (self::$site !== null) {
			return self::$site;
		}
		$look = self::look();
		if (!$look) {
			return self::$site = array();
		}
		$site = $look['site'];
		$edits = self::data()['site'];
		uksort($edits, static function ($a, $b) {
			return substr_count($a, '.') <=> substr_count($b, '.') ?: strcmp($a, $b);
		});
		foreach ($edits as $path => $value) {
			self::put($site, (string) $path, $value);
		}
		foreach (self::overlay() as $path => $value) {
			self::put($site, $path, $value);
		}
		return self::$site = $site;
	}

	public static function ui(string $key): string {
		$look = self::look();
		if (!$look) {
			return '';
		}
		$edits = self::data()['ui'];
		$v = $edits[$key] ?? ($look['ui'][$key] ?? '');
		return is_string($v) ? $v : '';
	}

	/** @return array{name:string,logo:mixed,brand:string,pop:string,mood:string,font:string,overrides:array} */
	public static function brand(): array {
		$look = self::look();
		if (!$look) {
			return array();
		}
		$edits = self::data()['brand'];
		$b = array_merge(array('name' => '', 'logo' => null, 'brand' => '', 'pop' => '', 'mood' => 'light', 'font' => 'bricolage'), $look['brand']);
		$b['overrides'] = array();
		foreach ($edits as $k => $v) {
			if (strpos((string) $k, 'overrides.') === 0) {
				$b['overrides'][substr((string) $k, 10)] = $v;
			} else {
				$b[$k] = $v;
			}
		}
		$name = self::ttos_name();
		if ($name !== '') {
			$b['name'] = $name;
		}
		return $b;
	}

	public static function shown(string $key): bool {
		$look = self::look();
		if (!$look || !array_key_exists($key, TT_Schema::SECTIONS)) {
			return false;
		}
		$show = self::data()['show'];
		if (array_key_exists($key, $show)) {
			return (bool) $show[$key];
		}
		return TT_Schema::section_default(self::site(), TT_Schema::SECTIONS[$key]);
	}

	public static function value(string $path) {
		if (strpos($path, 'show.') === 0) {
			return self::shown($path);
		}
		if (strpos($path, 'brand.overrides.') === 0) {
			return self::brand()['overrides'][substr($path, 16)] ?? '';
		}
		if (strpos($path, 'brand.') === 0) {
			return self::brand()[substr($path, 6)] ?? null;
		}
		if (strpos($path, 'ui.') === 0) {
			return self::ui(substr($path, 3));
		}
		return TT_Schema::dig(self::site(), $path);
	}

	/** @return true|WP_Error */
	public static function set(string $path, $value) {
		$look = self::look();
		if (!$look) {
			return new WP_Error('tt_no_look', 'Choose a look first.');
		}
		$fields = TT_Schema::fields($look['key']);
		$key = TT_Schema::key_for($path);
		$field = $fields[$key] ?? null;
		if (!$field || !self::indexes_ok($path)) {
			return new WP_Error('tt_unknown_field', sprintf('There is no editable field called %s.', $path));
		}
		$can_edit = $field['cap'] === TT_Schema::CAP ? TT_Schema::can_edit() : current_user_can($field['cap']);
		if (!$can_edit) {
			return new WP_Error('tt_forbidden', 'You do not have permission to change the storefront.');
		}
		$clean = self::clean($key, $field, $value, $fields);
		if (is_wp_error($clean)) {
			return $clean;
		}

		$d = self::data();
		$head = explode('.', $path)[0];
		if ($head === 'brand') {
			$sub = substr($path, 6);
			if ($sub === 'name' && class_exists('TTOS_Site_Content')) {
				self::ttos_write('business_info', 'business_name', $clean);
			}
			$d['brand'][$sub] = $clean;
		} elseif ($head === 'show') {
			$d['show'][$path] = $clean;
		} elseif ($head === 'ui') {
			$d['ui'][substr($path, 3)] = $clean;
		} elseif (isset(self::OVERLAY[$path]) && class_exists('TTOS_Site_Content')) {
			list($section, $k) = self::OVERLAY[$path];
			self::ttos_write($section, $k, is_float($clean) ? (string) $clean : $clean);
			if ($path === 'biz.street') {
				self::ttos_write('business_info', 'address_2', '');
			}
			unset($d['site'][$path]);
		} elseif ($path === 'biz.hours' && class_exists('TTOS_Site_Content')) {
			self::write_hours($clean);
			unset($d['site'][$path]);
		} else {
			foreach (array_keys($d['site']) as $p) {
				if (strpos((string) $p, $path . '.') === 0) {
					unset($d['site'][$p]); // A whole new value replaces edits inside it.
				}
			}
			$d['site'][$path] = $clean;
		}
		update_option(self::OPTION, $d, true);
		self::flush();
		if (in_array($path, array('brand.brand', 'brand.pop', 'brand.font'), true)) {
			self::sync_branding();
		}
		return true;
	}

	/** Switch look. Admins only. Owner edits whose paths still exist are kept. */
	public static function apply_look(string $key): bool {
		if (!current_user_can('manage_options') || !TT_Looks::get($key)) {
			return false;
		}
		$fields = TT_Schema::fields($key);
		$d = self::data();
		$d['look'] = $key;
		foreach (array('site' => '', 'ui' => 'ui.', 'brand' => 'brand.') as $part => $prefix) {
			foreach (array_keys($d[$part]) as $p) {
				if (!isset($fields[TT_Schema::key_for($prefix . $p)])) {
					unset($d[$part][$p]);
				}
			}
		}
		$d['show'] = array_intersect_key($d['show'], TT_Schema::SECTIONS);
		update_option(self::OPTION, $d, true);
		self::flush();
		self::sync_branding();
		return true;
	}

	/* ---------- Internals ---------- */

	private static function sync_branding(): void {
		if (!class_exists('TTOS_Settings') || isset($_GET['tt_look'])) {
			return;
		}
		$b = self::brand();
		if (!$b) {
			return;
		}
		$font = TT_Brand_Roles::FONTS[$b['font']] ?? TT_Brand_Roles::FONTS['bricolage'];
		TTOS_Settings::update_section('branding', array_merge((array) TTOS_Settings::get('branding'), array(
			'primary'      => $b['brand'],
			'accent'       => $b['pop'],
			'font_heading' => $font['css'],
		)));
	}

	private static function indexes_ok(string $path): bool {
		foreach (explode('.', $path) as $seg) {
			if (ctype_digit($seg) && (int) $seg >= self::MAX_LIST) {
				return false;
			}
		}
		return true;
	}

	/** @return mixed|WP_Error */
	private static function clean(string $key, array $field, $value, array $fields) {
		$bad = new WP_Error('tt_bad_value', sprintf('That is not a valid value for %s.', $field['label']));
		switch ($field['type']) {
			case 'text':
			case 'textarea':
				if (!is_string($value) && !is_int($value) && !is_float($value)) {
					return $bad;
				}
				return $field['type'] === 'text' ? sanitize_text_field((string) $value) : sanitize_textarea_field((string) $value);
			case 'number':
				return is_numeric($value) ? (float) $value : $bad;
			case 'toggle':
				if (is_bool($value)) {
					return $value;
				}
				if (in_array($value, array(0, 1, '0', '1'), true)) {
					return (bool) (int) $value;
				}
				if (is_string($value) && in_array(strtolower(trim($value)), array('true', 'false'), true)) {
					return strtolower(trim($value)) === 'true';
				}
				return $bad;
			case 'colour':
				if ($value === '' && strpos($key, 'brand.overrides.') === 0) {
					return '';
				}
				$hex = is_string($value) ? sanitize_hex_color(trim($value)) : null;
				return $hex ? strtolower($hex) : $bad;
			case 'choice':
				return is_string($value) && in_array($value, $field['options'] ?? array(), true) ? $value : $bad;
			case 'image':
				return self::clean_image($value) ?? $bad;
			case 'list':
				if (!is_array($value) || count($value) > self::MAX_LIST) {
					return $bad;
				}
				$out = array();
				foreach (array_values($value) as $item) {
					$c = self::clean_item($key . '.*', $item, $fields);
					if (is_wp_error($c)) {
						return $c;
					}
					$out[] = $c;
				}
				return $out;
		}
		return $bad;
	}

	/** Clean one list item against the fields under `$key` (home.reels.*). */
	private static function clean_item(string $key, $item, array $fields) {
		if (isset($fields[$key])) {
			return self::clean($key, $fields[$key], $item, $fields);
		}
		if (!is_array($item)) {
			return new WP_Error('tt_bad_value', 'That list item is not valid.');
		}
		$out = array();
		foreach ($item as $k => $v) {
			$sub = $key . '.' . (ctype_digit((string) $k) ? '*' : $k);
			if (!isset($fields[$sub]) && !self::has_children($fields, $sub)) {
				return new WP_Error('tt_unknown_field', sprintf('There is no editable field called %s.', $sub));
			}
			$c = self::clean_item($sub, $v, $fields);
			if (is_wp_error($c)) {
				return $c;
			}
			$out[$k] = $c;
		}
		return $out;
	}

	private static function has_children(array $fields, string $key): bool {
		foreach (array_keys($fields) as $f) {
			if (strpos($f, $key . '.') === 0) {
				return true;
			}
		}
		return false;
	}

	/** An attachment ID, a URL on this site, or one of the theme's bundled look images. */
	private static function clean_image($value) {
		if (is_int($value) || (is_string($value) && ctype_digit($value))) {
			return (int) $value > 0 ? (int) $value : null;
		}
		if (!is_string($value)) {
			return null;
		}
		$value = trim($value);
		if ($value === '') {
			return '';
		}
		if (preg_match('#^https?://#i', $value)) {
			$host = wp_parse_url($value, PHP_URL_HOST);
			$own = wp_parse_url(home_url('/'), PHP_URL_HOST);
			return $host && $own && strtolower((string) $host) === strtolower((string) $own) ? esc_url_raw($value) : null;
		}
		if (preg_match('/^([a-z0-9-]+)(\.(webp|jpe?g|png|svg))?(\?v=\d+)?$/', $value, $m)) {
			$dir = TT_Looks::dir() . 'img/';
			$names = !empty($m[2]) ? array($m[1] . $m[2]) : array($m[1] . '.webp', $m[1] . '.jpg', $m[1] . '-cut.webp');
			foreach ($names as $n) {
				if (is_file($dir . $n)) {
					return $value;
				}
			}
		}
		return null;
	}

	/** Takeaway OS values that win over the look and over saved edits. */
	private static function overlay(): array {
		if (!class_exists('TTOS_Site_Content')) {
			return array();
		}
		$out = array();
		$sections = array();
		foreach (self::OVERLAY as $path => $src) {
			list($section, $k) = $src;
			$sections[$section] = $sections[$section] ?? (array) TTOS_Site_Content::get($section);
			$v = $sections[$section][$k] ?? '';
			if (!is_scalar($v) || trim((string) $v) === '') {
				continue;
			}
			$v = trim((string) $v);
			if ($path === 'biz.street' && trim((string) ($sections[$section]['address_2'] ?? '')) !== '') {
				$v .= ', ' . trim((string) $sections[$section]['address_2']);
			}
			$out[$path] = in_array($path, array('biz.map.lat', 'biz.map.lng'), true) ? (float) $v : $v;
		}
		$hours = self::ttos_hours();
		if ($hours) {
			$out['biz.hours'] = $hours;
		}
		return $out;
	}

	/** Opening times from Takeaway OS as [[Day, open, close]], or [] when none are set. */
	private static function ttos_hours(): array {
		$days = (array) (TTOS_Site_Content::get('opening_times')['days'] ?? array());
		$rows = array();
		$any = false;
		foreach (self::DAYS as $day) {
			$r = (array) ($days[$day] ?? array());
			$closed = !empty($r['closed']) && $r['closed'] !== '0';
			$open = $closed ? '' : (string) ($r['open'] ?? '');
			$close = $closed ? '' : (string) ($r['close'] ?? '');
			$any = $any || $open !== '';
			$rows[] = array(ucfirst($day), $open, $close);
		}
		return $any ? $rows : array();
	}

	private static function write_hours(array $rows): void {
		$c = (array) TTOS_Site_Content::get('opening_times');
		foreach (self::DAYS as $i => $day) {
			$r = $rows[$i] ?? array('', '', '');
			$open = (string) ($r[1] ?? '');
			$close = (string) ($r[2] ?? '');
			$c['days'][$day] = array_merge((array) ($c['days'][$day] ?? array()), array(
				'closed' => $open === '' ? '1' : '0',
				'open'   => $open,
				'close'  => $close,
			));
		}
		TTOS_Site_Content::update_section('opening_times', $c);
	}

	private static function ttos_name(): string {
		if (class_exists('TTOS_Site_Content')) {
			$info = (array) TTOS_Site_Content::get('business_info');
			foreach (array('trading_name', 'business_name') as $k) {
				if (trim((string) ($info[$k] ?? '')) !== '') {
					return trim((string) $info[$k]);
				}
			}
		}
		// Not ttos_settings.business.restaurant_name: Takeaway OS saves it as the site title by default.
		return '';
	}

	private static function ttos_write(string $section, string $key, $value): void {
		TTOS_Site_Content::update_section($section, array_merge((array) TTOS_Site_Content::get($section), array($key => $value)));
	}

	private static function put(array &$data, string $path, $value): void {
		$cur = &$data;
		foreach (explode('.', $path) as $seg) {
			if (!is_array($cur)) {
				$cur = array();
			}
			if (ctype_digit($seg)) {
				$seg = (int) $seg;
			}
			if (!array_key_exists($seg, $cur)) {
				$cur[$seg] = array();
			}
			$cur = &$cur[$seg];
		}
		$cur = $value;
	}
}
