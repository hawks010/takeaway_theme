<?php
// Task 9: setup commands, the master-site guard and handover.

function tt_host(string $request, string $home): void {
	$_SERVER['HTTP_HOST'] = $request;
	$GLOBALS['options']['home'] = 'https://' . $home;
	$GLOBALS['options']['siteurl'] = 'https://' . $home;
}
/** A copy that is otherwise ready to hand over. */
function tt_ready_site(): void {
	tt_host('client.example', 'client.example');
	$GLOBALS['options']['fluentmail-settings'] = ['connections' => ['abc' => ['provider_settings' => ['provider' => 'smtp']]]];
	$GLOBALS['options']['woocommerce_stripe_settings'] = ['enabled' => 'yes', 'testmode' => 'no', 'publishable_key' => 'pk_live_x', 'secret_key' => 'sk_live_x'];
	$GLOBALS['options']['blog_public'] = '1';
	$GLOBALS['options']['active_plugins'] = ['woocommerce/woocommerce.php', 'takeaway-os/takeaway-os.php'];
	$GLOBALS['options']['ttos_site_content']['business_info'] = ['business_name' => 'Fable Fry', 'phone' => '01234 567890', 'address_1' => '1 High Street', 'postcode' => 'AB1 2CD'];
	foreach (['privacy-policy', 'terms-and-conditions', 'refunds-cancellations', 'allergen-information', 'cookie-policy'] as $i => $slug) $GLOBALS['posts'][] = ['ID' => 500 + $i, 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug];
	TT_Store::flush();
}
function tt_fixes(array $items): array { return array_values(array_filter($items, fn($i) => $i['status'] === 'fix')); }

test('The master design preview is conditional and never selects a client preset', function () {
	update_option('tt_master_preview_look', 'foundation');
	tt_host('takeaway.inkfire.dev', 'takeaway.inkfire.dev');
	$GLOBALS['caps']['manage_options'] = false;
	eq(TT_Store::look()['key'], 'foundation');
	update_user_meta(get_current_user_id(), 'tt_master_preview_look', 'burger');
	eq(TT_Store::look()['key'], 'foundation', 'guests never see an administrator preview');
	$GLOBALS['caps']['manage_options'] = true;
	eq(TT_Store::look()['key'], 'burger', 'the chosen preview persists for the administrator');
	eq(TT_Store::published()['look'], '');
	check(is_wp_error(TT_Site_Guard::check()), 'client provisioning remains locked');
	tt_host('client.example', 'client.example');
	eq(TT_Store::look(), null);
});

test('content import is all or nothing', function () {
	tt_host('client.example', 'client.example');
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look('burger');
	$before = get_option(TT_Store::OPTION);
	$r = TT_Setup::import(['home.title' => 'Hot and fast', 'brand.brand' => 'not-a-colour', 'no.such.path' => 'x']);
	check(is_wp_error($r), 'bad import is an error');
	$msgs = $r->get_error_messages();
	eq(count($msgs), 2, 'every failing path listed: ' . implode(' | ', $msgs));
	check(strpos(implode(' ', $msgs), 'brand.brand') !== false && strpos(implode(' ', $msgs), 'no.such.path') !== false, 'names each path');
	eq(get_option(TT_Store::OPTION), $before, 'nothing saved');
	eq(TT_Store::site()['home']['title'] === 'Hot and fast', false, 'good path not kept');
	eq(TT_Setup::import(['home.title' => 'Hot and fast', 'brand.brand' => '#123456']), 2, 'clean import returns the count');
	eq(TT_Store::site()['home']['title'], 'Hot and fast');
});

test('setup check flags master leftovers', function () {
	tt_ready_site();
	eq(tt_fixes(TT_Setup::check()), [], 'a ready copy has nothing to fix: ' . json_encode(tt_fixes(TT_Setup::check())));
	$GLOBALS['options']['active_plugins'][] = 'takeaway-showroom/takeaway-showroom.php';
	$GLOBALS['posts'][] = ['ID' => 900, 'post_type' => 'tsr_lead', 'post_status' => 'private'];
	$f = tt_fixes(TT_Setup::check());
	eq(array_column($f, 'id'), ['showroom', 'leads']);
	$ids = array_column(TT_Setup::check(), 'id');
	eq($ids, ['showroom', 'orders', 'leads', 'starter', 'siteurl', 'smtp', 'stripe', 'legal', 'business', 'search'], 'every item reported');
	$GLOBALS['options']['woocommerce_stripe_settings']['testmode'] = 'yes';
	$GLOBALS['options']['siteurl'] = 'https://takeaway.inkfire.dev';
	$GLOBALS['options']['blog_public'] = '0';
	eq(array_column(tt_fixes(TT_Setup::check()), 'id'), ['showroom', 'leads', 'siteurl', 'stripe', 'search']);
});

