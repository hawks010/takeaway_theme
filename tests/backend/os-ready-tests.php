<?php
// Phase 1 of the 2026-12-08 "definition of ready" spec: platform floor,
// feature registry, drivers and predicted delivery time.

$ttos_root = dirname(__DIR__, 2);

/* ---------- Platform floor ---------- */
test('Platform check flags PHP below 8.2', function () {
    $f = TTOS_Platform::failures('8.1.29', '7.2', '11.3.1');
    eq(array_keys($f), ['php']);
});
test('Platform check flags WordPress below 7.1 and WooCommerce below 11.3', function () {
    $f = TTOS_Platform::failures('8.2.0', '7.0.9', '11.2.0');
    eq(array_keys($f), ['wordpress', 'woocommerce']);
});
test('Platform check passes on the floor and treats missing WooCommerce as a failure', function () {
    eq(TTOS_Platform::failures('8.2.0', '7.1', '11.3'), []);
    eq(TTOS_Platform::failures('8.5.13', '7.1.5', '11.3.1'), [], 'the dev site after its WooCommerce update');
    eq(array_keys(TTOS_Platform::failures('8.4.1', '7.2.1', null)), ['woocommerce']);
});
test('Plugin and theme headers declare PHP 8.2 and WordPress 7.1', function () use ($ttos_root) {
    $plugin = file_get_contents($ttos_root . '/takeaway-os/takeaway-os.php');
    $theme = file_get_contents($ttos_root . '/takeaway-theme/style.css');
    foreach ([$plugin, $theme] as $h) {
        check(preg_match('/Requires PHP:\s*8\.2\b/', $h) === 1, 'Requires PHP must be 8.2');
        check(preg_match('/Requires at least:\s*7\.1\b/', $h) === 1, 'Requires at least must be 7.1');
    }
    check(preg_match('/WC requires at least:\s*11\.3\b/', $plugin) === 1, 'WC requires at least must be 11.3');
});

