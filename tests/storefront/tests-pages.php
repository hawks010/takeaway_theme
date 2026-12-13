<?php
// Task 6: menu, about, contact and journal pages, and routing.

const TT_PAGES = ['home', 'menu', 'about', 'contact', 'journal'];

function tt_unbranded_copy(string $html): string {
	$text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
	return str_replace([
		'Built & Maintained by Inkfire.',
		'Inkfire is a disabled-led digital agency that builds and supports accessible websites.',
	], '', $text);
}

test('Footer layouts share live credits and the newsletter needs an enabled HTTPS signup', function () {
	tt_editor_site();
	foreach (array_keys(TT_Layouts::FOOTERS) as $layout) {
		eq(TT_Store::set('footer.layout', $layout), true);
		$html = TT_Renderer::page('contact');
		check(strpos($html, 'data-footer-layout="' . $layout . '"') !== false, $layout);
		check(strpos($html, 'Built &amp; Maintained by Inkfire.') !== false, 'the credit is in every footer');
		check(strpos($html, '© ' . wp_date('Y')) !== false, 'the year follows the WordPress timezone');
	}
	check(is_wp_error(TT_Store::set('footer.newsletterUrl', 'http://signup.example/list')), 'requires https');
	check(is_wp_error(TT_Store::set('footer.newsletterUrl', 'https://example.com@signup.example/list')), 'refuses credentials');
	eq(TT_Store::set('footer.newsletterUrl', 'https://signup.example/list'), true);
	check(strpos(TT_Renderer::page('contact'), 'href="https://signup.example/list"') !== false, 'signup links to the saved page');
	eq(TT_Store::set('show.footer.newsletter', false), true);
	check(strpos(TT_Renderer::page('contact'), 'sfoot__newsletter') === false, 'owners can hide the add-on');
	$GLOBALS['wp_is'] = ['vars' => ['tt_view' => 'footer-layouts']];
	tt_host('client.example', 'client.example');
	check(TT_Routes::view() !== 'footer-layouts', 'client sites exclude the preview route');
	tt_host('takeaway.inkfire.dev', 'takeaway.inkfire.dev');
	eq(TT_Routes::view(), 'footer-layouts');
});

test('Footer offers embed only the configured public Sender form and previews never load its SDK', function () {
	tt_editor_site();
	eq(TT_Store::set('show.footer.newsletter', true), true);
	check(is_wp_error(TT_Store::set('footer.senderAccount', 'sender("other")')), 'requires a public ID');
	eq(TT_Store::set('footer.senderAccount', 'demoAccount7'), true);
	check(strpos(TT_Renderer::page('contact'), 'sfoot__newsletter') === false, 'a missing form ID keeps the signup off');
	eq(TT_Store::set('footer.senderForm', 'DealsForm3'), true);
	$contact = TT_Renderer::page('contact');
	check(strpos($contact, 'data-sender-form-id="DealsForm3"') !== false, 'configured Sender slot');
	check(strpos($contact, 'data-offers-account="demoAccount7"') !== false, 'configured account');
	check(strpos(TT_Renderer::page('woo'), 'data-offers-account=') === false, 'Woo pages do not embed the provider');
	tt_preview(true);
	$draft = TT_Renderer::page('contact');
	check(strpos($draft, 'data-offers-preview') !== false, 'editor can preview the form');
	check(strpos($draft, 'data-offers-account=') === false, 'preview uses local fields');
	tt_preview(false);
	$gallery = TT_Renderer::page('footer-layouts');
	check(strpos($gallery, 'data-offers-preview') !== false, 'gallery has a local form');
	check(strpos($gallery, 'data-sender-form-id=') === false, 'gallery never sends details to a provider');
});

test('The optional footer callout reuses the homepage banner once', function () {
	tt_editor_site();
	$home = TT_Renderer::page('home');
	eq(substr_count($home, 'class="cta"'), 1);
	check(strpos(TT_Renderer::page('contact'), 'class="cta"') === false, 'the footer banner is off by default');
	eq(TT_Store::set('show.footer.orderCta', true), true);
	eq(substr_count(TT_Renderer::page('home'), 'class="cta"'), 1);
	$contact = TT_Renderer::page('contact');
	check(strpos($contact, '</section><footer') > strpos($contact, 'class="cta"'), 'the banner sits just above the footer');
	check(strpos(TT_Renderer::page('woo'), 'class="cta"') === false, 'checkout and account use the normal footer');
});

