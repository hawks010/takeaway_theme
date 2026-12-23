<?php
/**
 * Jukebox hero: a neon jukebox behind a diner counter. Pick a track, the record spins up and that dish is served.
 * home.tracks = [{id, label, img, a, b}] (a and b are the neon colours); home.sign is the neon lettering;
 * home.ring is the wording round the record; home.counter is the picture standing on the counter.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$hex = static fn($v, $d) => preg_match('/^#[0-9a-f]{6}$/i', (string) $v) ? (string) $v : $d;
$food = '';
$picks = '';
$first = null;
$n = 0;
foreach (array_slice(array_filter((array) $h->get('home.tracks'), 'is_array'), 0, 6) as $t) {
	$it = TT_Menu_Source::item((string) ($t['id'] ?? ''));
	if (!$it || empty($t['img'])) {
		continue;
	}
	$on = $first === null;
	$a = $hex($t['a'] ?? '', '#ff2f45');
	$b = $hex($t['b'] ?? '', '#57e0d0');
	$first = $first ?? array($a, $b);
	$label = (string) ($t['label'] ?? $it['name']);
	$code = chr(65 + intdiv($n, 2)) . ($n % 2 + 1);
	$src = esc_url($h->src((string) $t['img']));
	$food .= '<img class="juke__food' . ($on ? ' is-on' : '') . '" src="' . $src . '" alt="' . ($on ? $h->a($label) : '') . '" data-name="' . $h->a($label) . '" draggable="false"' . ($on ? ' fetchpriority="high"' : '') . '>';
	$picks .= '<button type="button" class="juke__pick" aria-pressed="' . ($on ? 'true' : 'false') . '" data-a="' . $h->a($a) . '" data-b="' . $h->a($b) . '"><i aria-hidden="true">' . $code . '</i><span>' . $h->e($label) . '</span><b>' . $h->e($h->money((int) $it['price'])) . '</b></button>';
	++$n;
}
$first = $first ?? array('#ff2f45', '#57e0d0');
$sign = $h->str('home.sign') !== '' ? $h->src($h->str('home.sign')) : '';
$side = $h->str('home.counter') !== '' ? $h->src($h->str('home.counter')) : '';
$arch = static fn(int $i) => 'M' . (30 + $i) . ' 760V' . 300 . 'a' . (270 - $i) . ' ' . (270 - $i) . ' 0 0 1 ' . (540 - 2 * $i) . ' 0V760';
$ring = $h->e($h->str('home.ring'));

return '<section class="hh hh--toy hh--jukebox" style="--a:' . $h->a($first[0]) . ';--b:' . $h->a($first[1]) . '"><div class="juke__scene">'
	. '<h1 class="juke__sign">' . ($sign !== '' ? '<img src="' . esc_url($sign) . '" alt="' . $h->a($h->str('home.title')) . '">' : $h->e($h->str('home.title'))) . '</h1>'
	. '<div class="hh__stage juke__stage" data-toy>'
	. '<svg class="juke__arch" viewBox="0 0 600 760" aria-hidden="true"><defs><linearGradient id="juke-chrome"><stop offset="0" stop-color="#f7f9fb"/><stop offset=".12" stop-color="#8b949c"/><stop offset=".3" stop-color="#eef2f5"/><stop offset=".5" stop-color="#b3bcc4"/><stop offset=".7" stop-color="#f4f7f9"/><stop offset=".88" stop-color="#7d868e"/><stop offset="1" stop-color="#f2f5f7"/></linearGradient></defs>'
	. '<path class="juke__body" d="' . $arch(44) . '"/><path d="' . $arch(44) . '" fill="none" stroke="url(#juke-chrome)" stroke-width="86"/><path class="juke__well" d="' . $arch(12) . '"/><path class="juke__well" d="' . $arch(44) . '"/><path class="juke__well" d="' . $arch(76) . '"/>'
	. '<path class="juke__tube juke__tube--a" d="' . $arch(12) . '"/><path class="juke__bulbs" d="' . $arch(44) . '"/><path class="juke__tube juke__tube--b" d="' . $arch(76) . '"/></svg>'
	. '<div class="juke__record" aria-hidden="true"><svg viewBox="0 0 400 400"><defs><path id="juke-ring" d="M200 200m-161 0a161 161 0 1 1 322 0a161 161 0 1 1 -322 0"/></defs><circle cx="200" cy="200" r="64" class="juke__label"/><circle cx="200" cy="200" r="7"/><text><textPath href="#juke-ring" textLength="1000" lengthAdjust="spacing">' . $ring . '</textPath></text></svg></div>'
	. '<svg class="juke__arm" viewBox="0 0 120 300" aria-hidden="true"><path d="M92 26v150q0 26-18 44l-26 26"/><circle cx="92" cy="26" r="22"/><path class="juke__needle" d="M60 232l14 15-30 32-18-18z"/></svg>'
	. '<div class="juke__serve">' . $food . '</div></div>'
	. ($side !== '' ? '<img class="juke__side" src="' . esc_url($side) . '" alt="" draggable="false">' : '')
	. '<i class="juke__counter" aria-hidden="true"></i>'
	. '<div class="wrap juke__row">' . $kit['copy'] . ($picks !== '' ? '<div class="juke__box" role="group" aria-label="' . $h->a($h->ux('chooseDish')) . '"><div class="toy__h">' . $h->U('chooseDish') . '</div><div class="juke__list">' . $picks . '</div><button type="button" class="juke__play">' . $h->U('heroPull') . '</button></div>' : '') . '</div>'
	. '<div class="juke__proof">' . $h->part('hero_reviews') . '</div></div>' . $kit['foot'] . '</section>';
