<?php
// Phase 2 of the 2026-12-08 "definition of ready" spec: the Manager becomes editable.

function p2_status($r) { return is_wp_error($r) ? ($r->get_error_data()['status'] ?? 0) : ($r instanceof WP_REST_Response ? $r->get_status() : 200); }

/* ---------- Shared lock ---------- */
test('Lock uses the database lock when it is available', function () {
    eq(TTOS_Lock::acquire('order-1'), true);
    TTOS_Lock::release('order-1');
    eq($GLOBALS['options'] ? array_filter(array_keys($GLOBALS['options']), fn($k) => str_starts_with($k, '_ttos_lock_')) : [], []);
});
test('Lock falls back to an option row when the database has no GET_LOCK', function () {
    $GLOBALS['get_lock'] = null;
    eq(TTOS_Lock::acquire('order-2', 0), true);
    eq(TTOS_Lock::acquire('order-2', 0), false, 'a held lock must refuse a second holder');
    TTOS_Lock::release('order-2');
    eq(TTOS_Lock::acquire('order-2', 0), true, 'a released lock can be taken again');
});
test('A stale fallback lock is taken over', function () {
    $GLOBALS['get_lock'] = null;
    eq(TTOS_Lock::acquire('order-3', 0), true);
    $key = TTOS_Lock::option_name('order-3');
    $GLOBALS['options'][$key] = ['expires' => time() - 5];
    eq(TTOS_Lock::acquire('order-3', 0), true);
});
test('A busy database lock refuses without falling back', function () {
    $GLOBALS['get_lock'] = '0';
    eq(TTOS_Lock::acquire('order-4', 0), false);
});

/* ---------- Today controls ---------- */
test('Today exposes a revision, the override and what the user may change', function () {
    $GLOBALS['caps'] = ['ttos_update_orders' => true, 'ttos_manage_settings' => false];
    $c = TTOS_Manager_Today::controls();
    eq($c['override'], 'normal');
    eq($c['can_pause'], true);
    eq($c['can_override'], false);
    check(preg_match('/^[0-9a-f]{64}$/', $c['revision']) === 1, 'revision is a sha256');
});
test('Today pause saves through production settings and returns a new revision', function () {
    $before = TTOS_Manager_Today::controls()['revision'];
    $r = TTOS_Manager_Today::update(new WP_REST_Request(['revision' => $before, 'paused' => true]));
    eq(p2_status($r), 200);
    eq(TTOS_Production::is_paused(), true);
    check($r->get_data()['revision'] !== $before, 'revision changes');
    eq($r->headers['Cache-Control'], 'private, no-store, max-age=0');
});
test('Managers can cap a shared slot and restore unlimited orders without losing lead times', function () {
    $rev = TTOS_Manager_Today::controls()['revision'];
    $lead = TTOS_Operations::get('checkout', 'lead_time_collection');
    foreach ([-1, 1000, 1.5] as $bad) {
        eq(p2_status(TTOS_Manager_Today::update(new WP_REST_Request(['revision' => $rev, 'slot_limit' => $bad]))), 400);
    }
    $r = TTOS_Manager_Today::update(new WP_REST_Request(['revision' => $rev, 'slot_limit' => 4]));
    eq($r->get_data()['slot_limit'], 4);
    eq(p2_status(TTOS_Manager_Today::update(new WP_REST_Request(['revision' => $rev, 'slot_limit' => 0]))), 409);
    $r = TTOS_Manager_Today::update(new WP_REST_Request(['revision' => $r->get_data()['revision'], 'slot_limit' => 0]));
    eq($r->get_data()['slot_limit'], 0);
    eq(TTOS_Operations::get('checkout', 'lead_time_collection'), $lead);
});
test('Today refuses a stale revision', function () {
    $r = TTOS_Manager_Today::update(new WP_REST_Request(['revision' => str_repeat('a', 64), 'paused' => true]));
    eq(p2_status($r), 409);
    eq(TTOS_Production::is_paused(), false);
});
test('Kitchen staff can pause but cannot change the opening override', function () {
    $GLOBALS['caps'] = ['ttos_update_orders' => true, 'ttos_manage_settings' => false];
    $rev = TTOS_Manager_Today::controls()['revision'];
    eq(p2_status(TTOS_Manager_Today::update(new WP_REST_Request(['revision' => $rev, 'slot_limit' => 2]))), 403);
    eq(p2_status(TTOS_Manager_Today::update(new WP_REST_Request(['revision' => $rev, 'override' => 'force_closed']))), 403);
    eq(TTOS_Site_Content::get('opening_times', 'override'), 'normal');
    $GLOBALS['caps'] = ['ttos_update_orders' => false, 'ttos_manage_settings' => true];
    eq(p2_status(TTOS_Manager_Today::update(new WP_REST_Request(['revision' => $rev, 'paused' => true]))), 403);
});
test('Managers can switch to scheduled orders only and back', function () {
    $rev = TTOS_Manager_Today::controls()['revision'];
    $r = TTOS_Manager_Today::update(new WP_REST_Request(['revision' => $rev, 'override' => 'preorder']));
    eq(p2_status($r), 200);
    eq(TTOS_Site_Content::get('opening_times', 'override'), 'preorder');
    eq(TTOS_Site_Content::get('opening_times', 'days')['monday']['open'], '00:00', 'opening hours are kept');
});
test('Today rejects an unknown override and an empty change', function () {
    $rev = TTOS_Manager_Today::controls()['revision'];
    eq(p2_status(TTOS_Manager_Today::update(new WP_REST_Request(['revision' => $rev, 'override' => 'party']))), 400);
    eq(p2_status(TTOS_Manager_Today::update(new WP_REST_Request(['revision' => $rev]))), 400);
});
test('Today write route is registered next to the read route', function () {
    TTOS_Manager_Preview::routes();
    $route = $GLOBALS['routes']['ttos/v1/manager/today'];
    eq(array_column($route, 'methods'), ['GET', 'POST']);
});

