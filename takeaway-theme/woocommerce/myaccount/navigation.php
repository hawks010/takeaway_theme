<?php
/**
 * WooCommerce account navigation with active states for grouped Takeaway sections.
 *
 * @version 9.3.0
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_account_navigation');

$items = wc_get_account_menu_items();
$current = ttheme_account_current_destination($items);
$sections = ttheme_account_sections();
$icons = array(
    'dashboard' => 'home', 'orders' => 'receipt', 'edit-address' => 'pin', 'tt-address-book' => 'pin',
    'payment-methods' => 'card', 'edit-account' => 'user', 'takeaway-rewards' => 'gift',
    'tt-preferences' => 'shield', 'tt-referrals' => 'share', 'customer-logout' => 'back',
);
?>
<nav class="woocommerce-MyAccount-navigation tt-account-navigation" aria-label="<?php esc_attr_e('Account pages', 'woocommerce'); ?>">
    <ul class="tt-account-tabs">
        <?php foreach ($items as $endpoint => $label) :
            $is_current = $endpoint === $current;
            $classes = array_diff(explode(' ', wc_get_account_menu_item_classes($endpoint)), array('is-active'));
            if ($is_current) $classes[] = 'is-active';
            $destination = $endpoint === 'edit-address' && isset($sections['tt-address-book']) ? 'tt-address-book' : $endpoint;
        ?>
            <li class="<?php echo esc_attr(implode(' ', $classes)); ?>">
                <a href="<?php echo esc_url(wc_get_account_endpoint_url($destination)); ?>"<?php if ($is_current) echo ' aria-current="page"'; ?>>
                    <?php if (isset($icons[$endpoint])) : ?><svg class="i" aria-hidden="true"><use href="#i-<?php echo esc_attr($icons[$endpoint]); ?>"/></svg><?php endif; ?>
                    <?php echo esc_html($label); ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
<?php do_action('woocommerce_after_account_navigation'); ?>
