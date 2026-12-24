<?php
/**
 * Server-side port of the prototype's site.js views. Same markup and class names, so the
 * prototype CSS applies unchanged.
 *
 * Views only output content through these helpers:
 *   T()       a site text path, with data-edit for editors
 *   U()       interface microcopy from ui.*, with data-edit for editors
 *   PH()      an image path, with data-edit-img and a Replace photo button for editors
 *   section() a block that disappears when its show.* toggle is off
 * That rule is what makes "every word is editable" and "everything can be hidden" testable.
 */

defined('ABSPATH') || exit;

final class TT_Renderer {
	const HYG = array('hyg0', 'hyg1', 'hyg2', 'hyg3', 'hyg4', 'hyg5');
	const PARTNERS = array('deliveroo' => array('Deliveroo', '#00ccbc'), 'justeat' => array('Just Eat', '#ff8000'), 'ubereats' => array('Uber Eats', '#06c167'));
	const SOCIAL = array('instagram' => 'Instagram', 'tiktok' => 'TikTok', 'facebook' => 'Facebook');
	const GRILL = array('van', 'kebab', 'pizza', 'burger', 'diner', 'chicken', 'greek', 'mixed');

	/** @var array */
	public $look;
	/** @var array */
	public $site;
	/** @var array */
	public $brand;
	/** @var bool */
	public $edit;
	private $designer = false;
	/** @var int 0 = Monday */
	public $today;
	/** @var string */
	public $view = 'home';
	/** @var array */
	public $args = array();
	/** @var array{mode:string, open:bool, preorder:bool} */
	public $ordering = array();
	/** @var array<string, callable> */
	private $parts = array();

	public function __construct() {
		$this->look = (array) TT_Store::look();
		$this->site = TT_Store::site();
		if (TT_Routes::native_core() && !TT_Store::reviewing_recipe()) $this->site = TT_Core_Menu::bind($this->site);
		$this->brand = TT_Store::brand();
		$this->edit = TT_Schema::can_edit() && !TT_Store::reviewing_recipe();
		$this->designer = $this->edit && TT_Schema::can_design();
		$clock = TT_Routes::native_core() && !TT_Store::reviewing_recipe() ? TT_Core_Menu::clock() : null;
		$this->today = ($clock ? (int) $clock->format('N') : (int) wp_date('N')) - 1;
		$this->ordering = class_exists('TT_Cart') ? TT_Cart::state() : array('mode' => 'open', 'open' => true, 'preorder' => false);
	}

	/** Render a whole page: promo, header, the view (which includes the footer) and the panels. */
	public static function page(string $view, array $args = array()): string {
		if (!TT_Store::look()) {
			return '';
		}
		$h = new self();
		$h->view = $view;
		$h->args = $args;
		$body = $h->view_file($view === 'browse' ? 'menu' : $view);
		return $h->view_file('chrome') . '<main id="app" tabindex="-1">' . $body . '</main>';
	}

	public static function journal_has_post(string $slug): bool {
		$site = TT_Store::site();
		if (empty($site['biz']['blog']) || !TT_Store::shown('show.home.blog')) {
			return false;
		}
		foreach ((array) ($site['posts'] ?? array()) as $post) {
			if (($post['slug'] ?? '') === $slug) {
				return true;
			}
		}
		return false;
	}