/* ---------- Order Desk ---------- */
function desk_order($id, $stage, $method = 'delivery', $status = 'processing') {
    $o = new FixtureOrder($id, "c$id@example.test", '18.00', $status);
    if ($stage !== '') $o->data['_ttos_kitchen_status'] = $stage;
    $o->data['_ttos_fulfilment_method'] = $method;
    $GLOBALS['orders'][] = $o;
    return $o;
}
test('Next statuses come from the one transition table', function () {
    eq(TTOS_Admin::next_statuses(desk_order(1, '')), ['ttos-accepted', 'cancelled']);
    eq(TTOS_Admin::next_statuses(desk_order(2, 'ttos-accepted')), ['ttos-prepping', 'ttos-ready']);
    eq(TTOS_Admin::next_statuses(desk_order(3, 'ttos-ready', 'collection')), ['completed']);
    eq(TTOS_Admin::next_statuses(desk_order(4, 'ttos-ready')), ['ttos-out']);
    eq(TTOS_Admin::next_statuses(desk_order(5, 'ttos-out')), ['completed']);
});
test('Desk rows carry next actions, first name and postcode but never email', function () {
    desk_order(7, 'ttos-accepted');
    $GLOBALS['caps'] = ['ttos_update_orders' => true, 'ttos_manage_settings' => false];
    $row = TTOS_Manager_Orders::listing(new WP_REST_Request(['page' => 1]))->data['orders'][0];
    eq($row['actions'], ['ttos-prepping', 'ttos-ready']);
    eq($row['customer'], 'Sam');
    check(!array_key_exists('email', $row) && !array_key_exists('phone', $row), 'no contact data');
});
test('Viewers without update rights see no actions', function () {
    desk_order(8, 'ttos-accepted');
    $GLOBALS['caps'] = ['ttos_update_orders' => false];
    eq(TTOS_Manager_Orders::listing(new WP_REST_Request(['page' => 1]))->data['orders'][0]['actions'], []);
});
test('Desk filters by view and service', function () {
    desk_order(1, ''); desk_order(2, 'ttos-prepping'); desk_order(3, 'ttos-ready', 'collection'); desk_order(4, 'ttos-out');
    $ids = fn($q) => array_column(TTOS_Manager_Orders::listing(new WP_REST_Request($q + ['page' => 1]))->data['orders'], 'id');
    eq($ids(['view' => 'new']), [1]);
    eq($ids(['view' => 'cooking']), [2]);
    eq($ids(['view' => 'ready']), [4, 3]);
    eq($ids(['service' => 'collection']), [3]);
    eq(TTOS_Manager_Orders::listing(new WP_REST_Request(['page' => 1]))->data['counts'], ['all' => 4, 'new' => 1, 'cooking' => 1, 'ready' => 2]);
});
test('Desk lists drivers only when driver assignment is on', function () {
    $GLOBALS['users'][30] = (object) ['ID' => 30, 'user_email' => 'd@example.test', 'roles' => ['ttos_driver'], 'display_name' => 'Dee'];
    $GLOBALS['caps'] = ['ttos_update_orders' => true];
    desk_order(1, 'ttos-ready');
    eq(TTOS_Manager_Orders::listing(new WP_REST_Request(['page' => 1]))->data['orders'][0]['can_assign'], true);
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['drivers' => false]];
    $data = TTOS_Manager_Orders::listing(new WP_REST_Request(['page' => 1]))->data;
    eq($data['drivers'], []);
    eq($data['orders'][0]['can_assign'], false);
});
test('Desk action moves the order through the shared transition and returns the fresh row', function () {
    $o = desk_order(9, 'ttos-accepted');
    $r = TTOS_Manager_Orders::act(new WP_REST_Request(['id' => 9, 'status' => 'ttos-prepping', 'expected_stage' => 'ttos-accepted', 'prep_minutes' => 12]));
    eq(p2_status($r), 200);
    eq($o->data['_ttos_kitchen_status'], 'ttos-prepping');
    eq($r->data['order']['kitchen_stage'], 'ttos-prepping');
    eq($r->data['order']['actions'], ['ttos-ready']);
});
test('A repeated desk action is a safe no-op and a stale one is a conflict', function () {
    $o = desk_order(10, 'ttos-ready');
    $first = TTOS_Manager_Orders::act(new WP_REST_Request(['id' => 10, 'status' => 'ttos-out', 'expected_stage' => 'ttos-ready']));
    eq(p2_status($first), 200);
    $saves = $o->saved;
    // An offline retry of the same press: the order is already out.
    $retry = TTOS_Manager_Orders::act(new WP_REST_Request(['id' => 10, 'status' => 'ttos-out', 'expected_stage' => 'ttos-ready']));
    eq(p2_status($retry), 200);
    eq($o->saved, $saves, 'retry must not save again');
    $stale = TTOS_Manager_Orders::act(new WP_REST_Request(['id' => 10, 'status' => 'completed', 'expected_stage' => 'ttos-ready']));
    eq(p2_status($stale), 409);
});
test('Desk can give a delivery to a driver', function () {
    $GLOBALS['users'][30] = (object) ['ID' => 30, 'user_email' => 'd@example.test', 'roles' => ['ttos_driver'], 'display_name' => 'Dee'];
    $o = desk_order(11, 'ttos-ready');
    $r = TTOS_Manager_Orders::act(new WP_REST_Request(['id' => 11, 'assign_driver' => true, 'driver_id' => 30]));
    eq(p2_status($r), 200);
    eq($r->data['order']['driver'], ['id' => 30, 'name' => 'Dee']);
});
test('Desk refuses a collection order for a driver and a missing order', function () {
    desk_order(12, 'ttos-ready', 'collection');
    eq(p2_status(TTOS_Manager_Orders::act(new WP_REST_Request(['id' => 12, 'assign_driver' => true, 'driver_id' => 30]))), 400);
    eq(p2_status(TTOS_Manager_Orders::act(new WP_REST_Request(['id' => 99, 'status' => 'ttos-accepted']))), 404);
});
test('Desk action route needs the update capability', function () {
    TTOS_Manager_Preview::routes();
    $route = $GLOBALS['routes']['ttos/v1/manager/orders/(?P<id>\d+)'];
    $GLOBALS['caps'] = ['ttos_update_orders' => false];
    eq(call_user_func($route['permission_callback']), false);
    $GLOBALS['caps'] = ['ttos_update_orders' => true];
    eq(call_user_func($route['permission_callback']), true);
});

