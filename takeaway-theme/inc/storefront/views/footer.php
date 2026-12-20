<?php
/**
 * Shared footer layouts. All compositions use the same business, links and credentials.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$name = (string) $h->brand['name'];
$t = $h->today;
$hours = '';
foreach ($h->hours() as $i => $row) {
	$row = array_values((array) $row);
	$hours .= '<div' . ($i === $t ? ' class="is-today"' : '') . '><dt>' . $h->e(mb_substr((string) ($row[0] ?? ''), 0, 3)) . '</dt><dd>' . $h->e($h->hours_text($row)) . '</dd></div>';
}
$explore = array(array('menu', 'navMenu'), array('about', 'ourStory'));
if ($h->get('biz.blog')) {
	$explore[] = array('blog', 'navJournal');
}
$explore[] = array('contact', 'navContact');
$explore[] = array('account', 'yourAccount');
if (TT_Routes::native_core()) $explore = array_merge($explore, TT_Core_Menu::links());
$tracker = is_callable(array('TTOS_Page_Manager', 'get_page_id')) ? TTOS_Page_Manager::get_page_id('tracker') : 0;
if ($tracker && get_post_status($tracker) === 'publish') {
	$explore[] = array('tracker', 'trackOrder');
}
$ex = '';
foreach ($explore as $l) {
	$ex .= '<li><a href="' . esc_url($h->url($l[0])) . '">' . $h->U($l[1]) . '</a></li>';
}
if (TT_Routes::native_core() && !TT_Store::reviewing_recipe() && $h->on('show.home.reviews')) {
	$ex .= '<li><a href="' . esc_url(home_url('/#reviews')) . '">' . esc_html__('Customer reviews', 'takeaway-theme') . '</a></li>';
	$url = $h->str('biz.googleReviewUrl');
	if (TT_Core_Content::review_link($url)) {
		$ex .= '<li><a rel="noopener noreferrer" href="' . esc_url($url) . '">' . esc_html__('Review on Google', 'takeaway-theme') . '</a></li>';
	}
}
$legal = '';
foreach (array('privacy' => 'legalPrivacy', 'terms' => 'legalTerms', 'refunds' => 'legalRefunds', 'allergens' => 'legalAllergens', 'cookies' => 'legalCookies') as $page => $key) {
	$legal .= '<li><a href="' . esc_url($h->url($page)) . '">' . $h->U($key) . '</a></li>';
}
$layout = TT_Layouts::choice('footer.layout', $view_args['layout'] ?? $h->str('footer.layout'));
$preview = $h->view === 'footer-layouts';
$company = array();
$c = (array) $h->get('biz.company');
if (!empty($c['legal'])) $company[] = $h->e($c['legal']);
if (!empty($c['no'])) $company[] = $h->e($h->ux('footerCompanyNumber', array('number' => $c['no'])));
if (!empty($c['office'])) $company[] = $h->e($h->ux('footerOffice', array('address' => $c['office'])));
if (!empty($c['vat'])) $company[] = $h->e($h->ux('footerVat', array('number' => $c['vat'])));

$email = $h->str('biz.email');
$phone = $h->str('biz.phone');
$contact = ($phone !== '' ? '<p><a href="' . esc_url($h->tel_href()) . '">' . $h->e($phone) . '</a></p>' : '')
	. ($email !== '' ? '<p><a href="' . esc_url('mailto:' . $email) . '">' . $h->e($email) . '</a></p>' : '');
$address = $h->T('biz.street', 'p') . '<p>' . $h->e(trim($h->str('biz.town') . ' ' . $h->str('biz.postcode'))) . '</p>';
$heading = static function (string $key) use ($h): string {
	return '<h2 class="sfoot__h">' . $h->U($key) . '</h2>';
};
$hygiene = $layout === 'compact' ? '' : $h->hygiene_badge('fhrs--foot');
$visit = '<div class="sfoot__visit">' . $heading('visit') . $address . $contact . $hygiene . '</div>';
$hours_block = '<div>' . $heading('openingHours') . '<dl class="sfoot__hours">' . $hours . '</dl></div>';
$explore_block = '<div>' . $heading('explore') . '<ul>' . $ex . '</ul></div>';
$legal_block = '<div>' . $heading('smallPrint') . '<ul>' . $legal . '</ul></div>';
$socials = $h->socials($layout === 'social');
$social_block = '';
if ($layout === 'social' && ($socials !== '' || $preview)) {
	$photos = '';
	if ($h->on('show.home.reels')) {
		foreach (array_slice((array) $h->get('home.reels'), 0, 4) as $reel) {
			if (is_array($reel)) {
				$photos .= $h->img($h->src($reel['img'] ?? null), (string) ($reel['caption'] ?? ''));
			}
		}
	}
	if ($photos === '' && $preview) {
		$photos = str_repeat($h->photo_placeholder(), 4);
	}
	$social_block = '<div class="sfoot__social-block">' . $heading('footerSocial')
		. ($photos !== '' ? '<div class="sfoot__photos">' . $photos . '</div>' : '')
		. ($socials !== '' ? '<div class="sfoot__social-grid">' . $socials . '</div>' : '') . '</div>';
}

$location_block = '';
if ($layout === 'locations') {
	$locations = '<li><strong>' . $h->e($name) . '</strong>' . $address . $contact
		. '<a class="sfoot__location-link" href="' . esc_url($h->directions()) . '">' . $h->U('footerDirections') . '</a></li>';
	$extra = '';
	foreach ($h->additional_locations() as $location) {
		$extra .= '<li><strong>' . $h->e($location['name']) . '</strong><p>' . $h->e($location['address']) . '</p>'
			. ($location['url'] !== '' ? '<a class="sfoot__location-link" href="' . esc_url($location['url']) . '">' . $h->U('footerDirections') . '</a>' : '') . '</li>';
	}
	if ($preview && $extra === '') {
		$extra = '<li><strong>' . esc_html__('Example second branch', 'takeaway-theme') . '</strong><p>' . esc_html__('Address and directions can be added in the footer editor.', 'takeaway-theme') . '</p></li>';
	}
	$location_block = '<div class="sfoot__location-block">' . $heading('footerLocations')
		. '<ul class="sfoot__locations">' . $locations . $extra . '</ul>' . $hygiene . '</div>';
}

$newsletter = $h->view_file('footer-offers', $view_args);
$show_order = $preview ? !empty($view_args['order_cta']) : $h->view !== 'woo' && $h->on('show.footer.orderCta');
$order_cta = $show_order ? $h->view_file('order-callout') : '';

$logo = $h->logo_for_surface($h->look['skin'] === 'pub');
$brand = $layout === 'wordmark' || $logo === '' ? $h->e($name) : $h->img($logo, $name);
$top = '<div class="sfoot__top"><a class="sfoot__name" href="' . esc_url($h->url('')) . '">' . $brand . '</a>'
	. ($show_order ? '' : '<a class="sbtn sbtn--accent" href="' . esc_url($h->url('menu')) . '">' . $h->U($h->cta_key()) . ' ' . $h->arrow() . '</a>') . '</div>';
$blocks = ($location_block ?: $visit) . ($layout === 'compact' ? '' : $hours_block) . $explore_block . $legal_block;
$credit = '<span class="sfoot__inkfire"><a href="https://inkfire.co.uk/" aria-describedby="inkfire-credit-about">'
	. esc_html__('Built & Maintained by Inkfire.', 'takeaway-theme') . '</a><span id="inkfire-credit-about" class="sfoot__inkfire-about" role="tooltip">'
	. esc_html__('Inkfire is a disabled-led digital agency that builds and supports accessible websites.', 'takeaway-theme') . '</span></span>';
return $order_cta . '<footer class="sfoot sfoot--' . $h->a($layout) . '" data-footer-layout="' . $h->a($layout) . '">'
	. $newsletter . '<div class="wrap sfoot__inner">'
	. $top . '<div class="sfoot__grid">' . $social_block . $blocks . '</div>'
	. '<div class="sfoot__base">'
	. ($layout !== 'social' && $socials !== '' ? '<div class="sfoot__soc">' . $socials . '</div>' : '')
	. '<div class="sfoot__credentials"><div class="sfoot__credit"><span>' . $h->e($h->ux('footerCopyright', array('year' => wp_date('Y'), 'name' => $name))) . '</span>' . $credit . '</div>'
	. ($company ? '<p class="sfoot__legal">' . implode(' · ', $company) . '</p>' : '') . '</div>'
	. '</div></div></footer>';
