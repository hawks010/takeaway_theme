<?php
/**
 * Drip hero: a hand-held cone, a flavour picker that recolours everything, and a button you hold to let it melt.
 * home.flavours = [{id, label, img, bg, wave, drip, swatch}]. Server side it shows the first flavour.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$flavours = array();
$hex = static fn($v, $d) => preg_match('/^#[0-9a-f]{6}$/i', (string) $v) ? (string) $v : $d;
foreach (array_slice(array_filter((array) $h->get('home.flavours'), 'is_array'), 0, 6) as $f) {
	if (!empty($f['img'])) {
		$flavours[] = array('label' => (string) ($f['label'] ?? ''), 'img' => $h->src((string) $f['img']), 'bg' => $hex($f['bg'] ?? '', '#2b2be0'), 'wave' => $hex($f['wave'] ?? '', '#4646f5'), 'drip' => $hex($f['drip'] ?? '', '#ff5fa8'));
	}
}
$cones = '';
$pick = '';
foreach ($flavours as $i => $f) {
	$cones .= '<img class="drip__cone' . ($i === 0 ? ' is-on' : '') . '" src="' . esc_url($f['img']) . '" alt="" draggable="false"' . ($i === 0 ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
	$pick .= '<button type="button" class="drip__flavour" aria-pressed="' . ($i === 0 ? 'true' : 'false') . '" data-bg="' . $h->a($f['bg']) . '" data-wave="' . $h->a($f['wave']) . '" data-drip="' . $h->a($f['drip']) . '" style="--c:' . $h->a($f['drip']) . '"><i aria-hidden="true"></i><span>' . $h->e($f['label']) . '</span></button>';
}
$first = $flavours[0] ?? array('bg' => '#2b2be0', 'wave' => '#4646f5', 'drip' => '#ff5fa8');
$tags = '';
foreach (array_slice($kit['slides'], 0, max(1, count($flavours))) as $i => $x) {
	$tag = $kit['tag']($x, 'drip__price');
	$tags .= $i === 0 ? $tag : preg_replace('/^<(a|button) /', '<$1 hidden ', $tag);
}
$lines = '';
foreach (preg_split('/\s*\|\s*/', trim($h->str('home.title'))) as $line) {
	$lines .= '<span>' . $h->e($line) . ' </span>';
}

return '<section class="hh hh--toy hh--drip" style="--bg:' . $h->a($first['bg']) . ';--wave:' . $h->a($first['wave']) . ';--drip:' . $h->a($first['drip']) . '"><div class="drip__scene"><i class="drip__swirl" aria-hidden="true"></i>'
	. '<svg class="drip__curtain" aria-hidden="true" preserveAspectRatio="none"><path/></svg>'
	. '<div class="wrap drip__row"><div class="drip__words"><h1 class="drip__title">' . $lines . '</h1>' . $kit['copy'] . '</div>'
	. '<div class="hh__stage drip__stage" data-toy>' . $cones . $tags . '</div>'
	. ($pick !== '' ? '<div class="drip__tools"><div class="toy__h">' . $h->U('chooseDish') . '</div><div class="drip__flavours">' . $pick . '</div><button type="button" class="drip__melt" data-hold="' . $h->a($h->ux('heroMelt')) . '" data-done="' . $h->a($h->ux('heroMelted')) . '"><b>' . $h->U('heroMelt') . '</b></button></div>' : '')
	. '</div></div>' . $kit['foot'] . '</section>';
