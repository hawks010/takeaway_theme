<?php
/**
 * Menu page: hero, category rail, popular shelf, filters, the grouped menu and the order panel.
 * Port of app.js viewMenu() 179, rowItem() 255, cardItem() 266 and sideBag() 226. The server renders
 * the whole menu; storefront.js (Task 7) filters it and fills the order panel from the Store API.
 * The loyalty card shows only when Stamp Cards is on (Task 8 supplies the stamps).
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$items = TT_Menu_Source::items();
$cats = TT_Menu_Source::cats();
$diets = array(
	'veggie' => array('dietVeggie', array('Vegetarian', 'Vegan')),
	'vegan'  => array('dietVegan', array('Vegan')),
	'halal'  => array('dietHalal', array('Halal')),
	'spicy'  => array('dietSpicy', array('Spicy')),
);
$allergens_on = $h->on('show.menu.allergens');
$ordering_enabled = TT_Cart::enabled();
$item_crop = str_replace('x', ' / ', TT_Layouts::choice('menuPage.itemCrop', $h->str('menuPage.itemCrop')));

$heart = static function (array $it) use ($h): string {
	return '<button type="button" class="fav" data-action="fav" data-id="' . $h->a($it['id']) . '" aria-pressed="false" aria-label="' . $h->a($h->ux('saveFav', array('name' => $it['name']))) . '">' . $h->icon('heart') . '</button>';
};
$row = static function (array $it) use ($h, $allergens_on, $heart): string {
	$sold = !empty($it['sold']);
	$left = !$sold && !empty($it['left']) && TT_Features_Front::on('inventory_lite') ? '<span class="tag tag--warn item__left">' . $h->e($h->ux('onlyLeft', array('n' => (int) $it['left']))) . '</span>' : '';
	$tag = $sold ? '<span class="tag">' . $h->U('soldOutToday') . '</span>' : ($it['badge'] !== '' ? '<span class="tag tag--accent">' . $h->e($it['badge']) . '</span>' : '');
	$allergen_known = isset($it['allergen_ids']) && is_array($it['allergen_ids']);
	$allergens = $allergens_on && !$allergen_known ? '<p class="item__allergens">' . $h->e(__('Allergen information unavailable. Please contact the shop.', 'takeaway-theme')) . '</p>' : ($allergens_on && !empty($it['allergens']) ? '<p class="item__allergens"><strong>' . $h->U('itemAllergens') . '</strong> '
		. $h->e($h->ux('containsList', array('list' => strtolower(implode(', ', (array) $it['allergens']))))) . '</p>' : '');
	$photo = $h->img($it['img']) ?: $h->photo_placeholder();
	return '<div class="iw"><article id="dish-' . $h->a($it['id']) . '" class="item' . ($sold ? ' is-sold' : '') . '" data-id="' . $h->a($it['id']) . '" data-pid="' . (int) $it['pid']
		. '" data-allergen-known="' . ($allergen_known ? '1' : '0') . '" data-allergens="' . $h->a(implode(' ', (array) ($it['allergen_ids'] ?? array()))) . '">'
		. '<span class="item__thumb">' . $photo . '</span>'
		. '<div class="item__info"><button type="button" class="item__name" data-action="item" data-id="' . $h->a($it['id']) . '"'
		. (TT_Menu_Source::orderable($it) ? '' : ' disabled') . '>' . $h->e($it['name']) . '</button><p class="item__desc">' . $h->e($it['desc']) . '</p>'
		. '<div class="item__foot"><span class="item__price">' . $h->money((int) $it['price']) . '</span>' . $tag . $left . '</div>'
		. $h->item_action($it) . $allergens . '</div></article>' . $heart($it) . '</div>';
};
$card = static function (array $it) use ($h): string {
	$photo = $h->img($it['img']) ?: $h->photo_placeholder();
	return '<button type="button" class="card" data-action="item" data-id="' . $h->a($it['id']) . '" data-pid="' . (int) $it['pid'] . '" data-allergen-known="' . (isset($it['allergen_ids']) && is_array($it['allergen_ids']) ? '1' : '0') . '" data-allergens="' . $h->a(implode(' ', (array) ($it['allergen_ids'] ?? array()))) . '"' . (TT_Menu_Source::orderable($it) ? '' : ' disabled') . '><div class="card__img">' . $photo . '</div>'
		. '<div class="card__body"><div><div class="card__name">' . $h->e($it['name']) . '</div><div class="card__meta">' . $h->money((int) $it['price']) . ($it['badge'] !== '' ? ' · ' . $h->e($it['badge']) : '') . '</div></div></div></button>';
};

/* Grouped menu, in category order. */
$sections = '';
$rail = '';
$pills = '';
foreach ($cats as $c) {
	list($id, $label, $sub) = $c;
	$list = array_values(array_filter($items, static function ($it) use ($id) { return $it['cat'] === $id; }));
	$rows = '';
	foreach ($list as $it) {
		$rows .= $row($it);
	}
	$sections .= '<section class="menu__sec" id="cat-' . $h->a($id) . '" data-cat="' . $h->a($id) . '"><h2 class="h2">' . $h->e($label) . '</h2>' . ($sub !== '' ? '<p class="menu__sub">' . $h->e($sub) . '</p>' : '') . '<div class="menu__grid">' . $rows . '</div></section>';
	$rail .= '<button type="button" class="mrail__link" data-action="cat" data-cat="' . $h->a($id) . '" aria-current="false">' . $h->e($label) . '<span>' . count($list) . '</span></button>';
	$pills .= '<button type="button" class="pill" data-action="cat" data-cat="' . $h->a($id) . '" aria-current="false">' . $h->e($label) . '</button>';
}
if ($sections === '') {
	$sections = '<div class="mempty"><span class="mempty__ic">' . $h->icon('bag') . '</span><h3>' . $h->U('menuEmpty') . '</h3><p>' . $h->U('menuEmptyText') . '</p></div>';
}

