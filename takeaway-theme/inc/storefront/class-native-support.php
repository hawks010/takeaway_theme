<?php
/** Native support pages for published merchant content and existing Core services. */
defined('ABSPATH') || exit;

final class TT_Native_Support {
	private const POLICY_KEYS = array(
		'privacy-policy' => 'privacy',
		'cookie-policy' => 'cookies',
		'terms-and-conditions' => 'terms',
		'refunds-cancellations' => 'refunds',
		'delivery-policy' => 'delivery',
		'accessibility-statement' => 'accessibility',
		'food-hygiene' => 'hygiene',
		'business-details' => 'contact_details',
		'allergen-information' => 'allergens',
	);

	public static function key(string $path): string {
		if ($path === 'takeaway-privacy-policy') return 'privacy-policy';
		return isset(self::POLICY_KEYS[$path]) || in_array($path, array('policies', 'delivery-checker'), true) ? $path : '';
	}

	public static function current_key(): string {
		global $wp;
		$key = self::key(trim((string) ($wp->request ?? ''), '/'));
		if ($key !== '' || !is_page()) return $key;
		$key = self::key((string) get_page_uri(get_queried_object_id()));
		if ($key !== '') return $key;
		$post = get_queried_object();
		return $post instanceof WP_Post && $post->post_status === 'publish' && $post->post_password === '' ? self::legacy_key($post->post_content) : '';
	}

	private static function legacy_key(string $content): string {
		$plain = trim(wp_strip_all_tags($content));
		$map = array('[takeaway_allergens]' => 'allergen-information', '[takeaway_delivery_checker]' => 'delivery-checker', '[takeaway_policies]' => 'policies');
		if (isset($map[$plain])) return $map[$plain];
		if (preg_match('/^\[takeaway_policy\s+key=["\']([a-z_]+)["\']\s*\]$/D', $plain, $match)) {
			$slug = array_search($match[1], self::POLICY_KEYS, true);
			return is_string($slug) ? $slug : '';
		}
		return '';
	}

	public static function title(string $key): string {
		return array(
			'policies' => __('Policies', 'takeaway-theme'),
			'delivery-checker' => __('Delivery checker', 'takeaway-theme'),
			'privacy-policy' => __('Privacy policy', 'takeaway-theme'),
			'cookie-policy' => __('Cookie policy', 'takeaway-theme'),
			'terms-and-conditions' => __('Terms and conditions', 'takeaway-theme'),
			'refunds-cancellations' => __('Refunds and cancellations', 'takeaway-theme'),
			'delivery-policy' => __('Delivery policy', 'takeaway-theme'),
			'accessibility-statement' => __('Accessibility statement', 'takeaway-theme'),
			'food-hygiene' => __('Food hygiene and safety', 'takeaway-theme'),
			'business-details' => __('Business details', 'takeaway-theme'),
			'allergen-information' => __('Allergen information', 'takeaway-theme'),
		)[$key] ?? __('Customer information', 'takeaway-theme');
	}

	public static function sections(): array {
		return array_slice(self::POLICY_KEYS, 0, 6, true);
	}

	/** has_shortcode cannot detect a shortcode after its registering plugin has been retired. */
	public static function retired_placeholder(string $content): bool {
		return preg_match('/\[(?:takeaway_policy|takeaway_policies|takeaway_allergens|takeaway_delivery_checker)\b/i', $content) === 1;
	}

	private static function published_page(string $key): ?WP_Post {
		$requested = get_queried_object();
		if ($requested instanceof WP_Post && $requested->post_type === 'page' && (self::key($requested->post_name) === $key || self::legacy_key($requested->post_content) === $key)) {
			return $requested->post_status === 'publish' && $requested->post_password === '' ? $requested : null;
		}
		$page = get_page_by_path($key);
		if (!$page instanceof WP_Post && $key === 'privacy-policy') $page = get_page_by_path('takeaway-privacy-policy');
		return $page instanceof WP_Post && $page->post_type === 'page' && $page->post_status === 'publish' && $page->post_password === '' ? $page : null;
	}

	/** Public native WP content is authoritative. An old generated placeholder is never the policy itself. */
	public static function policy(string $key, TT_Renderer $h): string {
		if (!isset(self::POLICY_KEYS[$key])) return '';
		if (TT_Store::reviewing_recipe()) {
			return '<p>' . esc_html__('Sample design only. The restaurant will publish its own reviewed information here.', 'takeaway-theme') . '</p>';
		}
		$page = self::published_page($key);
		if ($page && trim($page->post_content) !== '' && !self::retired_placeholder($page->post_content)) {
			// Render the current page normally. Overview sections render published blocks
			// without running other pages' shortcode callbacks in the wrong post context.
			return get_queried_object_id() === $page->ID
				? (string) apply_filters('the_content', $page->post_content)
				: wp_kses_post(wpautop(do_blocks($page->post_content)));
		}
		// Preserve previously published legacy policy copy without inventing legal terms.
		// This is marked as migrated copy; Core checkout cannot version a placeholder.
		$site = get_option('ttos_site_content', array());
		$legacy = is_array($site) ? ($site['policies'][self::POLICY_KEYS[$key]]['content'] ?? null) : null;
		if (!$page || !is_string($legacy) || trim($legacy) === '') {
			return '<p>' . esc_html__('This information is being prepared. Contact the restaurant with any questions.', 'takeaway-theme') . '</p>';
		}
		$business = is_array($site['business_info'] ?? null) ? $site['business_info'] : array();
		$address_parts = array();
		foreach (array('address_1', 'address_2', 'town', 'county', 'postcode') as $field) {
			if (is_string($business[$field] ?? null) && trim($business[$field]) !== '') $address_parts[] = trim($business[$field]);
		}
		$address = implode(', ', $address_parts);
		$legacy = strtr($legacy, array(
			'{business_name}' => $h->e($h->brand['name']),
			'{phone}' => $h->e($h->str('biz.phone')),
			'{email}' => $h->e($h->str('biz.email')),
			'{address}' => $h->e($address),
			'{website}' => esc_url(home_url('/')),
		));
		$legacy = preg_replace_callback('/^## (.+)$/m', static fn($match) => '<h3>' . esc_html($match[1]) . '</h3>', $legacy);
		$legacy = preg_replace_callback('/^### (.+)$/m', static fn($match) => '<h4>' . esc_html($match[1]) . '</h4>', $legacy);
		$legacy = preg_replace_callback('/\*\*(.+?)\*\*/', static fn($match) => '<strong>' . esc_html($match[1]) . '</strong>', $legacy);
		return '<p class="native-support__notice">' . esc_html__('Information from the previous ordering system. Confirm the current policy with the restaurant.', 'takeaway-theme') . '</p>'
			. wp_kses_post(wpautop($legacy));
	}
}
