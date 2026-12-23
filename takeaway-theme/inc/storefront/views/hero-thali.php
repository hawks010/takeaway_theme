<?php
/**
 * Thali hero: a brass tray you spin. The dish that lands at the top is the star, with its heat and price.
 * home.thali = [{id, label, img, heat 0-3, bg}]; home.relishes = small pots that ride round the middle.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$dishes = array();
foreach (array_slice(array_filter((array) $h->get('home.thali'), 'is_array'), 0, 8) as $d) {
	$it = TT_Menu_Source::item((string) ($d['id'] ?? ''));
	if ($it && !$it['sold'] && !empty($d['img'])) {
		$dishes[] = array(
			'id' => $it['id'], 'name' => $it['name'], 'word' => (string) ($d['label'] ?? $it['name']), 'price' => (int) $it['price'],
			'img' => $h->src((string) $d['img']), 'heat' => max(0, min(3, (int) ($d['heat'] ?? 0))),
			'bg' => preg_match('/^#[0-9a-f]{6}$/i', (string) ($d['bg'] ?? '')) ? (string) $d['bg'] : '',
		);
	}
}
$n = max(1, count($dishes));
$chilli = '<svg viewBox="0 0 34 40" aria-hidden="true"><path class="c" d="M21 9c8 3 9 12 4 19C20 35 11 38 3 37c7-3 9-7 9-14 0-8 3-14 9-14z"/><path class="s" d="M20 10c-1-4 1-7 5-8"/></svg>';
$heat = array($h->U('heatNone'), $h->U('heatMild'), $h->U('heatMedium'), $h->U('heatHot'));
$ring = '';
$cards = '';
foreach ($dishes as $i => $d) {
	$ring .= '<button type="button" class="thali__dish' . ($i === 0 ? ' is-on' : '') . '" style="--a:' . round(360 / $n * $i, 2) . 'deg" data-bg="' . $h->a($d['bg']) . '" aria-pressed="' . ($i === 0 ? 'true' : 'false') . '" aria-label="' . $h->a($d['word']) . '"><img src="' . esc_url($d['img']) . '" alt="" draggable="false"' . ($i === 0 ? ' fetchpriority="high"' : '') . '></button>';
	$cards .= '<div class="thali__card"' . ($i ? ' hidden' : '') . '><div class="thali__name">' . $h->e($d['word']) . '</div><div class="thali__heat" data-heat="' . $d['heat'] . '"><span>' . str_repeat($chilli, 3) . '</span>' . $heat[$d['heat']] . '</div>' . $kit['tag']($d, 'thali__buy') . '</div>';
}
$pots = '';
foreach (array_slice((array) $h->get('home.relishes'), 0, 4) as $i => $img) {
	$pots .= '<img class="thali__pot" style="--a:' . (45 + 90 * $i) . 'deg" src="' . esc_url($h->src((string) $img)) . '" alt="" draggable="false">';
}
$tray = '<img class="thali__tray" src="' . esc_url($h->src('openings/thali-tray.svg')) . '" alt="" draggable="false">';
// Social proof: the shop's own Google rating with one of its own Google reviews.
$said = array();
foreach (array_filter((array) $h->get('home.reviews'), 'is_array') as $r) {
	if (($r['src'] ?? '') === 'Google' && !empty($r['text'])) { $said = $r; break; }
}
$rating = $h->str('biz.google.rating');
$proof = $rating === '' ? '' : '<div class="thali__proof"><p class="thali__score"><b>' . $h->e($rating) . '</b><span>' . $h->stars(5) . '<small>' . $h->e(trim($h->str('biz.google.count') . ' ' . $h->ux('googleReviews'))) . '</small></span></p>'
	. ($said ? '<blockquote><p>“' . $h->e((string) $said['text']) . '”</p><cite>' . $h->e((string) ($said['name'] ?? '')) . '</cite></blockquote>' : '') . '</div>';
$arrow = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';

return '<section class="hh hh--toy hh--thali"' . (!empty($dishes[0]['bg']) ? ' style="--bg:' . $h->a($dishes[0]['bg']) . '"' : '') . '><div class="thali__scene"><i class="thali__paper" aria-hidden="true"></i>'
	. '<div class="thali__row"><div class="thali__head">' . $h->T('home.title', 'h1', 'thali__title') . $h->T('home.lede', 'p', 'thali__lede') . '</div>'
	. '<div class="toy__card toy__copy">' . $h->part('pc_block', true, 'pcIn') . '</div>'
	. '<div class="thali__side">' . $proof . ($cards !== '' ? '<div class="thali__pick"><div class="thali__cards" aria-live="polite">' . $cards . '</div><div class="thali__turn"><button type="button" data-turn="-1" aria-label="' . $h->a($h->ux('heroBack')) . '">' . $arrow . '</button><span>' . $h->U('heroTurn') . '</span><button type="button" data-turn="1" aria-label="' . $h->a($h->ux('heroNext')) . '">' . $arrow . '</button></div></div>' : '') . '</div></div>'
	. '<div class="hh__stage thali__stage" data-toy>' . $tray . $pots . $ring . '</div></div>' . $kit['foot'] . '</section>';
