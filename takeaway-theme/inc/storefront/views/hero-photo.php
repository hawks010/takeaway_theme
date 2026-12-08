<?php
/**
 * Photo hero: a full-bleed photo under a brand scrim, copy left, reviews and order dock right.
 * Port of site.js heroPhoto() 242 and livePhoto() 238 (CSS-only motion, pausable).
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$key = (string) $h->look['key'];
$embers = '';
if (in_array($key, TT_Renderer::GRILL, true)) {
	for ($i = 0; $i < 16; $i++) {
		$w = fmod($i * 1.7, 9);
		$embers .= '<i style="--x:' . ($i * 37 % 100) . '%;--d:' . (5 + $i * 7 % 6) . 's;--w:-' . number_format($w, 1, '.', '') . 's;--s:' . (3 + $i % 3) . 'px;--dx:' . (($i % 2 ? 1 : -1) * (10 + $i * 13 % 40)) . 'px"></i>';
	}
	$embers = '<span class="hlive__embers">' . $embers . '</span>';
}
$live = '<div class="hlive" aria-hidden="true"><span class="hlive__glow"></span>' . ($key !== 'bubble' ? '<span class="hlive__steam"><i></i><i></i><i></i><i></i><i></i></span>' : '') . $embers . '</div>'
	. '<button type="button" class="hlive__pause" data-action="still" aria-pressed="false" aria-label="' . $h->a($h->ux('pauseMotion')) . '"><span class="hlive__bars" aria-hidden="true"></span></button>';
$z = $h->zones();

return '<section class="hh hhp hh--intro">' . $h->PH($h->get('home.heroBg') ? 'home.heroBg' : 'home.hero', 'hhp__bg', true, $h->ux('tableOfDishes', array('name' => $h->brand['name']))) . $live
	. '<div class="hhp__in wrap"><div class="hhp__copy">'
	. '<p class="hh__status hhp__status"><i></i>' . $h->e($h->status_text()) . ($z ? '<span> · ' . $h->e($h->ux('deliveringTo', array('zones' => implode(', ', $z)))) . '</span>' : '') . '</p>'
	. $h->T('home.title', 'h1', 'hhp__title') . $h->T('home.lede', 'p', 'hhp__lede')
	. '<div class="hhp__pick">' . $h->part('pc_block', true) . $h->part('proof') . '</div></div>'
	. '<div class="hhp__side">' . $h->part('hero_also', false) . $h->part('hero_reviews') . '</div>'
	. '</div></section>';
