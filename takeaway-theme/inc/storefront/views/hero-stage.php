<?php
/**
 * Stage hero: a big word, the owner's hero photo and a rotator of menu cut-outs.
 * Port of the stage branch of site.js home() 290-313. Falls back to one slide when a rotator
 * dish has no cut-out (TT_Menu_Source::hero_ready).
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$poster = $h->str('home.heroStyle') === 'poster';
$name = (string) $h->brand['name'];
$rotator = array_values(array_filter((array) $h->get('home.rotator'), 'is_array'));
$preferred = TT_Store::reviewing_recipe() ? $h->str('home.rotatorFirst') : '';
foreach ($rotator as $index => $slide) {
	if ($preferred !== '' && ($slide['id'] ?? '') === $preferred) {
		$rotator = array_merge(array_slice($rotator, $index), array_slice($rotator, 0, $index));
		break;
	}
}
$slides = array();
if ($h->on('show.home.rotator') && TT_Menu_Source::hero_ready($rotator)) {
	foreach ($rotator as $i => $r) {
		$it = TT_Menu_Source::item((string) ($r['id'] ?? ''));
		if ($it && !$it['sold']) {
			$slides[] = array_merge($it, array('word' => ($r['word'] ?? '') !== '' ? (string) $r['word'] : $it['name'], 'path' => 'home.rotator.' . $i . '.word', 'img' => TT_Store::reviewing_recipe() && !empty($r['img']) ? $h->src($r['img']) : $h->cut($it)));
		}
	}
}
if (!$slides) {
	$first = $h->items((array) $h->get('home.popular'))[0] ?? null;
	$slides[] = array('id' => $first['id'] ?? '', 'name' => $h->ux('signatureDish', array('name' => $name)), 'word' => $h->str('home.word'), 'path' => 'home.word', 'price' => (int) ($first['price'] ?? 0), 'badge' => '', 'img' => '');
}
$multi = count($slides) > 1;
$len = 4;
foreach ($slides as $x) {
	$len = max($len, mb_strlen((string) $x['word']));
}

$lead_label = $preferred !== '' ? $h->str('home.rotatorLabel') : '';
if ($lead_label !== '') {
	$slides[0]['word'] = $lead_label;
}
$first_image = $h->src($h->get('home.hero')) ?: (string) $slides[0]['img'];
$food_scale = $h->get('home.heroFoodScale');
$food_scale = is_numeric($food_scale) ? max(1, min(1.2, (float) $food_scale)) : 1;
$words = '';
$stage = '';
$thumbs = '';
foreach ($slides as $i => $x) {
	$lettering = TT_Store::reviewing_recipe() ? $h->get('home.lettering.' . $i) : '';
	$word = $lettering ? '<img class="hh__lettering" src="' . $h->src_attr($lettering) . '" alt="' . $h->a($x['word']) . '">' : $h->e($x['word']);
	$words .= '<span class="hh__w' . ($i === 0 ? ' is-on' : '') . '"' . $h->de($x['path']) . '>' . $word . '</span>';
	$sticker = '';
	if ($h->on('show.home.sticker') && ($h->can_add() || TT_Store::reviewing_recipe())) {
		$label = $i === 0 ? $h->str('home.sticker') : (($x['badge'] !== '' ? $x['badge'] . ' · ' : '') . $h->money((int) $x['price']));
		$add_label = $h->ux('addToBagLabel', array('name' => $x['name'], 'price' => $h->money((int) $x['price'])));
		$sticker = TT_Store::reviewing_recipe() ? '<span class="sticker">' . $h->e($label) . '<i aria-hidden="true">' . $h->icon('plus') . '</i></span>' : '<button type="button" class="sticker" data-action="item" data-id="' . $h->a($x['id']) . '"' . ($i ? ' tabindex="-1"' : '') . ' aria-label="' . $h->a(trim($label . ' ' . $add_label)) . '"><span' . ($i === 0 ? $h->de('home.sticker') : '') . '>' . $h->e($label) . '</span>' . '<i aria-hidden="true">' . $h->icon('plus') . '</i></button>';
	}
	$food = '';
	if ($i === 0 && ($h->get('home.hero') || $first_image === '')) {
		$food = $h->PH('home.hero', 'hh__food', true, (string) $x['name']);
	} elseif ($x['img'] !== '') {
		$food = '<figure class="ph hh__food">' . $h->img((string) $x['img'], (string) $x['name']) . '</figure>';
	}
	$stage .= '<div class="hh__slide' . ($i === 0 ? ' is-on' : '') . '" role="group" aria-roledescription="slide" aria-label="' . $h->a($x['name']) . '"' . ($i ? ' aria-hidden="true"' : '') . '>'
		. $food
		. ($x['price'] ? '<span class="hoval" aria-hidden="true"><small>' . $h->U('from') . '</small>' . $h->money((int) $x['price']) . '</span>' : '')
		. '<span class="hsparks" aria-hidden="true"><i></i><i></i><i></i></span><span class="spk spk--food" aria-hidden="true"></span>'
		. $sticker . '</div>';
	if ($multi) {
		$thumbs .= '<button type="button" class="hh__thumb" role="tab" data-action="hero-go" data-i="' . $i . '" aria-selected="' . ($i === 0 ? 'true' : 'false') . '" aria-label="' . $h->a($x['name']) . '"><img src="' . esc_url($i === 0 ? $first_image : (string) $x['img']) . '" alt="" loading="lazy"><svg class="hh__ring" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="18.5"/></svg></button>';
	}
}
$z = $h->zones();
$review = TT_Store::reviewing_recipe();
$title = $review && $h->str('home.posterTagline') !== ''
	? '<h1 class="hh__title"><span class="hh__title-label">' . $h->e($h->str('home.posterLabel')) . '</span> ' . $h->e($h->str('home.posterTagline')) . '</h1>'
	: $h->T('home.title', 'h1', 'hh__title');
$spin = $h->e(implode(' ✦ ', array_fill(0, 3, $h->ux($review ? 'orderNow' : $h->cta_key()))) . ' ✦');

$dock = '<div class="hh__dock">' . $h->part('pc_block', true, 'pcIn', $poster) . ($poster ? '' : $h->part('proof')) . '</div>';

return '<section class="hh hh--intro' . ($poster ? ' hh--order-poster' : '') . '"><div class="hh__in wrap" style="--len:' . (int) $len . ';--food-scale:' . $h->a((string) $food_scale) . '">'
	. '<span class="hh__card" aria-hidden="true"></span><div class="hh__word" aria-hidden="' . ($multi ? 'true' : 'false') . '">' . $words . '</div>'
	. '<div class="hh__stage" aria-roledescription="carousel" aria-label="' . $h->a($h->ux('signatureDishes')) . '">' . $stage
	. ($multi ? '<div class="hh__thumbs" role="tablist" aria-label="' . $h->a($h->ux('chooseDish')) . '">' . $thumbs . '</div>' : '')
	. '</div>'
	. '<div class="hh__copy"><div class="hh__text">'
	. '<a class="spin" data-action="start-order" href="' . esc_url($h->url('menu') . '#cat-' . ($h->look['menu']['categories'][0][0] ?? '')) . '"><span class="sr">' . $h->U($h->cta_key()) . '</span><svg viewBox="0 0 120 120" aria-hidden="true"><path id="spinPath" fill="none" d="M60 60m-45 0a45 45 0 1 1 90 0a45 45 0 1 1-90 0"/><text><textPath href="#spinPath" textLength="280" lengthAdjust="spacing">' . $spin . '</textPath></text></svg><span class="spin__core">' . $h->arrow() . '</span></a>'
	. $title . $h->T('home.lede', 'p', 'hh__lede')
	. ($poster ? '' : '<p class="hh__status"><i></i>' . $h->e($h->status_text()) . ($z ? '<span> · ' . $h->e($h->ux('deliveringTo', array('zones' => implode(', ', $z)))) . '</span>' : '') . '</p>')
	. $h->part('hero_apps') . '</div></div>'
	. '<div class="hh__order">' . $h->part('hero_reviews') . $h->part('hero_also', true) . ($poster ? '' : $dock) . '</div>'
	. ($poster ? $dock : '')
	. '</div></section>';
