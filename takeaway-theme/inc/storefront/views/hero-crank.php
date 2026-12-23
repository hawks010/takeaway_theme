<?php
/**
 * Crank hero: a drawn pasta machine. Turn the handle and fresh ribbons run across the page,
 * twirl into the plate and become the next dish, in a new colour.
 * home.rotator gives the dishes; home.cranks gives each one's sky and ribbon colours ({bg, rb, rbd, rbh}).
 * home.matcher (optional) adds a "pick a shape, pick a sauce" bowl straight after the hero.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$dir = get_template_directory() . '/assets/looks/patterns/';
$svg = static function (string $f) use ($dir): string {
	$s = is_readable($dir . $f . '.svg') ? (string) file_get_contents($dir . $f . '.svg') : '';
	return preg_replace('/\s(width|height)="\d+"/', '', $s, 2);
};
$hex = static fn($v, string $d): string => preg_match('/^#[0-9a-f]{6}$/i', (string) $v) ? (string) $v : $d;
$sets = array_values(array_filter((array) $h->get('home.cranks'), 'is_array'));
$col = static function (int $i) use ($sets, $hex): array {
	$c = $sets[$i] ?? array();
	return array($hex($c['bg'] ?? '', '#9ad6f4'), $hex($c['rb'] ?? '', '#ffd45e'), $hex($c['rbd'] ?? '', '#d98f1a'), $hex($c['rbh'] ?? '', '#fff0b8'));
};
$food = '';
$picks = '';
foreach (array_slice($kit['slides'], 0, 4) as $i => $x) {
	$on = $i === 0;
	list($bg, $rb, $rbd, $rbh) = $col($i);
	$food .= '<div class="crank__dish' . ($on ? ' is-on' : '') . '"' . ($on ? '' : ' inert') . '><img src="' . esc_url($x['img']) . '" alt="" draggable="false"' . ($on ? ' fetchpriority="high"' : ' loading="lazy"') . '><div class="crank__flag">' . $kit['tag']($x, 'crank__tag') . '</div></div>';
	$picks .= '<button type="button" class="crank__pick" aria-pressed="' . ($on ? 'true' : 'false') . '" data-c="' . $h->a(implode(',', array($bg, $rb, $rbd, $rbh))) . '" style="--rb:' . $h->a($rb) . ';--rbd:' . $h->a($rbd) . '"><img src="' . esc_url($x['cut']) . '" alt="" loading="lazy"><span>' . $h->e($x['word']) . '</span><b>' . $h->money($x['price']) . '</b></button>';
}
list($bg, $rb, $rbd, $rbh) = $col(0);
$title = $h->str('home.title');

$hero = '<section class="hh hh--toy hh--crank" style="--bg:' . $h->a($bg) . ';--rb:' . $h->a($rb) . ';--rbd:' . $h->a($rbd) . ';--rbh:' . $h->a($rbh) . '"><div class="crank__scene">'
	. '<h1 class="crank__title">' . $h->e($title) . '</h1>'
	. '<i class="crank__counter" aria-hidden="true"></i>'
	. '<div class="crank__art"><svg class="crank__ribbon" aria-hidden="true" focusable="false"><g class="rb rb--now"></g><g class="rb rb--new"></g></svg>'
	. '<div class="crank__machine">' . $svg('it-machine') . '</div>'
	. '<div class="hh__stage crank__plate" data-toy>' . $food . '<div class="crank__twirl" aria-hidden="true">' . $svg('it-coil') . '</div></div></div>'
	. '<div class="wrap crank__row">' . $kit['copy']
	. ($picks !== '' ? '<div class="crank__box" role="group" aria-label="' . $h->a($h->ux('chooseDish')) . '"><div class="toy__h">' . $h->U('chooseDish') . '</div><div class="crank__list">' . $picks . '</div>'
		. '<button type="button" class="crank__turn"><svg viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="5"/><path d="M20 20L31 29"/><circle cx="31" cy="29" r="6"/><path d="M8 14A14 14 0 0 1 30 8" fill="none"/><path d="M26 3l5 5-7 2" fill="none"/></svg>' . $h->U('heroPull') . '</button>'
		. '<p class="sr" aria-live="polite" data-crank-say></p></div>' : '')
	. '</div></div>' . $kit['foot'] . '</section>';

/* Pick a shape, pick a sauce: real bowls, Rosa's verdict and a button that adds the bowl. */
$m = (array) $h->get('home.matcher');
$shapes = array_values(array_filter((array) ($m['shapes'] ?? array()), 'is_array'));
$sauces = array_values(array_filter((array) ($m['sauces'] ?? array()), 'is_array'));
$match = '';
if (!empty($m['title']) && $shapes && $sauces) {
	$icons = array(
		't' => '<path d="M20 34c-9 0-14-5-14-12S12 8 21 8s14 6 13 13-6 10-12 10-9-4-9-8 3-7 8-7 6 3 5 6"/>',
		'r' => '<path d="M9 13l20-5 4 16-20 5z"/><path d="M14 12l4 16M20 10l4 16M26 9l4 16"/>',
		'f' => '<path d="M5 10l3 2 3-2 3 2 6 6 6-6 3-2 3 2 3-2v20l-3-2-3 2-3-2-6-6-6 6-3 2-3-2-3 2z"/><path d="M20 15v6"/>',
	);
	$opt = static function (array $list, string $kind) use ($h, $icons): string {
		$out = '';
		foreach ($list as $i => $o) {
			$id = preg_replace('/[^a-z]/', '', (string) ($o[0] ?? ''));
			$mark = $kind === 'shape' ? '<svg viewBox="0 0 40 40" aria-hidden="true">' . ($icons[substr($id, 0, 1)] ?? '') . '</svg>' : '<i style="--c:' . $h->a(preg_match('/^#[0-9a-f]{6}$/i', (string) ($o[2] ?? '')) ? $o[2] : '#e2381f') . '" aria-hidden="true"></i>';
			$out .= '<button type="button" class="pick__opt" data-' . $kind . '="' . $h->a($id) . '" aria-pressed="' . ($i === 0 ? 'true' : 'false') . '">' . $mark . '<span>' . $h->e((string) ($o[1] ?? '')) . '</span></button>';
		}
		return $out;
	};
	$notes = (array) ($m['notes'] ?? array());
	$first = preg_replace('/[^a-z]/', '', (string) $shapes[0][0]) . preg_replace('/[^a-z]/', '', (string) $sauces[0][0]);
	$bowls = '';
	foreach ($shapes as $s) {
		foreach ($sauces as $u) {
			$k = preg_replace('/[^a-z]/', '', (string) $s[0]) . preg_replace('/[^a-z]/', '', (string) $u[0]);
			$src = $h->src(str_replace('{k}', $k, (string) ($m['img'] ?? '')));
			if ($src === '') continue;
			$bowls .= '<img class="pick__bowl' . ($k === $first ? ' is-on' : '') . '" data-k="' . $h->a($k) . '" data-note="' . $h->a((string) ($notes[$k] ?? '')) . '" src="' . esc_url($src) . '" alt="' . $h->a((string) $s[1] . ', ' . (string) $u[1]) . '" loading="lazy" draggable="false">';
		}
	}
	$item = TT_Menu_Source::item((string) ($m['item'] ?? ''));
	$add = '';
	if ($item) {
		$label = $h->e((string) ($m['cta'] ?? $item['name'])) . ' <b>' . $h->money((int) $item['price']) . '</b>';
		$add = $h->can_add()
			? '<button type="button" class="sbtn pick__add" data-action="item" data-id="' . $h->a($item['id']) . '">' . $label . '</button>'
			: '<a class="sbtn pick__add" href="' . esc_url($h->url('browse')) . '">' . $label . '</a>';
	}
	$match = '<section class="sec pick"><div class="wrap pick__in"><div class="pick__copy">' . $h->T('home.matcher.title', 'h2', 'sh2') . $h->T('home.matcher.lede', 'p', 'slede')
		. '<div class="pick__group" role="group" aria-label="' . $h->a((string) ($m['shapeLabel'] ?? 'Shape')) . '"><div class="pick__h">' . $h->e((string) ($m['shapeLabel'] ?? 'Shape')) . '</div><div class="pick__opts">' . $opt($shapes, 'shape') . '</div></div>'
		. '<div class="pick__group" role="group" aria-label="' . $h->a((string) ($m['sauceLabel'] ?? 'Sauce')) . '"><div class="pick__h">' . $h->e((string) ($m['sauceLabel'] ?? 'Sauce')) . '</div><div class="pick__opts">' . $opt($sauces, 'sauce') . '</div></div>'
		. '<blockquote class="pick__say"><p aria-live="polite" data-pick-note>' . $h->e((string) ($notes[$first] ?? '')) . '</p><footer>' . $h->e((string) ($m['by'] ?? '')) . '</footer></blockquote>' . $add . '</div>'
		. '<div class="pick__art"><div class="pick__mat" aria-hidden="true"></div>' . $bowls . '</div></div></section>';
}

return $hero . $match;