	/** Attributes for the <body> tag of a storefront page. */
	public static function body_attrs(string $view = 'home'): array {
		$look = TT_Store::look();
		if (!$look) {
			return array();
		}
		$b = TT_Store::brand();
		$vars = TT_Brand_Roles::vars($b, (string) $b['font'], (array) $b['overrides']);
		$skin = array();
		$artwork = sanitize_hex_color((string) ($b['heroArtwork'] ?? ''));
		if ($artwork) {
			$skin['--hero-artwork'] = $artwork;
		}
		foreach (array('centre', 'mid', 'edge', 'reviews') as $role) {
			$colour = sanitize_hex_color((string) ($b['posterColours'][$role] ?? ''));
			if ($colour) {
				$skin['--poster-' . $role] = $colour;
			}
		}
		foreach ((array) ($look['skinVars'] ?? array()) as $k => $v) {
			if (preg_match('/^--(motif|strip)[a-z-]*$/', (string) $k)) {
				$skin[$k] = $v;
			}
		}
		$site_view = in_array($view, array('home', 'about', 'contact', 'journal', 'legal', 'not-found'), true);
		$flags = (array) ($look['flags'] ?? array());
		$cls = array('tt-storefront');
		if ($view === 'menu') {
			$cls[] = 'tt-menu-hub';
			foreach (array('accent', 'hero') as $role) {
				$background = $vars[$role === 'hero' ? '--hero-bg' : '--accent'];
				$ink = $vars['--on-' . $role];
				if (TT_Brand_Roles::contrast($ink, $background) < 4.5) {
					$ink = TT_Brand_Roles::contrast('#000000', $background) >= 4.5 ? '#000000' : '#ffffff';
				}
				$skin['--hub-on-' . $role] = $ink;
			}
		}
		if (TT_Store::reviewing_recipe()) {
			$cls[] = 'tt-recipe-preview';
		}
		if (class_exists('TT_Editor_API') && TT_Editor_API::editing()) {
			$cls[] = 'is-editing';
		}
		if ($site_view) {
			$cls[] = 'is-site';
			$opening = $view === 'home' ? (string) TT_Store::value('home.heroStyle') : '';
			if (isset(TT_Layouts::OPENINGS[$opening])) {
				if (TT_Store::shown('show.home.hero')) {
					$cls[] = 'opening-' . $opening;
					$cls[] = 'has-opening';
					$header_bg = in_array($opening, array('inn', 'colour-split'), true) ? $vars['--hero-bg'] : $vars['--surface'];
					if (TT_Brand_Roles::on_color($header_bg) === '#ffffff') $cls[] = 'opening-dark';
					if (TT_Brand_Roles::on_color($vars['--surface']) === '#ffffff') $cls[] = 'opening-dark-pill';
				}
			} elseif ($opening !== 'bento') {
				$cls[] = 'is-hero';
			}
		}
		if (!empty($flags['sparks'])) {
			$cls[] = 'has-sparks';
		}
		if (!empty($flags['playful'])) {
			$cls[] = 'is-playful';
		}
		$promo = (array) (TT_Store::site()['promo'] ?? array());
		if (!empty($promo['on']) && !empty($promo['text']) && TT_Store::shown('show.site.promo') && $view !== 'checkout') {
			$cls[] = 'has-promo';
		}
		return array(
			'class'         => $cls,
			'data-preset'   => (string) $look['key'],
			'data-skin'     => (string) ($look['skin'] ?? ''),
			'data-mood'     => (string) $b['mood'],
			'data-hero-ink' => TT_Brand_Roles::on_color((string) $vars['--accent']) === '#ffffff' ? 'light' : 'dark',
			'style'         => TT_Brand_Roles::style_attr(array_merge($vars, $skin)),
			'theme-color'   => (string) $vars['--surface'],
		);
	}

	/* ---------- Views ---------- */

	public function view_file(string $name, array $view_args = array()): string {
		$file = __DIR__ . '/views/' . $name . '.php';
		if (!preg_match('/^[a-z-]+$/', $name) || !is_file($file)) {
			return '';
		}
		$h = $this;
		$out = include $file;
		return is_string($out) ? $out : '';
	}

	/** A paid-feature block from views/features/, or '' when its module or show toggle is off. */
	public function feature(string $module, string $file, ...$args): string {
		if (!class_exists('TT_Features_Front') || !TT_Features_Front::on($module) || !preg_match('/^[a-z-]+$/', $file)) {
			return '';
		}
		$path = __DIR__ . '/views/features/' . $file . '.php';
		if (!is_file($path)) {
			return '';
		}
		$h = $this;
		$fargs = $args;
		$out = include $path;
		return is_string($out) ? $out : '';
	}

	/** A named block from views/sections.php. */
	public function part(string $part, ...$args): string {
		if (!$this->parts) {
			$this->parts = self::load_parts($this);
		}
		return isset($this->parts[$part]) ? (string) call_user_func_array($this->parts[$part], $args) : '';
	}

	private static function load_parts(self $h): array {
		return (array) include __DIR__ . '/views/sections.php';
	}

	/** The page wrapper: the look's site div, the view, then the footer. */
	public function wrap(string $inner, string $cls = ''): string {
		return '<div class="site site--' . $this->a((string) ($this->look['skin'] ?? '')) . ($cls !== '' ? ' ' . $this->a($cls) : '') . '">' . $inner . $this->view_file('footer') . '</div>';
	}

	/* ---------- Content helpers ---------- */

	public function on(string $show_key): bool {
		if (TT_Routes::native_core() && !TT_Store::reviewing_recipe()) {
			if (in_array($show_key, array('show.home.reels', 'show.site.socials'), true) && !TT_Core_Content::social_enabled()) return false;
			if ($show_key === 'show.home.reviews') {
				$show = TT_Store::data()['show'];
				return !empty($this->site['home']['reviews']) && ($show[$show_key] ?? $this->look['show'][$show_key] ?? true);
			}
			if ($show_key === 'show.home.hero_reviews' && !$this->on('show.home.reviews')) return false;
		}
		return TT_Store::shown($show_key);
	}

	public function section(string $show_key, callable $render): string {
		return $this->on($show_key) ? (string) $render() : '';
	}

	/** Editors only: tag a movable section's first element so the editor can hide or move it. */
	public function mark(string $key, string $html): string {
		if (!$this->edit || trim($html) === '') {
			return $html;
		}
		return (string) preg_replace('/^(\s*<[a-zA-Z][a-zA-Z0-9-]*)/', '$1 data-tt-section="' . $this->a($key) . '"', $html, 1);
	}

