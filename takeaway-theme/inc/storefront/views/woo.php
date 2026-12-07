<?php
/**
 * WooCommerce pages (cart, checkout, my account) inside the storefront header and footer.
 * args.content is the page's own WooCommerce output, rendered by WordPress with every hook intact.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$content = (string) ($h->args['content'] ?? '');
$title = (string) ($h->args['title'] ?? '');
$heading = $title !== '' && !preg_match('/<h1\b/i', $content) ? '<h1 class="sh2 woo-shell__title">' . $h->e($title) . '</h1>' : '';
return $h->wrap('<section class="woo-shell"><div class="wrap woo-shell__in">' . $heading . $content . '</div></section>', 'site--sub site--woo');
