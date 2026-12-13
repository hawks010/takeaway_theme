<?php
// Task 3: content schema and the storefront record.

function tt_leaves($v, string $path, array &$out): void {
	if (is_array($v) && $v !== []) {
		foreach ($v as $k => $x) tt_leaves($x, $path === '' ? (string) $k : $path . '.' . $k, $out);
	} elseif (!is_array($v)) {
		$out[] = $path;
	}
}
function tt_field_key(string $path): string { return preg_replace('/(^|\.)\d+(?=\.|$)/', '$1*', $path); }

test('No look means the module is off', function () {
	eq(TT_Store::look(), null);
	eq(TT_Store::site(), []);
	eq(TT_Store::shown('show.home.marquee'), false);
});

test('Admin preview shows a look without saving it', function () {
	$_GET['tt_look'] = 'curry';
	$GLOBALS['caps']['manage_options'] = true;
	eq(TT_Store::look()['key'], 'curry');
	eq(get_option(TT_Store::OPTION, null), null, 'preview must not save');
	TT_Store::flush();
	$GLOBALS['caps']['manage_options'] = false;
	eq(TT_Store::look(), null, 'visitors cannot preview');
	TT_Store::flush();
	$GLOBALS['caps']['manage_options'] = true;
	$_GET['tt_look'] = 'no-such-look';
	eq(TT_Store::look(), null);
});

test('Schema covers every string and image in every look', function () {
	check(count(TT_Looks::all()) === 20, 'expected 20 looks, got ' . count(TT_Looks::all()));
	foreach (TT_Looks::all() as $key => $look) {
		$fields = TT_Schema::fields($key);
		$leaves = [];
		tt_leaves($look['site'], '', $leaves);
		foreach ($look['ui'] ?? [] as $k => $v) $leaves[] = 'ui.' . $k;
		foreach ($leaves as $p) {
			check(isset($fields[tt_field_key($p)]), "$key: no field for $p");
		}
		foreach ($fields as $p => $f) {
			eq($f['cap'], TT_Schema::CAP, "$p cap");
			check(in_array($f['type'], ['text', 'textarea', 'image', 'video', 'list', 'colour', 'choice', 'toggle', 'number', 'url', 'public_id'], true), "$p type {$f['type']}");
		}
		eq($fields['home.hero']['type'], 'image', 'hero is an image');
		eq($fields['home.reels.*.img']['type'], 'image', 'reel img is an image');
		eq($fields['home.reels']['type'], 'list');
		eq($fields['brand.brand']['type'], 'colour');
		eq($fields['brand.font']['type'], 'choice');
		check(in_array('anton', $fields['brand.font']['options'], true), 'font options');
		eq($fields['brand.overrides.--accent']['type'], 'colour');
	}
	eq(TT_Schema::fields('burger')['home.title']['default'], 'Burgers worth crossing town for.');
	eq(TT_Schema::fields('no-such-look'), []);
});

test('Every section has a show toggle', function () {
	$fields = TT_Schema::fields('burger');
	foreach (['home.hero', 'home.sticker', 'home.marquee', 'home.taster', 'home.reels', 'home.reviews', 'home.story', 'home.history', 'home.location', 'home.faq', 'home.cta', 'menu.allergens', 'about.values', 'about.quote', 'contact.form', 'site.socials', 'site.hygiene', 'site.apps', 'site.partners', 'site.map'] as $s) {
		check(isset(TT_Schema::SECTIONS['show.' . $s]), "SECTIONS lacks show.$s");
	}
	foreach (array_keys(TT_Schema::SECTIONS) as $k) {
		check(strpos($k, 'show.') === 0, "$k must start with show.");
		eq($fields[$k]['type'] ?? null, 'toggle', "$k toggle");
	}
	$order = array_map(fn($k) => explode('.', $k)[1], array_keys(TT_Schema::SECTIONS));
	$views = array_values(array_unique($order));
	eq($views, ['home', 'menu', 'about', 'contact', 'features', 'site', 'footer'], 'render order');
});

test('Takeaway OS business details win, and edits write through', function () {
	$GLOBALS['caps']['manage_options'] = true;
	check(TT_Store::apply_look('burger'));
	eq(TT_Store::site()['biz']['street'], '12 High Street', 'look default when Takeaway OS is empty');
	eq(TT_Store::brand()['name'], 'Stack & Sear');
	TTOS_Site_Content::update_section('business_info', array_merge(TTOS_Site_Content::get('business_info'), ['address_1' => '3 Mill Lane', 'phone' => '01908 111 222', 'google_rating' => '4.9', 'business_name' => 'Real Grill']));
	$days = TTOS_Site_Content::get('opening_times');
	$days['days']['monday'] = array_merge($days['days']['monday'], ['open' => '11:00', 'close' => '21:00']);
	TTOS_Site_Content::update_section('opening_times', $days);
	TT_Store::flush();
	$site = TT_Store::site();
	eq($site['biz']['street'], '3 Mill Lane');
	eq($site['biz']['phone'], '01908 111 222');
	eq($site['biz']['google']['rating'], '4.9');
	eq($site['biz']['hours'][0], ['Monday', '11:00', '21:00']);
	eq($site['biz']['town'], 'Buckingham', 'empty Takeaway OS values do not win');
	eq(TT_Store::brand()['name'], 'Real Grill');
	check(TT_Store::set('biz.phone', '01908 999 000') === true);
	eq(TTOS_Site_Content::get('business_info', 'phone'), '01908 999 000', 'write-through');
	eq(TTOS_Site_Content::get('business_info', 'address_1'), '3 Mill Lane', 'other keys kept');
	TT_Store::flush();
	eq(TT_Store::site()['biz']['phone'], '01908 999 000');
	check(TT_Store::set('brand.name', 'Mill Lane Grill') === true);
	eq(TTOS_Site_Content::get('business_info', 'business_name'), 'Mill Lane Grill');
});

