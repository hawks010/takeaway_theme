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

	/** The storefront view for this request, or '' when another template should handle it. */
	public static function view(): string {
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
			return 'woo';
		}
		return is_home() ? 'journal' : '';
	}

	public static function template_redirect(): void {
		if (TT_Store::master_preview_host() && current_user_can('manage_options')) {
			nocache_headers();
		}
		if (in_array(self::view(), array('browse', 'menu'), true) && function_exists('WC') && WC()->session && WC()->session->has_session()) {
			nocache_headers();
			do_action('litespeed_control_set_nocache', 'Takeaway catalogue order preference');
		}
		if (function_exists('is_checkout') && is_checkout() && !is_wc_endpoint_url()
			&& !is_user_logged_in() && TT_Store::look() && WC()->cart && !WC()->cart->is_empty()
			&& WC()->checkout()->is_registration_required() && !WC()->checkout()->is_registration_enabled()) {
			nocache_headers();
			wp_safe_redirect(add_query_arg(array('tt_from' => 'checkout'), wc_get_page_permalink('myaccount')));
			exit;
		}
		$account_return = self::account_return_destination();
		if ($account_return !== '' && is_user_logged_in()) {
			wp_safe_redirect($account_return);
			exit;
		}
		$policy = self::policy_destination();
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
		$html = TT_Renderer::page($view === 'menu' ? 'menu-landing' : $view, $args);
		if ($html === '') {
			return false;
		}
		$b = TT_Renderer::body_attrs($view);
		$attrs = ' class="' . esc_attr(implode(' ', $b['class'])) . '"';
		foreach (array('data-preset', 'data-skin', 'data-mood', 'data-hero-ink', 'style') as $k) {
			$attrs .= ' ' . $k . '="' . esc_attr((string) $b[$k]) . '"';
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
		if (self::view() === 'menu') {
			wp_enqueue_style('tt-menu-hub', $base . 'menu-hub.css', array('tt-storefront-header'), (string) filemtime(get_template_directory() . '/assets/css/menu-hub.css'));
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
