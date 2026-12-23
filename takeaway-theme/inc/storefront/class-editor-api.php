<?php
/**
 * REST API for the storefront editor (tt/v1/storefront/editor).
 *
 * Every write is a draft in the shared Takeaway OS drafts engine: the storefront look edits,
 * plus the Business details and Social links drafts the Manager also edits. Publish, discard
 * and restore act on those together, so the storefront and the Manager never disagree.
 * Cookie-authenticated requests need the wp_rest nonce (WordPress checks it); every route also
 * needs TT_Schema::can_edit() and the site's editable look.
 */

defined('ABSPATH') || exit;

final class TT_Editor_API {
	const NS = 'tt/v1';
	const ROUTE = '/storefront/editor';
	/** Drafts the editor shows and publishes together. */
	const SECTIONS = array('storefront', 'business_info', 'social_links', 'opening_times');
	/** Wide display faces owners may not pick (Sonny, 2026-12-06). */
	const WIDE_FONTS = array('rubikmono');
	const BUTTONS = array('pill', 'rounded', 'square');

	public static function init(): void {
		add_action('rest_api_init', array(__CLASS__, 'routes'));
		add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'), 23);
	}

	/** Edit mode: a manager's draft preview with tt_edit=1. */
	public static function editing(): bool {
		return isset($_GET['tt_edit']) && $_GET['tt_edit'] === '1' && class_exists('TTOS_Content_Drafts') && TTOS_Content_Drafts::previewing() && TT_Schema::can_edit();
	}

	/** A link that opens $url in edit mode: a draft preview with the editor switched on. */
	public static function edit_url(string $url, bool $setup = false): string {
		return add_query_arg(array('tt_builder' => $setup && TT_Schema::can_design() ? 'setup' : 'client', 'ttos_preview' => wp_create_nonce('ttos_preview'), 'tt_edit' => '1'), $url);
	}

	/** The editor loads only for people who can edit, only on storefront pages. */
	public static function enqueue(): void {
		$view = class_exists('TT_Routes') ? TT_Routes::view() : '';
		if ($view === '' || $view === 'footer-layouts' || !self::permission()) {
			return;
		}
		$uri = trailingslashit(get_template_directory_uri());
		$editing = self::editing();
		$setup = $editing && TT_Schema::can_design();
		if ($editing && current_user_can('upload_files')) {
			wp_enqueue_media();
		}
		wp_enqueue_style('tt-storefront-editor', $uri . 'assets/css/storefront-editor.css', array('tt-storefront'), (string) filemtime(get_template_directory() . '/assets/css/storefront-editor.css'));
		wp_enqueue_script('tt-storefront-editor', $uri . 'assets/js/storefront-editor.js', array(), (string) filemtime(get_template_directory() . '/assets/js/storefront-editor.js'), array('in_footer' => true, 'strategy' => 'defer'));
		$nonce = wp_create_nonce('ttos_preview');
		$here = remove_query_arg(array('ttos_preview', 'tt_edit', 'tt_builder'));
		$client = ($_GET['tt_builder'] ?? '') === 'client';
		wp_add_inline_script('tt-storefront-editor', 'window.TT_EDITOR=' . wp_json_encode(array(
			'rest'       => esc_url_raw(rest_url(self::NS . self::ROUTE)),
			'nonce'      => wp_create_nonce('wp_rest'),
			'editing'    => $editing,
			'designer'   => $setup,
			'previewing' => TTOS_Content_Drafts::previewing() && !$editing,
			'editUrl'    => self::edit_url($here, !$client && TTOS_Content_Drafts::previewing()),
			'setupUrl'   => !$editing && TT_Schema::can_design() ? self::edit_url($here, true) : '',
			'deliveryUrl' => current_user_can(TT_Schema::CAP) ? admin_url('admin.php?page=takeaway-os-delivery') : '',
			'hoursUrl'   => current_user_can(TT_Schema::CAP) ? admin_url('admin.php?page=takeaway-os-site-content&tab=opening_times') : '',
			'previewUrl' => add_query_arg(array('ttos_preview' => $nonce, 'tt_builder' => $setup ? 'setup' : 'client'), $here),
			'exitUrl'    => $client && current_user_can('ttos_access') ? admin_url('admin.php?page=takeaway-os#content') : $here,
			'crmUrl'     => current_user_can('ttos_access') && !current_user_can('ttos_modules') ? admin_url('admin.php?page=takeaway-os') : '',
			'canUpload'  => current_user_can('upload_files'),
			'managerUrl' => $setup ? admin_url('admin.php?page=takeaway-os-manager-preview') : '',
			'contactLayouts' => $setup && $view === 'contact' ? TT_Layouts::FIELDS['contact.layout'][1] : array(),
			'contactLocations' => $setup && $view === 'contact' ? (string) TT_Store::value('footer.locations') : '',
			'homeLibrary' => $setup && $view === 'home' ? self::home_library() : null,
			'aboutSections' => $setup && $view === 'about' ? self::about_sections() : array(),
			'footerOptions' => $setup ? array(
				'layouts'       => TT_Layouts::FOOTERS,
				'tone'          => TT_Layouts::choice('footer.tone', (string) TT_Store::value('footer.tone')),
				'locations'     => (string) TT_Store::value('footer.locations'),
				'newsletterUrl' => (string) TT_Store::value('footer.newsletterUrl'),
				'newsletterOn'  => TT_Store::shown('show.footer.newsletter'),
				'orderCta'      => TT_Store::shown('show.footer.orderCta'),
				'senderAccount' => (string) TT_Store::value('footer.senderAccount'),
				'senderForm'    => (string) TT_Store::value('footer.senderForm'),
				'previewUrl'    => TT_Store::master_preview_host() ? home_url('/footer-layouts/') : '',
			) : null,
		)) . ';', 'before');
	}

