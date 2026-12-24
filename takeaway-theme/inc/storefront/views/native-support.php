<?php
/** Public policies and read-only delivery checker in the native storefront chrome. */
defined('ABSPATH') || exit;
$key = (string) ($h->args['support_key'] ?? '');
$title = TT_Native_Support::title($key);
$contact = '<p><a class="btn btn--primary" href="' . esc_url($h->url('contact')) . '">' . esc_html__('Contact the restaurant', 'takeaway-theme') . $h->arrow() . '</a></p>';
$menu_url = TT_Store::reviewing_recipe() ? $h->url('browse') : $h->url('menu') . '#native-order';
$menu = '<p><a class="btn btn--primary" href="' . esc_url($menu_url) . '">' . esc_html__('Browse the menu', 'takeaway-theme') . $h->arrow() . '</a></p>';
$content = '';
if ($key === 'delivery-checker') {
	if (TT_Store::reviewing_recipe()) {
		$content = '<p>' . esc_html__('This sample design cannot check live delivery availability.', 'takeaway-theme') . '</p>' . $menu;
	} elseif (!TT_Core_Menu::delivery_enabled()) {
		$content = '<p>' . esc_html__('Delivery is currently unavailable. Browse the menu or contact the restaurant to check collection options.', 'takeaway-theme') . '</p>' . $menu . $contact;
	} else {
		ob_start(); ?>
		<form class="native-support__checker" data-native-delivery-check data-endpoint="<?php echo esc_url(rest_url('takeaway-os/v1/delivery/postcode')); ?>" data-branch="<?php echo esc_attr((string) TOS_CORE_THEME_BRANCH); ?>"
			data-wait="<?php echo esc_attr__('Checking delivery…', 'takeaway-theme'); ?>"
			data-found="<?php echo esc_attr__('This postcode is within a configured delivery area.', 'takeaway-theme'); ?>"
			data-none="<?php echo esc_attr__('This postcode is outside the configured delivery areas.', 'takeaway-theme'); ?>"
			data-error="<?php echo esc_attr__('Unable to check delivery. Enter a full UK postcode or contact the restaurant.', 'takeaway-theme'); ?>"
			data-fee="<?php echo esc_attr__('Delivery fee', 'takeaway-theme'); ?>" data-minimum="<?php echo esc_attr__('Minimum order', 'takeaway-theme'); ?>" data-free="<?php echo esc_attr__('Free delivery from', 'takeaway-theme'); ?>">
			<p><?php echo esc_html__('Check the delivery area and fee before starting an order. Actual service availability, address, charges and order minimum are confirmed during checkout.', 'takeaway-theme'); ?></p>
			<label for="native-delivery-postcode"><?php echo esc_html__('Enter your full postcode', 'takeaway-theme'); ?></label>
			<div class="native-support__checker-controls">
				<input id="native-delivery-postcode" required type="text" autocomplete="postal-code" maxlength="10" placeholder="MK18 1AA">
				<button type="submit" class="btn btn--primary" disabled><?php echo esc_html__('Check delivery', 'takeaway-theme'); ?></button>
			</div>
			<p role="status" aria-live="polite" data-native-delivery-result></p>
			<noscript><p><?php echo esc_html__('JavaScript is required for the postcode checker. Contact the restaurant if you cannot use it.', 'takeaway-theme'); ?></p></noscript>
		</form>
		<?php $content = (string) ob_get_clean() . $menu . $contact;
	}
} elseif ($key === 'allergen-information') {
	$content = TT_Native_Support::policy($key, $h) . '<p>' . esc_html__('Check the declared allergens for each dish and selected options in the menu. Contact the restaurant before ordering if you have an allergy or need to discuss cross-contact.', 'takeaway-theme') . '</p>' . $menu . $contact;
} elseif ($key === 'policies') {
	$nav = $sections = '';
	foreach (TT_Native_Support::sections() as $slug => $anchor) {
		$heading = $h->e(TT_Native_Support::title($slug));
		$nav .= '<li><a href="#' . esc_attr($anchor) . '">' . $heading . '</a></li>';
		$sections .= '<section id="' . esc_attr($anchor) . '" class="native-support__section"><h2>' . $heading . '</h2>'
			. TT_Native_Support::policy($slug, $h) . '<p><a href="' . esc_url($h->url($slug)) . '">' . $heading . $h->arrow() . '</a></p></section>';
	}
	$content = '<nav class="native-support__nav" aria-label="' . esc_attr__('Policy sections', 'takeaway-theme') . '"><ul>' . $nav . '</ul></nav><div class="native-support__policies">' . $sections . '</div>';
} else {
	$content = TT_Native_Support::policy($key, $h) . $contact;
}
return $h->wrap('<section class="wrap native-core-body native-support" data-native-support="' . esc_attr($key) . '"><h1 class="sh2">' . $h->e($title) . '</h1><div class="native-support__content">' . $content . '</div></section>', 'site--sub');
