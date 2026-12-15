<?php
// Task 4: the menu comes from WooCommerce products.

function tt_menu_fixture(): void {
	$GLOBALS['products'] = []; $GLOBALS['terms'] = [];
	tt_term(10, 'burgers', 'Smash burgers', 'Made to order.');
	tt_term(11, 'sides', 'Sides');
	tt_term(12, 'drinks', 'Drinks'); // no products
	tt_product(1, ['name' => 'The Double Stack', 'slug' => 'double', 'price' => '9.95', 'image_id' => 7, 'category_ids' => [10], 'short_description' => '<p>Two seared patties.</p>'],
		['_ttos_badges' => 'Best seller, New', '_ttos_allergens' => 'Gluten, Milk', '_tt_hero_word' => 'Double', '_tt_cut_id' => 8]);
	tt_product(2, ['name' => 'Paprika Fries', 'slug' => 'fries', 'price' => '3.5', 'category_ids' => [11], 'description' => 'Skin-on fries.']);
	tt_product(3, ['name' => 'Wings', 'slug' => 'wings', 'price' => '6', 'category_ids' => [11], 'stock_status' => 'outofstock', 'image_id' => 9], ['_tt_cut_id' => 10]);
	tt_product(4, ['name' => 'Cheesecake', 'slug' => 'cheesecake', 'price' => '4', 'category_ids' => [11], 'manage_stock' => true, 'stock_quantity' => 0, 'image_id' => 11], ['_tt_cut_id' => 12]);
	tt_product(5, ['name' => 'Secret', 'slug' => 'secret', 'price' => '1', 'category_ids' => [12], 'status' => 'draft']);
}

test('Products map to the prototype item shape', function () {
	tt_menu_fixture();
	$it = TT_Menu_Source::item('double');
	eq($it['id'], 'double');
	eq($it['pid'], 1);
	eq($it['name'], 'The Double Stack');
	eq($it['cat'], 'burgers');
	eq($it['price'], 995);
	eq($it['img'], 'https://fixture.invalid/uploads/7.jpg');
	eq($it['cut'], 'https://fixture.invalid/uploads/8.jpg');
	eq($it['desc'], 'Two seared patties.');
	eq($it['badge'], 'Best seller');
	eq($it['allergens'], ['Gluten', 'Milk']);
	eq($it['allergen_ids'], ['cereals-gluten', 'milk']);
	eq($it['word'], 'Double');
	eq($it['sold'], false);
	eq(TT_Menu_Source::item('fries')['word'], 'Paprika Fries');
	eq(TT_Menu_Source::item('fries')['desc'], 'Skin-on fries.');
	eq(TT_Menu_Source::item('fries')['price'], 350);
	eq(TT_Menu_Source::item('secret'), null, 'drafts are not on the menu');
	eq(TT_Menu_Source::item('nope'), null);
});

test('No image gives an empty img', function () {
	tt_menu_fixture();
	eq(TT_Menu_Source::item('fries')['img'], '');
	eq(TT_Menu_Source::item('fries')['cut'], '');
	eq(TT_Menu_Source::item('fries')['badge'], '');
	eq(TT_Menu_Source::item('fries')['allergens'], []);
});

test('Bundled dish photos can use transparent companions in subfolders', function () {
	foreach (['chicken-offer', 'wings-detail', 'chicken-burger', 'chicken-rice'] as $photo) {
		$source = 'openings/' . $photo;
		eq(TT_Menu_Source::bundled_cut($source . '.webp'), $source . '-cut.webp');
	}
	eq(TT_Menu_Source::bundled_cut('chicken-a'), 'chicken-a-cut.webp');
	eq(TT_Menu_Source::bundled_cut('https://example.test/chicken-a.webp'), '');
	eq(TT_Menu_Source::bundled_cut('../img/chicken-a.webp'), '');
});

test('Stage hero falls back when a dish has no cut-out', function () {
	tt_menu_fixture();
	check(TT_Menu_Source::hero_ready([['id' => 'double', 'word' => 'Double']]), 'double has a cut-out');
	check(!TT_Menu_Source::hero_ready([['id' => 'double'], ['id' => 'fries']]), 'fries has no cut-out');
	check(TT_Menu_Source::hero_ready([['id' => 'double'], ['id' => 'wings']]), 'sold-out dishes are skipped, not blocking');
	check(!TT_Menu_Source::hero_ready([['id' => 'nope']]), 'nothing to show');
	check(!TT_Menu_Source::hero_ready([]));
	TT_Store::apply_look('burger');
	TT_Store::set('home.heroStyle', 'stage');
	TT_Store::set('home.rotator', [['id' => 'double', 'word' => 'Double'], ['id' => 'fries', 'word' => 'Fries']]);
	$html = TT_Renderer::page('home');
	check(isset(tt_classes($html)['hhp']), 'missing cut-out uses the photo template');
	check(!isset(tt_classes($html)['hh__slide']), 'no stage when falling back to the photo');
});

test('Sold-out and over-limit products are flagged', function () {
	tt_menu_fixture();
	eq(TT_Menu_Source::item('wings')['sold'], true, 'out of stock');
	eq(TT_Menu_Source::item('cheesecake')['sold'], false, 'limit only counts with Inventory Lite on');
	TTOS_Settings::update_section('modules', ['inventory_lite' => 1]);
	TT_Menu_Source::flush();
	eq(TT_Menu_Source::item('cheesecake')['sold'], true, 'limited quantity used up');
});

test('Empty categories are hidden', function () {
	tt_menu_fixture();
	eq(TT_Menu_Source::cats(), [['burgers', 'Smash burgers', 'Made to order.'], ['sides', 'Sides', '']]);
});