	public static function routes(): void {
		$perm = array(__CLASS__, 'permission');
		$rev = array('type' => 'string', 'pattern' => '^[0-9a-f]{64}$', 'required' => true);
		register_rest_route(self::NS, self::ROUTE, array(
			'methods' => WP_REST_Server::READABLE, 'permission_callback' => $perm, 'callback' => array(__CLASS__, 'state'),
		));
		$post = static function (string $cb, array $args = array()) use ($perm, $rev) {
			return array('methods' => WP_REST_Server::CREATABLE, 'permission_callback' => $perm, 'callback' => array(__CLASS__, $cb), 'args' => array('revision' => $rev) + $args);
		};
		register_rest_route(self::NS, self::ROUTE . '/field', $post('field', array(
			'path' => array('type' => 'string', 'required' => true, 'maxLength' => 160),
			'value' => array('required' => true),
		)));
		register_rest_route(self::NS, self::ROUTE . '/shop', $post('shop', array(
			'contact' => array('type' => 'object'),
			'days' => array('type' => 'object'),
			'resetHours' => array('type' => 'boolean'),
		)));
		register_rest_route(self::NS, self::ROUTE . '/order', $post('order', array(
			'page' => array('type' => 'string', 'enum' => array('home', 'about'), 'required' => true),
			'keys' => array('type' => 'array', 'required' => true, 'items' => array('type' => 'string')),
		)));
		register_rest_route(self::NS, self::ROUTE . '/publish', $post('publish'));
		register_rest_route(self::NS, self::ROUTE . '/discard', $post('discard'));
		register_rest_route(self::NS, self::ROUTE . '/restore', $post('restore', array(
			'history_id' => array('type' => 'string', 'required' => true, 'maxLength' => 64),
		)));
	}

	public static function permission(): bool {
		if (!TT_Schema::can_edit() || !class_exists('TTOS_Content_Drafts')) {
			return false;
		}
		$look = TT_Store::look();
		return $look !== null && $look['key'] === TT_Store::draft_look_key();
	}

