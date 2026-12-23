<?php
/** Shared marketing sections and compositions. Recipes supply content and branding. */

defined('ABSPATH') || exit;

final class TT_Layouts {
	const FIELDS = array(
		'footer.layout'     => array('Footer layout', array('compact', 'directory', 'social', 'locations', 'wordmark')),
		'footer.tone'       => array('Footer colour', array('surface', 'tint', 'brand', 'bright', 'ink')),
		'header.sticky'     => array('Sticky header', array('always', 'on-scroll-up', 'on-scroll-down', 'never')),
		'home.heroStyle'    => array('Home opening', array('stage', 'inn', 'cinema', 'grill-grid', 'split-photo', 'featured-dish', 'colour-split', 'photo', 'bento', 'poster', 'editorial', 'split', 'screening', 'feature-grid', 'panoramic', 'paper', 'restaurant', 'street-food', 'plate', 'swirl', 'glaze', 'munch', 'riser', 'dive', 'drip', 'slurp', 'pull', 'thali', 'cookie', 'footlong', 'stacker', 'snatch', 'squeeze', 'regions', 'jukebox', 'waves', 'yolk', 'shave', 'tumble', 'lid', 'roadside', 'crank')),
		'home.composition'  => array('Homepage composition', array('preset', 'food-led', 'story-led', 'visit-led', 'quick-order', 'mobile-trading')),
		'about.introStyle'  => array('About hero', array('split', 'banner', 'centred')),
		'about.layout'      => array('About layout', array('story-and-values', 'short-story', 'history-and-visit')),
		'home.bentoStyle'       => array('Bento headline layout', array('stacked', 'banner')),
		'home.tableStyle'       => array('Hero artwork', array('single-photo', 'table-spread')),
		'home.favouritesStyle'  => array('Featured dishes layout', array('taster', 'photo-grid', 'signature', 'price-list', 'compact', 'categories')),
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

	/** Reusable openings pair a homepage header and banner with the hero. */
	const OPENINGS = array(
		'inn'           => array('Inn', 'Integrated header and order form with a single photo or a tabletop spread.'),
		'cinema'        => array('Cinema', 'Centred logo, chequered trim and a film or photograph.'),
		'grill-grid'    => array('Bento', 'A food tile with space for enabled rewards and offers.'),
		'split-photo'   => array('Split photo', 'A framed photograph next to a quiet ordering panel.'),
		'featured-dish' => array('Featured dish', 'One circular dish on a light, open surface.'),
		'colour-split'  => array('Colour split', 'Brand colour, contrasting type and a tall photograph.'),
	);

	const HOME_CONTROLS = array(
		'Headline and ordering' => array('show.home.hero', 'home.heroKicker', 'home.title', 'home.lede', 'home.orderHeading', 'home.orderButton', 'home.visitLink'),
		'Poster and bento' => array('home.posterLabel', 'home.posterTagline', 'home.heroSeal', 'home.hero', 'home.bentoSticker'),
		'Tabletop artwork' => array('home.tableStyle', 'home.plate1', 'home.plate2', 'home.plate3', 'home.plate4', 'home.plate5', 'home.plate6', 'home.plate7', 'home.plate8', 'home.plate9'),
		'Photo and cinema film' => array('home.openingPhoto', 'home.openingAlt', 'home.openingFilm', 'home.filmLabel'),
		'Header and offer banner' => array('home.inverseLogo', 'header.sticky', 'show.home.phone', 'show.site.promo', 'promo.text', 'promo.code', 'promo.cta'),
		'Bento tiles' => array('home.offerTitle', 'home.offerPhoto'),
		'Stamp card' => array('home.clubTitle', 'ui.stampEarnText'),
		'Page sections' => array('home.composition', 'home.favouritesStyle', 'home.marqueePosition', 'home.marquee', 'home.tasterTitle', 'home.tasterLede'),
		'Featured dishes' => array('show.home.rotator', 'home.popular'),
		'Postcard' => array('show.home.postcard', 'home.postcard.kicker', 'home.postcard.title', 'home.postcard.subtitle', 'home.postcard.body', 'home.postcard.cta', 'home.postcard.img', 'home.postcard.alt', 'home.postcard.caption', 'home.postcard.noteTitle', 'home.postcard.note', 'home.postcard.badge'),
		'Our story' => array('show.home.story', 'home.aboutTitle', 'home.aboutText', 'home.aboutImg', 'home.aboutImg2', 'story.cap', 'story.quote', 'story.by'),
		'Reviews' => array('show.home.reviews', 'home.reelsTitle', 'home.reelsLede'),
		'Visit and FAQ' => array('show.home.location', 'home.locTitle', 'show.home.faq', 'ui.faqTitle'),
		'Visit section' => array('show.home.arrival', 'home.arrival.title', 'home.arrival.text', 'home.arrival.img'),
		'Feature or party trays' => array('show.home.feature', 'home.feature.title', 'home.feature.text', 'home.feature.img', 'home.feature.linkLabel'),
		'People' => array('show.home.people', 'home.people.title', 'home.people.text', 'home.people.img', 'home.people.linkLabel'),
		'Booking' => array('home.bookHeading', 'home.bookIntro'),
	);

	const HERO_VIEWS = array(
		'inn'           => 'hero-opening',
		'cinema'        => 'hero-opening',
		'grill-grid'    => 'hero-opening',
		'split-photo'   => 'hero-opening',
		'featured-dish' => 'hero-opening',
		'colour-split'  => 'hero-opening',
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
		'swirl'        => 'hero-swirl',
		'glaze'        => 'hero-glaze',
		'munch'        => 'hero-glaze',
		'footlong'     => 'hero-footlong',
		'cookie'       => 'hero-cookie',
		'thali'        => 'hero-thali',
		'pull'         => 'hero-pull',
		'slurp'        => 'hero-slurp',
		'drip'         => 'hero-drip',
		'dive'         => 'hero-dive',
		'riser'        => 'hero-riser',
		'stacker'      => 'hero-stacker',
		'snatch'       => 'hero-snatch',
		'squeeze'      => 'hero-squeeze',
		'regions'      => 'hero-regions',
		'jukebox'      => 'hero-jukebox',
		'waves'        => 'hero-waves',
		'yolk'         => 'hero-yolk',
		'shave'        => 'hero-shave',
		'tumble'       => 'hero-tumble',
		'lid'          => 'hero-lid',
		'roadside'     => 'hero-roadside',
		'crank'        => 'hero-crank',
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