/* Loyalty card (Stamp Cards module). */
$loyalty = '';
if (TT_Features_Front::on('stamp_cards')) {
	$stampcard = TT_Features_Front::stamps();
	$target = $stampcard['target'];
	$st = isset($h->args['stamps']) ? min((int) $h->args['stamps'], $target) : $stampcard['count'];
	$dots = '';
	for ($i = 0; $i < $target; $i++) {
		$dots .= '<i' . ($i < $st ? ' class="on"' : '') . '></i>';
	}
	$loyalty = '<div class="mloy">' . $h->motif('motif--card') . '<p class="mloy__k">' . $h->icon('gift') . $h->U('loyaltyCard') . '</p><div class="mloy__dots" aria-hidden="true">' . $dots . '</div>'
		. '<p class="mloy__t"><b>' . $h->e($h->ux('stampsLabel', array('n' => $st, 'target' => $target))) . '.</b> ' . $h->e($h->stamp_progress($st, $target)) . '</p></div>';
}

/* Popular shelf. */
$shelf = $h->section('show.menu.popular', static function () use ($h, $card, $heart) {
	$out = '';
	foreach ($h->items((array) $h->get('home.popular')) as $it) {
		$out .= '<div class="cw">' . $card($it) . $heart($it) . '</div>';
	}
	return $out === '' ? '' : '<section class="shelf"><div class="shelf__head"><h2 class="h2">' . $h->U('popularNow') . '</h2><div class="shelf__nav"><button type="button" data-action="shelf" data-dir="-1" aria-label="' . $h->a($h->ux('scrollBack')) . '">' . $h->icon('back') . '</button><button type="button" data-action="shelf" data-dir="1" aria-label="' . $h->a($h->ux('scrollForward')) . '">' . $h->icon('chev') . '</button></div></div><div class="shelf__track" id="shelf">' . $out . '</div></section>';
});

/* Favourites, diet chips and search. */
$chips = '';
foreach ($diets as $d => $def) {
	foreach ($items as $it) {
		if (in_array($it['badge'], $def[1], true)) {
			$chips .= '<button type="button" class="chip" data-action="diet" data-d="' . $d . '" aria-pressed="false">' . $h->U($def[0]) . '</button>';
			break;
		}
	}
}
$search = $h->section('show.menu.search', static function () use ($h) {
	return '<label class="search">' . $h->icon('search') . '<span class="sr">' . $h->U('searchMenu') . '</span><input type="search" id="q" placeholder="' . $h->a($h->ux('searchMenu')) . '" value="" autocomplete="off"></label>';
});
$note = $h->section('show.menu.allergens', static function () use ($h) {
	return '<p class="mnote">' . $h->icon('shield') . '<span>' . $h->U('allergyNote') . ' <a href="' . esc_url($h->url('allergens')) . '">' . $h->U('allergyLink') . '</a></span></p>';
});