	/** Everything the editor panels need, from the draft view. */
	public static function state(): WP_REST_Response {
		$look = (array) TT_Store::look();
		$parts = TT_Store::draft_parts();
		$brand = TT_Store::brand_from($parts['brand']);
		$designer = TT_Schema::can_design();
		$history = $designer ? TTOS_Content_Drafts::state('storefront') : null;
		$saved = array();
		foreach (self::SECTIONS as $s) {
			$d = is_array($history) && $s === 'storefront' ? $history : TTOS_Content_Drafts::state($s);
			// Manager hides structural draft data from owners. They still need Publish after a copy-only edit.
			if (TTOS_Content_Drafts::draft_values($s) !== null) {
				$saved[$s] = is_wp_error($d) ? '' : $d['draft_saved_at'];
			}
		}
		$show = array();
		foreach (TT_Store::draft_visibility($look, $parts) as $key => $on) {
			$show[] = array(
				'key'   => $key,
				'group' => explode('.', $key)[1],
				'label' => self::show_label($key),
				'on'    => $on,
			);
		}
		$saved_order = isset($parts['order']['home']) && is_array($parts['order']['home']) ? $parts['order']['home'] : array();
		$default_order = TT_Layouts::home_order((string) ($parts['site']['home.composition'] ?? TT_Store::value('home.composition')), TT_Schema::HOME_SECTIONS);
		$order = array_values(array_unique(array_merge(array_intersect($saved_order, $default_order), $default_order)));
		$about_default = TT_Layouts::about_order((string) ($parts['site']['about.layout'] ?? TT_Store::value('about.layout')));
		$about_order = array_values(array_unique(array_merge(array_intersect($parts['order']['about'] ?? array(), $about_default), $about_default)));
		return self::response(array(
			'look'      => array('key' => (string) ($look['key'] ?? ''), 'label' => (string) ($look['label'] ?? '')),
			'brand'     => array(
				'name' => (string) ($brand['name'] ?? ''), 'logo' => $brand['logo'] ?? '', 'brand' => (string) ($brand['brand'] ?? ''),
				'pop' => (string) ($brand['pop'] ?? ''), 'mood' => (string) ($brand['mood'] ?? 'light'), 'font' => (string) ($brand['font'] ?? ''),
				'button' => (string) ($brand['button'] ?? 'pill'),
			),
			'fonts'     => self::fonts(),
			'moods'     => array_map(static function ($k, $m) { return array('key' => $k, 'label' => $m['label']); }, array_keys(TT_Brand_Roles::MOODS), TT_Brand_Roles::MOODS),
			'buttons'   => self::BUTTONS,
			'contrast'  => self::contrast($brand),
			'vars'      => TT_Brand_Roles::vars($brand, (string) ($brand['font'] ?? ''), (array) ($brand['overrides'] ?? array())),
			'show'      => $designer ? $show : array(),
			'order'     => $designer ? $order : array(),
			'aboutOrder' => $designer ? $about_order : array(),
			'labels'    => $designer ? self::section_labels() : array(),
			'revision'  => self::revision(),
			'shop'      => current_user_can(TT_Schema::CAP) ? self::shop_state() : null,
			'draft'     => array('sections' => array_keys($saved), 'setup_pending' => !$designer && TT_Store::setup_pending(), 'has_draft' => (bool) $saved, 'saved_at' => $saved ? max($saved) : ''),
			'history'   => !$designer || is_wp_error($history) ? array() : $history['history'],
			'preview_url' => add_query_arg(array('ttos_preview' => wp_create_nonce('ttos_preview')), home_url('/')),
			'exit_url'  => home_url('/'),
		));
	}

	private const CONTACT = array('address_1', 'address_2', 'town', 'postcode', 'phone', 'email');

	private static function shop_state(): array {
		$info = TTOS_Content_Drafts::draft_values('business_info') ?? TTOS_Site_Content::get('business_info');
		$hours = TTOS_Content_Drafts::draft_values('opening_times');
		$days = $hours['days'] ?? TTOS_Site_Content::get('opening_times', 'days', array());
		$week = array();
		foreach (TT_Store::DAYS as $day) {
			$row = $days[$day] ?? array();
			$week[$day] = array(
				'open' => (string) ($row['open'] ?? ''),
				'close' => (string) ($row['close'] ?? ''),
				'closed' => !empty($row['closed']) || empty($row['open']) || empty($row['close']),
				'custom' => self::custom_day($row),
			);
		}
		return array(
			'contact' => array_intersect_key($info, array_flip(self::CONTACT)),
			'days' => $week,
			'stale' => $hours !== null && !self::hours_current($hours),
			'zones' => class_exists('TTOS_Features') && class_exists('TTOS_Feature_Registry') && TTOS_Feature_Registry::enabled('advanced_zones') ? array_map(static function ($zone) {
				return array('name' => $zone['name'], 'areas' => implode(', ', $zone['prefixes']));
			}, TTOS_Features::delivery_rules()) : array(),
		);
	}

