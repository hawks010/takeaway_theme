<?php
/**
 * Delivery zones (module: advanced_zones). Fee and minimum per area, and a postcode check
 * (assets/js/features/zones.js) that matches the same prefixes checkout uses.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

// A recipe preview uses its own sample coverage. Live orders always use the checkout zones.
if (TT_Store::reviewing_recipe()) {
	$zones = $h->zones() ? array(array(
		'name' => $h->str('biz.town'), 'prefixes' => $h->zones(),
		'fee' => (int) $h->order('fee') / 100, 'min' => (int) $h->order('min') / 100, 'free' => 0,
	)) : array();
} else {
	$zones = TT_Features_Front::zones();
}
if (!$zones) {
	return '';
}
$rows = '';
$data = array();
foreach ($zones as $z) {
	$fee = $h->money((int) round($z['fee'] * 100));
	$min = $h->money((int) round($z['min'] * 100));
	$rows .= '<li><b>' . $h->e($z['name']) . '</b><span>' . $h->e(implode(', ', $z['prefixes'])) . '</span><span>' . $h->e($h->ux('zoneFee', array('fee' => $fee))) . ' · ' . $h->e($h->ux('zoneMin', array('min' => $min)))
		. ($z['free'] > 0 ? ' · ' . $h->e($h->ux('zoneFree', array('free' => $h->money((int) round($z['free'] * 100))))) : '') . '</span></li>';
	$data[] = array('name' => $z['name'], 'prefixes' => array_values($z['prefixes']), 'fee' => $fee, 'min' => $min);
}
$service = '';
if (in_array($h->look['key'], array('crispy-wok', 'hot-fold'), true) && TT_Store::reviewing_recipe()) {
	$service = '<dl class="cw-times">';
	foreach (array('delivery' => 'factDelivery', 'pickup' => 'factCollection') as $mode => $label) {
		$service .= '<div><dt>' . $h->U($label) . '</dt><dd>' . $h->e($h->ux('minutes', array('range' => $h->range($mode)))) . '</dd></div>';
	}
	$service .= '</dl>';
}
return '<section class="sec fx-zones"><div class="wrap fx-zones__in"><div><h2 class="sh2">' . $h->U('zonesTitle') . '</h2><p class="slede">' . $h->U('zonesLede') . '</p>'
	. $service . '<form class="fx-zones__check" data-zones="' . $h->a(wp_json_encode($data)) . '" data-found="' . $h->a($h->ux('zoneFound')) . '" data-none="' . $h->a($h->ux('zoneNone')) . '"><label class="sr" for="fxPc">' . $h->U('yourPostcode') . '</label><input id="fxPc" name="pc" autocomplete="postal-code" placeholder="' . $h->a($h->ux('enterPostcode')) . '"><button type="submit" class="sbtn sbtn--accent">' . $h->U('checkPostcode') . '</button><p class="fx-zones__out" role="status"></p></form></div>'
	. '<ul class="fx-zones__list">' . $rows . '</ul></div></section>';
