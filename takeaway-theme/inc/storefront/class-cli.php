<?php
/**
 * Client setup: the logic (TT_Setup, unit tested) and the WP-CLI wrapper (TT_CLI, `wp takeaway ...`).
 * Every command that changes the site runs TT_Site_Guard::check() first.
 * Runbook: docs/00-LATEST/08-NEW-CLIENT-SETUP.md.
 *
 * @package TakeawayTheme
 */

defined('ABSPATH') || exit;

final class TT_Setup {
	/** Options a content import may touch, restored together if any path fails. */
	const SNAPSHOT = array('ttos_storefront', 'ttos_site_content', 'ttos_settings');

	/** @return true|WP_Error */
	public static function look_apply(string $key) {
		$ok = TT_Site_Guard::check();
		if (is_wp_error($ok)) {
			return $ok;
		}
		if (!TT_Looks::get($key)) {
			return new WP_Error('tt_unknown_look', sprintf('There is no look called %s. Run `wp takeaway look list`.', $key));
		}
		return TT_Store::apply_look($key) ? true : new WP_Error('tt_forbidden', 'Run this as an administrator (--user=<admin>).');
	}

	/**
	 * Import a flat {path: value} map. All or nothing.
	 *
	 * @return int|WP_Error number of paths saved, or every error
	 */
	public static function import(array $map) {
		$ok = TT_Site_Guard::check();
		if (is_wp_error($ok)) {
			return $ok;
		}
		$snap = array();
		foreach (self::SNAPSHOT as $o) {
			$snap[$o] = get_option($o, null);
		}
		$failed = array();
		foreach ($map as $path => $value) {
			$r = TT_Store::set((string) $path, $value);
			if ($r !== true) {
				$failed[] = (string) $path . ': ' . (is_wp_error($r) ? $r->get_error_message() : 'not saved');
			}
		}
		if ($failed) {
			$errors = new WP_Error('tt_import', array_shift($failed));
			foreach ($failed as $m) {
				$errors->add('tt_import', $m);
			}
			foreach ($snap as $o => $v) {
				if ($v === null) {
					delete_option($o);
				} else {
					update_option($o, $v, false);
				}
			}
			TT_Store::flush();
			return $errors;
		}
		return count($map);
	}

	/** @return true|WP_Error */
	public static function feature(string $slug, bool $on) {
		$ok = TT_Site_Guard::check();
		if (is_wp_error($ok)) {
			return $ok;
		}
		$catalog = class_exists('TTOS_Admin') && method_exists('TTOS_Admin', 'module_catalog') ? TTOS_Admin::module_catalog() : array();
		if (!isset($catalog[$slug])) {
			return new WP_Error('tt_unknown_module', sprintf('There is no module called %s.', $slug));
		}
		if (empty($catalog[$slug]['toggleable'])) {
			return new WP_Error('tt_roadmap_module', sprintf('%s is on the roadmap and cannot be switched on.', $catalog[$slug]['name'] ?? $slug));
		}
		$modules = TTOS_Settings::modules();
		$modules[$slug] = $on;
		TTOS_Settings::update_section('modules', $modules);
		TT_Store::flush();
		return true;
	}