test('Setup branding survives applying another preset', function () {
	tt_host('client.example', 'client.example');
	$GLOBALS['caps']['manage_options'] = true;
	$old = ['primary' => '#d83a16', 'accent' => '#d99a22'];
	$new = ['primary' => '#345740', 'accent' => '#e6bb76', 'surface' => '#fbf7ec'];
	TT_Store::apply_setup_branding($new, $old);
	eq(TT_Store::apply_look('pizza'), true);
	eq(TT_Store::brand()['brand'], '#345740');
	eq(TT_Store::brand()['pop'], '#e6bb76');
	eq(TT_Store::brand()['overrides']['--surface'], '#fbf7ec');
	tt_host('takeaway.inkfire.dev', 'takeaway.inkfire.dev');
	TT_Store::apply_setup_branding(['primary' => '#123456'], $new);
	eq(TT_Store::brand()['brand'], '#345740');
});

test('features set refuses roadmap modules', function () {
	tt_host('client.example', 'client.example');
	check(is_wp_error(TT_Setup::feature('multi_location', true)), 'roadmap refused');
	check(is_wp_error(TT_Setup::feature('qr_ordering', true)), 'roadmap refused');
	check(is_wp_error(TT_Setup::feature('made_up', true)), 'unknown refused');
	eq(TTOS_Settings::module_enabled('multi_location'), false);
	eq(TT_Setup::feature('loyalty', true), true);
	eq(TTOS_Settings::module_enabled('loyalty'), true);
	eq(TT_Setup::feature('loyalty', false), true);
	eq(TTOS_Settings::module_enabled('loyalty'), false);
});

test('Setup refuses on the master host', function () {
	tt_host('takeaway.inkfire.dev', 'takeaway.inkfire.dev');
	$GLOBALS['caps']['manage_options'] = true;
	check(TT_Site_Guard::is_master(), 'is master');
	check(is_wp_error(TT_Site_Guard::check()), 'guard blocks');
	check(is_wp_error(TT_Setup::look_apply('curry')), 'look apply refused');
	eq(TT_Store::look(), null, 'no look applied');
	check(is_wp_error(TT_Setup::import(['home.title' => 'x'])), 'import refused');
	check(is_wp_error(TT_Setup::feature('loyalty', true)), 'features refused');
	eq(TTOS_Settings::module_enabled('loyalty'), false);
});

test('Setup refuses on a copy whose domain was not replaced', function () {
	tt_host('client.example', 'takeaway.inkfire.dev');
	$r = TT_Site_Guard::check();
	check(is_wp_error($r), 'blocked');
	tt_host('client.example', 'other.example');
	check(is_wp_error(TT_Site_Guard::check()), 'request host differs from home');
});

test('Setup runs on a new domain or subdomain', function () {
	foreach (['client.inkfire.dev', 'pizza-place.co.uk'] as $host) {
		tt_host($host, $host);
		eq(TT_Site_Guard::check(), true, "$host allowed");
		eq(TT_Site_Guard::is_master(), false);
	}
	unset($_SERVER['HTTP_HOST']);
	check(is_wp_error(TT_Site_Guard::check()), 'missing browser host');
	$_SERVER['HTTP_HOST'] = 'pizza-place.co.uk';
	$GLOBALS['options']['home'] = 'https://stale-copy.example';
	check(is_wp_error(TT_Site_Guard::check()), 'refuses a stale home host');
	$GLOBALS['options']['home'] = 'https://pizza-place.co.uk';
	$GLOBALS['caps']['manage_options'] = true;
	eq(TT_Setup::look_apply('curry'), true);
	eq(TT_Store::look()['key'], 'curry');
});

test('Clearing the option does not unlock the master', function () {
	$GLOBALS['options']['tt_master_host'] = 'old-master.example';
	tt_host('old-master.example', 'old-master.example');
	check(is_wp_error(TT_Site_Guard::check()), 'extra master from the option');
	delete_option('tt_master_host');
	tt_host('takeaway.inkfire.dev', 'takeaway.inkfire.dev');
	check(is_wp_error(TT_Site_Guard::check()), 'built-in master still blocked');
	tt_host('TAKEAWAY.INKFIRE.DEV:443', 'takeaway.inkfire.dev');
	check(is_wp_error(TT_Site_Guard::check()), 'case and port do not slip past');
});

function tt_wizard_post(array $data) {
	return TT_Set_Wizard::request(new class($data) extends WP_REST_Request {
		public function get_method() { return 'POST'; }
	});
}