/* ---------- Feature registry ---------- */
test('Registry covers every module in the add-on catalogue', function () {
    foreach (array_keys(TTOS_Admin::module_catalog()) as $key) check(TTOS_Feature_Registry::get($key) !== null, "Missing feature $key");
});
test('Every feature declares a status, tier and at least one surface', function () {
    foreach (TTOS_Feature_Registry::definitions() as $key => $f) {
        check(in_array($f['status'], ['ready', 'roadmap'], true), "$key status");
        check(in_array($f['tier'], ['core', 'addon'], true), "$key tier");
        check(!empty($f['surfaces']), "$key has no surfaces");
    }
});
test('Roadmap features stay off even when their switch is on', function () {
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['multi_location' => true]];
    eq(TTOS_Feature_Registry::enabled('multi_location'), false);
});
test('QR table ordering is not offered anywhere (dine-in is out of scope)', function () {
    check(!array_key_exists('qr_ordering', TTOS_Feature_Registry::definitions()), 'qr_ordering still in the registry');
    check(!array_key_exists('qr_ordering', TTOS_Admin::module_catalog()), 'qr_ordering still in the add-on catalogue');
    check(!array_key_exists('qr_ordering', TTOS_Settings::defaults()['modules']), 'qr_ordering still in the default settings');
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['qr_ordering' => true]];
    eq(TTOS_Feature_Registry::enabled('qr_ordering'), false);
});
test('Unknown features are off', function () {
    eq(TTOS_Feature_Registry::enabled('teleport'), false);
});
test('Core features default on and can be switched off', function () {
    foreach (['drivers', 'delivery_eta', 'reviews', 'social'] as $k) eq(TTOS_Feature_Registry::enabled($k), true, "$k should default on");
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['drivers' => false]];
    eq(TTOS_Feature_Registry::enabled('drivers'), false);
});
test('Add-ons default off and follow their switch', function () {
    eq(TTOS_Feature_Registry::enabled('meal_deals'), false);
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['meal_deals' => true]];
    eq(TTOS_Feature_Registry::enabled('meal_deals'), true);
});
test('Integrations are ready and follow the owner switch with no release flag', function () {
    foreach (['sms_updates', 'printer', 'epos_connector', 'kds_pro'] as $k) {
        eq(TTOS_Feature_Registry::get($k)['status'], 'ready', "$k is ready");
        eq(TTOS_Feature_Registry::enabled($k), false, "$k defaults off like every add-on");
    }
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['sms_updates' => true, 'printer' => true, 'epos_connector' => true, 'kds_pro' => true]];
    foreach (['sms_updates', 'printer', 'epos_connector', 'kds_pro'] as $k) eq(TTOS_Feature_Registry::enabled($k), true, "$k switches on");
});
test('No feature is held back in early access', function () {
    foreach (TTOS_Feature_Registry::definitions() as $key => $f) check($f['status'] !== 'early_access', "$key is early access");
});
test('A surface is visible only when every feature owning it is on', function () {
    eq(TTOS_Feature_Registry::surface_visible('nav.meal_deals'), false);
    eq(TTOS_Feature_Registry::surface_visible('driver.eta'), true);
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['drivers' => false]];
    eq(TTOS_Feature_Registry::surface_visible('driver.eta'), false, 'driver.eta needs drivers and delivery_eta');
});
test('Surfaces nobody claims stay visible', function () {
    eq(TTOS_Feature_Registry::surface_visible('home.hero'), true);
});
test('Rewards surfaces need loyalty or stamp cards', function () {
    eq(TTOS_Feature_Registry::surface_visible('account.rewards'), false);
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['stamp_cards' => true]];
    eq(TTOS_Feature_Registry::surface_visible('account.rewards'), true);
});
test('Public feature payload exposes no settings beyond key, label, status and enabled', function () {
    $p = TTOS_Feature_Registry::public_payload();
    check(isset($p['meal_deals']));
    eq(array_keys($p['meal_deals']), ['key', 'label', 'group', 'tier', 'status', 'enabled']);
});
test('No direct module_enabled calls remain outside the registry', function () use ($ttos_root) {
    $hits = [];
    foreach (glob($ttos_root . '/takeaway-os/includes/*.php') as $file) {
        if (in_array(basename($file), ['class-settings.php', 'class-feature-registry.php'], true)) continue;
        if (strpos(file_get_contents($file), 'module_enabled(') !== false) $hits[] = basename($file);
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($ttos_root . '/takeaway-theme')) as $file) {
        if ($file->getExtension() === 'php' && strpos($file->getPathname(), '/vendor/') === false && strpos(file_get_contents($file->getPathname()), 'module_enabled(') !== false) $hits[] = $file->getFilename();
    }
    eq($hits, []);
});
test('Meal deals shortcode leaves no trace when the feature is off', function () {
    eq(TTOS_Features::shortcode_meal_deals(), '');
});
test('Rewards shortcode leaves no trace when loyalty and stamps are off', function () {
    eq(TTOS_Features::shortcode_rewards(), '');
});
test('Account menu shows Rewards only when a rewards feature is on', function () {
    $items = TTOS_WooCommerce::account_menu_items(['dashboard' => 'Dashboard', 'customer-logout' => 'Log out']);
    check(!isset($items['takeaway-rewards']));
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['loyalty' => true]];
    $items = TTOS_WooCommerce::account_menu_items(['dashboard' => 'Dashboard', 'customer-logout' => 'Log out']);
    check(isset($items['takeaway-rewards']));
});
test('Theme primary fallback nav hides links for features that are off', function () {
    eq(array_keys(ttheme_primary_nav_keys()), ['menu', 'contact']);
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['meal_deals' => true, 'loyalty' => true]];
    eq(array_keys(ttheme_primary_nav_keys()), ['menu', 'meal_deals', 'rewards', 'contact']);
});
test('Theme drops registered menu items that point at a disabled feature page', function () {
    $GLOBALS['options']['ttos_page_meal_deals'] = 41;
    $GLOBALS['options']['ttos_page_rewards'] = 42;
    $items = [(object) ['object_id' => 40, 'object' => 'page', 'url' => '/menu/'], (object) ['object_id' => 41, 'object' => 'page', 'url' => '/meal-deals/'], (object) ['object_id' => 42, 'object' => 'page', 'url' => '/rewards/']];
    eq(array_map(fn($i) => $i->object_id, ttheme_filter_feature_menu_items($items)), [40]);
});
test('Theme hides feature surfaces when the plugin is missing', function () {
    eq(ttheme_surface_visible('nav.meal_deals', false), false);
});