	private static function custom_day(array $row): bool {
		return !empty($row['delivery_open']) || !empty($row['delivery_close']) || !empty($row['collection_open']) || !empty($row['collection_close']);
	}

	private static function hours_current(array $draft): bool {
		return ($draft['_base'] ?? '') === hash('sha256', wp_json_encode(TTOS_Site_Content::get('opening_times', 'days', array())));
	}

	/** Merge only regular day changes. Separate service windows stay in Trading hours. */
	public static function validate_hours(array $changes) {
		$prior = TTOS_Content_Drafts::draft_values('opening_times');
		if ($prior !== null && !self::hours_current($prior)) {
			return new WP_Error('tt_hours', 'The weekly schedule has changed. Reset the hours draft first.');
		}
		$live = TTOS_Site_Content::get('opening_times', 'days', array());
		$days = $prior['days'] ?? $live;
		$time = '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D';
		foreach ($changes as $day => $change) {
			$row = $days[$day] ?? array();
			if (!in_array($day, TT_Store::DAYS, true) || self::custom_day($row) || !is_array($change)
				|| array_diff(array_keys($change), array('closed', 'open', 'close')) || !is_bool($change['closed'] ?? null)) {
				return new WP_Error('tt_hours', 'Use Trading hours for separate collection and delivery times.');
			}
			$row['closed'] = $change['closed'] ? '1' : '0';
			if (!$change['closed']) {
				foreach (array('open', 'close') as $key) {
					if (!is_string($change[$key] ?? null) || !preg_match($time, $change[$key])) {
						return new WP_Error('tt_hours', 'Enter both times for ' . ucfirst($day) . '.');
					}
					$row[$key] = $change[$key];
				}
				if ($row['open'] === $row['close']) return new WP_Error('tt_hours', 'Use Trading hours for 24-hour opening.');
			}
			$days[$day] = $row;
		}
		foreach ($days as $row) {
			if (empty($row['closed']) && ((!empty($row['open']) && !empty($row['close']))
				|| (!empty($row['delivery_open']) && !empty($row['delivery_close']))
				|| (!empty($row['collection_open']) && !empty($row['collection_close'])))) {
				return array('days' => $days, '_base' => hash('sha256', wp_json_encode($live)));
			}
		}
		return new WP_Error('tt_hours', 'Keep at least one day open. Use Trading hours to pause orders.');
	}

	public static function shop(WP_REST_Request $request) {
		if (!current_user_can(TT_Schema::CAP)) return self::error('tt_forbidden', 'Only the shop owner can change shop details.', 403);
		return self::write($request, static function () use ($request) {
			if ($request->get_param('resetHours') === true) return TTOS_Content_Drafts::discard('opening_times');
			$info = (array) $request->get_param('contact');
			$days = (array) $request->get_param('days');
			if (array_diff(array_keys($info), self::CONTACT)) return new WP_Error('tt_forbidden', 'Choose a contact field.');
			foreach ($info as $key => $value) {
				if (!is_string($value) || strlen($value) > 250 || trim(sanitize_text_field($value)) === ''
					|| ($key === 'email' && !is_email($value))
					|| ($key === 'phone' && !preg_match('/^[+0-9(). -]{6,32}$/D', $value))) {
					if ($key === 'address_2' && $value === '') continue;
					return new WP_Error('tt_contact', 'Please check the ' . str_replace('_', ' ', $key) . ' field.');
				}
			}
			if ($days) {
				$r = TTOS_Content_Drafts::save_draft_values('opening_times', $days);
				if (is_wp_error($r)) return $r;
			}
			return $info ? TTOS_Content_Drafts::save_draft_values('business_info', $info) : true;
		});
	}

	public static function field(WP_REST_Request $request) {
		$path = (string) $request->get_param('path');
		$value = $request->get_param('value');
		if ($path === 'brand.font' && in_array($value, self::WIDE_FONTS, true)) {
			return self::error('tt_bad_value', 'That font is not available for owners.', 400);
		}
		return self::write($request, static function () use ($path, $value) {
			return TT_Store::set($path, $value, true);
		});
	}

