<?php

defined('ABSPATH') || exit;

/** Integrate CRM profiles and pending follow-ups with the native WordPress privacy request workflow. */
final class TTOS_Customer_Privacy {
    public static function hooks(): void {
        add_filter('wp_privacy_personal_data_exporters', array(__CLASS__, 'exporters'));
        add_filter('wp_privacy_personal_data_erasers', array(__CLASS__, 'erasers'));
    }

    public static function exporters(array $exporters): array {
        $exporters['ttos-customer-crm'] = array(
            'exporter_friendly_name' => __('Takeaway customer CRM', 'takeaway-os'),
            'callback' => array(__CLASS__, 'export'),
        );
        $exporters['ttos-legacy-customer-crm'] = array(
            'exporter_friendly_name' => __('Takeaway campaigns, loyalty and diagnostics', 'takeaway-os'),
            'callback' => array('TTOS_Legacy_Customer_Privacy', 'export'),
        );
        return $exporters;
    }

    public static function erasers(array $erasers): array {
        $erasers['ttos-customer-crm'] = array(
            'eraser_friendly_name' => __('Takeaway customer CRM', 'takeaway-os'),
            'callback' => array(__CLASS__, 'erase'),
        );
        $erasers['ttos-legacy-customer-crm'] = array(
            'eraser_friendly_name' => __('Takeaway campaigns, loyalty and diagnostics', 'takeaway-os'),
            'callback' => array('TTOS_Legacy_Customer_Privacy', 'erase'),
        );
        return $erasers;
    }

    /** WordPress handles verified requests and the final export document. */
    public static function export(string $email, int $page = 1): array {
        $response = array('data' => array(), 'done' => true);
        if ($page !== 1 || !is_email($email)) return $response;
        $email = strtolower($email);
        $profile = TTOS_Customer_Profiles::get($email);
        $jobs = get_option('ttos_retention_jobs', array());
        $scheduled = (int) ($jobs[$email]['scheduled_for'] ?? 0);
        $user = get_user_by('email', $email);
        $opted_out = $user && get_user_meta($user->ID, '_ttos_retention_opt_out', true) === '1';
        if (!$profile && !$scheduled && !$opted_out) return $response;

        $data = array(array('name' => __('Email address', 'takeaway-os'), 'value' => esc_html($email)));
        $labels = array(
            'name' => __('Name', 'takeaway-os'),
            'phone' => __('Phone', 'takeaway-os'),
            'postcode' => __('Postcode', 'takeaway-os'),
            'tags' => __('Customer tags', 'takeaway-os'),
            'birthday' => __('Birthday or useful date', 'takeaway-os'),
            'internal_notes' => __('CRM note', 'takeaway-os'),
        );
        foreach ($labels as $key => $label) {
            if (isset($profile[$key]) && is_string($profile[$key]) && $profile[$key] !== '') {
                $data[] = array('name' => $label, 'value' => esc_html($profile[$key]));
            }
        }
        $data[] = array(
            'name' => __('Current marketing permission', 'takeaway-os'),
            'value' => TTOS_Production::customer_marketing_opt_in($email) ? __('Yes', 'takeaway-os') : __('No', 'takeaway-os'),
        );
        // Audit events describe changes to the customer's note. Actor identifiers stay with the shop.
        foreach (TTOS_Customer_Profiles::note($profile)['audit'] as $event) {
            if (empty($event['time'])) continue;
            $data[] = array(
                'name' => !empty($event['cleared']) ? __('Note cleared', 'takeaway-os') : __('Note updated', 'takeaway-os'),
                'value' => gmdate('c', (int) $event['time']),
            );
        }
        if ($scheduled > 0) {
            $data[] = array('name' => __('Marketing follow-up scheduled for', 'takeaway-os'), 'value' => gmdate('c', $scheduled));
        }
        $response['data'][] = array(
            'group_id' => 'ttos-customer-crm',
            'group_label' => __('Takeaway customer CRM', 'takeaway-os'),
            'item_id' => 'ttos-customer-profile',
            'data' => $data,
        );
        return $response;
    }

    public static function erase(string $email, int $page = 1): array {
        $response = array('items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true);
        if ($page !== 1 || !is_email($email)) return $response;
        $email = strtolower($email);

        // Remove consent with the profile before clearing the worker, which checks consent before sending.
        $user = get_user_by('email', $email);
        $account_opt_out = $user && get_user_meta($user->ID, '_ttos_retention_opt_out', true) === '1';
        $result = TTOS_Customer_Profiles::erase($email, $account_opt_out);
        if (is_wp_error($result)) {
            $response['items_retained'] = true;
            $response['messages'][] = __('The Takeaway CRM profile could not be erased. Run the request again.', 'takeaway-os');
            return $response;
        }
        $response['items_removed'] = $result['removed'];
        if ($result['suppressed']) {
            $response['items_retained'] = true;
            $response['messages'][] = __('A minimal Takeaway marketing suppression record was kept to prevent accidental re-enrolment.', 'takeaway-os');
        }
        $jobs = get_option('ttos_retention_jobs', array());
        $had_job = isset($jobs[$email]) || wp_next_scheduled('ttos_send_retention_email', array($email)) !== false;
        if ($had_job && TTOS_Production::clear_retention_job($email)) {
            $response['items_removed'] = true;
        } elseif ($had_job) {
            $response['items_retained'] = true;
            $response['messages'][] = __('A Takeaway marketing follow-up could not be cleared. Run the request again.', 'takeaway-os');
        }

        if ($user && get_user_meta($user->ID, '_ttos_retention_uid', true) !== '') {
            if (delete_user_meta($user->ID, '_ttos_retention_uid')) {
                $response['items_removed'] = true;
            } else {
                $response['items_retained'] = true;
                $response['messages'][] = __('A Takeaway unsubscribe token could not be cleared. Run the request again.', 'takeaway-os');
            }
        }
        if ($account_opt_out) {
            $response['items_retained'] = true;
            $response['messages'][] = __('The Takeaway marketing opt-out was kept on the existing account to prevent accidental re-enrolment.', 'takeaway-os');
        }
        return $response;
    }
}