/* ---------- Drivers ---------- */
function driver_fixture_order($id, $stage, $driver = 0, $method = 'delivery') {
    $o = new FixtureOrder($id, 'customer' . $id . '@example.test', '24.50', 'processing');
    $o->data['_ttos_kitchen_status'] = $stage;
    $o->data['_ttos_fulfilment_method'] = $method;
    if ($driver) $o->data['_ttos_driver_id'] = $driver;
    $GLOBALS['orders'][] = $o;
    return $o;
}
function as_driver($id) {
    $GLOBALS['user_id'] = $id;
    $GLOBALS['users'][$id] = (object) ['ID' => $id, 'user_email' => "driver$id@example.test", 'roles' => ['ttos_driver'], 'display_name' => "Driver $id"];
    $GLOBALS['caps'] = ['ttos_driver_deliveries' => true, 'ttos_update_orders' => false];
}
test('A driver lists only deliveries assigned to them', function () {
    driver_fixture_order(1, 'ttos-ready', 30); driver_fixture_order(2, 'ttos-ready', 31); driver_fixture_order(3, 'ttos-out', 30);
    as_driver(30);
    // Already out for delivery comes before ready for collection.
    eq(array_column(TTOS_Drivers::orders_for(30), 'id'), [3, 1]);
});
test('Driver card carries only what the run needs', function () {
    driver_fixture_order(1, 'ttos-ready', 30);
    as_driver(30);
    $card = TTOS_Drivers::orders_for(30)[0];
    foreach (['email', 'customer_id', 'history', 'billing_email'] as $k) check(!array_key_exists($k, $card), "card leaks $k");
    foreach (['id', 'stage', 'first_name', 'phone', 'address', 'postcode', 'notes', 'total', 'paid', 'eta'] as $k) check(array_key_exists($k, $card), "card lacks $k");
});
test('A driver cannot act on another driver\'s delivery', function () {
    driver_fixture_order(2, 'ttos-ready', 31);
    as_driver(30);
    eq(TTOS_Drivers::act(2, 'on_my_way')['code'], 403);
    eq($GLOBALS['orders'][0]->data['_ttos_kitchen_status'], 'ttos-ready');
});
test('On my way moves a ready delivery out without touching payment status', function () {
    $o = driver_fixture_order(1, 'ttos-ready', 30);
    as_driver(30);
    $r = TTOS_Drivers::act(1, 'on_my_way');
    eq($r['ok'], true);
    eq($o->data['_ttos_kitchen_status'], 'ttos-out');
    eq($o->get_status(), 'processing');
    check((int) $o->data['_ttos_departed_ts'] > 0);
});
test('Delivered completes an out-for-delivery order and records the trip', function () {
    $o = driver_fixture_order(1, 'ttos-out', 30);
    $o->data['_ttos_departed_ts'] = time() - 720;
    $o->data['_ttos_eta_district'] = 'BH10';
    as_driver(30);
    eq(TTOS_Drivers::act(1, 'delivered')['ok'], true);
    eq($o->get_status(), 'completed');
    $trips = get_option('ttos_eta_trips', []);
    eq(count($trips['BH10']), 1);
    eq($trips['BH10'][0]['minutes'], 12);
});
test('Repeating a driver action is harmless', function () {
    $o = driver_fixture_order(1, 'ttos-ready', 30);
    as_driver(30);
    TTOS_Drivers::act(1, 'on_my_way');
    eq(TTOS_Drivers::act(1, 'on_my_way')['ok'], true);
    eq($o->data['_ttos_kitchen_status'], 'ttos-out');
});
test('Drivers cannot skip straight to delivered from the kitchen', function () {
    $o = driver_fixture_order(1, 'ttos-prepping', 30);
    as_driver(30);
    eq(TTOS_Drivers::act(1, 'delivered')['ok'], false);
    eq($o->get_status(), 'processing');
});
test('Unknown driver actions are refused', function () {
    driver_fixture_order(1, 'ttos-ready', 30);
    as_driver(30);
    eq(TTOS_Drivers::act(1, 'refund')['code'], 400);
});
test('Driver endpoints refuse when the drivers feature is off', function () {
    driver_fixture_order(1, 'ttos-ready', 30);
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['drivers' => false]];
    as_driver(30);
    eq(TTOS_Drivers::act(1, 'on_my_way')['code'], 404);
    eq(TTOS_Drivers::orders_for(30), []);
});
test('Only order managers can assign, and only to driver users', function () {
    $o = driver_fixture_order(1, 'ttos-ready');
    $GLOBALS['users'][30] = (object) ['ID' => 30, 'user_email' => 'd@example.test', 'roles' => ['ttos_driver'], 'display_name' => 'Dee'];
    $GLOBALS['users'][31] = (object) ['ID' => 31, 'user_email' => 'k@example.test', 'roles' => ['ttos_kitchen'], 'display_name' => 'Kay'];
    $GLOBALS['caps'] = ['ttos_update_orders' => false];
    eq(TTOS_Drivers::assign(1, 30)['code'], 403);
    $GLOBALS['caps'] = ['ttos_update_orders' => true];
    eq(TTOS_Drivers::assign(1, 31)['code'], 400);
    eq(TTOS_Drivers::assign(1, 30)['ok'], true);
    eq((int) $o->data['_ttos_driver_id'], 30);
});
test('Collection orders cannot be given to a driver', function () {
    driver_fixture_order(1, 'ttos-ready', 0, 'collection');
    $GLOBALS['users'][30] = (object) ['ID' => 30, 'user_email' => 'd@example.test', 'roles' => ['ttos_driver'], 'display_name' => 'Dee'];
    $GLOBALS['caps'] = ['ttos_update_orders' => true];
    eq(TTOS_Drivers::assign(1, 30)['code'], 400);
});
test('Driver role can only reach its own deliveries capability', function () {
    $caps = TTOS_Drivers::role_capabilities();
    eq($caps, ['read' => true, 'ttos_driver_deliveries' => true]);
});

