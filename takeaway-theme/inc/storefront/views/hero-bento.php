<?php
/**
 * Bento hero: bright tiles, chunky type with food over it, price ovals and a top-picks list.
 * Port of site.js heroBento() 251. The club tile shows stamps only when Stamp Cards is on (Task 8).
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$picks = $h->items((array) $h->get('home.popular'), false);
$it = $picks[0] ?? null;
$second = $picks[1] ?? $it;
$pr = (array) $h->get('promo');
$text = (string) ($pr['text'] ?? '');
if ($text !== '' && strpos($text, ':') !== false) {
	list($drop_h, $drop_t) = array_map('trim', explode(':', $text, 2));
} else {
	$drop_h = $h->ux('thisWeek');
	$drop_t = $text;
}
$card = class_exists('TT_Features_Front') ? TT_Features_Front::stamps() : array('count' => 0, 'target' => 8);
$target = $card['target'];
$st = isset($h->args['stamps']) ? min((int) $h->args['stamps'], $target) : $card['count'];
$bolt = static function (string $cls): string {
	return '<svg class="' . esc_attr($cls) . '" viewBox="0 0 48 48" aria-hidden="true"><path d="M27 4 10 28h13l-4 16 19-26H25Z"/></svg>';
};
$cut = static function ($x) use ($h): string {
	return $x ? esc_url($h->cut($x)) : '';
};

$stamps = '';
for ($i = 0; $i < $target; $i++) {
	$stamps .= '<i' . ($i < $st ? ' class="on"' : '') . '>' . ($i < $st ? $bolt('') : '') . '</i>';
}
$thumbs = '';
foreach (array_slice($picks, 1, 3) as $x) {
	$thumbs .= '<button type="button" data-action="item" data-id="' . $h->a($x['id']) . '"' . ($h->can_add() ? '' : ' disabled aria-disabled="true"') . ' aria-label="' . $h->a($x['name']) . '"><img src="' . $cut($x) . '" alt=""></button>';
}
$list = '';
foreach (array_slice($picks, 0, 3) as $i => $x) {
	$desc = (string) (preg_split('/[,.]/', (string) $x['desc'])[0] ?? '');
	$list .= '<li><span class="hb__thumb hb__thumb--' . $i . '"><img src="' . $cut($x) . '" alt=""></span><b>' . $h->e($x['name']) . '</b><span class="hb__desc">' . $h->e($desc) . '</span><span class="hb__pr">' . $h->money((int) $x['price']) . '</span>' . ($h->can_add() ? '<button type="button" class="hb__add" data-action="item" data-id="' . $h->a($x['id']) . '"' . ($h->can_add() ? '' : ' disabled aria-disabled="true"') . ' aria-label="' . $h->a($h->ux('addItem', array('name' => $x['name']))) . '">' . $h->icon('plus') . '</button>' : '') . '</li>';
}
$times = $h->e($h->ux('times', array('pickup' => $h->range('pickup'), 'delivery' => $h->range('delivery'))));
$banner = TT_Layouts::choice('home.bentoStyle', $h->str('home.bentoStyle')) === 'banner';
$title = $banner && $h->str('home.posterLabel') !== ''
	? '<h1 class="hb__title">' . $h->T('home.posterLabel') . ' ' . $h->T('home.posterTagline', 'em') . '</h1>'
	: $h->T('home.title', 'h1', 'hb__title');
$dish_image = $banner ? $h->src($h->get('home.hero')) : '';
$hero_dish = '';
if ($it) {
	$price = $h->money((int) $it['price']);
	$badge = $banner
		? '<span class="hb__dish-link">' . $h->e($it['name']) . ' · ' . $price . ' ' . $h->arrow() . '</span>'
		: '<span class="hb__oval" aria-hidden="true"><small>' . $h->U('from') . '</small>' . $price . '</span>';
	$hero_dish = '<button type="button" class="hb__hero" data-action="item" data-id="' . $h->a($it['id']) . '"'
		. ($h->can_add() ? '' : ' disabled aria-disabled="true"') . ' aria-label="' . $h->a($it['name'] . ', ' . $price) . '">'
		. '<span class="hb__sparks" aria-hidden="true"><i></i><i></i><i></i></span>'
		. '<img src="' . ($dish_image ? esc_url($dish_image) : $cut($it)) . '" alt="" fetchpriority="high">'
		. $badge . '</button>';
}
$club = class_exists('TT_Features_Front') && TT_Features_Front::on('stamp_cards');
// Late-night bento look: the club tile gives its place to the reviews, which fill it better.
$social = $h->look['skin'] === 'neon' && $h->on('show.home.reviews') ? $h->part('hero_reviews') : '';
$review_card = in_array($h->look['skin'], array('chinese', 'crispy-wok'), true) ? $h->part('hero_reviews', true) : '';

return '<section class="hb hb--intro' . ($banner ? ' hb--banner' : '') . '"><div class="wrap hb__grid">'
	. '<div class="hb__t hb__t--main"><p class="hb__status"><i></i>' . $h->e($h->status_text()) . '</p>' . $title
	. $hero_dish
	. ($h->on('show.home.sticker') && $h->str('home.bentoSticker') !== '' ? '<span class="hb__sticker" aria-hidden="true"' . $h->de('home.bentoSticker') . '>' . $h->e($h->str('home.bentoSticker')) . '</span>' : '')
	. '<div class="hb__foot"><div>' . $h->T('home.lede', 'p', 'hb__lede') . '<a class="hb__cta" href="' . esc_url($h->url('menu') . '#cat-' . ($h->look['menu']['categories'][0][0] ?? '')) . '">' . $h->U($h->cta_key()) . ' ' . $h->arrow() . '</a></div>'
	. ($review_card === '' && $social === '' && $h->on('show.home.hero_reviews') && $h->on('show.home.reviews') && $h->str('biz.google.rating') !== '' ? '<button type="button" class="hb__rate" data-action="jump" data-to="reviews"><span aria-hidden="true">(</span><b>' . $h->e($h->str('biz.google.rating')) . '</b><small>' . $h->e($h->ux('reviewsCount', array('count' => $h->str('biz.google.count')))) . '</small><span aria-hidden="true">)</span></button>' : '')
	. '<div class="hb__thumbs">' . $thumbs . '</div></div>'
	. ($review_card !== '' ? '<div class="hb__review-card">' . $review_card . '</div>' : '') . '</div>'
	. ($social !== '' ? '<div class="hb__t hb__t--club hb__t--social">' . $social . '</div>' : '')
	. ($club && $social === '' ? '<div class="hb__t hb__t--club"><h2 class="hb__h">' . $h->e($h->ux('clubName', array('name' => $h->brand['name']))) . '</h2><p class="hb__p">' . $h->e($h->stamp_offer($card)) . '</p><div class="hb__stamps" role="img" aria-label="' . $h->a($h->ux('stampsLabel', array('n' => $st, 'target' => $target))) . '">' . $stamps . '</div><p class="hb__prog">' . $h->e($h->stamp_progress($st, $target)) . '</p><a class="hb__btn" href="' . esc_url($h->url('rewards')) . '">' . $h->U('viewRewards') . '</a>' . $bolt('hb__glyph') . '</div>' : '')
	. ($h->on('show.site.promo') ? '<div class="hb__t hb__t--drop"><h2 class="hb__h">' . $h->e($drop_h) . '</h2><p class="hb__p">' . $h->e($drop_t) . '</p>' . (!empty($pr['code']) ? '<button type="button" class="hb__code" data-action="promo-copy">' . $h->e($pr['code']) . '<span>' . $h->U('copy') . '</span></button>' : '')
		. ($second ? '<button type="button" class="hb__drop" data-action="item" data-id="' . $h->a($second['id']) . '"' . ($h->can_add() ? '' : ' disabled aria-disabled="true"') . ' aria-label="' . $h->a($second['name']) . '"><img src="' . $cut($second) . '" alt=""><span class="hb__oval hb__oval--sm" aria-hidden="true">' . $h->money((int) $second['price']) . '</span></button>' : '') . '</div>' : '')
	. '<div class="hb__t hb__t--picks"><h2 class="hb__h hb__h--picks">' . preg_replace('/ /', ' <br>', $h->e($h->ux('topPicks')), 1) . '</h2><ul class="hb__list">' . $list . '</ul></div>'
	. '<div class="hb__t hb__t--order">' . $bolt('hb__glyph hb__glyph--order') . '<h2 class="hb__h">' . $h->U('orderTile') . '</h2><p class="hb__live"><i></i>' . $times . '</p><div class="hb__pick">' . $h->part('pc_block', false) . '</div></div>'
	. '</div></section>';
