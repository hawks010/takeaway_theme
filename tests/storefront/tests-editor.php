<?php
// Phase 3: storefront drafts through the shared Takeaway OS drafts engine.

function tt_editor_site(string $look = 'burger'): void {
	$GLOBALS['options'][TT_Store::OPTION] = ['look' => $look];
	$GLOBALS['filters']['ttos_content_external_sections'][] = ['TT_Store', 'external_section'];
	TT_Store::flush();
}
function tt_preview(bool $on): void {
	$GLOBALS['logged_in'] = true;
	$_GET = $on ? ['ttos_preview' => wp_create_nonce('ttos_preview')] : [];
	TTOS_Content_Drafts::maybe_start_preview();
	TT_Store::flush();
}

test('Draft edits do not change the live storefront until published', function () {
	tt_editor_site();
	eq(TT_Store::set('home.title', 'Smash night', true), true);
	eq(TT_Store::value('home.title'), 'Burgers worth crossing town for.', 'visitors still see the published title');
	eq(TT_Store::draft_parts()['site']['home.title'], 'Smash night');
	eq(TTOS_Content_Drafts::publish('storefront'), true);
	TT_Store::flush();
	eq(TT_Store::value('home.title'), 'Smash night');
	eq(TTOS_Content_Drafts::draft_values('storefront'), null);
});

test('Preview shows the storefront draft', function () {
	tt_editor_site();
	TT_Store::set('home.lede', 'Draft lede', true);
	TT_Store::set('show.home.marquee', false, true);
	tt_preview(true);
	eq(TT_Store::value('home.lede'), 'Draft lede');
	eq(TT_Store::shown('show.home.marquee'), false);
	TTOS_Content_Drafts::stop_preview();
	TT_Store::flush();
	check(TT_Store::value('home.lede') !== 'Draft lede', 'preview ends with the request');
	tt_preview(false);
});

test('Inline business edits land in the Business details draft', function () {
	tt_editor_site();
	eq(TT_Store::set('biz.phone', '01202 555123', true), true);
	eq(TTOS_Content_Drafts::draft_values('business_info')['phone'], '01202 555123', 'same draft the Manager form edits');
	check(TTOS_Content_Drafts::draft_values('storefront') === null, 'no empty storefront draft');
	eq(TT_Store::set('biz.social.instagram', 'https://instagram.com/fixturefryer', true), true);
	eq(TTOS_Content_Drafts::draft_values('social_links')['instagram'], 'https://instagram.com/fixturefryer');
	eq(TT_Store::set('brand.name', 'Fixture Fryer', true), true);
	eq(TTOS_Content_Drafts::draft_values('business_info')['business_name'], 'Fixture Fryer');
	eq((string) (TTOS_Site_Content::get('business_info')['phone'] ?? ''), '', 'live details untouched');
	tt_preview(true);
	eq(TT_Store::value('biz.phone'), '01202 555123', 'preview shows the business draft');
	TTOS_Content_Drafts::stop_preview();
});

test('Hours and map are edited elsewhere', function () {
	tt_editor_site();
	foreach (['biz.hours', 'biz.map.lat'] as $path) {
		$r = TT_Store::set($path, $path === 'biz.hours' ? [] : 50.7, true);
		check(is_wp_error($r) && $r->get_error_code() === 'tt_edit_elsewhere', $path);
	}
});

test('Publish keeps the look and syncs branding', function () {
	tt_editor_site();
	TT_Store::set('brand.brand', '#123456', true);
	TTOS_Content_Drafts::publish('storefront');
	eq($GLOBALS['options'][TT_Store::OPTION]['look'], 'burger');
	eq($GLOBALS['options'][TT_Store::OPTION]['brand']['brand'], '#123456');
	eq(TTOS_Settings::get('branding')['primary'] ?? '', '#123456');
});

test('Storefront drafts are cleaned again before they are saved', function () {
	tt_editor_site();
	$bad = TTOS_Content_Drafts::save_draft_values('storefront', ['site' => ['home.title' => ['not' => 'text']]]);
	check(is_wp_error($bad), 'a list where text belongs is refused');
	$bad = TTOS_Content_Drafts::save_draft_values('storefront', ['site' => ['no.such.path' => 'x']]);
	check(is_wp_error($bad), 'unknown paths are refused');
	eq(TTOS_Content_Drafts::save_draft_values('storefront', ['site' => ['home.title' => '<script>x</script>Hi']]), true);
	check(strpos(TTOS_Content_Drafts::draft_values('storefront')['site']['home.title'], '<') === false, 'tags stripped');
});