/* ---------- Predicted delivery time ---------- */
test('Haversine distance London to Paris is about 344 km', function () {
    $km = TTOS_Delivery_ETA::distance_km(51.5074, -0.1278, 48.8566, 2.3522);
    check(abs($km - 343.6) < 1.5, "got $km");
});
test('Travel minutes use the road factor and vehicle speed', function () {
    eq(TTOS_Delivery_ETA::travel_minutes(5.0, 'car'), 13);
    eq(TTOS_Delivery_ETA::travel_minutes(5.0, 'bike'), 26);
});
test('Postcode district is the outward code', function () {
    eq(TTOS_Delivery_ETA::district('bh10 5df'), 'BH10');
    eq(TTOS_Delivery_ETA::district('SW1A1AA'), 'SW1A');
    eq(TTOS_Delivery_ETA::district('nonsense'), '');
});
test('Arrival window is ten minutes wide and rounded to five', function () {
    $t = strtotime('2026-12-08T19:00:00Z');
    eq(TTOS_Delivery_ETA::window($t, 33), ['from' => strtotime('2026-12-08T19:30:00Z'), 'to' => strtotime('2026-12-08T19:40:00Z')]);
});
test('District history replaces the formula after five recent trips', function () {
    $now = time();
    $GLOBALS['options']['ttos_eta_trips'] = ['BH10' => array_map(fn($m) => ['minutes' => $m, 'ts' => $now - 3600], [10, 11, 12, 30, 9])];
    eq(TTOS_Delivery_ETA::learned_minutes('BH10'), 11);
    $GLOBALS['options']['ttos_eta_trips'] = ['BH10' => array_map(fn($m) => ['minutes' => $m, 'ts' => $now - 3600], [10, 11, 12, 30])];
    eq(TTOS_Delivery_ETA::learned_minutes('BH10'), null);
});
test('Trips older than 60 days are ignored by learning', function () {
    $old = time() - 61 * DAY_IN_SECONDS;
    $GLOBALS['options']['ttos_eta_trips'] = ['BH10' => array_map(fn($m) => ['minutes' => $m, 'ts' => $old], [10, 11, 12, 13, 14])];
    eq(TTOS_Delivery_ETA::learned_minutes('BH10'), null);
});
test('Postcode lookup sends only the postcode and caches the answer', function () {
    $GLOBALS['http_responses'] = ['https://api.postcodes.io/postcodes/BH105DF' => ['status' => 200, 'body' => json_encode(['result' => ['latitude' => 50.75, 'longitude' => -1.9]])]];
    eq(TTOS_Delivery_ETA::geocode('bh10 5df'), ['lat' => 50.75, 'lng' => -1.9]);
    eq(array_keys($GLOBALS['http_requests']), ['https://api.postcodes.io/postcodes/BH105DF']);
    eq($GLOBALS['http_requests']['https://api.postcodes.io/postcodes/BH105DF']['timeout'], 3);
    $GLOBALS['http_requests'] = [];
    TTOS_Delivery_ETA::geocode('BH10 5DF');
    eq($GLOBALS['http_requests'], []);
});
test('Failed postcode lookup falls back to the fixed delivery time', function () {
    $GLOBALS['http_responses'] = [];
    $GLOBALS['options']['ttos_eta_settings'] = ['shop_postcode' => 'BH10 5DF', 'fixed_minutes' => 45];
    $t = strtotime('2026-12-08T19:00:00Z');
    $e = TTOS_Delivery_ETA::estimate('ZZ1 1ZZ', 0, $t);
    eq($e['source'], 'fixed');
    eq($e['window'], TTOS_Delivery_ETA::window($t, 45));
});
test('Estimate adds remaining prep and handover to travel', function () {
    $GLOBALS['options']['ttos_eta_settings'] = ['shop_postcode' => 'BH10 5DF', 'vehicle' => 'car', 'handover_minutes' => 3, 'fixed_minutes' => 45];
    $GLOBALS['transients']['ttos_geo_BH105DF'] = ['lat' => 50.7600, 'lng' => -1.9000];
    $GLOBALS['transients']['ttos_geo_BH11AA'] = ['lat' => 50.7200, 'lng' => -1.8800];
    $t = strtotime('2026-12-08T19:00:00Z');
    $e = TTOS_Delivery_ETA::estimate('BH1 1AA', 10, $t);
    eq($e['source'], 'distance');
    $travel = TTOS_Delivery_ETA::travel_minutes(TTOS_Delivery_ETA::distance_km(50.76, -1.9, 50.72, -1.88), 'car');
    eq($e['minutes'], 10 + 3 + $travel);
});
test('Estimate uses learned district time when available', function () {
    $GLOBALS['options']['ttos_eta_settings'] = ['shop_postcode' => 'BH10 5DF', 'handover_minutes' => 3];
    $GLOBALS['options']['ttos_eta_trips'] = ['BH1' => array_map(fn($m) => ['minutes' => $m, 'ts' => time()], [20, 20, 20, 20, 20])];
    $e = TTOS_Delivery_ETA::estimate('BH1 1AA', 0, strtotime('2026-12-08T19:00:00Z'));
    eq($e['source'], 'learned');
    eq($e['minutes'], 23);
});
test('Estimate after departure counts only travel from the departure time', function () {
    $GLOBALS['options']['ttos_eta_settings'] = ['shop_postcode' => 'BH10 5DF', 'handover_minutes' => 3];
    $GLOBALS['options']['ttos_eta_trips'] = ['BH1' => array_map(fn($m) => ['minutes' => $m, 'ts' => time()], [20, 20, 20, 20, 20])];
    $departed = strtotime('2026-12-08T19:00:00Z');
    $e = TTOS_Delivery_ETA::estimate('BH1 1AA', 0, $departed + 300, $departed);
    eq($e['minutes'], 20);
    eq($e['window'], TTOS_Delivery_ETA::window($departed, 20));
});
test('With the ETA feature off, the estimate is always the fixed time', function () {
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['delivery_eta' => false]];
    $GLOBALS['options']['ttos_eta_settings'] = ['shop_postcode' => 'BH10 5DF', 'fixed_minutes' => 40];
    $GLOBALS['options']['ttos_eta_trips'] = ['BH1' => array_map(fn($m) => ['minutes' => $m, 'ts' => time()], [20, 20, 20, 20, 20])];
    eq(TTOS_Delivery_ETA::estimate('BH1 1AA', 0, time())['source'], 'fixed');
});
test('Tracker shows the arrival window only for live delivery orders with the feature on', function () {
    $GLOBALS['options']['ttos_eta_settings'] = ['fixed_minutes' => 40];
    $o = driver_fixture_order(1, 'ttos-prepping');
    check(strpos(TTOS_Delivery_ETA::tracker_line($o), 'Estimated arrival') === 0);
    $c = driver_fixture_order(2, 'ttos-prepping', 0, 'collection');
    eq(TTOS_Delivery_ETA::tracker_line($c), '');
    $done = driver_fixture_order(3, 'ttos-out'); $done->status = 'completed';
    eq(TTOS_Delivery_ETA::tracker_line($done), '');
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['delivery_eta' => false]];
    eq(TTOS_Delivery_ETA::tracker_line($o), '');
});
test('Tracker leaves scheduled deliveries to their requested time', function () {
    $o = driver_fixture_order(1, 'ttos-accepted');
    $o->data['_ttos_requested_time'] = wp_date('Y-m-d H:i', time() + 3 * HOUR_IN_SECONDS);
    eq(TTOS_Delivery_ETA::tracker_line($o), '');
});

