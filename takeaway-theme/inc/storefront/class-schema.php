<?php
/**
 * The content schema: every editable string, image, list, colour and show/hide toggle of a look.
 *
 * Built by walking the `site` and `ui` of all looks, so a field that one look leaves empty
 * (no reels yet, no blog posts) can still be filled in. Defaults come from the chosen look.
 * Keys are dot paths; list items use `*` (home.reels.*.caption).
 */

defined('ABSPATH') || exit;

final class TT_Schema {
	const CAP = 'ttos_manage_settings';

	public static function can_edit(): bool {
		return current_user_can(self::CAP) || current_user_can('edit_theme_options');
	}

	/** Only Inkfire staff on customer installs get this additional capability. */
	public static function can_design(): bool {
		// A designer may enter the client editor. A URL can only reduce access.
		return ($_GET['tt_builder'] ?? '') !== 'client' && self::can_edit() && (current_user_can('ttos_design_storefront')
			|| (current_user_can('manage_options') && TT_Store::master_preview_host()));
	}

	/** Explicit opt-in. New settings stay in Setup until marked as customer content. */
	public static function content_path(string $path): bool {
		static $paths = array(
			'brand' => 'name logo brand pop mood font button',
			'home' => 'title heroKicker lede hero heroBg heroSeal bentoSticker orderHeading orderButton visitLink posterLabel posterTagline openingPhoto openingAlt filmLabel clubTitle offerTitle offerPhoto marquee tasterTitle tasterLede aboutTitle aboutText aboutImg aboutImg2 reelsTitle reelsLede locTitle bookHeading bookIntro paperAction paperCaption paperKicker paperTitle sticker display.title',
			'about' => 'title lede introCta img imgAlt storyLede story story2 storyImg storyImgAlt valuesLede quote quoteBy peopleText peopleBody peopleCta peopleImg peopleImgAlt galleryLede visitLede',
			'ui' => 'aboutStoryTitle valuesTitle aboutPeopleTitle aboutGalleryTitle aboutVisitTitle aboutTimelineTitle faqTitle ourStory contactMessageTitle findUs openingHours fromKitchen fromKitchenLede visitOrOrder readOurStory seeFullMenu stampEarnText',
			'biz' => 'street town postcode phone email shopImg van.look van.spot closures',
			'contact' => 'title lede',
			'menuPage' => 'hubHero lede',
			'promo' => 'text cta',
			'story' => 'by cap quote more',
			'history' => 'title lede then.img then.caption now.img now.caption',
		);
		list($group, $key) = array_pad(explode('.', $path, 2), 2, '');
		if (isset($paths[$group]) && in_array($key, explode(' ', $paths[$group]), true)) {
			return true;
		}
		return (bool) preg_match('/^home\.plate[1-9]$/D', $path)
			|| (bool) preg_match('/^home\.(feature|arrival|people)\.(title|text|img|linkLabel)$/D', $path)
			|| (bool) preg_match('/^home\.postcard\.(title|subtitle|kicker|body|cta|img|alt|noteTitle|note|badge|caption)$/D', $path)
			|| (bool) preg_match('/^home\.reels\.\d+\.(img|caption|handle)$/D', $path)
			|| (bool) preg_match('/^about\.gallery(Img|Alt)[123]$/D', $path)
			|| (bool) preg_match('/^(about\.values|history\.steps|story\.steps|story\.points)\.\d+\.[01]$/D', $path)
			|| (bool) preg_match('/^home\.heroHighlights\.\d+$/D', $path);
	}

	const IMAGE_KEYS = '/^(img|hero|heroBg|aboutImg\d*|logo|shopImg)$/';
	const IMAGE_EXT = '/\.(webp|jpe?g|png|gif|svg|avif)(\?.*)?$/i';

