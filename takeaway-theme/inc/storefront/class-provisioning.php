<?php
/** Set up one clean starter using the same service from Launchpad and WP-CLI. */

defined('ABSPATH') || exit;

final class TT_Provisioning {
	const OPTION = 'tt_setup_state';
	const RECIPE = 'tt_client_recipe';
	const PAGE = 'takeaway-client-setup';

	public static function init(): void {
		add_action('admin_menu', array(__CLASS__, 'add_screen'), 31);
		add_filter('pre_option_ttos_ordering_paused', array(__CLASS__, 'pause_during_setup'));
		add_filter('option_ttos_production_settings', array(__CLASS__, 'production_settings'));
	}

	public static function state(): array {
		return (array) get_option(self::OPTION, array());
	}

	public static function pending(): bool {
		$state = self::state();
		return !empty($state['started']) && empty($state['completed']);
	}

	public static function pause_during_setup($paused) {
		return self::pending() ? '1' : $paused;
	}

	public static function production_settings($settings) {
		if (self::pending()) {
			$settings = (array) $settings;
			$settings['pause_enabled'] = '1';
		}
		return $settings;
	}

	private static function permitted() {
		if (ttheme_native_setup_selected()) {
			return new WP_Error('tt_setup_native', 'Use takeaway-os/setup-overview and Core commissioning for native locations.');
		}
		if (!current_user_can('manage_options') || (!(defined('WP_CLI') && WP_CLI) && !current_user_can('ttos_design_storefront'))) {
			return new WP_Error('tt_setup_cap', 'Only the site administrator can provision the storefront.');
		}
		$state = self::state();
		if (isset($state['host']) && $state['host'] !== TT_Site_Guard::home_host()) {
			return new WP_Error('tt_setup_host', 'Setup belongs to another domain.');
		}
		return TT_Site_Guard::check();
	}

	public static function has_client_data(): bool {
		return get_option('ttos_customer_profiles') || get_option('ttos_client_intake_index')
			|| (function_exists('get_users') && get_users(array('role'=>'customer','number'=>1,'fields'=>'ID')));
	}

	/** A deliberate clean-install action. Never resets a configured storefront. */
	public static function start() {
		$allowed = self::permitted();
		if (is_wp_error($allowed)) return $allowed;
		if (self::has_client_data()) return new WP_Error('tt_setup_customers', 'Customer or intake data detected. Start with a clean installation.');
		if (self::pending()) return true;
		if (self::state() || TT_Store::published()['look'] !== '' || !class_exists('WooCommerce') || !class_exists('TTOS_Page_Manager')) {
			return new WP_Error('tt_setup_start', 'A clean WordPress install with WooCommerce and Takeaway OS is required.');
		}
		if (wc_get_orders(array('limit' => 1, 'return' => 'ids')) || wc_get_products(array('limit' => 1, 'return' => 'ids'))) {
			return new WP_Error('tt_setup_data', 'This installation already contains shop data.');
		}
		TTOS_Production::set_paused(true);
		if (!add_option(self::OPTION, array('started' => gmdate('c'), 'host' => TT_Site_Guard::home_host()), '', false)) {
			return new WP_Error('tt_setup_save', 'Could not start setup. Reload and check the site.');
		}
		return true;
	}