test('About sections can be toggled, styled and reordered through shared drafts', function () {
	tt_editor_site();
	$published = TT_Renderer::page('about');
	eq(tt_status(tt_api('order', ['page' => 'about', 'keys' => ['visit', 'story', 'unknown']])), 200);
	eq(tt_api('state')->data['aboutOrder'][0], 'visit');
	eq(tt_status(tt_api('field', ['path' => 'show.about.people', 'value' => true])), 200);
	eq(tt_status(tt_api('field', ['path' => 'about.peopleText', 'value' => 'Meet the weekday kitchen team.'])), 200);
	eq(tt_status(tt_api('field', ['path' => 'about.tone.people', 'value' => 'ink'])), 200);
	eq(tt_status(tt_api('field', ['path' => 'about.values', 'value' => [['Cooked to order', 'Prepared when you order.']]])), 200);
	eq(TT_Renderer::page('about'), $published);
	tt_preview(true);
	$draft = TT_Renderer::page('about');
	check(strpos($draft, 'data-about-section="intro"') < strpos($draft, 'data-about-section="visit"'), 'the introduction stays first');
	check(strpos($draft, 'data-about-section="visit"') < strpos($draft, 'data-about-section="story"'), 'saved relative order');
	check(strpos($draft, 'data-about-section="people" data-tone="ink"') !== false, 'the section has its selected appearance');
	check(strpos($draft, 'Meet the weekday kitchen team.') !== false && strpos($draft, 'Prepared when you order.') !== false, 'edited content appears in preview');
	tt_preview(false);
	eq(tt_status(tt_api('publish')), 200);
	check(strpos(TT_Renderer::page('about'), 'Meet the weekday kitchen team.') !== false, 'published content is live');
});

test('The dev About foundation populates every section and shares content across three editable heroes', function () {
	tt_editor_site('');
	tt_host('takeaway.inkfire.dev', 'takeaway.inkfire.dev');
	update_option('tt_master_preview_look', 'foundation');
	$original = TT_Renderer::page('about');
	foreach (array_keys(TT_Layouts::ABOUT_SECTIONS) as $section) {
		check(strpos($original, 'data-about-section="' . $section . '"') !== false, $section . ' is visible');
	}
	check(strpos($original, 'Lorem ipsum dolor sit amet') !== false, 'foundation preview copy');
	check(strpos($original, 'about-band--banner') !== false, 'the foundation showcases the photo banner');
	check(strpos($original, 'Browse the menu') !== false && strpos($original, 'Contact the kitchen') !== false, 'working menu and contact calls to action');
	check(!isset(tt_classes(TT_Renderer::page('home'))['hist']), 'sample timeline stays off Home');
	$show = array_column(tt_api('state')->data['show'], 'on', 'key');
	check($show['show.about.gallery'], 'the picker respects the preset even when a gallery has only placeholders');
	foreach (array_keys(TT_Layouts::ABOUT_HEROES) as $style) {
		eq(tt_status(tt_api('field', ['path' => 'about.introStyle', 'value' => $style])), 200);
		tt_preview(true);
		$hero = explode('</section>', TT_Renderer::page('about'))[0];
		check(strpos($hero, 'about-band--' . $style) !== false, 'selected hero style');
		eq(strpos($hero, 'about-page__photo') !== false, $style !== 'centred');
		check(strpos($hero, 'Lorem ipsum dolor sit amet') !== false, 'the same hero copy follows the selection');
		tt_preview(false);
	}
	check(strpos(TT_Renderer::page('about'), 'about-band--banner') !== false, 'draft layout does not change the public hero');
	eq(tt_status(tt_api('field', ['path' => 'show.about.gallery', 'value' => false])), 200);
	tt_preview(true);
	check(strpos(TT_Renderer::page('about'), 'data-about-section="gallery"') === false, 'owner can override the foundation default');
	tt_preview(false);
	check(!isset(TT_Looks::all()['foundation']), 'foundation copy is unavailable to the client setup catalogue');
});

