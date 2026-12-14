<?php

function wc_get_logger() {
    return new class {
        public function error($message, $context) { $GLOBALS['checkout_test_log'] = [$message, $context]; }
    };
}

function wp_parse_url($url, $component = -1) { return parse_url($url, $component); }

function wp_safe_remote_post($url, $args = []) {
    $GLOBALS['http_requests'][$url] = $args;
    return $GLOBALS['http_responses'][$url] ?? new WP_Error('test_offline', 'Test transport unavailable');
}

function checkout_delivery_fixture(): void {
    $GLOBALS['options']['ttos_settings'] = [
        'modules' => ['advanced_zones' => true],
        'trading' => ['delivery_enabled' => '1', 'collection_enabled' => '1'],
    ];
    $GLOBALS['options']['ttos_feature_settings'] = ['advanced_zones' => ['rules' => 'Local|MK18|1.50|12|30']];
    $GLOBALS['wc'] = (object) [
        'customer' => new class {
            public function get_shipping_postcode() { return 'MK18 1AA'; }
        },
        'cart' => new class {
            public $subtotal = 13.90;
            public $fee = 1.50;
            public $shipping = 0.0;
            public function get_subtotal() { return $this->subtotal; }
            public function get_fees() { return [(object)['name' => 'Delivery zone: Local', 'total' => $this->fee, 'tax' => 0.0]]; }
            public function get_shipping_total() { return $this->shipping; }
            public function get_shipping_tax() { return 0.0; }
        },
        'session' => new class {
            private $values = [];
            public function set($name, $value) { $this->values[$name] = $value; }
            public function get($name, $default = '') { return $this->values[$name] ?? $default; }
        },
    ];
    $_POST['ttos_fulfilment_method'] = 'delivery';
}

function checkout_delivery_errors(string $postcode = 'MK18 1AA'): array {
    $errors = new WP_Error('', '');
    TTOS_Features::validate_advanced_zone_checkout(['shipping_postcode' => $postcode], $errors);
    return array_values(array_filter(array_keys($errors->errors)));
}

test('A delivery must match the last reviewed destination and fee', function () {
    checkout_delivery_fixture();
    eq(checkout_delivery_errors(), ['ttos_delivery_quote_changed']);
    eq(WC()->session->get('refresh_totals'), true);
    TTOS_Features::remember_delivery_quote([]);
    eq(checkout_delivery_errors('mk181aa'), []);
    eq(checkout_delivery_errors('MK18 1AB'), ['ttos_delivery_quote_changed']);
    WC()->cart->subtotal = 30;
    WC()->cart->fee = 0;
    eq(checkout_delivery_errors(), ['ttos_delivery_quote_changed']);
    TTOS_Features::remember_delivery_quote([]);
    eq(checkout_delivery_errors(), []);
});

test('Missing or doubled delivery charges block checkout and emit a private operational log', function () {
    checkout_delivery_fixture();
    TTOS_Features::remember_delivery_quote([]);
    WC()->cart->fee = 0;
    eq(checkout_delivery_errors(), ['ttos_delivery_charge']);
    eq($GLOBALS['checkout_test_log'][1], ['source' => 'takeaway-os']);
    WC()->cart->fee = 1.50;
    WC()->cart->shipping = 1.50;
    eq(checkout_delivery_errors(), ['ttos_delivery_charge']);
    $_POST['ttos_fulfilment_method'] = 'collection';
    eq(checkout_delivery_errors(), []);
});

test('Connector posts use the safe HTTPS transport with no redirects or response logs', function () {
    if (!defined('TTOS_VERSION')) define('TTOS_VERSION', 'test');
    $url = 'https://relay.example.test/order';
    $GLOBALS['http_responses'][$url] = ['status' => 200, 'body' => 'Provider response with a reference'];
    eq(invoke_private('TTOS_Features', 'post_webhook', 'printer', ['endpoint' => $url], [], 'test', false), true);
    eq($GLOBALS['http_requests'][$url]['redirection'], 0);
    eq($GLOBALS['http_requests'][$url]['limit_response_size'], 4096);
    check(!str_contains(json_encode(get_option('ttos_integration_log')), 'Provider response'));
    eq(invoke_private('TTOS_Features', 'post_webhook', 'printer', ['endpoint' => 'http://relay.example.test/order'], [], 'test', false), false);
    eq(count($GLOBALS['http_requests']), 1);
});

test('Unconfigured integration tests and resends cannot report successful acceptance', function () {
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['printer' => true, 'sms_updates' => true]];
    $_GET['tool'] = 'printer';
    eq(invoke_private('TTOS_Features', 'send_test_hooks'), false);
    eq(invoke_private('TTOS_Features', 'send_test_sms'), false);
    $GLOBALS['options']['ttos_settings'] = ['modules' => ['printer' => false]];
    $GLOBALS['orders'][] = new FixtureOrder(81, 'fixture@example.test');
    eq(TTOS_Features::resend_order_integrations(81), false);
    eq($GLOBALS['http_requests'], []);
});
