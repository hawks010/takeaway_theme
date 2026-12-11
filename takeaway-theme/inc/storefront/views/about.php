<?php
/**
 * About page. Port of site.js about() 380.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$name = (string) $h->brand['name'];
$cuts = $h->dish_cuts();
$frame = '<div class="pg-frame">' . $h->PH('about.img', 'pg-frame__img', true, $h->ux('aboutFood', array('name' => $name)))
	. (isset($cuts[0]) ? '<span class="pg-frame__dish" aria-hidden="true">' . $h->img($cuts[0]['src']) . '</span>' : '')
	. ($h->str('biz.since') !== '' ? '<span class="pg-frame__since"><small>' . $h->U('since') . '</small>' . $h->e($h->str('biz.since')) . '</span>' : '') . '</div>';

$values = $h->section('show.about.values', static function () use ($h) {
	$out = '';
	foreach (array_values(array_filter((array) $h->get('about.values'), 'is_array')) as $i => $v) {
		$out .= '<div class="value"><span class="value__n">' . sprintf('%02d', $i + 1) . '</span>' . $h->T('about.values.' . $i . '.0', 'h3') . $h->T('about.values.' . $i . '.1', 'p') . '</div>';
	}
	return $out ? '<section class="sec sec--tint"><div class="wrap"><h2 class="sh2">' . $h->U('valuesTitle') . '</h2><div class="values">' . $out . '</div></div></section>' : '';
});

$quote = $h->section('show.about.quote', static function () use ($h, $cuts) {
	$art = !empty($h->look['sketch']) ? '<span class="quote__sketch" aria-hidden="true">' . $h->sketch(2) . '</span>'
		: (isset($cuts[1]) ? '<span class="quote__dish" aria-hidden="true">' . $h->img($cuts[1]['src']) . '</span>' : '');
	return '<section class="quote"><div class="wrap quote__in"><div><blockquote>“' . $h->T('about.quote') . '”</blockquote><p>' . $h->T('about.quoteBy') . '</p></div>' . $art . '</div></section>';
});

$story = $h->section('show.about.story', static function () use ($h) {
	return '<section class="sec sec--story"><div class="wrap prose-2">' . $h->T('about.story', 'p', 'drop') . $h->T('about.story2', 'p') . '</div></section>';
});
$history = $h->section('show.about.history', static function () use ($h) { return $h->part('history'); });
$visit = $h->section('show.about.visit', static function () use ($h) {
	return '<section class="sec sec--warm"><div class="wrap loc"><div class="loc__copy"><p class="eyebrow">' . $h->U('sayHello') . '</p><h2 class="sh2"' . $h->de('biz.street') . '>' . $h->e($h->str('biz.street')) . '</h2>' . $h->part('loc_details') . '</div>' . $h->part('loc_media') . '</div></section>';
});
$layouts = array(
	'story-and-values'   => $story . $history . $values . $quote . $visit,
	'short-story'       => $story . $quote . $visit,
	'history-and-visit' => $history . $visit . $story . $values . $quote,
);
$layout = TT_Layouts::choice('about.layout', $h->str('about.layout'));

return $h->wrap(
	$h->pg_head('<p class="eyebrow">' . $h->U('ourStory') . '</p>' . $h->T('about.title', 'h1', 'sh1') . $h->T('about.lede', 'p', 'slede slede--lg'), $frame)
	. $layouts[$layout],
	'site--sub'
);
