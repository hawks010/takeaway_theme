<?php
/**
 * Snatch hero: one snack on the counter and two hands after it. Tap and somebody gets there first.
 * The hands are theme artwork; the snacks come from home.rotator.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$food = '';
$picks = '';
foreach ($kit['slides'] as $i => $x) {
	$food .= '<img class="snatch__food' . ($i === 0 ? ' is-on' : '') . '" src="' . esc_url($x['img']) . '" alt="' . ($i === 0 ? $h->a($x['name']) : '') . '" data-name="' . $h->a($x['name']) . '" draggable="false"' . ($i === 0 ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
	$picks .= '<button type="button" class="snatch__pick" aria-pressed="' . ($i === 0 ? 'true' : 'false') . '"><img src="' . esc_url($x['cut']) . '" alt="" loading="lazy"><span>' . $h->e($x['word']) . '</span><b>' . $h->e($h->money($x['price'])) . '</b></button>';
}
$hand = static fn(string $f): string => esc_url($h->src('chaat/' . $f . '.webp'));
$title = trim($h->str('home.title'));

return '<section class="hh hh--toy hh--snatch"><div class="snatch__scene"><i class="snatch__mandala" aria-hidden="true"></i>'
	. '<h1 class="snatch__title" style="--n:' . max(4, mb_strlen($title)) . '">' . $h->e($title) . '</h1><i class="snatch__counter" aria-hidden="true"></i>'
	. '<div class="hh__stage snatch__stage" data-toy>' . $food . '<img class="snatch__hand snatch__hand--l" src="' . $hand('hand-l') . '" alt="" draggable="false"><img class="snatch__hand snatch__hand--r" src="' . $hand('hand-r') . '" alt="" draggable="false">'
	. '<button type="button" class="snatch__go">' . $h->U('heroPull') . '</button></div>'
	. '<div class="wrap snatch__row">' . $kit['copy'] . ($picks !== '' ? '<div class="snatch__picks" role="group" aria-label="' . $h->a($h->ux('chooseDish')) . '"><div class="toy__h">' . $h->U('chooseDish') . '</div>' . $picks . '</div>' : '') . '</div></div>' . $kit['foot'] . '</section>';
