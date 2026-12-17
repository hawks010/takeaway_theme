<?php
/** @var WP_User $user @var string $section */
defined('ABSPATH') || exit;
?>
<div class="tt-account-stack">
<?php if ($section === 'tt-preferences') :
    $saved = (array) get_user_meta($user->ID, 'ttheme_allergen_preferences', true);
?>
    <h2 class="tt-account-heading"><?php esc_html_e('Preferences', 'takeaway-theme'); ?></h2>
    <?php if (class_exists('TTOS_Production')) : ?>
        <section class="tt-account-surface">
            <h3><?php esc_html_e('Marketing emails', 'takeaway-theme'); ?></h3>
            <p><?php esc_html_e('Choose whether to receive offers and news from this shop. Order updates are sent separately.', 'takeaway-theme'); ?></p>
            <form method="post" class="tt-account-form">
                <?php wp_nonce_field('ttheme_account_marketing', 'ttheme_account_marketing_nonce'); ?>
                <label class="tt-account-check"><input type="checkbox" name="ttheme_marketing" value="1" <?php checked(TTOS_Production::customer_marketing_opt_in(strtolower($user->user_email))); ?>><?php esc_html_e('Send me offers and shop news', 'takeaway-theme'); ?></label>
                <button class="tt-account-button" type="submit"><?php esc_html_e('Save marketing preference', 'takeaway-theme'); ?></button>
            </form>
        </section>
    <?php endif; ?>
    <section class="tt-account-surface">
        <h3><?php esc_html_e('Allergy notes', 'takeaway-theme'); ?></h3>
        <p><?php esc_html_e('Save your own reminder here. Tell the shop directly about any allergy before ordering.', 'takeaway-theme'); ?></p>
        <form method="post" class="tt-account-form">
            <?php wp_nonce_field('ttheme_account_preferences', 'ttheme_account_preferences_nonce'); ?>
            <div class="tt-account-allergen-grid">
                <?php foreach (ttheme_account_allergen_options() as $key => $label) : ?>
                    <label class="tt-account-check"><input type="checkbox" name="ttheme_allergens[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, $saved, true)); ?>><?php echo esc_html($label); ?></label>
                <?php endforeach; ?>
            </div>
            <button class="tt-account-button" type="submit"><?php esc_html_e('Save allergy notes', 'takeaway-theme'); ?></button>
        </form>
    </section>
    <?php if (class_exists('TTOS_Customer_Account') && TTOS_Customer_Account::can_close($user)) : ?>
        <section class="tt-account-surface">
            <h3><?php esc_html_e('Delete your account', 'takeaway-theme'); ?></h3>
            <p><?php esc_html_e('Confirm your request by email. The shop will process it and close your account. The shop may retain order records under its retention policy.', 'takeaway-theme'); ?></p>
            <form method="post" class="tt-account-form">
                <?php wp_nonce_field('ttheme_account_delete', 'ttheme_account_delete_nonce'); ?>
                <label class="tt-account-field"><?php esc_html_e('Current password', 'takeaway-theme'); ?>
                    <input type="password" name="ttheme_current_password" autocomplete="current-password" required>
                </label>
                <button class="tt-account-button tt-account-button--danger" type="submit"><?php esc_html_e('Request account deletion', 'takeaway-theme'); ?></button>
            </form>
        </section>
    <?php endif; ?>