	public function get(string $path) {
		return TT_Schema::dig($this->site, $path);
	}

	public function str(string $path): string {
		$v = $this->get($path);
		return is_scalar($v) ? (string) $v : '';
	}

	/** Site text with data-edit for editors. */
	public function T(string $path, string $tag = 'span', string $cls = ''): string {
		// A one-line lede is a tagline, not a paragraph; as a short, large <p> it reads like a heading that was missed.
		if ($tag === 'p' && strpos($cls, 'slede') === 0 && mb_strlen($this->str($path)) < 50) {
			$tag = 'div';
		}
		return '<' . $tag . ($cls !== '' ? ' class="' . $this->a($cls) . '"' : '') . $this->de($path) . '>' . $this->han($this->e($this->str($path))) . '</' . $tag . '>';
	}

	/** Marks the Chinese in a Chinese shop's headings, so it is read aloud and drawn correctly. Takes escaped text. */
	public function han(string $html): string {
		return !$this->edit && in_array('Chinese', (array) $this->get('biz.cuisine'), true)
			? (string) preg_replace('/[\x{3400}-\x{9FFF}]+/u', '<span class="zh" lang="zh-Hans" translate="no">$0</span>', $html) : $html;
	}

	/** data-edit attribute for a site path, editors only. */
	public function de(string $path): string {
		return $this->edit && ($this->designer || TT_Schema::content_path($path)) ? ' data-edit="' . $this->a($path) . '"' : '';
	}

	/** Plain interface string, placeholders filled. Not escaped. */
	public function ux(string $key, array $vars = array()): string {
		$s = TT_Store::ui($key);
		if (!empty($this->site['coreLanguage'])) $s = TT_Core_Content::interface_copy($s, $this->site['coreLanguage']);
		if ($vars) {
			$s = (string) preg_replace_callback('/\{(\w+)\}/', static function ($m) use ($vars) {
				return array_key_exists($m[1], $vars) ? (string) $vars[$m[1]] : $m[0];
			}, $s);
		}
		return $s;
	}

	/** Escaped interface string. Editors get a data-edit wrapper when it has no placeholders. */
	public function U(string $key, array $vars = array()): string {
		$s = $this->e($this->ux($key, $vars));
		return $this->edit && !$vars && ($this->designer || TT_Schema::content_path('ui.' . $key)) ? '<span data-edit="ui.' . $this->a($key) . '">' . $s . '</span>' : $s;
	}

	public function e($s): string {
		return esc_html((string) $s);
	}

	public function a($s): string {
		return esc_attr((string) $s);
	}

	/** Use the approved alternate mark on dark surfaces, including customer pages. */
	public function logo_for_surface(bool $inverse_only = false): string {
		$logo = $this->src($this->brand['logo']);
		$inverse = $this->src($this->get('home.inverseLogo'));
		if ($inverse && $logo !== $this->src($this->look['brand']['logo'] ?? '') && strpos($this->str('home.inverseLogo'), 'openings/') === 0) {
			$inverse = ''; // Never pair a replacement logo with a demo wordmark.
		}
		if ($inverse_only) return $inverse;
		if (!$inverse || !$logo) return $logo;
		$vars = TT_Brand_Roles::vars($this->brand, (string) $this->brand['font'], (array) $this->brand['overrides']);
		return TT_Brand_Roles::on_color($vars['--surface']) === '#ffffff' ? $inverse : $logo;
	}

	/** An image value (bundled look image, attachment ID or URL) as a URL. */
	/** An image URL escaped for a src attribute. Inline SVG/raster data images (the looks' built-in logos) are kept; esc_url would strip them. */
	public function src_attr($n): string {
		$u = $this->src($n);
		return preg_match('#^data:image/(svg\+xml|png|webp|jpeg|gif)[;,]#i', $u) ? esc_attr($u) : esc_url($u);
	}

	public function src($n): string {
		if (is_int($n) || (is_string($n) && ctype_digit($n) && $n !== '')) {
			return (string) wp_get_attachment_image_url((int) $n, 'large');
		}
		$n = is_string($n) ? trim($n) : '';
		if ($n === '') {
			return '';
		}
		if (preg_match('#^(https?:)?//#i', $n) || strpos($n, 'data:') === 0) {
			return $n;
		}
		$base = defined('TT_LOOKS_URL') ? TT_LOOKS_URL : trailingslashit(get_template_directory_uri()) . 'assets/looks/';
		return $base . 'img/' . (strpos($n, '.') !== false ? $n : $n . '.webp');
	}

	/** The cut-out of a menu item (its own, or the bundled "-cut" file), else its photo. */
	public function cut(array $it): string {
		return (string) ($it['cut'] ?: $it['img']);
	}

