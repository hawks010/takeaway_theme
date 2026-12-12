<?php
// Task 7: ordering state reflected in the storefront, and the basket config for storefront.js.

function tt_override(string $mode): void {
	$GLOBALS['options']['ttos_site_content']['opening_times'] = ['override' => $mode];
	TT_Store::flush();
}

test('Closed shop allows viewing options and disables quick add', function () {
	foreach (['burger', 'curry', 'neon'] as $key) {
		tt_seed_menu($key);
		$GLOBALS['caps']['manage_options'] = true;
		TT_Store::apply_look($key);
		tt_override('force_closed');
		eq(TT_Cart::state()['mode'], 'closed');
		foreach (['home', 'menu'] as $view) {
			$html = TT_Renderer::page($view);
			check(isset(tt_classes($html)['oclosed']), "$key $view: closed banner");
			preg_match_all('/<button[^>]*data-action="quick-add"[^>]*>/', $html, $matches);
			foreach ($matches[0] as $button) check(strpos($button, ' disabled') !== false, "$key $view allowed a quick add while closed");
			foreach (['hb__add', 'tcard__add', 'sticker', 'mini'] as $cls) check(!isset(tt_classes($html)[$cls]), "$key $view: .$cls still offered");
		}
		tt_override('force_open');
		$html = TT_Renderer::page('menu');
		check(!isset(tt_classes($html)['oclosed']), "$key open: no closed banner");
		check(isset(tt_classes($html)['item-action--quick']), "$key open: add buttons back");
	}
	eq(TT_Cart::config()['state'], ['open' => true, 'preorder' => false]);
	eq(TT_Cart::config()['nonce'], wp_create_nonce('wc_store_api'));
	check(strpos(TT_Cart::config()['api'], '/wc/store/v1/') !== false, 'store api url');
	$first = TT_Looks::get('neon')['menu']['items'][0]['id'];
	eq(TT_Cart::config()['items'][$first], 1, 'dish slug maps to product id');
	foreach (TT_Cart::UI as $k) check(TT_Cart::config()['ui'][$k] !== '', "ui.$k for storefront.js");
});

test('Pre-order shop labels the CTA as pre-order', function () {
	tt_seed_menu('burger');
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look('burger');
	tt_override('preorder');
	eq(TT_Cart::state()['mode'], 'preorder');
	eq(TT_Cart::config()['state'], ['open' => false, 'preorder' => true]);
	TT_Store::set('ui.preorderNow', 'Book ahead ✓');
	TT_Store::set('ui.orderNow', 'Grab it now');
	foreach (['home', 'menu'] as $view) {
		$html = TT_Renderer::page($view);
		check(strpos($html, 'Book ahead ✓') !== false, "$view: pre-order label");
		check(strpos($html, 'Grab it now') === false, "$view: still says order now");
		check(!isset(tt_classes($html)['oclosed']), "$view: not closed");
	}
	check(isset(tt_classes(TT_Renderer::page('menu'))['item-action--quick']), 'pre-order still adds');
});

test('Cart, checkout and account pages sit inside the storefront chrome', function () {
	tt_seed_menu('burger');
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look('burger');
	$html = TT_Renderer::page('woo', ['content' => '<form class="woocommerce-cart-form"><input name="cart"></form>']);
	$c = tt_classes($html);
	check(isset($c['site-header']) && isset($c['sfoot']), 'header and footer');
	check(isset($c['woocommerce-cart-form']), 'WooCommerce output kept as is');
	check(isset($c['site--woo']), 'woo wrapper');
	foreach (['cart' => 'is_cart', 'checkout' => 'is_checkout', 'account' => 'is_account_page'] as $k => $fn) {
		$GLOBALS['wp_is'] = ['woo' => $k];
		eq(TT_Routes::view(), 'woo', "$k page routes to woo");
	}
});


test('Provisioned WooCommerce shop routes to the storefront menu only with a look', function () {
	$GLOBALS['wp_is'] = ['woo' => 'shop'];
	eq(TT_Routes::view(), 'menu');
	eq(TT_Routes::maybe_render('menu'), false);
	tt_seed_menu('burger');
	TT_Store::apply_look('burger');
	ob_start();
	try {
		eq(TT_Routes::maybe_render('menu'), true);
		$html = (string) ob_get_contents();
		check(strpos($html, 'data-preset="burger"') !== false);
	} finally {
		ob_end_clean();
	}
});
