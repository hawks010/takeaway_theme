<?php
/**
 * Cookie hero: crack one open and the slip brings a note from the kitchen and the next dish.
 * home.rotator[].note = the words on the slip; home.sayings = up to two [Chinese, English] pairs beside the plate.
 * Without scripts the first dish and its note simply show.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$notes = array();
foreach ((array) $h->get('home.rotator') as $r) {
	if (is_array($r)) {
		$notes[(string) ($r['id'] ?? '')] = (string) ($r['note'] ?? '');
	}
}
$dishes = '';
$slips = '';
$tags = '';
foreach ($kit['slides'] as $i => $x) {
	$off = $i ? ' hidden' : '';
	$dishes .= '<img class="cookie__dish' . ($i ? '' : ' is-on') . '" src="' . esc_url($x['img']) . '" alt="' . $h->a($x['name']) . '"' . ($i ? ' aria-hidden="true"' : ' fetchpriority="high"') . ' draggable="false">';
	$slips .= '<p' . $off . '>' . $h->e(($notes[$x['id']] ?? '') !== '' ? $notes[$x['id']] : $x['name']) . '</p>';
	$tags .= '<div class="cookie__tag"' . $off . '>' . $kit['tag']($x, 'cookie__buy') . '</div>';
}
$half = static function (string $side): string {
	$flip = $side === 'r' ? ' transform="matrix(-1 0 0 1 600 0)"' : '';
	$edge = $side === 'r' ? 'M300 62C210 36 92 72 46 176 14 250 26 338 72 352c44 12 70-34 112-64 38-28 78-34 100-30l-14-34 22-30-20-36 24-32-16-30z' : 'M300 62C210 36 92 72 46 176 14 250 26 338 72 352c44 12 70-34 112-64 38-28 78-34 112-30l12-34-20-30 22-36-20-32 22-30z';
	return '<svg class="cookie__half cookie__half--' . $side . '" viewBox="0 0 600 380" aria-hidden="true"><defs><radialGradient id="ck-' . $side . '" cx=".55" cy=".2" r=".95"><stop stop-color="#ffdb92"/><stop offset=".45" stop-color="#efad51"/><stop offset=".85" stop-color="#c8752a"/><stop offset="1" stop-color="#a1561b"/></radialGradient></defs><g' . $flip . '><path d="' . $edge . '" fill="url(#ck-' . $side . ')" stroke="#7d3f12" stroke-width="6" stroke-linejoin="round"/><path d="M286 168C206 150 124 192 84 292" fill="none" stroke="#8d4a17" stroke-width="9" stroke-linecap="round" opacity=".75"/><path d="M272 186c-72-8-132 32-166 102" fill="none" stroke="#ffe3a6" stroke-width="7" stroke-linecap="round" opacity=".6"/><path d="M92 150c34-46 92-66 146-62" fill="none" stroke="#fff3cf" stroke-width="13" stroke-linecap="round" opacity=".65"/><g fill="#9c5420" opacity=".55"><circle cx="190" cy="122" r="5"/><circle cx="130" cy="168" r="4"/><circle cx="236" cy="130" r="3.5"/><circle cx="72" cy="244" r="5"/><circle cx="166" cy="244" r="4"/></g></g></svg>';
};
$tap = count($kit['slides']) > 1 ? '<button type="button" class="cookie__tap" data-cookie><svg class="cookie__mini" viewBox="0 0 600 380" aria-hidden="true"><path d="M300 62C210 36 92 72 46 176 14 250 26 338 72 352c44 12 70-34 112-64 60-44 172-44 232 0 42 30 68 76 112 64 46-14 58-102 26-176C508 72 390 36 300 62z" fill="url(#ck-l)" stroke="#7d3f12" stroke-width="8" stroke-linejoin="round"/><path d="M84 292C130 170 230 150 300 172c70-22 170-2 216 120" fill="none" stroke="#8d4a17" stroke-width="11" stroke-linecap="round"/><path d="M300 172c-6-40-4-78 0-108" fill="none" stroke="#8d4a17" stroke-width="8" stroke-linecap="round" opacity=".6"/><path d="M92 150c34-46 92-66 146-62" fill="none" stroke="#fff3cf" stroke-width="14" stroke-linecap="round" opacity=".8"/></svg><span class="cookie__cta">' . $h->U('cookieAgain') . '</span></button>' : '';
$says = '';
foreach (array_slice((array) $h->get('home.sayings'), 0, 2) as $i => $s) {
	$says .= '<div class="cookie__say cookie__say--' . ($i + 1) . '"><b lang="zh-Hans" translate="no">' . $h->e($s[0] ?? '') . '</b><span>' . $h->e($s[1] ?? '') . '</span></div>';
}

return '<section class="hh hh--toy hh--cookie"><div class="cookie__scene"><i class="cookie__sky" aria-hidden="true"></i>' . $h->T('home.title', 'h1', 'cookie__title')
	. '<div class="hh__stage cookie__stage" data-toy><i class="cookie__plate" aria-hidden="true"></i>' . $dishes . '<div class="cookie__whole" aria-hidden="true">' . $half('l') . $half('r') . '</div><div class="cookie__slip" role="status"><b>' . $h->U('cookieNote') . '</b>' . $slips . '</div>' . $tap . '</div>' . $says
	. '<div class="wrap cookie__row">' . $kit['copy'] . '<div class="cookie__side">' . $tags . '</div></div></div>' . $kit['foot'] . '</section>';
