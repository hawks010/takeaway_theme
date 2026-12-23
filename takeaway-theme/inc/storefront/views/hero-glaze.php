<?php
/**
 * Icing hero: one giant ring the visitor can spin and shower with sprinkles.
 * A headline that opens with a three-letter O word ("Wow, that's a donut.") uses the ring as its O.
 * Slides and thumbs carry the hero-stage.php classes, so storefront.js drives the switcher.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$review = TT_Store::reviewing_recipe();
$slides = array();
foreach (array_values(array_filter((array) $h->get('home.rotator'), 'is_array')) as $r) {
	$it = TT_Menu_Source::item((string) ($r['id'] ?? ''));
	if ($it && !$it['sold']) {
		$own = $review && !empty($r['img']) ? $h->src($r['img']) : '';
		$slides[] = array('id' => $it['id'], 'name' => $it['name'], 'price' => (int) $it['price'], 'word' => ($r['word'] ?? '') !== '' ? (string) $r['word'] : $it['name'], 'cut' => $h->cut($it), 'img' => $own !== '' ? $own : $h->cut($it));
	}
}
$stage = '';
$tags = '';
$thumbs = '';
foreach ($slides as $i => $x) {
	$price = $h->money($x['price']);
	$off = $i ? ' tabindex="-1"' : '';
	$label = '<small>' . $h->e($x['word']) . '</small><b>' . $price . '</b>' . $h->icon('plus');
	$tag = $review || !$h->can_add()
		? '<a class="glaze__price sticker" href="' . esc_url($h->url('browse') . '#dish-' . $x['id']) . '"' . $off . '>' . $label . '</a>'
		: '<button type="button" class="glaze__price sticker" data-action="item" data-id="' . $h->a($x['id']) . '"' . $off . ' aria-label="' . $h->a($h->ux('addToBagLabel', array('name' => $x['name'], 'price' => $price))) . '">' . $label . '</button>';
	$photo = '<img src="' . esc_url($x['img']) . '" alt="" draggable="false" decoding="async"' . ($i ? ' loading="lazy"' : ' fetchpriority="high"') . '>';
	$stage .= '<div class="hh__slide' . ($i === 0 ? ' is-on' : '') . '" role="group" aria-roledescription="slide" aria-label="' . $h->a($x['name']) . '"' . ($i ? ' aria-hidden="true"' : '') . '>'
		. '<figure class="ph hh__food glaze__ring">' . $photo . '</figure>' . $tag . '</div>';
	$thumbs .= '<button type="button" class="hh__thumb" role="tab" data-action="hero-go" data-i="' . $i . '" aria-selected="' . ($i === 0 ? 'true' : 'false') . '"><span class="glaze__dot"><img src="' . esc_url($x['cut']) . '" alt="" loading="lazy"><svg class="hh__ring" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="18.5"/></svg></span><span class="glaze__name">' . $h->e($x['word']) . '</span></button>';
}
$multi = count($slides) > 1;
// The paid 'munch' version of this hero: toppings rain, bites, a dancing donut and a sausage dog (assets/js/looks/donut.js).
$munch = $h->str('home.heroStyle') === 'munch';

// "Wow, that's a donut." becomes W, the ring, W, with the rest set underneath.
$text = trim($h->str('home.title'));
$big = !$h->edit && $slides && preg_match('/^(\p{L})o(\p{L})[,!.:]?\s+(.+)$/iu', $text, $m);
if ($big) {
	$rest = mb_strtoupper(mb_substr($m[3], 0, 1)) . mb_substr($m[3], 1);
	$title = '<h1 class="glaze__title glaze__title--big"><span class="sr">' . $h->e($text) . '</span>'
		. '<span class="glaze__letter" aria-hidden="true">' . $h->e(mb_strtoupper($m[1])) . '</span><span class="glaze__letter glaze__letter--end" aria-hidden="true">' . $h->e(mb_strtoupper($m[2])) . '</span>'
		. '</h1>';
	$under = '<div class="glaze__rest" aria-hidden="true">' . $h->e($rest) . '</div>';
} else {
	$under = '';
	$title = $h->T('home.title', 'h1', 'glaze__title glaze__title--plain');
}
$band = 'M-160 800C200 800 250 470 560 470S960 700 1180 560 1380 120 1780 190';
$stripes = '';
foreach (array(1, 2, 3, 4, 5) as $n) {
	$stripes .= '<path class="glaze__s' . $n . '" d="' . $band . '"/>';
}

return '<section class="hh hh--glaze' . ($big ? ' hh--glaze-big' : '') . ($munch ? ' hh--munch' : '') . '"><svg class="glaze__stripes" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true">' . $stripes . '</svg><span class="glaze__icing" aria-hidden="true"></span>'
	. '<div class="wrap glaze__in">' . $title
	. '<div class="hh__stage glaze__stage" data-toy' . ($munch ? ' data-still' : '') . ' aria-roledescription="carousel" aria-label="' . $h->a($h->ux('signatureDishes')) . '">' . $stage . '</div>'
	. '<div class="glaze__left">' . $under . '<div class="glaze__copy">' . $h->T('home.lede', 'p', 'glaze__lede') . $h->part('pc_block', true, 'pcIn') . '</div></div>'
	. ($multi ? '<p class="glaze__note"><svg viewBox="0 0 70 60" aria-hidden="true"><path d="M62 6C34 2 14 16 13 48M4 36l9 14 12-11"/></svg><span>' . $h->U('chooseDish') . '</span></p>' : '')
	. '<div class="glaze__side">' . ($multi ? '<div class="hh__thumbs" role="tablist" aria-label="' . $h->a($h->ux('chooseDish')) . '">' . $thumbs . '</div>' : '') . $h->part('hero_reviews') . '</div>'
	. ($munch
		? '<div class="glaze__play"><button type="button" class="munch__bite" data-again="' . $h->a($h->ux('heroBiteAgain')) . '" data-dog="' . $h->a($h->ux('heroBiteDog')) . '">' . $h->U('heroBite') . '</button><button type="button" class="munch__sound" aria-pressed="true" aria-label="' . $h->a($h->ux('heroSound')) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5v5h3.5L12 18.5v-13L7.5 9.5z"/><path class="munch__waves" d="M15.5 9a4.2 4.2 0 0 1 0 6M18 6.5a8 8 0 0 1 0 11"/><path class="munch__mute" d="M16 9.5l5 5m0-5l-5 5"/></svg></button></div>'
			. (string) file_get_contents(__DIR__ . '/munch-cast.svg')
		: '<div class="glaze__play"><span>' . $h->U('heroSpin') . '</span><button type="button" data-action="sprinkle">' . $h->U('heroSprinkle') . '</button></div>')
	. '</div><canvas class="' . ($munch ? 'munch' : 'glaze') . '__canvas" aria-hidden="true"></canvas><div class="glaze__foot"><div class="wrap"><span class="hh__status"><i></i>' . $h->e($h->status_text()) . '</span>' . $h->part('proof') . $h->part('hero_also', true) . $h->part('hero_apps') . '</div></div></section>';
