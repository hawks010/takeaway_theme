<?php
/**
 * Parts every toy hero shares: its dishes, price tag, picker, copy card and foot strip.
 * Include it and read the array; the hero view only adds its own art.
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
$tag = static function (array $x, string $class, bool $off = false) use ($h, $review): string {
	$price = $h->money($x['price']);
	$label = '<small>' . $h->e($x['word']) . '</small><b>' . $price . '</b>';
	$tab = $off ? ' tabindex="-1"' : '';
	return $review || !$h->can_add()
		? '<a class="' . $class . ($review ? ' sticker' : '') . '" href="' . esc_url($h->url('browse') . '#dish-' . $x['id']) . '"' . $tab . '>' . $label . '</a>'
		: '<button type="button" class="' . $class . ' sticker" data-action="item" data-id="' . $h->a($x['id']) . '"' . $tab . ' aria-label="' . $h->a($h->ux('addToBagLabel', array('name' => $x['name'], 'price' => $price))) . '">' . $label . '</button>';
};
$thumbs = '';
foreach (count($slides) > 1 ? $slides : array() as $i => $x) {
	$thumbs .= '<button type="button" class="hh__thumb" role="tab" data-action="hero-go" data-i="' . $i . '" aria-selected="' . ($i === 0 ? 'true' : 'false') . '"><span class="toy__dot"><img src="' . esc_url($x['cut']) . '" alt="" loading="lazy"><svg class="hh__ring" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="18.5"/></svg></span><span>' . $h->e($x['word']) . '</span></button>';
}

return array(
	'slides' => $slides,
	'tag'    => $tag,
	'pick'   => $thumbs === '' ? '' : '<div class="toy__h">' . $h->U('chooseDish') . '</div><div class="hh__thumbs" role="tablist" aria-label="' . $h->a($h->ux('chooseDish')) . '">' . $thumbs . '</div>',
	'copy'   => '<div class="toy__card toy__copy">' . $h->T('home.lede', 'p', 'toy__lede') . $h->part('pc_block', true, 'pcIn') . '</div>',
	'foot'   => '<div class="toy__foot"><div class="wrap"><span class="hh__status"><i></i>' . $h->e($h->status_text()) . '</span>' . $h->part('proof') . $h->part('hero_also', true) . $h->part('hero_apps') . '</div></div>',
);
