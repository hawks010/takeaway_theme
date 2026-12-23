<?php
/**
 * Shave hero: a doner turns on its spit. Tap it (or "Spin it") and it whirls, throwing meat, salad and sauce
 * across the hero before the next star dish lands with its price. Dishes come from home.rotator.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$img = static fn(string $f): string => esc_url(get_template_directory_uri() . '/assets/looks/img/kebab-new/' . $f);
$dishes = '';
$picks = '';
foreach (array_slice($kit['slides'], 0, 4) as $i => $x) {
	$on = $i === 0;
	$dishes .= '<div class="emb__dish' . ($on ? ' is-on' : '') . '"' . ($on ? '' : ' inert') . '><img src="' . esc_url($x['img']) . '" alt="" draggable="false"' . ($on ? ' fetchpriority="high"' : ' loading="lazy"') . '><div class="emb__flag">' . $kit['tag']($x, 'emb__tag') . '</div></div>';
	$picks .= '<button type="button" class="emb__pick" aria-pressed="' . ($on ? 'true' : 'false') . '"><img src="' . esc_url($x['cut']) . '" alt="" loading="lazy"><span>' . $h->e($x['word']) . '</span><b>' . $h->money($x['price']) . '</b></button>';
}
// The selling line sits under the title; the order form follows it straight away.
$card = '<div class="toy__card toy__copy">' . ($h->str('home.orderHeading') !== '' ? $h->T('home.orderHeading', 'div', 'toy__h emb__cardh') : '') . $h->part('pc_block', true, 'pcIn') . '</div>';
$title = $h->str('home.title');
$cut = '<span class="emb__half emb__half--a">' . $h->e($title) . '</span><span class="emb__half emb__half--b">' . $h->e($title) . '</span>';

return '<section class="hh hh--toy hh--shave"><div class="emb__scene">'
	. '<i class="emb__runner" aria-hidden="true"></i>'
	. '<div class="emb__lead"><h1 class="emb__title"><span class="emb__sr">' . $h->e($title) . '</span><span class="emb__cut" aria-hidden="true">' . $cut . '</span></h1>' . $h->T('home.lede', 'p', 'emb__sub') . $card . '</div>'
	. '<button type="button" class="emb__spit" aria-label="' . $h->a($h->ux('heroPull')) . '" data-meat="' . $img('spit-meat.webp') . '" data-shape="' . $img('spit-shape.png') . '" data-bits="' . $img('burst-meat.webp') . '" data-salad="' . $img('burst-salad.webp') . '" data-garlic="' . $img('splat-garlic.svg') . '" data-chilli="' . $img('splat-chilli.svg') . '">'
	. '<img class="emb__still" src="' . $img('spit-still-clean.webp') . '" alt="" draggable="false"><canvas class="emb__gl"></canvas></button>'
	. '<div class="emb__fx" aria-hidden="true"></div>'
	. '<i class="emb__counter" aria-hidden="true"></i>'
	. '<div class="hh__stage emb__stage" data-toy>' . $dishes . '</div>'
	. '<div class="wrap emb__row">' . ($picks !== '' ? '<div class="emb__box" role="group" aria-label="' . $h->a($h->ux('chooseDish')) . '"><div class="toy__h">' . $h->U('chooseDish') . '</div><div class="emb__list">' . $picks . '</div><button type="button" class="emb__go"><svg viewBox="0 0 40 24" aria-hidden="true"><path d="M20 3a9 9 0 1 1-8.5 6" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"/><path d="M8 4l4 6 5-5z"/></svg>' . $h->U('heroPull') . '</button><p class="emb__sr" aria-live="polite"></p></div>' : '') . '</div>'
	. '</div>' . $kit['foot'] . '</section>';
