<?php

defined('ABSPATH') || exit;

/** The existing CRM profile option, including notes saved from either workspace. */
final class TTOS_Customer_Profiles {
    private const OPTION = 'ttos_customer_profiles';
    private const SUPPRESSION = array('marketing_ok' => '0', 'privacy_suppression' => true);

    public static function all(): array {
        $profiles = get_option(self::OPTION, array());
        return is_array($profiles) ? $profiles : array();
    }

    public static function get(string $email): array {
        $profile = self::all()[$email] ?? array();
        return is_array($profile) ? $profile : array();
    }

    public static function suppression_only(array $profile): bool {
        return $profile === self::SUPPRESSION;
    }

    public static function erase(string $email, bool $account_opt_out = false) {
        $removed = false;
        $suppressed = false;
        $result = TTOS_Atomic_Option::update(self::OPTION, static function (array $profiles) use ($email, $account_opt_out, &$removed, &$suppressed) {
            $profile = $profiles[$email] ?? null;
            $suppressed = is_array($profile) && !$account_opt_out && ($profile['marketing_ok'] ?? '0') !== '1';
            if ($suppressed) {
                // Earlier imports treat any existing profile without permission as a suppression.
                $removed = (bool) array_diff_key($profile, self::SUPPRESSION);
                $profiles[$email] = self::SUPPRESSION;
            } else {
                $removed = array_key_exists($email, $profiles);
                unset($profiles[$email]);
            }
            return $profiles;
        });
        return is_wp_error($result) ? $result : array('removed' => $removed, 'suppressed' => $suppressed);
    }

    /** Retry concurrent changes to another field or customer without overwriting them. */
    public static function update(string $email, callable $edit) {
        $profiles = TTOS_Atomic_Option::update(self::OPTION, static function (array $profiles) use ($email, $edit) {
            $stored = $profiles[$email] ?? null;
            $next = $edit(is_array($stored) ? $stored : array(), is_array($stored));
            if (is_wp_error($next)) return $next;

            $profiles[$email] = $next;
            return $profiles;
        });
        return is_wp_error($profiles) ? $profiles : $profiles[$email];
    }

    public static function note(array $profile): array {
        return array(
            'text' => (string) ($profile['internal_notes'] ?? ''),
            'revision' => (int) ($profile['note_revision'] ?? 0),
            'audit' => is_array($profile['note_audit'] ?? null) ? array_values($profile['note_audit']) : array(),
        );
    }

    /** Keep attribution beside the note, so both persist in the same write. */
    public static function edit_note(array $profile, string $text, string $source, ?int $revision = null) {
        $note = self::note($profile);
        if ($text === $note['text']) return $profile;
        if ($revision !== null && $revision !== $note['revision']) {
            return new WP_Error('ttos_crm_note_conflict', __('This note changed since you opened it. Reload the saved note before editing again.', 'takeaway-os'), array('status' => 409));
        }

        $profile['internal_notes'] = $text;
        $profile['note_revision'] = $note['revision'] + 1;
        $profile['updated'] = time();
        $note['audit'][] = array(
            'revision' => $profile['note_revision'],
            'actor' => get_current_user_id(),
            'time' => $profile['updated'],
            'source' => $source,
            'cleared' => $text === '',
        );
        $profile['note_audit'] = array_slice($note['audit'], -50);
        return $profile;
    }
}
