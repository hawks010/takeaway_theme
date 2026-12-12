<?php
/**
 * Meal deals (module: meal_deals). Cards on the menu page that post to WooCommerce's add-to-cart with
 * the same fields and nonce as the Takeaway OS shortcode, so its validation and order meta hooks run.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$deals = TT_Features_Front::deals();
if (!$deals) {
	return '';
}
$items = array_filter(TT_Menu_Source::items(), static function (array $item): bool {
	return !empty($item['simple']) && !$item['sold'];
});
$requested_main = is_string($_GET['tt_meal_main'] ?? null) ? absint(wp_unslash($_GET['tt_meal_main'])) : 0;
$main_categories = array();
foreach ($items as $item) {
	if ($requested_main === $item['pid'] && !TTOS_WooCommerce::get_option_groups($requested_main)) {
		$main_categories = $item['category_ids'];
		break;
	}
}
$matched = $main_categories ? array_filter($deals, static function (array $deal) use ($main_categories): bool {
	return (bool) array_intersect($main_categories, (array) ($deal['main_cats'] ?? array()));
}) : array();
$deals = $matched ?: $deals;
$ordering = TT_Cart::enabled() && $h->can_add() && !TT_Store::reviewing_recipe();
$cards = '';
foreach ($deals as $d) {
	$id = (string) ($d['id'] ?? '');
	$parts = '';
	$available = true;
	foreach (array('main' => 'dealMain', 'side' => 'dealSide', 'drink' => 'dealDrink') as $part => $label) {
		$categories = (array) ($d[$part . '_cats'] ?? array());
		if (!$categories) continue;
		$opts = '';
		foreach ($items as $it) {
			if (array_intersect($it['category_ids'], $categories)) {
				$selected = $matched && $part === 'main' && $requested_main === $it['pid'];
				$opts .= '<option value="' . (int) $it['pid'] . '"' . ($selected ? ' selected' : '') . '>' . $h->e($it['name']) . '</option>';
			}
		}
		if ($opts !== '') {
			$parts .= '<label class="fx-deal__pick"><span>' . $h->U($label) . '</span><select name="ttos_meal_parts[' . $part . ']" required><option value="">' . $h->e($h->ux('chooseOne')) . '</option>' . $opts . '</select></label>';
		} else {
			$available = false;
		}
	}
	$img = !empty($d['image_id']) ? $h->src((int) $d['image_id']) : '';
	$nonce = function_exists('wp_create_nonce') ? wp_create_nonce('ttos_meal_deal_' . $id) : '';
	$price = $h->money((int) round((float) ($d['price'] ?? 0) * 100));
	$controls = '';
	if (!$available) {
		$controls = '<p>' . $h->U('dealUnavailable') . '</p>';
	} elseif ($parts !== '' || $ordering) {
		$controls = '<form method="post" class="fx-deal__form"><input type="hidden" name="add-to-cart" value="' . (int) $d['product_id'] . '"><input type="hidden" name="ttos_meal_deal_add" value="1"><input type="hidden" name="ttos_meal_deal_id" value="' . $h->a($id) . '"><input type="hidden" name="ttos_meal_deal_nonce" value="' . $h->a($nonce) . '">'
			. $parts . ($ordering ? '<button type="submit" class="sbtn sbtn--accent">' . $h->U('addDeal') . '</button>' : '') . '</form>';
		if ($parts !== '') {
			$controls = '<details class="fx-deal__details"' . ($matched && count($matched) === 1 ? ' open' : '') . '><summary>' . $h->U('customiseDeal') . $h->icon('plus') . '</summary>' . $controls . '</details>';
		}
	}
	$cards .= '<article class="fx-deal"><span class="fx-deal__img">' . ($h->img($img) ?: $h->photo_placeholder()) . '</span>'
		. '<div class="fx-deal__body"><div class="fx-deal__title"><h3>' . $h->e($d['name'] ?? '') . '</h3><strong class="fx-deal__price">' . $price . '</strong></div>'
		. '<p>' . $h->e($d['description'] ?? '') . '</p>' . $controls . '</div></article>';
}
return '<section class="fx-deals"><div class="shelf__head"><h2 class="h2">' . $h->U('mealDeals') . '</h2></div><p class="menu__sub">' . $h->U('mealDealsLede') . '</p><div class="fx-deals__grid">' . $cards . '</div></section>';