/* ---------- Menu editing ---------- */
function menu_product($id, array $data = []) {
    $p = new WC_Product_Simple($id);
    $p->data = array_merge($p->data, ['name' => "Item $id", 'regular_price' => '8.50', 'description' => '', 'menu_order' => 0], $data);
    $GLOBALS['products'][$id] = $p;
    return $p;
}
function menu_save(array $body) {
    $item = TTOS_Manager_Menu::read(new WP_REST_Request(['id' => $body['id']]))->data['item'];
    return TTOS_Manager_Menu::save(new WP_REST_Request($body + ['revision' => $item['revision']]));
}
test('Menu item read carries the full details an owner edits', function () {
    $p = menu_product(5, ['description' => 'Crispy', 'image_id' => 70, 'category_ids' => [3], 'menu_order' => 20]);
    $p->data['meta'] = ['_ttos_allergens' => 'milk,eggs', '_ttos_option_groups' => '[{"name":"Size","type":"single","required":true,"min":1,"max":1,"options":[{"label":"Large","price":"2.00","default":false,"sold_out":false}]}]', '_ttos_spice' => '2'];
    $GLOBALS['images'] = [70];
    $d = TTOS_Manager_Menu::read(new WP_REST_Request(['id' => 5]))->data['item']['details'];
    eq($d['description'], 'Crispy');
    eq($d['category_ids'], [3]);
    eq($d['image'], ['id' => 70, 'url' => 'https://fixture.invalid/img/70.jpg']);
    eq($d['allergens'], ['milk', 'eggs']);
    eq($d['option_groups'][0]['name'], 'Size');
    eq($d['sort_order'], 20);
    eq($d['spice'], '2');
});
test('Menu save updates description, category, image, allergens and option groups', function () {
    $GLOBALS['terms']['product_cat'] = [(object) ['term_id' => 3, 'name' => 'Mains', 'count' => 1], (object) ['term_id' => 4, 'name' => 'Sides', 'count' => 0]];
    $GLOBALS['images'] = [71];
    $p = menu_product(6);
    $r = menu_save(['id' => 6, 'description' => 'Hand-cut', 'category_ids' => [4], 'image_id' => 71,
        'allergens' => ['milk', 'nuts', 'made-up'], 'option_groups' => [['name' => 'Dips', 'type' => 'multiple', 'options' => [['label' => 'Garlic', 'price' => '0.5', 'allergens' => ['eggs','unknown','eggs']]]]],
        'sort_order' => 30, 'spice' => '1', 'badges' => 'New']);
    eq(p2_status($r), 200);
    eq($p->data['description'], 'Hand-cut');
    eq($p->data['category_ids'], [4]);
    eq($p->data['image_id'], 71);
    eq($p->data['menu_order'], 30);
    eq($p->data['meta']['_ttos_allergens'], 'milk,nuts', 'unknown allergen slugs are dropped');
    eq(json_decode($p->data['meta']['_ttos_option_groups'], true)[0]['options'][0]['price'], '0.50');
    eq($r->data['item']['details']['allergens'], ['milk', 'nuts']);
    eq($r->data['item']['details']['option_groups'][0]['options'][0]['allergens'], ['eggs']);
});
test('Menu save rejects an unknown category and a non-image attachment', function () {
    $GLOBALS['terms']['product_cat'] = [(object) ['term_id' => 3, 'name' => 'Mains', 'count' => 1]];
    menu_product(7);
    eq(p2_status(menu_save(['id' => 7, 'category_ids' => [99]])), 400);
    eq(p2_status(menu_save(['id' => 7, 'image_id' => 500])), 400);
});
test('Menu save sets and clears the sale price and keeps it when not sent', function () {
    $p = menu_product(8);
    eq(p2_status(menu_save(['id' => 8, 'sale_price' => '6.00'])), 200);
    eq($p->data['sale_price'], '6.00');
    eq(p2_status(menu_save(['id' => 8, 'name' => 'Renamed'])), 200);
    eq($p->data['sale_price'], '6.00', 'an untouched sale price is kept');
    eq(p2_status(menu_save(['id' => 8, 'sale_price' => ''])), 200);
    eq($p->data['sale_price'], '');
    eq(p2_status(menu_save(['id' => 8, 'sale_price' => '99.00'])), 400, 'sale above the base price');
});
test('Menu save can hide an item and limit how many are left', function () {
    $p = menu_product(9);
    eq(p2_status(menu_save(['id' => 9, 'hidden' => true, 'limited_qty' => '4'])), 200);
    eq($p->data['status'], 'draft');
    eq($p->data['manage_stock'], true);
    eq($p->data['stock_quantity'], 4);
    eq(p2_status(menu_save(['id' => 9, 'hidden' => false, 'limited_qty' => ''])), 200);
    eq($p->data['status'], 'publish');
    eq($p->data['manage_stock'], false);
});
test('Menu details are part of the revision so a stale edit is refused', function () {
    $p = menu_product(10);
    $rev = TTOS_Manager_Menu::read(new WP_REST_Request(['id' => 10]))->data['item']['revision'];
    $p->data['description'] = 'Changed in WooCommerce';
    eq(p2_status(TTOS_Manager_Menu::save(new WP_REST_Request(['id' => 10, 'revision' => $rev, 'description' => 'Mine']))), 409);
});
test('Menu categories and ordering', function () {
    $GLOBALS['terms']['product_cat'] = [(object) ['term_id' => 3, 'name' => 'Mains', 'count' => 2]];
    eq(TTOS_Manager_Menu::categories()->data['categories'], [['id' => 3, 'name' => 'Mains', 'count' => 2]]);
    $a = menu_product(11); $b = menu_product(12);
    $r = TTOS_Manager_Menu::reorder(new WP_REST_Request(['ids' => [12, 11]]));
    eq(p2_status($r), 200);
    eq([$b->data['menu_order'], $a->data['menu_order']], [10, 20]);
    eq(p2_status(TTOS_Manager_Menu::reorder(new WP_REST_Request(['ids' => [12, 404]]))), 400);
});

