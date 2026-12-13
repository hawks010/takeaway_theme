<?php
/**
 * WordPress admin controls for an applied storefront.
 *
 * @package TakeawayTheme
 */

defined('ABSPATH') || exit;

final class TT_Storefront_Admin {
	const PAGE = 'takeaway-storefront';
	const PREVIEW_PAGE = 'takeaway-master-preview';

	public static function init(): void {
		add_action('admin_menu', array(__CLASS__, 'menu'), 30);
		add_action('admin_bar_menu', array(__CLASS__, 'admin_bar'), 80);
	}

	public static function url(string $path = ''): string {
		return add_query_arg(array('page' => self::PAGE, 'field' => $path), admin_url('admin.php'));
	}

	public static function menu(): void {
		if (TT_Store::master_preview_host() && current_user_can('manage_options')) {
			$label = __('Preset preview', 'takeaway-theme');
			$hook = add_submenu_page('takeaway-os', $label, $label, 'manage_options', self::PREVIEW_PAGE, array(__CLASS__, 'render_preview'));
			add_action('load-' . $hook, array(__CLASS__, 'save_preview'));
		}
		if (!TT_Store::look() || !TT_Schema::can_design()) {
			return;
		}
		$cap = current_user_can(TT_Schema::CAP) ? TT_Schema::CAP : 'edit_theme_options';
		$parent = current_user_can('ttos_access') ? 'takeaway-os' : 'themes.php';
		$label = __('Storefront content', 'takeaway-theme');
		$hook = add_submenu_page($parent, $label, $label, $cap, self::PAGE, array(__CLASS__, 'render'));
		add_action('load-' . $hook, array(__CLASS__, 'save'));
	}

