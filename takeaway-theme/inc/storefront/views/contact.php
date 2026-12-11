<?php
/**
 * Contact page. Port of site.js contact() 392. The form posts to the theme's tt_contact handler (inc/contact.php).
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$layout = TT_Layouts::choice('contact.layout', $h->str('contact.layout'));
$form = $layout === 'details-and-map' ? '' : $h->section('show.contact.form', static function () use ($h) {
	$nonce = function_exists('wp_create_nonce') ? wp_create_nonce('tt_contact_submit') : '';
	$topics = '';
	foreach (array('topicGeneral', 'topicAllergens', 'topicCatering', 'topicFeedback') as $t) {
		$topics .= '<option>' . $h->e($h->ux($t)) . '</option>';
	}
	return '<form class="contact__form" data-form="contact" data-nonce="' . $h->a($nonce) . '" novalidate>'
		. '<input type="text" name="website" class="sr" tabindex="-1" autocomplete="off" aria-hidden="true">'
		. '<div class="fields"><div class="field"><input id="cName" name="name" placeholder=" " autocomplete="name" required><label for="cName">' . $h->U('yourName') . '</label></div>'
		. '<div class="field"><input id="cEmail" name="email" type="email" placeholder=" " autocomplete="email" required><label for="cEmail">' . $h->U('emailLabel') . '</label></div>'
		. '<div class="field full"><select id="cTopic" name="topic">' . $topics . '</select><label for="cTopic" class="is-up">' . $h->U('topicLabel') . '</label></div>'
		. '<div class="field full"><textarea id="cMsg" name="message" placeholder=" " rows="5" required></textarea><label for="cMsg">' . $h->U('messageLabel') . '</label></div></div>'
		. '<p class="field__err" id="cErr" role="alert" hidden></p><button type="submit" class="sbtn sbtn--accent">' . $h->U('sendMessage') . '</button></form>';
});

$cards = $h->section('show.contact.cards', static function () use ($h) {
	return '<a class="ccard" href="' . esc_url($h->tel_href()) . '">' . $h->icon('phone') . '<span><b>' . $h->e($h->str('biz.phone')) . '</b><small>' . $h->U('fastestTonight') . '</small></span></a>'
		. '<a class="ccard" href="' . esc_url('mailto:' . $h->str('biz.email')) . '">' . $h->icon('mail') . '<span><b>' . $h->e($h->str('biz.email')) . '</b><small>' . $h->U('replyDay') . '</small></span></a>'
		. '<a class="ccard" href="' . esc_url($h->directions()) . '" target="_blank" rel="noopener">' . $h->icon('pin') . '<span><b>' . $h->e($h->str('biz.street')) . '</b><small>' . $h->e($h->str('biz.town') . ' ' . $h->str('biz.postcode')) . '</small></span></a>';
});

$details = '<aside class="contact__side">' . $cards
	. ($h->on('show.site.socials') ? '<div class="contact__soc">' . $h->socials() . '</div>' : '')
	. ($h->on('show.site.map') ? '<div class="loc__map loc__map--sm">' . $h->map_frame() . '</div>' : '')
	. '</aside>';
$body = $layout === 'details-first' ? $details . $form : $form . $details;

return $h->wrap(
	$h->pg_head('<p class="eyebrow">' . $h->U('getInTouch') . '</p>' . $h->T('contact.title', 'h1', 'sh1') . $h->T('contact.lede', 'p', 'slede slede--lg'))
	. '<section class="sec sec--warm"><div class="wrap contact' . ($form === '' ? ' contact--details' : '') . '">' . $body . '</div></section>'
	. $h->section('show.contact.faq', static function () use ($h) { return $h->part('faq'); }),
	'site--sub'
);
