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
	unset($_SERVER['HTTP_HOST']); // WP-CLI: compare the independently configured site URL
	$GLOBALS['options']['home'] = 'https://pizza-place.co.uk';
	eq(TT_Site_Guard::check(), true, 'cli on a client copy');
	$GLOBALS['options']['home'] = 'https://stale-copy.example';
	check(is_wp_error(TT_Site_Guard::check()), 'cli refuses a stale home host');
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
