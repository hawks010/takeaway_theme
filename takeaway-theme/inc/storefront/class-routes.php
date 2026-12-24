<?php
/**
 * Routing: sends the storefront pages (home, menu, about, contact, journal) to the renderer when a look
 * is applied, and leaves every other request (policies, account, cart, checkout) to normal templates.
 *
 * @package TakeawayTheme
 */

defined('ABSPATH') || exit;

final class TT_Routes {
	const PAGES = array('menu' => 'menu', 'about' => 'about', 'contact' => 'contact', 'journal' => 'journal');
	const POLICY_ANCHORS = array('privacy', 'cookies', 'terms', 'delivery', 'refunds', 'accessibility');

	public static function init(): void {
		add_action('init', array(__CLASS__, 'rewrites'));
		add_filter('query_vars', array(__CLASS__, 'query_vars'));
		add_filter('request', array(__CLASS__, 'browse_request'));
		add_filter('redirect_canonical', array(__CLASS__, 'browse_canonical'));
		add_filter('woocommerce_checkout_coupon_message', array(__CLASS__, 'coupon_message'));
		add_action('woocommerce_login_form_end', array(__CLASS__, 'checkout_login_return_field'));
		add_filter('woocommerce_registration_redirect', array(__CLASS__, 'account_registration_return'));
		add_action('template_redirect', array(__CLASS__, 'native_cache_policy'), 1);
		add_action('template_redirect', array(__CLASS__, 'native_legacy_redirect'), 5);
		add_filter('document_title_parts', array(__CLASS__, 'native_title'));
		add_filter('wp_inline_script_attributes', array(__CLASS__, 'native_inline_script_attributes'));
		add_filter('script_loader_tag', array(__CLASS__, 'native_script_tag'), 10, 2);
		add_action('template_redirect', array(__CLASS__, 'template_redirect'), 20);
		add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'), 20);
		add_action('after_switch_theme', 'flush_rewrite_rules');
	}

	/** Resolve Browse beneath the configured shop page, including existing installs. */
	public static function browse_request(array $vars): array {
		global $wp;
		if (!TT_Store::look()) return $vars;
		$shop = (int) get_option('woocommerce_shop_page_id');
		$uri = $shop > 0 ? get_page_uri($shop) : '';
		if ($uri && trim($wp->request, '/') === $uri . '/browse') {
			return array('page_id' => $shop, 'tt_view' => 'browse');
		}
		return $vars;
	}

	public static function browse_canonical($redirect) {
		if (self::native_core() && self::native_path() !== '') return false;
		$view = get_query_var('tt_view');
		return (($view === 'browse' && TT_Store::look()) || ($view === 'footer-layouts' && TT_Store::master_preview_host())) ? false : $redirect;
	}

	/** /journal/ and /journal/{slug}/ work even without a WordPress page or posts. */
	public static function rewrites(): void {
		add_rewrite_rule('^journal/?$', 'index.php?tt_view=journal', 'top');
		add_rewrite_rule('^journal/([a-z0-9-]+)/?$', 'index.php?tt_view=journal&tt_post=$matches[1]', 'top');
		if (TT_Store::master_preview_host()) {
			add_rewrite_rule('^footer-layouts/?$', 'index.php?tt_view=footer-layouts', 'top');
		}
	}

	public static function query_vars(array $vars): array {
		$vars[] = 'tt_view';
		$vars[] = 'tt_post';
		return $vars;
	}

	/** Explicit local native-engine opt-in; the Woo storefront remains the normal path. */
	public static function native_core(): bool {
		return defined('TOS_CORE_THEME_ENABLED') && TOS_CORE_THEME_ENABLED === true
			&& defined('TOS_CORE_THEME_BRANCH') && is_int(TOS_CORE_THEME_BRANCH) && TOS_CORE_THEME_BRANCH > 0
			&& class_exists('Inkfire\\TakeawayOS\\WordPress\\Config') && \Inkfire\TakeawayOS\WordPress\Config::coreExclusive()
			&& shortcode_exists('takeaway_os');
	}

	/** Core-owned public aliases also work before a replacement WP page is provisioned. */
	public static function native_path(): string {
		global $wp;
		$path = trim((string) ($wp->request ?? ''), '/');
		// Only established storefront aliases belong to this route table. WordPress
		// retains ownership of other pages, taxonomy archives and endpoints.
		return in_array($path, array('account', 'my-account', 'takeaway-my-account', 'menu', 'menu/browse', 'shop', 'cart', 'basket', 'checkout', 'driver', 'tracker', 'order-tracker', 'rewards', 'meal-deals', 'contact', 'takeaway-contact', 'takeaway-home'), true)
			|| TT_Native_Support::key($path) !== '' ? $path : '';
	}