test('A new photo can activate a gallery, and the section picker follows draft content', function () {
	tt_editor_site();
	$show = array_column(tt_api('state')->data['show'], 'on', 'key');
	eq($show['show.about.gallery'], false);
	$GLOBALS['images'] = [501];
	eq(tt_status(tt_api('field', ['path' => 'about.galleryImg3', 'value' => 501])), 200);
	$show = array_column(tt_api('state')->data['show'], 'on', 'key');
	eq($show['show.about.gallery'], true);
	eq(TT_Store::shown('show.about.gallery'), false);
	tt_preview(true);
	eq(TT_Store::shown('show.about.gallery'), true);
	tt_preview(false);
});

test('Contact uses shared locations and has a form under the map or in the direct contact layout', function () {
	tt_editor_site();
	eq(TT_Store::set('footer.locations', 'North Kitchen | 1 High Street | https://maps.example/north'), true);
	eq(TT_Store::set('footer.layout', 'locations'), true);
	foreach (['details-and-map', 'direct-contact'] as $layout) {
		eq(TT_Store::set('contact.layout', $layout), true);
		$page = TT_Renderer::page('contact');
		check(strpos($page, 'class="contact-page__shop-list"') !== false, 'shop directory');
		check(strpos($page, 'https://maps.example/north') !== false, 'shared directions');
		eq(substr_count($page, 'id="contact-form"'), 1, 'one contact form per page');
	}
	eq(TT_Store::set('show.contact.form', false), true);
	$page = TT_Renderer::page('contact');
	check(strpos($page, 'id="contact-form"') === false && strpos($page, 'href="#contact-form"') === false, 'no links to a disabled form');
	check(strpos(TT_Renderer::page('about'), 'North Kitchen') !== false, 'the locations footer uses the same branch data');
});

test('Marketing layout choices are validated and leave the ordering layout shared', function () {
	tt_seed_menu('burger');
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look('burger');
	$menu = TT_Renderer::page('menu');
	check(TT_Store::set('home.heroStyle', 'photo') === true);
	check(TT_Store::set('home.composition', 'story-led') === true);
	check(TT_Store::set('about.layout', 'short-story') === true);
	check(TT_Store::set('contact.layout', 'details-and-map') === true);
	check(is_wp_error(TT_Store::set('contact.layout', 'unknown')));
	$home = TT_Renderer::page('home');
	check(isset(tt_classes($home)['hhp']), 'selected photo hero');
	check(strpos($home, 'data-tt-section="story"') < strpos($home, 'data-tt-section="taster"'), 'story comes first');
	check(!isset(tt_classes(TT_Renderer::page('about'))['about-band--values']), 'short story skips the values block');
	check(isset(tt_classes(TT_Renderer::page('contact'))['contact__form']), 'the map layout also has a contact form');
	eq(TT_Store::set('show.contact.form', false), true);
	check(!isset(tt_classes(TT_Renderer::page('contact'))['contact__form']), 'the owner can hide the form');
	eq(TT_Renderer::page('menu'), $menu, 'shared ordering page is unaffected');
});

test('The header mode is shared and the catalogue invites guests to register', function () {
	tt_seed_menu('burger');
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look('burger');
	eq(TT_Store::set('header.sticky', 'on-scroll-up'), true);
	foreach (['home', 'menu-landing', 'browse', 'woo'] as $page) {
		check(strpos(TT_Renderer::page($page), '<header class="site-header" id="nav" data-sticky="on-scroll-up">') !== false, "$page has the shared header mode");
	}
	$GLOBALS['options']['woocommerce_enable_myaccount_registration'] = 'yes';
	$browse = TT_Renderer::page('browse');
	check(strpos($browse, 'class="mside__guest"') !== false && strpos($browse, 'Sign in or register') !== false);
	$GLOBALS['logged_in'] = true;
	check(strpos(TT_Renderer::page('browse'), 'class="mside__guest"') === false, 'account holders do not see the prompt');
});

