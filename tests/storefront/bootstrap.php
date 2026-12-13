<?php
// Storefront tests run on the backend test doubles plus the real Takeaway OS settings classes.
require dirname(__DIR__) . '/backend/bootstrap.php';
require dirname(__DIR__, 2) . '/takeaway-theme/inc/contact.php';
define('TT_LOOKS_DIR', dirname(__DIR__, 2) . '/takeaway-theme/assets/looks/');
define('TT_STOREFRONT_DIR', dirname(__DIR__, 2) . '/takeaway-theme/inc/storefront/');
define('TT_LOOKS_URL', 'https://fixture.invalid/wp-content/themes/takeaway-theme/assets/looks/');

$GLOBALS['filters'] = [];
function tt_test_reset(): void {
	reset_fixture();
	$GLOBALS['options']['ttos_site_content'] = ['opening_times' => ['override' => 'force_open']]; // Takeaway OS defaults, shop open unless a test says otherwise
	$GLOBALS['filters'] = [];
	$GLOBALS['logged_in'] = false;
	if (class_exists('TTOS_Content_Drafts')) TTOS_Content_Drafts::stop_preview();
	$_GET = [];
	$GLOBALS['wp_is'] = [];
	$GLOBALS['posts'] = [];
	unset($_SERVER['HTTP_HOST']);
	if (class_exists('TT_Store')) TT_Store::flush();
	if (class_exists('TT_Menu_Source')) TT_Menu_Source::flush();
}
function tt_fixtures(): array { static $f; return $f ?? ($f = json_decode(file_get_contents(TT_LOOKS_DIR . 'roles-fixtures.json'), true)); }
function sanitize_title($s) { return trim(strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $s)), '-'); }
function esc_attr__($s, $domain = '') { return esc_attr(__($s, $domain)); }
function esc_html__($s, $domain = '') { return esc_html(__($s, $domain)); }
function is_shop() { return ($GLOBALS['wp_is']['woo'] ?? '') === 'shop'; }
if (!function_exists('sanitize_hex_color')) { function sanitize_hex_color($c) { return preg_match('/^#([a-f0-9]{3}){1,2}$/i', (string) $c) ? $c : null; } }
if (!function_exists('esc_textarea')) { function esc_textarea($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('wp_strip_all_tags')) { function wp_strip_all_tags($s) { return trim(strip_tags((string) $s)); } }
if (!function_exists('get_template_directory')) { function get_template_directory() { return dirname(__DIR__, 2) . '/takeaway-theme'; } }
if (!function_exists('get_template_directory_uri')) { function get_template_directory_uri() { return 'https://fixture.invalid/wp-content/themes/takeaway-theme'; } }
if (!function_exists('wp_json_encode')) { function wp_json_encode($v, $f = 0) { return json_encode($v, $f); } }
if (!function_exists('wp_get_attachment_image_url')) { function wp_get_attachment_image_url($id, $size = 'full') { return $id ? 'https://fixture.invalid/uploads/' . $id . '.jpg' : false; } }
if (!function_exists('get_permalink')) { function get_permalink($id) { return home_url('/?p=' . (int) $id); } }
if (!function_exists('wp_parse_url')) { function wp_parse_url($u, $c = -1) { return parse_url($u, $c); } }
function tt_require(string $file): void { if (file_exists(TT_STOREFRONT_DIR . $file)) require_once TT_STOREFRONT_DIR . $file; }
foreach (['class-brand-roles.php', 'class-looks.php', 'class-layouts.php', 'class-schema.php', 'class-store.php', 'class-menu-source.php', 'class-renderer.php', 'class-routes.php', 'class-cart.php', 'class-features-front.php', 'class-site-guard.php', 'class-provisioning.php', 'class-set-wizard.php', 'class-cli.php', 'class-editor-api.php', 'class-admin.php'] as $f) tt_require($f);

// WooCommerce doubles for the menu source (Task 4).
$GLOBALS['terms'] = [];
class TT_Fixture_Product extends WC_Product_Simple {
	public $meta = [];
	function __construct($id, array $data = [], array $meta = []) { parent::__construct($id); $this->data = array_merge($this->data, ['slug' => '', 'price' => '0', 'image_id' => 0, 'category_ids' => [], 'short_description' => '', 'description' => '', 'menu_order' => 0], $data); $this->meta = $meta; }
	function is_in_stock() { return $this->data['stock_status'] !== 'outofstock'; }
	function is_purchasable() { return $this->get_status() === 'publish' && $this->get_price() !== ''; }
	function has_enough_stock($quantity) { return !$this->managing_stock() || $this->backorders_allowed() || $this->get_stock_quantity() >= $quantity; }
	function is_sold_individually() { return false; }
	function get_meta($k, $single = true, $ctx = 'view') { return $this->meta[$k] ?? ''; }
}
function tt_product(int $id, array $data = [], array $meta = []): TT_Fixture_Product { return $GLOBALS['products'][$id] = new TT_Fixture_Product($id, $data, $meta); }
if (!function_exists('get_post_meta')) { function get_post_meta($id, $key, $single = false) { return ($GLOBALS['products'][$id] ?? null)?->get_meta($key, $single) ?? ''; } }
function tt_term(int $id, string $slug, string $name, string $desc = ''): void { $GLOBALS['terms'][$id] = (object) ['term_id' => $id, 'slug' => $slug, 'name' => $name, 'description' => $desc]; }
if (!function_exists('wc_get_products')) { function wc_get_products($args = []) { $rows = array_values(array_filter($GLOBALS['products'] ?? [], fn($p) => ($p->data['status'] ?? 'publish') === 'publish')); usort($rows, fn($a, $b) => $a->data['menu_order'] <=> $b->data['menu_order'] ?: $a->id <=> $b->id); return $rows; } }
if (!function_exists('get_terms')) { function get_terms($args = []) { return array_values($GLOBALS['terms']); } }
if (!function_exists('get_the_terms')) { function get_the_terms($id, $taxonomy) { return false; } }
if (!function_exists('wp_list_pluck')) { function wp_list_pluck($list, $field) { return array_column($list, $field); } }

// Template doubles for routing (Task 6). $GLOBALS['wp_is'] = ['page' => slug, 'home' => bool, 'front' => bool, 'vars' => [..]].
if (!function_exists('is_page')) { function is_page($slug = '') { $p = $GLOBALS['wp_is']['page'] ?? null; return $p !== null && ($slug === '' || in_array($p, (array) $slug, true)); } }
if (!function_exists('is_home')) { function is_home() { return !empty($GLOBALS['wp_is']['home']); } }
if (!function_exists('is_front_page')) { function is_front_page() { return !empty($GLOBALS['wp_is']['front']); } }
if (!function_exists('get_query_var')) { function get_query_var($k, $d = '') { return $GLOBALS['wp_is']['vars'][$k] ?? $d; } }
if (!function_exists('language_attributes')) { function language_attributes() { echo 'lang="en-GB"'; } }
if (!function_exists('wp_head')) { function wp_head() {} }
if (!function_exists('wp_body_open')) { function wp_body_open() {} }
if (!function_exists('wp_footer')) { function wp_footer() {} }
if (!function_exists('status_header')) { function status_header($c) { $GLOBALS['status'] = $c; } }
if (!function_exists('wp_create_nonce')) { function wp_create_nonce($a = -1) { return 'nonce-' . $a; } }
if (!function_exists('rest_url')) { function rest_url($p = '') { return 'https://fixture.invalid/wp-json/' . ltrim($p, '/'); } }
if (!function_exists('wc_get_cart_url')) { function wc_get_cart_url() { return 'https://fixture.invalid/cart/'; } }
if (!function_exists('wc_get_checkout_url')) { function wc_get_checkout_url() { return 'https://fixture.invalid/checkout/'; } }
if (!function_exists('is_cart')) { function is_cart() { return ($GLOBALS['wp_is']['woo'] ?? '') === 'cart'; } }
if (!function_exists('is_checkout')) { function is_checkout() { return ($GLOBALS['wp_is']['woo'] ?? '') === 'checkout'; } }
if (!function_exists('is_account_page')) { function is_account_page() { return ($GLOBALS['wp_is']['woo'] ?? '') === 'account'; } }
// Post doubles for setup checks (Task 9): $GLOBALS['posts'][] = ['ID' => n, 'post_type' => t, 'post_status' => s, 'meta' => [..], 'post_name' => slug].
if (!function_exists('get_posts')) { function get_posts($a = []) { $out = []; foreach ($GLOBALS['posts'] ?? [] as $p) { if (isset($a['post_type']) && !in_array($p['post_type'], (array) $a['post_type'], true)) continue; if (isset($a['meta_key']) && !isset($p['meta'][$a['meta_key']])) continue; if (isset($a['name']) && ($p['post_name'] ?? '') !== $a['name']) continue; if (($a['post_status'] ?? 'publish') !== 'any' && ($p['post_status'] ?? 'publish') !== ($a['post_status'] ?? 'publish')) continue; $out[] = $p['ID']; } return array_slice($out, 0, ($a['numberposts'] ?? 5) < 0 ? null : ($a['numberposts'] ?? 5)); } }

function disabled($value, $compare = true, $echo = true) { $out = $value == $compare ? ' disabled="disabled"' : ''; if ($echo) echo $out; return $out; }
function add_option($key, $value, ...$args) {
	if (array_key_exists($key, $GLOBALS['options'])) return false;
	return update_option($key, $value);
}
function rest_ensure_response($data) {
	return $data instanceof WP_REST_Response ? $data : new WP_REST_Response($data);
}
