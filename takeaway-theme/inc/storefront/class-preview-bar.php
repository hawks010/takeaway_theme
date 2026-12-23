<?php
/**
 * Preset switcher for Inkfire's design review. Administrators on a master site only:
 * customers and client sites never receive this markup.
 *
 * @package TakeawayTheme
 */

defined('ABSPATH') || exit;

final class TT_Preview_Bar {
	const ACTION = 'tt_preview_preset';

	public static function init(): void {
		add_action('admin_post_' . self::ACTION, array(__CLASS__, 'save'));
		add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'), 30);
		add_action('wp_footer', array(__CLASS__, 'render'), 30);
	}

	private static function allowed(): bool {
		return current_user_can('manage_options') && TT_Store::master_preview_host();
	}

	private static function visible(): bool {
		return !is_admin() && self::allowed() && TT_Store::look() && TT_Routes::view() !== ''
			&& !isset($_GET['tt_edit']) && !isset($_GET['ttos_preview']);
	}

	private static function looks(): array {
		return array_filter(array('foundation' => TT_Looks::get('foundation')) + TT_Looks::all());
	}

	/** Remember the design for this administrator only, then return to the same page. */
	public static function save(): void {
		if (!self::allowed()) {
			wp_die(esc_html__('You cannot preview presets here.', 'takeaway-theme'), '', array('response' => 403));
		}
		check_admin_referer(self::ACTION);
		$posted = $_POST['step'] ?? $_POST['look'] ?? '';
		$key = is_string($posted) ? sanitize_key(wp_unslash($posted)) : '';
		if (!isset(self::looks()[$key])) {
			wp_die(esc_html__('Choose an available preset.', 'takeaway-theme'), '', array('response' => 400));
		}
		update_user_meta(get_current_user_id(), 'tt_master_preview_look', $key);
		$back = is_string($_POST['back'] ?? null) ? wp_unslash($_POST['back']) : '/';
		wp_safe_redirect(remove_query_arg('tt_look', $back), 303);
		exit;
	}

	public static function enqueue(): void {
		if (!self::visible()) {
			return;
		}
		$file = '/assets/css/preview-bar.css';
		wp_enqueue_style('tt-preview-bar', get_template_directory_uri() . $file, array(), (string) filemtime(get_template_directory() . $file));
	}

	/** Keep a ?tt_look= link on the same design as the visitor moves between pages. */
	private static function link(string $path): string {
		$url = home_url($path);
		return isset($_GET['tt_look']) ? add_query_arg('tt_look', TT_Store::look()['key'], $url) : $url;
	}

	public static function render(): void {
		if (!self::visible()) {
			return;
		}
		$looks = self::looks();
		$keys = array_keys($looks);
		$current = (string) TT_Store::look()['key'];
		$at = array_search($current, $keys, true);
		$at = $at === false ? 0 : $at;
		$count = count($keys);
		$previous = $keys[($at + $count - 1) % $count];
		$next = $keys[($at + 1) % $count];
		$view = TT_Routes::view();
		$pages = array(
			'home'    => array(__('Home', 'takeaway-theme'), '/'),
			'menu'    => array(__('Menu', 'takeaway-theme'), '/menu/'),
			'about'   => array(__('About', 'takeaway-theme'), '/about/'),
			'contact' => array(__('Contact', 'takeaway-theme'), '/takeaway-contact/'),
		);
		$back = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/';
		$tools = array(
			__('Owner', 'takeaway-theme')     => admin_url('admin.php?page=takeaway-os'),
			__('Kitchen', 'takeaway-theme')   => admin_url('admin.php?page=takeaway-os') . '#kitchen',
			__('Driver', 'takeaway-theme')    => home_url('/driver/'),
			__('Edit site', 'takeaway-theme') => TT_Editor_API::edit_url(self::link('/')),
		);
		if (!class_exists('TTOS_Drivers') || !current_user_can(TTOS_Drivers::CAP)) {
			unset($tools[__('Driver', 'takeaway-theme')]);
		}
		?>
		<nav class="tt-preview-bar" aria-label="<?php esc_attr_e('Preset preview', 'takeaway-theme'); ?>">
			<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" autocomplete="off">
				<input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>">
				<input type="hidden" name="back" value="<?php echo esc_attr($back); ?>">
				<?php wp_nonce_field(self::ACTION, '_wpnonce', false); ?>
				<button type="submit" name="step" value="<?php echo esc_attr($previous); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: preset name */ __('Previous preset: %s', 'takeaway-theme'), $looks[$previous]['label'])); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg></button>
				<label class="tt-preview-bar__pick">
					<span class="screen-reader-text"><?php esc_html_e('Preset, opens when chosen', 'takeaway-theme'); ?></span>
					<select name="look" autocomplete="off" data-look-picker>
						<?php foreach ($looks as $key => $look) : ?>
							<option value="<?php echo esc_attr($key); ?>" <?php selected($current, $key); ?>><?php echo esc_html($look['label']); ?></option>
						<?php endforeach; ?>
					</select>
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
				</label>
				<button type="submit" name="step" value="<?php echo esc_attr($next); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: preset name */ __('Next preset: %s', 'takeaway-theme'), $looks[$next]['label'])); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg></button>
			</form>
			<div class="tt-preview-bar__pages">
				<?php foreach ($pages as $key => list($label, $path)) : ?>
					<a href="<?php echo esc_url(self::link($path)); ?>"<?php echo $view === $key ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a>
				<?php endforeach; ?>
			</div>
			<?php foreach ($tools as $label => $url) : ?>
				<a class="tt-preview-bar__tool" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
			<?php endforeach; ?>
		</nav>
		<script>/* Mouse picks open at once; keyboard users choose, then press Enter. */(()=>{const s=document.querySelector('[data-look-picker]');if(!s)return;let typed=false;const go=()=>{s.form.submit()};s.addEventListener('keydown',e=>{if(e.key==='Enter'&&typed){e.preventDefault();go()}else if(e.key!=='Tab')typed=true});s.addEventListener('pointerdown',()=>{typed=false});s.addEventListener('change',()=>{if(!typed)go()});s.addEventListener('blur',()=>{typed=false})})()</script>
		<?php if (isset($_GET['tt_look'])) : ?>
			<script>
			/* A ?tt_look= preview keeps its preset on every link and search, so one tab shows one shop. */
			(look => {
				const keep = url => url.origin === location.origin && !/\/wp-(admin|login)|logout/.test(url.pathname);
				const carry = event => {
					const link = event.target.closest?.('a[href]');
					if (!link || link.getAttribute('href').startsWith('#')) return;
					const url = new URL(link.href, location.href);
					if (!keep(url) || url.searchParams.has('tt_look')) return;
					url.searchParams.set('tt_look', look);
					link.href = url.href;
				};
				for (const type of ['pointerdown', 'focusin', 'click']) document.addEventListener(type, carry, true);
				document.addEventListener('submit', event => {
					const form = event.target;
					if (form.method !== 'get' || form.elements.tt_look || !keep(new URL(form.action, location.href))) return;
					form.append(Object.assign(document.createElement('input'), { type: 'hidden', name: 'tt_look', value: look }));
				}, true);
			})(<?php echo wp_json_encode($current); ?>);
			</script>
		<?php endif; ?>
		<?php
	}
}
