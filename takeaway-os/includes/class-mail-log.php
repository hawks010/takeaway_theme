<?php

defined('ABSPATH') || exit;

/** Metadata only. Mail content, recipients, reset links and transport credentials stay out of this table. */
final class TTOS_Mail_Log {
    private const SCHEMA = 'ttos_mail_log_schema';
    public const CLEANUP = 'ttos_mail_log_cleanup';
    public const GROUPS = array('customer', 'shop', 'marketing', 'test');
    public const OUTCOMES = array('accepted', 'failed', 'waiting');

    public static function hooks(): void {
        add_action('init', array(__CLASS__, 'install'));
        add_action(self::CLEANUP, array(__CLASS__, 'purge'));
    }

    private static function table(): string {
        global $wpdb;
        return $wpdb->prefix . 'ttos_mail_log';
    }

    public static function install(): void {
        if (!self::ready()) {
            global $wpdb;
            $table = self::table();
            $charset = $wpdb->get_charset_collate();
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            dbDelta("CREATE TABLE {$table} (
                id bigint unsigned NOT NULL AUTO_INCREMENT,
                occurred_at datetime NOT NULL,
                audience varchar(12) NOT NULL,
                event varchar(64) NOT NULL,
                order_id bigint unsigned NOT NULL DEFAULT 0,
                outcome varchar(12) NOT NULL,
                PRIMARY KEY  (id),
                KEY occurred (occurred_at),
                KEY order_event (order_id,event,id),
                KEY outcome_time (outcome,occurred_at)
            ) {$charset};");
            if ($table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)))) {
                return;
            }
            update_option(self::SCHEMA, '1', false);
        }
        if (!wp_next_scheduled(self::CLEANUP)) {
            wp_schedule_event(time() + DAY_IN_SECONDS, 'daily', self::CLEANUP);
        }
    }

    public static function ready(): bool {
        return get_option(self::SCHEMA) === '1';
    }

    public static function record(string $audience, string $event, bool $accepted, int $order_id = 0): void {
        self::write($audience, $event, $accepted ? 'accepted' : 'failed', $order_id);
    }

    public static function expect_new_order(int $order_id): void {
        self::write('shop', 'new_order', 'waiting', $order_id);
    }

    private static function write(string $audience, string $event, string $outcome, int $order_id): void {
        if (!self::ready() || !in_array($audience, self::GROUPS, true)) {
            return;
        }
        global $wpdb;
        $wpdb->insert(self::table(), array(
            'occurred_at' => gmdate('Y-m-d H:i:s'),
            'audience' => $audience,
            'event' => substr(sanitize_key($event), 0, 64),
            'order_id' => max(0, $order_id),
            'outcome' => $outcome,
        ), array('%s', '%s', '%s', '%d', '%s'));
    }

    public static function rows(string $audience = '', string $outcome = '', int $order_id = 0, int $page = 1): array {
        if (!self::ready()) {
            return array();
        }
        global $wpdb;
        $where = array('occurred_at >= %s');
        $values = array(gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS));
        if (in_array($audience, self::GROUPS, true)) {
            $where[] = 'audience = %s';
            $values[] = $audience;
        }
        if (in_array($outcome, self::OUTCOMES, true)) {
            $where[] = 'outcome = %s';
            $values[] = $outcome;
        }
        if ($order_id > 0) {
            $where[] = 'order_id = %d';
            $values[] = $order_id;
        }
        $values[] = 25 * (max(1, min(10000, $page)) - 1);
        $table = self::table();
        $filter = implode(' AND ', $where);
        return (array) $wpdb->get_results($wpdb->prepare(
            "SELECT id, occurred_at, audience, event, order_id, outcome FROM {$table}
             WHERE {$filter} ORDER BY id DESC LIMIT 26 OFFSET %d",
            $values
        ), ARRAY_A);
    }

    public static function unresolved_shop_failure(): bool {
        if (!self::ready()) {
            return false;
        }
        global $wpdb;
        $table = self::table();
        return (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT failed.id FROM {$table} failed
             WHERE (failed.outcome = 'failed' OR (failed.outcome = 'waiting' AND failed.occurred_at <= %s))
             AND failed.event = 'new_order'
             AND failed.order_id > 0 AND failed.occurred_at >= %s
             AND NOT EXISTS (
                 SELECT 1 FROM {$table} later
                 WHERE later.order_id = failed.order_id AND later.event = failed.event
                 AND later.id > failed.id AND later.outcome = 'accepted'
             ) LIMIT 1",
            gmdate('Y-m-d H:i:s', time() - 5 * MINUTE_IN_SECONDS),
            gmdate('Y-m-d H:i:s', time() - DAY_IN_SECONDS)
        ));
    }

    public static function purge(): void {
        if (!self::ready()) {
            return;
        }
        global $wpdb;
        $table = self::table();
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$table} WHERE occurred_at < %s",
            gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS)
        ));
    }
}
