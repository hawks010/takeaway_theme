<?php

defined('ABSPATH') || exit;

/**
 * "Pick this look" enquiries: stored as a private post type, listed under Showroom leads,
 * emailed to the site's notify address. Phase 4 moves these into the Takeaway OS CRM.
 */
final class TSR_Leads {
	const CPT = 'tsr_lead';
	const NS = 'takeaway-showroom/v1';
	const ENQUIRY_ROUTE = '/enquiry';
	const MIN_SECONDS = 3;
	const MAX_AGE = 14 * DAY_IN_SECONDS;
	const RATE_LIMIT = 5;

	/** @var array<string, string> */
	const STATUSES = array(
		'new'       => 'New',
		'contacted' => 'Contacted',
		'call'      => 'Call booked',
		'won'       => 'Won',
		'lost'      => 'Not now',
	);

	public static function hooks(): void {
		add_action('init', array(__CLASS__, 'register'));
		add_filter('user_has_cap', array(__CLASS__, 'grant_caps'), 10, 1);
		add_action('rest_api_init', array(__CLASS__, 'routes'));
		add_action('add_meta_boxes_' . self::CPT, array(__CLASS__, 'meta_boxes'));
		add_action('save_post_' . self::CPT, array(__CLASS__, 'save_status'), 10, 2);
		add_filter('manage_' . self::CPT . '_posts_columns', array(__CLASS__, 'columns'));
		add_action('manage_' . self::CPT . '_posts_custom_column', array(__CLASS__, 'column'), 10, 2);
	}

	public static function register(): void {
		register_post_type(self::CPT, array(
			'labels'          => array(
				'name'          => 'Showroom leads',
				'singular_name' => 'Showroom lead',
				'menu_name'     => 'Showroom leads',
				'edit_item'     => 'Lead',
				'all_items'     => 'All leads',
				'not_found'     => 'No leads yet. They appear here when someone picks a look on the showroom.',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'show_in_rest'    => false,
			'menu_icon'       => 'dashicons-store',
			'menu_position'   => 26,
			'supports'        => array('title'),
			'capability_type' => array('tsr_lead', 'tsr_leads'),
			'map_meta_cap'    => true,
			'capabilities'    => array('create_posts' => 'do_not_allow'),
		));
	}

	/** Anyone who can manage the site can see and update leads; nobody else can. */
	public static function grant_caps(array $allcaps): array {
		if (!empty($allcaps['manage_options'])) {
			foreach (array('edit', 'edit_others', 'edit_private', 'edit_published', 'publish', 'read_private', 'delete', 'delete_others', 'delete_private', 'delete_published') as $c) {
				$allcaps[$c . '_tsr_leads'] = true;
			}
		}
		return $allcaps;
	}

	/* ---------- Public endpoint ---------- */

	public static function routes(): void {
		$args = array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array(__CLASS__, 'create'),
			'permission_callback' => '__return_true', // Public form: protected by a signed timer, honeypot and rate limit.
		);
		register_rest_route(self::NS, '/lead', $args); // Older open tabs and cached showroom forms.
		register_rest_route(self::NS, self::ENQUIRY_ROUTE, $args);
	}

	/** Signed render time, so the form works from cached pages without a nonce. */
	public static function form_token(): string {
		$t = (string) time();
		return $t . '.' . substr(wp_hash('tsr_lead|' . $t), 0, 20);
	}

	private static function token_ok(string $token): bool {
		$parts = explode('.', $token);
		if (count($parts) !== 2 || !ctype_digit($parts[0])) {
			return false;
		}
		if (!hash_equals(substr(wp_hash('tsr_lead|' . $parts[0]), 0, 20), $parts[1])) {
			return false;
		}
		$age = time() - (int) $parts[0];
		return $age >= self::MIN_SECONDS && $age <= self::MAX_AGE;
	}

	private static function client_ip(): string {
		$ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
		return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
	}