/* ---------- Content: draft, preview, publish, history ---------- */
function content_read($section = 'homepage') { return TTOS_Content_Drafts::read(new WP_REST_Request(['section' => $section]))->data; }
function content_write(array $body) {
    $body += ['section' => 'homepage'];
    $body += ['revision' => content_read($body['section'])['revision']];
    return TTOS_Content_Drafts::write(new WP_REST_Request($body));
}
test('A content draft does not change the live site', function () {
    $r = content_write(['action' => 'save_draft', 'values' => ['hero_title' => 'Fresh tonight']]);
    eq(p2_status($r), 200);
    eq(TTOS_Site_Content::get('homepage', 'hero_title'), '');
    eq(content_read()['draft']['hero_title'], 'Fresh tonight');
});
test('Draft values are cleaned by the same rules as the settings screen', function () {
    content_write(['action' => 'save_draft', 'values' => ['hero_title' => '<b>Hot</b>', 'show_reviews' => 'yes-please', 'not_a_field' => 'x']]);
    $d = content_read()['draft'];
    eq($d['hero_title'], 'Hot');
    eq($d['show_reviews'], '1');
    check(!array_key_exists('not_a_field', $d), 'unknown keys are dropped');
});
test('Publishing makes the draft live and keeps the old version in history', function () {
    $GLOBALS['options']['ttos_site_content']['homepage'] = ['hero_title' => 'Old'] + TTOS_Site_Content::defaults()['homepage'];
    content_write(['action' => 'save_draft', 'values' => ['hero_title' => 'New']]);
    $r = content_write(['action' => 'publish']);
    eq(p2_status($r), 200);
    eq(TTOS_Site_Content::get('homepage', 'hero_title'), 'New');
    $data = content_read();
    eq($data['draft'], null);
    eq(count($data['history']), 1);
    check(!array_key_exists('values', $data['history'][0]), 'history list stays light');
});
test('Restore loads an old version into the draft without publishing it', function () {
    $GLOBALS['options']['ttos_site_content']['homepage'] = ['hero_title' => 'Old'] + TTOS_Site_Content::defaults()['homepage'];
    content_write(['action' => 'save_draft', 'values' => ['hero_title' => 'New']]);
    content_write(['action' => 'publish']);
    $id = content_read()['history'][0]['id'];
    eq(p2_status(content_write(['action' => 'restore', 'history_id' => $id])), 200);
    eq(content_read()['draft']['hero_title'], 'Old');
    eq(TTOS_Site_Content::get('homepage', 'hero_title'), 'New');
});
test('History keeps the ten newest versions', function () {
    for ($i = 1; $i <= 12; $i++) {
        content_write(['action' => 'save_draft', 'values' => ['hero_title' => "V$i"]]);
        content_write(['action' => 'publish']);
    }
    eq(count(content_read()['history']), 10);
});
test('Content refuses a stale revision, an unknown section and publishing with no draft', function () {
    eq(p2_status(TTOS_Content_Drafts::write(new WP_REST_Request(['section' => 'homepage', 'action' => 'save_draft', 'values' => ['hero_title' => 'x'], 'revision' => str_repeat('b', 64)]))), 409);
    eq(p2_status(TTOS_Content_Drafts::read(new WP_REST_Request(['section' => 'policies']))), 400);
    eq(p2_status(content_write(['action' => 'publish'])), 400);
});
test('Discard throws the draft away', function () {
    content_write(['action' => 'save_draft', 'values' => ['hero_title' => 'Nope']]);
    content_write(['action' => 'discard']);
    eq(content_read()['draft'], null);
});
test('Every content section declares fields that exist in its defaults', function () {
    $defaults = TTOS_Site_Content::defaults();
    foreach (TTOS_Content_Drafts::schema() as $section => $def) {
        check(isset($defaults[$section]), "$section exists");
        foreach ($def['fields'] as $field) check(array_key_exists($field['key'], $defaults[$section]), "$section.{$field['key']} exists");
    }
});
test('Preview shows the draft only to a signed-in manager with a valid link', function () {
    content_write(['action' => 'save_draft', 'values' => ['hero_title' => 'Preview me']]);
    $_GET = ['ttos_preview' => wp_create_nonce('ttos_preview')];
    $GLOBALS['logged_in'] = false;
    TTOS_Content_Drafts::maybe_start_preview();
    eq(TTOS_Site_Content::get('homepage', 'hero_title'), '', 'logged-out visitors see the live site');
    $GLOBALS['logged_in'] = true;
    $_GET = ['ttos_preview' => 'forged'];
    TTOS_Content_Drafts::maybe_start_preview();
    eq(TTOS_Site_Content::get('homepage', 'hero_title'), '', 'a forged link shows the live site');
    $_GET = ['ttos_preview' => wp_create_nonce('ttos_preview')];
    TTOS_Content_Drafts::maybe_start_preview();
    eq(TTOS_Site_Content::get('homepage', 'hero_title'), 'Preview me');
    eq($GLOBALS['nocache'] ?? false, true, 'preview pages are never cached');
    TTOS_Content_Drafts::stop_preview();
    $_GET = [];
});
test('Content routes need website settings access', function () {
    TTOS_Manager_Preview::routes();
    $route = $GLOBALS['routes']['ttos/v1/manager/content'];
    $GLOBALS['caps'] = ['ttos_manage_settings' => false];
    eq(call_user_func($route[0]['permission_callback']), false);
});

