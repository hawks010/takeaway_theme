<?php
defined('ABSPATH') || exit;

/**
 * One named lock for every write that must not run twice at once
 * (order stage changes, menu saves, Today controls).
 *
 * Uses the MySQL GET_LOCK when the database supports it. Databases without it
 * (for example SQLite on WordPress Playground) return NULL, so the lock falls
 * back to an INSERT IGNORE option row that expires after LEASE seconds.
 */
final class TTOS_Lock {
    private const LEASE = 30;
    /** @var array<string,string> lock key => 'db' | 'row' */
    private static array $held = array();

    public static function option_name(string $key): string {
        return '_ttos_lock_' . substr(hash('sha256', $key), 0, 40);
    }

    private static function db_name(string $key): string {
        global $wpdb;
        return 'ttos-' . substr(hash('sha256', DB_NAME . '|' . $wpdb->posts . '|' . $key), 0, 48);
    }

    public static function acquire(string $key, int $wait = 2): bool {
        global $wpdb;
        $result = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, %d)', self::db_name($key), max(0, $wait)));
        // MySQL answers '1' (got it) or '0' (busy). Anything else, such as NULL or the
        // '1=1' the SQLite integration returns, means there is no real lock: use the row.
        if ($result === '1' || $result === 1 || $result === '0' || $result === 0) {
            if ((string) $result !== '1') return false;
            self::$held[$key] = 'db';
            return true;
        }
        $deadline = microtime(true) + max(0, $wait);
        do {
            if (self::take_row($key)) {
                self::$held[$key] = 'row';
                return true;
            }
            if ($wait > 0) usleep(100000);
        } while (microtime(true) < $deadline);
        return false;
    }

    private static function take_row(string $key): bool {
        global $wpdb;
        $name = self::option_name($key);
        $value = maybe_serialize(array('expires' => time() + self::LEASE));
        $inserted = $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
            $name, $value
        ));
        if ($inserted) {
            wp_cache_delete($name, 'options');
            return true;
        }
        $row = $wpdb->get_row($wpdb->prepare("SELECT option_value, autoload FROM {$wpdb->options} WHERE option_name = %s", $name));
        if (!$row) return false;
        $current = maybe_unserialize($row->option_value);
        if (is_array($current) && (int) ($current['expires'] ?? 0) >= time()) return false;
        // Take over a lease left behind by a request that died, only if nobody else did first.
        $taken = $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s",
            $value, $name, $row->option_value
        ));
        wp_cache_delete($name, 'options');
        return (bool) $taken;
    }

    public static function release(string $key): void {
        global $wpdb;
        $mode = self::$held[$key] ?? '';
        unset(self::$held[$key]);
        if ($mode === 'db') {
            $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', self::db_name($key)));
        } elseif ($mode === 'row') {
            $name = self::option_name($key);
            $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name = %s", $name));
            wp_cache_delete($name, 'options');
        }
    }
}
