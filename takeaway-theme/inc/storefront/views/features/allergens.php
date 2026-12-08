<?php
/**
 * Allergen filters (module: allergen_filters). Chips that hide dishes by their data-allergens
 * (assets/js/features/allergens.js). Labels come from Takeaway OS's allergen list.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$used = array();
foreach (TT_Menu_Source::items() as $it) {
	foreach ((array) $it['allergen_ids'] as $a) {
		$used[(string) $a] = true;
	}
}
$chips = '';
foreach (TT_Features_Front::allergens() as $slug => $label) {
	if (isset($used[$slug])) {
		$chips .= '<button type="button" class="chip" data-allergen="' . $h->a($slug) . '" aria-pressed="false">' . $h->e($label) . '</button>';
	}
}
return $chips === '' ? '' : '<div class="fx-allergens" role="group" aria-label="' . $h->a($h->ux('hideAllergens')) . '"><p class="fx-allergens__k">' . $h->U('hideAllergens') . '</p><div class="fx-allergens__chips">' . $chips . '</div></div>';