	/** Every handover item, in order: [{id, status: ok|fix, message}]. */
	public static function check(): array {
		$out = array();
		$add = static function (string $id, bool $ok, string $good, string $bad) use (&$out) {
			$out[] = array('id' => $id, 'status' => $ok ? 'ok' : 'fix', 'message' => $ok ? $good : $bad);
		};
		$plugins = (array) get_option('active_plugins', array());
		$add('showroom', !in_array('takeaway-showroom/takeaway-showroom.php', $plugins, true), 'Showroom plugin is off.', 'Deactivate and delete the Takeaway Showroom plugin; it belongs on the master only.');

		$orders = function_exists('wc_get_orders') ? (array) wc_get_orders(array('limit' => 1, 'return' => 'ids', 'status' => array_keys(function_exists('wc_get_order_statuses') ? wc_get_order_statuses() : array()) ?: null)) : array();
		$add('orders', !$orders, 'No orders copied from the master.', 'Orders found. Check their origin and provision a clean installation if copied.');

		$leads = get_posts(array('post_type' => 'tsr_lead', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids'));
		$add('leads', !$leads, 'No showroom leads on this copy.', 'Showroom enquiries found. Isolate this copy and provision a clean installation.');

		$starter = get_posts(array('post_type' => 'product', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_tt_starter'));
		$add('starter', !$starter, 'No demo dishes left.', 'Demo dishes from the look are still on the menu. Run `wp takeaway menu import <file> --replace-starter`.');

		$site = strtolower((string) wp_parse_url((string) get_option('siteurl', ''), PHP_URL_HOST));
		$add('siteurl', !is_wp_error(TT_Site_Guard::check()), 'Site address is ' . $site . '.', 'siteurl still points at the master. Run a search-replace of the old domain.');

		$smtp = is_callable(array('TTOS_Setup_Health', 'smtp2go_ready')) && TTOS_Setup_Health::smtp2go_ready() && TTOS_Setup_Health::mail_transport_ready();
		$add('smtp', $smtp, 'SMTP2GO configured. Verify receipt separately.', 'Configure SMTP2GO and verify the sender and delivery.');

		$stripe = (array) get_option('woocommerce_stripe_settings', array());
		$live = ($stripe['enabled'] ?? 'no') === 'yes' && ($stripe['testmode'] ?? 'yes') === 'no' && strpos((string) ($stripe['publishable_key'] ?? ''), 'pk_live_') === 0;
		$add('stripe', $live, 'Live Stripe configuration detected. Verify payment and refund separately.', 'Stripe is off or in test mode. Connect the client’s live Stripe account.');

		$missing = array();
		$policies = array('privacy-policy' => 'policy_privacy', 'terms-and-conditions' => 'policy_terms', 'refunds-cancellations' => 'policy_refunds', 'allergen-information' => 'allergens', 'cookie-policy' => 'policy_cookies');
		foreach ($policies as $slug => $key) {
			$id = is_callable(array('TTOS_Page_Manager', 'get_page_id')) ? TTOS_Page_Manager::get_page_id($key) : 0;
			if ($id && get_post_status($id) === 'publish') {
				continue;
			}
			if (!get_posts(array('post_type' => 'page', 'name' => $slug, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids'))) {
				$missing[] = $slug;
			}
		}
		$add('legal', !$missing, 'Legal pages are published.', 'Missing legal pages: ' . implode(', ', $missing) . '.');

		$b = class_exists('TTOS_Site_Content') ? (array) TTOS_Site_Content::get('business_info') : array();
		$name = trim((string) ($b['trading_name'] ?? '')) !== '' ? $b['trading_name'] : ($b['business_name'] ?? '');
		$gaps = array();
		foreach (array('name' => $name, 'phone' => $b['phone'] ?? '', 'address' => $b['address_1'] ?? '', 'postcode' => $b['postcode'] ?? '') as $k => $v) {
			if (trim((string) $v) === '') {
				$gaps[] = $k;
			}
		}
		$add('business', !$gaps, 'Business name, phone and address are set.', 'Business details missing: ' . implode(', ', $gaps) . '.');

		$add('search', (string) get_option('blog_public', '1') !== '0', 'Search engines may index the site.', 'Search engines are discouraged (Settings > Reading). Turn this off at launch.');
		return $out;
	}
}

if (defined('WP_CLI') && WP_CLI && class_exists('WP_CLI_Command')) {
	/**
	 * Set up a client copy of the Takeaway master. Run as an administrator: `wp --user=<admin> takeaway ...`.
	 */
	final class TT_CLI extends WP_CLI_Command {
		private function guard(): void {
			$ok = TT_Site_Guard::check();
			if (is_wp_error($ok)) {
				WP_CLI::error($ok->get_error_message());
			}
			if (!current_user_can('manage_options') || !current_user_can('ttos_design_storefront')) {
				WP_CLI::error('Run as a designated Inkfire administrator: wp --user=<admin> takeaway ...');
			}
		}

		private function out($data, array $assoc, string $text = ''): void {
			if (($assoc['format'] ?? '') === 'json') {
				WP_CLI::line((string) wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
				return;
			}
			if (is_array($data) && isset($data[0]) && is_array($data[0])) {
				WP_CLI\Utils\format_items('table', $data, array_keys($data[0]));
				return;
			}
			WP_CLI::success($text !== '' ? $text : (is_scalar($data) ? (string) $data : (string) wp_json_encode($data)));
		}

		private function result($r, array $assoc, string $text): void {
			if (is_wp_error($r)) {
				foreach ($r->get_error_messages() as $m) {
					WP_CLI::warning($m);
				}
				WP_CLI::error('Nothing was saved.');
			}
			$this->out(array('ok' => true, 'result' => $r), $assoc, $text);
		}

		/**
		 * Initialise or finish a clean client setup.
		 *
		 * ## OPTIONS
		 * <action>
		 * [<preset>]
		 * [--hero=<layout>]
		 * [--home=<layout>]
		 * [--about=<layout>]
		 * [--contact=<layout>]
		 */
		public function provision(array $args, array $assoc): void {
			switch ($args[0]) {
				case 'start':
					$result = TT_Provisioning::start();
					break;
				case 'select':
					$result = TT_Provisioning::select($args[1] ?? '', array(
						'home.heroStyle' => $assoc['hero'] ?? '',
						'home.composition' => $assoc['home'] ?? '',
						'about.layout' => $assoc['about'] ?? '',
						'contact.layout' => $assoc['contact'] ?? '',
					));
					break;
				case 'finish':
					$result = TT_Provisioning::finish();
					break;
				default:
					WP_CLI::error('Use start, select or finish.');
					return;
			}
			$this->result($result, $assoc, 'Client setup saved.');
		}

		/**
		 * Looks: `look list`, `look apply <key>`.
		 *
		 * ## OPTIONS
		 * <action>
		 * [<key>]
		 * [--format=<format>]
		 */
		public function look(array $args, array $assoc): void {
			if (($args[0] ?? '') === 'list') {
				$rows = array();
				foreach (TT_Looks::all() as $l) {
					$rows[] = array('key' => $l['key'], 'label' => $l['label'], 'hero' => $l['heroStyle'] ?? '');
				}
				$this->out($rows, $assoc);
				return;
			}
			$this->guard();
			$this->result(TT_Setup::look_apply((string) ($args[1] ?? '')), $assoc, 'Look applied.');
		}

		/**
		 * Content: `content schema`, `content get <path>`, `content set <path> <value>`, `content import <file.json>`.
		 *
		 * ## OPTIONS
		 * <action>
		 * [<path>]
		 * [<value>]
		 * [--format=<format>]
		 */
		public function content(array $args, array $assoc): void {
			$look = TT_Store::look();
			switch ($args[0] ?? '') {
				case 'schema':
					if (!$look) {
						WP_CLI::error('Apply a look first.');
					}
					$rows = array();
					foreach (TT_Schema::fields($look['key']) as $key => $f) {
						$v = strpos($key, '*') === false ? TT_Store::value($key) : null;
						$rows[] = array('path' => $key, 'type' => $f['type'], 'label' => $f['label'] ?? $key, 'value' => is_scalar($v) ? (string) $v : '');
					}
					$this->out($rows, $assoc);
					return;
				case 'get':
					$this->out(array('path' => $args[1] ?? '', 'value' => TT_Store::value((string) ($args[1] ?? ''))), $assoc);
					return;
				case 'set':
					$this->guard();
					$this->result(TT_Setup::import(array((string) ($args[1] ?? '') => (string) ($args[2] ?? ''))), $assoc, 'Saved.');
					return;
				case 'import':
					$this->guard();
					$map = json_decode((string) @file_get_contents((string) ($args[1] ?? '')), true);
					if (!is_array($map)) {
						WP_CLI::error('Give a JSON file with a flat {"path": value} map.');
					}
					$this->result(TT_Setup::import($map), $assoc, 'Imported.');
					return;
			}
			WP_CLI::error('Use schema, get, set or import.');
		}

		/**
		 * Media: `media import <file|url> --to=<path|product:<slug>[:cut]> [--alt=<alt>]`.
		 *
		 * ## OPTIONS
		 * <action>
		 * <source>
		 * --to=<to>
		 * [--alt=<alt>]
		 * [--format=<format>]
		 */
		public function media(array $args, array $assoc): void {
			$this->guard();
			$to = (string) $assoc['to'];
			if ($to === 'about.image') {
				$to = 'about.img';
			}
			$product = null;
			$parts = explode(':', $to);
			if ($parts[0] === 'product') {
				$product = get_page_by_path($parts[1] ?? '', OBJECT, 'product');
				if (!$product || (isset($parts[2]) && $parts[2] !== 'cut') || count($parts) > 3) {
					WP_CLI::error('Use an existing product slug with product:<slug> or product:<slug>:cut.');
				}
			} else {
				$look = TT_Store::look();
				$field = $look ? (TT_Schema::fields($look['key'])[TT_Schema::key_for($to)] ?? null) : null;
				if (($field['type'] ?? '') !== 'image') {
					WP_CLI::error(sprintf('No editable image field called %s.', $to));
				}
			}
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$src = (string) ($args[1] ?? '');
			if (preg_match('#^https?://#i', $src)) {
				$tmp = download_url($src);
				if (is_wp_error($tmp)) {
					WP_CLI::error($tmp->get_error_message());
				}
				$name = basename((string) wp_parse_url($src, PHP_URL_PATH));
			} else {
				if (!is_readable($src)) {
					WP_CLI::error('Cannot read ' . $src);
				}
				$tmp = wp_tempnam($src);
				copy($src, $tmp);
				$name = basename($src);
			}
			$id = media_handle_sideload(array('name' => $name, 'tmp_name' => $tmp), 0, (string) ($assoc['alt'] ?? ''));
			if (is_wp_error($id)) {
				@unlink($tmp);
				WP_CLI::error($id->get_error_message());
			}
			if (!empty($assoc['alt'])) {
				update_post_meta($id, '_wp_attachment_image_alt', sanitize_text_field((string) $assoc['alt']));
			}
			if ($product) {
				if (($parts[2] ?? '') === 'cut') {
					update_post_meta($product->ID, '_tt_cut_id', $id);
				} else {
					set_post_thumbnail($product->ID, $id);
				}
				TT_Menu_Source::flush();
				$this->out(array('ok' => true, 'attachment' => $id), $assoc, 'Image set on ' . $parts[1] . '.');
				return;
			}
			$result = TT_Setup::import(array($to => (string) $id));
			if (is_wp_error($result)) {
				wp_delete_attachment($id, true);
			}
			$this->result($result, $assoc, 'Image set at ' . $to . '.');
		}

		/**
		 * Menu: `menu import <file.json|csv> [--replace-starter]`, `menu starter <key> [--yes]`.
		 *
		 * ## OPTIONS
		 * <action>
		 * <source>
		 * [--replace-starter]
		 * [--yes]
		 * [--format=<format>]
		 */
		public function menu(array $args, array $assoc): void {
			$this->guard();
			if (!class_exists('WooCommerce')) {
				WP_CLI::error('WooCommerce is not active.');
			}
			if (($args[0] ?? '') === 'starter') {
				$this->out(self::starter((string) ($args[1] ?? ''), !empty($assoc['yes'])), $assoc, 'Starter menu loaded.');
				return;
			}
			$file = (string) ($args[1] ?? '');
			$rows = array();
			if (preg_match('/\.csv$/i', $file)) {
				$fh = is_readable($file) ? fopen($file, 'r') : false;
				if ($fh) {
					$head = fgetcsv($fh, 0, ',', '"', '');
					while ($head && ($row = fgetcsv($fh, 0, ',', '"', '')) !== false) {
						if ($row === array(null)) {
							continue;
						}
						if (count($row) > count($head)) {
							fclose($fh);
							WP_CLI::error('A CSV row has more fields than its header.');
						}
						$rows[] = array_combine($head, array_pad($row, count($head), ''));
					}
					fclose($fh);
				}
			} else {
				$rows = json_decode((string) @file_get_contents($file), true);
			}
			if (!is_array($rows) || !$rows) {
				WP_CLI::error('Give a JSON array or a CSV with a header row.');
			}
			$results = array();
			$imported = array();
			$has_errors = false;
			foreach (array_chunk($rows, TTOS_Import::BATCH_SIZE) as $batch) {
				$saved = array();
				$result = TTOS_Import::import_menu($batch, $saved);
				$results[] = $result;
				$has_errors = $has_errors || !empty($result['errors']);
				foreach ($saved as $index => $pid) {
					$imported[$pid] = true;
					$row = $batch[$index];
					if (isset($row['badge']) && is_scalar($row['badge'])) {
						update_post_meta($pid, '_ttos_badges', sanitize_text_field((string) $row['badge']));
					}
					if (isset($row['word']) && is_scalar($row['word'])) {
						update_post_meta($pid, '_tt_hero_word', sanitize_text_field((string) $row['word']));
					}
				}
			}
			if (!$has_errors && $imported && !empty($assoc['replace-starter'])) {
				$starters = get_posts(array('post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_tt_starter'));
				foreach ($starters as $pid) {
					if (isset($imported[$pid])) {
						delete_post_meta($pid, '_tt_starter');
					} elseif (!wp_trash_post((int) $pid)) {
						$has_errors = true;
						WP_CLI::warning(sprintf('Could not remove starter product %d.', $pid));
					}
				}
			}
			TT_Menu_Source::flush();
			if ($has_errors || !$imported) {
				$this->out($results, $assoc);
				WP_CLI::error('Menu import did not finish. Check the row results. Fix any rejected rows and retry.');
			}
			$this->out($results, $assoc, 'Menu imported.');
		}

		/** Load a look's demo menu as WooCommerce products marked _tt_starter, with its bundled photos and cut-outs. */
		private static function starter(string $key, bool $force): array {
			$look = TT_Looks::get($key);
			if (!$look) {
				WP_CLI::error('There is no look called ' . $key);
			}
			$real = get_posts(array('post_type' => 'product', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_query' => array(array('key' => '_tt_starter', 'compare' => 'NOT EXISTS'))));
			if ($real && !$force) {
				WP_CLI::error('This site already has real dishes. Add --yes to load the demo menu next to them.');
			}
			foreach (get_posts(array('post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_tt_starter')) as $pid) {
				wp_delete_post((int) $pid, true);
			}
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$cats = array();
			foreach ((array) $look['menu']['categories'] as $c) {
				$t = term_exists((string) $c[0], 'product_cat');
				if (!$t) {
					$t = wp_insert_term((string) $c[1], 'product_cat', array('slug' => (string) $c[0], 'description' => (string) ($c[2] ?? '')));
				}
				$cats[$c[0]] = is_array($t) ? (int) $t['term_id'] : (int) $t;
			}
			$n = 0;
			foreach ((array) $look['menu']['items'] as $i => $it) {
				$p = new WC_Product_Simple();
				$p->set_name((string) $it['name']);
				$p->set_slug((string) $it['id']);
				$p->set_regular_price(number_format($it['price'] / 100, 2, '.', ''));
				$p->set_short_description((string) ($it['desc'] ?? ''));
				$p->set_category_ids(array_filter(array($cats[$it['cat']] ?? 0)));
				$p->set_menu_order($i);
				$p->set_status('publish');
				$img = (string) ($it['img'] ?? '');
				if ($img !== '') {
					$p->set_image_id(self::bundled($img));
				}
				$pid = $p->save();
				update_post_meta($pid, '_tt_starter', '1');
				update_post_meta($pid, '_ttos_badges', (string) ($it['tag'] ?? ''));
				update_post_meta($pid, '_ttos_allergens', implode(',', (array) ($it['allergens'] ?? array())));
				$cut_image = TT_Menu_Source::bundled_cut($img);
				if ($cut_image !== '') {
					$cut = self::bundled($cut_image);
					if ($cut) {
						update_post_meta($pid, '_tt_cut_id', $cut);
					}
				}
				$n++;
			}
			TT_Menu_Source::flush();
			return array('ok' => true, 'look' => $key, 'dishes' => $n);
		}

		/** A bundled look image in the Media Library (imported once, reused by name). */
		private static function bundled(string $name): int {
			$file = '';
			foreach (array('', '.webp', '.jpg', '.png') as $ext) {
				$f = TT_Looks::dir() . 'img/' . $name . $ext;
				if (is_file($f)) {
					$file = $f;
					break;
				}
			}
			if ($file === '') {
				return 0;
			}
			$have = get_posts(array('post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_tt_bundled', 'meta_value' => basename($file)));
			if ($have) {
				return (int) $have[0];
			}
			$tmp = wp_tempnam($file);
			copy($file, $tmp);
			$id = media_handle_sideload(array('name' => basename($file), 'tmp_name' => $tmp), 0);
			if (is_wp_error($id)) {
				@unlink($tmp);
				return 0;
			}
			update_post_meta($id, '_tt_bundled', basename($file));
			return (int) $id;
		}

		/**
		 * Paid modules: `features list`, `features set <slug> on|off`.
		 *
		 * ## OPTIONS
		 * <action>
		 * [<slug>]
		 * [<state>]
		 * [--format=<format>]
		 */
		public function features(array $args, array $assoc): void {
			if (($args[0] ?? '') === 'list') {
				$rows = array();
				foreach (TTOS_Admin::module_catalog() as $slug => $m) {
					$rows[] = array('slug' => $slug, 'name' => $m['name'], 'on' => TTOS_Feature_Registry::enabled($slug) ? 'on' : 'off', 'toggleable' => !empty($m['toggleable']) ? 'yes' : 'no', 'status' => $m['status']);
				}
				$this->out($rows, $assoc);
				return;
			}
			$this->guard();
			$state = (string) ($args[2] ?? '');
			if (!in_array($state, array('on', 'off'), true)) {
				WP_CLI::error('Say on or off.');
			}
			$this->result(TT_Setup::feature((string) ($args[1] ?? ''), $state === 'on'), $assoc, 'Module ' . ($args[1] ?? '') . ' is ' . $state . '.');
		}

		/**
		 * Handover checklist: `setup check`.
		 *
		 * ## OPTIONS
		 * <action>
		 * [--format=<format>]
		 */
		public function setup(array $args, array $assoc): void {
			$items = TT_Setup::check();
			$guard = TT_Site_Guard::check();
			array_unshift($items, array('id' => 'domain', 'status' => is_wp_error($guard) ? 'fix' : 'ok', 'message' => is_wp_error($guard) ? $guard->get_error_message() : 'Running on ' . TT_Site_Guard::home_host() . '.'));
			$this->out($items, $assoc);
		}

		/**
		 * Give the owner access: `handover --owner-email=<email> [--name=<name>]`.
		 * Never sets or prints a password; prints a password-reset link.
		 *
		 * ## OPTIONS
		 * --owner-email=<email>
		 * [--name=<name>]
		 * [--format=<format>]
		 */
		public function handover(array $args, array $assoc): void {
			$this->guard();
			$email = sanitize_email((string) $assoc['owner-email']);
			if (!is_email($email)) {
				WP_CLI::error('Give a valid --owner-email.');
			}
			$user = get_user_by('email', $email);
			if (!$user) {
				$login = sanitize_user(strstr($email, '@', true), true) ?: 'owner';
				while (username_exists($login)) {
					$login .= wp_rand(1, 9);
				}
				$id = wp_insert_user(array('user_login' => $login, 'user_email' => $email, 'user_pass' => wp_generate_password(32, true, true), 'display_name' => (string) ($assoc['name'] ?? $login), 'role' => 'takeaway_owner'));
				if (is_wp_error($id)) {
					WP_CLI::error($id->get_error_message());
				}
				$user = get_userdata($id);
			} else {
				if (array_values($user->roles) !== array('takeaway_owner')) WP_CLI::error('This email belongs to another role. Review it before handover.');
				if (!empty($assoc['name'])) {
					wp_update_user(array('ID' => $user->ID, 'display_name' => (string) $assoc['name']));
				}
			}
			TTOS_Operations::update_section('handover', array_replace(TTOS_Operations::get('handover'), array(
				'client_mode' => '1', 'hide_wordpress_menus' => '1', 'show_woo_to_owner' => '1', 'owner_editor' => '1',
			)));
			$key_note = '';
			if ((string) get_option('ttos_module_lock_hash', '') === '') {
				$k = wp_generate_password(20, false, false);
				update_option('ttos_module_lock_hash', wp_hash_password($k), false);
				$key_note = $k;
			}
			$reset = get_password_reset_key($user);
			if (is_wp_error($reset)) {
				WP_CLI::error($reset->get_error_message());
			}
			$link = network_site_url('wp-login.php?action=rp&key=' . $reset . '&login=' . rawurlencode($user->user_login), 'login');
			$this->out(array('ok' => true, 'user' => $user->user_login, 'role' => 'takeaway_owner', 'reset_link' => $link, 'module_key' => $key_note !== '' ? $key_note : '(already set)'), $assoc, 'Owner ready. Send the reset link: ' . $link . ($key_note !== '' ? ' — module key (shown once, store it in the Inkfire vault): ' . $key_note : ''));
		}
	}
	WP_CLI::add_command('takeaway', 'TT_CLI');
}