	public static function save_preview(): void {
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !TT_Store::master_preview_host() || !current_user_can('manage_options')) {
			return;
		}
		check_admin_referer(self::PREVIEW_PAGE);
		$key = sanitize_key(self::request_string($_POST, 'look'));
		if (!TT_Looks::get($key)) {
			wp_die(esc_html__('Choose an available preset.', 'takeaway-theme'), '', array('response' => 400));
		}
		update_user_meta(get_current_user_id(), 'tt_master_preview_look', $key);
		wp_safe_redirect(home_url('/'));
		exit;
	}

	public static function render_preview(): void {
		if (!TT_Store::master_preview_host() || !current_user_can('manage_options')) {
			return;
		}
		$looks = array('foundation' => TT_Looks::get('foundation')) + TT_Looks::all();
		$selected = TT_Store::master_preview_key();
		?>
		<div class="wrap">
			<h1><?php esc_html_e('Preset preview', 'takeaway-theme'); ?></h1>
			<p><?php esc_html_e('Preview a design on this development site using your signed-in account.', 'takeaway-theme'); ?></p>
			<form method="post">
				<?php wp_nonce_field(self::PREVIEW_PAGE); ?>
				<label for="tt-master-look"><?php esc_html_e('Choose a design', 'takeaway-theme'); ?></label>
				<select name="look" id="tt-master-look">
					<?php foreach ($looks as $key => $look) : ?>
						<option value="<?php echo esc_attr($key); ?>" <?php selected($selected, $key); ?>><?php echo esc_html($look['label']); ?></option>
					<?php endforeach; ?>
				</select>
				<?php submit_button(__('Preview design', 'takeaway-theme')); ?>
			</form>
		</div>
		<?php
	}

	/** Edit storefront opens the on-page editor (the home page from wp-admin, the current page on the site). */
	public static function admin_bar($bar): void {
		if (!TT_Editor_API::permission()) {
			return;
		}
		$on_site = !is_admin() && class_exists('TT_Routes') && TT_Routes::view() !== '';
		$href = class_exists('TT_Editor_API') && class_exists('TTOS_Content_Drafts')
			? TT_Editor_API::edit_url($on_site ? remove_query_arg(array('ttos_preview', 'tt_edit')) : home_url('/'))
			: self::url();
		$bar->add_node(array('id' => self::PAGE, 'title' => __('Edit site', 'takeaway-theme'), 'href' => $href));
		if (TT_Schema::can_design()) {
			$bar->add_node(array('id' => self::PAGE . '-setup', 'title' => __('Inkfire builder', 'takeaway-theme'), 'href' => TT_Editor_API::edit_url($href, true)));
		}
	}

	public static function save(): void {
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
			return;
		}
		if (!TT_Schema::can_design()) {
			wp_die(esc_html__('You do not have permission to edit the storefront.', 'takeaway-theme'), '', array('response' => 403));
		}
		check_admin_referer(self::PAGE);
		$guard = TT_Site_Guard::check();
		if (is_wp_error($guard)) {
			add_settings_error(self::PAGE, 'site', $guard->get_error_message());
			return;
		}
		$path = self::request_string($_POST, 'field');
		$look = TT_Store::look();
		$field = $look ? (TT_Schema::fields($look['key'])[TT_Schema::key_for($path)] ?? null) : null;
		if (!$field) {
			add_settings_error(self::PAGE, 'field', __('Choose a storefront field.', 'takeaway-theme'));
			return;
		}
		$value = self::request_string($_POST, 'value');
		if ($field['type'] === 'list') {
			$value = json_decode($value, true);
		}
		if ($field['type'] === 'image' && !empty($_FILES['photo']['name'])) {
			if (!current_user_can('upload_files')) {
				wp_die(esc_html__('You do not have permission to upload images.', 'takeaway-theme'), '', array('response' => 403));
			}
			$value = media_handle_upload('photo', 0, array(), array(
				'test_form' => false,
				'mimes' => array_intersect_key(get_allowed_mime_types(), array_flip(array('jpg|jpeg|jpe', 'png', 'gif', 'webp', 'avif'))),
			));
			if (is_wp_error($value)) {
				add_settings_error(self::PAGE, 'media', $value->get_error_message());
				return;
			}
		}

		// Owner edits are drafts, like the storefront editor. Opening times and the map pin are
		// Takeaway OS settings with no draft, so those save straight away.
		$draft = class_exists('TTOS_Content_Drafts') && $path !== 'biz.hours' && strpos($path, 'biz.map.') !== 0;
		$result = TT_Store::set($path, $value, $draft);
		if (is_wp_error($result)) {
			add_settings_error(self::PAGE, 'save', $result->get_error_message());
			return;
		}
		wp_safe_redirect(add_query_arg('saved', $draft ? 'draft' : '1', self::url($path)));
		exit;
	}

	public static function render(): void {
		$look = TT_Store::look();
		if (!$look || !TT_Schema::can_design()) {
			return;
		}

		$fields = TT_Schema::fields($look['key']);
		$path = self::request_string($_GET, 'field') ?: 'home.title';
		$field = $fields[TT_Schema::key_for($path)] ?? $fields['home.title'];
		if (!isset($fields[TT_Schema::key_for($path)])) {
			$path = 'home.title';
		}
		$options = array();
		foreach ($fields as $key => $definition) {
			if (strpos($key, '*') === false) {
				$options[$definition['group']][$key] = $definition['label'];
			}
		}
		$value = TT_Store::value($path) ?? $field['default'];
		?>
		<div class="wrap">
			<h1><?php esc_html_e('Storefront content', 'takeaway-theme'); ?></h1>
			<?php if (self::request_string($_GET, 'saved') === '1') : ?>
				<p role="status"><?php esc_html_e('Storefront updated.', 'takeaway-theme'); ?></p>
			<?php elseif (self::request_string($_GET, 'saved') === 'draft') : ?>
				<p role="status"><?php esc_html_e('Saved as a draft. Preview and publish it from the storefront editor or Website content in the Takeaway Manager.', 'takeaway-theme'); ?></p>
			<?php endif; ?>
			<?php foreach (get_settings_errors(self::PAGE) as $error) : ?>
				<p role="alert"><?php echo esc_html($error['message']); ?></p>
			<?php endforeach; ?>
			<form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
				<input type="hidden" name="page" value="<?php echo esc_attr(self::PAGE); ?>">
				<label for="tt-storefront-field"><?php esc_html_e('Field', 'takeaway-theme'); ?></label>
				<select id="tt-storefront-field" name="field">
					<?php if (strpos(TT_Schema::key_for($path), '*') !== false) : ?>
						<option value="<?php echo esc_attr($path); ?>" selected><?php echo esc_html($field['label']); ?></option>
					<?php endif; ?>
					<?php foreach ($options as $group => $entries) : ?>
						<optgroup label="<?php echo esc_attr(ucfirst($group)); ?>">
							<?php foreach ($entries as $key => $label) : ?>
								<option value="<?php echo esc_attr($key); ?>" <?php selected($path, $key); ?>><?php echo esc_html($label); ?></option>
							<?php endforeach; ?>
						</optgroup>
					<?php endforeach; ?>
				</select>
				<button class="button"><?php esc_html_e('Open field', 'takeaway-theme'); ?></button>
			</form>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url(self::url($path)); ?>">
				<?php wp_nonce_field(self::PAGE); ?>
				<input type="hidden" name="field" value="<?php echo esc_attr($path); ?>">
				<p><label for="tt-storefront-value"><strong><?php echo esc_html($field['label']); ?></strong></label></p>
				<?php self::input($field, $value); ?>
				<?php submit_button(__('Save field', 'takeaway-theme')); ?>
			</form>
		</div>
		<?php
	}

	private static function input(array $field, $value): void {
		if ($field['type'] === 'toggle' || $field['type'] === 'choice') {
			$choices = $field['type'] === 'toggle' ? array('1' => __('Show', 'takeaway-theme'), '0' => __('Hide', 'takeaway-theme')) : array_combine($field['options'], $field['options']);
			echo '<select id="tt-storefront-value" name="value">';
			foreach ($choices as $key => $label) {
				$label = $field['group'] === 'layouts' ? ucfirst(str_replace('-', ' ', $label)) : $label;
				echo '<option value="' . esc_attr((string) $key) . '"' . selected((string) (is_bool($value) ? (int) $value : $value), (string) $key, false) . '>' . esc_html($label) . '</option>';
			}
			echo '</select>';
			return;
		}
		if ($field['type'] === 'list' || $field['type'] === 'textarea') {
			$text = $field['type'] === 'list' ? wp_json_encode($value ?? array(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : (string) $value;
			echo '<textarea id="tt-storefront-value" name="value" class="large-text" rows="8">' . esc_textarea($text) . '</textarea>';
			return;
		}
		echo '<input type="text" id="tt-storefront-value" name="value" class="regular-text" value="' . esc_attr(is_scalar($value) ? (string) $value : '') . '">';
		if ($field['type'] === 'image' && current_user_can('upload_files')) {
			echo '<p><label for="tt-storefront-photo">' . esc_html__('Upload an image', 'takeaway-theme') . '</label> <input id="tt-storefront-photo" type="file" name="photo" accept="image/jpeg,image/png,image/gif,image/webp,image/avif"></p>';
		}
	}

	private static function request_string(array $request, string $key): string {
		return isset($request[$key]) && is_string($request[$key]) ? wp_unslash($request[$key]) : '';
	}
}
