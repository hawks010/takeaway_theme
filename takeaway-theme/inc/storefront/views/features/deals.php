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
$by_term = array();
foreach ((array) get_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false)) as $t) {
	$by_term[(int) $t->term_id] = (string) $t->slug;
}
$items = TT_Menu_Source::items();
$cards = '';
foreach ($deals as $d) {
	$id = (string) ($d['id'] ?? '');
	$parts = '';
	foreach (array('main' => 'dealMain', 'side' => 'dealSide', 'drink' => 'dealDrink') as $part => $label) {
		$slugs = array();
		foreach ((array) ($d[$part . '_cats'] ?? array()) as $tid) {
			if (isset($by_term[(int) $tid])) {
				$slugs[] = $by_term[(int) $tid];
			}
		}
		$opts = '';
		foreach ($items as $it) {
			if (in_array($it['cat'], $slugs, true) && !$it['sold']) {
				$opts .= '<option value="' . (int) $it['pid'] . '">' . $h->e($it['name']) . '</option>';
			}
		}
		if ($opts !== '') {
			$parts .= '<label class="fx-deal__pick"><span>' . $h->U($label) . '</span><select name="ttos_meal_parts[' . $part . ']" required><option value="">' . $h->e($h->ux('chooseOne')) . '</option>' . $opts . '</select></label>';
		}
	}
	$img = !empty($d['image_id']) ? $h->src((int) $d['image_id']) : '';
	$nonce = function_exists('wp_create_nonce') ? wp_create_nonce('ttos_meal_deal_' . $id) : '';
	$cards .= '<article class="fx-deal">' . ($img !== '' ? '<span class="fx-deal__img">' . $h->img($img) . '</span>' : '')
		. '<div class="fx-deal__body"><h3>' . $h->e($d['name'] ?? '') . '</h3><p>' . $h->e($d['description'] ?? '') . '</p><b class="fx-deal__price">' . $h->money((int) round((float) ($d['price'] ?? 0) * 100)) . '</b>'
		. '<form method="post" action="' . esc_url($h->url('menu')) . '" class="fx-deal__form"><input type="hidden" name="add-to-cart" value="' . (int) $d['product_id'] . '"><input type="hidden" name="ttos_meal_deal_add" value="1"><input type="hidden" name="ttos_meal_deal_id" value="' . $h->a($id) . '"><input type="hidden" name="ttos_meal_deal_nonce" value="' . $h->a($nonce) . '">'
		. $parts . ($h->can_add() ? '<button type="submit" class="sbtn sbtn--accent">' . $h->U('addDeal') . '</button>' : '') . '</form></div></article>';
}
return '<section class="fx-deals"><div class="shelf__head"><h2 class="h2">' . $h->U('mealDeals') . '</h2></div><p class="menu__sub">' . $h->U('mealDealsLede') . '</p><div class="fx-deals__grid">' . $cards . '</div></section>';