	public static function order(WP_REST_Request $request) {
		if (!TT_Schema::can_design()) {
			return self::error('tt_forbidden', 'Only Inkfire can change storefront setup.', 403);
		}
		$page = (string) $request->get_param('page');
		$keys = (array) $request->get_param('keys');
		return self::write($request, static function () use ($page, $keys) {
			return TT_Store::set('order.' . $page, $keys, true);
		});
	}

	public static function publish(WP_REST_Request $request) {
		return self::write($request, static function () {
			$hours = TTOS_Content_Drafts::draft_values('opening_times');
			if ($hours !== null && (!current_user_can(TT_Schema::CAP) || !self::hours_current($hours))) {
				return new WP_Error('tt_hours', 'Weekly hours changed. Reset the hours draft in Shop details before publishing.');
			}
			$any = false;
			foreach (self::SECTIONS as $s) {
				if (TTOS_Content_Drafts::draft_values($s) !== null) {
					$r = TTOS_Content_Drafts::publish($s);
					if (is_wp_error($r)) {
						return $r;
					}
					$any = true;
				}
			}
			return $any ? true : new WP_Error('tt_nothing', 'There are no changes to publish.');
		});
	}

	public static function discard(WP_REST_Request $request) {
		if (!TT_Schema::can_design()) {
			return self::error('tt_forbidden', 'Only Inkfire can change storefront setup.', 403);
		}
		return self::write($request, static function () {
			foreach (self::SECTIONS as $s) {
				TTOS_Content_Drafts::discard($s);
			}
			return true;
		});
	}

	public static function restore(WP_REST_Request $request) {
		if (!TT_Schema::can_design()) {
			return self::error('tt_forbidden', 'Only Inkfire can change storefront setup.', 403);
		}
		$id = (string) $request->get_param('history_id');
		return self::write($request, static function () use ($id) {
			return TTOS_Content_Drafts::restore('storefront', $id);
		});
	}

	/* ---------- Internals ---------- */

	/** Lock, check the revision, run the change, answer with the fresh state. */
	private static function write(WP_REST_Request $request, callable $change) {
		if (!TTOS_Lock::acquire('content')) {
			return self::error('tt_busy', 'Someone else is saving. Try again in a moment.', 423);
		}
		try {
			if (!hash_equals(self::revision(), (string) $request->get_param('revision'))) {
				return self::error('tt_stale', 'This page changed in another window. Reload to see the latest version.', 409);
			}
			if (!TT_Schema::can_design() && TT_Store::setup_pending()) {
				return self::error('tt_forbidden', 'Inkfire is updating the layout. Please wait until setup is complete.', 403);
			}
			$r = $change();
			if (is_wp_error($r)) {
				$status = in_array($r->get_error_code(), array('tt_forbidden'), true) ? 403 : ($r->get_error_code() === 'ttos_content_invalid' ? (int) (($r->get_error_data()['status'] ?? 400)) : 400);
				return self::error($r->get_error_code(), $r->get_error_message(), $status);
			}
		} finally {
			TTOS_Lock::release('content');
		}
		TT_Store::flush();
		return self::state();
	}

	/** One revision over every draft the editor touches. */
	private static function revision(): string {
		$parts = array();
		foreach (self::SECTIONS as $s) {
			$parts[] = TTOS_Content_Drafts::current_revision($s);
		}
		return hash('sha256', implode('|', $parts));
	}

	private static function fonts(): array {
		$out = array();
		foreach (TT_Brand_Roles::FONTS as $key => $f) {
			if (!in_array($key, self::WIDE_FONTS, true)) {
				$out[] = array('key' => $key, 'label' => $f['label'], 'css' => $f['css']);
			}
		}
		return $out;
	}