test('Owner edits survive switching look and back', function () {
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look('burger');
	check(TT_Store::set('home.title', 'Best in MK18.') === true);
	check(TT_Store::set('home.reels.0.caption', 'New caption') === true);
	check(TT_Store::set('show.home.marquee', false) === true);
	check(TT_Store::set('brand.brand', '#0055aa') === true);
	eq(TT_Store::site()['home']['title'], 'Best in MK18.');
	eq(TT_Store::site()['home']['reels'][0]['caption'], 'New caption');
	eq(TT_Store::site()['home']['reels'][1]['caption'], 'The cheese pull at 0:07 though.', 'siblings kept');
	eq(TT_Store::shown('show.home.marquee'), false);
	eq(TT_Store::shown('show.home.hero'), true);
	TT_Store::apply_look('curry');
	TT_Store::apply_look('burger');
	TT_Store::flush();
	eq(TT_Store::site()['home']['title'], 'Best in MK18.');
	eq(TT_Store::site()['home']['reels'][0]['caption'], 'New caption');
	eq(TT_Store::shown('show.home.marquee'), false);
	eq(TT_Store::brand()['brand'], '#0055aa');
	eq(TTOS_Settings::get('branding', 'primary'), '#0055aa', 'branding written to Takeaway OS');
	eq(TTOS_Settings::get('branding', 'font_heading'), TT_Brand_Roles::FONTS['delicio']['css']);
});

test('Unknown paths, wrong types and missing caps are rejected', function () {
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look('burger');
	check(is_wp_error(TT_Store::set('home.nope', 'x')), 'unknown path');
	check(is_wp_error(TT_Store::set('home.title', ['x'])), 'array into text');
	check(is_wp_error(TT_Store::set('brand.brand', 'red; background:url(x)')), 'bad colour');
	check(is_wp_error(TT_Store::set('brand.font', 'comic-sans')), 'bad choice');
	check(is_wp_error(TT_Store::set('home.hero', 'https://evil.example/x.jpg')), 'off-site image');
	check(is_wp_error(TT_Store::set('show.home.reels', 'yes please')), 'bad toggle');
	check(is_wp_error(TT_Store::set('brand.overrides.--evil', '#000000')), 'unknown override role');
	$GLOBALS['images'] = [42];
	check(TT_Store::set('home.hero', 42) === true, 'attachment id');
	check(is_wp_error(TT_Store::set('home.hero', 43)), 'an id that is not an image');
	check(TT_Store::set('home.hero', 'https://fixture.invalid/uploads/x.jpg') === true, 'on-site url');
	check(TT_Store::set('home.title', '<b>Hi</b> there') === true);
	eq(TT_Store::site()['home']['title'], 'Hi there', 'text is sanitised');
	$GLOBALS['caps']['edit_theme_options'] = false;
	$GLOBALS['caps'][TT_Schema::CAP] = false;
	check(is_wp_error(TT_Store::set('home.title', 'x')), 'missing cap');
});

test('Takeaway settings capability edits content without look or module rights', function () {
	TT_Store::apply_look('burger');
	$GLOBALS['permission'] = false;
	$GLOBALS['caps'][TT_Schema::CAP] = true;
	eq(TT_Store::set('home.title', 'Owner update'), true);
	eq(TT_Store::set('brand.pop', '#183c42'), true);
	eq(TT_Store::set('show.home.faq', 'false'), true);
	eq(TT_Store::value('show.home.faq'), false);
	eq(TT_Store::set('show.home.faq', 'true'), true);
	eq(TT_Store::value('show.home.faq'), true);
	eq(TT_Store::apply_look('chippy'), false);
	check(is_wp_error(TT_Setup::feature('loyalty', true)));
});

test('Only admins can apply a look', function () {
	$GLOBALS['caps']['manage_options'] = false;
	eq(TT_Store::apply_look('burger'), false);
	eq(get_option(TT_Store::OPTION, null), null);
	$GLOBALS['caps']['manage_options'] = true;
	eq(TT_Store::apply_look('no-such-look'), false);
	eq(TT_Store::apply_look('burger'), true);
	eq(TT_Store::look()['key'], 'burger');
});