test('Storefront replaces the homepage, banner and footer forms only on look sites', function () {
	$GLOBALS['filters']['ttos_content_external_sections'][] = ['TT_Store', 'external_section'];
	check(isset(TTOS_Content_Drafts::sections()['homepage']) && !isset(TTOS_Content_Drafts::sections()['storefront']), 'no look: classic forms');
	tt_editor_site();
	$s = TTOS_Content_Drafts::sections();
	check(isset($s['storefront']) && !isset($s['homepage']) && !isset($s['banner']) && !isset($s['footer']), 'look: storefront section');
});

test('Section order follows the saved order and ignores unknown keys', function () {
	tt_editor_site();
	$default = ['van', 'taster', 'story', 'faq'];
	eq(TT_Store::order('home', $default), $default);
	eq(TT_Store::set('order.home', ['faq', 'nope', 'taster'], true), true);
	eq(TT_Store::draft_parts()['order']['home'], ['faq', 'taster']);
	tt_preview(true);
	eq(TT_Store::order('home', $default), ['faq', 'taster', 'van', 'story']);
	TTOS_Content_Drafts::stop_preview();
});

/* ---------- Editor REST API ---------- */

function tt_api(string $action, array $body = []) {
	if ($action === 'state') return TT_Editor_API::state();
	$body += ['revision' => TT_Editor_API::state()->data['revision']];
	return TT_Editor_API::$action(new WP_REST_Request($body));
}
function tt_status($r) { return is_wp_error($r) ? ($r->get_error_data()['status'] ?? 0) : $r->get_status(); }

test('Editor API refuses people who cannot edit', function () {
	tt_editor_site();
	check(TT_Editor_API::permission() === true, 'managers can edit');
	$GLOBALS['caps'] = ['ttos_manage_settings' => false, 'edit_theme_options' => false];
	check(TT_Editor_API::permission() === false, 'other roles cannot');
	$GLOBALS['caps'] = [];
	$GLOBALS['options'][TT_Store::OPTION] = ['look' => ''];
	TT_Store::flush();
	check(TT_Editor_API::permission() === false, 'no look, no editor');
});

test('Editor API saves to the draft and reports the new revision', function () {
	tt_editor_site();
	$before = tt_api('state')->data;
	eq($before['draft']['has_draft'], false);
	$r = tt_api('field', ['path' => 'home.title', 'value' => 'Late-night smash']);
	eq(tt_status($r), 200);
	check($r->data['revision'] !== $before['revision'], 'revision moves on');
	eq($r->data['draft']['has_draft'], true);
	eq(TT_Store::value('home.title'), 'Burgers worth crossing town for.', 'live unchanged');
	eq($r->get_headers()['Cache-Control'] ?? '', 'private, no-store, max-age=0');
});

test('The master Contact layout can be drafted and published without applying a client preset', function () {
	tt_editor_site('');
	tt_host('takeaway.inkfire.dev', 'takeaway.inkfire.dev');
	update_option('tt_master_preview_look', 'foundation');
	check(TT_Editor_API::permission(), 'the master foundation is editable');
	eq(tt_status(tt_api('field', ['path' => 'contact.layout', 'value' => 'details-first'])), 200);
	eq(TT_Store::value('contact.layout'), 'contact-essentials');
	tt_preview(true);
	eq(TT_Store::value('contact.layout'), 'details-first');
	tt_preview(false);
	eq(tt_status(tt_api('publish')), 200);
	eq(TT_Store::value('contact.layout'), 'details-first');
	eq(TT_Store::published()['look'], '');
	check(is_wp_error(TT_Site_Guard::check()), 'the master remains protected from provisioning');
	$_GET['tt_look'] = 'burger';
	check(!TT_Editor_API::permission(), 'a preview of another preset is read-only');
});

test('Stale revision is refused', function () {
	tt_editor_site();
	$r = TT_Editor_API::field(new WP_REST_Request(['path' => 'home.title', 'value' => 'x', 'revision' => str_repeat('a', 64)]));
	eq(tt_status($r), 409);
	eq(TTOS_Content_Drafts::draft_values('storefront'), null);
});

