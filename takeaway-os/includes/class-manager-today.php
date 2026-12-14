<?php
defined('ABSPATH') || exit;

/** Today controls in the Manager: emergency pause and the opening-hours override. */
final class TTOS_Manager_Today {
    public const OVERRIDES = array('normal', 'force_open', 'force_closed', 'preorder');

    public static function write_permission(): bool {
        return TTOS_Manager_Preview::permission()
            && (current_user_can('ttos_update_orders') || current_user_can('ttos_manage_settings'));
    }

    public static function busy_minutes(): int {
        return (int) get_option('ttos_busy_until', 0) > time() ? 15 : 0;
    }

    private static function state(): array {
        $override = sanitize_key((string) TTOS_Site_Content::get('opening_times', 'override', 'normal'));
        return array(
            'paused' => TTOS_Production::is_paused(),
            'busy_minutes' => self::busy_minutes(),
            'slot_limit' => (int) TTOS_Operations::get('checkout', 'slot_limit'),
            'override' => in_array($override, self::OVERRIDES, true) ? $override : 'normal',
        );
    }

    private static function revision(array $state): string {
        return hash('sha256', wp_json_encode($state));
    }

    public static function controls(): array {
        $state = self::state();
        return array(
            'override' => $state['override'],
            'busy_minutes' => $state['busy_minutes'],
            'slot_limit' => $state['slot_limit'],
            'revision' => self::revision($state),
            'can_pause' => current_user_can('ttos_update_orders'),
            'can_override' => current_user_can('ttos_manage_settings'),
        );
    }

    public static function update(WP_REST_Request $request) {
        $paused = $request->get_param('paused');
        $override = $request->get_param('override');
        $busy = $request->get_param('busy');
        if ($busy !== null && !current_user_can('ttos_manage_settings')) {
            return new WP_Error('ttos_busy_denied', 'Only a shop manager can change busy mode.', array('status' => 403));
        }
        $limit = $request->get_param('slot_limit');
        if ($limit !== null && !current_user_can('ttos_manage_settings')) {
            return new WP_Error('ttos_limit_denied', 'Only a shop manager can change order limits.', array('status' => 403));
        }
        if ($limit !== null && (!is_int($limit) || $limit < 0 || $limit > 999)) {
            return new WP_Error('ttos_limit_invalid', 'Enter a whole number from 0 to 999.', array('status' => 400));
        }
        if ($paused === null && $override === null && $busy === null && $limit === null) {
            return new WP_Error('ttos_today_invalid', __('Choose what to change.', 'takeaway-os'), array('status' => 400));
        }
        if ($override !== null && !in_array($override, self::OVERRIDES, true)) {
            return new WP_Error('ttos_today_invalid', __('Choose a listed opening option.', 'takeaway-os'), array('status' => 400, 'field' => 'override'));
        }
        if ($paused !== null && !current_user_can('ttos_update_orders')) {
            return new WP_Error('ttos_today_forbidden', __('You cannot pause ordering.', 'takeaway-os'), array('status' => 403));
        }
        if ($override !== null && !current_user_can('ttos_manage_settings')) {
            return new WP_Error('ttos_today_forbidden', __('Only managers can change the opening override.', 'takeaway-os'), array('status' => 403));
        }
        if (!TTOS_Lock::acquire('today')) {
            return new WP_Error('ttos_today_busy', __('Someone else is changing this. Try again in a moment.', 'takeaway-os'), array('status' => 423));
        }
        try {
            $revision = (string) $request->get_param('revision');
            if (!hash_equals(self::revision(self::state()), $revision)) {
                return new WP_Error('ttos_today_conflict', __('Trading status changed on another screen. Refresh and check it before trying again.', 'takeaway-os'), array('status' => 409));
            }
            if ($limit !== null) {
                $checkout = TTOS_Operations::get('checkout');
                $checkout['slot_limit'] = (string) $limit;
                TTOS_Operations::update_section('checkout', $checkout);
                if ((int) TTOS_Operations::get('checkout', 'slot_limit') !== $limit) {
                    return new WP_Error('ttos_limit_save', 'Could not save the order limit. Please try again.', array('status' => 500));
                }
            }
            if ($busy !== null) update_option('ttos_busy_until', $busy ? time() + HOUR_IN_SECONDS : 0, false);
            if ($paused !== null) TTOS_Production::set_paused((bool) $paused);
            if ($override !== null) {
                $hours = TTOS_Site_Content::get('opening_times');
                $hours['override'] = $override;
                TTOS_Site_Content::update_section('opening_times', $hours);
            }
        } finally {
            TTOS_Lock::release('today');
        }
        return TTOS_Manager_Preview::today();
    }
}
