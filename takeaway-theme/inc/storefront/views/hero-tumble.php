<?php
/**
 * Tumble hero: "Can't decide? Have it all." A takeaway bag with a face. Press Shuffle and it throws
 * a pile of food out with real bounce, then the next star dish lands on top with its price and the
 * whole screen changes colour. Followed by two Late Plate sections: the crave picker and the late-night strip.
 * Dishes come from home.rotator; colours and the tumbling bits from home.tumble (assets/js/looks/mixed.js).
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$tumble = (array) $h->get('home.tumble');
$skins = array_values(array_filter((array) ($tumble['skins'] ?? array()), 'is_array'));
$hex = static fn($v, string $d): string => preg_match('/^#[0-9a-f]{6}$/i', (string) $v) ? (string) $v : $d;
$skin = static function (int $i) use ($skins, $hex): string {
	$s = $skins[$i] ?? array();
	return '--bg:' . $hex($s['bg'] ?? '', '#2a0a5e') . ';--stripe:' . $hex($s['stripe'] ?? '', '#3a1380') . ';--ttl:' . $hex($s['title'] ?? '', '#ffd633') . ';--shade:' . $hex($s['shade'] ?? '', '#ff3d9a') . ';--hd:' . $hex($s['hd'] ?? '', '#ffffff');
};
$bits = array();
foreach ((array) ($tumble['bits'] ?? array()) as $b) {
	if (is_string($b) && $b !== '') $bits[] = $h->src($b);
}

$stars = '';
$picks = '';
foreach (array_slice($kit['slides'], 0, 4) as $i => $x) {
	$on = $i === 0;
	$stars .= '<figure class="tb__star' . ($on ? ' is-on' : '') . '"' . ($on ? '' : ' inert') . ' data-skin="' . $h->a($skin($i)) . '" data-name="' . $h->a($x['name']) . '" data-price="' . $h->a($h->money($x['price'])) . '">'
		. '<img src="' . esc_url($x['img']) . '" alt="" draggable="false"' . ($on ? ' fetchpriority="high"' : ' loading="lazy"') . '>'
		. $kit['tag']($x, 'tb__tag', !$on) . '</figure>';
	$picks .= '<button type="button" class="tb__pick" aria-pressed="' . ($on ? 'true' : 'false') . '"><img src="' . esc_url($x['cut']) . '" alt="" loading="lazy"><span>' . $h->e($x['word']) . '<b>' . $h->money($x['price']) . '</b></span></button>';
}

// "Can't decide? Have it all." The question sits on a tag, the answer is set huge, letter by letter.
$title = trim($h->str('home.title'));
$ask = '';
$big = $title;
if (preg_match('/^(.+?\?)\s+(.+)$/u', $title, $m)) {
	$ask = $m[1];
	$big = $m[2];
}
$chars = preg_split('//u', rtrim($big, '.!'), -1, PREG_SPLIT_NO_EMPTY);
$n = max(1, count($chars) - 1);
$letters = '<span class="tb__word">';
foreach ($chars as $i => $c) {
	if (preg_match('/\s/u', $c)) {
		$letters .= '</span> <span class="tb__word">';
		continue;
	}
	// The letters dip in the middle to make room for the dish.
	$k = round(1 - .3 * sin(M_PI * $i / $n), 3);
	$letters .= '<span style="--i:' . $i . ';--k:' . $k . '">' . $h->e($c) . '</span>';
}
$letters .= '</span>';
$h1 = $h->edit
	? $h->T('home.title', 'h1', 'tb__title tb__title--plain')
	: '<h1 class="tb__title" aria-label="' . $h->a($title) . '">' . ($ask !== '' ? '<span class="tb__ask" aria-hidden="true">' . $h->e($ask) . '</span>' : '') . '<span class="tb__big" aria-hidden="true">' . $letters . '</span></h1>';

$bag = '<svg class="tb__bagart" viewBox="0 0 400 330" aria-hidden="true" focusable="false">'
	. '<g class="tb__arm tb__arm--l"><path d="M44 170C14 160 2 130 10 98" /><circle cx="11" cy="90" r="17" /></g>'
	. '<g class="tb__arm tb__arm--r"><path d="M356 170C386 160 398 130 390 98" /><circle cx="389" cy="90" r="17" /></g>'
	. '<path class="tb__back" d="M58 22h284l8 44H50z" />'
	. '<path class="tb__body" d="M50 52h300l22 252a16 16 0 0 1-16 18H44a16 16 0 0 1-16-18z" />'
	. '<path class="tb__band" d="M40 196c40-22 80 22 120 0s80 22 120 0 60 18 90 4l3 34c-32 14-58-6-93 0s-80-22-120 0-80-20-121-2z" />'
	. '<path class="tb__fold" d="M50 52h300l3 30-25 12-25-12-25 12-25-12-25 12-25-12-25 12-25-12-25 12-25-12-25 12-25-12-25 12-25-12z" />'
	. '<g class="tb__eyes"><ellipse cx="160" cy="138" rx="25" ry="30" /><ellipse cx="240" cy="138" rx="25" ry="30" /><circle class="tb__pupil" cx="160" cy="132" r="11" /><circle class="tb__pupil" cx="240" cy="132" r="11" /></g>'
	. '<path class="tb__moon" d="M318 120a22 22 0 1 0 18 34 18 18 0 1 1-18-34z" />'
	. '</svg>';

$hero = '<section class="hh hh--toy hh--tumble" style="' . $h->a($skin(0)) . '" data-bits="' . $h->a(implode(' ', array_map('esc_url', $bits))) . '" data-now="' . $h->a($h->ux('heroNow')) . '"><div class="tb__scene">'
	. '<div class="tb__sky" aria-hidden="true"><i class="tb__stripes"></i></div><div class="tb__flood" aria-hidden="true" hidden><i class="tb__stripes"></i></div>'
	. $h1
	. '<div class="tb__stage" data-toy><div class="tb__stars">' . $stars . '</div>'
	. '<div class="tb__bag">' . $bag . '<button type="button" class="tb__go" aria-label="' . $h->a($h->ux('heroShuffleLabel') ?: $h->ux('heroShuffle')) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h3.5c4.5 0 6.5 10 11 10H21M3 17h3.5c1.6 0 2.8-1.3 3.9-3M14 9.8C15 8.2 16.3 7 18 7h3M18.5 4.5 21 7l-2.5 2.5M18.5 14.5 21 17l-2.5 2.5"/></svg>' . $h->U('heroShuffle') . '</button></div></div>'
	. '<div class="tb__toss" aria-hidden="true"></div><div class="tb__floor" aria-hidden="true"></div>'
	. '<p class="sr tb__live" aria-live="polite"></p>'
	. '<div class="wrap tb__row">' . $kit['copy'] . ($picks !== '' ? '<div class="toy__card tb__box" role="group" aria-label="' . $h->a($h->ux('chooseDish')) . '"><div class="toy__h">' . $h->U('chooseDish') . '</div><div class="tb__list">' . $picks . '</div></div>' : '') . '</div>'
	. '</div>' . $kit['foot'] . '</section>';

// Crave picker: four moods, each opens three dishes.
$crave = (array) $h->get('home.crave');
$icons = array(
	'salty'  => '<path d="M17 14h14l3 26a4 4 0 0 1-4 4H18a4 4 0 0 1-4-4z"/><path d="M18 14c0-6 3-9 6-9s6 3 6 9"/><path d="M21 9h.01M24 7h.01M27 9h.01"/><path d="M16 26h16"/>',
	'cheesy' => '<path d="M5 34 40 14l3 20z"/><path d="M5 34v8h38v-8"/><circle cx="20" cy="38" r="2.5"/><circle cx="33" cy="30" r="3"/><circle cx="28" cy="38.5" r="1.8"/>',
	'spicy'  => '<path d="M33 10c-3 0-5 2-5 5 0 9-6 18-18 23-3 1-2 5 1 5 17 0 26-12 26-24 0-5-1-9-4-9z"/><path d="M28 15c-1-4 1-8 5-9"/><path d="M35 9c2-3 5-4 8-3"/>',
	'sweet'  => '<path d="M14 22h20l-4 22H18z"/><path d="M12 22c0-8 5-14 12-14s12 6 12 14"/><path d="M24 8c0-2 1-4 4-5"/><path d="M19 30h10M20 37h8"/>',
);
$moods = '';
$m_i = 0;
foreach (array_slice(array_values(array_filter((array) ($crave['moods'] ?? array()), 'is_array')), 0, 4) as $mood) {
	$dishes = '';
	foreach (array_slice($h->items((array) ($mood['ids'] ?? array())), 0, 3) as $it) {
		$inner = '<span class="crave__img">' . $h->img($h->cut($it), '') . '</span><span class="crave__name">' . $h->e($it['name']) . '</span><span class="crave__price">' . $h->money((int) $it['price']) . '<i aria-hidden="true">+</i></span>';
		$dishes .= $h->can_add()
			? '<button type="button" class="crave__dish" data-action="item" data-id="' . $h->a($it['id']) . '">' . $inner . '</button>'
			: '<a class="crave__dish" href="' . esc_url($h->url('browse') . '#dish-' . $it['id']) . '">' . $inner . '</a>';
	}
	$key = sanitize_key((string) ($mood['key'] ?? ''));
	$open = $m_i === 0;
	$id = 'crave-' . $key;
	$moods .= '<div class="crave__mood' . ($open ? ' is-open' : '') . '" style="--c:' . $h->a($hex($mood['c'] ?? '', '#ffd633')) . '">'
		. '<h3 class="crave__h"><button type="button" class="crave__btn" aria-expanded="' . ($open ? 'true' : 'false') . '" aria-controls="' . $h->a($id) . '"><svg viewBox="0 0 48 48" aria-hidden="true">' . ($icons[$key] ?? $icons['salty']) . '</svg><span>' . $h->e($mood['word'] ?? '') . '</span></button></h3>'
		. '<div class="crave__panel" id="' . $h->a($id) . '"' . ($open ? '' : ' hidden') . '><div class="crave__line">' . $h->e($mood['line'] ?? '') . '</div><div class="crave__dishes">' . $dishes . '</div></div></div>';
	$m_i++;
}
$crave_html = $moods === '' ? '' : '<section class="sec crave"><div class="wrap"><div class="sec__head"><div><h2 class="sh2">' . $h->e($crave['title'] ?? '') . '</h2><p class="slede">' . $h->e($crave['lede'] ?? '') . '</p></div></div><div class="crave__row">' . $moods . '</div></div></section>';

// Late-night strip: each day's hours drawn on one evening-to-early-hours line.
$late = (array) $h->get('home.late');
$mins = static function (string $t): int {
	$p = array_map('intval', explode(':', $t . ':0'));
	return $p[0] * 60 + $p[1];
};
$start = 12 * 60;
$span = 16 * 60;
$rows = '';
foreach ($h->hours() as $i => $row) {
	$row = array_values((array) $row);
	if (empty($row[0])) continue;
	$bar = '';
	if (!empty($row[1]) && !empty($row[2])) {
		$a = $mins($row[1]);
		$b = $mins($row[2]);
		if ($b <= $a) $b += 1440;
		$l = max(0, min(100, ($a - $start) / $span * 100));
		$r = max(0, min(100, ($b - $start) / $span * 100));
		$bar = '<span class="late__bar" style="--l:' . round($l, 2) . '%;--w:' . round($r - $l, 2) . '%"><b>' . $h->e($row[1] . '–' . $row[2]) . '</b></span>';
	}
	$today = $i === $h->today;
	$rows .= '<li' . ($today ? ' class="is-today"' : '') . '><span class="late__day">' . $h->e(mb_substr((string) $row[0], 0, 3)) . ($today ? ' <em>' . $h->U('today') . '</em>' : '') . '</span><span class="late__track">' . ($bar ?: '<b class="late__shut">' . $h->U('closed') . '</b>') . '</span></li>';
}
$ticks = '';
foreach (array('12:00', '16:00', '20:00', '00:00', '04:00') as $j => $t) {
	$ticks .= '<span style="--l:' . ($j * 25) . '%">' . $h->e($t) . '</span>';
}
$late_html = $rows === '' || empty($late['title']) ? '' : '<section class="sec late"><div class="wrap late__in"><div class="late__copy"><svg class="late__moon" viewBox="0 0 64 64" aria-hidden="true"><path d="M40 6a26 26 0 1 0 18 40A22 22 0 1 1 40 6z"/></svg><h2 class="sh2">' . $h->e($late['title']) . '</h2><p class="slede">' . $h->e($late['lede'] ?? '') . '</p><a class="sbtn sbtn--pop" href="' . esc_url($h->url('menu')) . '">' . $h->U('seeFullMenu') . ' ' . $h->arrow() . '</a></div>'
	. '<div class="late__chart"><ol class="late__rows">' . $rows . '</ol><div class="late__ticks" aria-hidden="true">' . $ticks . '</div></div></div></section>';

return $hero . ($h->edit ? '' : $crave_html . $late_html);
