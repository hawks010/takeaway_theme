<?php
// Task 8: points redemption at checkout, and the module lock.

class TT_FakeSession { public $d = []; function get($k, $def = null) { return $this->d[$k] ?? $def; } function set($k, $v) { $this->d[$k] = $v; } }
class TT_FakeCart { public $fees = []; public $sub; function __construct($sub) { $this->sub = $sub; } function get_subtotal() { return $this->sub; } function add_fee($name, $amount, $taxable = false) { $this->fees[] = [$name, $amount]; } }
if (!function_exists('is_user_logged_in')) { function is_user_logged_in() { return !empty($GLOBALS['current_user']); } }
if (!function_exists('wp_get_current_user')) { function wp_get_current_user() { return $GLOBALS['current_user'] ?: (object) ['ID' => 0, 'user_email' => '']; } }
if (!function_exists('get_current_user_id')) { function get_current_user_id() { return $GLOBALS['current_user']->ID ?? 0; } }
if (!function_exists('add_query_arg')) { function add_query_arg($a, $b = '') { return is_array($a) ? 'https://fixture.invalid/?' . http_build_query($a) : $b; } }
if (!function_exists('check_admin_referer')) { function check_admin_referer($a = -1) { return true; } }
if (!function_exists('wp_check_password')) { function wp_check_password($p, $h) { return password_verify($p, $h); } }
if (!function_exists('wp_hash_password')) { function wp_hash_password($p) { return password_hash($p, PASSWORD_DEFAULT); } }

function tt_points_fixture(bool $module): TT_FakeCart {
	$GLOBALS['options']['ttos_settings']['modules']['loyalty'] = $module;
	$GLOBALS['options']['ttos_loyalty_ledger'] = [['email' => 'pat@example.test', 'points' => 5000, 'note' => 'seed', 'time' => 1]];
	$GLOBALS['current_user'] = (object) ['ID' => 7, 'user_email' => 'Pat@Example.test'];
	$GLOBALS['wc'] = (object) ['session' => new TT_FakeSession(), 'cart' => null];
	$GLOBALS['wc']->session->set('ttos_use_points', '1');
	return new TT_FakeCart(12.00);
}

test('Points redemption is capped at the subtotal and needs the module', function () {
	$cart = tt_points_fixture(true);
	TTOS_Features::redeem_points($cart);
	eq(count($cart->fees), 1, 'one discount line');
	eq(round($cart->fees[0][1], 2), -12.00, 'capped at £12.00');
	eq($GLOBALS['wc']->session->get('ttos_points_used'), 1200, '1200 points used at 1p');
	$cart = tt_points_fixture(false);
	TTOS_Features::redeem_points($cart);
	eq($cart->fees, [], 'module off, no fee');
	$cart = tt_points_fixture(true);
	$GLOBALS['wc']->session->set('ttos_use_points', '');
	TTOS_Features::redeem_points($cart);
	eq($cart->fees, [], 'not asked, no fee');
	$cart = tt_points_fixture(true);
	$GLOBALS['current_user'] = null;
	TTOS_Features::redeem_points($cart);
	eq($cart->fees, [], 'guests cannot redeem');
});

test('Redeemed points come off the balance once per order', function () {
	$cart = tt_points_fixture(true);
	TTOS_Features::redeem_points($cart);
	$order = new FixtureOrder(41, 'pat@example.test', '0.00', 'processing');
	$GLOBALS['orders'][] = $order;
	TTOS_Features::spend_points(41);
	TTOS_Features::spend_points(41);
	eq(TTOS_Features::loyalty_balance('pat@example.test'), 3800, '5000 - 1200, once');
	eq($order->get_meta('_ttos_points_spent'), 1200);
	eq($GLOBALS['wc']->session->get('ttos_use_points'), '', 'choice cleared after the order');
});

test('Loyalty earn and stamps belong to orders linked to a customer account', function () {
	$GLOBALS['options']['ttos_settings']['modules'] = ['loyalty' => true, 'stamp_cards' => true];
	$GLOBALS['users'][7] = (object) ['ID' => 7, 'user_email' => 'account@example.test'];
	$guest = new FixtureOrder(42, 'account@example.test', '12.00');
	$customer = new class(43, 'billing@example.test', '12.00') extends FixtureOrder {
		function get_customer_id() { return 7; }
	};
	$GLOBALS['orders'] = [$guest, $customer];
	TTOS_Features::award_rewards(42);
	eq(TTOS_Features::loyalty_balance('account@example.test'), 0);
	eq(get_option('ttos_stamp_cards', []), []);
	TTOS_Features::award_rewards(43);
	TTOS_Features::award_rewards(43);
	eq(TTOS_Features::loyalty_balance('account@example.test'), 12);
	eq(TTOS_Features::loyalty_balance('billing@example.test'), 0);
	eq(get_option('ttos_stamp_cards', [])['account@example.test']['count'], 1);
});

test('Owners cannot switch modules', function () {
	$GLOBALS['options']['ttos_settings']['modules'] = ['loyalty' => false];
	$GLOBALS['options']['ttos_module_lock_hash'] = wp_hash_password('inkfire-key');
	$GLOBALS['current_user'] = (object) ['ID' => 9, 'user_email' => 'owner@example.test'];
	$GLOBALS['caps'] = ['manage_options' => false, 'ttos_access' => true, 'ttos_modules' => true];
	$_POST = ['ttos_action' => 'save_modules', 'modules' => ['loyalty' => '1']];
	try { TTOS_Admin::handle_posts(); } catch (RuntimeException $e) { /* redirect */ }
	eq(TTOS_Settings::module_enabled('loyalty'), false, 'locked: owner could switch a module on');
});
