<?php

defined('ABSPATH') || exit;

/** Customer-managed data beside WooCommerce's orders, profile and billing records. */
final class TTOS_Customer_Account {
    private const ADDRESSES = '_ttos_delivery_addresses';

    public static function hooks(): void {
        add_action('woocommerce_edit_account_form', array(__CLASS__, 'phone_field'));
        add_action('woocommerce_save_account_details_errors', array(__CLASS__, 'validate_phone'), 10, 1);
        add_action('woocommerce_save_account_details', array(__CLASS__, 'save_phone'));
        add_action('woocommerce_customer_save_address', array(__CLASS__, 'sync_contact'));
        add_action('profile_update', array(__CLASS__, 'reset_changed_email_consent'), 10, 2);
        add_filter('wp_privacy_personal_data_exporters', array(__CLASS__, 'exporters'));
        add_filter('wp_privacy_personal_data_erasers', array(__CLASS__, 'erasers'));
        add_action('wp_privacy_personal_data_erased', array(__CLASS__, 'finish_closure'), 20);
    }

    public static function phone_field(): void {
        $customer = new WC_Customer(get_current_user_id());
        woocommerce_form_field('ttos_account_phone', array(
            'type' => 'tel',
            'label' => __('Phone number', 'takeaway-os'),
            'autocomplete' => 'tel',
            'class' => array('form-row-wide'),
        ), $customer->get_billing_phone());
    }

    public static function validate_phone(WP_Error $errors): void {
        if (!isset($_POST['ttos_account_phone'])) return;
        $raw = $_POST['ttos_account_phone'];
        $phone = is_string($raw) ? sanitize_text_field(wp_unslash($raw)) : '';
        if (!is_string($raw) || ($phone !== '' && (strlen($phone) > 40 || !WC_Validation::is_phone($phone)))) {
            $errors->add('ttos_account_phone', __('Enter a valid phone number.', 'takeaway-os'));
        }
    }

    public static function save_phone(int $user_id): void {
        if (isset($_POST['ttos_account_phone']) && is_string($_POST['ttos_account_phone'])) {
            $customer = new WC_Customer($user_id);
            $customer->set_billing_phone(sanitize_text_field(wp_unslash($_POST['ttos_account_phone'])));
            $customer->save();
        }
        self::sync_contact($user_id);
    }

    public static function sync_contact(int $user_id): void {
        $user = get_userdata($user_id);
        if (!$user || !is_email($user->user_email)) return;
        $customer = new WC_Customer($user_id);
        $contact = array(
            'name' => trim($customer->get_first_name() . ' ' . $customer->get_last_name()) ?: $customer->get_display_name(),
            'phone' => $customer->get_billing_phone(),
            'postcode' => $customer->get_shipping_postcode() ?: $customer->get_billing_postcode(),
            'account_customer_id' => $user_id,
        );
        $result = TTOS_Customer_Profiles::update(strtolower($user->user_email), static function (array $profile) use ($contact) {
            unset($profile['privacy_suppression']);
            return $contact + $profile;
        });
        if (is_wp_error($result)) {
            wc_add_notice(__('Your WooCommerce details were saved. Please save again to sync them with the shop.', 'takeaway-os'), 'error');
        }
    }

    public static function reset_changed_email_consent(int $user_id, WP_User $previous): void {
        $user = get_userdata($user_id);
        if (!$user || strcasecmp($user->user_email, $previous->user_email) === 0 || !in_array('customer', $user->roles, true)) return;
        TTOS_Production::record_marketing_permission($previous->user_email, false);
        TTOS_Production::record_marketing_permission($user->user_email, false);
    }

    public static function addresses(int $user_id): array {
        $saved = get_user_meta($user_id, self::ADDRESSES, true);
        return is_array($saved) ? $saved : array();
    }

    public static function address_fields(): array {
        return array('first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country');
    }

    public static function shipping_matches(WC_Customer $customer, array $address): bool {
        return !array_diff_assoc(array_intersect_key($address, array_flip(self::address_fields())), $customer->get_shipping());
    }

