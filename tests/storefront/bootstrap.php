<?php
// Isolated test doubles for the storefront module. Never touches WordPress, customers or providers.
define('ABSPATH', __DIR__ . '/');
define('TT_LOOKS_DIR', dirname(__DIR__, 2) . '/takeaway-theme/assets/looks/');
define('TT_STOREFRONT_DIR', dirname(__DIR__, 2) . '/takeaway-theme/inc/storefront/');
$GLOBALS['options'] = [];
function tt_test_reset(): void { $GLOBALS['options'] = []; }
function tt_fixtures(): array { static $f; return $f ?? ($f = json_decode(file_get_contents(TT_LOOKS_DIR . 'roles-fixtures.json'), true)); }
function sanitize_hex_color($c) { return preg_match('/^#([a-f0-9]{3}){1,2}$/i', (string) $c) ? $c : null; }
function esc_attr($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function tt_require(string $file): void { if (file_exists(TT_STOREFRONT_DIR . $file)) require_once TT_STOREFRONT_DIR . $file; }
tt_require('class-brand-roles.php');