test('Only paid live switches can change and other shop settings survive', function () {
    $GLOBALS['options']['ttos_settings'] = ['business'=>['town'=>'York'],'modules'=>['social'=>false]];
    $data = TTOS_Feature_Registry::addons()->get_data();
    eq(count($data['items']), 15);
    foreach ($data['items'] as $item) {
        foreach ([true,false] as $enabled) {
            $key = $item['key'];
            $result = TTOS_Feature_Registry::switch_addon(new WP_REST_Request([
                'key'=>$key, 'enabled'=>$enabled, 'revision'=>$data['revision'],
            ]));
            if ($key === 'multi_location') {
                check(is_wp_error($result));
                continue;
            }
            check(!is_wp_error($result), $key);
            $data = $result->get_data();
            eq(TTOS_Feature_Registry::enabled($key), $enabled, $key);
            foreach (TTOS_Feature_Registry::get($key)['surfaces'] as $surface) {
                eq(TTOS_Feature_Registry::surface_visible($surface), $enabled, $surface);
            }
            if ($key === 'accounting') eq(TTOS_Accounting::admin_permission(), $enabled);
            if ($key === 'crm_pro') eq(TTOS_Growth_Drafts::permission(), $enabled);
        }
    }
    eq(TTOS_Settings::get('business','town'), 'York');
    eq(TTOS_Feature_Registry::enabled('social'), false);
});
test('Owner sees active extras only and cannot change them', function () {
    $GLOBALS['options']['ttos_settings'] = ['modules'=>['printer'=>true]];
    $GLOBALS['caps']['ttos_modules'] = false;
    $data = TTOS_Feature_Registry::addons()->get_data();
    eq(array_column($data['items'],'key'), ['printer']);
    eq($data['editable'], false);
    eq(TTOS_Manager_Preview::setup_permission(), false);
    check(is_wp_error(TTOS_Feature_Registry::switch_addon(new WP_REST_Request(['key'=>'printer','enabled'=>false,'revision'=>$data['revision']]))));
    eq(TTOS_Feature_Registry::enabled('printer'), true);
    $GLOBALS['caps']['ttos_manage_settings'] = false;
    eq(TTOS_Feature_Registry::can_view_addons(), false);
});
test('Add-on writes reject stale switches, core features and missing dependencies', function () {
    $GLOBALS['options']['ttos_settings'] = ['modules'=>['online_ordering'=>false]];
    $rev = TTOS_Feature_Registry::addons()->get_data()['revision'];
    foreach (['online_ordering','missing','meal_deals'] as $key) {
        check(is_wp_error(TTOS_Feature_Registry::switch_addon(new WP_REST_Request(['key'=>$key,'enabled'=>true,'revision'=>$rev]))));
    }
    $GLOBALS['option_interleave'] = static function () { $GLOBALS['options']['ttos_settings']['modules']['printer'] = true; };
    check(is_wp_error(TTOS_Feature_Registry::switch_addon(new WP_REST_Request(['key'=>'crm_pro','enabled'=>true,'revision'=>$rev]))));
    eq(TTOS_Feature_Registry::enabled('printer'),true);
    eq(TTOS_Feature_Registry::enabled('crm_pro'),false);
});

