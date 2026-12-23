<?php
/**
 * Roadside hero: the street food van drives in at dusk, the shutter lifts, the lights come on and the
 * star dish is served through the hatch. "Next order" drives on to a new sky and serves the next one.
 * Also prints the van's own home sections (finder map, pop-ups, burger builder, dish facts, theme
 * nights, vans and hire, collection and gift cards, text alerts). van.js puts them in order and works
 * out every date in the browser, because the demo pages are saved as static copies.
 * Data: home.rotator, home.skies, roadside.*.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$img = static fn(string $f): string => esc_url($h->src('van-new/' . $f));
$pat = static fn(string $f): string => esc_url(get_template_directory_uri() . '/assets/looks/patterns/' . $f . '.svg');
$t12 = static function (string $t): string {
	if (!preg_match('/^(\d{1,2}):(\d{2})$/', $t, $m)) {
		return '';
	}
	$hr = (int) $m[1];
	if ($hr === 0 || $hr === 24) {
		return 'midnight';
	}
	if ($hr === 12 && $m[2] === '00') {
		return 'noon';
	}
	return ($hr % 12 ?: 12) . ($m[2] !== '00' ? ':' . $m[2] : '') . ($hr < 12 ? 'am' : 'pm');
};
$span = static fn(string $a, string $b): string => $t12($a) . ' to ' . $t12($b);
$hex = static fn($c, string $d): string => preg_match('/^#[0-9a-f]{6}$/i', (string) $c) ? (string) $c : $d;
$days = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');
$r = (array) $h->get('roadside');
$places = (array) ($r['places'] ?? array());
$week = array_values((array) ($r['week'] ?? array()));
$skies = array_values((array) $h->get('home.skies'));
$browse = esc_url($h->url('browse'));
$connected = TT_Routes::native_core() && !TT_Store::reviewing_recipe();

/* ---------- hero ---------- */
$food = '';
$picks = '';
$slides = array_slice($kit['slides'], 0, 4);
foreach ($slides as $i => $x) {
	$on = $i === 0;
	$sky = (array) ($skies[$i] ?? array());
	$food .= '<div class="kv__food' . ($on ? ' is-on' : '') . '"' . ($on ? '' : ' inert') . '><img src="' . esc_url($x['img']) . '" alt="' . $h->a($x['name']) . '" draggable="false"' . ($on ? ' fetchpriority="high"' : ' loading="lazy"') . '></div>';
	$picks .= '<button type="button" class="kv__pick" aria-pressed="' . ($on ? 'true' : 'false') . '" data-a="' . $h->a($hex($sky[0] ?? '', '#2a1660')) . '" data-b="' . $h->a($hex($sky[1] ?? '', '#ff7a3d')) . '"><img src="' . esc_url($x['cut']) . '" alt="" loading="lazy"><span>' . $h->e($x['word']) . '</span></button>';
}
$tags = '';
foreach ($slides as $i => $x) {
	$tags .= '<div class="kv__board' . ($i === 0 ? ' is-on' : '') . '"' . ($i === 0 ? '' : ' inert') . '>' . $kit['tag']($x, 'kv__tag', $i !== 0) . '</div>';
}
$bulbs = '';
for ($i = 0; $i < 19; $i++) {
	$bulbs .= '<i style="--y:' . round(46 * (1 - (($i - 9) / 9) ** 2)) . 'px;--d:' . ($i % 3) . '"></i>';
}
$vanMini = '<g class="kf__vanflip"><rect x="-24" y="-30" width="48" height="24" rx="6" fill="#ff5a1f" stroke="#141a33" stroke-width="3"/><path d="M-24 -18h-7l-5 8v4h12z" fill="#ff5a1f" stroke="#141a33" stroke-width="3" stroke-linejoin="round"/><rect x="-14" y="-25" width="24" height="9" rx="2" fill="#ffc22e"/><circle cx="-18" cy="-5" r="6" fill="#141a33"/><circle cx="14" cy="-5" r="6" fill="#141a33"/><circle cx="-18" cy="-5" r="2.2" fill="#fff4de"/><circle cx="14" cy="-5" r="2.2" fill="#fff4de"/></g>';
// The week as signs along the road. van.js starts it from today and drives the little van to the chosen day.
$signs = '';
foreach ($days as $i => $d) {
	$w = (array) ($week[$i] ?? array());
	$p = $places[$w[0] ?? ''] ?? null;
	$signs .= '<li><button type="button" class="kvt__day' . ($p ? '' : ' kvt__day--rest') . '" data-day="' . $i . '" aria-pressed="' . ($i === 0 ? 'true' : 'false') . '"><b>' . $h->e(substr($d, 0, 3)) . ' <i data-kvt-date></i></b><span>' . ($p ? $h->e($p['name']) : 'Resting') . '</span><small>' . ($p ? $h->e('from ' . $t12((string) $w[1])) : 'No van') . '</small></button></li>';
}
$track = '<div class="wrap kv__row"><div class="kvt" role="group" aria-label="Where the van is this week">'
	. '<div class="kvt__now" aria-live="polite"><div class="kvt__state"><i aria-hidden="true"></i><span data-kvt-state>This week’s stops</span></div><div class="kvt__name" data-kvt-name>Find the van</div><p class="kvt__near" data-kvt-near>Tap a day to see where we’re parked.</p></div>'
	. '<div class="kvt__road"><ol class="kvt__days">' . $signs . '</ol><svg class="kvt__van" viewBox="-40 -34 72 40" aria-hidden="true">' . $vanMini . '</svg></div>'
	. '<button type="button" class="kvt__go" data-kvn-open><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.200-7-11.500a7 7 0 0 1 14 0C19 14.800 12 21 12 21z" fill="none" stroke="currentColor" stroke-width="2.200"/><circle cx="12" cy="9.500" r="2.500" fill="currentColor"/></svg>Track the van</button></div></div>';
