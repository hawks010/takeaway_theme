<?php
// Task 8: paid Takeaway OS modules on the storefront.

function tt_module(string $m, bool $on): void {
	$GLOBALS['options']['ttos_settings']['modules'][$m] = $on;
	TT_Store::flush();
	TT_Menu_Source::flush();
}

/** Seed what each module needs to have something to show. */
function tt_feature_data(): void {
	$GLOBALS['options']['ttos_meal_deals'] = [['id' => 'd1', 'name' => 'Burger box', 'description' => 'A burger, fries and a drink', 'price' => '9.50', 'product_id' => 187, 'active' => 1, 'main_cats' => [101], 'side_cats' => [], 'drink_cats' => []]];
	tt_product(187, ['name' => 'Burger box', 'slug' => 'burger-box', 'price' => '9.50']);
	$GLOBALS['options']['ttos_site_content']['offers'] = ['items' => [['title' => 'Two for Tuesday', 'text' => 'Two burgers for £12', 'image_id' => 0, 'cta_text' => 'Order', 'cta_url' => '/menu/']]];
	$GLOBALS['products'][2]->data['manage_stock'] = true;
	$GLOBALS['products'][2]->data['stock_quantity'] = 3;
	$GLOBALS['products'][3]->meta['_ttos_allergens'] = 'milk,eggs';
	TT_Menu_Source::flush();
	TT_Store::flush();
}

const TT_FX = [
	'loyalty'          => ['menu', 'fx-points'],
	'stamp_cards'      => ['home', 'fx-stamps'],
	'meal_deals'       => ['menu', 'fx-deals'],
	'allergen_filters' => ['menu', 'fx-allergens'],
	'inventory_lite'   => ['menu', 'item__left'],
	'advanced_zones'   => ['home', 'fx-zones'],
	'promo_engine'     => ['home', 'fx-offers'],
];

test('Each customer-facing module renders only when enabled', function () {
	foreach (TT_FX as $module => [$view, $cls]) {
		tt_test_reset();
		tt_seed_menu('burger');
		$GLOBALS['caps']['manage_options'] = true;
		TT_Store::apply_look('burger');
		tt_feature_data();
		tt_module($module, false);
		check(!isset(tt_classes(TT_Renderer::page($view))[$cls]), "$module off: .$cls rendered");
		tt_module($module, true);
		if (in_array($module, ['loyalty', 'stamp_cards'], true)) {
			check(!isset(tt_classes(TT_Renderer::page($view))[$cls]), "$module hidden for a guest");
			$GLOBALS['logged_in'] = true;
		}
		check(isset(tt_classes(TT_Renderer::page($view))[$cls]), "$module on: .$cls missing");
		$show = TT_Features_Front::MODULES[$module];
		TT_Store::set($show, false);
		check(!isset(tt_classes(TT_Renderer::page($view))[$cls]), "$module on but $show hidden: .$cls rendered");
	}
});

test('A switched-off module loads no scripts', function () {
	foreach (array_keys(TT_FX) as $m) tt_module($m, false);
	eq(TT_Features_Front::assets(), [], 'no module, no script');
	tt_module('advanced_zones', true);
	$a = TT_Features_Front::assets();
	eq(array_keys($a), ['tt-fx-zones'], 'only the zones script');
	check(is_file(dirname(TT_STOREFRONT_DIR, 2) . '/' . $a['tt-fx-zones']), 'script file exists');
	tt_module('allergen_filters', true);
	eq(array_keys(TT_Features_Front::assets()), ['tt-fx-zones', 'tt-fx-allergens']);
});

