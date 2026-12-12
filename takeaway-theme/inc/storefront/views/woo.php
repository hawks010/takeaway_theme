<?php
/**
 * WooCommerce pages (cart, checkout, my account) inside the storefront header and footer.
 * args.content is the page's own WooCommerce output, rendered by WordPress with every hook intact.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

if (TT_Routes::uses_account_entry()) {
	return $h->view_file('account-login');
}

$content = (string) ($h->args['content'] ?? '');
$title = (string) ($h->args['title'] ?? '');
if (!TT_Cart::enabled() && (is_cart() || (is_checkout() && !is_wc_endpoint_url()))) {
	$content = '<p>' . esc_html__('This shop does not take online orders.', 'takeaway-theme') . '</p><p><a href="' . esc_url($h->url('browse')) . '">' . $h->U('browseFullMenu') . '</a></p>';
}
$heading = $title !== '' && !preg_match('/<h1\b/i', $content) ? '<h1 class="sh2 woo-shell__title">' . $h->e($title) . '</h1>' : '';
$class = is_cart() ? ' woo-shell--basket' : '';
if (is_checkout() && !is_wc_endpoint_url()) {
	$class = ' woo-shell--checkout';
}
return $h->wrap('<section class="woo-shell' . $class . '"><div class="wrap woo-shell__in">' . $heading . $content . '</div></section>', 'site--sub site--woo');
