<?php
/**
 * Home page. Port of site.js home() 284.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$style = TT_Layouts::choice('home.heroStyle', $h->str('home.heroStyle'));
$bom = $style === 'restaurant' && $h->look['skin'] === 'korean' && TT_Store::reviewing_recipe();
$grill_reviews = $style === 'grill-grid' && TT_Store::reviewing_recipe() && $h->look['key'] === 'chicken' ? $h->part('hero_reviews') : '';
$hero = $h->section('show.home.hero', static function () use ($h, $style, $grill_reviews, $bom) {
	$view = TT_Layouts::HERO_VIEWS[$style];
	if ((in_array($style, array('stage', 'swirl', 'glaze', 'munch', 'stacker', 'riser', 'dive', 'drip', 'slurp', 'pull', 'thali', 'cookie', 'footlong', 'snatch', 'squeeze', 'regions', 'jukebox', 'waves', 'yolk', 'shave', 'tumble', 'lid', 'roadside', 'crank'), true) || ($style === 'poster' && !$h->get('home.hero'))) && $h->on('show.home.rotator') && !TT_Menu_Source::hero_ready((array) $h->get('home.rotator'))) {
		$view = 'hero-photo';
	}
	return $h->view_file($view, array('grill_reviews' => $grill_reviews, 'bom' => $bom));
});

$placement = TT_Layouts::choice('home.marqueePosition', $h->str('home.marqueePosition'));
if ($placement === 'preset') {
	$placement = 'reviews';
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
$live_van = $h->look['key'] === 'van' && TT_Routes::native_core() && !TT_Store::reviewing_recipe();
$sections = array(
	'van'        => $live_van ? '' : $h->section('show.home.van', static function () use ($h) { return $h->part('van'); }),
	'arrival'    => $optional['arrival'],
	'postcard'   => $h->section('show.home.postcard', static function () use ($h) { return $h->view_file('postcard'); }),
	'taster'     => $h->section('show.home.taster', static function () use ($h, $bom) {
		$haddock = $h->look['key'] === 'chippy' && TT_Layouts::choice('home.favouritesStyle', $h->str('home.favouritesStyle')) === 'categories';
		return $haddock ? $h->view_file('taster-haddock') : $h->part('taster', $bom);
	}),
	'display'    => $optional['display'],
	'feature'    => $optional['feature'],
	'people'     => $optional['people'],
	'offers'     => $h->feature('promo_engine', 'offers'),
	'reels'      => $h->part('reels', $placement === 'reviews' ? $marquee : ''),
	'booking'    => $optional['booking'] ?: $h->legacy_home_section('booking'),
	'story'      => $h->section('show.home.story', static function () use ($h) { return $h->look['key'] === 'chippy' ? $h->view_file('story-haddock') : $h->part('story'); }),
	'stamps'     => $hero !== '' && in_array($style, array('grill-grid', 'bento'), true) && $grill_reviews === '' ? '' : $h->feature('stamp_cards', 'stamps'),
	'history'    => $h->section('show.home.history', static function () use ($h) { return $h->part('history'); }),
	'location'   => $live_van && $h->address() === '' ? '' : $h->section('show.home.location', static function () use ($h) { return $h->part('location'); }),
	'zones'      => $h->feature('advanced_zones', 'zones'),
	'faq'        => $h->section('show.home.faq', static function () use ($h) { return $h->part('faq'); }),
	'blog'       => $h->section('show.home.blog', static function () use ($h) { return $h->part('blog'); }),
	'newsletter' => $h->legacy_home_section('newsletter'),
	'cta'        => $h->on('show.footer.orderCta') ? '' : $h->section('show.home.cta', static function () use ($h) { return $h->view_file('order-callout'); }),
);
$body = '';
$composition = TT_Layouts::choice('home.composition', $h->str('home.composition'));
$section_order = TT_Layouts::home_order($composition, array_keys($sections));
if ($h->look['key'] === 'chippy') {
	// The menu follows the hero, then the postcard. A saved order still wins.
	$section_order = array_values(array_diff($section_order, array('postcard')));
	array_splice($section_order, (int) array_search('taster', $section_order, true) + 1, 0, array('postcard'));
}
foreach (TT_Store::order('home', $section_order) as $key) {
	$body .= $h->mark($key, $sections[$key]);
	if (($key === 'taster' && $placement === 'after-favourites') || ($key === 'feature' && $placement === 'after-feature')) {
		$body .= $marquee;
	}
}

// Native Roadside service data belongs to the page, not the optional animated hero.
$truck = '';
if ($h->look['key'] === 'van' && TT_Routes::native_core() && !TT_Store::reviewing_recipe() && !TT_Routes::public_shell()) {
    $truck = '<section class="sec kv-sec" id="kv-find"><div class="wrap">'
        . do_shortcode('[takeaway_os_contact branch="' . (int) TOS_CORE_THEME_BRANCH . '"]')
        . '</div></section>';
}

return $h->wrap($hero . $truck . ($placement === 'after-hero' || ($placement === 'reviews' && $sections['reels'] === '') ? $marquee : '') . $body, $bom ? 'site--bom-home' : '');
