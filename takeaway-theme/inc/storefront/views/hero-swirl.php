<?php
/**
 * Wavy hero: a rippled backdrop, one drink or dish shown very large, and the shared dish switcher.
 * Uses the same slide and thumb classes as hero-stage.php, so storefront.js drives both.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$review = TT_Store::reviewing_recipe();
$slides = array();
foreach (array_values(array_filter((array) $h->get('home.rotator'), 'is_array')) as $r) {
	$it = TT_Menu_Source::item((string) ($r['id'] ?? ''));
	if ($it && !$it['sold']) {
		$close = $review && !empty($r['img']) ? $h->src($r['img']) : '';
		$slides[] = array('id' => $it['id'], 'name' => $it['name'], 'price' => (int) $it['price'], 'word' => ($r['word'] ?? '') !== '' ? (string) $r['word'] : $it['name'], 'cut' => $h->cut($it), 'img' => $close !== '' ? $close : $h->cut($it));
	}
}
$multi = count($slides) > 1;
$stage = '';
$thumbs = '';
foreach ($slides as $i => $x) {
	$price = $h->money($x['price']);
	$tag = '<small>' . $h->e($x['word']) . '</small><b>' . $price . '</b>';
	$tag = $review || !$h->can_add()
		? '<a class="swirl__price sticker" href="' . esc_url($h->url('browse') . '#dish-' . $x['id']) . '"' . ($i ? ' tabindex="-1"' : '') . '>' . $tag . $h->icon('plus') . '</a>'
		: '<button type="button" class="swirl__price sticker" data-action="item" data-id="' . $h->a($x['id']) . '"' . ($i ? ' tabindex="-1"' : '') . ' aria-label="' . $h->a($h->ux('addToBagLabel', array('name' => $x['name'], 'price' => $price))) . '">' . $tag . $h->icon('plus') . '</button>';
	$stage .= '<div class="hh__slide' . ($i === 0 ? ' is-on' : '') . '" role="group" aria-roledescription="slide" aria-label="' . $h->a($x['name']) . '"' . ($i ? ' aria-hidden="true"' : '') . '>'
		. '<figure class="ph hh__food">' . $h->img($x['img'], '') . '</figure>' . $tag . '</div>';
	if ($multi) {
		$thumbs .= '<button type="button" class="hh__thumb" role="tab" data-action="hero-go" data-i="' . $i . '" aria-selected="' . ($i === 0 ? 'true' : 'false') . '"><span class="swirl__cup"><img src="' . esc_url($x['cut']) . '" alt="" loading="lazy"><svg class="hh__ring" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="18.5"/></svg></span><span class="swirl__name">' . $h->e($x['word']) . '</span></button>';
	}
}
// The last word of a short headline takes the second colour.
$title = $h->T('home.title', 'h1', 'swirl__title');
$words = preg_split('/\s+/u', trim($h->str('home.title')));
if (!$h->edit && count($words) > 1 && count($words) < 5) {
	$last = array_pop($words);
	$title = '<h1 class="swirl__title">' . $h->e(implode(' ', $words)) . ' <span>' . $h->e($last) . '</span></h1>';
}
$strip = '<span class="hh__status"><i></i>' . $h->e($h->status_text()) . '</span>' . $h->part('proof') . $h->part('hero_also', true) . $h->part('hero_apps');

return '<section class="hh hh--swirl"><span class="swirl__ripple" aria-hidden="true"></span><div class="wrap swirl__in">'
	. '<div class="swirl__copy">' . $title . $h->T('home.lede', 'p', 'swirl__lede') . $h->part('pc_block', true, 'pcIn') . '</div>'
	. '<div class="hh__stage" aria-roledescription="carousel" aria-label="' . $h->a($h->ux('signatureDishes')) . '">' . $stage . '</div>'
	. '<div class="swirl__side">'
	. ($multi ? '<div class="swirl__note"><span>' . $h->U('chooseDish') . '</span><svg viewBox="0 0 70 60" aria-hidden="true"><path d="M62 6C34 2 14 16 13 48M4 36l9 14 12-11"/></svg></div><div class="hh__thumbs" role="tablist" aria-label="' . $h->a($h->ux('chooseDish')) . '">' . $thumbs . '</div>' : '')
	. $h->part('hero_reviews') . '</div>'
	. '</div><div class="swirl__foot"><div class="wrap">' . $strip . '</div></div></section>';