test('No setup routes or proposal writes on a master, partial clone or finished shop', function () {
	foreach (['takeaway.inkfire.dev', 'WWW.Takeaway.Inkfire.dev.', 'shop.example'] as $host) {
		tt_host($host, $host);
		if ($host === 'shop.example') $GLOBALS['options']['siteurl'] = 'https://takeaway.inkfire.dev';
		eq(TT_Set_Wizard::allowed(), false);
		TT_Set_Wizard::routes();
		check(!isset($GLOBALS['routes'][TT_Set_Wizard::ROUTE]));
		check(is_wp_error(TT_Set_Wizard::propose(['plan'=>['look'=>'burger']])));
		check(is_wp_error(tt_wizard_post(['action'=>'apply'])));
		check(!get_option(TT_Set_Wizard::OPTION));
	}
	tt_host('shop.example', 'shop.example');
	foreach (['manage_options','ttos_manage_settings','ttos_design_storefront'] as $cap) {
		$GLOBALS['caps'] = [$cap=>false];
		eq(TT_Set_Wizard::allowed(), false);
	}
	$GLOBALS['caps'] = [];
	eq(TT_Set_Wizard::allowed(), true);
	update_option(TT_Provisioning::OPTION, ['started'=>'yes','host'=>'another.example']);
	eq(TT_Set_Wizard::allowed(), false);
	update_option(TT_Provisioning::OPTION, ['started'=>'yes','host'=>'shop.example','completed'=>'yes']);
	eq(TT_Set_Wizard::allowed(), false);
});

test('AI proposals are restricted, revision-bound drafts and cannot change a shop', function () {
	tt_host('shop.example', 'shop.example');
	$rev = TT_Set_Wizard::propose()['revision'];
	$input = ['revision'=>$rev,'plan'=>['look'=>'burger','headline'=>'Kitchen','intro'=>'Lunch','email'=>'ignore@example.org','apply'=>'yes']];
	$result = TT_Set_Wizard::propose($input);
	check(!is_wp_error($result));
	eq($result['plan'], ['look'=>'burger','headline'=>'Kitchen','intro'=>'Lunch']);
	check(is_wp_error(TT_Set_Wizard::propose($input)), 'old revision');
	check(is_wp_error(TT_Set_Wizard::clean(['look'=>'unknown'], true)));
	check(is_wp_error(TT_Set_Wizard::clean(['headline'=>['script']])));
	$apply = ['action'=>'apply','revision'=>$result['revision'],'confirm'=>'wrong.example'];
	check(is_wp_error(tt_wizard_post($apply)));
	$apply['confirm'] = 'shop.example';
	tt_product(13);
	check(str_contains(tt_wizard_post($apply)->get_error_message(), 'empty catalogue'));
	eq(TT_Store::published()['look'], '');
	eq(TT_Provisioning::state(), []);
	tt_host('another.example','another.example');
	eq(TT_Set_Wizard::propose()['plan'], []);
});

test('A clean client can apply only the reviewed draft and finish once with orders paused', function () {
	tt_host('shop.example','shop.example');
	$GLOBALS['images'] = [47];
	$plan = ['logo'=>'47', 'restaurant_name'=>'The Inn','address_1'=>'1 High Street','town'=>'London','postcode'=>'E1 6RF','phone'=>'020 7946 0001','email'=>'orders@shop.example',
		'look'=>'pub','hero'=>'inn','headline'=>'Our kitchen','intro'=>'Lunch today','story'=>'Our story','colour'=>'#123456','brief'=>'Country pub'];
	$saved = tt_wizard_post(['action'=>'save','revision'=>TT_Set_Wizard::propose()['revision'],'plan'=>$plan]);
	check(!is_wp_error($saved));
	eq(TT_Set_Wizard::propose()['plan']['brief'], 'Country pub');
	check(!isset(TT_Set_Wizard::propose()['plan']['phone']));
	$apply = ['action'=>'apply','confirm'=>'shop.example','revision'=>$saved->data['revision'],'plan'=>['headline'=>'Ignore this']];
	$result = tt_wizard_post($apply);
	check(!is_wp_error($result), is_wp_error($result) ? $result->get_error_message() : '');
	eq(TT_Store::site()['home']['title'], 'Our kitchen');
	eq(TT_Store::site()['home']['heroStyle'], 'inn');
	eq(TT_Store::brand()['logo'], 47);
	eq(TT_Store::brand()['brand'], '#123456');
	eq(TTOS_Settings::get('branding')['primary'], '#123456');
	eq(get_option('admin_email'), 'orders@shop.example');
	check(TT_Provisioning::pending());
	check(is_wp_error(tt_wizard_post($apply)));
	$finish = ['action'=>'finish','confirm'=>'shop.example','revision'=>$result->data['revision']];
	update_option('woocommerce_enable_guest_checkout', 'no');
	check(is_wp_error(tt_wizard_post($finish)), 'menu missing');
	eq(get_option('woocommerce_enable_guest_checkout'), 'no');
	tt_product(71);
	$done = tt_wizard_post($finish);
	eq(get_option('woocommerce_enable_guest_checkout'), 'yes');
	check(!is_wp_error($done), is_wp_error($done) ? $done->get_error_message() : '');
	eq(TT_Set_Wizard::allowed(), false);
	check(!get_option(TT_Set_Wizard::OPTION));
	eq(get_option('ttos_production_settings')['pause_enabled'], '1');
});

