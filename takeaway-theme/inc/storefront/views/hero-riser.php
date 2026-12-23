<?php
/**
 * Riser hero: the loaf is the sun. An oven dial takes it from dough to golden to burnt, and the sky follows.
 * home.bake holds the three pictures (same outline) and what the clock says; home.times lists when things are ready.
 * Server side it is already golden, so it reads without JavaScript. assets/js/looks/<look>.js turns the dial.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$bake = (array) $h->get('home.bake');
$first = $kit['slides'][0] ?? null;
$says = array_values(array_filter((array) ($bake['says'] ?? array()), 'is_string'));
$loaf = '';
foreach (array('raw', 'baked', 'burnt') as $state) {
	$src = !empty($bake[$state]) ? $h->src((string) $bake[$state]) : '';
	$loaf .= $src === '' ? '' : '<img class="rise__' . $state . '" src="' . esc_url($src) . '" alt="" draggable="false"' . ($state === 'baked' ? ' fetchpriority="high"' : '') . '>';
}
if ($loaf === '' && $first) {
	$loaf = '<img class="rise__baked" src="' . esc_url($first['img']) . '" alt="">';
}
$times = '';
foreach (array_slice((array) $h->get('home.times'), 0, 4) as $row) {
	$times .= '<li><b>' . $h->e($row[0] ?? '') . '</b><span>' . $h->e($row[1] ?? '') . '</span></li>';
}
$text = trim($h->str('home.title'));

return '<section class="hh hh--toy hh--rise"><div class="rise__sky"><h1 class="rise__title" style="--n:' . max(8, mb_strlen($text)) . '"' . $h->de('home.title') . '>' . $h->e($text) . '</h1>'
	. '<div class="hh__stage rise__stage" data-toy><div class="rise__loaf">' . $loaf . '</div>' . ($first ? $kit['tag']($first, 'rise__price') : '') . '</div></div>'
	. '<div class="rise__ground"><div class="wrap toy__row">' . $kit['copy']
	. ($says ? '<div class="toy__card rise__oven"><div class="toy__h">' . $h->U('heroOven') . '</div><div class="rise__knobs"><span class="rise__dial" aria-hidden="true"><i></i></span><output class="rise__says" data-says="' . $h->a(wp_json_encode($says)) . '">' . $h->e($says[max(0, count($says) - 2)]) . '</output></div><input class="rise__range" type="range" min="0" max="100" value="75" aria-label="' . $h->a($h->ux('heroBake')) . '" aria-valuetext="' . $h->a($says[max(0, count($says) - 2)]) . '"></div>' : '')
	. ($times !== '' ? '<div class="toy__card rise__times"><div class="toy__h">' . $h->U('heroReady') . '</div><ul>' . $times . '</ul></div>' : '')
	. '</div></div>' . $kit['foot'] . '</section>';
