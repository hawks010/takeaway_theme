<?php
/**
 * Branded customer account helpers.
 */

defined('ABSPATH') || exit;

add_action('template_redirect', 'ttheme_account_handle_actions');
add_action('template_redirect', 'ttheme_account_receipt', 5);
add_action('wp_enqueue_scripts', 'ttheme_account_assets', 30);
add_filter('woocommerce_account_menu_items', 'ttheme_account_navigation', 30);
add_filter('woocommerce_get_endpoint_url', 'ttheme_account_section_url', 10, 2);
add_filter('woocommerce_my_account_my_orders_actions', 'ttheme_account_receipt_action', 30, 2);
add_action('woocommerce_view_order', 'ttheme_account_receipt_link', 20);
add_action('woocommerce_account_content', 'ttheme_account_heading', 8);

// Keep the WooCommerce orders template and its pagination and extension hooks.
add_action('woocommerce_before_account_orders', static function ($has_orders) {
    if (!$has_orders) add_filter('woocommerce_add_notice', 'ttheme_account_empty_orders');
});
add_action('woocommerce_after_account_orders', static function () {
    remove_filter('woocommerce_add_notice', 'ttheme_account_empty_orders');
});

function ttheme_account_empty_orders(string $message): string {
    if (strpos($message, esc_html__('No order has been made yet.', 'woocommerce')) !== 0) return $message;
    return '<strong>' . esc_html__('No orders yet', 'takeaway-theme') . '</strong><br>'
        . esc_html__('Your order history and receipts will appear here after your first order.', 'takeaway-theme')
        . '<br><a class="tt-account-text-link" href="' . esc_url(tt_menu_url()) . '">' . esc_html__('See the menu', 'takeaway-theme') . '</a>';
}

function ttheme_account_assets(): void {
    if (!function_exists('is_account_page') || !is_account_page() || !is_user_logged_in()) return;
    // Release archives can preserve identical timestamps across different builds.
    $css = '/assets/css/storefront-account.css';
    $js = '/assets/js/storefront-account.js';
    wp_enqueue_style('tt-storefront-account', TTHEME_URL . $css, array(), substr(hash_file('sha256', TTHEME_DIR . $css), 0, 16));
    wp_enqueue_script('tt-storefront-account', TTHEME_URL . $js, array('wp-element', 'wp-i18n'), substr(hash_file('sha256', TTHEME_DIR . $js), 0, 16), true);
    wp_set_script_translations('tt-storefront-account', 'takeaway-theme');
}

function ttheme_account_sections(): array {
    $sections = array('tt-preferences' => __('Preferences', 'takeaway-theme'));
    if (class_exists('TTOS_Customer_Account')) {
        $sections['tt-address-book'] = __('Addresses', 'takeaway-theme');
    }
    if (class_exists('TTOS_Customer_Referrals') && TTOS_Customer_Referrals::visible(get_current_user_id())) {
        $sections['tt-referrals'] = __('Refer a friend', 'takeaway-theme');
    }
    return $sections;
}

function ttheme_account_navigation(array $items): array {
    unset($items['downloads']);
    $items['dashboard'] = __('Overview', 'takeaway-theme');
    if (isset($items['orders'])) $items['orders'] = __('Orders & receipts', 'takeaway-theme');
    if (isset($items['edit-address'])) $items['edit-address'] = __('Addresses', 'takeaway-theme');
    if (isset($items['edit-account'])) $items['edit-account'] = __('Account settings', 'takeaway-theme');

    $sections = ttheme_account_sections();
    foreach (ttheme_account_section_parents() as $section => $parent) {
        if (isset($items[$parent])) unset($sections[$section]);
    }
    $logout = $items['customer-logout'] ?? '';
    unset($items['customer-logout']);
    return $items + $sections + ($logout !== '' ? array('customer-logout' => $logout) : array());
}

function ttheme_account_section_parents(): array {
    return array(
        'tt-address-book' => 'edit-address',
        'tt-preferences' => 'edit-account',
        'tt-referrals' => 'takeaway-rewards',
    );
}

function ttheme_account_section_url(string $url, string $endpoint): string {
    // Existing links and form redirects keep their original destinations.
    return isset(ttheme_account_section_parents()[$endpoint])
        ? add_query_arg('tt_account', $endpoint, wc_get_page_permalink('myaccount')) : $url;
}

function ttheme_account_section(): string {
    $section = isset($_GET['tt_account']) && is_string($_GET['tt_account']) ? sanitize_key(wp_unslash($_GET['tt_account'])) : '';
    return isset(ttheme_account_sections()[$section]) ? $section : '';
}

function ttheme_account_current_destination(array $items): string {
    $section = ttheme_account_section();
    if ($section !== '' && !is_wc_endpoint_url()) {
        $parent = ttheme_account_section_parents()[$section];
        return isset($items[$parent]) ? $parent : $section;
    }

    foreach (array_keys($items) as $endpoint) {
        if ($endpoint !== 'dashboard' && wc_is_current_account_menu_item($endpoint)) return $endpoint;
    }
    return is_wc_endpoint_url() ? '' : 'dashboard';
}