/* Order panel: empty until the basket loads. */
$pick = $h->can_add() ? ($h->items((array) $h->get('home.popular'))[0] ?? null) : null;
$side = '<div class="sbag__head"><h2>' . $h->U('yourOrder') . '</h2><span data-bag-label>' . $h->e($h->ux('itemsCount', array('n' => 0))) . '</span></div>'
	. ($h->can_add() ? '<button type="button" class="sbag__svc" data-action="open-time" aria-haspopup="dialog" aria-controls="tt-method">' . $h->icon('bike') . '<span><b data-method-label>' . $h->U('delivery') . '</b>' . $h->U('asap') . '</span><span class="link">' . $h->U('change') . '</span></button>' : '')
	. '<div class="sbag__empty"><span class="sbag__ic">' . $h->icon('bag') . '</span><p><b>' . $h->U('bagEmpty') . '</b>' . $h->U('bagEmptyText') . '</p>'
	. ($pick ? '<button type="button" class="mini" data-action="quick" data-id="' . $h->a($pick['id']) . '" data-pid="' . (int) $pick['pid'] . '"><span class="mini__name">' . $h->e($h->ux('tryDish', array('name' => $pick['name']))) . '</span><span class="mini__row"><span class="num">' . $h->money((int) $pick['price']) . '</span>' . $h->icon('plus') . '</span></button>' : '')
	. '</div>';

$guest = '';
if ($ordering_enabled && !is_user_logged_in() && !TT_Store::reviewing_recipe()) {
	$register = get_option('woocommerce_enable_myaccount_registration') === 'yes';
	$guest = '<section class="mside__guest" aria-labelledby="checkout-guest-title"><h2 id="checkout-guest-title">'
		. $h->U('fasterCheckout') . '</h2><p>' . $h->U('saveCheckoutDetails') . '</p>'
		. '<a href="' . esc_url($h->url('account')) . '">' . $h->U($register ? 'signInOrRegister' : 'signIn') . $h->arrow() . '</a></section>';
}

$hero_img = $h->src($h->get('home.heroBg')) ?: $h->src($h->get('menuPage.hero'));
$fulfilment = $ordering_enabled ? $h->part('pc_block', false, 'catalogue-postcode', false, 'catalogue') : '';
$account_required = $ordering_enabled && !is_user_logged_in() && !TT_Store::reviewing_recipe() && get_option('woocommerce_enable_guest_checkout') === 'no'
	? '<p class="mhero__account">' . $h->icon('user') . $h->U('accountRequired') . '</p>' : '';

return '<section class="mhero menu-photo">' . ($hero_img !== '' ? '<img src="' . esc_url($hero_img) . '" alt="" class="menu-photo__img" fetchpriority="high">' : '')
	. '<div class="menu-photo__copy">'
	. '<p class="mhero__status"><span class="mhero__dot" aria-hidden="true"></span>' . $h->e($h->status_text()) . ' · <span' . $h->de('biz.town') . '>' . $h->e($h->str('biz.town')) . '</span></p>'
	. '<h1 class="mhero__title">' . $h->e($h->brand['name']) . '</h1>' . $h->T('menuPage.lede', 'p', 'mhero__lede')
	. $fulfilment . $account_required . '</div></section>'
	. '<div class="mlay">'
	. '<aside class="mrail" aria-label="' . $h->a($h->ux('menuSections')) . '"><div class="mrail__in"><p class="mrail__h">' . $h->U('onTheMenu') . '</p>'
	. '<button type="button" class="mrail__link" data-action="cat" data-cat="all" aria-current="true">' . $h->U('everything') . '<span>' . count($items) . '</span></button>' . $rail . $h->feature('loyalty', 'points') . $loyalty . '</div></aside>'
	. '<div class="mlay__main">'

	. $shelf
	. $h->feature('meal_deals', 'deals')
	. '<div class="mtools" id="menu-filters"><div class="cats__filters" role="group" aria-label="' . $h->a($h->ux('filters')) . '"><button type="button" class="chip chip--fav" data-action="fav-only" aria-pressed="false">' . $h->icon('heart') . $h->U('favourites') . '<span class="chip__n" data-fav-count>0</span></button>' . $chips . '</div>' . $search . '</div>'
	. $h->feature('allergen_filters', 'allergens')
	. $note
	. '<nav class="cats" aria-label="' . $h->a($h->ux('menuSections')) . '"><div class="cats__inner"><div class="cats__list"><button type="button" class="pill" data-action="cat" data-cat="all" aria-current="true">' . $h->U('everything') . '</button>' . $pills . '</div></div></nav>'
	. '<div class="menu" style="--item-thumb-ratio: ' . $h->a($item_crop) . '">' . $sections . '</div></div>'
	. ($ordering_enabled ? '<aside class="mside" aria-label="' . $h->a($h->ux('yourOrder')) . '"><div class="mside__in"><div class="mside__basket" id="sbag">' . $side . '</div>' . $guest . '</div></aside>' : '')
	. '</div>'
	. '<div class="site site--menu">' . $h->view_file('footer') . '</div>';
