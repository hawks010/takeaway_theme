<?php
/**
 * Footer, hygiene badge and company line. Port of site.js footer() 194, hygieneBadge() 163, company() 170.
 * The legal links always render, whatever is hidden.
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
$tracker = is_callable(array('TTOS_Page_Manager', 'get_page_id')) ? TTOS_Page_Manager::get_page_id('tracker') : 0;
if ($tracker && get_post_status($tracker) === 'publish') {
	$explore[] = array('tracker', 'trackOrder');
}
$ex = '';
foreach ($explore as $l) {
	$ex .= '<li><a href="' . esc_url($h->url($l[0])) . '">' . $h->U($l[1]) . '</a></li>';
}
$legal = '';
foreach (array('privacy' => 'legalPrivacy', 'terms' => 'legalTerms', 'refunds' => 'legalRefunds', 'allergens' => 'legalAllergens', 'cookies' => 'legalCookies') as $page => $key) {
	$legal .= '<li><a href="' . esc_url($h->url($page)) . '">' . $h->U($key) . '</a></li>';
}
$c = (array) $h->get('biz.company');
$company = $h->ux('companyLine', array(
	'legal'  => (string) ($c['legal'] ?? ''),
	'where'  => $h->ux($h->is_scot() ? 'whereScot' : 'whereEW'),
	'no'     => (string) ($c['no'] ?? ''),
	'office' => (string) (($c['office'] ?? '') !== '' ? $c['office'] : $h->address()),
	'vat'    => (string) ($c['vat'] ?? ''),
));
$email = $h->str('biz.email');

return '<footer class="sfoot">' . $h->motif('motif--foot') . '<div class="wrap">'
	. '<div class="sfoot__top"><a class="sfoot__name" href="' . esc_url($h->url('')) . '">' . $h->e($name) . '</a><a class="sbtn sbtn--pop" href="' . esc_url($h->url('menu')) . '">' . $h->U($h->cta_key()) . ' ' . $h->arrow() . '</a></div>'
	. '<div class="sfoot__grid">'
	. '<div><h2 class="sfoot__h">' . $h->U('visit') . '</h2>' . $h->T('biz.street', 'p') . '<p>' . $h->e($h->str('biz.town') . ' ' . $h->str('biz.postcode')) . '</p><p><a href="' . esc_url($h->tel_href()) . '">' . $h->e($h->str('biz.phone')) . '</a></p><p><a href="' . esc_url('mailto:' . $email) . '">' . $h->e($email) . '</a></p></div>'
	. '<div><h2 class="sfoot__h">' . $h->U('openingHours') . '</h2><dl class="sfoot__hours">' . $hours . '</dl></div>'
	. '<div><h2 class="sfoot__h">' . $h->U('explore') . '</h2><ul>' . $ex . '</ul></div>'
	. '<div><h2 class="sfoot__h">' . $h->U('smallPrint') . '</h2><ul>' . $legal . '</ul></div>'
	. '</div>'
	. '<div class="sfoot__base"><div class="sfoot__soc">' . $h->socials() . '</div>'
	. $h->hygiene_badge('fhrs--foot')
	. '<span class="sfoot__credit">' . $h->e($h->ux('footCredit', array('year' => wp_date('Y'), 'name' => $name))) . '</span></div>'
	. '<p class="sfoot__legal">' . $h->e($company) . '</p>'
	. '</div></footer>';
