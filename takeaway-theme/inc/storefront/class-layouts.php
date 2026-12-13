<?php
/** Shared marketing sections and compositions. Recipes supply content and branding. */

defined('ABSPATH') || exit;

final class TT_Layouts {
	const FIELDS = array(
		'footer.layout'     => array('Footer layout', array('compact', 'directory', 'social', 'locations', 'wordmark')),
		'header.sticky'     => array('Sticky header', array('always', 'on-scroll-up', 'on-scroll-down', 'never')),
		'home.heroStyle'    => array('Home hero', array('stage', 'photo', 'bento', 'poster', 'editorial', 'split', 'screening', 'feature-grid', 'panoramic', 'paper', 'restaurant', 'street-food', 'plate')),
		'home.composition'  => array('Homepage composition', array('preset', 'food-led', 'story-led', 'visit-led', 'quick-order', 'mobile-trading')),
		'about.introStyle'  => array('About hero', array('split', 'banner', 'centred')),
		'about.layout'      => array('About layout', array('story-and-values', 'short-story', 'history-and-visit')),
		'home.bentoStyle'       => array('Bento headline layout', array('stacked', 'banner')),
		'home.favouritesStyle'  => array('Featured dishes layout', array('taster', 'photo-grid', 'signature')),
		'home.marqueePosition'  => array('Marquee position', array('preset', 'after-hero', 'reviews', 'after-favourites', 'after-feature', 'hidden')),
		'contact.layout'    => array('Contact layout', array('contact-essentials', 'form-and-details', 'details-first', 'details-and-map', 'direct-contact')),
		'menuPage.itemCrop' => array('Menu item photo crop (width × height)', array('4x3', '1x1', '3x2')),
	);

	const FOOTERS = array(
		'compact'   => array('Simple', 'Contact, navigation and policies in a compact footer.'),
		'directory' => array('Directory', 'Opening hours, contact details and links in clear columns.'),
		'social'    => array('Social grid', 'A photo grid and social links above the shop details.'),
		'locations' => array('Locations', 'Location cards with directions, followed by hours and links.'),
		'wordmark'  => array('Wordmark', 'A full-width shop name above the directory.'),
	);

	const ABOUT_SECTIONS = array(
		'intro'   => array('Hero', array('about.introStyle', 'about.title', 'about.lede', 'about.introCta', 'about.img', 'about.imgAlt')),
		'story'   => array('Our story', array('ui.aboutStoryTitle', 'about.storyLede', 'about.story', 'about.story2', 'about.storyStyle', 'about.storyImg', 'about.storyImgAlt')),
		'history' => array('Timeline', array('history.title', 'history.lede', 'history.steps', 'history.then.img', 'history.then.caption', 'history.now.img', 'history.now.caption')),
		'values'  => array('Values', array('ui.valuesTitle', 'about.valuesLede', 'about.values')),
		'quote'   => array('Quote', array('about.quote', 'about.quoteBy')),
		'people'  => array('People', array('ui.aboutPeopleTitle', 'about.peopleText', 'about.peopleBody', 'about.peopleCta', 'about.peopleImg', 'about.peopleImgAlt')),
		'gallery' => array('Photo gallery', array('ui.aboutGalleryTitle', 'about.galleryLede', 'about.galleryImg1', 'about.galleryAlt1', 'about.galleryImg2', 'about.galleryAlt2', 'about.galleryImg3', 'about.galleryAlt3')),
		'visit'   => array('Visit us', array('ui.aboutVisitTitle', 'about.visitLede', 'biz.street', 'biz.town', 'biz.postcode', 'biz.phone', 'biz.email')),
	);

	const ABOUT_HEROES = array(
		'banner'   => 'Photo banner',
		'split'    => 'Split photo',
		'centred'  => 'Centred text',
	);

	const ABOUT_TONES = array('surface' => 'Site surface', 'cream' => 'Cream', 'ink' => 'Black');
	const ABOUT_DEFAULT_TONES = array('story' => 'cream', 'quote' => 'ink', 'visit' => 'cream');

	public static function about_order(string $legacy): array {
		$sections = array_slice(array_keys(self::ABOUT_SECTIONS), 1);
		if ($legacy === 'history-and-visit') {
			return array_values(array_unique(array_merge(array('history', 'visit'), $sections)));
		}
		return $sections;
	}

	const HERO_VIEWS = array(
		'stage'        => 'hero-stage',
		'poster'       => 'hero-stage',
		'photo'        => 'hero-photo',
		'bento'        => 'hero-bento',
		'editorial'    => 'hero-editorial',
		'split'        => 'hero-editorial',
		'screening'    => 'hero-editorial',
		'feature-grid' => 'hero-editorial',
		'panoramic'    => 'hero-editorial',
		'paper'        => 'hero-editorial',
		'restaurant'   => 'hero-plate',
		'street-food'  => 'hero-plate',
		'plate'        => 'hero-plate',
	);

	const HOME_FIRST = array(
		'food-led'       => array('taster', 'reels', 'offers'),
		'story-led'      => array('story', 'history', 'reels'),
		'visit-led'      => array('location', 'zones', 'faq'),
		'quick-order'   => array('taster', 'offers', 'cta'),
		'mobile-trading' => array('van', 'location', 'taster'),
	);

	public static function choice(string $path, $value): string {
		$options = self::FIELDS[$path][1];
		return in_array($value, $options, true) ? $value : $options[0];
	}

	public static function home_order(string $composition, array $sections): array {
		$first = self::HOME_FIRST[$composition] ?? array();
		return array_values(array_unique(array_merge(array_intersect($first, $sections), $sections)));
	}
}
