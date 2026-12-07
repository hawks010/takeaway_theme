<?php
/**
 * WooCommerce pages (cart, checkout, my account) inside the storefront header and footer.
 * args.content is the page's own WooCommerce output, rendered by WordPress with every hook intact.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

return $h->wrap('<section class="woo-shell"><div class="wrap woo-shell__in">' . (string) ($h->args['content'] ?? '') . '</div></section>', 'site--sub site--woo');