/** Render a page for a look with every editable string set to Ʃ and products named Ʃ. */
function tt_sigma_page(string $key, string $view): string {
	tt_test_reset();
	tt_seed_menu($key, 'Ʃ');
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look($key);
	$look = TT_Looks::get($key);
	$paths = [];
	tt_all_paths($look['site'], '', $paths);
	foreach ($paths as $p) {
		$f = TT_Schema::fields($key)[TT_Schema::key_for($p)] ?? null;
		if ($f && in_array($f['type'], ['text', 'textarea'], true)) check(TT_Store::set($p, 'Ʃ') === true, "set $p");
	}
	foreach (array_keys($look['ui']) as $k) check(TT_Store::set('ui.' . $k, 'Ʃ') === true, "set ui.$k");
	TT_Store::set('brand.name', 'Ʃ');
	$GLOBALS['caps']['edit_theme_options'] = false;
	return TT_Renderer::page($view);
}

test('Menu groups items by category in order', function () {
	tt_seed_menu('burger');
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look('burger');
	$html = TT_Renderer::page('menu');
	check($html !== '', 'menu renders');
	preg_match_all('/<section class="menu__sec" id="cat-([\w-]+)"/', $html, $m);
	$expected = array_column(TT_Menu_Source::cats(), 0);
	eq($m[1], $expected, 'category order');
	$look = TT_Looks::get('burger');
	foreach ($expected as $i => $cat) {
		$start = strpos($html, 'id="cat-' . $cat . '"');
		$end = isset($expected[$i + 1]) ? strpos($html, 'id="cat-' . $expected[$i + 1] . '"') : strpos($html, 'class="mside"');
		$chunk = substr($html, $start, $end - $start);
		foreach ($look['menu']['items'] as $it) {
			if ($it['cat'] === $cat) check(strpos($chunk, '>' . esc_html($it['name']) . '<') !== false, "{$it['name']} under $cat");
		}
	}
	// A sold-out dish stays listed but cannot be added.
	$GLOBALS['products'][1]->data['stock_status'] = 'outofstock';
	TT_Menu_Source::flush();
	check(strpos(TT_Renderer::page('menu'), 'item is-sold') !== false, 'sold-out dish marked');
});

test('No href="#/" anywhere', function () {
	foreach (['burger', 'curry', 'neon', 'van'] as $key) {
		tt_seed_menu($key);
		$GLOBALS['caps']['manage_options'] = true;
		TT_Store::apply_look($key);
		foreach (TT_PAGES as $view) {
			$html = TT_Renderer::page($view);
			check($html !== '', "$key $view renders");
			check(!preg_match('/href="#\//', $html), "$key $view has a hash route");
		}
		$post = TT_Looks::get($key)['site']['posts'][0]['slug'] ?? '';
		if ($post !== '') check(!preg_match('/href="#\//', TT_Renderer::page('journal', ['slug' => $post])), "$key post has a hash route");
	}
});

test('No hard-coded copy on menu, about, contact', function () {
	foreach (['burger', 'curry', 'neon', 'van'] as $key) {
		foreach (['menu', 'about', 'contact', 'journal'] as $view) {
			$html = tt_sigma_page($key, $view);
			check($html !== '', "$key $view renders");
			$html = preg_replace('#<(script|style|svg|template)\b.*?</\1>#s', '', $html);
			$text = tt_unbranded_copy($html);
			$left = preg_replace('/[Ʃ0-9£.:–,\s✦↗·+“”()\/]+/u', '', $text);
			eq($left, '', "$key $view: hard-coded copy left: " . mb_substr($left, 0, 300));
		}
	}
});