if ($connected) {
    $track = '';
}
$sky0 = (array) ($skies[0] ?? array());
$hero = '<section class="hh hh--toy hh--roadside is-intro" style="--sky-a:' . $h->a($hex($sky0[0] ?? '', '#2a1660')) . ';--sky-b:' . $h->a($hex($sky0[1] ?? '', '#ff7a3d')) . '">'
	. '<div class="kv__scene">'
	. '<i class="kv__town kv__town--back" aria-hidden="true"></i><i class="kv__town kv__town--front" aria-hidden="true"></i>'
	. '<div class="kv__lights" aria-hidden="true">' . $bulbs . '</div>'
	. '<div class="wrap kv__grid">'
	. '<div class="kv__lead">' . $h->T('home.title', 'h1', 'kv__title')
	. ($connected ? '' : '<div class="kv__stop" data-kv-tonight><b>Tonight</b> <span>A different stop every night. <a href="#kv-find">Find the van</a></span></div>')
	. '<div class="toy__card toy__copy kv__copy">' . $h->T('home.lede', 'p', 'toy__lede')
	. '<p class="kv__rest" hidden>The van’s resting tonight. Order ahead for tomorrow.</p>'
	. $h->part('pc_block', true, 'pcIn') . '</div></div>'
	. '<div class="kv__road-scene">' . ($picks !== '' ? '<div class="toy__card kv__box" role="group" aria-label="' . $h->a($h->ux('chooseDish')) . '"><div class="toy__h">' . $h->U('chooseDish') . '</div><div class="kv__list">' . $picks . '</div><button type="button" class="kv__next">' . $h->U('heroPull') . ' <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 15h2a2.5 2.5 0 0 0 5 0h5a2.5 2.5 0 0 0 5 0h1v-4l-3-4h-4V5H3z" fill="currentColor"/></svg></button></div>' : '') . '<div class="kv__van" data-toy>'
	. '<img class="kv__body" src="' . $img('van-orange.webp') . '" alt="" width="1800" height="736" draggable="false">'
	. '<i class="kv__wheel kv__wheel--f" aria-hidden="true"></i><i class="kv__wheel kv__wheel--r" aria-hidden="true"></i>'
	. '<div class="kv__hatch" aria-hidden="true"><i class="kv__glow"></i><i class="kv__shutter"></i></div>'
	. '<div class="hh__stage kv__stage">' . $food . '</div>'
	. '<div class="kv__boards">' . $tags . '</div>'
	. '</div></div></div>'
	. '<div class="kv__road" aria-hidden="true"><i></i></div>'
	. $track
	. '</div>' . $kit['foot'] . '</section>';