	public static function create(WP_REST_Request $req) {
		$p = $req->get_json_params();
		if (!is_array($p)) {
			$p = $req->get_body_params();
		}
		$get = static function (string $k, int $max = 200) use ($p): string {
			$v = isset($p[$k]) && is_scalar($p[$k]) ? (string) $p[$k] : '';
			return mb_substr(trim(sanitize_text_field($v)), 0, $max);
		};

		// Bots fill the hidden field; pretend success so they learn nothing.
		if ($get('website') !== '') {
			return new WP_REST_Response(array('ok' => true), 200);
		}
		if (!self::token_ok($get('t', 64))) {
			return new WP_Error('tsr_expired', 'Please reload the page and try again.', array('status' => 400));
		}
		$rk = 'tsr_rl_' . md5(self::client_ip());
		$hits = (int) get_transient($rk);
		if ($hits >= self::RATE_LIMIT) {
			return new WP_Error('tsr_slow_down', 'You have sent a few already. Please try again in an hour, or call us.', array('status' => 429));
		}

		$look = sanitize_key($get('look', 40));
		$preset = TSR_Showroom::preset($look);
		$is_enquiry = $req->get_route() === '/' . self::NS . self::ENQUIRY_ROUTE;
		$website = $is_enquiry && isset($p['existing_website']) && is_string($p['existing_website'])
			? trim(mb_substr($p['existing_website'], 0, 500))
			: '';
		if ($website !== '' && !preg_match('/^[a-z][a-z0-9+.-]*:/i', $website)) {
			$website = 'https://' . $website;
		}
		$data = array(
			'look'     => $preset ? $look : '',
			'name'     => $get('name', 120),
			'business' => $get('business', 160),
			'email'    => sanitize_email($get('email', 190)),
			'phone'    => preg_replace('/[^0-9+() -]/', '', $get('phone', 40)),
			'town'     => $get('town', 120),
			'message'  => isset($p['message']) && is_scalar($p['message']) ? mb_substr(trim(sanitize_textarea_field((string) $p['message'])), 0, 2000) : '',
		);

		if ($is_enquiry) {
			$data['existing_website'] = esc_url_raw($website, array('http', 'https'));
			$data['budget'] = $get('budget', 120);
		}

		$errors = array();
		if ($data['name'] === '') {
			$errors['name'] = 'Enter your name.';
		}
		if ($data['business'] === '') {
			$errors['business'] = 'Enter your takeaway’s name.';
		}
		if ($data['email'] === '' || !is_email($data['email'])) {
			$errors['email'] = 'Enter an email address like name@example.co.uk.';
		}
		if ($website !== '' && (!filter_var($data['existing_website'], FILTER_VALIDATE_URL)
			|| preg_match('/\s/', $website) || wp_parse_url($data['existing_website'], PHP_URL_USER) !== null)) {
			$errors['existing_website'] = 'Enter a website address like example.co.uk.';
		}
		if ($is_enquiry && $data['budget'] === '') {
			$errors['budget'] = 'Enter your approximate project budget.';
		}
		if (empty($p['consent'])) {
			$errors['consent'] = 'Tick the box so we can contact you about your site.';
		}
		if ($errors) {
			return new WP_Error('tsr_invalid', 'Check the highlighted fields.', array('status' => 422, 'fields' => $errors));
		}

		$label = $preset ? (string) $preset['label'] : 'Not sure yet';
		$id = wp_insert_post(array(
			'post_type'   => self::CPT,
			'post_status' => 'private',
			'post_title'  => $data['business'] . ' · ' . $label,
		), true);
		if (is_wp_error($id)) {
			return new WP_Error('tsr_save', 'Sorry, that did not send. Please try again or call us.', array('status' => 500));
		}
		foreach ($data as $k => $v) {
			update_post_meta($id, '_tsr_' . $k, $v);
		}
		update_post_meta($id, '_tsr_status', 'new');
		update_post_meta($id, '_tsr_source', 'showroom');
		set_transient($rk, $hits + 1, HOUR_IN_SECONDS);

		self::notify((int) $id, $data, $label);

		return new WP_REST_Response(array('ok' => true), 201);
	}

	private static function notify(int $id, array $d, string $label): void {
		$to = (string) get_option('tsr_notify_email', get_option('admin_email'));
		if (!is_email($to)) {
			return;
		}
		$enquiry_details = isset($d['budget']) ? array(
			'Existing website: ' . ($d['existing_website'] ?: '-'),
			'Project budget: ' . $d['budget'],
		) : array();
		$lines = array(
			'New showroom lead',
			'',
			'Look: ' . $label,
			'Business: ' . $d['business'],
			'Name: ' . $d['name'],
			'Email: ' . $d['email'],
			'Phone: ' . ($d['phone'] ?: '-'),
			...$enquiry_details,
			'Town: ' . ($d['town'] ?: '-'),
			'',
			$d['message'] ?: '(no message)',
			'',
			'Open the lead: ' . admin_url('post.php?post=' . $id . '&action=edit'),
		);
		$headers = array('Reply-To: ' . $d['name'] . ' <' . $d['email'] . '>');
		wp_mail($to, 'Showroom lead: ' . $d['business'] . ' (' . $label . ')', implode("\n", $lines), $headers);
	}