test('The wizard pins each approved opening, layout overrides and the chosen brand without inherited demo edits', function () {
	foreach (['pub'=>'inn', 'parlour'=>'cinema', 'chicken'=>'grill-grid', 'greek'=>'featured-dish', 'italian'=>'colour-split', 'curry'=>'split-photo'] as $key=>$hero) {
		tt_test_reset();
		tt_host('shop.example', 'shop.example');
		$old = ['look'=>'','site'=>['home.heroStyle'=>'photo','contact.layout'=>'details-first'], 'brand'=>['brand'=>'#123456']];
		update_option(TT_Store::OPTION, $old);
		$plan = ['restaurant_name'=>'The Kitchen','address_1'=>'1 High Street','town'=>'London','postcode'=>'E1 6RF','phone'=>'020 7946 0001','email'=>'orders@shop.example',
			'look'=>$key,'headline'=>'Our kitchen','intro'=>'Lunch today','story'=>'Our story','contact'=>'details-and-map','about'=>'banner','footer'=>'directory','crop'=>'3x2'];
		$saved = tt_wizard_post(['action'=>'save','revision'=>TT_Set_Wizard::propose()['revision'],'plan'=>$plan]);
		eq($saved->data['defaults'][$key]['hero'], $hero);
		$result = tt_wizard_post(['action'=>'apply','confirm'=>'shop.example','revision'=>$saved->data['revision']]);
		check(!is_wp_error($result), is_wp_error($result) ? $result->get_error_message() : '');
		eq(get_option('tt_set_previous_storefront'), $old);
		eq(TT_Store::value('home.heroStyle'), $hero);
		eq(TT_Store::value('brand.brand'), TT_Looks::get($key)['brand']['brand']);
		eq(TTOS_Settings::get('branding')['primary'], TT_Store::value('brand.brand'));
		foreach (TT_Set_Wizard::LAYOUTS as $field=>$path) eq(TT_Store::value($path), $plan[$field]);
		check(empty(TT_Store::brand()['logo']), 'no demo logo');
	}
});

function wp_ai_client_prompt($input) {
	return new class($input) {
		public function __construct(private string $input) {}
		public function using_system_instruction($instruction) { return $this; }
		public function is_supported_for_text_generation() { return true; }
		public function generate_text() {
			$GLOBALS['test_ai_prompt'] = json_decode($this->input, true);
			return $GLOBALS['test_ai_result'];
		}
	};
}

test('Suggestions use only name and brief, fail safely and never publish', function () {
	tt_host('shop.example', 'shop.example');
	$plan = ['restaurant_name'=>'The Kitchen','brief'=>'Seasonal pub','email'=>'orders@shop.example','phone'=>'020 7946 0001'];
	$request = ['action'=>'suggest','revision'=>TT_Set_Wizard::propose()['revision'],'plan'=>$plan];
	$GLOBALS['test_ai_result'] = 'invalid';
	check(is_wp_error(tt_wizard_post($request)));
	eq(TT_Set_Wizard::propose()['plan'], []);
	$GLOBALS['test_ai_result'] = json_encode(['look'=>'pub','hero'=>'inn','headline'=>'Our kitchen','intro'=>'Lunch','phone'=>'ignore','action'=>'apply']);
	$draft = tt_wizard_post($request);
	eq($GLOBALS['test_ai_prompt'], ['business'=>'The Kitchen','brief'=>'Seasonal pub']);
	eq($draft->data['plan']['phone'], $plan['phone']);
	eq($draft->data['plan']['look'], 'pub');
	eq(TT_Store::published()['look'], '');
	eq(TT_Provisioning::state(), []);
	unset($GLOBALS['test_ai_prompt'], $GLOBALS['test_ai_result']);
});