// Connected shops use the independently reviewed Core schedule, location,
// arrival alert and enquiry components. Sample stops and simulated forms are
// confined to recipe previews; no position is embedded in cacheable theme HTML.
if ($connected) {
    if (TT_Routes::public_shell()) return $hero;
    return $hero . '<section class="sec kv-sec" id="kv-find"><div class="wrap">'
        . do_shortcode('[takeaway_os_contact branch="' . (int) TOS_CORE_THEME_BRANCH . '"]')
        . '</div></section>';
}

/* ---------- find the van ---------- */
$pin = static fn(array $p): array => array(round((float) ($p['x'] ?? 0) * 8, 1), round((float) ($p['y'] ?? 0) * 5.6, 1));
$route = '';
foreach ((array) ($r['route'] ?? array()) as $k => $pt) {
	$route .= ($k ? 'L' : 'M') . (int) $pt[0] . ' ' . (int) $pt[1];
}
$dayBtns = '';
$panel = '';
foreach ($days as $i => $d) {
	$w = (array) ($week[$i] ?? array());
	$p = $places[$w[0] ?? ''] ?? null;
	$dayBtns .= '<li><button type="button" class="kf__day" aria-pressed="' . ($i === 0 ? 'true' : 'false') . '" data-day="' . $i . '"' . ($p ? ' data-place="' . $h->a($w[0]) . '" data-from="' . $h->a($w[1]) . '" data-to="' . $h->a($w[2]) . '"' : '') . '><b>' . $h->e(substr($d, 0, 3)) . '</b><span>' . ($p ? $h->e($p['name']) : 'Resting') . '</span><small>' . ($p ? $h->e($span((string) $w[1], (string) $w[2])) : 'No van tonight') . '</small></button></li>';
}
$pins = '';
foreach ($places as $key => $p) {
	if ($key === 'yard') {
		continue;
	}
	list($x, $y) = $pin((array) $p);
	$lab = array('square' => array(-22, -24, 'end'), 'mill' => array(-22, -24, 'end'), 'station' => array(46, 44, 'start'))[$key] ?? array(0, 22, 'middle');
	$pins .= '<g class="kf__pin" data-pin="' . $h->a($key) . '" transform="translate(' . $x . ' ' . $y . ')"><path d="M0 0c-7-12-17-19-17-31a17 17 0 0 1 34 0c0 12-10 19-17 31z"/><circle cy="-31" r="6.5"/><text x="' . $lab[0] . '" y="' . $lab[1] . '" text-anchor="' . $lab[2] . '">' . $h->e($p['name']) . '</text></g>';
}
list($yx, $yy) = $pin((array) ($places['yard'] ?? array()));
$vanIcon = '<g class="kf__van" transform="translate(' . $yx . ' ' . $yy . ')">' . $vanMini . '</g>';
$find = '<section class="sec kv-sec kf" id="kv-find" aria-labelledby="kf-h"><div class="wrap"><div class="kv-head"><h2 class="sh2" id="kf-h">Find the van</h2><p class="slede">Pick a day to see where we’re parked. We’re back at the yard on Tuesdays.</p></div>'
	. '<div class="kf__grid"><ol class="kf__days" aria-label="Days of the week">' . $dayBtns . '</ol>'
	. '<div class="kf__map"><img src="' . $pat('van-map') . '" alt="" width="800" height="560" loading="lazy"><svg viewBox="0 0 800 560" aria-hidden="true"><path class="kf__route" d="' . $h->a($route) . '"/>' . $pins . $vanIcon . '</svg></div>'
	. '<div class="kf__card" aria-live="polite"><div class="kf__when" data-kf-when>Monday</div><h3 data-kf-name>' . $h->e((string) ($places[$week[0][0] ?? '']['name'] ?? '')) . '</h3><p data-kf-near>' . $h->e((string) ($places[$week[0][0] ?? '']['near'] ?? '')) . '</p><div class="kf__time" data-kf-time>' . $h->e(isset($week[0][1]) ? $span((string) $week[0][1], (string) $week[0][2]) : '') . '</div><a class="btn btn--primary kf__order" href="' . $browse . '">Order for this stop</a><p class="kf__resting" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 15.5A8.5 8.5 0 0 1 8.5 4a8.5 8.5 0 1 0 11.5 11.5z" fill="currentColor"/></svg><span><b>Van’s resting.</b> Order ahead for tomorrow’s stop.</span></p></div></div>'
	. '<script type="application/json" class="kv-data">' . wp_json_encode(array('places' => $places, 'week' => $week, 'popups' => array_values((array) ($r['popups'] ?? array())), 'pins' => array_map($pin, array_map(static fn($p) => (array) $p, $places)))) . '</script></div></section>';

