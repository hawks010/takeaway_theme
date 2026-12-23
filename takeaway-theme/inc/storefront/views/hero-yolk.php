<?php
/**
 * Yolk hero: the "o" of the headline is a fried egg. Pop it and the yolk floods the screen, then drains
 * away to leave the next brunch plate on a new colour. Followed by the brunch clock.
 * home.yolk = [{img, bg, ink}] in rotator order. home.clock = {title, lede, slots: [{label, time, at, line, items}]}.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$hex = static fn($v, string $d): string => preg_match('/^#[0-9a-f]{6}$/i', (string) $v) ? (string) $v : $d;
$looks = array_values(array_filter((array) $h->get('home.yolk'), 'is_array'));
$slides = array_slice($kit['slides'], 0, 4);
$plates = '';
$picks = '';
$first = array('bg' => '#d6301a', 'ink' => '#fff5dd');
foreach ($slides as $i => $x) {
	$on = $i === 0;
	$y = $looks[$i] ?? array();
	$img = !empty($y['img']) ? $h->src((string) $y['img']) : $x['img'];
	$bg = $hex($y['bg'] ?? '', '#d6301a');
	$ink = $hex($y['ink'] ?? '', '#fff5dd');
	if ($on) {
		$first = array('bg' => $bg, 'ink' => $ink);
	}
	$plates .= '<div class="yolk__plate' . ($on ? ' is-on' : '') . '"' . ($on ? '' : ' inert') . '><img src="' . esc_url($img) . '" alt="" draggable="false"' . ($on ? ' fetchpriority="high"' : ' loading="lazy"') . '>'
		. $kit['tag']($x, 'yolk__tag', !$on) . '</div>';
	$picks .= '<button type="button" class="yolk__pick" aria-pressed="' . ($on ? 'true' : 'false') . '" data-bg="' . $h->a($bg) . '" data-ink="' . $h->a($ink) . '"><span class="yolk__thumb"><img src="' . esc_url($x['cut']) . '" alt="" loading="lazy"></span><span>' . $h->e($x['word']) . '</span></button>';
}

// The last word sits on its own line, and its first "o" becomes the egg.
$title = trim($h->str('home.title'));
$words = preg_split('/\s+/u', $title !== '' ? $title : $h->brand['name']);
$last = (string) array_pop($words);
$at = mb_stripos($last, 'o');
$egg = '<button type="button" class="yolk__egg" aria-label="' . $h->a($h->ux('heroPop')) . '"><svg viewBox="0 0 220 200" aria-hidden="true" focusable="false">'
	. '<path class="yolk__white" d="M108 6c34-3 52 17 70 30 30 21 40 46 30 76-9 29-36 38-52 56-20 22-49 30-78 18-27-11-31-36-50-52C6 116-4 92 8 66 20 40 42 36 58 22 72 10 88 8 108 6Z"/>'
	. '<path class="yolk__sheen" d="M44 60c10-18 26-26 42-32"/>'
	. '<g class="yolk__ball"><ellipse class="yolk__shadow" cx="114" cy="112" rx="50" ry="44"/><circle class="yolk__yolk" cx="110" cy="100" r="48"/><path class="yolk__rim" d="M70 118c10 22 30 32 48 30 18-1 32-10 38-24-14 14-58 18-86-6Z"/><ellipse class="yolk__shine" cx="92" cy="80" rx="13" ry="18" transform="rotate(32 92 80)"/><circle class="yolk__shine" cx="124" cy="68" r="4.5"/></g></svg></button>';
$tail = $at === false ? $h->e($last) . $egg : '<span aria-hidden="true">' . $h->e(mb_substr($last, 0, $at)) . '</span>' . $egg . '<span aria-hidden="true">' . $h->e(mb_substr($last, $at + 1)) . '</span>';
$lead = $words ? '<span class="yolk__l1" aria-hidden="true">' . $h->e(implode(' ', $words)) . '</span>' : '';

$hero = '<section class="hh hh--toy hh--yolk" style="--bg:' . $h->a($first['bg']) . ';--ink:' . $h->a($first['ink']) . '"><div class="yolk__scene">'
	. '<i class="yolk__cloth" aria-hidden="true"></i>'
	. '<div class="yolk__words"><h1 class="sr">' . $h->e($title) . '</h1>' . $lead . '<span class="yolk__l2">' . $tail . '</span></div>'
	. '<svg class="yolk__pool" aria-hidden="true" focusable="false"><path/></svg>'
	. '<div class="hh__stage yolk__stage" data-toy>' . $plates . '</div>'
	. '<svg class="yolk__flood" aria-hidden="true" focusable="false"></svg>'
	. '<div class="wrap yolk__row">' . $kit['copy']
	. ($picks !== '' ? '<div class="toy__card yolk__box" role="group" aria-label="' . $h->a($h->ux('chooseDish')) . '"><div class="toy__h">' . $h->U('chooseDish') . '</div><div class="yolk__picks">' . $picks . '</div>'
		. '<button type="button" class="yolk__pop"><svg viewBox="0 0 40 40" aria-hidden="true" focusable="false"><path d="M20 3c8 0 11 6 15 9 5 4 4 12 0 16-4 5-8 9-15 9-8 0-11-5-15-9-4-5-4-11 0-15 4-4 7-10 15-10Z" fill="#fff"/><circle cx="20" cy="20" r="9" fill="#ffc21c"/></svg>' . $h->U('heroPop') . '</button></div>' : '')
	. '</div></div>' . $kit['foot'] . '</section>';

// The brunch clock: three times of day, the clock hands are a knife and fork.
$clock = (array) $h->get('home.clock');
$slots = array_values(array_filter((array) ($clock['slots'] ?? array()), 'is_array'));
if (!$slots || empty($clock['title'])) {
	return $hero;
}
$tabs = '';
$panels = '';
foreach (array_slice($slots, 0, 3) as $i => $s) {
	$at = preg_match('/^(\d{1,2}):(\d{2})$/', (string) ($s['at'] ?? ''), $m) ? array((int) $m[1], (int) $m[2]) : array(8 + $i * 3, 0);
	$tabs .= '<button type="button" class="ykc__tab" aria-pressed="' . ($i === 0 ? 'true' : 'false') . '" aria-controls="ykc-' . $i . '" data-h="' . $at[0] . '" data-m="' . $at[1] . '"><b>' . $h->e((string) ($s['label'] ?? '')) . '</b><small>' . $h->e((string) ($s['time'] ?? '')) . '</small></button>';
	$dishes = '';
	foreach ($h->items((array) ($s['items'] ?? array())) as $it) {
		$x = array('id' => $it['id'], 'name' => $it['name'], 'price' => (int) $it['price'], 'word' => $it['name']);
		$dishes .= '<li class="ykc__dish"><span class="ykc__img">' . $h->img($h->cut($it)) . '</span>' . $kit['tag']($x, 'ykc__tag') . '</li>';
	}
	$panels .= '<div class="ykc__panel" id="ykc-' . $i . '"' . ($i === 0 ? '' : ' hidden') . '><p class="ykc__line">' . $h->e((string) ($s['line'] ?? '')) . '</p><ul class="ykc__dishes" role="list">' . $dishes . '</ul></div>';
}
$ticks = '';
for ($i = 0; $i < 12; $i++) {
	$ticks .= '<line x1="160" y1="' . ($i % 3 ? 30 : 26) . '" x2="160" y2="' . ($i % 3 ? 40 : 46) . '" transform="rotate(' . ($i * 30) . ' 160 160)"/>';
}
$face = '<svg class="ykc__face" viewBox="0 0 320 320" aria-hidden="true" focusable="false"><circle class="ykc__plate" cx="160" cy="160" r="150"/><circle class="ykc__rim" cx="160" cy="160" r="128"/><g class="ykc__ticks">' . $ticks . '</g>'
	. '<g class="ykc__hand ykc__hand--h"><path d="M154 172h12l-2-66c8-3 10-9 10-17V54h-5v34h-4V54h-4v34h-4V54h-4v34h-4V54h-5v35c0 8 2 14 10 17Z"/></g>'
	. '<g class="ykc__hand ykc__hand--m"><path d="M155 176h10l-1-76c10-8 12-26 8-46-2-10-6-18-12-24-6 8-8 22-8 40 0 12 2 22 4 30Z"/></g>'
	. '<circle class="ykc__pin" cx="160" cy="160" r="11"/></svg>';

return $hero . '<section class="sec ykc" aria-labelledby="ykc-title"><div class="wrap ykc__in"><div class="ykc__clock">' . $face . '<p class="ykc__now" aria-live="polite"></p></div>'
	. '<div class="ykc__copy"><h2 class="sh2" id="ykc-title">' . $h->e((string) $clock['title']) . '</h2>' . (!empty($clock['lede']) ? '<p class="slede">' . $h->e((string) $clock['lede']) . '</p>' : '')
	. '<div class="ykc__tabs" role="group" aria-label="' . $h->a((string) $clock['title']) . '">' . $tabs . '</div>' . $panels . '</div></div></section>';
