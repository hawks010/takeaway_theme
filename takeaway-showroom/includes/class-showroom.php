<?php

defined('ABSPATH') || exit;

/**
 * Showroom routing: the landing page on the front page and the live demos at /demo/{look}/.
 *
 * The demos are the storefront prototype served unchanged from /demo/ in this plugin, so every
 * look is shown exactly as designed. Phase 2 rebuilds the looks inside Takeaway Theme.
 */
final class TSR_Showroom {
	const QUERY_VAR = 'tsr_demo';
	const ASSET_VAR = 'tsr_asset';
	const FRONT_OPTION = 'tsr_use_as_front_page';

	/** @var array<int, array<string, mixed>>|null */
	private static $presets = null;

	public static function hooks(): void {
		add_action('init', array(__CLASS__, 'rewrites'));
		add_filter('query_vars', array(__CLASS__, 'query_vars'));
		add_action('template_redirect', array(__CLASS__, 'maybe_render_demo'), 1);
		add_filter('template_include', array(__CLASS__, 'landing_template'), 99);
		add_action('wp_enqueue_scripts', array(__CLASS__, 'landing_assets'), 999);
		add_filter('document_title_parts', array(__CLASS__, 'landing_title'));
		// SEO plugins (Rank Math on takeaway.inkfire.dev) replace the title outright, so set it there too.
		add_filter('pre_get_document_title', array(__CLASS__, 'landing_title_string'), 99);
		add_filter('rank_math/frontend/title', array(__CLASS__, 'landing_title_string'), 99);
		add_filter('rank_math/opengraph/facebook/og_title', array(__CLASS__, 'landing_title_string'), 99);
		add_filter('rank_math/opengraph/twitter/twitter_title', array(__CLASS__, 'landing_title_string'), 99);
	}

	public static function activate(): void {
		// Off by default: the demos work at once, and the landing page only replaces the home page
		// when someone turns it on (wp option update tsr_use_as_front_page 1). Admins can preview it at /?tsr_preview=1.
		if (get_option(self::FRONT_OPTION, null) === null) {
			add_option(self::FRONT_OPTION, '0');
		}
		self::rewrites();
		flush_rewrite_rules(false);
		self::ensure_htaccess();
	}

	/**
	 * Put the /demo-assets/ rewrite at the top of .htaccess, ahead of the WordPress block,
	 * so demo files are served by the web server without exposing the plugin path.
	 */
	public static function ensure_htaccess(): void {
		$file = ABSPATH . '.htaccess';
		$now = is_readable($file) ? (string) file_get_contents($file) : '';
		if (strpos($now, '# BEGIN Takeaway demo assets') !== false || !is_writable($file)) {
			return;
		}
		$dir = trim((string) wp_parse_url(TSR_URL, PHP_URL_PATH), '/');
		$block = "# BEGIN Takeaway demo assets\n<IfModule mod_rewrite.c>\nRewriteEngine On\n"
			. 'RewriteRule ^demo-assets/ui/(demo-bar\\.(?:css|js))$ /' . $dir . "/assets/$1 [L]\n"
			. 'RewriteRule ^demo-assets/([A-Za-z0-9/_.-]+\\.(?:css|js|webp|png|jpe?g|avif|svg|woff2?|json))$ /' . $dir . "/demo/$1 [L]\n"
			. "</IfModule>\n# END Takeaway demo assets\n\n";
		file_put_contents($file, $block . $now);
	}