test('Text updates require shop enablement, a configured provider and order-level opt-in', function () {
    $order = new class {
        public $meta = [];
        function update_meta_data($key, $value) { $this->meta[$key] = $value; }
    };
    $GLOBALS['options']['ttos_settings'] = ['modules'=>['sms_updates'=>true]];
    $_POST['ttos_sms_updates'] = '1';
    TTOS_Features::save_sms_preference($order);
    eq($order->meta['_ttos_sms_updates'], '0');
    $GLOBALS['options']['ttos_feature_settings'] = ['sms'=>['twilio_sid'=>'fixture', 'twilio_token'=>'fixture','twilio_from'=>'fixture']];
    TTOS_Features::save_sms_preference($order);
    eq($order->meta['_ttos_sms_updates'], '1');
    unset($_POST['ttos_sms_updates']);
    TTOS_Features::save_sms_preference($order);
    eq($order->meta['_ttos_sms_updates'], '0');
    $GLOBALS['options']['ttos_settings']['modules']['sms_updates'] = false;
    eq(TTOS_Features::sms_available(), false);
});

test('Disabling marketing gates legacy actions and owner offers independently', function () {
    $GLOBALS['caps']['ttos_modules'] = false;
    $GLOBALS['options']['ttos_settings'] = ['modules'=>['crm_pro'=>false, 'promo_engine'=>false, 'inventory_lite'=>false]];
    eq(TTOS_Admin::campaigns_enabled(), false);
    check(!isset(TTOS_Content_Drafts::sections()['offers']));
    TTOS_Production::inventory_daily_reset(true);
    $GLOBALS['options']['ttos_settings']['modules']['crm_pro'] = true;
    eq(TTOS_Admin::campaigns_enabled(), true);
    check(!isset(TTOS_Content_Drafts::sections()['offers']));
    $GLOBALS['options']['ttos_settings']['modules']['crm_pro'] = false;
    $GLOBALS['options']['ttos_settings']['modules']['promo_engine'] = true;
    eq(TTOS_Admin::campaigns_enabled(), true);
    check(isset(TTOS_Content_Drafts::sections()['offers']));
});

