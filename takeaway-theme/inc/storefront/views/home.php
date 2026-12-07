<?php
/**
 * Home page. Port of site.js home() 284.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$style = $h->str('home.heroStyle');
$hero = $h->section('show.home.hero', static function () use ($h, $style) {
	if ($style === 'bento') {
		return $h->view_file('hero-bento');
	}
	if ($style === 'photo' || ($h->on('show.home.rotator') && !TT_Menu_Source::hero_ready((array) $h->get('home.rotator')))) {
		return $h->view_file('hero-photo');
	}
	return $h->view_file('hero-stage');
});

$marquee = $h->section('show.home.marquee', static function () use ($h) {
	$m = $h->e($h->str('home.marquee'));
	return '<div class="marquee" aria-hidden="true"><div class="marquee__track"><span' . $h->de('home.marquee') . '>' . $m . '</span><span>' . $m . '</span><span>' . $m . '</span></div></div>';
});

return $h->wrap(
	$hero
	. $marquee
	. $h->section('show.home.van', static function () use ($h) { return $h->part('van'); })
	. $h->section('show.home.taster', static function () use ($h) { return $h->part('taster'); })
	. $h->feature('promo_engine', 'offers')
	. $h->part('reels')
	. $h->legacy_home_section('booking')
	. $h->section('show.home.story', static function () use ($h) { return $h->part('story'); })
	. $h->feature('stamp_cards', 'stamps')
	. $h->section('show.home.history', static function () use ($h) { return $h->part('history'); })
	. $h->section('show.home.location', static function () use ($h) { return $h->part('location'); })
	. $h->feature('advanced_zones', 'zones')
	. $h->section('show.home.faq', static function () use ($h) { return $h->part('faq'); })
	. $h->section('show.home.blog', static function () use ($h) { return $h->part('blog'); })
	. $h->legacy_home_section('newsletter')
	. $h->section('show.home.cta', static function () use ($h) {
		return '<section class="cta"><div class="wrap cta__in"><h2>' . $h->U('ctaTitle') . '</h2><p>' . $h->U('ctaText') . '</p><a class="sbtn sbtn--dark" href="' . esc_url($h->url('menu')) . '">' . $h->U($h->cta_key()) . ' ' . $h->arrow() . '</a></div></section>';
	})
);
