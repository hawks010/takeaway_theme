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
test('Today refuses a stale revision', function () {
    $r = TTOS_Manager_Today::update(new WP_REST_Request(['revision' => str_repeat('a', 64), 'paused' => true]));
    eq(p2_status($r), 409);
    eq(TTOS_Production::is_paused(), false);
});
test('Kitchen staff can pause but cannot change the opening override', function () {
    $GLOBALS['caps'] = ['ttos_update_orders' => true, 'ttos_manage_settings' => false];
    $rev = TTOS_Manager_Today::controls()['revision'];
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
    $GLOBALS['caps'] = ['ttos_update_orders' => true];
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