/* ---------- pop-up stops ---------- */
$nth = array(1 => 'First', 2 => 'Second', 3 => 'Third', 4 => 'Fourth', -1 => 'Last');
$pops = '';
foreach ((array) ($r['popups'] ?? array()) as $i => $p) {
	$pl = $places[$p['place'] ?? ''] ?? array('name' => '');
	$pops .= '<li class="kp__item" data-i="' . (int) $i . '"><p class="kp__date"><b data-kp-day>' . $h->e($nth[(int) $p['nth']] ?? '') . '</b><span data-kp-date>' . $h->e($days[(int) $p['day']] ?? '') . ' of the month</span></p><div><h3>' . $h->e($p['name']) . '</h3><p>' . $h->e($pl['name']) . ', ' . $h->e($span((string) $p['from'], (string) $p['to'])) . '</p></div></li>';
}
$popups = $pops === '' ? '' : '<section class="sec kv-sec kp" aria-labelledby="kp-h"><div class="wrap"><div class="kv-head"><h2 class="sh2" id="kp-h">Pop-up stops</h2><p class="slede">Daytime visits on top of the usual round. Dates update themselves, so this list is always current.</p></div><ol class="kp__list">' . $pops . '</ol></div></section>';

/* ---------- burger builder ---------- */
$b = (array) ($r['burger'] ?? array());
$stack = '';
$rows = '';
$layers = array_values((array) ($b['layers'] ?? array()));
foreach (array_reverse($layers) as $L) {
	$stack .= '<span class="kb__l kb__l--' . $h->a($L[0]) . '" data-l="' . $h->a($L[0]) . '"><img src="' . $img('layer-' . $L[0] . '.webp') . '" alt="" loading="lazy" draggable="false"><img class="kb__two" src="' . $img('layer-' . $L[0] . '.webp') . '" alt="" loading="lazy" draggable="false"></span>';
}
foreach (array_reverse($layers) as $L) {
	$fixed = (int) $L[3] <= 1 && in_array($L[0], array('base', 'top'), true);
	$rows .= '<li class="kb__row" data-l="' . $h->a($L[0]) . '" data-p="' . (int) $L[2] . '" data-max="' . (int) $L[3] . '" data-n="' . (int) $L[4] . '"><span class="kb__name">' . $h->e($L[1]) . '</span>'
		. ($fixed ? '<span class="kb__fixed">Always on</span>' : '<span class="kb__ctl"><button type="button" class="kb__btn" data-d="-1" aria-label="' . $h->a('Remove ' . strtolower($L[1])) . '">−</button><output class="kb__n" aria-live="polite">' . (int) $L[4] . '</output><button type="button" class="kb__btn" data-d="1" aria-label="' . $h->a('Add ' . strtolower($L[1])) . '">+</button></span>')
		. '<span class="kb__p">' . ((int) $L[2] ? '+' . $h->money((int) $L[2]) : 'Free') . '</span></li>';
}
$base = (int) ($b['base'] ?? 0);
$start = $base;
foreach ($layers as $L) {
	$start += (int) $L[2] * (int) $L[4];
}
$build = $stack === '' ? '' : '<section class="sec kv-sec kb" id="kv-build" aria-labelledby="kb-h" data-base="' . $base . '"><div class="wrap kb__grid"><div class="kb__art"><div class="kb__stack">' . $stack . '</div></div>'
	. '<div class="kb__side"><div class="kv-head"><h2 class="sh2" id="kb-h">Stack your own</h2><p class="slede">Scroll and watch it build, then add or take away. Patties are smashed to order.</p></div><ul class="kb__rows">' . $rows . '</ul>'
	. '<div class="kb__total">Your burger <b data-kb-total>' . $h->money($start) . '</b></div><a class="btn btn--primary" href="' . $browse . '#cat-burgers">Order a burger</a><p class="kb__note">Your stack is just for fun. Tell us any changes at the hatch.</p></div></div></section>';

