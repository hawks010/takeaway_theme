<?php
/**
 * Master-site guard. Client setup (WP-CLI commands, and the future "Set" wizard) must never run on the
 * Inkfire master, or on a copy whose domain has not been replaced yet. The master host is built in, so
 * clearing the tt_master_host option cannot unlock it; the option only adds more masters.
 *
 * @package TakeawayTheme
 */

defined('ABSPATH') || exit;

final class TT_Site_Guard {
	const MASTER_HOSTS = array('takeaway.inkfire.dev', 'takeaway.inkfire.co.uk');

	private static function host(string $h): string {
		$h = strtolower(trim($h));
		$h = (string) preg_replace('/:\d+$/', '', $h);
		return rtrim($h, '.');
	}

	public static function masters(): array {
		$extra = array_filter(array_map(array(__CLASS__, 'host'), preg_split('/[\s,]+/', (string) get_option('tt_master_host', ''))));
		return array_values(array_unique(array_merge(self::MASTER_HOSTS, $extra)));
	}

	/** The site's own host, from the stored home URL (what search-replace changes). */
	public static function home_host(): string {
		$home = (string) get_option('home', '');
		if ($home === '' && function_exists('home_url')) {
			$home = home_url();
		}
		return self::host((string) wp_parse_url($home, PHP_URL_HOST));
	}

	public static function site_host(): string {
		return self::host((string) wp_parse_url((string) get_option('siteurl', ''), PHP_URL_HOST));
	}

	/** WP-CLI can infer HTTP_HOST from home. Compare siteurl independently for CLI runs. */
	public static function request_host(): string {
		if (defined('WP_CLI') && WP_CLI) {
			return self::site_host();
		}
		return isset($_SERVER['HTTP_HOST']) ? self::host((string) wp_unslash($_SERVER['HTTP_HOST'])) : self::site_host();
	}

	public static function is_master(): bool {
		$m = self::masters();
		foreach (array(self::home_host(), self::request_host(), self::site_host()) as $host) {
			if (in_array($host, $m, true) || in_array(preg_replace('/^www\./', '', $host), $m, true)) return true;
		}
		return false;
	}

	/** @return true|WP_Error */
	public static function check() {
		if (self::is_master()) {
			return new WP_Error('tt_master', sprintf('This is the Inkfire master site (%s). Duplicate it to the client’s domain first, then run setup there.', self::home_host()));
		}
		if (self::home_host() === '' || !filter_var(self::home_host(), FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
			|| self::site_host() !== self::home_host() || self::request_host() !== self::home_host()
			|| (!(defined('WP_CLI') && WP_CLI) && empty($_SERVER['HTTP_HOST']))) {
			return new WP_Error('tt_domain_not_replaced', sprintf('This copy still points at %1$s but is being opened on %2$s. Run a search-replace of the old domain first.', self::home_host() ?: 'no domain', self::request_host()));
		}
		return true;
	}
}