/* ---------- Checkout ETA on the order-received page ---------- */
test('Order received page shows the predicted arrival saved at checkout', function () {
    $o = desk_order(40, '');
    $from = strtotime('2026-12-08 18:30:00 UTC'); $o->data['_ttos_eta_checkout'] = ['from' => $from, 'to' => $from + 600, 'source' => 'distance'];
    ob_start(); TTOS_Delivery_ETA::thankyou_line(40); $html = ob_get_clean();
    check(str_contains($html, 'Predicted arrival 18:30–18:40'), $html);
});
test('Order received page shows nothing for collection or when the estimate is switched off', function () {
    $o = desk_order(41, '', 'collection');
    $o->data['_ttos_eta_checkout'] = ['from' => time(), 'to' => time() + 600, 'source' => 'fixed'];
    ob_start(); TTOS_Delivery_ETA::thankyou_line(41); eq(ob_get_clean(), '');
    $d = desk_order(42, '');
    $d->data['_ttos_eta_checkout'] = ['from' => time(), 'to' => time() + 600, 'source' => 'fixed'];
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['delivery_eta' => false]];
    ob_start(); TTOS_Delivery_ETA::thankyou_line(42); eq(ob_get_clean(), '');
});
test('Menu reorder on a later page keeps positions after earlier pages', function () {
    $a = menu_product(21); $b = menu_product(22);
    eq(p2_status(TTOS_Manager_Menu::reorder(new WP_REST_Request(['ids' => [22, 21], 'start' => 25]))), 200);
    eq([$b->data['menu_order'], $a->data['menu_order']], [260, 270]);
});
test('Lock falls back when the database fakes GET_LOCK (SQLite answers 1=1)', function () {
    $GLOBALS['get_lock'] = '1=1';
    eq(TTOS_Lock::acquire('order-5', 0), true);
    eq(TTOS_Lock::acquire('order-5', 0), false, 'the fallback row really holds the lock');
    TTOS_Lock::release('order-5');
});
test('Desk shows postcodes the way people write them', function () {
    eq(TTOS_Manager_Orders::display_postcode('bh13ab'), 'BH1 3AB');
    eq(TTOS_Manager_Orders::display_postcode('SW1A 1AA'), 'SW1A 1AA');
    eq(TTOS_Manager_Orders::display_postcode('BH1'), 'BH1');
});
test('Plugin code never passes an array as the WP_REST_Request method (real WordPress fatals)', function () {
    foreach (glob(dirname(__DIR__, 2) . '/takeaway-os/includes/*.php') as $file) {
        check(!preg_match('/new\s+WP_REST_Request\s*\(\s*(array\s*\(|\[)/', file_get_contents($file)), basename($file));
    }
});

test('Owner board resolves WooCommerce pickup and keeps recent completions read only', function () {
    $GLOBALS['orders'][] = new class(31, 'test@example.test', '12.00', 'processing') extends FixtureOrder {
        function get_shipping_method() { return 'Local pickup'; }
        function get_customer_note() { return 'No onions'; }
    };
    $GLOBALS['orders'][] = new class(32, 'test@example.test', '13.00', 'completed') extends FixtureOrder {
        function get_shipping_method() { return 'Local pickup'; }
        function get_date_completed() { return new DateTimeImmutable('now'); }
    };
    $board = TTOS_Manager_Orders::listing(new WP_REST_Request(['board'=>true,'service'=>'collection']))->data;
    eq($board['counts']['all'], 1);
    eq($board['orders'][0]['method'], 'collection');
    eq($board['orders'][0]['note'], 'No onions');
    eq($board['orders'][0]['payment'], 'Fixture gateway');
    eq(array_column($board['done'],'id'), [32]);
    eq(array_keys($board['done'][0]), ['id','method','total','currency','time']);
    eq(TTOS_Manager_Orders::listing(new WP_REST_Request(['board'=>true,'service'=>'delivery']))->data['done'], []);
});