    /** Keep the default shipping address in WooCommerce so ordinary checkout uses it. */
    public static function change_address(int $user_id, string $action, string $id, array $input = array()) {
        $lock = 'customer-addresses-' . $user_id;
        if (!TTOS_Lock::acquire($lock)) return new WP_Error('busy', __('Please try again in a moment.', 'takeaway-os'));
        try {
            $addresses = self::addresses($user_id);
            $customer = new WC_Customer($user_id);
            if ($id !== '' && !isset($addresses[$id])) return new WP_Error('missing', __('That saved address is no longer available.', 'takeaway-os'));
            if ($action === 'save') {
                if ($id === '' && count($addresses) >= 20) return new WP_Error('limit', __('Remove a saved address before adding another.', 'takeaway-os'));
                $address = self::validate_address($input);
                if (is_wp_error($address)) return $address;
                $is_default = $id !== '' && self::shipping_matches($customer, $addresses[$id]);
                $addresses[$id ?: wp_generate_uuid4()] = $address;
                if ($is_default) self::set_shipping($customer, $address);
            } elseif ($action === 'default' && $id !== '') {
                self::set_shipping($customer, $addresses[$id]);
                self::sync_contact($user_id);
                return true;
            } elseif ($action === 'remove' && $id !== '') {
                if (self::shipping_matches($customer, $addresses[$id])) self::set_shipping($customer, array());
                unset($addresses[$id]);
            } else {
                return new WP_Error('invalid', __('Choose a saved address.', 'takeaway-os'));
            }
            if (self::addresses($user_id) !== $addresses && !update_user_meta($user_id, self::ADDRESSES, $addresses)) {
                return new WP_Error('save', __('The address book could not be saved. Please try again.', 'takeaway-os'));
            }
            self::sync_contact($user_id);
            return true;
        } catch (Exception $error) {
            wc_get_logger()->error($error->getMessage(), array('source' => 'ttos-customer-account'));
            return new WP_Error('shipping', __('The delivery address could not be saved. Please try again.', 'takeaway-os'));
        } finally {
            TTOS_Lock::release($lock);
        }
    }

    private static function validate_address(array $input) {
        $address = array();
        foreach (array_merge(array('label'), self::address_fields()) as $key) {
            $value = $input[$key] ?? '';
            $address[$key] = is_string($value) ? wc_clean($value) : '';
            if (strlen($address[$key]) > 200) {
                return new WP_Error('address_length', __('Each address field must be 200 characters or fewer.', 'takeaway-os'));
            }
        }
        $country = strtoupper($address['country']);
        $countries = WC()->countries;
        if (!isset($countries->get_shipping_countries()[$country])) {
            return new WP_Error('country', __('Select a delivery country offered by this shop.', 'takeaway-os'));
        }
        $address['country'] = $country;
        $fields = $countries->get_address_fields($country);
        foreach (self::address_fields() as $key) {
            $field = $fields['billing_' . $key] ?? array();
            if (!empty($field['required']) && empty($field['hidden']) && $address[$key] === '') {
                return new WP_Error('address_required', sprintf(__('Please enter %s.', 'takeaway-os'), $field['label'] ?? $key));
            }
        }
        if ($address['postcode'] !== '') {
            $address['postcode'] = wc_format_postcode($address['postcode'], $country);
            if (!WC_Validation::is_postcode($address['postcode'], $country)) {
                return new WP_Error('postcode', __('Enter a valid postcode for that country.', 'takeaway-os'));
            }
        }
        $states = $countries->get_states($country);
        if ($states && $address['state'] !== '' && !isset($states[$address['state']])) {
            return new WP_Error('state', __('Select a valid state or county.', 'takeaway-os'));
        }
        return $address;
    }

    private static function set_shipping(WC_Customer $customer, array $address): void {
        $values = array_fill_keys(self::address_fields(), '');
        foreach (array_intersect_key($address, $values) + $values as $key => $value) {
            $customer->{'set_shipping_' . $key}($value);
        }
        $customer->save();
        if (WC()->customer && WC()->customer->get_id() === $customer->get_id()) {
            foreach (self::address_fields() as $key) {
                WC()->customer->{'set_shipping_' . $key}($customer->{'get_shipping_' . $key}());
            }
            WC()->customer->save();
        }
    }