	/** A site image path as a figure. Editors get a Replace photo button. */
	public function PH(string $path, string $cls = '', bool $eager = false, string $alt = '', bool $placeholder = false): string {
		$value = $this->get($path);
		if (is_numeric($value) && function_exists('get_post_meta')) {
			$stored_alt = (string) get_post_meta((int) $value, '_wp_attachment_image_alt', true);
			if ($stored_alt !== '' && (!$placeholder || $alt === '')) {
				$alt = $stored_alt;
			}
		}
		$src = $this->src($value);
		if ($src === '' && !$this->edit && !$placeholder) {
			return '';
		}
		$editable = $this->edit && ($this->designer || TT_Schema::content_path($path));
		return '<figure class="ph ' . $this->a($cls) . '"' . ($editable ? ' data-edit-img="' . $this->a($path) . '"' : '') . '>' . ($src !== '' ? '<img src="' . esc_url($src) . '" alt="' . $this->a($alt) . '"'
			. ($eager ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async">' : ($placeholder ? $this->photo_placeholder() : ''))
			. ($editable ? '<button class="ph__swap" type="button">' . $this->icon('camera') . $this->e($this->ux('replacePhoto')) . '</button>' : '')
			. '</figure>';
	}

	public function img(string $url, string $alt = ''): string {
		return $url !== '' ? '<img src="' . esc_url($url) . '" alt="' . $this->a($alt) . '" loading="lazy" decoding="async">' : '';
	}

	/** Reserve an image slot without adding speech or a network request. */
	public function photo_placeholder(string $class = ''): string {
		return '<span class="' . $this->a(trim('photo-placeholder ' . $class)) . '" aria-hidden="true">' . $this->icon('camera') . '</span>';
	}

	public function icon(string $n): string {
		return '<svg class="i" aria-hidden="true"><use href="#i-' . $this->a($n) . '"/></svg>';
	}

	public function arrow(): string {
		return '<span class="arr" aria-hidden="true">' . $this->icon('chev') . '</span>';
	}

	public function stars(int $n): string {
		return '<span class="stars" role="img" aria-label="' . $this->a($this->ux('starsLabel', array('n' => $n))) . '">' . str_repeat($this->icon('star'), max(0, min(5, $n))) . '</span>';
	}

	public function money(int $pence): string {
		return '£' . number_format($pence / 100, 2, '.', ',');
	}

	public function stamp_offer(array $card): string {
		return $this->ux($card['coupon_pence'] ? 'stampCouponText' : 'stampTargetText', array(
			'target' => $card['target'],
			'amount' => $this->money($card['coupon_pence']),
		));
	}

	public function stamp_progress(int $earned, int $target): string {
		return $earned >= $target ? $this->ux('stampReached') : $this->ux('stampProgress', array('n' => $target - $earned));
	}

	public function url(string $page = ''): string {
		$url = $this->page_url($page);
        if (TT_Store::reviewing_recipe() && wp_parse_url($url, PHP_URL_HOST) === wp_parse_url(home_url(), PHP_URL_HOST)) {
            $url = add_query_arg('tt_look', $this->look['key'], $url);
        }
		if (TT_Routes::native_core() && !empty($this->site['coreLanguage']) && wp_parse_url($url, PHP_URL_HOST) === wp_parse_url(home_url(), PHP_URL_HOST)) {
			return add_query_arg('tos_lang', $this->site['coreLanguage'], $url);
		}
		return $url;
	}

	private function page_url(string $page): string {
        if ($page === 'browse' && TT_Routes::native_core() && TT_Store::reviewing_recipe()) {
            return add_query_arg('tt_view', 'browse', home_url('/menu/'));
        }
		if (TT_Routes::native_core() && in_array($page, array('rewards','meal-deals'), true)) return TT_Core_Menu::page_url($page);
        if (TT_Routes::native_core()) {
            $paths = array('browse'=>'menu', 'menu'=>'menu', 'tracker'=>'account', 'account'=>'account', 'basket'=>'checkout', 'cart'=>'checkout', 'checkout'=>'checkout', 'contact'=>'contact', 'privacy'=>'privacy-policy', 'terms'=>'terms-and-conditions', 'refunds'=>'refunds-cancellations', 'allergens'=>'allergen-information', 'cookies'=>'cookie-policy', 'delivery'=>'delivery-checker');
            if ($page === 'terms' && !TT_Store::reviewing_recipe()) {
                $page_id = (int) get_option('tos_commercial_terms_page_id', 0);
                if ($page_id > 0 && get_post_status($page_id) === 'publish' && get_post_type($page_id) === 'page' && get_post_field('post_password', $page_id) === '') {
                    $link = get_permalink($page_id);
                    if (is_string($link) && wp_parse_url($link, PHP_URL_HOST) === wp_parse_url(home_url('/'), PHP_URL_HOST)) return $link;
                }
            }
            if (isset($paths[$page])) return home_url('/' . $paths[$page] . '/') . ($page === 'tracker' ? '#tos-orders' : '');
        }
		if ($page === 'rewards' && is_user_logged_in() && function_exists('wc_get_account_endpoint_url')
			&& class_exists('TTOS_Feature_Registry') && TTOS_Feature_Registry::surface_visible('account.rewards')) {
			return wc_get_account_endpoint_url('takeaway-rewards');
		}
		if ($page === 'browse') {
			$menu = $this->url('menu');
			$browse = get_option('permalink_structure')
				? trailingslashit($menu) . user_trailingslashit('browse')
				: add_query_arg(array('tt_view' => 'browse'), $menu);
			return TT_Store::reviewing_recipe() ? add_query_arg(array('tt_look' => $this->look['key']), $browse) : $browse;
		}
		if ($page === 'menu' && function_exists('wc_get_page_id') && wc_get_page_id('shop') > 0) {
			return wc_get_page_permalink('shop');
		}
		if (in_array($page, array('privacy', 'terms', 'refunds', 'cookies'), true) && is_callable(array('TTOS_Page_Manager', 'get_page_id'))) {
			$policies = TTOS_Page_Manager::get_page_id('policies');
			if ($policies && get_post_status($policies) === 'publish') {
				return get_permalink($policies) . '#' . $page;
			}
		}
		$map = array('menu' => 'menu', 'about' => 'about', 'contact' => 'contact', 'account' => 'account', 'tracker' => 'tracker', 'privacy' => 'policy_privacy', 'terms' => 'policy_terms', 'refunds' => 'policy_refunds', 'allergens' => 'allergens', 'cookies' => 'policy_cookies', 'rewards' => 'rewards', 'meal-deals' => 'meal_deals');
		if (isset($map[$page]) && class_exists('TTOS_Page_Manager') && method_exists('TTOS_Page_Manager', 'get_page_id') && function_exists('get_permalink')) {
			$id = (int) TTOS_Page_Manager::get_page_id($map[$page]);
			if ($id > 0) {
				$link = get_permalink($id);
				if ($link) {
					return (string) $link;
				}
			}
		}
		$slugs = array('' => '', 'menu' => 'menu', 'about' => 'about', 'blog' => 'journal', 'contact' => 'contact', 'account' => 'my-account', 'privacy' => 'privacy-policy', 'terms' => 'terms-and-conditions', 'refunds' => 'refunds-cancellations', 'allergens' => 'allergen-information', 'cookies' => 'cookie-policy');
		$slug = $slugs[$page] ?? sanitize_title($page);
		return home_url($slug === '' ? '/' : '/' . $slug . '/');
	}

	public function legacy_home_section(string $part): string {
		if (!function_exists('get_template_part') || !in_array($part, array('booking', 'newsletter'), true)) {
			return '';
		}
		ob_start();
		get_template_part('template-parts/home/' . $part);
		return (string) ob_get_clean();
	}

	/* ---------- Business helpers ---------- */

	public function hours(): array {
		$h = $this->get('biz.hours');
		return is_array($h) ? array_values($h) : array();
	}

	public function today_hours(): array {
		$h = $this->hours()[$this->today] ?? array('', '', '');
		return array((string) ($h[0] ?? ''), (string) ($h[1] ?? ''), (string) ($h[2] ?? '')) + (isset($h[3]) ? array(3 => $h[3]) : array());
	}

	public function hours_text(array $h): string {
		if (!empty($h[3]) && is_array($h[3])) return implode(', ', array_map(static fn($range) => implode('–', $range), $h[3]));
		return !empty($h[1]) && !empty($h[2]) ? $h[1] . '–' . $h[2] : $this->ux('closed');
	}

	/**
	 * Holiday closing dates the owner typed, one per line: first day | last day | reason.
	 * Past and badly written lines are skipped. Returns [from, to, reason] with Y-m-d dates.
	 */
	public function closures(): array {
		return self::closure_list($this->str('biz.closures'));
	}

	public static function closure_list(string $raw): array {
		$today = wp_date('Y-m-d');
		$out = array();
		foreach ((array) preg_split('/\R/', $raw) as $line) {
			list($from, $to, $why) = array_pad(array_map('trim', explode('|', (string) $line, 3)), 3, '');
			if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $from)) continue;
			if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $to)) $to = $from;
			if ($to < $from) list($from, $to) = array($to, $from);
			if ($to < $today) continue;
			$out[] = array($from, $to, $why);
		}
		usort($out, fn($a, $b) => strcmp($a[0], $b[0]));
		return $out;
	}

	/** True when a holiday closing date covers today. */
	public static function holiday_today(): bool {
		$v = TT_Store::value('biz.closures');
		$list = self::closure_list(is_scalar($v) ? (string) $v : '');
		return $list !== array() && $list[0][0] <= wp_date('Y-m-d');
	}

	/** The closure covering today, or the next one starting within three weeks. */
	public function closure_notice(): ?array {
		$soon = wp_date('Y-m-d', time() + 21 * DAY_IN_SECONDS);
		foreach ($this->closures() as $c) {
			if ($c[0] <= $soon) return $c;
		}
		return null;
	}

	private function closure_day(string $ymd): string {
		$t = strtotime($ymd . ' 12:00:00');
		return $t ? wp_date('D j M', $t) : $ymd;
	}

	/** "Closed 25–26 Dec for Christmas. Back on Sat 27 Dec." */
	public function closure_text(array $c): string {
		$dates = $c[0] === $c[1] ? $this->closure_day($c[0]) : $this->closure_day($c[0]) . '–' . $this->closure_day($c[1]);
		$back = $this->closure_day(wp_date('Y-m-d', strtotime($c[1] . ' 12:00:00') + DAY_IN_SECONDS));
		$text = $this->ux($c[2] !== '' ? 'closureNote' : 'closureNoteBare');
		return strtr($text, array('{dates}' => $dates, '{reason}' => $c[2], '{back}' => $back));
	}

	/** "Open today 17:00–22:00" or "Closed today, order ahead". */
	public function status_text(): string {
		$c = $this->closure_notice();
		if ($c && $c[0] <= wp_date('Y-m-d')) {
			$back = $this->closure_day(wp_date('Y-m-d', strtotime($c[1] . ' 12:00:00') + DAY_IN_SECONDS));
			return strtr($this->ux('closedUntil'), array('{back}' => $back));
		}
		$t = $this->today_hours();
		if (TT_Routes::native_core() && !TT_Store::reviewing_recipe()) {
			if (TT_Routes::public_shell()) return __('Check ordering availability in the menu', 'takeaway-theme');
			if (TT_Core_Menu::read()['paused']) return __('Online ordering temporarily paused', 'takeaway-theme');
			if ($this->ordering['open']) return $this->ux('openToday') . ' ' . $this->hours_text($t);
			if ($t[1] !== '') return sprintf(__('Closed now · Today %s', 'takeaway-theme'), $this->hours_text($t));
		} elseif ($t[1] !== '') return $this->ux('openToday') . ' ' . $this->hours_text($t);
		if (!empty($this->ordering['preorder'])) return $this->ux('closedToday');
		$hours = $this->hours();
		for ($offset = 1; $offset <= 7; $offset++) {
			$day = $hours[($this->today + $offset) % 7] ?? array();
			if (!empty($day[0]) && !empty($day[1])) {
				return sprintf(__('Closed now, opens %1$s %2$s', 'takeaway-theme'), $day[0], $day[1]);
			}
		}
		return __('Closed today', 'takeaway-theme');
	}

	public function zones(): array {
		return array_values(array_filter((array) preg_split('/[\s,]+/', strtoupper($this->str('biz.zones')))));
	}

	public function address(): string {
		return implode(', ', array_filter(array($this->str('biz.street'), trim($this->str('biz.town') . ' ' . $this->str('biz.postcode')))));
	}

	public function tel_href(): string {
		return 'tel:' . preg_replace('/[^\d+]/', '', $this->str('biz.phone'));
	}

	public function has_contact_form(): bool {
		return $this->on('show.contact.form');
	}

	public function directions(): string {
		return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode((string) $this->brand['name'] . ' ' . $this->address());
	}

	/** The additional shops shown in the Contact directory and the locations footer. */
	public function additional_locations(): array {
		$locations = array();
		foreach (preg_split('/\R/', $this->str('footer.locations')) as $line) {
			list($name, $address, $url) = array_pad(array_map('trim', explode('|', $line, 3)), 3, '');
			if ($name !== '' && $address !== '') {
				$locations[] = array('name' => $name, 'address' => $address, 'url' => esc_url_raw($url, array('https', 'http')));
			}
		}
		return $locations;
	}

	public function is_scot(): bool {
		return (bool) preg_match('/^(AB|DD|DG|EH|FK|G|HS|IV|KA|KW|KY|ML|PA|PH|TD|ZE)\d/i', trim($this->str('biz.postcode')));
	}

	public function order(string $key) {
		return $this->get('order.' . $key);
	}

	/** "15–20" style range from site.order.{pickup|delivery}. */
	public function range(string $key): string {
		$r = (array) $this->order($key);
		return (int) ($r[0] ?? 0) . '–' . (int) ($r[1] ?? 0);
	}

	/** Menu items for a list of ids, skipping missing and sold-out dishes. */
	public function items(array $ids, bool $skip_sold = true): array {
		$out = array();
		foreach ($ids as $id) {
			$it = TT_Menu_Source::item((string) $id);
			if ($it && (!$skip_sold || !$it['sold'])) {
				$out[] = $it;
			}
		}
		return $out;
	}

	public function hygiene_badge(string $cls = ''): string {
		if (!$this->on('show.site.hygiene')) {
			return '';
		}
		$r = trim($this->str('biz.hygiene'));
		if ($r === '') return '';
		$href = ' href="https://ratings.food.gov.uk/" target="_blank" rel="noopener"';
		if ($this->is_scot()) {
			$pass = !preg_match('/improve/i', $r);
			return '<a class="fhrs fhrs--scot ' . $this->a($cls) . '"' . $href . '><span class="fhrs__k">' . $this->U('fhis') . '</span><span class="fhrs__res"><b>' . $this->U($pass ? 'pass' : 'improve') . '</b><small>' . $this->U('fss') . '</small></span></a>';
		}
		$n = max(0, min(5, (int) $r));
		$scale = '';
		for ($i = 0; $i <= 5; $i++) {
			$scale .= '<i' . ($i === $n ? ' class="is-on"' : '') . '>' . $i . '</i>';
		}
		return '<a class="fhrs ' . $this->a($cls) . '"' . $href . '><span class="fhrs__k">' . $this->U('fhrs') . '</span><span class="fhrs__scale" aria-hidden="true">' . $scale . '</span><span class="sr">' . $this->e($this->ux('ratingOutOfFive', array('n' => $n))) . '</span><span class="fhrs__v">' . $this->U(self::HYG[$n]) . '</span></a>';
	}

	public function hyg_words(): string {
		return $this->is_scot() ? $this->ux('hygWordsScot') : $this->ux('hygWords', array('n' => $this->str('biz.hygiene')));
	}

	public function socials(bool $named = false): string {
		if (!$this->on('show.site.socials') || !TT_Core_Content::social_enabled()) return '';
		$urls = (array) $this->get('biz.social');
		$urls['tripadvisor'] = $this->str('biz.tripadvisor');
		$out = '';
		foreach (self::SOCIAL + array('tripadvisor' => 'Tripadvisor') as $key => $label) {
			$url = esc_url((string) ($urls[$key] ?? ''));
			if ($url === '') continue;
			$out .= '<a class="soc" href="' . $url . '" target="_blank" rel="noopener" aria-label="' . $this->a($label) . '">'
				. $this->icon($key) . ($named ? '<span>' . $this->e($label) . '</span>' : '') . '</a>';
		}
		return $out;
	}

	public function map_frame(): string {
		$lat = $this->get('biz.map.lat');
		$lng = $this->get('biz.map.lng');
		if (!is_numeric($lat) || !is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180
			|| ((float) $lat === 0.0 && (float) $lng === 0.0)) {
			return '<div class="map map--placeholder" aria-hidden="true">' . $this->icon('pin') . '</div>';
		}
		$f = static function ($v) {
			return rtrim(rtrim(sprintf('%.6F', $v), '0'), '.');
		};
		return '<iframe class="map" title="' . $this->a($this->ux('mapTitle', array('name' => $this->brand['name']))) . '" loading="lazy" src="' . esc_url('https://www.openstreetmap.org/export/embed.html?bbox=' . $f($lng - 0.012) . '%2C' . $f($lat - 0.006) . '%2C' . $f($lng + 0.012) . '%2C' . $f($lat + 0.006) . '&layer=mapnik&marker=' . $f($lat) . '%2C' . $f($lng)) . '"></iframe>';
	}

	/* ---------- Ordering state ---------- */

	/** False when the shop takes no orders at all (closed, no pre-orders). */
	public function can_add(): bool {
		return !TT_Store::reviewing_recipe() && $this->ordering['mode'] !== 'closed' && empty($this->ordering['signin']);
	}

	/**
	 * The buttons on every dish, on every preset: Add to basket, plus a round + when it can be customised.
	 * Add puts the dish in as listed, or opens the choices when some are required.
	 */
	public function item_action(array $item): string {
		$preview = TT_Store::reviewing_recipe();
		if (!TT_Menu_Source::orderable($item) || (!$preview && (!class_exists('TTOS_WooCommerce') || !TT_Cart::enabled()))) {
			return '';
		}
		$groups = TT_Menu_Source::option_groups($item);
		$simple = $preview || !empty($item['simple']);
		$quick = $simple && ($preview ? !array_filter(array_column($groups, 'required')) : !TTOS_WooCommerce::validate_base_item((int) $item['pid'])['errors']);
		$dialog = empty($item['product_url']) ? ' aria-haspopup="dialog"' : '';
		$button = function (string $class, string $action, string $label, string $inside, string $more = '') use ($item): string {
			return '<button type="button" class="item-action ' . $class . '" data-action="' . $action . '" data-id="' . $this->a($item['id']) . '" data-pid="' . (int) $item['pid']
				. '" data-name="' . $this->a($item['name']) . '" aria-label="' . $this->a($this->ux($label, array('name' => $item['name']))) . '"' . $more . '>' . $inside . '</button>';
		};
		$closed = !empty($item['sold']) || (!$preview && !$this->can_add()) ? ' disabled' : '';
		return '<span class="item__actions">'
			. $button('item-action--quick', $quick ? 'quick-add' : 'item', 'quickAddNamed', $this->icon('bag') . '<span>' . $this->U('quickAdd') . '</span>', $closed . ($quick ? '' : $dialog))
			. ($groups || !$simple ? $button('item-action--customise', 'item', 'customiseNamed', $this->icon('plus'), ' title="' . $this->a($this->ux('customiseItem')) . '"' . $dialog) : '')
			. '</span>';
	}

	/** Where the main order button goes: sign-in first when a pre-order needs an account. */
	public function cta_url(string $page = 'menu'): string {
		if (empty($this->ordering['signin']) || !function_exists('wc_get_page_permalink')) return $this->url($page);
		return add_query_arg('redirect_to', rawurlencode($this->url('menu')), wc_get_page_permalink('myaccount'));
	}

	/** The ui key for the main order call to action. */
	public function cta_key(): string {
		if (TT_Routes::public_shell()) return 'seeFullMenu';
		if (!empty($this->ordering['signin'])) return 'signInToPreorder';
		return $this->can_add() ? ($this->ordering['preorder'] ? 'preorderNow' : 'orderNow') : 'seeFullMenu';
	}

	/* ---------- Sub-page helpers (site.js 348-366) ---------- */

	/** Cut-outs of the rotator dishes, for page art. */
	public function dish_cuts(): array {
		$out = array();
		foreach ((array) $this->get('home.rotator') as $r) {
			$it = is_array($r) ? TT_Menu_Source::item((string) ($r['id'] ?? '')) : null;
			if ($it && $this->cut($it) !== '') {
				$out[] = array('src' => $this->cut($it), 'name' => (string) $it['name']);
			}
		}
		return $out;
	}

	/** A hand-drawn sketch layer, for looks that have them. */
	public function sketch(int $n): string {
		if (empty($this->look['sketch'])) {
			return '';
		}
		return '<span class="sk" style="--sk:url(' . esc_url($this->src($this->look['key'] . '-s' . $n . '-cut')) . ')"></span>';
	}

	/** Dish cut-outs floating beside a page title. */
	public function pg_art(int $n = 4): string {
		if (!empty($this->look['sketch'])) {
			return '<div class="pg-art pg-art--sketch" aria-hidden="true">' . $this->sketch(1) . '</div>';
		}
		$d = array_slice($this->dish_cuts(), 0, $n);
		if (!$d) {
			return '';
		}
		$out = '';
		foreach ($d as $i => $x) {
			$out .= '<span class="pg-art__d pg-art__d--' . ($i + 1) . '">' . $this->img($x['src']) . '</span>';
		}
		return '<div class="pg-art pg-art--' . count($d) . '" aria-hidden="true"><span class="pg-art__disc"></span>' . $out . '</div>';
	}

	/** The banded page header. */
	public function pg_head(string $inner, ?string $art = null): string {
		return '<section class="pg-hero pg-hero--band"><div class="wrap pg-band"><div class="pg-band__copy">' . $inner . '</div>' . ($art ?? $this->pg_art()) . '</div></section>';
	}

	/** The look's motif glyph as an inline SVG. */
	public function motif(string $cls): string {
		$glyphs = (array) ($this->look['glyphs'] ?? array());
		$all = self::glyphs();
		$g = (string) ($glyphs[0] ?? '');
		if ($g === '' || empty($all[$g])) {
			return '';
		}
		return '<svg class="motif ' . $this->a($cls) . '" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . self::safe_svg((string) $all[$g]) . '</svg>';
	}

	public static function glyphs(): array {
		static $g = null;
		if ($g === null) {
			$file = TT_Looks::dir() . 'glyphs.json';
			$g = is_readable($file) ? (array) json_decode((string) file_get_contents($file), true) : array();
		}
		return $g;
	}

	/** Glyphs ship with the theme; still, only allow plain shape elements. */
	private static function safe_svg(string $svg): string {
		return function_exists('wp_kses') ? wp_kses($svg, array(
			'path' => array('d' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true),
			'circle' => array('cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true),
			'rect' => array('x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'fill' => true),
			'ellipse' => array('cx' => true, 'cy' => true, 'rx' => true, 'ry' => true, 'fill' => true),
			'line' => array('x1' => true, 'y1' => true, 'x2' => true, 'y2' => true),
			'polyline' => array('points' => true, 'fill' => true), 'polygon' => array('points' => true, 'fill' => true),
			'g' => array('fill' => true, 'stroke' => true),
		)) : (string) preg_replace('/<(?!\/?(path|circle|rect|ellipse|line|polyline|polygon|g)\b)[^>]*>|\son\w+="[^"]*"/i', '', $svg);
	}
}