	/** Stream one demo file when the .htaccess rewrite is missing. Static files from the demo folder only. */
	private static function serve_asset(string $rel): void {
		$types = array('css' => 'text/css', 'js' => 'text/javascript', 'webp' => 'image/webp', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'avif' => 'image/avif', 'svg' => 'image/svg+xml', 'woff2' => 'font/woff2', 'woff' => 'font/woff', 'json' => 'application/json');
		$ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
		$root = strpos($rel, 'ui/') === 0 ? TSR_DIR . 'assets/' : TSR_DIR . 'demo/';
		$path = realpath($root . (strpos($rel, 'ui/') === 0 ? substr($rel, 3) : $rel));
		$okroot = realpath($root);
		if (!isset($types[$ext]) || !preg_match('#^[A-Za-z0-9/_.-]+$#', $rel) || !$path || !$okroot || strpos($path, $okroot . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
			status_header(404);
			exit;
		}
		status_header(200);
		header('Content-Type: ' . $types[$ext]);
		header('Cache-Control: public, max-age=604800');
		readfile($path);
		exit;
	}

	public static function deactivate(): void {
		flush_rewrite_rules(false);
	}

	public static function rewrites(): void {
		add_rewrite_rule('^demo/([a-z0-9-]+)/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top');
		// Fallback only: normally /demo-assets/ is an .htaccess rewrite straight to the files (see ensure_htaccess()).
		add_rewrite_rule('^demo-assets/(.+)$', 'index.php?' . self::ASSET_VAR . '=$matches[1]', 'top');
	}

	public static function query_vars(array $vars): array {
		$vars[] = self::QUERY_VAR;
		$vars[] = self::ASSET_VAR;
		return $vars;
	}

	/** @return array<int, array<string, mixed>> */
	public static function presets(): array {
		if (self::$presets === null) {
			$raw = file_get_contents(TSR_DIR . 'includes/presets.json');
			$data = is_string($raw) ? json_decode($raw, true) : null;
			self::$presets = is_array($data) ? $data : array();
		}
		return self::$presets;
	}

	/** @return array<string, mixed>|null */
	public static function preset(string $key): ?array {
		foreach (self::presets() as $p) {
			if (isset($p['key']) && $p['key'] === $key) {
				return $p;
			}
		}
		return null;
	}

	public static function demo_url(string $key): string {
		return home_url('/demo/' . rawurlencode($key) . '/');
	}

	public static function asset_version(): string {
		$assets = array(
			'demo/index.html', 'demo/app.css', 'demo/site.css', 'demo/content.js',
			'demo/presets.js', 'demo/site.js', 'demo/app.js', 'assets/demo-bar.css', 'assets/demo-bar.js',
			'demo/demo-guard.js', 'demo/owner.js', 'demo/owner.css', 'demo/preview.css', 'demo/brand-logos-20261208/manifest.js',
			'demo/brand-logos-20261208/contrast.js', 'demo/brand-logos-20261208/brand-logos.css',
		);
		$modified = 0;
		foreach ($assets as $asset) {
			$modified = max($modified, (int) @filemtime(TSR_DIR . $asset));
		}
		return TSR_VERSION . '.' . (string) $modified;
	}

	public static function is_landing(): bool {
		if (!is_front_page() || get_query_var(self::QUERY_VAR)) {
			return false;
		}
		if (get_option(self::FRONT_OPTION, '0') === '1') {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview switch for admins.
		return isset($_GET['tsr_preview']) && current_user_can('manage_options');
	}

	/* ---------- Live demo ---------- */

	public static function maybe_render_demo(): void {
		// The gallery is the demo index. Individual shop URLs keep their own routes.
		if (in_array($_SERVER['REQUEST_METHOD'] ?? '', array('GET', 'HEAD'), true)
			&& untrailingslashit((string) wp_parse_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH)) === untrailingslashit(wp_parse_url(home_url('/demo/'), PHP_URL_PATH))) {
			wp_safe_redirect(home_url('/#looks'), 302);
			exit;
		}

		$asset = get_query_var(self::ASSET_VAR);
		if ($asset) {
			self::serve_asset((string) $asset);
		}
		$key = get_query_var(self::QUERY_VAR);
		if (!$key) {
			return;
		}
		$key = sanitize_key((string) $key);
		$preset = self::preset($key);
		if (!$preset) {
			wp_safe_redirect(home_url('/#looks'), 302);
			exit;
		}
		$html = file_get_contents(TSR_DIR . 'demo/index.html');
		if (!is_string($html)) {
			status_header(500);
			exit;
		}
		// Demo files are served from /demo-assets/ (an .htaccess rewrite to this plugin's demo folder),
		// so the page never shows where or how the site is built.
		$base = home_url('/demo-assets/');
		$v = rawurlencode(self::asset_version());

		// Every relative stylesheet and script in the prototype loads from /demo-assets/ with one cache version.
		$html = preg_replace('#(href|src)="(?!https?:|/|\#|data:|tel:|mailto:)([a-z0-9][a-z0-9/_.-]*\.(?:css|js))(?:\?v=[^"]*)?"#i', '$1="' . esc_url($base) . '$2?v=' . $v . '"', $html);
		// Demo shops are fictional, so keep them out of search results and drop prototype-only links.
		// Build notes in HTML comments are for us, not visitors.
		$html = preg_replace('#<!--(?!\[).*?-->\s*#s', '', $html);
		$html = preg_replace('#<meta name="robots"[^>]*>#', '<meta name="robots" content="noindex, follow">', $html);
		$html = preg_replace('#\s*<link rel="(canonical|alternate|sitemap)"[^>]*>#', '', $html);

		$boot = '<script>window.TS_BASE=' . wp_json_encode($base) . ';window.TS_START_PRESET=' . wp_json_encode($key) . ';window.TSR=' . wp_json_encode(array(
			'home'    => home_url('/'),
			'demo'    => home_url('/demo/'),
			'pick'    => home_url('/?look=__KEY__#pick'),
			'presets' => array_map(static function ($p) {
				return array('key' => $p['key'], 'label' => $p['label']);
			}, self::presets()),
		)) . ';</script>';
		$html = str_replace('<script src="' . esc_url($base) . 'content.js', $boot . "\n" . '<script src="' . esc_url($base) . 'content.js', $html);
		$widths = $base . 'layout-widths.css?v=' . filemtime(TSR_DIR . 'demo/layout-widths.css');
		$html = str_replace('</head>', '<link rel="stylesheet" href="' . esc_url($base . 'ui/demo-bar.css?v=' . $v) . '">' . "\n"
			. '<link rel="stylesheet" href="' . esc_url($widths) . '">' . "\n</head>", $html);
		$html = str_replace('</body>', '<script src="' . esc_url($base . 'ui/demo-bar.js?v=' . $v) . '" defer></script>' . "\n</body>", $html);

		require_once TSR_DIR . 'includes/class-share.php';
		$html = TSR_Share::demo($html, $preset, home_url('/'));
		status_header(200);
		header_remove('X-Pingback');
		header_remove('Link');
		header('Cache-Control: no-store, max-age=0');
		header('Content-Type: text/html; charset=utf-8');
		header('X-Robots-Tag: noindex, follow');
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static prototype markup shipped with the plugin.
		exit;
	}

	/* ---------- Landing page ---------- */

	public static function landing_template(string $template): string {
		if (self::is_landing()) {
			return TSR_DIR . 'templates/landing.php';
		}
		return $template;
	}

	public static function landing_title(array $parts): array {
		if (self::is_landing()) {
			$parts = array('title' => 'Takeaway websites you can make your own', 'site' => 'Inkfire');
		}
		return $parts;
	}

	/** @param mixed $title */
	public static function landing_title_string($title) {
		return self::is_landing() ? 'Takeaway websites with online ordering | Inkfire' : $title;
	}

	public static function landing_assets(): void {
		if (!self::is_landing()) {
			return;
		}
		// The landing page is a standalone Inkfire page: drop the storefront theme and shop assets.
		foreach (array(wp_styles(), wp_scripts()) as $deps) {
			foreach ((array) $deps->queue as $handle) {
				$src = isset($deps->registered[$handle]) ? (string) $deps->registered[$handle]->src : '';
				if ($src && preg_match('#/(themes/|plugins/(takeaway-os|woocommerce)/)#', $src)) {
					wp_dequeue_style($handle);
					wp_dequeue_script($handle);
				}
			}
		}
		foreach (array('wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles') as $core) {
			wp_dequeue_style($core);
		}
		// The sales page links its own stylesheet and script (templates/landing.php, sales/).
	}
}
