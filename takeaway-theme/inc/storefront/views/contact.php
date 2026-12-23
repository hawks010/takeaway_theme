<?php
/**
 * Contact page. Port of site.js contact() 392. The form posts to the theme's tt_contact handler (inc/contact.php).
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$layout = TT_Layouts::choice('contact.layout', $h->str('contact.layout'));
$form = '';
if ($h->has_contact_form() && TT_Routes::native_core() && !TT_Store::reviewing_recipe()) {
	$form = '<div class="contact__form">' . do_shortcode('[takeaway_os_contact branch="' . (int) TOS_CORE_THEME_BRANCH . '"]') . '</div>';
} elseif ($h->has_contact_form()) {
	$nonce = function_exists('wp_create_nonce') ? wp_create_nonce('tt_contact_submit') : '';
	$topics = '';
	foreach (tt_contact_topics() as $key => list($label, $default)) {
		$topics .= '<option value="' . $h->a($key) . '">' . $h->e($h->ux($label) ?: $default) . '</option>';
	}
	$form = '<form id="contact-form" class="contact__form" tabindex="-1" data-form="contact" data-nonce="' . $h->a($nonce) . '" aria-labelledby="contact-form-title">'
		. '<h2 class="contact-page__heading" id="contact-form-title">' . $h->U('contactMessageTitle') . '</h2>'
		. (class_exists('TTOS_Support_Inbox') && function_exists('wc_get_page_permalink')
			? '<p><a class="contact-page__privacy" href="' . esc_url(wc_get_page_permalink('myaccount')) . '">' . esc_html__('Sign in', 'takeaway-theme') . '</a> ' . esc_html__('and use your account email to see replies in My account. Guests can still send a message.', 'takeaway-theme') . '</p>'
			: '')
		. '<div hidden aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off" aria-label="Leave this empty"></div>'
		. '<div class="fields"><div class="field"><label for="cName">' . $h->U('yourName') . '</label><input id="cName" name="name" autocomplete="name" maxlength="120" required></div>'
		. '<div class="field"><label for="cEmail">' . $h->U('emailLabel') . '</label><input id="cEmail" name="email" type="email" autocomplete="email" maxlength="254" required></div>'
		. '<div class="field full"><label for="cTopic">' . $h->U('topicLabel') . '</label><select id="cTopic" name="topic">' . $topics . '</select></div>'
		. '<div class="field full"><label for="cMsg">' . $h->U('messageLabel') . '</label><textarea id="cMsg" name="message" rows="5" maxlength="4000" required></textarea></div></div>'
		. '<p class="field__err" id="cErr" role="alert" hidden></p><div class="contact-page__form-actions">'
		. '<button type="submit" class="sbtn sbtn--accent">' . $h->U('sendMessage') . '</button>'
		. '<a class="contact-page__privacy" href="' . esc_url($h->url('privacy')) . '">' . $h->U('legalPrivacy') . '</a></div></form>';
}

$cards = $h->section('show.contact.cards', static function () use ($h) {
	$phone = $h->str('biz.phone');
	$email = $h->str('biz.email');
	$street = $h->str('biz.street');
	$town = trim($h->str('biz.town') . ' ' . $h->str('biz.postcode'));
	return ($phone !== '' ? '<a class="ccard" href="' . esc_url($h->tel_href()) . '">' . $h->icon('phone') . '<span><b>' . $h->e($phone) . '</b><small>' . $h->U('callUs') . '</small></span></a>' : '')
		. ($email !== '' ? '<a class="ccard" href="' . esc_url('mailto:' . $email) . '">' . $h->icon('mail') . '<span><b>' . $h->e($email) . '</b><small>' . $h->U('emailUs') . '</small></span></a>' : '')
		. ($street !== '' ? '<a class="ccard" href="' . esc_url($h->directions()) . '" target="_blank" rel="noopener">' . $h->icon('pin') . '<span><b>' . $h->e($street) . '</b><small>' . $h->e($town) . '</small></span></a>' : '');
});

$socials = $h->socials();
$details = ($cards !== '' ? '<div class="contact-page__details">' . $cards . '</div>' : '')
	. ($socials !== '' ? '<div class="contact__soc">' . $socials . '</div>' : '');
$intro = '<div class="contact-page__intro">' . $h->T('contact.title', 'h1', 'contact-page__title')
	. $h->T('contact.lede', 'p', 'contact-page__lede') . '</div>';

$hours = '';
foreach ($h->hours() as $i => $row) {
	$row = array_values((array) $row);
	if (empty($row[0])) continue;
	$hours .= '<div' . ($i === $h->today ? ' class="is-today"' : '') . '><dt>' . $h->e($row[0]) . '</dt><dd>' . $h->e($h->hours_text($row)) . '</dd></div>';
}
if ($hours !== '') {
	$hours = '<section class="contact-page__hours"><h2 class="contact-page__heading">' . $h->U('openingHours') . '</h2><dl>' . $hours . '</dl></section>';
}

$map = $h->on('show.site.map') ? '<section class="contact-page__location"><div class="contact-page__location-head"><h2 class="contact-page__heading">' . $h->U('findUs') . '</h2>'
	. ($h->str('biz.street') !== '' ? '<a href="' . esc_url($h->directions()) . '">' . $h->U('footerDirections') . '</a>' : '')
	. '</div><div class="loc__map">' . $h->map_frame() . '</div></section>' : '';

$form_jump = $form !== '' ? '<a class="contact-page__jump" href="#contact-form">' . $h->U('contactMessageTitle') . ' ' . $h->arrow() . '</a>' : '';
switch ($layout) {
	case 'form-and-details':
		$rail = $details . $hours;
		$body = '<div class="contact-page__mast">' . $intro . '</div>'
			. '<div class="contact-page__grid contact-page__message">' . $form
			. ($rail !== '' ? '<div class="contact-page__rail">' . $rail . '</div>' : '') . '</div>' . $map;
		break;
	case 'details-first':
		$visit = $hours . $map;
		$body = '<div class="contact-page__directory">' . $intro . $details . '</div>'
			. '<div class="contact-page__grid contact-page__directory-body">'
			. ($visit !== '' ? '<div class="contact-page__rail">' . $visit . '</div>' : '') . $form . '</div>';
		break;
	case 'details-and-map':
		$rail = $details . $hours;
		$cuts = $h->dish_cuts();
		$art = $cuts ? '<div class="contact-page__dish" aria-hidden="true">' . $h->img($cuts[0]['src']) . '</div>' : '';
		$body = '<div class="contact-page__banner"><div>' . $intro . $form_jump . '</div>' . $art . '</div>'
			. '<div class="contact-page__grid contact-page__map-split">'
			. ($rail !== '' ? '<div class="contact-page__rail">' . $rail . '</div>' : '') . $map . '</div>' . $form;
		break;
	case 'direct-contact':
		$body = '<div class="contact-page__mast">' . $intro . $form_jump . '</div>'
			. ($details !== '' ? '<div class="contact-page__channels">' . $details . '</div>' : '')
			. '<div class="contact-page__grid contact-page__message">' . $form . $hours . '</div>' . $map;
		break;
	default:
		$body = '<div class="contact-page__grid contact-page__essentials"><div class="contact-page__rail">' . $intro . $details . '</div>' . $form . '</div>'
			. ($hours !== '' || $map !== '' ? '<div class="contact-page__grid contact-page__visit">' . $hours . $map . '</div>' : '');
}

$locations = $h->on('show.contact.locations') ? $h->additional_locations() : array();
if ($locations) {
	$primary = $h->str('biz.street') !== '' ? array(array('name' => $h->brand['name'], 'address' => $h->address(), 'url' => $h->directions())) : array();
	$items = '';
	foreach (array_merge($primary, $locations) as $location) {
		$url = $location['url'] ?: 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($location['address']);
		$items .= '<li><h3>' . $h->e($location['name']) . '</h3><p>' . $h->e($location['address']) . '</p>'
			. '<a href="' . esc_url($url) . '">' . $h->U('footerDirections') . '<span class="sr">: ' . $h->e($location['name']) . '</span></a></li>';
	}
	$body .= '<section class="contact-page__shops"><h2 class="contact-page__heading">' . $h->U('footerLocations') . '</h2>'
		. '<ul class="contact-page__shop-list" role="list">' . $items . '</ul></section>';
}
return $h->wrap('<div class="wrap contact-page__in" data-contact-layout="' . $h->a($layout) . '">' . $body . '</div>'
	. $h->section('show.contact.faq', static function () use ($h) { return $h->part('faq'); }), 'contact-page');
