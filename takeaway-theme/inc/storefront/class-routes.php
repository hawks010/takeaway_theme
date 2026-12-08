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

	public static function init(): void {
		add_action('init', array(__CLASS__, 'rewrites'));
		add_filter('query_vars', array(__CLASS__, 'query_vars'));
		add_filter('woocommerce_checkout_coupon_message', array(__CLASS__, 'coupon_message'));
		add_action('template_redirect', array(__CLASS__, 'template_redirect'), 20);
		add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'), 20);
		add_action('after_switch_theme', 'flush_rewrite_rules');
	}

	/** /journal/ and /journal/{slug}/ work even without a WordPress page or posts. */
	public static function rewrites(): void {
		add_rewrite_rule('^journal/?$', 'index.php?tt_view=journal', 'top');
		add_rewrite_rule('^journal/([a-z0-9-]+)/?$', 'index.php?tt_view=journal&tt_post=$matches[1]', 'top');
	}

	public static function query_vars(array $vars): array {
		$vars[] = 'tt_view';
		$vars[] = 'tt_post';
		return $vars;
	}

	/** The storefront view for this request, or '' when another template should handle it. */
	public static function view(): string {
		if (get_query_var('tt_view') === 'journal') {
			return 'journal';
		}
		if ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout()) || (function_exists('is_account_page') && is_account_page())) {
			return 'woo';
		}
		if (is_front_page()) {
			return 'home';
		}
		if (is_callable(array('TTOS_Page_Manager', 'get_page_id'))) {
			$tracker = TTOS_Page_Manager::get_page_id('tracker');
			if ($tracker && is_page($tracker)) {
				return 'woo';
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
		return is_home() ? 'journal' : '';
	}

	public static function template_redirect(): void {
		$view = self::view();
		if ($view !== '' && $view !== 'home' && self::maybe_render($view)) {
			exit;
		}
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
			// The page's own content (WooCommerce blocks or shortcodes), rendered before wp_head so its assets enqueue.
			$args['title'] = (string) get_the_title((int) get_queried_object_id());
			$args['content'] = (string) apply_filters('the_content', (string) get_post_field('post_content', (int) get_queried_object_id()));
		}
		$html = TT_Renderer::page($view, $args);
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
		wp_enqueue_style('tt-storefront-base', $base . 'storefront-base.css', array(), $ver);
		wp_enqueue_style('tt-storefront', $base . 'storefront.css', array('tt-storefront-base'), $ver);
		wp_enqueue_style('tt-storefront-font', trailingslashit(get_template_directory_uri()) . 'assets/fonts/storefront/fonts.css', array(), $ver);
	}
}
