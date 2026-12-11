<?php
/**
 * Home page. Port of site.js home() 284.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$style = TT_Layouts::choice('home.heroStyle', $h->str('home.heroStyle'));
$hero = $h->section('show.home.hero', static function () use ($h, $style) {
	$view = TT_Layouts::HERO_VIEWS[$style];
	if (($style === 'stage' || ($style === 'poster' && !$h->get('home.hero'))) && $h->on('show.home.rotator') && !TT_Menu_Source::hero_ready((array) $h->get('home.rotator'))) {
		$view = 'hero-photo';
	}
	return $h->view_file($view);
});

$placement = TT_Layouts::choice('home.marqueePosition', $h->str('home.marqueePosition'));
if ($placement === 'preset') {
	$placement = $style === 'poster' ? 'reviews' : 'after-hero';
}
$marquee = $placement === 'hidden' ? '' : $h->section('show.home.marquee', static function () use ($h) {
	$m = $h->e($h->str('home.marquee'));
	if ($m === '') {
		return '';
	}
	return '<div class="marquee"><p class="sr">' . $m . '</p><div class="marquee__track" aria-hidden="true"><span' . $h->de('home.marquee') . '>' . $m . '</span><span>' . $m . '</span><span>' . $m . '</span></div>'
		. '<button type="button" class="marquee__motion" data-action="pause-marquee" aria-label="' . $h->a($h->ux('pauseMotion')) . '" aria-pressed="false"></button></div>';
});

// Movable sections, keyed as TT_Schema::HOME_SECTIONS. The owner's saved order decides the sequence; the hero stays first.
$optional = include __DIR__ . '/marketing-sections.php';
$sections = array(
	'van'        => $h->section('show.home.van', static function () use ($h) { return $h->part('van'); }),
	'arrival'    => $optional['arrival'],
	'taster'     => $h->section('show.home.taster', static function () use ($h) { return $h->part('taster'); }),
	'display'    => $optional['display'],
	'feature'    => $optional['feature'],
	'people'     => $optional['people'],
	'offers'     => $h->feature('promo_engine', 'offers'),
	'reels'      => $h->part('reels', $placement === 'reviews' ? $marquee : ''),
	'booking'    => $optional['booking'] ?: $h->legacy_home_section('booking'),
	'story'      => $h->section('show.home.story', static function () use ($h) { return $h->part('story'); }),
	'stamps'     => $h->feature('stamp_cards', 'stamps'),
	'history'    => $h->section('show.home.history', static function () use ($h) { return $h->part('history'); }),
	'location'   => $h->section('show.home.location', static function () use ($h) { return $h->part('location'); }),
	'zones'      => $h->feature('advanced_zones', 'zones'),
	'faq'        => $h->section('show.home.faq', static function () use ($h) { return $h->part('faq'); }),
	'blog'       => $h->section('show.home.blog', static function () use ($h) { return $h->part('blog'); }),
	'newsletter' => $h->legacy_home_section('newsletter'),
	'cta'        => $h->section('show.home.cta', static function () use ($h) {
		return '<section class="cta"><div class="wrap cta__in"><h2>' . $h->U('ctaTitle') . '</h2><p>' . $h->U('ctaText') . '</p><a class="sbtn sbtn--dark" data-action="start-order" href="' . esc_url($h->url('menu')) . '">' . $h->U($h->cta_key()) . ' ' . $h->arrow() . '</a></div></section>';
	}),
);
$body = '';
$composition = TT_Layouts::choice('home.composition', $h->str('home.composition'));
$section_order = TT_Layouts::home_order($composition, array_keys($sections));
foreach (TT_Store::order('home', $section_order) as $key) {
	$body .= $h->mark($key, $sections[$key]);
	if (($key === 'taster' && $placement === 'after-favourites') || ($key === 'feature' && $placement === 'after-feature')) {
		$body .= $marquee;
	}
}

return $h->wrap($hero . ($placement === 'after-hero' || ($placement === 'reviews' && $sections['reels'] === '') ? $marquee : '') . $body);
