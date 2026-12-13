<?php
/**
 * Optional footer offers signup. Sender handles submissions to its own embedded form.
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$gallery = $h->view === 'footer-layouts';
$hosted = esc_url($h->str('footer.newsletterUrl'), array('https'));
$account = $h->str('footer.senderAccount');
$form_id = $h->str('footer.senderForm');
$sender = $h->view !== 'woo' && $account !== '' && $form_id !== '';
if ($gallery ? empty($view_args['newsletter']) : !$h->on('show.footer.newsletter') || (!$sender && $hosted === '')) {
	return '';
}

$preview = $gallery || ($sender && class_exists('TTOS_Content_Drafts') && TTOS_Content_Drafts::previewing());
$privacy = '<a href="' . esc_url($h->url('privacy')) . '">' . $h->U('legalPrivacy') . '</a>';
$note = '<p class="sfoot__offer-note">' . $h->U('footerOfferUnsubscribe') . ' ' . $privacy . '</p>';
if ($preview) {
	$signup = '<form class="sfoot__offer-card" method="dialog" autocomplete="off" data-offers-preview aria-describedby="offers-preview-note">'
		. '<div class="sfoot__offer-fields"><label>' . $h->U('footerOfferFirstName') . '<input type="text" maxlength="80"></label>'
		. '<label>' . $h->U('footerOfferEmail') . '<input type="email" required></label></div>'
		. '<label class="sfoot__offer-consent"><input type="checkbox" required> ' . $h->U('footerOfferConsent') . '</label>'
		. '<button class="sfoot__signup-link" type="submit">' . $h->U('footerNewsletterAction') . '</button>'
		. $note . '<p id="offers-preview-note" class="sfoot__offer-note" role="status" data-preview-done="'
		. $h->a($h->ux('footerOfferPreviewDone')) . '">' . $h->U('footerOfferPreview') . '</p></form>';
} elseif ($sender) {
	$signup = '<div class="sfoot__offer-card sfoot__offer-embed" data-offers-account="' . $h->a($account) . '" data-offers-loading="'
		. $h->a($h->ux('footerOfferLoading')) . '" data-offers-unavailable="'
		. $h->a($h->ux('footerOfferUnavailable')) . '"><div class="sender-form-field" data-sender-form-id="' . $h->a($form_id) . '"></div>'
		. '<p class="sfoot__offer-note" role="status" data-offers-status hidden></p>'
		. ($hosted !== '' ? '<p class="sfoot__offer-note"><a href="' . $hosted . '">' . $h->U('footerOfferHostedLink') . '</a></p>'
			: '<noscript><p class="sfoot__offer-note">' . $h->U('footerOfferUnavailable') . '</p></noscript>')
		. $note . '</div>';
} else {
	$signup = '<div><a class="sfoot__signup-link" href="' . $hosted . '">' . $h->U('footerNewsletterAction') . ' ' . $h->arrow() . '</a>' . $note . '</div>';
}

return '<section class="sfoot__newsletter" aria-labelledby="footer-newsletter-title"><div class="wrap sfoot__newsletter-in'
	. ($preview || $sender ? ' sfoot__newsletter-in--form' : '') . '"><div><h2 id="footer-newsletter-title">'
	. $h->U('footerNewsletterTitle') . '</h2><p>' . $h->U('footerNewsletterText') . '</p></div>' . $signup . '</div></section>';
