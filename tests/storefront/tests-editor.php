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
