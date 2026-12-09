<?php

defined('ABSPATH') || exit;

/**
 * Supported platform floor. Kept free of WordPress calls so the main plugin
 * file can check PHP before loading any class that needs PHP 8.2.
 */
final class TTOS_Platform {
    public const MIN_PHP = '8.2';
    public const MIN_WP = '7.1';
    public const MIN_WC = '11.3';

    /**
     * @return array<string,string> Failure messages keyed by php, wordpress, woocommerce.
     */
    public static function failures(string $php, string $wp, ?string $wc): array {
        $out = array();
        if (version_compare($php, self::MIN_PHP, '<')) {
            $out['php'] = sprintf('Takeaway OS needs PHP %s or newer. This server runs PHP %s.', self::MIN_PHP, $php);
        }
        if (version_compare($wp, self::MIN_WP, '<')) {
            $out['wordpress'] = sprintf('Takeaway OS needs WordPress %s or newer. This site runs %s.', self::MIN_WP, $wp);
        }
        if ($wc === null || $wc === '') {
            $out['woocommerce'] = sprintf('Takeaway OS needs WooCommerce %s or newer to be installed and active.', self::MIN_WC);
        } elseif (version_compare($wc, self::MIN_WC, '<')) {
            $out['woocommerce'] = sprintf('Takeaway OS needs WooCommerce %s or newer. This site runs %s.', self::MIN_WC, $wc);
        }
        return $out;
    }

    /** Messages for the running site. */
    public static function current_failures(): array {
        global $wp_version;
        $wc = defined('WC_VERSION') ? (string) WC_VERSION : null;
        return self::failures(PHP_VERSION, (string) $wp_version, $wc);
    }

    public static function admin_notice(array $failures): void {
        if (!function_exists('current_user_can') || !current_user_can('activate_plugins')) return;
        echo '<div class="notice notice-error"><p><strong>Takeaway OS is paused.</strong></p><ul>';
        foreach ($failures as $message) {
            echo '<li>' . esc_html($message) . '</li>';
        }
        echo '</ul></div>';
    }
}