	/* ---------- Admin ---------- */

	public static function columns(array $cols): array {
		return array(
			'cb'         => $cols['cb'] ?? '',
			'title'      => 'Business · look',
			'tsr_status' => 'Status',
			'tsr_who'    => 'Contact',
			'date'       => 'Received',
		);
	}

	public static function column(string $col, int $id): void {
		if ($col === 'tsr_status') {
			$s = (string) get_post_meta($id, '_tsr_status', true);
			echo esc_html(self::STATUSES[$s] ?? 'New');
		} elseif ($col === 'tsr_who') {
			$email = (string) get_post_meta($id, '_tsr_email', true);
			$phone = (string) get_post_meta($id, '_tsr_phone', true);
			echo esc_html((string) get_post_meta($id, '_tsr_name', true)) . '<br>';
			if ($email) {
				echo '<a href="' . esc_url('mailto:' . $email) . '">' . esc_html($email) . '</a>';
			}
			if ($phone) {
				echo '<br><a href="' . esc_url('tel:' . preg_replace('/[^0-9+]/', '', $phone)) . '">' . esc_html($phone) . '</a>';
			}
		}
	}

	public static function meta_boxes(): void {
		add_meta_box('tsr_lead_details', 'Enquiry', array(__CLASS__, 'details_box'), self::CPT, 'normal', 'high');
		add_meta_box('tsr_lead_status', 'Status', array(__CLASS__, 'status_box'), self::CPT, 'side', 'high');
	}

	public static function details_box(WP_Post $post): void {
		$look = (string) get_post_meta($post->ID, '_tsr_look', true);
		$preset = $look ? TSR_Showroom::preset($look) : null;
		$rows = array(
			'Look'     => $preset ? $preset['label'] . ' (' . $preset['name'] . ')' : 'Not sure yet',
			'Business' => get_post_meta($post->ID, '_tsr_business', true),
			'Name'     => get_post_meta($post->ID, '_tsr_name', true),
			'Email'    => get_post_meta($post->ID, '_tsr_email', true),
			'Phone'    => get_post_meta($post->ID, '_tsr_phone', true),
			'Town'     => get_post_meta($post->ID, '_tsr_town', true),
			'Message'  => get_post_meta($post->ID, '_tsr_message', true),
		);
		if (metadata_exists('post', $post->ID, '_tsr_budget')) {
			$rows['Existing website'] = get_post_meta($post->ID, '_tsr_existing_website', true);
			$rows['Project budget'] = get_post_meta($post->ID, '_tsr_budget', true);
		}
		echo '<table class="form-table" role="presentation"><tbody>';
		foreach ($rows as $k => $v) {
			echo '<tr><th scope="row">' . esc_html($k) . '</th><td>' . nl2br(esc_html((string) ($v !== '' ? $v : '-'))) . '</td></tr>';
		}
		echo '</tbody></table>';
		if ($preset) {
			echo '<p><a class="button" href="' . esc_url(TSR_Showroom::demo_url($look)) . '" target="_blank" rel="noopener">Open the ' . esc_html($preset['label']) . ' demo</a></p>';
		}
	}

	public static function status_box(WP_Post $post): void {
		$cur = (string) get_post_meta($post->ID, '_tsr_status', true) ?: 'new';
		wp_nonce_field('tsr_lead_status', 'tsr_lead_status_nonce');
		echo '<label class="screen-reader-text" for="tsr_status">Status</label><select name="tsr_status" id="tsr_status" style="width:100%">';
		foreach (self::STATUSES as $k => $l) {
			echo '<option value="' . esc_attr($k) . '"' . selected($cur, $k, false) . '>' . esc_html($l) . '</option>';
		}
		echo '</select>';
	}

	public static function save_status(int $id, WP_Post $post): void {
		if (!isset($_POST['tsr_lead_status_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tsr_lead_status_nonce'])), 'tsr_lead_status')) {
			return;
		}
		if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $id)) {
			return;
		}
		$s = isset($_POST['tsr_status']) ? sanitize_key(wp_unslash($_POST['tsr_status'])) : '';
		if (isset(self::STATUSES[$s])) {
			update_post_meta($id, '_tsr_status', $s);
		}
	}
}
