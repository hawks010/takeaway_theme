<?php
// Phase 3: the drafts engine carries external sections (the storefront look edits).

/** A fake external section backed by a plain option, cleaned by its owner. */
function p3_register_external(): void {
    $GLOBALS['filters']['ttos_content_external_sections'][] = function ($sections) {
        $sections['storefront'] = array(
            'label' => 'Storefront',
            'read' => fn() => (array) ($GLOBALS['options']['p3_live'] ?? array('site' => array())),
            'write' => function (array $v) { $GLOBALS['options']['p3_live'] = $v; $GLOBALS['p3_writes'] = ($GLOBALS['p3_writes'] ?? 0) + 1; },
            'sanitize' => function (array $v) {
                if (isset($v['site']['bad'])) return new WP_Error('tt_bad_value', 'That is not a valid value.');
                return array('site' => array_map('sanitize_text_field', (array) ($v['site'] ?? array())));
            },
            'editor_url' => 'https://fixture.invalid/?tt_edit=1',
            'replaces' => array('homepage', 'banner', 'footer'),
        );
        return $sections;
    };
    $GLOBALS['p3_writes'] = 0;
}
function p3_write(array $body) {
    $body += array('section' => 'storefront');
    $body += array('revision' => content_read($body['section'])['revision']);
    return TTOS_Content_Drafts::write(new WP_REST_Request($body));
}

test('External sections share drafts, publish and history', function () {
    p3_register_external();
    $GLOBALS['options']['p3_live'] = array('site' => array('home.title' => 'Old'));
    eq(TTOS_Content_Drafts::save_draft_values('storefront', array('site' => array('home.title' => 'New'))), true);
    eq($GLOBALS['options']['p3_live']['site']['home.title'], 'Old', 'live untouched by a draft');
    $r = content_read('storefront');
    eq($r['external'], true);
    eq($r['editor_url'], 'https://fixture.invalid/?tt_edit=1');
    eq($r['draft']['site']['home.title'], 'New');
    eq(TTOS_Content_Drafts::draft_values('storefront')['site']['home.title'], 'New');
    eq(p2_status(p3_write(array('action' => 'publish'))), 200);
    eq($GLOBALS['options']['p3_live']['site']['home.title'], 'New');
    eq($GLOBALS['p3_writes'], 1, 'written once through the owner');
    eq(TTOS_Content_Drafts::draft_values('storefront'), null);
    eq(count(content_read('storefront')['history']), 1);
});

test('A section replaced by an external one is not offered', function () {
    check(isset(TTOS_Content_Drafts::sections()['homepage']), 'homepage offered without a look');
    p3_register_external();
    $s = TTOS_Content_Drafts::sections();
    check(!isset($s['homepage']) && !isset($s['banner']) && !isset($s['footer']), 'replaced sections hidden');
    check(isset($s['storefront'], $s['business_info'], $s['social_links'], $s['offers']), 'others kept');
    eq(p2_status(TTOS_Content_Drafts::read(new WP_REST_Request(['section' => 'homepage']))), 400);
    eq(array_keys(content_read('storefront')['sections']), array_keys($s));
});

test('External draft values are sanitised by their owner', function () {
    p3_register_external();
    TTOS_Content_Drafts::save_draft_values('storefront', array('site' => array('home.title' => '<b>Hot</b>')));
    eq(TTOS_Content_Drafts::draft_values('storefront')['site']['home.title'], 'Hot');
    $bad = TTOS_Content_Drafts::save_draft_values('storefront', array('site' => array('bad' => 'x')));
    check(is_wp_error($bad), 'owner refusal passes through');
    eq(TTOS_Content_Drafts::draft_values('storefront')['site']['home.title'], 'Hot', 'refused value saved nothing');
    eq(p2_status(p3_write(array('action' => 'save_draft', 'values' => array('site' => array('home.title' => 'x'))))), 400, 'external drafts are not saved through the form route');
});

test('Restore of an external section brings back a draft only', function () {
    p3_register_external();
    $GLOBALS['options']['p3_live'] = array('site' => array('home.title' => 'First'));
    TTOS_Content_Drafts::save_draft_values('storefront', array('site' => array('home.title' => 'Second')));
    TTOS_Content_Drafts::publish('storefront');
    $id = content_read('storefront')['history'][0]['id'];
    eq(p2_status(p3_write(array('action' => 'restore', 'history_id' => $id))), 200);
    eq(TTOS_Content_Drafts::draft_values('storefront')['site']['home.title'], 'First');
    eq($GLOBALS['options']['p3_live']['site']['home.title'], 'Second', 'live unchanged until published');
});

test('Preview overlays only form sections, never external ones', function () {
    p3_register_external();
    TTOS_Content_Drafts::save_draft_values('storefront', array('site' => array('home.title' => 'Draft')));
    $GLOBALS['logged_in'] = true;
    $_GET = ['ttos_preview' => wp_create_nonce('ttos_preview')];
    TTOS_Content_Drafts::maybe_start_preview();
    check(!array_key_exists('storefront', TTOS_Site_Content::get()), 'storefront is not a site content section');
});

test('Content opens on the first section offered when none is named', function () {
    eq(content_read('')['section'], 'homepage', 'form sites open on Homepage');
    p3_register_external();
    $first = content_read('');
    eq($first['section'], 'storefront', 'look sites open on Storefront');
    eq($first['external'], true);
    check($first['editor_url'] !== '', 'external sections link to their editor');
    check(!isset($first['sections']['homepage']), 'replaced sections are not offered');
});