test('Show toggles work on every page', function () {
	$markers = [
		'show.menu.popular' => ['menu', 'shelf'], 'show.menu.search' => ['menu', 'search'], 'show.menu.allergens' => ['menu', 'mnote'],
		'show.about.story' => ['about', 'about-band--story'], 'show.about.history' => ['about', 'about-band--history'], 'show.about.values' => ['about', 'about-band--values'],
		'show.about.quote' => ['about', 'about-band--quote'], 'show.about.visit' => ['about', 'about-band--visit'],
		'show.about.people' => ['about', 'about-band--people'], 'show.about.gallery' => ['about', 'about-band--gallery'],
		'show.contact.form' => ['contact', 'contact__form'], 'show.contact.cards' => ['contact', 'ccard'], 'show.contact.locations' => ['contact', 'contact-page__shops'], 'show.contact.faq' => ['contact', 'faq'],
	];
	foreach (array_keys(TT_Schema::SECTIONS) as $key) {
		if (!preg_match('/^show\.(menu|about|contact)\./', $key)) continue;
		check(isset($markers[$key]), "no marker for $key");
		[$view, $cls] = $markers[$key];
		tt_seed_menu('burger');
		$GLOBALS['caps']['manage_options'] = true;
		TT_Store::apply_look('burger');
		if ($key === 'show.contact.locations') TT_Store::set('footer.locations', 'North Kitchen | 1 High Street');
		TT_Store::set($key, true);
		check(isset(tt_classes(TT_Renderer::page($view))[$cls]), "$key on: .$cls missing");
		TT_Store::set($key, false);
		check(!isset(tt_classes(TT_Renderer::page($view))[$cls]), "$key off: .$cls still there");
		delete_option(TT_Store::OPTION); TT_Store::flush();
	}
	// Journal switched off shows the empty state, not posts.
	tt_seed_menu('burger');
	TT_Store::apply_look('burger');
	TT_Store::set('show.home.blog', false);
	check(!isset(tt_classes(TT_Renderer::page('journal'))['posts']), 'journal off hides posts');
});

test('Routes do nothing without a look', function () {
	$GLOBALS['wp_is'] = ['page' => 'menu'];
	eq(TT_Routes::view(), 'menu', 'menu page maps to menu view');
	ob_start();
	$done = TT_Routes::maybe_render('menu');
	$out = ob_get_clean();
	eq($done, false, 'no look, nothing rendered');
	eq($out, '', 'no output');
	foreach (['about' => 'about', 'contact' => 'contact', 'journal' => 'journal', 'privacy-policy' => ''] as $slug => $view) {
		$GLOBALS['wp_is'] = ['page' => $slug];
		eq(TT_Routes::view(), $view, "page $slug");
	}
	$GLOBALS['wp_is'] = ['home' => true];
	eq(TT_Routes::view(), 'journal', 'posts page is the journal');
	$GLOBALS['wp_is'] = ['vars' => ['tt_view' => 'journal', 'tt_post' => 'why-we-smash']];
	eq(TT_Routes::view(), 'journal', 'journal rewrite');
	$GLOBALS['wp_is'] = [];
	tt_seed_menu('burger');
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look('burger');
	ob_start();
	$done = TT_Routes::maybe_render('menu');
	$out = ob_get_clean();
	eq($done, true, 'with a look it renders');
	check(strpos($out, '<!doctype html>') === 0, 'full document');
	check(strpos($out, 'menu-landing-hero') !== false, 'menu landing markup');
	check(strpos($out, 'data-preset="burger"') !== false, 'body attrs');
	ob_start();
	eq(TT_Routes::maybe_render('browse'), true);
	$browse = ob_get_clean();
	check(strpos($browse, 'class="menu__sec"') !== false, 'Browse contains the full catalogue');
});

test('The master preview links to the branded catalogue and renders its allergen filters', function () {
	tt_host('takeaway.inkfire.dev', 'takeaway.inkfire.dev');
	$GLOBALS['caps']['manage_options'] = true;
	$_GET = ['tt_look' => 'pizza'];
	check(TT_Store::reviewing_recipe(), 'admin is reviewing the Firebrick recipe');
	$landing = TT_Renderer::page('menu-landing');
	check(strpos($landing, 'tt_look=pizza') !== false, 'landing links carry the preview preset');
	check(strpos($landing, '?p=0') === false, 'preview dishes link to the catalogue');
	$browse = TT_Renderer::page('browse');
	check(strpos($browse, 'class="menu__sec"') !== false, 'preview renders the catalogue');
	check(strpos($browse, 'data-allergens="cereals-gluten') !== false, 'preview dishes have normalised allergen IDs');
});