test('Stamp data with stamp_cards off renders nothing and does not error', function () {
	tt_seed_menu('neon');
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look('neon');
	$GLOBALS['options']['ttos_stamp_cards'] = ['a@b.test' => ['count' => 4]];
	tt_module('stamp_cards', false);
	foreach (['home', 'menu'] as $view) {
		$c = tt_classes(TT_Renderer::page($view, ['stamps' => 4]));
		check(!isset($c['fx-stamps']) && !isset($c['mloy']) && !isset($c['hb__t--club']), "$view shows stamps");
	}
	tt_module('stamp_cards', true);
	$GLOBALS['logged_in'] = true;
	$GLOBALS['options']['ttos_feature_settings']['loyalty']['stamp_target'] = '6';
	$html = TT_Renderer::page('menu', ['stamps' => 4]);
	eq(substr_count($html, '<i class="on">'), 4, 'four stamps filled');
	check(preg_match('/class="mloy__dots"[^>]*>(?:<i[^>]*><\/i>){6}<\/div>/', $html) === 1, 'card has the target of 6');
});

test('The shared stamp card explains the configured coupon and the customer’s progress', function () {
	tt_home('pub');
	tt_module('stamp_cards', true);
	$GLOBALS['logged_in'] = true;
	$GLOBALS['options']['ttos_feature_settings']['loyalty'] = ['stamp_target' => '6', 'reward_coupon_amount' => '7.50'];
	$html = TT_Renderer::page('home', ['stamps' => 4]);
	check(str_contains($html, 'Collect 6 stamps to unlock a £7.50 coupon'), 'reads the actual coupon amount');
	check(str_contains($html, '4 of 6 stamps'), 'shows progress in text');
	check(str_contains($html, '2 more to complete your card.'), 'shows the remaining count');
	check(str_contains($html, 'an order placed through your account is completed'), 'explains when an order earns a stamp');
	$GLOBALS['options']['ttos_feature_settings']['loyalty']['stamp_target'] = '20';
	$html = TT_Renderer::page('home', ['stamps' => 20]);
	check(str_contains($html, 'max="20" value="20"'), 'a large stamp target uses a progress indicator');
	check(str_contains($html, 'Card complete.'), 'the finished card has a distinct message');
});

test('Imported meal recipes keep priced choices and notes per component', function () {
	tt_seed_menu('burger');
	tt_feature_data();
	tt_module('meal_deals', true);
	$main = $GLOBALS['products'][1];
	$side = tt_product(188, ['name' => 'Chips', 'slug' => 'chips-qa', 'price' => '3', 'category_ids' => [200]]);
	$GLOBALS['options']['ttos_meal_deals']['d1'] = array_shift($GLOBALS['options']['ttos_meal_deals']);
	$GLOBALS['options']['ttos_meal_deals']['d1']['side_cats'] = [200];
	$main->meta['_ttos_option_groups'] = wp_json_encode([
		['name' => 'Sauce', 'type' => 'single', 'required' => true, 'options' => [['label' => 'Hot sauce', 'price' => '0.50']]],
	]);
	$side->meta['_ttos_option_groups'] = wp_json_encode([
		['name' => 'Dip', 'type' => 'single', 'required' => true, 'options' => [['label' => 'Garlic mayo', 'price' => '1.00']]],
	]);
	check(TTOS_Features::is_meal_deal_product($GLOBALS['products'][187]), 'Unmarked legacy Woo product belongs to its saved recipe');
	$parts = ['main' => 1, 'side' => 188];
	$choices = ['main' => ['options' => [['Hot sauce']], 'note' => 'No onions'], 'side' => ['options' => [['Garlic mayo']]]];
	$meal = TTOS_Features::prepare_meal_deal(187, 'd1', $parts, $choices, 2);
	eq($meal['ttos_extra_total'], 1.5);
	eq($meal['ttos_meal_configuration']['main']['ttos_item_note'], 'No onions');
	eq($meal['ttos_meal_configuration']['side']['ttos_options'][0]['label'], 'Garlic mayo');
	check(isset(TTOS_Features::prepare_meal_deal(187, 'd1', $parts, ['main' => $choices['main']], 2)['error']), 'An incomplete configured component cannot be ordered');
	check(isset(TTOS_Features::prepare_meal_deal(187, 'd1', ['main' => 1, 'side' => 1], $choices, 2)['error']), 'A product from the wrong category cannot fill a part');
});