test('Hostile values are refused and nothing is saved', function () {
	tt_editor_site();
	$GLOBALS['images'] = [501];
	foreach ([
		['home.hero', 'https://evil.example/x.jpg'],
		['home.hero', 777],
		['brand.brand', 'red; background:url(x)'],
		['no.such.path', 'x'],
		['home.reels.60.caption', 'x'],
		['brand.font', 'comic-sans'],
	] as [$path, $value]) {
		eq(tt_status(tt_api('field', ['path' => $path, 'value' => $value])), 400, "$path refused");
	}
	eq(TTOS_Content_Drafts::draft_values('storefront'), null, 'nothing saved');
	eq(tt_status(tt_api('field', ['path' => 'home.hero', 'value' => 501])), 200, 'a real image is fine');
});

test('Owner font list leaves out wide fonts', function () {
	tt_editor_site();
	$keys = array_column(tt_api('state')->data['fonts'], 'key');
	check(!in_array('rubikmono', $keys, true), 'no Rubik Mono One');
	check(in_array('bricolage', $keys, true) && count($keys) > 10, 'the rest are offered');
	eq(tt_status(tt_api('field', ['path' => 'brand.font', 'value' => 'rubikmono'])), 400, 'and cannot be saved');
});

test('Contrast report covers the brand colour pairs', function () {
	tt_editor_site();
	$report = tt_api('state')->data['contrast'];
	check(count($report) >= 4, 'pairs reported');
	foreach ($report as $row) {
		check(isset($row['label'], $row['ratio'], $row['ok']), 'row shape');
		check($row['ratio'] >= 1 && $row['ratio'] <= 21, 'ratio in range');
	}
});

test('Publish, discard and restore go through the shared engine', function () {
	tt_editor_site();
	tt_api('field', ['path' => 'home.title', 'value' => 'Version two']);
	tt_api('field', ['path' => 'biz.phone', 'value' => '01202 555000']);
	eq(tt_status(tt_api('publish')), 200);
	TT_Store::flush();
	eq(TT_Store::value('home.title'), 'Version two');
	eq(TTOS_Site_Content::get('business_info')['phone'], '01202 555000', 'business draft published with it');
	$state = tt_api('state')->data;
	eq(count($state['history']), 1);
	eq(tt_status(tt_api('restore', ['history_id' => $state['history'][0]['id']])), 200);
	eq(TT_Store::draft_parts()['site']['home.title'] ?? null, null, 'restored version had no title edit');
	check(TTOS_Content_Drafts::draft_values('storefront') !== null, 'restore makes a draft');
	tt_api('field', ['path' => 'biz.phone', 'value' => '01202 555999']);
	eq(tt_status(tt_api('discard')), 200);
	eq(TTOS_Content_Drafts::draft_values('storefront'), null);
	eq(TTOS_Content_Drafts::draft_values('business_info'), null, 'discard clears every draft the editor shows');
});

test('Editor routes are registered with the editor permission', function () {
	tt_editor_site();
	TT_Editor_API::routes();
	foreach (['', '/field', '/shop', '/order', '/publish', '/discard', '/restore'] as $r) {
		$route = $GLOBALS['routes']['tt/v1/storefront/editor' . $r] ?? null;
		check($route !== null, "route $r");
		$defs = isset($route['methods']) ? [$route] : $route;
		foreach ($defs as $d) eq($d['permission_callback'], ['TT_Editor_API', 'permission']);
	}
});

/* ---------- Section order, button style, editor markers ---------- */

test('Home renders sections in the saved order', function () {
	tt_seed_menu('burger');
	$html = tt_home('burger');
	check(strpos($html, 'data-tt-section="story"') < strpos($html, 'data-tt-section="location"'), 'default: story before location');
	eq(TT_Store::set('order.home', ['location', 'story']), true);
	$html = TT_Renderer::page('home');
	check(strpos($html, 'data-tt-section="location"') !== false, 'location marked');
	check(strpos($html, 'data-tt-section="location"') < strpos($html, 'data-tt-section="story"'), 'saved order wins');
	check(strpos($html, 'class="hh') < strpos($html, 'data-tt-section="location"'), 'hero stays first');
});