	/** The storefront view for this request, or '' when another template should handle it. */
	public static function view(): string {
        if (self::native_core()) {
            $path = self::native_path();
            // Direct page-ID visits and legacy aliases use the same native screens.
            if (TT_Native_Support::current_key() !== '') return post_password_required() ? '' : 'native-support';
            if (in_array($path, array('contact', 'takeaway-contact'), true) || is_page(array('contact', 'takeaway-contact'))) return post_password_required() ? '' : 'contact';
            if ($path === 'takeaway-home' || is_page('takeaway-home')) return 'home';
            if (TT_Store::reviewing_recipe()) {
                if (get_query_var('tt_view') === 'browse' || $path === 'menu/browse') return 'browse';
                if (in_array($path, array('menu', 'shop', 'cart', 'basket', 'checkout'), true)) return 'menu';
            }
            if ($path !== '' || TT_Core_Menu::legacy_page() || is_page(array('menu', 'account', 'my-account', 'takeaway-my-account', 'driver', 'tracker', 'order-tracker', 'cart', 'basket', 'checkout', 'rewards', 'meal-deals')) || get_query_var('tt_view') === 'browse') return 'native-core';
            // A Woo source reader may still be present during migration. Its screens
            // are never allowed to become an alternate writer in exclusive mode.
            if ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout()) || (function_exists('is_account_page') && is_account_page()) || (function_exists('is_product') && is_product()) || (function_exists('is_shop') && is_shop())) return 'native-core';
        }
		$view = get_query_var('tt_view');
		if ($view === 'footer-layouts' && TT_Store::master_preview_host()) {
			return 'footer-layouts';
		}
		if (in_array($view, array('journal', 'browse'), true)) {
			return $view;
		}
		if ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout()) || (function_exists('is_account_page') && is_account_page()) || (function_exists('is_product') && is_product())) {
			return 'woo';
		}
		if (is_front_page()) {
			return 'home';
		}
		if (is_page() && is_callable(array('TTOS_Page_Manager', 'get_page_id'))) {
			$about = TTOS_Page_Manager::get_page_id('about');
			if ($about && is_page($about)) return 'about';
			$contact = TTOS_Page_Manager::get_page_id('contact');
			if ($contact && is_page($contact)) return 'contact';
			foreach (array('tracker', 'policies', 'allergens', 'delivery', 'meal_deals', 'rewards', 'policy_privacy', 'policy_cookies', 'policy_terms', 'policy_refunds', 'policy_delivery', 'policy_accessibility', 'policy_hygiene', 'policy_business') as $key) {
				$id = TTOS_Page_Manager::get_page_id($key);
				if ($id && is_page($id)) return 'woo';
			}
			$specs = TTOS_Page_Manager::specs();
			foreach (self::POLICY_ANCHORS as $anchor) {
				if (is_page($specs['policy_' . $anchor]['slug'])) return 'woo';
			}
		}
		if (function_exists('is_shop') && is_shop()) {
			return 'menu';
		}
		foreach (self::PAGES as $slug => $view) {
			if (is_page($slug)) {
				return $view;
			}
		}
		if (is_404()) {
			return TT_Store::look() ? 'not-found' : '';
		}
		// Any other WordPress page keeps its own content inside the preset's header, type and footer.
		if (is_page() && TT_Store::look() && get_page_template_slug() === '' && !post_password_required()) {
			return self::native_core() ? 'content' : 'woo';
		}
		return is_home() ? 'journal' : '';
	}

	/** Only anonymous editorial pages can opt in to the public, bounded shell. */
	public static function public_shell(): bool {
		static $eligible = null;
		if ($eligible !== null) return $eligible;
		$eligible = false;
		if (!defined('TOS_CORE_PUBLIC_CACHE_ENABLED') || TOS_CORE_PUBLIC_CACHE_ENABLED !== true
			|| !self::native_core() || !in_array(self::view(), array('home','about','journal'), true)
			|| TT_Store::master_preview_host() || !TT_Store::look() || is_user_logged_in()
			|| is_preview() || is_404() || post_password_required()
			|| ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !empty($_SERVER['QUERY_STRING'])
			|| !empty($_SERVER['HTTP_COOKIE']) || !empty($_COOKIE) || !empty($_SERVER['HTTP_AUTHORIZATION'])
			|| !empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) || !empty($_SERVER['PHP_AUTH_USER'])
			|| !empty($_SERVER['HTTP_X_WP_NONCE']) || !empty($_SERVER['HTTP_X_TOS_CSRF'])
			|| (defined('DONOTCACHEPAGE') && DONOTCACHEPAGE)
			|| class_exists('WooCommerce') || class_exists('TTOS_Operations')) return false;
		// The van home embeds the live Core stop/alert workspace. Keep this route private
		// even for anonymous visits; static map artwork and all other editorial screens retain normal caching.
		if (self::view() === 'home' && (TT_Store::look()['key'] ?? '') === 'van') return false;
		$metadata = TT_Core_Menu::discovery();
		if ($metadata === null) return false;
		// Moderated review text and connected social media can be withdrawn. Their
		// home pages keep the live rendering path, even when cache is commissioned.
		if (self::view() === 'home' && ($metadata['reviews_enabled'] || (TT_Store::site()['home']['reelSource'] ?? '') === 'connected')) return false;
		return $eligible = true;
	}

	public static function native_cache_policy(): void {
		if (!self::native_core() || self::view() === '' || !TT_Store::look() || self::public_shell()) return;
		self::native_no_cache();
	}

	private static function native_no_cache(): void {
		nocache_headers();
		do_action('litespeed_control_set_nocache', 'Native Takeaway storefront trading and account state');
	}

	/** Respect later plugin privacy signals, even after the editorial shell has rendered. */
	private static function finish_public_shell(string $html): void {
		$private = headers_sent() || (defined('DONOTCACHEPAGE') && DONOTCACHEPAGE) || http_response_code() !== 200;
		foreach (headers_list() as $header) {
			if (stripos($header, 'Set-Cookie:') === 0
				|| (stripos($header, 'Cache-Control:') === 0 && preg_match('/private|no-store|no-cache/i', $header))) $private = true;
		}
		// Abort on any third-party CSRF token/nonce in the finished document. Empty
		// configuration fields do not contain a token; any nonempty value is private.
		if (preg_match('/(?:[?&]|&amp;)[a-z0-9_-]*(?:nonce|csrf)[a-z0-9_-]*=[a-z0-9_-]+|\b(?:data-)?(?:nonce|csrf)=["\'][^"\']+|name=["\'][^"\']*(?:nonce|csrf)[^"\']*["\']|["\'][^"\']*(?:nonce|csrf)[^"\']*["\']\s*:\s*["\'][^"\']+/i', $html)) $private = true;
		if ($private) {
			self::native_no_cache();
		} else {
			header('Cache-Control: public, max-age=0, s-maxage=60, must-revalidate');
			header('Vary: Cookie, Authorization, X-WP-Nonce, X-TOS-CSRF', false);
			// LiteSpeed keeps its own normal exclusions for signed-in cookies and
			// private pages. Do not use force-public or force-cacheable.
			do_action('litespeed_control_set_cacheable', 'Anonymous Takeaway editorial shell');
			do_action('litespeed_control_set_ttl', 60);
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- completed escaped document.
	}

	public static function native_title(array $parts): array {
		if (!self::native_core()) return $parts;
		if (self::view() === 'native-support') {
			$parts['title'] = TT_Native_Support::title(TT_Native_Support::current_key());
			unset($parts['tagline']);
			return $parts;
		}
		if (self::view() !== 'native-core') return $parts;
		$titles = array('menu' => __('Menu', 'takeaway-theme'), 'account' => __('My account', 'takeaway-theme'), 'driver' => __('Driver workspace', 'takeaway-theme'), 'rewards' => __('Rewards', 'takeaway-theme'), 'meal-deals' => __('Meal deals', 'takeaway-theme'));
		$parts['title'] = $titles[TT_Core_Menu::screen()] ?? $parts['title'];
		unset($parts['tagline']);
		return $parts;
	}

	private static function bridge_handles(): array {
		return array('tt-core-dish', 'tt-native-support', 'tt-storefront-basket', 'tt-storefront', 'takeaway-theme');
	}

	/** Keep inline boot configuration synchronous before the dependency-ordered scripts. */
	public static function native_inline_script_attributes(array $attributes): array {
		if (!self::native_core()) return $attributes;
		foreach (self::bridge_handles() as $handle) {
			if (str_starts_with((string) ($attributes['id'] ?? ''), $handle . '-js-')) {
				$attributes['data-no-optimize'] = '1';
				$attributes['data-no-defer'] = '1';
				break;
			}
		}
		return $attributes;
	}

	public static function native_script_tag(string $tag, string $handle): string {
		if (!self::native_core() || !in_array($handle, self::bridge_handles(), true)) return $tag;
		$html = new WP_HTML_Tag_Processor($tag);
		while ($html->next_tag('SCRIPT')) {
			$html->set_attribute('data-no-optimize', '1');
			$html->set_attribute('data-no-defer', '1');
		}
		return $html->get_updated_html();
	}

	/** Retired commerce links are handled only when Core owns checkout. */
	public static function native_legacy_redirect(): void {
		if (!self::native_core() || !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', array('GET', 'HEAD'), true)) return;
		global $wp;
		$request = trim((string) ($wp->request ?? ''), '/');
		if ($request === '' && is_page() && !is_front_page()) $request = trim((string) get_page_uri(get_queried_object_id()), '/');
		$paths = array('myaccount'=>array('my-account','takeaway-my-account','account'),'checkout'=>array('checkout'),'shop'=>array('shop','menu/browse'),'cart'=>array('basket','cart'));
		foreach ($paths as $key => $defaults) {
			$id = (int) get_option('woocommerce_' . $key . '_page_id');
			if ($id > 0 && get_post_status($id) === 'publish' && ($path = get_page_uri($id))) $paths[$key][] = trim($path, '/');
		}
		$destination = '';
		// Tracker links are account-owned. Retire old bearer keys rather than
		// forwarding them to a new page or accepting them as authentication.
		if (in_array($request, array('tracker', 'order-tracker'), true)) {
			$destination = home_url('/account/') . '#tos-orders';
			$legacy = $_GET['ttos_order_id'] ?? null;
			if (is_string($legacy) && preg_match('/^[1-9][0-9]{0,14}$/D', $legacy)) $destination = add_query_arg('legacy_order', $legacy, home_url('/account/')) . '#tos-archived-orders';
		}
		if (in_array($request, array_unique($paths['cart']), true)) $destination = home_url('/checkout/') . '#tos-basket';
		if ($request !== 'checkout' && in_array($request, array_unique($paths['checkout']), true)) $destination = home_url('/checkout/');
		if ($request === 'takeaway-contact') $destination = home_url('/contact/');
		if ($request === 'takeaway-home') $destination = home_url('/');
		foreach (array_unique($paths['myaccount']) as $base) {
			if ($request === $base) {
				$tab = $_GET['tt_account'] ?? null;
				$tabs = array('orders'=>'tos-orders','edit-account'=>'tos-contact-details','edit-address'=>'tos-addresses','tt-address-book'=>'tos-addresses','tt-preferences'=>'tos-contact-details','payment-methods'=>'tos-payment-methods');
				if (is_string($tab) && isset($tabs[$tab])) $destination = home_url('/account/') . '#' . $tabs[$tab];
				elseif ($base !== 'account') $destination = home_url('/account/');
				break;
			}
			if (!str_starts_with($request, $base . '/')) continue;
			$endpoint = substr($request, strlen($base) + 1);
			$sections = array('orders'=>'tos-orders','downloads'=>'tos-archived-orders','payment-methods'=>'tos-payment-methods','add-payment-method'=>'tos-payment-methods','edit-account'=>'tos-contact-details','edit-address'=>'tos-addresses','tt-address-book'=>'tos-addresses','tt-preferences'=>'tos-contact-details','lost-password'=>'','customer-logout'=>'');
			foreach ($sections as $name => $anchor) {
				$custom = get_option('woocommerce_myaccount_' . str_replace('-', '_', $name) . '_endpoint', $name);
				$aliases = array($name);
				if (is_string($custom) && preg_match('/^[a-z0-9-]+$/D',$custom)) $aliases[] = $custom;
				if ($name === 'edit-address') foreach ($aliases as $alias) {$aliases[] = $alias . '/billing'; $aliases[] = $alias . '/shipping';}
				if (in_array($endpoint,$aliases,true)) {
					$destination = home_url('/account/') . ($anchor ? '#' . $anchor : '');
					if ($name === 'lost-password') $destination = wp_lostpassword_url();
					if ($name === 'customer-logout' && is_user_logged_in() && is_string($_GET['_wpnonce']??null) && wp_verify_nonce($_GET['_wpnonce'],'customer-logout')) $destination = wp_logout_url(home_url('/'));
					break 2;
				}
			}
			$view = get_option('woocommerce_myaccount_view_order_endpoint', 'view-order');
			foreach (array_unique(array('view-order', is_string($view) ? $view : 'view-order')) as $slug) {
				if (preg_match('~^'.preg_quote($slug,'~').'/([1-9][0-9]{0,14})$~D',$endpoint,$match)) {
					$destination = add_query_arg('legacy_order',$match[1],home_url('/account/')) . '#tos-archived-orders';
					break 2;
				}
			}
		}
		$payment_endpoints = array('order-pay', 'order-received');
		foreach (array('woocommerce_checkout_pay_endpoint', 'woocommerce_checkout_order_received_endpoint') as $option) {
			$custom = get_option($option, '');
			if (is_string($custom) && preg_match('/^[a-z0-9-]+$/D', $custom)) $payment_endpoints[] = $custom;
		}
		$payment_pattern = implode('|', array_map(static fn($slug) => preg_quote($slug, '~'), array_unique($payment_endpoints)));
		foreach (array_unique($paths['checkout']) as $base) {
			if (preg_match('~^'.preg_quote($base,'~').'/(?:'.$payment_pattern.')/[1-9][0-9]*$~D',$request)) {
				$destination = add_query_arg('legacy_payment','review',home_url('/account/')) . '#tos-orders';
				break;
			}
		}
		if ($destination === '' && in_array($request,array_unique($paths['shop']),true) && $request !== 'menu' && !($request === 'menu/browse' && TT_Store::reviewing_recipe())) $destination = home_url('/menu/');
		if ($destination === '' && function_exists('is_product') && is_product()) $destination = home_url('/menu/');
		// A business may have renamed a legacy generated page without retaining
		// the old Woo page option. Only a single known retired shortcode can
		// establish an alias; authored pages retain all their own content.
		if ($destination === '' && is_page() && !post_password_required()) {
			$post = get_queried_object();
			$markup = $post instanceof WP_Post && $post->post_status === 'publish' ? trim(wp_strip_all_tags($post->post_content)) : '';
			$legacy_pages = array(
				'woocommerce_cart'=>'checkout/#tos-basket', 'woocommerce_checkout'=>'checkout/',
				'woocommerce_my_account'=>'account/', 'takeaway_customer_portal'=>'account/',
				'takeaway_order_tracker'=>'account/#tos-orders', 'takeaway_contact'=>'contact/',
				'takeaway_menu'=>'menu/', 'takeaway_home_blocks'=>'',
			);
			if (preg_match('/^\[([a-z_]+)\s*\]$/D', $markup, $matches) && array_key_exists($matches[1], $legacy_pages)) {
				$target = $legacy_pages[$matches[1]];
				if (trim((string) strtok($target, '#'), '/') !== $request) $destination = home_url('/' . $target);
			}
		}
		if ($destination !== '') {
			$language = $_GET['tos_lang'] ?? null;
			if (is_string($language) && in_array($language, array('en', 'es', 'zh'), true) && !str_contains($destination, 'wp-login.php')) $destination = add_query_arg('tos_lang', $language, $destination);
			$look = $_GET['tt_look'] ?? null;
			if (is_string($look) && current_user_can('manage_options') && TT_Looks::get(sanitize_key(wp_unslash($look))) && !str_contains($destination,'wp-login.php')) {
				$destination = add_query_arg('tt_look',sanitize_key(wp_unslash($look)),$destination);
			}
			nocache_headers();
			wp_safe_redirect($destination,302);
			exit;
		}
	}

	public static function template_redirect(): void {
		if (TT_Store::master_preview_host() && current_user_can('manage_options')) {
			nocache_headers();
		}
		if (in_array(self::view(), array('browse', 'menu'), true) && function_exists('WC') && WC()->session && WC()->session->has_session()) {
			nocache_headers();
			do_action('litespeed_control_set_nocache', 'Takeaway catalogue order preference');
		}
		if (!self::native_core() && function_exists('is_checkout') && is_checkout() && !is_wc_endpoint_url()
			&& !is_user_logged_in() && TT_Store::look() && WC()->cart && !WC()->cart->is_empty()
			&& WC()->checkout()->is_registration_required() && !WC()->checkout()->is_registration_enabled()) {
			nocache_headers();
			wp_safe_redirect(add_query_arg(array('tt_from' => 'checkout'), wc_get_page_permalink('myaccount')));
			exit;
		}
		$account_return = self::native_core() ? '' : self::account_return_destination();
		if ($account_return !== '' && is_user_logged_in()) {
			wp_safe_redirect($account_return);
			exit;
		}
		$policy = self::native_core() ? '' : self::policy_destination();
		if ($policy !== '') {
			wp_safe_redirect($policy, 302);
			exit;
		}
		$view = self::view();
		if ($view === 'footer-layouts') {
			add_filter('wp_robots', 'wp_robots_no_robots');
		}
		if ($view !== '' && $view !== 'home' && self::maybe_render($view)) {
			exit;
		}
	}

	public static function policy_destination(): string {
		if (!is_page() || !TT_Store::look() || !class_exists('TTOS_Page_Manager')) {
			return '';
		}
		$overview = TTOS_Page_Manager::get_page_id('policies');
		if (!$overview || is_page($overview) || get_post_status($overview) !== 'publish') {
			return '';
		}
		$specs = TTOS_Page_Manager::specs();
		foreach (self::POLICY_ANCHORS as $anchor) {
			$key = 'policy_' . $anchor;
			$spec = $specs[$key];
			$id = TTOS_Page_Manager::get_page_id($key);
			if ($id && is_page($id) && TTOS_Page_Manager::content_ready($id, $key, $spec)) {
				return get_permalink($overview) . '#' . $anchor;
			}
			if (is_page($spec['slug']) && TT_Store::master_preview_host()) {
				return get_permalink($overview) . '#' . $anchor;
			}
		}
		return '';
	}

	public static function uses_account_entry(): bool {
		return function_exists('is_account_page') && is_account_page()
			&& !is_user_logged_in() && (bool) TT_Store::look();
	}

	private static function account_return_destination(): string {
		if (!function_exists('is_account_page') || !is_account_page() || is_wc_endpoint_url() || !TT_Store::look()) return '';
		$from = $_GET['tt_from'] ?? '';
		if ($from === 'checkout') return wc_get_checkout_url();
		return $from === 'order' ? (new TT_Renderer())->url('browse') : '';
	}

	public static function checkout_login_return_field(): void {
		$url = self::account_return_destination();
		if ($url !== '') {
			echo '<input type="hidden" name="redirect" value="' . esc_url($url) . '">';
		}
	}

	public static function account_registration_return(string $redirect): string {
		return self::account_return_destination() ?: $redirect;
	}

	public static function checkout_login_link(): void {
		if (is_user_logged_in() || get_option('woocommerce_enable_checkout_login_reminder') !== 'yes') return;
		$url = add_query_arg(array('tt_from' => 'checkout'), wc_get_page_permalink('myaccount'));
		echo '<p class="woo-shell__login"><a href="' . esc_url($url) . '">' . esc_html__('Sign in to your account', 'takeaway-theme') . '</a></p>';
	}

	public static function checkout_details_start(): void {
		echo '<div class="woo-checkout-details">';
	}

	public static function checkout_details_end(): void {
		echo '</div>';
	}

	public static function checkout_summary_start(): void {
		echo '<section class="woo-checkout-summary" aria-labelledby="order_review_heading">';
	}

	public static function checkout_summary_end(): void {
		echo '</section>';
	}

	public static function basket_thumbnail(string $thumbnail, array $item): string {
		if ($thumbnail !== '' && strpos($thumbnail, 'woocommerce-placeholder') === false) {
			return $thumbnail;
		}
		$renderer = new TT_Renderer();
		$product = $item['data'];
		/* translators: %s is the product name. */
		$label = sprintf(__('View %s', 'takeaway-theme'), $product->get_name());
		return $renderer->photo_placeholder() . '<span class="sr">' . $renderer->e($label) . '</span>';
	}

	/** Keep the visible WooCommerce label as the accessible name in the new theme. */
	public static function coupon_message(string $message): string {
		if (!TT_Store::look()) {
			return $message;
		}
		$html = new WP_HTML_Tag_Processor($message);
		if ($html->next_tag(array('tag_name' => 'A', 'class_name' => 'showcoupon'))) {
			$html->remove_attribute('aria-label');
		}
		return $html->get_updated_html();
	}

	/** Print a whole storefront document for $view. False (and no output) when no look is applied. */
	public static function maybe_render(string $view): bool {
		if ($view === '' || !TT_Store::look()) {
			return false;
		}
		$args = array();
		if (in_array($view, array('menu', 'browse'), true) && self::native_core() && TT_Store::reviewing_recipe() && self::native_path() !== '') {
            global $wp_query; $wp_query->is_404 = false; status_header(200); nocache_headers();
        }
		if (self::native_core() && in_array($view, array('native-core', 'native-support', 'contact'), true) && self::native_path() !== '' && !post_password_required()) {
			global $wp_query; $wp_query->is_404 = false; status_header(200); nocache_headers();
		}
		if ($view === 'native-core') {
			nocache_headers();
			$args['native_screen'] = TT_Core_Menu::screen();
		}
		if ($view === 'journal') {
			$args['slug'] = sanitize_title((string) get_query_var('tt_post'));
			if ($args['slug'] !== '' && !TT_Renderer::journal_has_post($args['slug'])) {
				status_header(404);
				nocache_headers();
				$args['missing'] = true;
			}
		}
		if ($view === 'woo') {
			if (function_exists('is_cart') && is_cart()) {
				add_filter('woocommerce_cart_item_thumbnail', array(__CLASS__, 'basket_thumbnail'), 10, 2);
				if (class_exists('TTOS_WooCommerce')) {
					$recommendations = array('TTOS_WooCommerce', 'cart_recommendations');
					remove_action('woocommerce_cart_collaterals', $recommendations, 5);
					add_action('woocommerce_after_cart', $recommendations, 20);
				}
			}
			if (function_exists('is_checkout') && is_checkout() && !is_wc_endpoint_url()) {
				remove_action('woocommerce_before_checkout_form', 'woocommerce_checkout_login_form', 10);
				add_action('woocommerce_before_checkout_form', array(__CLASS__, 'checkout_login_link'), 10);
				add_action('woocommerce_checkout_before_customer_details', array(__CLASS__, 'checkout_details_start'), 0);
				add_action('woocommerce_checkout_after_customer_details', array(__CLASS__, 'checkout_details_end'), 99);
				add_action('woocommerce_checkout_before_order_review_heading', array(__CLASS__, 'checkout_summary_start'));
				add_action('woocommerce_checkout_after_order_review', array(__CLASS__, 'checkout_summary_end'));
			}
			$args['title'] = (string) get_the_title((int) get_queried_object_id());
			if (function_exists('is_product') && is_product() && function_exists('woocommerce_content')) {
				ob_start();
				woocommerce_content();
				$args['content'] = '<div class="woocommerce">' . ob_get_clean() . '</div>';
			} else {
				// Render the existing WooCommerce blocks and shortcodes before wp_head so their assets enqueue.
				$args['content'] = (string) apply_filters('the_content', (string) get_post_field('post_content', (int) get_queried_object_id()));
			}
		}
		if ($view === 'content') {
			$args['title'] = (string) get_the_title((int) get_queried_object_id());
			$args['content'] = (string) apply_filters('the_content', (string) get_post_field('post_content', (int) get_queried_object_id()));
		}
		if ($view === 'native-support') $args['support_key'] = TT_Native_Support::current_key();
		$html = TT_Renderer::page($view === 'menu' ? 'menu-landing' : $view, $args);
		if ($html === '') {
			return false;
		}
		$b = TT_Renderer::body_attrs($view);
		$attrs = ' class="' . esc_attr(implode(' ', $b['class'])) . '"';
		foreach (array('data-preset', 'data-skin', 'data-mood', 'data-hero-ink', 'style') as $k) {
			$attrs .= ' ' . $k . '="' . esc_attr((string) $b[$k]) . '"';
		}
		$public_shell = self::public_shell();
		if ($public_shell) {
			$attrs .= ' data-public-shell="true"';
			ob_start();
		}
		echo '<!doctype html><html ';
		language_attributes();
		echo '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="' . esc_attr((string) $b['theme-color']) . '">';
		wp_head();
		echo '</head><body' . $attrs . '>';
		wp_body_open();
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every view escapes its own output.
		wp_footer();
		echo '</body></html>';
		if ($public_shell) self::finish_public_shell((string) ob_get_clean());
		return true;
	}

	/** Storefront styles and the look's fonts, only on storefront pages. */
	public static function enqueue(): void {
		if (self::view() === '' || !TT_Store::look()) {
			return;
		}
		$ver = defined('TTHEME_VERSION') ? TTHEME_VERSION : null;
		$base = trailingslashit(get_template_directory_uri()) . 'assets/css/';
		$css_version = (string) filemtime(get_template_directory() . '/assets/css/storefront.css');
		wp_enqueue_style('tt-storefront-base', $base . 'storefront-base.css', array(), (string) filemtime(get_template_directory() . '/assets/css/storefront-base.css'));
		wp_enqueue_style('tt-storefront', $base . 'storefront.css', array('tt-storefront-base'), $css_version);
		wp_enqueue_style('tt-storefront-layouts', $base . 'storefront-layouts.css', array('tt-storefront'), (string) filemtime(get_template_directory() . '/assets/css/storefront-layouts.css'));
		wp_enqueue_style('tt-storefront-header', $base . 'storefront-header.css', array('tt-storefront-layouts'), (string) filemtime(get_template_directory() . '/assets/css/storefront-header.css'));
		if (self::view() === 'home') {
			$preset = TT_Store::look()['key'];
			if (in_array($preset, array('crispy-wok', 'hot-fold'), true)) {
				$sheet = $preset . '.css';
				wp_enqueue_style('tt-' . $preset, $base . $sheet, array('tt-home-openings'), (string) filemtime(get_template_directory() . '/assets/css/' . $sheet));
			}
			if ($preset === 'chippy') {
				wp_enqueue_style('tt-golden-haddock', $base . 'golden-haddock.css', array('tt-home-openings'), (string) filemtime(get_template_directory() . '/assets/css/golden-haddock.css'));
			}
			wp_enqueue_style('tt-home-openings', $base . 'home-openings.css', array('tt-storefront-header'), (string) filemtime(get_template_directory() . '/assets/css/home-openings.css'));
		}
		if ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout())) {
			wp_enqueue_style('tt-storefront-ordering', $base . 'storefront-ordering.css', array('tt-storefront-header'), (string) filemtime(get_template_directory() . '/assets/css/storefront-ordering.css'));
		}
		if (self::view() === 'menu' || (self::view() === 'native-core' && in_array(TT_Core_Menu::screen(), array('menu','meal-deals'), true))) {
			wp_enqueue_style('tt-menu-hub', $base . 'menu-hub.css', array('tt-storefront-header'), (string) filemtime(get_template_directory() . '/assets/css/menu-hub.css'));
		}
		if (self::native_core()) {
			wp_enqueue_style('tt-native-core', $base . 'native-core.css', array('tt-storefront-header'), (string) filemtime(get_template_directory() . '/assets/css/native-core.css'));
			if (self::view() === 'native-support' && TT_Native_Support::current_key() === 'delivery-checker' && !TT_Store::reviewing_recipe()) {
				wp_enqueue_script('tt-native-support', trailingslashit(get_template_directory_uri()) . 'assets/js/native-support.js', array(), (string) filemtime(get_template_directory() . '/assets/js/native-support.js'), true);
			}
		}
		// Newer looks carry their own sheet, and a hero toy for the home page.
		$look_key = sanitize_key(TT_Store::look()['key']);
		$own = get_template_directory() . '/assets/css/looks/' . $look_key . '.css';
		if (is_file($own)) {
			wp_enqueue_style('tt-look-' . $look_key, $base . 'looks/' . $look_key . '.css', array(self::view() === 'home' ? 'tt-home-openings' : 'tt-storefront-header'), (string) filemtime($own));
		}
		$toy = get_template_directory() . '/assets/js/looks/' . $look_key . '.js';
		if (self::view() === 'home' && is_file($toy)) {
			wp_enqueue_script('tt-look-' . $look_key, trailingslashit(get_template_directory_uri()) . 'assets/js/looks/' . $look_key . '.js', array(), (string) filemtime($toy), array('in_footer' => true, 'strategy' => 'defer'));
		}
		// Every page shares one set of preset treatments. Home has its own sheets, except Hot Fold.
		if (self::view() !== 'home' || TT_Store::look()['key'] === 'hot-fold') {
			$pages = 'preset-pages.css';
			wp_enqueue_style('tt-preset-pages', $base . $pages, array('tt-storefront-header'), (string) filemtime(get_template_directory() . '/assets/css/' . $pages));
		}
		wp_enqueue_style('tt-storefront-font', trailingslashit(get_template_directory_uri()) . 'assets/fonts/storefront/fonts.css', array(), $ver);
	}
}
