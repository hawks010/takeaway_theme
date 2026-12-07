<?php
// Storefront tests run on the backend test doubles plus the real Takeaway OS settings classes.
require dirname(__DIR__) . '/backend/bootstrap.php';
define('TT_LOOKS_DIR', dirname(__DIR__, 2) . '/takeaway-theme/assets/looks/');
define('TT_STOREFRONT_DIR', dirname(__DIR__, 2) . '/takeaway-theme/inc/storefront/');
define('TT_LOOKS_URL', 'https://fixture.invalid/wp-content/themes/takeaway-theme/assets/looks/');

$GLOBALS['filters'] = [];
function tt_test_reset(): void {
	reset_fixture();
	$GLOBALS['options']['ttos_site_content'] = []; // storefront tests start from Takeaway OS defaults
	$GLOBALS['filters'] = [];
	$_GET = [];
	if (class_exists('TT_Store')) TT_Store::flush();
	if (class_exists('TT_Menu_Source')) TT_Menu_Source::flush();
}
function tt_fixtures(): array { static $f; return $f ?? ($f = json_decode(file_get_contents(TT_LOOKS_DIR . 'roles-fixtures.json'), true)); }
if (!function_exists('sanitize_hex_color')) { function sanitize_hex_color($c) { return preg_match('/^#([a-f0-9]{3}){1,2}$/i', (string) $c) ? $c : null; } }
if (!function_exists('esc_textarea')) { function esc_textarea($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('wp_strip_all_tags')) { function wp_strip_all_tags($s) { return trim(strip_tags((string) $s)); } }
if (!function_exists('get_template_directory')) { function get_template_directory() { return dirname(__DIR__, 2) . '/takeaway-theme'; } }
if (!function_exists('get_template_directory_uri')) { function get_template_directory_uri() { return 'https://fixture.invalid/wp-content/themes/takeaway-theme'; } }
if (!function_exists('wp_json_encode')) { function wp_json_encode($v, $f = 0) { return json_encode($v, $f); } }
if (!function_exists('wp_get_attachment_image_url')) { function wp_get_attachment_image_url($id, $size = 'full') { return $id ? 'https://fixture.invalid/uploads/' . $id . '.jpg' : false; } }
if (!function_exists('wp_parse_url')) { function wp_parse_url($u, $c = -1) { return parse_url($u, $c); } }
function tt_require(string $file): void { if (file_exists(TT_STOREFRONT_DIR . $file)) require_once TT_STOREFRONT_DIR . $file; }
foreach (['class-brand-roles.php', 'class-looks.php', 'class-schema.php', 'class-store.php'] as $f) tt_require($f);
