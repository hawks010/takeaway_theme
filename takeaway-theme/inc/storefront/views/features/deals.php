<?php
/** @var TT_Renderer $h */
defined('ABSPATH') || exit;

$deals = TT_Features_Front::deals();
if (!$deals) return '';
$available = TT_Features_Front::available_deals();
$requested_main = is_string($_GET['tt_meal_main'] ?? null) ? absint(wp_unslash($_GET['tt_meal_main'])) : 0;
$matched = array_filter($available, static function (array $deal) use ($requested_main): bool {
	return isset($deal['choices']['main'][$requested_main]) && TTOS_Features::meal_can_upgrade($deal);
});
$cards = '';
foreach ($matched ?: $deals as $deal) {
	$id = $deal['id'];
	$img = !empty($deal['image_id']) ? $h->src((int) $deal['image_id']) : '';
	$price = $h->money((int) round((float) ($available[$id]['price'] ?? $deal['price']) * 100));
	$controls = isset($available[$id])
		? '<button type="button" class="sbtn sbtn--outline fx-deal__button" data-open-meal="' . $h->a($id) . '" data-main="' . ($matched ? $requested_main : 0) . '" aria-haspopup="dialog" aria-label="' . $h->a($h->ux('customiseNamed', array('name' => $deal['name']))) . '">' . $h->U('customiseDeal') . $h->icon('plus') . '</button>'
		: '<p>' . $h->U('dealUnavailable') . '</p>';
	$cards .= '<article class="fx-deal"><span class="fx-deal__img">' . ($h->img($img) ?: $h->photo_placeholder()) . '</span>'
		. '<div class="fx-deal__body"><div class="fx-deal__title"><h3>' . $h->e($deal['name']) . '</h3><strong class="fx-deal__price">' . $price . '</strong></div>'
		. '<p>' . $h->e($deal['description'] ?? '') . '</p>' . $controls . '</div></article>';
}
return '<section class="fx-deals"><div class="shelf__head"><h2 class="h2">' . $h->U('mealDeals') . '</h2></div><p class="menu__sub">' . $h->U('mealDealsLede') . '</p><div class="fx-deals__grid">' . $cards . '</div></section>';