<?php elseif ($section === 'tt-address-book') :
    $customer = new WC_Customer($user->ID);
    $addresses = TTOS_Customer_Account::addresses($user->ID);
    $url = wc_get_account_endpoint_url($section);
    $edit = isset($_GET['tt_address']) && is_string($_GET['tt_address']) ? sanitize_key(wp_unslash($_GET['tt_address'])) : '';
    $edit = isset($addresses[$edit]) ? $edit : '';
    $draft = WC()->session ? WC()->session->get('tt_account_address_draft', array()) : array();
    if ($draft && WC()->session) WC()->session->__unset('tt_account_address_draft');
    $values = $draft ?: ($addresses[$edit] ?? array('first_name' => $user->first_name, 'last_name' => $user->last_name));
    $countries = WC()->countries->get_shipping_countries();
    $country = $values['country'] ?? WC()->countries->get_base_country();
    $country = isset($countries[$country]) ? $country : (array_key_first($countries) ?? '');
    $values['country'] = $country;
    $field_sets = array();
    $states = array();
    foreach (array_keys($countries) as $code) {
        $field_sets[$code] = array();
        foreach (WC()->countries->get_address_fields($code) as $key => $field) {
            $key = substr($key, strlen('billing_'));
            if (!in_array($key, TTOS_Customer_Account::address_fields(), true)) continue;
            $field_sets[$code][$key] = array(
                'label' => $field['label'] ?? $key,
                'required' => !empty($field['required']),
                'hidden' => !empty($field['hidden']),
                'autocomplete' => $field['autocomplete'] ?? '',
            );
        }
        $states[$code] = WC()->countries->get_states($code) ?: array();
    }
?>
    <h2 class="tt-account-heading"><?php esc_html_e('Delivery address book', 'takeaway-theme'); ?></h2>
    <p><?php esc_html_e('Save your delivery addresses and choose which one fills in automatically at checkout.', 'takeaway-theme'); ?> <a class="tt-account-text-link" href="<?php echo esc_url(wc_get_account_endpoint_url('edit-address')); ?>"><?php esc_html_e('Manage billing address', 'takeaway-theme'); ?></a></p>
    <?php if ($addresses) : ?>
        <div class="tt-account-addresses">
            <?php foreach ($addresses as $id => $address) :
                $is_default = TTOS_Customer_Account::shipping_matches($customer, $address);
            ?>
                <article class="tt-account-surface">
                    <h3><?php echo esc_html($address['label'] ?: ($address['address_1'] ?? '')); ?></h3>
                    <?php if ($is_default) : ?><span class="tt-account-badge"><?php esc_html_e('Default for delivery', 'takeaway-theme'); ?></span><?php endif; ?>
                    <address><?php echo wp_kses_post(WC()->countries->get_formatted_address($address)); ?></address>
                    <form method="post" class="tt-account-actions">
                        <?php wp_nonce_field('ttheme_account_address', 'ttheme_account_address_nonce'); ?>
                        <input type="hidden" name="ttheme_address_id" value="<?php echo esc_attr($id); ?>">
                        <?php if (!$is_default) : ?><button type="submit" class="tt-account-button" name="ttheme_address_action" value="default"><?php esc_html_e('Use for delivery', 'takeaway-theme'); ?></button><?php endif; ?>
                        <a class="tt-account-text-link" href="<?php echo esc_url(add_query_arg('tt_address', $id, $url) . '#address-editor'); ?>"><?php esc_html_e('Edit', 'takeaway-theme'); ?></a>
                        <button class="tt-account-text-link" type="submit" name="ttheme_address_action" value="remove"><?php esc_html_e('Remove', 'takeaway-theme'); ?></button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <p class="tt-account-surface"><?php esc_html_e('You have no additional saved delivery addresses yet.', 'takeaway-theme'); ?></p>
    <?php endif; ?>
    <section class="tt-account-surface" id="address-editor">
        <h3><?php echo $edit !== '' ? esc_html__('Edit delivery address', 'takeaway-theme') : esc_html__('Add a delivery address', 'takeaway-theme'); ?></h3>
        <?php if ($countries) : ?>
            <form method="post" class="tt-account-form" action="<?php echo esc_url($edit ? add_query_arg('tt_address', $edit, $url) : $url); ?>">
                <?php wp_nonce_field('ttheme_account_address', 'ttheme_account_address_nonce'); ?>
                <input type="hidden" name="ttheme_address_id" value="<?php echo esc_attr($edit); ?>">
                <input type="hidden" name="ttheme_address_action" value="save">
                <div data-tt-address-fields data-address="<?php echo esc_attr(wp_json_encode(array('values' => $values, 'countries' => $countries, 'states' => $states, 'fields' => $field_sets))); ?>"></div>
                <div class="tt-account-fields" data-tt-address-fallback>
                    <label class="tt-account-field"><?php esc_html_e('Label (optional)', 'takeaway-theme'); ?><input name="ttheme_address[label]" maxlength="200" value="<?php echo esc_attr($values['label'] ?? ''); ?>"></label>
                    <label class="tt-account-field"><?php esc_html_e('Country', 'takeaway-theme'); ?><select name="ttheme_address[country]" required>
                        <?php foreach ($countries as $code => $name) : ?><option value="<?php echo esc_attr($code); ?>" <?php selected($code, $country); ?>><?php echo esc_html($name); ?></option><?php endforeach; ?>
                    </select></label>
                    <?php foreach ($field_sets[$country] as $key => $field) : ?>
                        <?php if ($key === 'country') continue; ?>
                        <label class="tt-account-field"><?php echo esc_html($field['label']); ?>
                            <input name="ttheme_address[<?php echo esc_attr($key); ?>]" maxlength="200" value="<?php echo esc_attr($values[$key] ?? ''); ?>" autocomplete="<?php echo esc_attr($field['autocomplete']); ?>">
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="tt-account-actions">
                    <button class="tt-account-button" type="submit"><?php esc_html_e('Save delivery address', 'takeaway-theme'); ?></button>
                    <?php if ($edit !== '') : ?><a class="tt-account-text-link" href="<?php echo esc_url($url); ?>"><?php esc_html_e('Cancel edit', 'takeaway-theme'); ?></a><?php endif; ?>
                </div>
            </form>
        <?php else : ?>
            <p><?php esc_html_e('This shop currently has no delivery countries configured.', 'takeaway-theme'); ?></p>
        <?php endif; ?>
    </section>