	/** Contrast of the main text and colour pairs after automatic correction. */
	private static function contrast(array $brand): array {
		$v = TT_Brand_Roles::vars($brand, (string) ($brand['font'] ?? ''), (array) ($brand['overrides'] ?? array()));
		$rows = array(
			array('Text on your page background', '--text', '--surface', 4.5),
			array('Text on your brand colour', '--on-accent', '--accent', 4.5),
			array('Text on your second colour', '--on-pop', '--pop', 4.5),
			array('Brand-coloured text on the page', '--accent-text', '--surface', 4.5),
			array('Highlight text on the hero', '--hero-pop-text', '--hero-bg', 4.5),
		);
		$out = array();
		foreach ($rows as $r) {
			list($label, $fg, $bg, $min) = $r;
			$ratio = round(TT_Brand_Roles::contrast((string) $v[$fg], (string) $v[$bg]), 2);
			$out[] = array('label' => $label, 'fg' => $v[$fg], 'bg' => $v[$bg], 'ratio' => $ratio, 'ok' => $ratio >= $min);
		}
		$out[] = array(
			'label' => 'Brand colour shown as text', 'fg' => $v['--accent-text'], 'bg' => $v['--surface'],
			'ratio' => round(TT_Brand_Roles::contrast((string) $v['--accent-text'], (string) $v['--surface']), 2), 'ok' => true,
			'adjusted' => strtolower((string) $v['--accent-text']) !== strtolower((string) $v['--accent']),
		);
		return $out;
	}

	private static function home_library(): array {
		$look = TT_Store::look();
		$schema = TT_Schema::fields($look['key']);
		$groups = array();
		$labels = array(
			'home.title' => 'Headline', 'home.heroKicker' => 'Small heading', 'home.lede' => 'Introduction',
			'home.visitLink' => 'Directions link text', 'home.orderButton' => 'Order button text',
			'show.home.phone' => 'Show shop phone on wide Inn and Bento headers',
			'show.site.promo' => 'Show offer banner', 'promo.text' => 'Offer text', 'promo.code' => 'Offer code',
			'show.home.rotator' => 'Show dish switcher on supported layouts', 'home.aboutImg2' => 'Story close-up photo', 'home.aboutImg' => 'Story main photo', 'story.cap' => 'Close-up caption',
			'home.postcard.img' => 'Postcard photo', 'home.postcard.alt' => 'Photo description', 'home.postcard.cta' => 'Menu button text',
			'promo.cta' => 'Offer button text', 'home.tasterLede' => 'Featured dishes introduction',
		);
		foreach (TT_Layouts::HOME_CONTROLS as $group => $paths) {
			foreach ($paths as $path) {
				if (!isset($schema[$path])) continue;
				$field = $schema[$path];
				$value = TT_Store::value($path);
				if ($path === 'show.site.promo') $value = $value && TT_Store::value('promo.on');
				if ($path === 'home.openingFilm' && $value === null && TT_Store::value('home.heroFilm') === 'approved/parlour-lifestyle.mp4') $value = 'preset';
				$field['label'] = $labels[$path] ?? $field['label'];
				if ($path === 'home.popular') {
					$menu = TT_Menu_Source::items();
					$field['options'] = array_values(array_map(static function ($item) {
						return array('id' => (string) $item['id'], 'name' => $item['name']);
					}, $menu));
					$value = array_values(array_map('strval', (array) $value));
				}
				$groups[$group][] = array('path' => $path, 'label' => $field['label'], 'type' => $field['type'], 'value' => $value ?? '', 'options' => $field['options'] ?? array());
			}
		}
		return array(
			'layouts' => TT_Layouts::OPENINGS,
			'current' => TT_Layouts::choice('home.heroStyle', TT_Store::value('home.heroStyle')),
			'original' => TT_Layouts::choice('home.heroStyle', $look['site']['home']['heroStyle'] ?? ''),
			'other' => array_values(array_diff(array_keys(TT_Layouts::HERO_VIEWS), array_keys(TT_Layouts::OPENINGS))),
			'groups' => $groups,
		);
	}

