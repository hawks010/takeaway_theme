<?php
/**
 * Pull hero: drag the slice away from the pie and the mozzarella stretches, sags and snaps.
 * home.pie = {whole: pie with the gap, slice: the slice}; home.ratings = what the cheese-o-meter says, polite to snapped.
 *
 * home.sides = up to two side dishes tucked behind the pie.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$pie = (array) $h->get('home.pie');
$first = $kit['slides'][0] ?? null;
$has = !empty($pie['whole']) && !empty($pie['slice']);
$says = array_values(array_filter(array_map('strval', (array) $h->get('home.ratings')))) ?: array('…');
$ticks = '';
for ($i = 0; $i <= 20; $i++) {
	$ticks .= '<i></i>';
}
$art = $has
	? '<img class="pull__pie" src="' . esc_url($h->src((string) $pie['whole'])) . '" alt="" draggable="false" fetchpriority="high"><svg class="pull__cheese" viewBox="0 0 1000 1000" aria-hidden="true"></svg><button type="button" class="pull__slice" aria-label="' . $h->a($h->ux('heroSlice')) . '"><img src="' . esc_url($h->src((string) $pie['slice'])) . '" alt="" draggable="false"><span class="pull__hint" aria-hidden="true">' . $h->U('heroSlice') . '<svg viewBox="0 0 60 40"><path d="M4 20h48M37 5l15 15-15 15"/></svg></span></button>'
	: ($first ? '<img class="pull__pie" src="' . esc_url($first['img']) . '" alt="">' : '');

$sides = '';
foreach (array_slice((array) $h->get('home.sides'), 0, 2) as $i => $img) {
	$sides .= '<img class="pull__side pull__side--' . ($i + 1) . '" src="' . esc_url($h->src((string) $img)) . '" alt="" draggable="false">';
}

return '<section class="hh hh--toy hh--pull"><div class="pull__scene"><div class="pull__echo" aria-hidden="true">' . str_repeat('<span data-word="' . $h->a(str_repeat($h->str('home.word') . ' ', 8)) . '"></span>', 8) . '</div>'
	. $h->T('home.title', 'h1', 'pull__title') . $sides . '<div class="hh__stage pull__stage" data-toy>' . $art . ($first ? $kit['tag']($first, 'pull__price') : '') . '</div>'
	. '<div class="wrap pull__row">' . $kit['copy']
	. ($has ? '<div class="pull__meter" data-says="' . $h->a((string) wp_json_encode($says)) . '"><div class="pull__label">' . $h->U('heroCheese') . '</div><b><span class="pull__cm">12</span> cm</b><em>' . $h->e($says[0]) . '</em><div class="pull__rule" aria-hidden="true"><span class="pull__fill"></span>' . $ticks . '</div></div>' : '')
	. '</div></div>' . $kit['foot'] . '</section>';