<?php elseif ($section === 'tt-referrals') :
    $link = TTOS_Customer_Referrals::share_url($user->ID);
    $rewards = TTOS_Customer_Referrals::rewards($user->ID);
?>
    <h2 class="tt-account-heading"><?php esc_html_e('Refer a friend', 'takeaway-theme'); ?></h2>
    <section class="tt-account-surface">
        <?php if ($link) : ?>
            <h3><?php echo wp_kses_post(sprintf(__('Earn %s off a future order', 'takeaway-theme'), wc_price(TTOS_Customer_Referrals::amount()))); ?></h3>
            <p><?php esc_html_e('Share your link. When a friend signs in and the shop completes their first paid order, your single-use coupon appears here.', 'takeaway-theme'); ?></p>
            <label class="tt-account-field"><?php esc_html_e('Your referral link', 'takeaway-theme'); ?><input id="tt-account-referral-link" value="<?php echo esc_url($link); ?>" readonly></label>
            <div data-tt-copy-referral></div>
        <?php elseif (!TTOS_Customer_Referrals::enabled()) : ?>
            <p><?php esc_html_e('New referrals are paused. You can still use any discounts you earned.', 'takeaway-theme'); ?></p>
        <?php else : ?>
            <p><?php esc_html_e('Your share link is temporarily unavailable. Refresh to try again.', 'takeaway-theme'); ?></p>
        <?php endif; ?>
    </section>
    <section class="tt-account-surface">
        <h3><?php esc_html_e('Your referral discounts', 'takeaway-theme'); ?></h3>
        <?php if ($rewards) : ?>
            <p><?php esc_html_e('Enter a code at checkout while signed into this account.', 'takeaway-theme'); ?></p>
            <ul class="tt-account-reward-list">
                <?php foreach ($rewards as $reward) : ?>
                    <li><code><?php echo esc_html($reward['code']); ?></code><strong><?php echo wp_kses_post(wc_price($reward['amount'])); ?></strong></li>
                <?php endforeach; ?>
            </ul>
        <?php else : ?><p><?php esc_html_e('No referral discounts yet.', 'takeaway-theme'); ?></p><?php endif; ?>
    </section>
<?php endif; ?>
</div>