/* ---------- dish facts ---------- */
$facts = '';
foreach ((array) ($r['facts'] ?? array()) as $f) {
	$it = TT_Menu_Source::item((string) $f[0]);
	if (!$it) {
		continue;
	}
	$facts .= '<li><details class="kd__card"><summary><img src="' . esc_url($h->cut($it)) . '" alt="" loading="lazy"><span class="kd__name">' . $h->e($it['name']) . '</span><span class="kd__hint">Tap for a fact</span></summary><p>' . $h->e($f[1]) . '</p></details></li>';
}
$factSec = $facts === '' ? '' : '<section class="sec kv-sec kd" aria-labelledby="kd-h"><div class="wrap"><div class="kv-head"><h2 class="sh2" id="kd-h">Tap a dish</h2><p class="slede">A small thing worth knowing about each one.</p></div><ul class="kd__grid">' . $facts . '</ul></div></section>';

/* ---------- theme nights ---------- */
$nights = '';
foreach ((array) ($r['nights'] ?? array()) as $i => $n) {
	$nights .= '<li class="kn__flag' . ($i === 1 ? ' kn__flag--off' : '') . '" data-day="' . (int) $i . '"><b>' . $h->e(substr($days[$i] ?? '', 0, 3)) . '</b><h3>' . $h->e($n[0]) . '</h3><p>' . $h->e($n[1]) . '</p><span class="kn__now" hidden>Tonight</span></li>';
}
$nightSec = $nights === '' ? '' : '<section class="sec kv-sec kn" aria-labelledby="kn-h"><div class="wrap"><div class="kv-head"><h2 class="sh2" id="kn-h">Every night has a theme</h2><p class="slede">Same menu, one extra treat. Tonight’s flag is lit.</p></div><ol class="kn__row">' . $nights . '</ol></div></section>';