function ttheme_account_heading(): void {
    $section = ttheme_account_section();
    $view = $section !== '' && !is_wc_endpoint_url() ? $section : '';
    if ($view === '') {
        foreach (array('view-order', 'add-payment-method', 'orders', 'payment-methods', 'edit-address', 'edit-account', 'takeaway-rewards') as $endpoint) {
            if (wc_is_current_account_menu_item($endpoint)) {
                $view = $endpoint;
                break;
            }
        }
    }

    $titles = array(
        'orders' => __('Orders & receipts', 'takeaway-theme'),
        'view-order' => __('Order summary', 'takeaway-theme'),
        'payment-methods' => __('Payment methods', 'takeaway-theme'),
        'add-payment-method' => __('Add a payment method', 'takeaway-theme'),
        'edit-address' => __('Billing & delivery', 'takeaway-theme'),
        'tt-address-book' => __('Delivery address book', 'takeaway-theme'),
        'edit-account' => __('Profile & password', 'takeaway-theme'),
        'tt-preferences' => __('Preferences and privacy', 'takeaway-theme'),
        'takeaway-rewards' => __('Rewards', 'takeaway-theme'),
        'tt-referrals' => __('Refer a friend', 'takeaway-theme'),
    );
    if (!isset($titles[$view])) return;

    $groups = array(
        array('tt-address-book' => __('Saved delivery addresses', 'takeaway-theme'), 'edit-address' => __('Billing address', 'takeaway-theme')),
        array('edit-account' => __('Profile & password', 'takeaway-theme'), 'tt-preferences' => __('Preferences and privacy', 'takeaway-theme')),
        array('takeaway-rewards' => __('Rewards', 'takeaway-theme'), 'tt-referrals' => __('Refer a friend', 'takeaway-theme')),
    );
    $available = wc_get_account_menu_items() + ttheme_account_sections();
    $links = array();
    foreach ($groups as $group) {
        if (!isset($group[$view])) continue;
        foreach (array_intersect_key($group, $available) as $endpoint => $label) {
            $links[] = array('label' => $label, 'url' => wc_get_account_endpoint_url($endpoint), 'current' => $view === $endpoint);
        }
        break;
    }
    $links = count($links) > 1 ? $links : array();
    ?>
    <div data-tt-account-screen="<?php echo esc_attr($view); ?>" data-account-heading="<?php echo esc_attr(wp_json_encode(array('title' => $titles[$view], 'links' => $links))); ?>">
        <header class="tt-account-screen-heading">
            <h2><?php echo esc_html($titles[$view]); ?></h2>
            <?php if ($links) : ?>
                <nav class="tt-account-section-tabs" aria-label="<?php esc_attr_e('In this section', 'takeaway-theme'); ?>">
                    <?php foreach ($links as $link) : ?>
                        <a href="<?php echo esc_url($link['url']); ?>"<?php if ($link['current']) echo ' aria-current="page"'; ?>><?php echo esc_html($link['label']); ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </header>
    </div>
    <?php
}

function ttheme_account_post(string $key): string {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
}

function ttheme_account_handle_actions(): void {
    if (!is_user_logged_in() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        || !function_exists('is_account_page') || !is_account_page()) return;

    $user = wp_get_current_user();
    $section = '';
    $result = true;
    $message = '';
    $query = array();
    if (isset($_POST['ttheme_account_preferences_nonce'])) {
        if (!wp_verify_nonce(ttheme_account_post('ttheme_account_preferences_nonce'), 'ttheme_account_preferences')) return;
        $section = 'tt-preferences';
        $raw = isset($_POST['ttheme_allergens']) && is_array($_POST['ttheme_allergens']) ? wp_unslash($_POST['ttheme_allergens']) : array();
        $preferences = array_intersect(array_keys(ttheme_account_allergen_options()), array_filter($raw, 'is_string'));
        update_user_meta($user->ID, 'ttheme_allergen_preferences', array_values($preferences));
        $message = __('Allergy notes saved.', 'takeaway-theme');
    } elseif (isset($_POST['ttheme_account_marketing_nonce']) && class_exists('TTOS_Production')) {
        if (!wp_verify_nonce(ttheme_account_post('ttheme_account_marketing_nonce'), 'ttheme_account_marketing')) return;
        $section = 'tt-preferences';
        $result = TTOS_Production::record_marketing_permission($user->user_email, ttheme_account_post('ttheme_marketing') === '1');
        $message = __('Marketing preference saved.', 'takeaway-theme');
    } elseif (isset($_POST['ttheme_account_address_nonce']) && class_exists('TTOS_Customer_Account')) {
        if (!wp_verify_nonce(ttheme_account_post('ttheme_account_address_nonce'), 'ttheme_account_address')) return;
        $section = 'tt-address-book';
        $input = isset($_POST['ttheme_address']) && is_array($_POST['ttheme_address']) ? wp_unslash($_POST['ttheme_address']) : array();
        $action = sanitize_key(ttheme_account_post('ttheme_address_action'));
        $id = sanitize_key(ttheme_account_post('ttheme_address_id'));
        $input = array_map(static function ($value): string {
            return is_string($value) ? sanitize_text_field($value) : '';
        }, array_intersect_key($input, array_flip(array_merge(array('label'), TTOS_Customer_Account::address_fields()))));
        $result = TTOS_Customer_Account::change_address($user->ID, $action, $id, $input);
        $message = $action === 'default' ? __('Default delivery address updated.', 'takeaway-theme') : __('Address book updated.', 'takeaway-theme');
        if (is_wp_error($result) && $action === 'save' && WC()->session) {
            WC()->session->set('tt_account_address_draft', array_map(static function (string $value): string {
                return wp_html_excerpt($value, 200);
            }, $input));
            if ($id !== '') $query['tt_address'] = $id;
        }
    } elseif (isset($_POST['ttheme_account_delete_nonce']) && class_exists('TTOS_Customer_Account')) {
        if (!wp_verify_nonce(ttheme_account_post('ttheme_account_delete_nonce'), 'ttheme_account_delete')) return;
        $section = 'tt-preferences';
        $result = TTOS_Customer_Account::request_closure($user, ttheme_account_post('ttheme_current_password'));
        $message = __('Check your email to confirm your account deletion request.', 'takeaway-theme');
    }

    if ($section === '') return;
    if (is_wp_error($result)) wc_add_notice($result->get_error_message(), 'error');
    elseif (!$result) wc_add_notice(__('Your changes could not be saved. Please try again.', 'takeaway-theme'), 'error');
    else wc_add_notice($message, 'success');
    wp_safe_redirect(add_query_arg($query, wc_get_account_endpoint_url($section)));
    exit;
}