test('Store-local offers reject invalid dates and handle summer time', function () {
    eq(TTOS_Admin::promotion_time('2026-07-10T12:30'), strtotime('2026-07-10 11:30 UTC'));
    eq(TTOS_Admin::promotion_time('2026-02-31T12:30'), 0);
    eq(TTOS_Admin::promotion_time('2026-03-29T01:30'), 0);
});

test('Scheduled coupons enforce the shop switch, time window, pause and first-order history', function () {
    $coupon = new class {
        public $rule = '';
        function get_meta($key) { return $this->rule; }
    };
    $GLOBALS['options']['ttos_settings'] = ['modules'=>['promo_engine'=>false]];
    eq(TTOS_Features::valid_promotion(true, $coupon), true);
    eq(TTOS_Features::valid_promotion(false, $coupon), false);
    $active = ['start'=>time()-30,'end'=>time()+60];
    $coupon->rule = $active;
    eq(TTOS_Features::valid_promotion(true, $coupon), false);
    $GLOBALS['options']['ttos_settings']['modules']['promo_engine'] = true;
    eq(TTOS_Features::valid_promotion(true, $coupon), true);
    foreach ([['start'=>time()+20], ['end'=>time()-10], ['paused'=>true], ['first'=>true]] as $change) {
        $coupon->rule = $change + $active;
        eq(TTOS_Features::valid_promotion(true, $coupon), false);
    }
    $GLOBALS['current_user'] = (object)['ID'=>12,'user_email'=>'customer@example.test'];
    eq(TTOS_Features::valid_promotion(true, $coupon), true);
    $GLOBALS['orders'] = [new FixtureOrder(3, 'customer@example.test')];
    eq(TTOS_Features::valid_promotion(true, $coupon), false);
});

