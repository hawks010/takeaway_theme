<?php
/**
 * Offers (module: promo_engine). Cards from Takeaway OS site content offers.items.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$offers = TT_Features_Front::offers();
if (!$offers) {
	return '';
}
$cards = '';
foreach ($offers as $o) {
	$img = !empty($o['image_id']) ? $h->src((int) $o['image_id']) : '';
	$cta = (string) ($o['cta_text'] ?? '');
	$cards .= '<article class="fx-offer">' . ($img !== '' ? '<span class="fx-offer__img">' . $h->img($img) . '</span>' : '')
		. '<div class="fx-offer__body"><h3>' . $h->e($o['title'] ?? '') . '</h3><div class="fx-offer__text">' . wp_kses_post((string) ($o['text'] ?? '')) . '</div>'
		. ($cta !== '' ? '<a class="sbtn sbtn--pop" href="' . esc_url(empty($o['cta_url']) ? $h->url('menu') : (preg_match('#^https?://#', (string) $o['cta_url']) ? (string) $o['cta_url'] : home_url((string) $o['cta_url']))) . '">' . $h->e($cta) . ' ' . $h->arrow() . '</a>' : '') . '</div></article>';
}
return '<section class="sec fx-offers"><div class="wrap"><h2 class="sh2">' . $h->U('offersTitle') . '</h2><div class="fx-offers__grid">' . $cards . '</div></div></section>';