/* ---------- vans and hire ---------- */
$vans = '';
foreach ((array) ($r['vans'] ?? array()) as $v) {
	$vans .= '<li class="kh__van"><img src="' . esc_url($h->src($v['img'])) . '" alt="' . $h->a($v['name'] . ', one of our vans') . '" loading="lazy"><h3>' . $h->e($v['name']) . '</h3><p>' . $h->e($v['text']) . '</p><dl><div><dt>Serves</dt><dd>' . $h->e($v['covers']) . '</dd></div><div><dt>Space</dt><dd>' . $h->e($v['space']) . '</dd></div><div><dt>Power</dt><dd>' . $h->e($v['power']) . '</dd></div></dl></li>';
}
$sel = static fn(string $id, array $o): string => '<select id="' . $id . '">' . implode('', array_map(static fn($x) => '<option>' . esc_html($x) . '</option>', $o)) . '</select>';
$hire = $vans === '' ? '' : '<section class="sec kv-sec kh" id="kv-hire" aria-labelledby="kh-h"><div class="wrap"><div class="kv-head"><h2 class="sh2" id="kh-h">Meet the vans</h2><p class="slede">Hire one for a wedding, a birthday or the office. We bring the lot and leave the place tidy.</p></div><ul class="kh__vans">' . $vans . '</ul>'
	. '<form class="kh__form kv-demo" novalidate aria-labelledby="kh-fh"><h3 id="kh-fh">Ask for a quote</h3><div class="kh__fields">'
	. '<p><label for="kh-type">Event</label>' . $sel('kh-type', array('Wedding', 'Birthday', 'Work do', 'School or club fair', 'Something else')) . '</p>'
	. '<p><label for="kh-date">Date</label><input id="kh-date" type="date"></p>'
	. '<p><label for="kh-guests">Guests</label><input id="kh-guests" type="number" min="10" max="2000" step="10" inputmode="numeric" placeholder="80"></p>'
	. '<p><label for="kh-budget">Budget</label>' . $sel('kh-budget', array('Up to £500', '£500 to £1,000', '£1,000 to £2,000', 'Over £2,000')) . '</p>'
	. '</div><button type="button" class="btn btn--primary kv-demo__go">Get my quote</button><p class="kv-demo__msg" role="status" hidden>This is a demo, so nothing was sent. On a real site Kai would reply within a day.</p></form></div></section>';

/* ---------- collection and gift cards ---------- */
$ico = array(
	'<svg viewBox="0 0 48 48" aria-hidden="true"><rect x="13" y="4" width="22" height="40" rx="5" fill="none" stroke="currentColor" stroke-width="3.5"/><path d="M19 18h10M19 25h10M19 32h6" stroke="currentColor" stroke-width="3.5" stroke-linecap="round"/></svg>',
	'<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M6 10h36v22H20l-9 8v-8H6z" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linejoin="round"/><circle cx="16" cy="21" r="2.5" fill="currentColor"/><circle cx="24" cy="21" r="2.5" fill="currentColor"/><circle cx="32" cy="21" r="2.5" fill="currentColor"/></svg>',
	'<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M4 30V12h24v18M28 18h9l7 8v4" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linejoin="round"/><path d="M8 18h16" stroke="currentColor" stroke-width="3.5" stroke-linecap="round"/><circle cx="12" cy="34" r="5" fill="none" stroke="currentColor" stroke-width="3.5"/><circle cx="36" cy="34" r="5" fill="none" stroke="currentColor" stroke-width="3.5"/></svg>',
);
$steps = array(array('Order here', 'Pick your stop and a time. Pay online or at the hatch.'), array('We text you', 'One message when it’s up. No standing about in the cold.'), array('Grab it at the hatch', 'Give your name, take the bag, home while it’s hot.'));
$st = '';
foreach ($steps as $i => $s) {
	$st .= '<li><span class="kc__ico">' . $ico[$i] . '</span><h3>' . $h->e($s[0]) . '</h3><p>' . $h->e($s[1]) . '</p></li>';
}
$amts = '';
foreach ((array) ($r['gift'] ?? array()) as $i => $g) {
	$amts .= '<button type="button" class="kc__amt" aria-pressed="' . ($i === 1 ? 'true' : 'false') . '" data-v="' . $h->a($h->money((int) $g)) . '">' . $h->money((int) $g) . '</button>';
}
$gift0 = (array) ($r['gift'] ?? array(0, 2000));
$collect = '<section class="sec kv-sec kc" aria-labelledby="kc-h"><div class="wrap kc__grid"><div><div class="kv-head"><h2 class="sh2" id="kc-h">Order for collection</h2><p class="slede">Skip the queue in three steps.</p></div><ol class="kc__steps">' . $st . '</ol><a class="btn btn--primary" href="' . $browse . '#cat-deals">Start an order</a></div>'
	. '<div class="kc__gift kv-demo"><h3>Gift cards</h3><p>For birthdays, thank yous and hungry students. Spend it at any stop.</p><div class="kc__card" aria-hidden="true"><b>Kerbside Grill</b><span data-kc-v>' . $h->money((int) ($gift0[1] ?? 2000)) . '</span><small>Gift card</small></div><div class="kc__amts" role="group" aria-label="Gift card amount">' . $amts . '</div><button type="button" class="btn btn--primary kv-demo__go">Buy a gift card</button><p class="kv-demo__msg" role="status" hidden>This is a demo, so no card was bought and nothing was sent.</p></div></div></section>';

