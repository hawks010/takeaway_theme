<?php
// Regression: editing one piece of a van's story cannot restore fictional claims.
require_once TT_STOREFRONT_DIR . 'class-core-menu.php';

test('Core van claims stay hidden after a single story edit', function () {
    $look = TT_Looks::get('van');
    $site = $look['site'];
    $site['story']['quote'] = 'Our owner-written quote.';
    $GLOBALS['options'][TT_Store::OPTION] = ['look' => 'van', 'site' => ['story' => $site['story']]];
    $claims = TT_Core_Menu::unconfigured_claims($site, $look);
    eq($claims['story.points'], []);
    eq($claims['story.steps'], []);
    eq($claims['story.by'], '');
    eq($claims['story.cap'], '');
    eq($claims['faq'], []);
    check(!array_key_exists('story.quote', $claims), 'Owner quote must survive');
    eq($claims['about.title'], 'Our food truck');
});

test('Core van partial FAQ and story point edits keep only authored text', function () {
    $look = TT_Looks::get('van');
    $site = $look['site'];
    $site['faq'][0][1] = 'Check the confirmed stop schedule.';
    $site['story']['points'][0][0] = 'Our food truck';
    $site['story']['points'][1][1] = 'Ask us about collection.';
    $GLOBALS['options'][TT_Store::OPTION] = [
        'look' => 'van', 'site' => ['faq' => $site['faq'], 'story.points' => $site['story']['points']]
    ];
    $claims = TT_Core_Menu::unconfigured_claims($site, $look);
    eq($claims['faq'], [0 => [$site['faq'][0][0], 'Check the confirmed stop schedule.']]);
    eq($claims['story.points'], [
        0 => ['Our food truck', ''],
        1 => ['', 'Ask us about collection.'],
    ]);
});

test('Core van explicit rating and flat owner quote stay intact', function () {
    $look = TT_Looks::get('van');
    $site = $look['site'];
    $site['story']['quote'] = 'Owner quote';
    $GLOBALS['options'][TT_Store::OPTION] = ['look'=>'van','site'=>[
        'story.quote' => 'Owner quote', 'biz.google.rating' => $site['biz']['google']['rating'],
    ]];
    $claims = TT_Core_Menu::unconfigured_claims($site, $look);
    check(!array_key_exists('story.quote', $claims));
    check(!array_key_exists('biz.google.rating', $claims));
    eq($claims['story.points'], []);
});
