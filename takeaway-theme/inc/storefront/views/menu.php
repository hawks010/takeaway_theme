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

$heart = static function (array $it) use ($h): string {
	return '<button type="button" class="fav" data-action="fav" data-id="' . $h->a($it['id']) . '" aria-pressed="false" aria-label="' . $h->a($h->ux('saveFav', array('name' => $it['name']))) . '">' . $h->icon('heart') . '</button>';
};
$row = static function (array $it) use ($h, $allergens_on): string {
	$sold = !empty($it['sold']);
	$can = $h->can_add();
	$left = !$sold && !empty($it['left']) && TT_Features_Front::on('inventory_lite') ? '<span class="tag tag--warn item__left">' . $h->e($h->ux('onlyLeft', array('n' => (int) $it['left']))) . '</span>' : '';
	$tag = $sold ? '<span class="tag">' . $h->U('soldOutToday') . '</span>' : ($it['badge'] !== '' ? '<span class="tag tag--accent">' . $h->e($it['badge']) . '</span>' : '');
	$alg = $allergens_on && $it['allergens'] ? '<span class="tag tag--warn">' . $h->e($h->ux('containsList', array('list' => strtolower(implode(', ', (array) $it['allergens']))))) . '</span>' : '';
	$add = $sold || !$can ? '' : '<span class="item__add' . ($it['img'] ? '' : ' item__add--bare') . '" aria-hidden="true">' . $h->icon('plus') . '</span>';
	return '<button type="button" class="item' . ($sold ? ' is-sold' : '') . '" data-action="item" data-id="' . $h->a($it['id']) . '" data-pid="' . (int) $it['pid'] . '" data-allergens="' . $h->a(implode(' ', (array) $it['allergen_ids'])) . '"' . ($sold || !$can ? ' disabled aria-disabled="true"' : '') . '>'
		. '<span><span class="item__name">' . $h->e($it['name']) . '</span><span class="item__desc">' . $h->e($it['desc']) . '</span>'
		. '<span class="item__foot"><span class="item__price">' . $h->money((int) $it['price']) . '</span>' . $tag . $left . $alg . '</span></span>'
		. ($it['img'] ? '<span class="item__thumb">' . $h->img($it['img']) . $add . '</span>' : $add)
		. '<span class="sr">' . $h->e($sold ? $h->ux('soldOutSr') : ($can ? $h->ux('viewOptions') : '')) . '</span></button>';
};
$card = static function (array $it) use ($h): string {
	return '<button type="button" class="card" data-action="item" data-id="' . $h->a($it['id']) . '" data-pid="' . (int) $it['pid'] . '" data-allergens="' . $h->a(implode(' ', $it['allergen_ids'])) . '"' . (!$h->can_add() || $it['sold'] ? ' disabled aria-disabled="true"' : '') . '><div class="card__img">' . $h->img($it['img']) . '</div>'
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
		$rows .= '<div class="iw' . ($it['img'] ? '' : ' iw--bare') . '">' . $row($it) . $heart($it) . '</div>';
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
	$reward = $h->str('order.stamp') !== '' ? $h->str('order.stamp') : $h->ux('order');
	$loyalty = '<div class="mloy">' . $h->motif('motif--card') . '<p class="mloy__k">' . $h->icon('gift') . $h->U('loyaltyCard') . '</p><div class="mloy__dots" aria-hidden="true">' . $dots . '</div>'
		. '<p class="mloy__t"><b>' . $h->e($h->ux('stampsLabel', array('n' => $st, 'target' => $target))) . '.</b> ' . $h->e($st >= $target ? $h->ux('cardFull') : $h->ux('stampsLeft', array('n' => $target - $st, 'reward' => $reward))) . '</p></div>';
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
	. '<button type="button" class="sbag__svc" data-action="open-time" aria-haspopup="dialog" aria-controls="tt-method">' . $h->icon('bike') . '<span><b data-method-label>' . $h->U('delivery') . '</b>' . $h->U('asap') . '</span><span class="link">' . $h->U('change') . '</span></button>'
	. '<div class="sbag__empty"><span class="sbag__ic">' . $h->icon('bag') . '</span><p><b>' . $h->U('bagEmpty') . '</b>' . $h->U('bagEmptyText') . '</p>'
	. ($pick ? '<button type="button" class="mini" data-action="quick" data-id="' . $h->a($pick['id']) . '" data-pid="' . (int) $pick['pid'] . '"><span class="mini__name">' . $h->e($h->ux('tryDish', array('name' => $pick['name']))) . '</span><span class="mini__row"><span class="num">' . $h->money((int) $pick['price']) . '</span>' . $h->icon('plus') . '</span></button>' : '')
	. '</div>';


$method = '<dialog id="tt-method" class="storefront-method" aria-labelledby="tt-method-title">'
	. '<h2 id="tt-method-title">' . $h->U('orderMethod') . '</h2>'
	. '<div class="seg" role="group" aria-labelledby="tt-method-title">'
	. '<button type="button" data-seg="method" data-value="delivery" aria-pressed="true">' . $h->U('delivery') . '</button>'
	. '<button type="button" data-seg="method" data-value="collection" aria-pressed="false">' . $h->U('collection') . '</button></div>'
	. '<form method="dialog"><button type="submit" class="sbtn sbtn--accent">' . $h->U('done') . '</button></form></dialog>';

$hero_img = $h->src($h->get('menuPage.hero'));
$area = $h->str('menuPage.area');

return '<section class="mhero"><div class="wrap mhero__in"><div class="mhero__copy">'
	. '<p class="mhero__status"><span class="mhero__dot" aria-hidden="true"></span>' . $h->e($h->status_text()) . ' · <span' . $h->de('biz.town') . '>' . $h->e($h->str('biz.town')) . '</span></p>'
	. '<h1 class="mhero__title">' . $h->e($h->brand['name']) . '</h1>' . $h->T('menuPage.lede', 'p', 'mhero__lede')
	. '<ul class="mhero__facts"><li>' . $h->icon('store') . $h->e($h->ux('collectIn', array('range' => $h->range('pickup')))) . '</li>'
	. '<li>' . $h->icon('bike') . $h->e($h->ux('deliveryFee', array('fee' => $h->money((int) $h->order('fee'))))) . ($area !== '' ? ' · <span' . $h->de('menuPage.area') . '>' . $h->e($area) . '</span>' : '') . '</li>'
	. '<li>' . $h->icon('shield') . $h->U('noAccount') . '</li></ul></div>'
	. '<div class="mhero__art" aria-hidden="true"><span class="mhero__disc"></span>' . ($hero_img !== '' ? '<img src="' . esc_url($hero_img) . '" alt="" fetchpriority="high"' . ($h->edit ? ' data-edit-img="menuPage.hero"' : '') . '>' : '') . '</div></div></section>'
	. '<div class="mlay">'
	. '<aside class="mrail" aria-label="' . $h->a($h->ux('menuSections')) . '"><div class="mrail__in"><p class="mrail__h">' . $h->U('onTheMenu') . '</p>'
	. '<button type="button" class="mrail__link" data-action="cat" data-cat="all" aria-current="true">' . $h->U('everything') . '<span>' . count($items) . '</span></button>' . $rail . $h->feature('loyalty', 'points') . $loyalty . '</div></aside>'
	. '<div class="mlay__main"><div class="mobile-service"><div class="seg" role="group" aria-label="' . $h->a($h->ux('orderMethod')) . '"><span class="seg__thumb" aria-hidden="true"></span>'
	. '<button type="button" data-seg="method" data-value="delivery" aria-pressed="true">' . $h->icon('bike') . $h->U('delivery') . '</button>'
	. '<button type="button" data-seg="method" data-value="collection" aria-pressed="false">' . $h->icon('store') . $h->U('collection') . '</button></div>'
	. '<button type="button" class="time-chip" data-action="open-time" aria-haspopup="dialog" aria-controls="tt-method">' . $h->icon('clock') . '<span>' . $h->U('asap') . '</span></button></div>'
	. $shelf
	. $h->feature('meal_deals', 'deals')
	. '<div class="mtools"><div class="cats__filters" role="group" aria-label="' . $h->a($h->ux('filters')) . '"><button type="button" class="chip chip--fav" data-action="fav-only" aria-pressed="false">' . $h->icon('heart') . $h->U('favourites') . '<span class="chip__n" data-fav-count>0</span></button>' . $chips . '</div>' . $search . '</div>'
	. $h->feature('allergen_filters', 'allergens')
	. $note
	. '<nav class="cats" aria-label="' . $h->a($h->ux('menuSections')) . '"><div class="cats__inner"><div class="cats__list"><button type="button" class="pill" data-action="cat" data-cat="all" aria-current="true">' . $h->U('everything') . '</button>' . $pills . '</div></div></nav>'
	. '<div class="menu">' . $sections . '</div></div>'
	. '<aside class="mside" aria-label="' . $h->a($h->ux('yourOrder')) . '"><div class="mside__in" id="sbag">' . $side . '</div></aside>'
	. '</div>'
	. $method . '<div class="site site--menu">' . $h->view_file('footer') . '</div>';
