<?php

defined('ABSPATH') || exit;

/** Keep concurrent writes to plugin-owned array options from replacing newer data. */
final class TTOS_Atomic_Option {
    public static function update(string $option, callable $edit) {
        global $wpdb;
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $row = $wpdb->get_row($wpdb->prepare(
                "SELECT option_value, autoload FROM {$wpdb->options} WHERE option_name = %s",
                $option
            ));
            if ($wpdb->last_error) break;

            $value = $row ? maybe_unserialize($row->option_value) : array();
            $value = is_array($value) ? $value : array();
            $next = $edit($value);
            if (is_wp_error($next) || $next === $value) return $next;

            $serialized = maybe_serialize($next);
            $written = $row ? $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s",
                $serialized, $option, $row->option_value
            )) : $wpdb->query($wpdb->prepare(
                "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
                $option, $serialized
            ));
            if ($written === false) break;
            if ($written === 0) continue;

            wp_cache_delete($option, 'options');
            if (!$row) wp_cache_delete('notoptions', 'options');
            if ($row && in_array($row->autoload, array('yes', 'on', 'auto', 'auto-on'), true)) {
                wp_cache_delete('alloptions', 'options');
            }
            return $next;
        }
        return new WP_Error('ttos_option_write_failed', __('Your changes could not be saved. Try again.', 'takeaway-os'), array('status' => 503));
    }
}
