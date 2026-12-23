<?php
/**
 * The storefront record: which look is on, and only what the owner changed.
 *
 * Option `ttos_storefront` = {look:'', site:{path:value}, ui:{key:value}, brand:{key:value}, show:{key:bool}, order:{page:[keys]}}.
 * Read order: look defaults, then saved edits, then Takeaway OS business details (a non-empty
 * Takeaway OS value always wins). Edits to those details are written to Takeaway OS, so there is
 * one source for the address, phone, hours, ratings and socials.
 *
 * Owner edits from the storefront editor are drafts in the Takeaway OS drafts engine (external
 * section `storefront`), shared with the Manager. A draft shows only while a manager previews.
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

	/** Edit parts kept in the record and in drafts (everything except the look). */
	const PARTS = array('site', 'ui', 'brand', 'show', 'order');
	/** Overlay sections the Manager also edits as drafts. Other overlay paths are edited elsewhere. */
	const DRAFT_SECTIONS = array('business_info', 'social_links');
	const DRAFT_KEY = 'storefront';

	const DAYS = array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');

	/** @var array|null */
	private static $site = null;

	public static function flush(): void {
		self::$site = null;
	}

	/** Published record, normalised. */
	public static function published(): array {
		$d = get_option(self::OPTION, array());
		$d = is_array($d) ? $d : array();
		return array('look' => is_string($d['look'] ?? null) ? $d['look'] : '') + self::parts($d);
	}

	/** The record pages render: the published one, or the draft while a manager previews. */
	public static function data(): array {
		$d = self::published();
		if (self::previewing()) {
			$draft = TTOS_Content_Drafts::draft_values(self::DRAFT_KEY);
			if (is_array($draft)) {
				$d = array('look' => $d['look']) + self::parts($draft);
			}
		}
		return class_exists('TT_Core_Content') ? TT_Core_Content::preview_record($d) : $d;
	}

	/** Edit parts the editor works on: the draft, else the published edits. */
	public static function draft_parts(): array {
		$draft = class_exists('TTOS_Content_Drafts') ? TTOS_Content_Drafts::draft_values(self::DRAFT_KEY) : null;
		return self::parts(is_array($draft) ? $draft : self::published());
	}

	/** A shared draft can include another editor's unfinished layout work. */
	public static function setup_pending(): bool {
		$live = self::parts(self::published());
		foreach (self::draft_parts() as $part => $values) {
			foreach (array_unique(array_merge(array_keys($live[$part]), array_keys($values))) as $key) {
				if (array_key_exists($key, $values) && array_key_exists($key, $live[$part]) && $values[$key] === $live[$part][$key]) {
					continue;
				}
				$path = $part === 'site' ? $key : $part . '.' . $key;
				if (!TT_Schema::content_path($path)) {
					return true;
				}
			}
		}
		return false;
	}

	private static function parts(array $d): array {
		$out = array();
		foreach (self::PARTS as $part) {
			$out[$part] = isset($d[$part]) && is_array($d[$part]) ? $d[$part] : array();
		}
		return $out;
	}

	private static function previewing(): bool {
		return class_exists('TTOS_Content_Drafts') && TTOS_Content_Drafts::previewing();
	}

	/** Keys of a page's movable sections in saved order; unknown keys dropped, new ones appended. */
	public static function order(string $page, array $default): array {
		$saved = self::data()['order'][$page] ?? array();
		$saved = is_array($saved) ? array_values(array_intersect(array_map('strval', $saved), $default)) : array();
		return array_values(array_unique(array_merge($saved, $default)));
	}

	/** The active look. Admins can preview another look with ?tt_look={key}; that is never saved. */
	public static function look(): ?array {
		if (is_string($_GET['tt_look'] ?? null) && current_user_can('manage_options')) {
			$look = TT_Looks::get(sanitize_key(wp_unslash($_GET['tt_look'])));
			// &tt_hero={style} tries another opening on that preset. Never saved.
			$hero = is_string($_GET['tt_hero'] ?? null) ? sanitize_key(wp_unslash($_GET['tt_hero'])) : '';
			if ($look && isset(TT_Layouts::HERO_VIEWS[$hero])) {
				$look['heroStyle'] = $look['site']['home']['heroStyle'] = $hero;
			}
			return $look;
		}
		$key = self::data()['look'];
		if ($key !== '') {
			$recipe = (array) get_option('tt_client_recipe', array());
			return ($recipe['key'] ?? '') === $key ? $recipe : TT_Looks::get($key);
		}
		if (!self::master_preview_host()) {
			return null;
		}
		return TT_Looks::get(self::master_preview_key());
	}

	/** Fictional catalogue data is limited to Inkfire's private design review. */
	public static function reviewing_recipe(): bool {
		if (!self::master_preview_host() || !current_user_can('manage_options') || self::published()['look'] !== '') {
			return false;
		}
		$look = self::look();
		return !empty($look['recipeVersion']);
	}

	public static function master_preview_host(): bool {
		$host = TT_Site_Guard::home_host();
		return in_array($host, TT_Site_Guard::masters(), true)
			&& TT_Site_Guard::site_host() === $host && TT_Site_Guard::request_host() === $host;
	}

	public static function master_preview_key(): string {
		if (current_user_can('manage_options')) {
			$key = get_user_meta(get_current_user_id(), 'tt_master_preview_look', true);
			if (is_string($key) && TT_Looks::get($key)) {
				return $key;
			}
		}
		$default = get_option('tt_master_preview_look', '');
		return is_string($default) ? $default : '';
	}

	public static function site(): array {
		if (self::$site !== null) {
			return self::$site;
		}
		$look = self::look();
		if (!$look) {
			return self::$site = array();
		}
		return self::$site = self::site_from($look, self::data()['site']);
	}

	private static function site_from(array $look, array $edits): array {
		$site = $look['site'];
		// A private design review must not inherit the master's published banner or opening.
		if (self::reviewing_recipe()) {
			foreach (array_keys($edits) as $key) {
				if (preg_match('/^(promo|home)(\.|$)/', $key)) unset($edits[$key]);
			}
		}
		uksort($edits, static function ($a, $b) {
			return substr_count($a, '.') <=> substr_count($b, '.') ?: strcmp($a, $b);
		});
		foreach ($edits as $path => $value) {
			self::put($site, (string) $path, $value);
		}
		foreach (self::reviewing_recipe() ? array() : self::overlay() as $path => $value) {
			self::put($site, $path, $value);
		}
		return $site;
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
		return self::brand_from(self::data()['brand']);
	}

	/** Brand with the given brand edits over the look defaults (the editor uses draft edits). */
	public static function brand_from(array $edits): array {
		$look = self::look();
		if (!$look) {
			return array();
		}
		$b = array_merge(array('name' => '', 'logo' => null, 'brand' => '', 'pop' => '', 'mood' => 'light', 'font' => 'bricolage', 'button' => 'pill'), $look['brand']);
		$b['overrides'] = (array) ($b['overrides'] ?? array());
		foreach ($edits as $k => $v) {
			if (in_array($k, array('brand', 'pop'), true) && $v !== $b[$k]) {
				unset($b['posterColours'], $b['heroArtwork'], $b['overrides']['--hero-bg'], $b['overrides']['--on-hero'], $b['overrides']['--hero-pop-text']);
			}
			if (strpos((string) $k, 'overrides.') === 0) {
				$b['overrides'][substr((string) $k, 10)] = $v;
			} else {
				$b[$k] = $v;
			}
		}
		$b['font'] = TT_Brand_Roles::available_font($b['font']);
		$name = self::reviewing_recipe() ? '' : self::ttos_name();
		if ($name !== '') {
			$b['name'] = $name;
		}
		return $b;
	}

	public static function shown(string $key): bool {
		$look = self::look();
		return $look && self::section_visible($key, $look, self::data()['show'], self::site());
	}

	public static function draft_visibility(array $look, array $parts): array {
		$site = self::site_from($look, $parts['site']);
		$visibility = array();
		foreach (array_keys(TT_Schema::SECTIONS) as $key) {
			$visibility[$key] = self::section_visible($key, $look, $parts['show'], $site);
		}
		return $visibility;
	}

	private static function section_visible(string $key, array $look, array $show, array $site): bool {
		if (!array_key_exists($key, TT_Schema::SECTIONS)) {
			return false;
		}
		if (array_key_exists($key, $show)) {
			return (bool) $show[$key];
		}
		if (in_array($key, array('show.about.history', 'show.about.values'), true) && ($site['about']['layout'] ?? '') === 'short-story') {
			return false;
		}
		if ($key === 'show.home.reels' && !isset($look['show'][$key]) && self::reviewing_recipe()) {
			return true;
		}
		return (bool) ($look['show'][$key] ?? TT_Schema::section_default($site, TT_Schema::SECTIONS[$key]));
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

	/**
	 * Change one field. With $draft the change goes to the shared drafts (the storefront draft,
	 * or the Business details / Social links draft for overlay paths) instead of the live site.
	 *
	 * @return true|WP_Error
	 */
	public static function set(string $path, $value, bool $draft = false) {
		$look = self::look();
		if (!$look) {
			return new WP_Error('tt_no_look', 'Choose a look first.');
		}
		if (!TT_Schema::can_design() && !TT_Schema::content_path($path)) {
			return new WP_Error('tt_forbidden', 'Only Inkfire can change storefront setup.');
		}
		if (in_array($path, array('order.home', 'order.about'), true)) {
			return self::set_order(substr($path, 6), $value, $draft);
		}
		if ($draft && ($path === 'biz.hours' || (isset(self::OVERLAY[$path]) && !in_array(self::OVERLAY[$path][0], self::DRAFT_SECTIONS, true)))) {
			return new WP_Error('tt_edit_elsewhere', 'Opening times and the map pin are changed in the Takeaway Manager.');
		}
		if ($draft && !class_exists('TTOS_Content_Drafts')) {
			return new WP_Error('tt_no_drafts', 'Takeaway OS is needed to save drafts.');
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

		if ($draft) {
			return self::set_draft($path, $clean);
		}
		$d = self::published();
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

	/** @return true|WP_Error */
	private static function set_draft(string $path, $clean) {
		$parts = self::draft_parts();
		$head = explode('.', $path)[0];
		if ($head === 'brand') {
			$sub = substr($path, 6);
			if ($sub === 'name') {
				$r = TTOS_Content_Drafts::save_draft_values('business_info', array('business_name' => $clean));
				if (is_wp_error($r)) {
					return $r;
				}
			}
			$parts['brand'][$sub] = $clean;
		} elseif ($head === 'show') {
			$parts['show'][$path] = $clean;
		} elseif ($head === 'ui') {
			$parts['ui'][substr($path, 3)] = $clean;
		} elseif (isset(self::OVERLAY[$path])) {
			list($section, $k) = self::OVERLAY[$path];
			$values = array($k => is_float($clean) ? (string) $clean : $clean);
			if ($path === 'biz.street') {
				$values['address_2'] = '';
			}
			return TTOS_Content_Drafts::save_draft_values($section, $values);
		} else {
			foreach (array_keys($parts['site']) as $p) {
				if (strpos((string) $p, $path . '.') === 0) {
					unset($parts['site'][$p]);
				}
			}
			$parts['site'][$path] = $clean;
		}
		return self::save_draft($parts);
	}

	/** @return true|WP_Error */
	private static function set_order(string $page, $keys, bool $draft) {
		if (!TT_Schema::can_edit()) {
			return new WP_Error('tt_forbidden', 'You do not have permission to change the storefront.');
		}
		if (!is_array($keys)) {
			return new WP_Error('tt_bad_value', 'That is not a valid section order.');
		}
		$allowed = $page === 'about' ? TT_Layouts::about_order('') : TT_Schema::HOME_SECTIONS;
		$clean = array_values(array_unique(array_intersect(array_map('strval', $keys), $allowed)));
		if ($draft) {
			$parts = self::draft_parts();
			$parts['order'][$page] = $clean;
			return self::save_draft($parts);
		}
		$d = self::published();
		$d['order'][$page] = $clean;
		update_option(self::OPTION, $d, true);
		self::flush();
		return true;
	}

	/** @return true|WP_Error */
	private static function save_draft(array $parts) {
		$r = TTOS_Content_Drafts::save_draft_values(self::DRAFT_KEY, $parts);
		self::flush();
		return $r;
	}

	/* ---------- Shared drafts engine (Takeaway OS) ---------- */

	/** The saved client look or the public foundation on the Inkfire master. */
	public static function draft_look_key(): string {
		$key = self::published()['look'];
		if ($key === '' && self::master_preview_host() && get_option('tt_master_preview_look', '') === 'foundation') {
			return 'foundation';
		}
		return $key;
	}

	/** Filter callback for ttos_content_external_sections. */
	public static function external_section($sections) {
		$sections = is_array($sections) ? $sections : array();
		$key = self::draft_look_key();
		if ($key === '' || !TT_Looks::get($key)) {
			return $sections;
		}
		$sections[self::DRAFT_KEY] = array(
			'label'      => 'Storefront',
			'can_manage' => array('TT_Schema', 'can_design'),
			'read'       => static function () { return self::parts(self::published()); },
			'write'      => array(__CLASS__, 'publish_parts'),
			'sanitize'   => array(__CLASS__, 'sanitize_parts'),
			'editor_url' => TT_Editor_API::edit_url(home_url('/'), TT_Schema::can_design()),
			'replaces'   => self::published()['look'] !== '' ? array('homepage', 'banner', 'footer') : array(),
		);
		// Only the typed shop endpoint can stage a schedule. Never restore overrides or pauses via Manager.
		$sections['opening_times'] = array(
			'label' => 'Weekly opening hours',
			'can_manage' => '__return_false',
			'read' => static function () { return array('days' => TTOS_Site_Content::get('opening_times', 'days', array())); },
			'sanitize' => array('TT_Editor_API', 'validate_hours'),
			'write' => static function (array $draft) {
				$current = TTOS_Site_Content::get('opening_times');
				$current['days'] = $draft['days'];
				TTOS_Site_Content::update_section('opening_times', $current);
			},
			'editor_url' => TT_Editor_API::edit_url(home_url('/')) . '#shop-details',
		);
		return $sections;
	}

	/** Publish edit parts: keep the look, save, then sync branding to Takeaway OS. */
	public static function publish_parts(array $parts): void {
		$d = array('look' => self::published()['look']) + self::parts($parts);
		update_option(self::OPTION, $d, true);
		self::flush();
		if ($d['look'] !== '') {
			self::sync_branding();
		}
	}

	/**
	 * Clean whole edit parts with the same rules as set(). Refuses unknown paths and bad values.
	 *
	 * @return array|WP_Error
	 */
	public static function sanitize_parts(array $parts) {
		$key = self::draft_look_key();
		if ($key === '' || !TT_Looks::get($key)) {
			return new WP_Error('tt_no_look', 'Choose a look first.');
		}
		$fields = TT_Schema::fields($key);
		$parts = self::parts($parts);
		$out = self::parts(array());
		foreach (array('site' => '', 'ui' => 'ui.', 'brand' => 'brand.') as $part => $prefix) {
			foreach ($parts[$part] as $p => $value) {
				$path = $prefix . $p;
				$field = $fields[TT_Schema::key_for($path)] ?? null;
				if (!$field || !self::indexes_ok($path)) {
					return new WP_Error('tt_unknown_field', sprintf('There is no editable field called %s.', $path));
				}
				$clean = self::clean(TT_Schema::key_for($path), $field, $value, $fields);
				if (is_wp_error($clean)) {
					return $clean;
				}
				$out[$part][(string) $p] = $clean;
			}
		}
		foreach ($parts['show'] as $p => $value) {
			if (!array_key_exists((string) $p, TT_Schema::SECTIONS)) {
				return new WP_Error('tt_unknown_field', sprintf('There is no section called %s.', $p));
			}
			$out['show'][(string) $p] = (bool) $value;
		}
		foreach ($parts['order'] as $page => $keys) {
			if (!in_array($page, array('home', 'about'), true) || !is_array($keys)) {
				return new WP_Error('tt_bad_value', 'That is not a valid section order.');
			}
			$allowed = $page === 'about' ? TT_Layouts::about_order('') : TT_Schema::HOME_SECTIONS;
			$out['order'][$page] = array_values(array_unique(array_intersect(array_map('strval', $keys), $allowed)));
		}
		return $out;
	}

	/** Switch look. Admins only. Owner edits whose paths still exist are kept. */
	public static function apply_look(string $key): bool {
		$pinned = (array) get_option('tt_client_recipe', array());
		if (!current_user_can('manage_options') || !TT_Looks::get($key) || ($pinned && ($pinned['key'] ?? '') !== $key)) {
			return false;
		}
		$fields = TT_Schema::fields($key);
		$d = self::published();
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

	/** Share Launchpad branding edits with the active storefront while keeping the preset defaults. */
	public static function apply_setup_branding(array $branding, array $previous): void {
		$store = self::published();
		if (is_wp_error(TT_Site_Guard::check())) {
			return;
		}

		$brand = $store['brand'];
		$roles = array(
			'primary'      => 'brand',
			'accent'       => 'pop',
			'bg'           => 'overrides.--surface',
			'surface'      => 'overrides.--surface',
			'surface_soft' => 'overrides.--surface-2',
			'text'         => 'overrides.--text',
			'muted'        => 'overrides.--text-2',
		);
		foreach ($roles as $setting => $role) {
			if (isset($branding[$setting]) && $branding[$setting] !== ($previous[$setting] ?? null)) {
				$colour = sanitize_hex_color($branding[$setting]);
				if ($colour) {
					$store['brand'][$role] = $colour;
					if ($setting === 'primary' || $setting === 'accent') {
						$override = $setting === 'primary' ? 'overrides.--accent' : 'overrides.--pop';
						unset($store['brand'][$override]);
					}
				}
			}
		}

		$logo = (int) ($branding['logo_id'] ?? 0);
		if (isset($branding['logo_id']) && $logo !== (int) ($previous['logo_id'] ?? 0)) {
			if ($logo === 0) {
				unset($store['brand']['logo']);
			} elseif (wp_attachment_is_image($logo)) {
				$store['brand']['logo'] = $logo;
			}
		}

		if ($store['brand'] !== $brand) {
			update_option(self::OPTION, $store, true);
			self::flush();
		}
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
		if ($key === 'biz.googleReviewUrl' && $value !== '' && !TT_Core_Content::review_link($value)) return $bad;
		if ($key === 'home.filmCues' && (!is_string($value) || TT_Core_Content::captions($value) === null)) return $bad;
		switch ($field['type']) {
			case 'video':
				if ($value === '') return '';
				if (!is_scalar($value) || !ctype_digit((string) $value) || !function_exists('get_post_mime_type')) return $bad;
				return get_post_type((int) $value) === 'attachment' && get_post_mime_type((int) $value) === 'video/mp4' ? (int) $value : $bad;
			case 'text':
			case 'textarea':
				if (!is_string($value) && !is_int($value) && !is_float($value)) {
					return $bad;
				}
				return $field['type'] === 'text' ? sanitize_text_field((string) $value) : sanitize_textarea_field((string) $value);
			case 'number':
				return is_numeric($value) ? (float) $value : $bad;
			case 'public_id':
				if (!is_string($value)) {
					return $bad;
				}
				$id = trim($value);
				return $id === '' || preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $id) ? $id : $bad;
			case 'url':
				if (!is_string($value)) {
					return $bad;
				}
				$url = trim($value);
				if ($url === '') {
					return '';
				}
				$parts = wp_parse_url($url);
				return ($parts['scheme'] ?? '') === 'https' && !empty($parts['host']) && !isset($parts['user']) && filter_var($url, FILTER_VALIDATE_URL)
					? esc_url_raw($url, array('https')) : $bad;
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
			$id = (int) $value;
			if ($id <= 0 || (function_exists('wp_attachment_is_image') && !wp_attachment_is_image($id))) {
				return null; // Only real images from the media library.
			}
			return $id;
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