    public static function can_close(WP_User $user): bool {
        return $user->ID && !is_multisite() && !empty($user->roles)
            && !array_diff($user->roles, array('customer', 'subscriber'))
            && !user_can($user, 'edit_posts') && !user_can($user, 'manage_woocommerce');
    }

    public static function request_closure(WP_User $user, string $password) {
        if (!self::can_close($user) || !wp_check_password($password, $user->user_pass, $user->ID)) {
            return new WP_Error('closure', __('Enter your current password to request account deletion.', 'takeaway-os'));
        }
        $lock = 'customer-closure-' . $user->ID;
        if (!TTOS_Lock::acquire($lock)) return new WP_Error('busy', __('Please try again in a moment.', 'takeaway-os'));
        try {
            $id = wp_create_user_request($user->user_email, 'remove_personal_data', array('ttos_close_account' => (int) $user->ID));
            if (is_wp_error($id)) return $id;
            $sent = wp_send_user_request($id);
            if (is_wp_error($sent)) wp_delete_post($id, true);
            return $sent;
        } finally {
            TTOS_Lock::release($lock);
        }
    }

    public static function finish_closure(int $request_id): void {
        $request = wp_get_user_request($request_id);
        if (!$request || $request->action_name !== 'remove_personal_data' || !$request->confirmed_timestamp) return;
        $id = absint($request->request_data['ttos_close_account'] ?? 0);
        $user = $id ? get_userdata($id) : false;
        if (!$user || !self::can_close($user) || $id !== (int) $request->user_id
            || strcasecmp($request->email, $user->user_email) !== 0
            || !current_user_can('erase_others_personal_data') || !current_user_can('delete_user', $id)) return;

        // An eraser can report a retryable failure even when WordPress closes the request.
        $profile = TTOS_Customer_Profiles::get(strtolower($user->user_email));
        if ($profile && !TTOS_Customer_Profiles::suppression_only($profile)) return;
        require_once ABSPATH . 'wp-admin/includes/user.php';
        wp_delete_user($id, 0);
    }

    public static function exporters(array $items): array {
        $items['ttos-address-book'] = array('exporter_friendly_name' => __('Takeaway address book', 'takeaway-os'), 'callback' => array(__CLASS__, 'export'));
        return $items;
    }

    public static function erasers(array $items): array {
        $items['ttos-address-book'] = array('eraser_friendly_name' => __('Takeaway address book', 'takeaway-os'), 'callback' => array(__CLASS__, 'erase'));
        return $items;
    }

    public static function export(string $email, int $page = 1): array {
        $user = $page === 1 ? get_user_by('email', $email) : false;
        $data = array();
        foreach ($user ? self::addresses($user->ID) : array() as $key => $address) {
            $data[] = array(
                'group_id' => 'ttos-address-book',
                'group_label' => __('Saved delivery addresses', 'takeaway-os'),
                'item_id' => 'ttos-address-' . $key,
                'data' => array(
                    array('name' => __('Label', 'takeaway-os'), 'value' => esc_html($address['label'])),
                    array('name' => __('Address', 'takeaway-os'), 'value' => esc_html(WC()->countries->get_formatted_address($address, ', '))),
                ),
            );
        }
        return array('data' => $data, 'done' => true);
    }

    public static function erase(string $email, int $page = 1): array {
        $user = $page === 1 ? get_user_by('email', $email) : false;
        $had_addresses = $user && metadata_exists('user', $user->ID, self::ADDRESSES);
        $removed = $had_addresses && delete_user_meta($user->ID, self::ADDRESSES);
        return array(
            'items_removed' => $removed,
            'items_retained' => $had_addresses && !$removed,
            'messages' => $had_addresses && !$removed ? array(__('The delivery address book could not be erased.', 'takeaway-os')) : array(),
            'done' => true,
        );
    }
}