test('Button style sets the radius variable', function () {
	eq(TT_Brand_Roles::vars(['brand' => '#d62300', 'pop' => '#ffc72c'], 'bricolage')['--btn-radius'], '999px', 'pill by default');
	eq(TT_Brand_Roles::vars(['brand' => '#d62300', 'button' => 'rounded'], 'bricolage')['--btn-radius'], '14px');
	eq(TT_Brand_Roles::vars(['brand' => '#d62300', 'button' => 'square'], 'bricolage')['--btn-radius'], '4px');
	eq(TT_Brand_Roles::vars(['brand' => '#d62300', 'button' => 'blob'], 'bricolage')['--btn-radius'], '999px', 'unknown falls back');
	tt_editor_site();
	eq(TT_Store::set('brand.button', 'rounded', true), true);
	check(is_wp_error(TT_Store::set('brand.button', 'blob', true)), 'unknown style refused');
	check(strpos(file_get_contents(TT_STOREFRONT_DIR . '../../assets/css/storefront.css'), 'border-radius: var(--btn-radius, 999px)') !== false, 'buttons read the variable');
});

test('Section markers and edit hooks are only for editors', function () {
	tt_seed_menu('burger');
	$html = tt_home('burger');
	check(strpos($html, 'data-tt-section=') !== false && strpos($html, 'data-edit=') !== false, 'editors get markers');
	$GLOBALS['caps'] = ['manage_options' => false, 'ttos_manage_settings' => false, 'edit_theme_options' => false];
	$GLOBALS['permission'] = false;
	TT_Store::flush();
	$html = TT_Renderer::page('home');
	check(strpos($html, 'data-tt-section=') === false, 'no section markers for customers');
	check(strpos($html, 'data-edit') === false, 'no edit hooks for customers');
	check(strpos($html, 'ph__swap') === false, 'no Replace photo links for customers');
});

test('Edit storefront in the admin bar opens the on-page editor', function () {
	tt_editor_site();
	$url = TT_Editor_API::edit_url(home_url('/'));
	check(strpos($url, 'tt_edit=1') !== false && strpos($url, 'ttos_preview=') !== false, 'edit link is a draft preview in edit mode');
	$bar = new class { public $nodes = []; public function add_node($n) { $this->nodes[$n['id']] = $n; } };
	TT_Storefront_Admin::admin_bar($bar);
	check(strpos($bar->nodes['takeaway-storefront']['href'] ?? '', 'tt_edit=1') !== false, 'admin bar opens the page editor');
});

test('Section tools are named in plain words', function () {
	tt_editor_site();
	$labels = tt_api('state')->data['labels'] ?? [];
	foreach (TT_Schema::HOME_SECTIONS as $key) check(isset($labels[$key]) && $labels[$key] !== '' && $labels[$key] !== $key, "$key has a name");
	eq($labels['taster'], 'Menu taster');
	eq($labels['booking'], 'Table booking');
	eq($labels['newsletter'], 'Newsletter sign-up');
});

test('Built-in look logos survive URL escaping', function () {
	tt_seed_menu('african');
	$html = tt_home('african');
	check(strpos($html, '<img src="" ') === false && strpos($html, '<img src="">') === false, 'no empty image');
	check(preg_match('~class="site-header__brand"[^>]*>\s*<img src="' . preg_quote(TT_LOOKS_URL, '~') . 'img/wordmarks/african\.webp~', $html) === 1, 'the look logo renders');
});

test('Phones get a View bag bar on the home and menu pages', function () {
	tt_seed_menu('burger');
	tt_home('burger');
	$GLOBALS['caps'] = ['manage_options' => false, 'ttos_manage_settings' => false, 'edit_theme_options' => false];
	$GLOBALS['permission'] = false;
	TT_Store::flush();
	foreach (['home', 'menu'] as $view) {
		$html = TT_Renderer::page($view);
		check(preg_match('#<div class="bagbar" id="bagbar" hidden><button type="button" class="bagbar__btn" data-action="open-bag"[^>]*>.*?data-bag-count.*?View bag.*?data-bag-total#s', $html) === 1, "$view has the bag bar");
	}
	check(strpos(TT_Renderer::page('about'), 'id="bagbar"') === false, 'not on the about page');
	check(strpos(file_get_contents(TT_STOREFRONT_DIR . '../../assets/js/storefront.js'), "'#bagbar'") !== false, 'the script shows it once the bag has items');
});

test('No look leaves a {placeholder} in its pages', function () {
	$left = [];
	foreach (array_keys(TT_Looks::all()) as $look) {
		tt_seed_menu($look);
		tt_home($look);
		foreach (['home', 'menu', 'about', 'contact'] as $view) {
			if (preg_match_all('/\{[a-z_]+\}/i', strip_tags(TT_Renderer::page($view)), $m)) $left[] = "$look/$view: " . implode(' ', array_unique($m[0]));
		}
	}
	eq($left, []);
});