	/** Pin the layout and style recipe for this client without seeding showroom data. */
	public static function select(string $key, array $choices) {
		$allowed = self::permitted();
		if (is_wp_error($allowed)) return $allowed;
		$catalogue = TT_Looks::all();
		if (!self::pending() || !isset($catalogue[$key])) {
			return new WP_Error('tt_setup_recipe', 'Choose a preset on an installation with setup in progress.');
		}
		$preset = $catalogue[$key];
		$recipe = array_intersect_key($preset, array_flip(array('key', 'label', 'brand', 'skin', 'skinVars', 'recipeVersion', 'ui')));
		$recipe['flags'] = array();
		unset($recipe['brand']['logo']);
		$font = $recipe['brand']['font'];
		$fallbacks = array('bargo' => 'bagel', 'bruge' => 'dmserif', 'davors' => 'spacegrotesk', 'delicio' => 'bagel', 'fastfood' => 'archivoblack', 'karage' => 'anton', 'orlando' => 'bricolage', 'pizano' => 'bungee', 'pizarie' => 'anton', 'qifolk' => 'lilita', 'ronce' => 'youngserif', 'snackback' => 'anton', 'yumie' => 'caprasimo');
		$file = $font === 'ronce' ? 'ronce.ttf' : $font . '.woff2';
		if (isset($fallbacks[$font]) && !is_file(get_template_directory() . '/assets/fonts/storefront/licensed/' . $file)) {
			$recipe['brand']['font'] = $fallbacks[$font];
		}
		foreach (TT_Layouts::FIELDS as $path => list($label, $options)) {
			$value = $choices[$path] ?? '';
			if ($value !== '' && !in_array($value, $options, true)) {
				return new WP_Error('tt_setup_layout', sprintf('Choose an available option for %s.', $label));
			}
			list($section, $field) = explode('.', $path, 2);
			$recipe['site'][$section][$field] = $value ?: TT_Layouts::choice($path, $preset['site'][$section][$field] ?? '');
		}
		$business = TTOS_Settings::business_profile();
		$recipe['brand']['name'] = $business['restaurant_name'] ?? get_bloginfo('name');
		$recipe['site']['home']['title'] = $recipe['brand']['name'];
		$recipe['site']['home']['tasterTitle'] = __('Popular dishes', 'takeaway-theme');
		$recipe['site']['home']['aboutTitle'] = __('Our story', 'takeaway-theme');
		$recipe['site']['home']['locTitle'] = __('Visit us', 'takeaway-theme');
		$recipe['site']['about']['title'] = __('About us', 'takeaway-theme');
		$recipe['site']['contact']['title'] = __('Contact', 'takeaway-theme');
		update_option(self::RECIPE, $recipe, false);
		if (!TT_Store::apply_look($key)) {
			return new WP_Error('tt_setup_save', 'The preset could not be applied.');
		}
		return true;
	}