/* ---------- text me when near ---------- */
$opts = '';
$stops = '';
foreach ($places as $key => $p) {
	if ($key !== 'yard') {
		$opts .= '<option>' . $h->e($p['name']) . '</option>';
		$stops .= '<option value="' . $h->a($key) . '">' . $h->e($p['name']) . '</option>';
	}
}
$text = '<section class="sec kv-sec kt" aria-labelledby="kt-h"><div class="wrap"><form class="kt__box kv-demo" novalidate aria-labelledby="kt-h"><div><h2 class="sh2" id="kt-h">Text me when you’re near</h2><p class="slede">Pick your stop and we’ll send one text when the van parks up. No spam, stop any time.</p></div>'
	. '<div class="kt__fields"><p><label for="kt-stop">Your stop</label><select id="kt-stop">' . $opts . '</select></p><p><label for="kt-tel">Mobile number</label><input id="kt-tel" type="tel" autocomplete="off" placeholder="07700 900000"></p><button type="button" class="btn kv-demo__go">Text me</button></div>'
	. '<p class="kv-demo__msg" role="status" hidden>This is a demo, so nothing was saved or sent.</p></form></div></section>';

/* ---------- track the van: a live map and one alert when it is close ---------- */
$track_box = '<dialog class="kvn" aria-labelledby="kvn-h"><div class="kvn__in"><div class="kvn__map"><div class="kvn__pic"><img src="' . $pat('van-map') . '" alt="" width="800" height="560" loading="lazy"><svg viewBox="0 0 800 560" aria-hidden="true"><path class="kf__route" d="' . $h->a($route) . '"/>' . $pins . $vanIcon . '</svg></div><div class="kvn__status"><p class="kvn__eta"><b data-kvn-eta>At the yard</b><span data-kvn-line>Loading up the van</span></p>'
	. '<div class="kvn__ping" role="status" hidden><svg viewBox="-40 -34 72 40" aria-hidden="true">' . $vanMini . '</svg><p><b>Kerbside Grill</b><span data-kvn-ping></span></p></div></div></div>'
	. '<form class="kvn__form" novalidate><button type="button" class="kvn__x" data-kvn-close aria-label="Close"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5l14 14M19 5 5 19" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg></button><h2 class="sh2" id="kvn-h">Track the van</h2><p>Pick your stop. We’ll ping you when the van’s five minutes away.</p>'
	. '<p><label for="kvn-stop">Your stop</label><select id="kvn-stop">' . $stops . '</select></p><p><label for="kvn-tel">Mobile number</label><input id="kvn-tel" type="tel" autocomplete="off" placeholder="07700 900000"></p>'
	. '<button type="submit" class="btn btn--primary">Ping me when it’s close</button><p class="kvn__note">This is a demo. Nothing is saved or sent, but you’ll see the trip your customers would see.</p></form></div></dialog>';

return $hero . $find . $popups . $build . $factSec . $nightSec . $hire . $collect . $text . $track_box;