	/** Editable text, image and layout fields in each About section. */
	private static function about_sections(): array {
		$schema = TT_Schema::fields(TT_Store::draft_look_key());
		$field_labels = array(
			'about.introStyle' => 'Hero layout', 'about.title' => 'Hero title', 'about.lede' => 'Hero subtitle',
			'about.img' => 'Hero photo', 'about.imgAlt' => 'Hero photo description',
			'about.storyImg' => 'Story photo', 'about.storyImgAlt' => 'Story photo description',
			'about.peopleImg' => 'People photo', 'about.peopleImgAlt' => 'People photo description',
			'about.galleryImg1' => 'First gallery photo', 'about.galleryAlt1' => 'First photo description',
			'about.galleryImg2' => 'Second gallery photo', 'about.galleryAlt2' => 'Second photo description',
			'about.galleryImg3' => 'Third gallery photo', 'about.galleryAlt3' => 'Third photo description',
			'history.then.img' => 'Earlier photo', 'history.then.caption' => 'Earlier photo caption',
			'history.now.img' => 'Recent photo', 'history.now.caption' => 'Recent photo caption',
			'about.values' => 'Values cards', 'history.steps' => 'Timeline entries',
			'biz.street' => 'Street address', 'biz.town' => 'Town or city',
		);
		$sections = array();
		foreach (TT_Layouts::ABOUT_SECTIONS as $key => list($label, $paths)) {
			$fields = array();
			$paths[] = 'about.tone.' . $key;
			foreach ($paths as $path) {
				$field = $schema[$path] ?? null;
				if (!$field) {
					continue;
				}
				$value = TT_Store::value($path) ?? $field['default'];
				$options = array();
				foreach ($field['options'] ?? array() as $choice) {
					$options[$choice] = $path === 'about.introStyle' ? TT_Layouts::ABOUT_HEROES[$choice] : (TT_Layouts::ABOUT_TONES[$choice] ?? ucfirst($choice));
				}
				$fields[] = array('path' => $path, 'label' => $field_labels[$path] ?? $field['label'], 'type' => $field['type'], 'value' => $value, 'options' => $options);
			}
			$sections[$key] = array('label' => $label, 'fields' => $fields);
		}
		return $sections;
	}

	/** Plain names for the home page sections, shown on the editor's section tools. */
	private static function section_labels(): array {
		$out = array();
		foreach (TT_Schema::HOME_SECTIONS as $key) {
			$out[$key] = array('booking' => 'Table booking', 'newsletter' => 'Newsletter sign-up', 'reels' => 'Reels and reviews', 'stamps' => 'Stamp card', 'zones' => 'Delivery areas')[$key] ?? self::show_label('show.home.' . $key);
		}
		return $out;
	}

	private static function show_label(string $key): string {
		$names = array(
			'hero' => 'Hero', 'rotator' => 'Dish rotator', 'sticker' => 'Price sticker', 'hero_reviews' => 'Hero reviews', 'proof' => 'Ratings strip',
			'marquee' => 'Scrolling banner', 'van' => 'Find the van', 'postcard' => 'Photo postcard', 'taster' => 'Menu taster', 'reels' => 'Reels', 'reviews' => 'Reviews',
			'story' => 'Our story', 'history' => 'Then and now', 'location' => 'Find us', 'zones' => 'Delivery areas', 'faq' => 'Good to know',
			'blog' => 'Journal', 'cta' => 'Closing call to order', 'popular' => 'Popular dishes', 'search' => 'Menu search', 'allergens' => 'Allergen notes',
			'values' => 'What we stand for', 'quote' => 'Quote', 'visit' => 'Visit us', 'form' => 'Contact form', 'cards' => 'Contact cards',
			'points' => 'Points', 'stamps' => 'Stamp card', 'deals' => 'Meal deals', 'stock' => 'Stock left', 'offers' => 'Offers',
			'promo' => 'Promo bar', 'socials' => 'Social links', 'hygiene' => 'Hygiene rating', 'apps' => 'App buttons', 'partners' => 'Delivery partners',
			'map' => 'Map', 'ratings' => 'Ratings', 'locations' => 'Shop locations',
		);
		$leaf = (string) substr((string) strrchr($key, '.'), 1);
		return $names[$leaf] ?? ucfirst(str_replace('_', ' ', $leaf));
	}

	private static function error(string $code, string $message, int $status): WP_Error {
		return new WP_Error($code, $message, array('status' => $status));
	}

	private static function response(array $data): WP_REST_Response {
		$r = new WP_REST_Response($data);
		$r->header('Cache-Control', 'private, no-store, max-age=0');
		return $r;
	}
}
