<?php
/**
 * Waves hero: dishes afloat on a paper-cut sea. Pick one and a big wave sweeps it in under a new sky.
 * Dishes come from home.rotator; home.skies is the sky colour for each one.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$art = static fn(string $f): string => esc_url(get_template_directory_uri() . '/assets/looks/patterns/' . $f . '.svg');
$skies = array_values((array) $h->get('home.skies'));
$sky = static fn(int $i): string => preg_match('/^#[0-9a-f]{6}$/i', (string) ($skies[$i] ?? '')) ? (string) $skies[$i] : '#a6ddf3';
$food = '';
$picks = '';
foreach (array_slice($kit['slides'], 0, 4) as $i => $x) {
	$on = $i === 0;
	$food .= '<div class="kyma__food' . ($on ? ' is-on' : '') . '"' . ($on ? '' : ' inert') . '><img src="' . esc_url($x['img']) . '" alt="" draggable="false"' . ($on ? ' fetchpriority="high"' : '') . '><div class="kyma__flag">' . $kit['tag']($x, 'kyma__tag') . '</div></div>';
	$picks .= '<button type="button" class="kyma__pick" aria-pressed="' . ($on ? 'true' : 'false') . '" data-sky="' . $h->a($sky($i)) . '"><img src="' . esc_url($x['cut']) . '" alt=""><span>' . $h->e($x['word']) . '</span></button>';
}
$title = $h->str('home.title');
$n = 0;
$letters = '';
foreach (preg_split('/\s+/u', $title) as $word) {
	$letters .= '<span class="kyma__word">';
	foreach (preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) as $c) {
		$letters .= '<span style="--i:' . $n++ . '">' . $h->e($c) . '</span>';
	}
	$letters .= '</span> ';
}

return '<section class="hh hh--toy hh--waves" style="--sky:' . $h->a($sky(0)) . '"><div class="kyma__scene">'
	. '<img class="kyma__sun" src="' . $art('ky-lemon') . '" alt="" draggable="false">'
	. '<h1 class="kyma__title" aria-label="' . $h->a($title) . '"><span aria-hidden="true">' . $letters . '</span></h1>'
	. '<img class="kyma__isle kyma__isle--a" src="' . $art('ky-isle-1') . '" alt="" draggable="false"><img class="kyma__isle kyma__isle--b" src="' . $art('ky-isle-2') . '" alt="" draggable="false">'
	. '<i class="kyma__sea kyma__sea--1" aria-hidden="true"></i><i class="kyma__sea kyma__sea--2" aria-hidden="true"></i>'
	. '<div class="hh__stage kyma__stage" data-toy>' . $food . '</div>'
	. '<i class="kyma__sea kyma__sea--3" aria-hidden="true"></i>'
	. '<div class="kyma__sweep" aria-hidden="true"><i></i><i></i><i></i></div>'
	. '<div class="wrap kyma__row">' . $kit['copy'] . ($picks !== '' ? '<div class="kyma__box" role="group" aria-label="' . $h->a($h->ux('chooseDish')) . '"><div class="toy__h">' . $h->U('chooseDish') . '</div><div class="kyma__list">' . $picks . '</div><button type="button" class="kyma__next">' . $h->U('heroPull') . '</button></div>' : '') . '</div></div>' . $kit['foot'] . '</section>';