	/** Preserve existing page IDs and Woo endpoint assignments whenever possible. */
	public static function finish() {
		$allowed = self::permitted();
		if (is_wp_error($allowed)) return $allowed;
		$state = self::state();
		if (!empty($state['completed'])) return true;
		$recipe = (array) get_option(self::RECIPE, array());
		if (!self::pending() || empty($recipe['key']) || $recipe['key'] !== TT_Store::published()['look'] || !class_exists('WooCommerce') || !class_exists('TTOS_Page_Manager')) {
			return new WP_Error('tt_setup_finish', 'Apply a design and activate WooCommerce and Takeaway OS before finishing setup.');
		}
		$business = TTOS_Settings::business_profile();
		foreach (array('restaurant_name', 'address_1', 'postcode', 'phone', 'email') as $field) {
			if (empty($business[$field])) {
				return new WP_Error('tt_setup_business', 'Complete the business details in Launchpad.');
			}
		}
		if (!wc_get_products(array('status' => 'publish', 'limit' => 1, 'return' => 'ids'))) {
			return new WP_Error('tt_setup_menu', 'Add at least one published product to the menu.');
		}
		if (get_posts(array('post_type' => 'product', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_tt_starter'))) {
			return new WP_Error('tt_setup_demo_product', 'Replace the sample menu before finishing the client setup.');
		}

		global $wpdb;
		$lock = 'tt-setup-' . md5($wpdb->options);
		if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $lock)) !== '1') {
			return new WP_Error('tt_setup_running', 'Another setup request is finalising these pages. Try again in a moment.');
		}
		try {
			foreach (array('menu' => 'shop', 'cart' => 'cart', 'checkout' => 'checkout', 'account' => 'myaccount') as $page => $woo) {
				$id = (int) get_option('woocommerce_' . $woo . '_page_id');
				if ($id > 0 && get_post_type($id) === 'page' && !get_option(TTOS_Page_Manager::option_name($page))) {
					update_option(TTOS_Page_Manager::option_name($page), $id, false);
				}
			}
			$pages = TTOS_Page_Manager::ensure_all('append');
			if (in_array(0, $pages, true)) {
				return new WP_Error('tt_setup_pages', 'Some storefront pages could not be generated. Retry after checking Setup Health.');
			}
			// Require accounts, with email-only registration available before checkout.
            $account_options = array(
                'woocommerce_enable_guest_checkout' => 'no',
                'woocommerce_enable_myaccount_registration' => 'yes',
                'woocommerce_registration_generate_username' => 'yes',
                'woocommerce_registration_generate_password' => 'yes',
            );
            $previous = array();
            $restore = static function () use (&$previous) {
                foreach ($previous as $option => $value) {
                    if ($value === null) delete_option($option);
                    else update_option($option, $value);
                }
            };
            foreach ($account_options as $option => $value) {
                $previous[$option] = get_option($option, null);
                update_option($option, $value);
                if ($value !== get_option($option)) {
                    $restore();
                    return new WP_Error('tt_setup_account', 'Check WooCommerce account settings and retry setup.');
                }
            }
            flush_rewrite_rules(false);
			$state['completed'] = gmdate('c');
			$state['pages'] = $pages;
			if (!update_option(self::OPTION, $state, false)) {
				$restore();
				return new WP_Error('tt_setup_save', 'Unable to mark setup complete. Check the database.');
			}
		} finally {
			$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
		}
		return true;
	}

	public static function add_screen(): void {
		if (!self::pending() || is_wp_error(self::permitted()) || get_option('tt_set_plan')) return;
		$hook = add_submenu_page('takeaway-os', 'Client setup', 'Client setup', 'manage_options', self::PAGE, array(__CLASS__, 'screen'));
		if ($hook) add_action('load-' . $hook, array(__CLASS__, 'save_screen'));
	}

	public static function save_screen(): void {
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || is_wp_error(self::permitted()) || get_option('tt_set_plan')) return;
		check_admin_referer(self::PAGE);
		$action = sanitize_key(is_string($_POST['setup_action'] ?? null) ? wp_unslash($_POST['setup_action']) : '');
		$look = sanitize_key(is_string($_POST['look'] ?? null) ? wp_unslash($_POST['look']) : '');
		$choices = array();
		foreach (TT_Layouts::FIELDS as $path => $field) {
			$value = $_POST['layout'][$path] ?? '';
			$choices[$path] = is_string($value) ? sanitize_key(wp_unslash($value)) : '';
		}
		$result = $action === 'finish' ? self::finish() : self::select($look, $choices);
		if (is_wp_error($result)) {
			add_settings_error(self::PAGE, $result->get_error_code(), $result->get_error_message());
			return;
		}
		$page = $action === 'finish' ? 'takeaway-os-launchpad' : self::PAGE;
		wp_safe_redirect(add_query_arg('page', $page, admin_url('admin.php')));
		exit;
	}

	public static function screen(): void {
		if (is_wp_error(self::permitted()) || !self::pending()) return;
		$recipe = (array) get_option(self::RECIPE, array());
		?>
		<div class="wrap">
			<h1>Set up a client storefront</h1>
			<?php foreach (get_settings_errors(self::PAGE) as $notice) : ?>
				<p role="alert"><strong><?php echo esc_html($notice['message']); ?></strong></p>
			<?php endforeach; ?>
			<h2>1. Choose a preset and page layouts</h2>
			<form method="post">
				<?php wp_nonce_field(self::PAGE); ?>
				<label for="tt-client-look">Preset</label>
				<select id="tt-client-look" name="look" required>
					<option value="">Choose a preset</option>
					<?php foreach (TT_Looks::all() as $key => $look) : ?>
						<option value="<?php echo esc_attr($key); ?>" <?php selected($key, $recipe['key'] ?? ''); ?>><?php echo esc_html($look['label']); ?></option>
					<?php endforeach; ?>
				</select>
				<?php foreach (TT_Layouts::FIELDS as $path => list($label, $options)) : ?>
					<p><label for="<?php echo esc_attr($path); ?>"><?php echo esc_html($label); ?></label>
					<select name="layout[<?php echo esc_attr($path); ?>]" id="<?php echo esc_attr($path); ?>">
						<option value="">Preset default</option>
						<?php foreach ($options as $option) : ?>
							<option value="<?php echo esc_attr($option); ?>" <?php selected($option, TT_Schema::dig($recipe['site'] ?? array(), $path)); ?>><?php echo esc_html(ucfirst(str_replace('-', ' ', $option))); ?></option>
						<?php endforeach; ?>
					</select></p>
				<?php endforeach; ?>
				<?php submit_button('Save design', 'primary', 'submit', false); ?>
			</form>
			<h2>2. Add shop details and menu</h2>
			<p>Use Launchpad for branding, hours, delivery, menu, features and payments. Edit the storefront to add the shop’s photos and page copy.</p>
			<p><a href="<?php echo esc_url(admin_url('admin.php?page=takeaway-os-launchpad')); ?>">Open Launchpad</a>
				<?php if ($recipe) : ?> · <a href="<?php echo esc_url(home_url('/')); ?>">Preview storefront</a><?php endif; ?>
			</p>
			<h2>3. Finalise the pages</h2>
			<p>Ordering remains paused until you complete the launch checks and switch it on.</p>
			<form method="post">
				<?php wp_nonce_field(self::PAGE); ?>
				<input type="hidden" name="setup_action" value="finish">
				<?php submit_button('Finish setup', 'primary', 'submit', false); ?>
			</form>
		</div>
		<?php
	}
}