test('Owner zone charges preserve postcode priority and reject partial or stale changes', function () {
    $rules = "Local|MK18|1.50|12|30\nNearby|MK17,OX27|3|18|45";
    $revision = hash('sha256', $rules);
    $prices = [['fee'=>'2.25','min'=>'12','free'=>'30'],['fee'=>'3','min'=>'18','free'=>'45']];
    eq(TTOS_Admin::price_zone_rules($rules,$prices,$revision),str_replace('1.50','2.25',$rules));
    check(is_wp_error(TTOS_Admin::price_zone_rules($rules,$prices,'old')));
    check(is_wp_error(TTOS_Admin::price_zone_rules($rules,[$prices[0]],$revision)));
    foreach (['-1','1.999','MK19|2','',[]] as $value) {
        $prices[0]['fee']=$value;
        check(is_wp_error(TTOS_Admin::price_zone_rules($rules,$prices,$revision)));
    }
});

test('Client CRM ignores classic view and excludes internal tools from owner permissions', function () {
    $GLOBALS['caps'] = ['ttos_access'=>true,'ttos_view_orders'=>true,'ttos_manage_settings'=>true,'manage_options'=>false,'ttos_modules'=>false];
    $_GET['ttos_classic']='1';
    check(TTOS_Manager_Preview::primary());
    unset($_GET['ttos_classic']);
    require_once dirname(__DIR__, 2) . '/takeaway-os/includes/class-admin-shell.php';
    foreach (TTOS_Admin_Shell::primary_items() as $item) {
        if (in_array($item['slug'],['takeaway-os-golive','takeaway-os-setup-health','takeaway-os-production','takeaway-os-client-intake'],true)) eq($item['cap'],'ttos_modules');
    }
});