test('A bento home keeps the header readable whatever the brand colour', function () {
	tt_seed_menu('neon');
	tt_home('neon');
	eq(TT_Store::set('brand.brand', '#1f3a8a'), true);
	$home = TT_Renderer::body_attrs('home');
	check(in_array('is-site', $home['class'], true), 'still a site page');
	check(!in_array('is-hero', $home['class'], true), 'the bento hero sits on the page background, so the header uses page colours');
	check(in_array('is-hero', TT_Renderer::body_attrs('about')['class'], true), 'other pages keep their coloured hero');
	tt_home('burger');
	check(in_array('is-hero', TT_Renderer::body_attrs('home')['class'], true), 'photo heroes keep hero colours');
});

test('Client editing is limited to copy, photos and branding, including through Manager', function () {
	tt_editor_site();
	$GLOBALS['permission'] = false;
	$GLOBALS['caps'] = [TT_Schema::CAP => true];
	check(TT_Editor_API::permission());
	check(!TT_Schema::can_design());
	foreach (['show', 'order', 'aboutOrder', 'labels', 'history'] as $key) eq(tt_api('state')->data[$key], []);
	foreach (['home.heroStyle', 'about.layout', 'contact.layout', 'footer.senderAccount', 'show.home.faq', 'order.home', 'home.popular', 'brand.overrides.ink'] as $path) {
		eq(tt_status(tt_api('field', ['path' => $path, 'value' => 'test'])), 403, $path);
	}
	foreach (['order', 'restore', 'discard'] as $action) eq(tt_status(tt_api($action)), 403);
	foreach (['home.title' => 'New menu', 'home.lede' => 'Try a new dish', 'brand.pop' => '#183c42', 'home.hero' => ''] as $path => $value) {
		eq(tt_status(tt_api('field', compact('path', 'value'))), 200, $path);
	}
	eq(tt_status(tt_api('publish')), 200);
	eq(TT_Store::value('home.title'), 'New menu');
	$GLOBALS['caps']['ttos_design_storefront'] = true;
	eq(tt_status(tt_api('field', ['path' => 'home.heroStyle', 'value' => 'inn'])), 200);
	$GLOBALS['caps']['ttos_design_storefront'] = false;
	check(tt_api('state')->data['draft']['setup_pending']);
	eq(tt_status(tt_api('publish')), 403);
	foreach (['publish', 'restore', 'discard'] as $action) {
		eq(tt_status(TTOS_Content_Drafts::write(new WP_REST_Request(['section' => 'storefront', 'action' => $action]))), 403);
	}
	check(TT_Store::value('home.heroStyle') !== 'inn');
	$GLOBALS['caps']['ttos_design_storefront'] = true;
	eq(tt_status(tt_api('publish')), 200);
	eq(TT_Store::value('home.heroStyle'), 'inn');
});

test('The owner gets on-page copy and photos without access to the setup library', function () {
	tt_seed_menu('burger');
	tt_editor_site();
	$GLOBALS['permission'] = false;
	$GLOBALS['caps'] = [TT_Schema::CAP => true, 'upload_files' => true];
	$owner = new TT_Renderer();
	check(strpos($owner->T('home.title'), 'data-edit="home.title"') !== false);
	check(strpos($owner->T('home.lede'), 'data-edit="home.lede"') !== false);
	check(strpos($owner->PH('home.hero'), 'data-edit-img="home.hero"') !== false);
	eq($owner->de('home.heroStyle'), '');
	eq($owner->de('home.composition'), '');
	eq($owner->de('about.tone.intro'), '');
	check(strpos($owner->U('replacePhoto'), 'data-edit=') === false);
	$GLOBALS['caps']['ttos_design_storefront'] = true;
	eq(tt_status(tt_api('field', ['path' => 'show.home.faq', 'value' => false])), 200);
	$GLOBALS['caps']['ttos_design_storefront'] = false;
	$manager = TTOS_Content_Drafts::state('storefront');
	eq($manager['editor_only'], true);
	eq($manager['has_draft'], true);
	eq($manager['published'], []);
	eq($manager['draft'], null);
	eq($manager['history'], []);
	check(!empty($manager['editor_url']));
	eq(tt_status(tt_api('field', ['path' => 'home.title', 'value' => 'Conflicting edit'])), 403);
});

