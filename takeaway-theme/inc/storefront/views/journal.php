<?php
/**
 * Journal: the post list, or one post when args.slug is set. Port of site.js blog() 405.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$posts = array_values(array_filter((array) $h->get('posts'), 'is_array'));
if (!empty($h->args['missing'])) {
	return $h->wrap($h->pg_head('<h1 class="sh1">' . esc_html__('Article not found', 'takeaway-theme') . '</h1><p><a href="' . esc_url($h->url('blog')) . '">' . $h->U('navJournal') . '</a></p>'), 'site--sub');
}
if (!$posts || !$h->get('biz.blog') || !$h->on('show.home.blog')) {
	return $h->wrap($h->pg_head('<p class="eyebrow">' . $h->U('navJournal') . '</p><h1 class="sh1">' . $h->U('journalEmpty') . '</h1><p class="slede">' . $h->U('journalOff') . ' <a href="' . esc_url($h->url()) . '">' . $h->U('backHome') . '</a></p>'), 'site--sub');
}

$slug = (string) ($h->args['slug'] ?? '');
foreach ($posts as $i => $p) {
	if ($slug === '' || (string) ($p['slug'] ?? '') !== $slug) {
		continue;
	}
	$body = '';
	foreach (array_keys((array) ($p['body'] ?? array())) as $j) {
		$body .= $h->T('posts.' . $i . '.body.' . $j, 'p');
	}
	return $h->wrap('<article class="article"><section class="pg-hero pg-hero--band pg-hero--post"><div class="wrap wrap--read"><a class="back" href="' . esc_url($h->url('blog')) . '">' . $h->icon('back') . $h->U('navJournal') . '</a>'
		. $h->T('posts.' . $i . '.date', 'p', 'post__date') . $h->T('posts.' . $i . '.title', 'h1', 'sh1') . $h->T('posts.' . $i . '.excerpt', 'p', 'slede slede--lg') . '</div></section>'
		. '<div class="wrap">' . $h->PH('posts.' . $i . '.img', 'article__img') . '</div>'
		. '<div class="wrap wrap--read prose">' . $body . '<p><a class="sbtn sbtn--accent" href="' . esc_url($h->url('menu')) . '">' . $h->U('orderTonight') . ' ' . $h->arrow() . '</a></p></div></article>', 'site--sub');
}

$cards = '';
foreach ($posts as $i => $p) {
	$cards .= '<a class="post" href="' . esc_url($h->url('blog') . rawurlencode((string) ($p['slug'] ?? '')) . '/') . '"><span class="post__img">' . $h->img($h->src($p['img'] ?? '')) . '</span>' . $h->T('posts.' . $i . '.date', 'span', 'post__date') . $h->T('posts.' . $i . '.title', 'span', 'post__title') . $h->T('posts.' . $i . '.excerpt', 'span', 'post__ex') . '</a>';
}
return $h->wrap($h->pg_head('<p class="eyebrow">' . $h->U('navJournal') . '</p><h1 class="sh1">' . $h->U('fromKitchen') . '</h1><p class="slede slede--lg">' . $h->U('fromKitchenLede') . '</p>')
	. '<section class="sec sec--warm"><div class="wrap"><div class="posts posts--lg">' . $cards . '</div></div></section>', 'site--sub');