	/**
	 * Sections and optional elements that can be hidden, in the order the home, menu, about
	 * and contact views render them, then the parts shared by every page.
	 * Value: true, or one or more site paths where content enables the section.
	 */
	const SECTIONS = array(
		'show.home.hero'          => true,
		'show.home.rotator'       => true,
		'show.home.sticker'       => true,
		'show.home.hero_reviews'  => true,
		'show.home.proof'         => true,
		'show.home.marquee'       => 'home.marquee',
		'show.home.van'           => 'biz.van',
		'show.home.taster'        => true,
		'show.home.postcard'      => 'home.postcard.title',
		'show.home.arrival'       => 'home.arrival.title',
		'show.home.display'       => 'home.display.title',
		'show.home.feature'       => 'home.feature.title',
		'show.home.people'        => 'home.people.title',
		'show.home.reels'         => 'home.reels',
		'show.home.reviews'       => 'home.reviews',
		'show.home.story'         => true,
		'show.home.history'       => 'history',
		'show.home.location'      => true,
		'show.home.zones'         => 'biz.zones',
		'show.home.faq'           => 'faq',
		'show.home.blog'          => 'biz.blog',
		'show.home.cta'           => true,
		'show.menu.popular'       => true,
		'show.menu.search'        => true,
		'show.menu.allergens'     => true,
		'show.about.story'        => array('about.story', 'about.story2', 'about.storyLede', 'about.storyImg'),
		'show.about.history'      => 'history',
		'show.about.values'       => 'about.values',
		'show.about.quote'        => 'about.quote',
		'show.about.people'       => array('about.peopleText', 'about.peopleBody', 'about.peopleImg'),
		'show.about.gallery'      => array('about.galleryImg1', 'about.galleryImg2', 'about.galleryImg3'),
		'show.about.visit'        => true,
		'show.contact.form'       => true,
		'show.contact.cards'      => true,
		'show.contact.locations'  => 'footer.locations',
		'show.contact.faq'        => 'faq',
		'show.features.points'    => true,
		'show.features.stamps'    => true,
		'show.features.deals'     => true,
		'show.features.allergens' => true,
		'show.features.stock'     => true,
		'show.features.zones'     => true,
		'show.features.offers'    => true,
		'show.site.promo'         => 'promo.on',
		'show.home.phone'         => true,
		'show.site.socials'       => true,
		'show.site.hygiene'       => 'biz.hygiene',
		'show.site.apps'          => true,
		'show.site.partners'      => true,
		'show.site.map'           => true,
		'show.site.ratings'       => true,
		'show.footer.newsletter'  => 'footer.newsletterUrl',
		'show.footer.orderCta'    => 'footer.orderCta',
	);

	/** Home sections an owner can reorder (the hero always comes first). */
	const HOME_SECTIONS = array('van', 'arrival', 'postcard', 'taster', 'display', 'feature', 'people', 'offers', 'reels', 'booking', 'story', 'stamps', 'history', 'location', 'zones', 'faq', 'blog', 'newsletter', 'cta');

	/** @var array<string, array>|null union of field shapes across all looks */
	private static $shape = null;