test('Edit site downgrades Inkfire tools and exposes Publish for a copy-only draft', function () {
	tt_editor_site('pub');
	check(TT_Schema::can_design());
	$_GET['tt_builder'] = 'client';
	check(!TT_Schema::can_design());
	eq(tt_status(tt_api('field', ['path' => 'home.title', 'value' => 'Sunday lunch'])), 200);
	eq(tt_api('state')->data['draft']['has_draft'], true);
	eq(tt_api('state')->data['history'], []);
	eq(tt_status(tt_api('field', ['path' => 'home.heroStyle', 'value' => 'inn'])), 403);
	eq(tt_status(tt_api('publish')), 200);
	eq(TT_Store::value('home.title'), 'Sunday lunch');
	$_GET['tt_builder'] = 'setup';
	$GLOBALS['permission'] = false;
	$GLOBALS['caps'] = [TT_Schema::CAP => true];
	check(!TT_Schema::can_design());
	eq(tt_status(tt_api('order')), 403);
});

test('Owner shop drawer previews and publishes the shared address and normal hours without changing service rules', function () {
	tt_editor_site('pub');
	$GLOBALS['permission'] = false;
	$GLOBALS['caps'] = [TT_Schema::CAP => true];
	$hours = TTOS_Site_Content::get('opening_times');
	$hours['days']['monday']['note'] = 'Kitchen';
	$hours['days']['friday']['collection_open'] = '17:00';
	TTOS_Site_Content::update_section('opening_times', $hours);
	$change = ['closed' => false, 'open' => '18:00', 'close' => '01:00'];
	$old = tt_api('state')->data['revision'];
	$r = tt_api('shop', ['contact' => ['address_1' => '12 High Street', 'address_2' => 'Shop 2'], 'days' => ['monday' => $change]]);
	eq(tt_status($r), 200);
	eq($r->data['shop']['days']['monday']['open'], '18:00');
	eq(tt_status(tt_api('shop', ['revision' => $old, 'contact' => ['town' => 'New']])), 409);
	eq(TTOS_Site_Content::get('opening_times'), $hours);
	tt_preview(true);
	eq(TT_Store::value('biz.hours')[0][1], '18:00');
	eq(TT_Store::value('biz.street'), '12 High Street, Shop 2');
	tt_preview(false);
	$hours['override'] = 'force_closed';
	TTOS_Site_Content::update_section('opening_times', $hours);
	eq(tt_status(tt_api('publish')), 200);
	$live = TTOS_Site_Content::get('opening_times');
	eq($live['days']['monday']['note'], 'Kitchen');
	eq($live['days']['monday']['close'], '01:00');
	eq($live['days']['friday']['collection_open'], '17:00');
	eq($live['override'], 'force_closed');
	eq(TTOS_Site_Content::get('business_info')['address_2'], 'Shop 2');
});

test('Shop drafts reject unsafe inputs and stale hours before publishing any section', function () {
	tt_editor_site();
	$valid = ['closed' => false, 'open' => '11:00', 'close' => '21:00'];
	$hours = TTOS_Site_Content::get('opening_times');
	$hours['days']['sunday']['delivery_close'] = '20:00';
	TTOS_Site_Content::update_section('opening_times', $hours);
	foreach (['sunday' => $valid, 'monday' => ['close' => '44:55'] + $valid, 'friday' => ['closed' => true], 'tuesday' => ['override' => 'force_open'] + $valid] as $day => $change) {
		eq(tt_status(tt_api('shop', ['days' => [$day => $change], 'contact' => ['town' => 'Here']])), 400, $day);
	}
	eq(tt_status(tt_api('shop', ['contact' => ['email' => 'invalid']])), 400);
	eq(tt_status(tt_api('shop', ['contact' => ['hygiene_rating' => '5']])), 403);
	eq(TTOS_Content_Drafts::draft_values('business_info'), null);
	eq(tt_status(tt_api('shop', ['days' => ['monday' => $valid], 'contact' => ['town' => 'Here']])), 200);
	$hours['days']['saturday']['open'] = '13:00';
	TTOS_Site_Content::update_section('opening_times', $hours);
	eq(tt_status(tt_api('publish')), 400);
	check(tt_api('state')->data['shop']['stale']);
	eq(tt_status(tt_api('shop', ['resetHours' => true])), 200);
	eq(tt_api('state')->data['draft']['sections'], ['business_info']);
	eq(TTOS_Site_Content::get('opening_times'), $hours);
});