function ttheme_account_receipt_url(WC_Order $order): string {
    if (!$order->get_customer_id() || (int) $order->get_customer_id() !== get_current_user_id()
        || (!$order->get_date_paid() && !$order->is_paid())) return '';
    return add_query_arg('tt_receipt', $order->get_id(), wc_get_page_permalink('myaccount'));
}

function ttheme_account_receipt_action(array $actions, WC_Order $order): array {
    $url = ttheme_account_receipt_url($order);
    if ($url !== '') $actions['tt-receipt'] = array('url' => $url, 'name' => __('Receipt', 'takeaway-theme'));
    return $actions;
}

function ttheme_account_receipt_link(int $order_id): void {
    $order = wc_get_order($order_id);
    $url = $order ? ttheme_account_receipt_url($order) : '';
    if ($url !== '') {
        printf('<p><a class="tt-account-text-link" href="%s">%s</a></p>', esc_url($url), esc_html__('View printable receipt', 'takeaway-theme'));
    }
}

function ttheme_account_receipt(): void {
    if (!isset($_GET['tt_receipt']) || !function_exists('is_account_page') || !is_account_page()) return;
    nocache_headers();
    if (!is_user_logged_in()) {
        wp_safe_redirect(wc_get_page_permalink('myaccount'));
        exit;
    }
    $id = is_string($_GET['tt_receipt']) ? absint($_GET['tt_receipt']) : 0;
    $order = $id ? wc_get_order($id) : null;
    if (!$order instanceof WC_Order || ttheme_account_receipt_url($order) === '') {
        wp_die(esc_html__('This receipt is unavailable.', 'takeaway-theme'), '', array('response' => 404));
    }
    header('X-Robots-Tag: noindex, nofollow', true);
    require TTHEME_DIR . '/inc/account-receipt.php';
    exit;
}

function ttheme_account_allergen_options(): array {
    if (class_exists('TTOS_WooCommerce') && method_exists('TTOS_WooCommerce', 'allergen_list')) {
        return TTOS_WooCommerce::allergen_list();
    }
    return array(
        'celery' => 'Celery',
        'cereals-gluten' => 'Cereals containing gluten',
        'crustaceans' => 'Crustaceans',
        'eggs' => 'Eggs',
        'fish' => 'Fish',
        'lupin' => 'Lupin',
        'milk' => 'Milk',
        'molluscs' => 'Molluscs',
        'mustard' => 'Mustard',
        'nuts' => 'Nuts',
        'peanuts' => 'Peanuts',
        'sesame' => 'Sesame',
        'soya' => 'Soya',
        'sulphites' => 'Sulphur dioxide/sulphites',
    );
}

function ttheme_account_booking_enabled(): bool {
    $booking_enabled = (string) tt_content('contact_map', 'booking_enabled', '0') === '1';
    $booking_tab = (string) tt_content('delivery_collection', 'table_booking_enabled', '0') === '1';
    return $booking_enabled || $booking_tab;
}

function ttheme_account_booking_details(): array {
    $target = (string) tt_content('contact_map', 'booking_target', '');
    $text = (string) tt_content('contact_map', 'booking_cta_text', '');
    $note = (string) tt_content('contact_map', 'booking_note', '');
    return array(
        'url' => tt_cta_url($target),
        'label' => $text !== '' ? $text : __('Book a table', 'takeaway-theme'),
        'note' => $note !== '' ? $note : __('Table booking is enabled. Use the booking link or call the restaurant for availability.', 'takeaway-theme'),
    );
}