	/** @return array<string, array{type:string,label:string,group:string,default:mixed,cap:string}> */
	public static function fields(string $look): array {
		$def = TT_Looks::get($look);
		if (!$def) {
			return array();
		}
		$out = array();
		foreach (self::shape() as $path => $f) {
			if ($f['type'] === 'list' || strpos($path, '*') === false) {
				$f['default'] = strpos($path, 'ui.') === 0
					? ($def['ui'][substr($path, 3)] ?? '')
					: self::dig($def['site'], $path);
			} else {
				$f['default'] = null;
			}
			$out[$path] = $f;
		}

		$out['biz.closures'] = self::field('textarea', 'Holiday closing dates, one per line (first day | last day | reason), for example 2026-12-25 | 2026-12-26 | Christmas', 'layouts', self::dig($def['site'], 'biz.closures') ?? '');
		$out['footer.locations'] = self::field('textarea', 'Additional shop locations, one per line (name | address | directions URL)', 'layouts', '');
		$out['footer.newsletterUrl'] = self::field('url', 'Hosted offers signup URL', 'layouts', '');
		$out['footer.senderAccount'] = self::field('public_id', 'Sender public account ID', 'layouts', '');
		$out['footer.senderForm'] = self::field('public_id', 'Sender embedded form ID', 'layouts', '');
		$out['home.arrival.text'] = self::field('textarea', 'Visit description', 'home', self::dig($def['site'], 'home.arrival.text') ?? '');
		$out['home.inverseLogo'] = self::field('image', 'Logo for dark headers', 'home', self::dig($def['site'], 'home.inverseLogo') ?? '');
		foreach (array('Main dish', 'Centre dish', 'Lower left dish', 'Lower right dish', 'Side dish', 'Small bowl', 'Drink', 'Condiment', 'Sauce') as $i => $label) {
			$slot = 'home.plate' . ($i + 1);
			$out[$slot] = self::field('image', $label, 'home', self::dig($def['site'], $slot) ?? '');
		}
		$out['home.openingPhoto'] = self::field('image', 'Opening photo or film poster', 'home', self::dig($def['site'], 'home.openingPhoto') ?? '');
		$out['home.openingAlt'] = self::field('text', 'Photo description', 'home', self::dig($def['site'], 'home.openingAlt') ?? '');
		$out['home.openingFilm'] = self::field('video', 'Cinema film (MP4)', 'home', '');
		if (class_exists('TT_Routes') && TT_Routes::native_core()) {
			foreach (array('es'=>'Spanish', 'zh'=>'Chinese') as $code=>$language) {
				foreach (TT_Core_Content::COPY as $page=>$fields) {
					foreach ($fields as $key=>$label) {
						$out[$page.'.copy.'.$code.'.'.$key] = self::field('textarea', $language.' · '.$label.' (optional)', $page, '');
					}
				}
			}
			$out['home.filmCues'] = self::field('textarea', 'Film captions, one line per cue (start seconds | end seconds | words)', 'home', '');
			$out['home.filmLanguage'] = self::field('choice', 'Caption language', 'home', 'en', array('en','es','zh','ko'));
			$out['home.reelSource'] = self::field('choice', 'Social posts', 'home', 'local', array('local','connected','hidden'));
			$out['biz.googleReviewUrl'] = self::field('url', 'Google review link (https://g.page/r/…/review)', 'home', '');
		}
		$out['home.offerPhoto'] = self::field('image', 'Bento offer photo', 'home', '');
		$out['home.offerTitle'] = self::field('text', 'Bento offer heading', 'home', '');
		$out['home.clubTitle'] = self::field('text', 'Bento rewards heading', 'home', '');
		$out['menuPage.hubHero'] = self::field('image', 'Menu hub hero image', 'menuPage', '');
		$out['about.storyStyle'] = self::field('choice', 'Story layout', 'about', 'text', array('text', 'split'));
		foreach (array('imgAlt', 'storyImgAlt', 'peopleImgAlt', 'galleryAlt1', 'galleryAlt2', 'galleryAlt3') as $field) {
			$out['about.' . $field] = self::field('text', 'Photo description', 'about', '');
		}
		foreach (array('storyImg', 'peopleImg', 'galleryImg1', 'galleryImg2', 'galleryImg3') as $field) {
			$out['about.' . $field] = self::field('image', self::label('about.' . $field), 'about', '');
		}
		foreach (array(
			'storyLede' => 'Story subtitle', 'valuesLede' => 'Values subtitle',
			'peopleText' => 'People subtitle', 'peopleBody' => 'People body text',
			'galleryLede' => 'Gallery subtitle', 'visitLede' => 'Visit subtitle',
		) as $field => $label) {
			$out['about.' . $field] = self::field('textarea', $label, 'about', self::dig($def['site'], 'about.' . $field) ?? '');
		}
		$out['about.introCta'] = self::field('text', 'Menu button label (blank to hide)', 'about', self::dig($def['site'], 'about.introCta') ?? '');
		$out['about.peopleCta'] = self::field('text', 'Contact button label (blank to hide)', 'about', self::dig($def['site'], 'about.peopleCta') ?? '');
		foreach (TT_Layouts::ABOUT_SECTIONS as $key => $definition) {
			$out['about.tone.' . $key] = self::field('choice', 'Background', 'about', TT_Layouts::ABOUT_DEFAULT_TONES[$key] ?? 'surface', array_keys(TT_Layouts::ABOUT_TONES));
		}
		$b = $def['brand'];
		$out['brand.name'] = self::field('text', 'Business name', 'brand', (string) ($b['name'] ?? ''));
		$out['brand.logo'] = self::field('image', 'Logo', 'brand', $b['logo'] ?? '');
		$out['brand.brand'] = self::field('colour', 'Brand colour', 'brand', (string) ($b['brand'] ?? ''));
		$out['brand.pop'] = self::field('colour', 'Second colour', 'brand', (string) ($b['pop'] ?? ''));
		$out['brand.mood'] = self::field('choice', 'Background mood', 'brand', (string) ($b['mood'] ?? 'light'), array_keys(TT_Brand_Roles::MOODS));
		$out['brand.font'] = self::field('choice', 'Headline font', 'brand', (string) ($b['font'] ?? 'bricolage'), array_keys(TT_Brand_Roles::FONTS));
		$out['brand.button'] = self::field('choice', 'Button shape', 'brand', (string) ($b['button'] ?? 'pill'), array_keys(TT_Brand_Roles::BUTTON_RADIUS));
		foreach (TT_Brand_Roles::OVERRIDABLE as $role) {
			$out['brand.overrides.' . $role] = self::field('colour', 'Colour for ' . trim(str_replace('-', ' ', $role)), 'brand', '');
		}
		foreach (self::SECTIONS as $key => $rule) {
			$out[$key] = self::field('toggle', 'Show ' . self::label(substr($key, 5)), 'show', ($def['show'][$key] ?? self::section_default($def['site'], $rule)));
		}
		foreach (TT_Layouts::FIELDS as $path => list($label, $options)) {
			$default = TT_Layouts::choice($path, self::dig($def['site'], $path));
			$out[$path] = self::field('choice', $label, 'layouts', $default, $options);
		}
		return $out;
	}

