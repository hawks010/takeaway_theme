<?php
/**
 * Squeeze hero: a giant plate in front of drifting rows of type. Squeeze the lime and the next plate spins in.
 * home.plates = [{id, label, img, bg, row}]; home.lime is the picture you press; home.word fills the rows.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$hex = static fn($v, $d) => preg_match('/^#[0-9a-f]{6}$/i', (string) $v) ? (string) $v : $d;
$pics = '';
$rows = '';
$first = null;
foreach (array_slice(array_filter((array) $h->get('home.plates'), 'is_array'), 0, 5) as $b) {
	$it = TT_Menu_Source::item((string) ($b['id'] ?? ''));
	if (!$it || empty($b['img'])) {
		continue;
	}
	$on = $first === null;
	$bg = $hex($b['bg'] ?? '', '#e4007c');
	$row = $hex($b['row'] ?? '', '#ff5fae');
	$first = $first ?? array($bg, $row);
	$label = (string) ($b['label'] ?? $it['name']);
	$pics .= '<img class="squeeze__plate' . ($on ? ' is-on' : '') . '" src="' . esc_url($h->src((string) $b['img'])) . '" alt="" data-name="' . $h->a($label) . '" draggable="false"' . ($on ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
	$rows .= '<button type="button" class="squeeze__pick" aria-pressed="' . ($on ? 'true' : 'false') . '" data-bg="' . $h->a($bg) . '" data-row="' . $h->a($row) . '" style="--c:' . $h->a($bg) . '"><img src="' . esc_url($h->src((string) $b['img'])) . '" alt="" loading="lazy"><span>' . $h->e($label) . '</span><b>' . $h->e($h->money((int) $it['price'])) . '</b></button>';
}
$first = $first ?? array('#e4007c', '#ff5fae');
$word = $h->e(str_repeat($h->str('home.word') . ' ', 5));
$type = str_repeat('<span><i data-word="' . $word . '"></i><i data-word="' . $word . '"></i></span>', 4);
$lime = $h->str('home.lime') !== '' ? $h->src($h->str('home.lime')) : '';

return '<section class="hh hh--toy hh--squeeze" style="--bg:' . $h->a($first[0]) . ';--row:' . $h->a($first[1]) . '"><div class="squeeze__scene">'
	. '<h1 class="squeeze__type"><span class="sr">' . $h->e($h->str('home.title')) . '</span><span class="squeeze__rows" aria-hidden="true">' . $type . '</span></h1><i class="squeeze__bunting" aria-hidden="true"></i>'
	. '<div class="hh__stage squeeze__stage" data-toy>' . $pics
	. ($lime !== '' ? '<button type="button" class="squeeze__lime" aria-label="' . $h->a($h->ux('heroPull')) . '"><img src="' . esc_url($lime) . '" alt="" draggable="false"><span aria-hidden="true">' . $h->U('heroPull') . '</span></button><i class="squeeze__drops" aria-hidden="true"></i>' : '') . '</div>'
	. '<div class="wrap squeeze__row">' . $kit['copy'] . ($rows !== '' ? '<div class="squeeze__picks" role="group" aria-label="' . $h->a($h->ux('chooseDish')) . '"><div class="toy__h">' . $h->U('chooseDish') . '</div>' . $rows . '</div>' : '') . '</div></div>' . $kit['foot'] . '</section>';
