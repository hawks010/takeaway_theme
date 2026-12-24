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
$cart = function_exists('is_cart') && is_cart();
$checkout = function_exists('is_checkout') && is_checkout() && function_exists('is_wc_endpoint_url') && !is_wc_endpoint_url();
$account = function_exists('is_account_page') && is_account_page();
if (!TT_Cart::enabled() && ($cart || $checkout)) {
	$content = '<p>' . esc_html__('This shop does not take online orders.', 'takeaway-theme') . '</p><p><a href="' . esc_url($h->url('browse')) . '">' . $h->U('browseFullMenu') . '</a></p>';
}
$heading = $title !== '' && !preg_match('/<h1\b/i', $content) ? '<h1 class="sh2 woo-shell__title">' . $h->e($title) . '</h1>' : '';
$screen = $cart ? 'basket' : ($checkout ? 'checkout' : ($account ? 'account' : ''));
$class = $screen !== '' ? ' woo-shell--' . $screen . ' tt-order-app' : '';
$back = '<a class="tt-order-back" href="' . esc_url($h->url('browse')) . '">' . esc_html__('Back to menu', 'takeaway-theme') . '</a>';
if ($screen === 'account' && is_user_logged_in()) {
	$class .= ' tt-account-shell';
	$photo = $h->src($h->get('menuPage.hubHero')) ?: $h->src($h->get('home.heroBg'));
	$back = '';
	$heading = '<header class="tt-account-banner">'
		. ($photo ? '<img alt="" fetchpriority="high" src="' . esc_url($photo) . '">' : '')
		. '<div><p>' . $h->e($h->brand['name']) . '</p>'
		. (preg_match('/<h1\b/i', $content) ? '' : '<h1>' . esc_html__('My account', 'takeaway-theme') . '</h1>')
		. '<a href="' . esc_url($h->url('browse')) . '">' . $h->icon('bag') . esc_html__('Browse the menu', 'takeaway-theme') . $h->arrow() . '</a>'
		. '</div></header>';
}
if ($screen === 'checkout') {
	$back = '<a class="tt-order-back" href="' . esc_url(wc_get_cart_url()) . '">' . esc_html__('Back to basket', 'takeaway-theme') . '</a>';
}
if ($screen === 'basket' && TT_Cart::enabled()) {
	$empty = '<div class="sbag__empty"><p>' . $h->U('bagEmptyText') . '</p><a class="btn btn--primary" href="' . esc_url($h->url('browse') . '#cat-' . ($h->look['menu']['categories'][0][0] ?? '')) . '">' . $h->U('browseFullMenu') . '</a></div>';
	$content = '<div data-order-basket hidden>' . $empty . '</div><div data-order-native-basket>' . $content . '</div>';
}
return $h->wrap('<section class="woo-shell' . $class . '" data-order-screen="' . esc_attr($screen) . '"><div class="wrap woo-shell__in">'
	. ($screen !== '' ? $back : '') . $heading . $content . '</div></section>', 'site--sub site--woo');