	/** A content-based section needs at least one populated field. */
	public static function section_default(array $site, $rule): bool {
		if ($rule === true) {
			return true;
		}
		foreach ((array) $rule as $path) {
			$value = self::dig($site, $path);
			if (!empty($value)) {
				return true;
			}
		}
		return false;
	}

	/** The schema key for a concrete path: numeric segments become `*`. */
	public static function key_for(string $path): string {
		return (string) preg_replace('/(^|\.)\d+(?=\.|$)/', '$1*', $path);
	}

	/** Read a dot path from a nested array. */
	public static function dig(array $data, string $path) {
		$cur = $data;
		foreach (explode('.', $path) as $seg) {
			if (!is_array($cur) || !array_key_exists($seg, $cur)) {
				return null;
			}
			$cur = $cur[$seg];
		}
		return $cur;
	}

	private static function shape(): array {
		if (self::$shape === null) {
			self::$shape = array();
			foreach (TT_Looks::all() as $look) {
				self::walk($look['site'], '', '');
				foreach ((array) ($look['ui'] ?? array()) as $k => $v) {
					self::walk($v, 'ui.' . $k, (string) $k);
				}
			}
		}
		return self::$shape;
	}

	private static function walk($v, string $path, string $key): void {
		if (is_array($v) && $v !== array() && array_keys($v) !== range(0, count($v) - 1)) {
			foreach ($v as $k => $x) {
				self::walk($x, $path === '' ? (string) $k : $path . '.' . $k, (string) $k);
			}
			return;
		}
		if ($v === array()) {
			return; // Empty in this look: another look supplies the shape.
		}
		if (is_array($v)) {
			self::put($path, 'list', $key);
			foreach ($v as $x) {
				self::walk($x, $path . '.*', $key);
			}
			return;
		}
		if (is_bool($v)) {
			$type = 'toggle';
		} elseif (is_int($v) || is_float($v)) {
			$type = 'number';
		} elseif (preg_match(self::IMAGE_KEYS, $key) || (is_string($v) && preg_match(self::IMAGE_EXT, $v))) {
			$type = 'image';
		} else {
			$type = is_string($v) && mb_strlen($v) > 80 ? 'textarea' : 'text';
		}
		self::put($path, $type, $key);
	}

	private static function put(string $path, string $type, string $key): void {
		$prev = self::$shape[$path]['type'] ?? null;
		// A field is a textarea if any look needs one; an image stays an image.
		if ($prev === 'image' || $prev === 'list' || ($prev === 'textarea' && $type === 'text')) {
			return;
		}
		$group = strpos($path, 'ui.') === 0 ? 'ui' : explode('.', $path)[0];
		self::$shape[$path] = self::field($type, self::label($path), $group, null);
	}

	private static function field(string $type, string $label, string $group, $default, ?array $options = null): array {
		$f = array('type' => $type, 'label' => $label, 'group' => $group, 'default' => $default, 'cap' => self::CAP);
		if ($options !== null) {
			$f['options'] = $options;
		}
		return $f;
	}

	private static function label(string $path): string {
		$parts = array_values(array_filter(explode('.', $path), static function ($s) {
			return $s !== '*' && !ctype_digit($s);
		}));
		$last = (string) end($parts);
		$words = strtolower(trim((string) preg_replace('/([a-z])([A-Z0-9])/', '$1 $2', str_replace('_', ' ', $last))));
		return ucfirst($words !== '' ? $words : $path);
	}
}
