<?php
/**
 * Chrome: promo bar, header, the mobile menu and social panels, and the icon sprite.
 * Port of site.js chrome() 137, paintPromo() 151, socialPanel() 559, navPanel() 571 and index.html.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$b = $h->brand;
$view = $h->view;
$name = (string) $b['name'];
$review = TT_Store::reviewing_recipe();
$ordering_enabled = TT_Cart::enabled() && !$review;
$links = array(array('menu', 'navMenu'), array('about', 'navAbout'));
if ($h->get('biz.blog')) {
	$links[] = array('blog', 'navJournal');
}
$links[] = array('contact', 'navContact');

/* Promo bar */
$pr = (array) $h->get('promo');
$promo = '';
if (!empty($pr['on']) && !empty($pr['text']) && $view !== 'checkout' && $h->on('show.site.promo')) {
	$promo = '<aside class="promo" id="promo" aria-label="' . $h->a($h->ux('promoLabel')) . '"><div class="promo__in"><span class="promo__spark" aria-hidden="true">✦</span><p class="promo__text">' . $h->T('promo.text')
		. (!empty($pr['code']) ? ' <button type="button" class="promo__code" data-action="promo-copy" aria-label="' . $h->a($h->ux('copyCode', array('code' => $pr['code']))) . '">' . $h->e($pr['code']) . $h->icon('link') . '</button>' : '') . '</p>'
		. (!empty($pr['link']) && $view !== 'menu' ? '<a class="promo__go" href="' . esc_url($pr['link'][0] === '#' ? $h->url(ltrim((string) $pr['link'], '#/')) : (string) $pr['link']) . '">' . ($h->ordering['open'] && $h->str('promo.cta') !== '' ? $h->T('promo.cta') : $h->U($h->cta_key())) . ' ' . $h->arrow() . '</a>' : '')
		. '<button type="button" class="promo__x" data-action="promo-close" aria-label="' . $h->a($h->ux('hideOffer')) . '">' . $h->icon('close') . '</button></div></aside>';
}

$header = $h->view_file('site-header');

/* Site menu panel, opened by storefront.js at any width. */
$all = array_merge($links, array(array('allergens', 'legalAllergens'), array('account', 'yourAccount')));
if (TT_Features_Front::on('meal_deals')) {
	$all[] = array('meal-deals', 'mealDeals');
}
if (TT_Features_Front::on('loyalty') || TT_Features_Front::on('stamp_cards')) {
	$all[] = array('rewards', 'rewardsTitle');
}
if (TT_Routes::native_core()) $all = array_merge($all, TT_Core_Menu::links());
$all[] = array('tracker', 'trackOrder');
$label = static function (string $key, int $i) use ($h): string {
	return '<p class="navp__label" style="--i:' . $i . '"><span>' . $h->U($key) . '</span></p>';
};
$items = '';
foreach ($all as $i => $l) {
	$url = $h->url($l[0]);
	if ($l[0] === 'menu' && $review) $url = add_query_arg(array('tt_look' => $h->look['key']), $url);
	$items .= '<li style="--i:' . ($i + 2) . '"><a href="' . esc_url($url) . '"' . ($view === $l[0] ? ' aria-current="page"' : '') . '><span>' . $h->U($l[1]) . '</span>' . $h->icon('chev') . '</a></li>';
}
if (!empty($h->site['coreLanguages']) && in_array($view, array('home','about','contact','menu','menu-landing','browse'), true)) {
	$page = $view === 'home' ? '' : ($view === 'menu-landing' ? 'menu' : $view);
	$base = remove_query_arg('tos_lang', $h->url($page));
	foreach ($h->site['coreLanguages'] as $code=>$nameText) {
		if ($code === ($h->site['coreLanguage'] ?? 'en')) continue;
		$url = add_query_arg('tos_lang', $code, $base);
		$items .= '<li><a data-tos-language-choice lang="' . esc_attr($code === 'zh' ? 'zh-CN' : $code) . '" href="' . esc_url($url) . '"><span>' . esc_html($nameText) . '</span>' . $h->icon('chev') . '</a></li>';
	}
}
$t = $h->today_hours();
$soc = '';
foreach (TT_Renderer::SOCIAL as $k => $l) {
	$url = (string) ($h->get('biz.social.' . $k) ?? '');
	if ($url !== '' && $h->on('show.site.socials')) {
		$soc .= '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer" aria-label="' . $h->a($h->ux('opensNewTab', array('name' => $l))) . '">' . $h->icon($k) . '</a>';
	}
}
$z = $h->zones();
$panel = '<div class="navp" id="navPanel" role="dialog" aria-modal="true" aria-label="' . $h->a($h->ux('siteMenu')) . '" hidden><div class="navp__in">'
	. '<button type="button" class="navp__close icon-btn" data-action="close-nav" aria-label="' . $h->a(__('Close menu', 'takeaway-theme')) . '">' . $h->icon('close') . '</button>'
	. '<div class="navp__quick" style="--i:0"><a class="navp__qa navp__qa--primary" href="' . esc_url($h->cta_url($h->can_add() ? 'menu' : 'browse')) . '"' . (in_array($h->view, array('menu', 'menu-landing'), true) && $h->can_add() && !$review ? ' data-action="order-entry" aria-haspopup="dialog"' : '') . '>' . $h->icon('bag') . '<span>' . $h->U($h->cta_key()) . '</span></a>'
	. '<a class="navp__qa" href="' . esc_url($h->tel_href()) . '">' . $h->icon('phone') . '<span>' . $h->U('callUs') . '</span></a>'
	. '<a class="navp__qa" href="' . esc_url($h->directions()) . '" target="_blank" rel="noopener noreferrer">' . $h->icon('pin') . '<span>' . $h->U('findUs') . '</span></a>'
	. '<button type="button" class="navp__qa" data-action="share-native">' . $h->icon('share') . '<span>' . $h->U('share') . '</span></button></div>'
	. '<div class="navp__explore" style="--i:1">' . $label('explore', 1)
	. '<nav class="navp__links" aria-label="' . $h->a($h->ux('siteNav')) . '"><ul>' . $items . '</ul></nav></div>'
	. '<div class="navp__card" style="--i:2">' . $label('visitOrCall', 0)
	. '<dl class="navp__contact"><div><dt>' . $h->U('today') . '</dt><dd class="navp__open">' . $h->e(TT_Routes::native_core() && !$review ? $h->status_text() : ($t[1] !== '' ? $h->ux('open') . ' ' . $h->hours_text($t) : $h->ux('closedTodayShort'))) . '</dd></div>'
	. '<div><dt>' . $h->U('call') . '</dt><dd><a href="' . esc_url($h->tel_href()) . '">' . $h->e($h->str('biz.phone')) . '</a></dd></div>'
	. '<div><dt>' . $h->U('address') . '</dt><dd>' . $h->e($h->address()) . '</dd></div>'
	. ($z ? '<div><dt>' . $h->U('deliveringToLabel') . '</dt><dd>' . $h->e(implode(', ', $z)) . '</dd></div>' : '') . '</dl>'
	. '<div class="navp__soc">' . $soc . '</div></div></div></div>';

$sprite = (string) file_get_contents(__DIR__ . '/sprite.svg');

/* Closed: no orders and no pre-orders right now (Takeaway OS decides). */
$closed = '';
if ($ordering_enabled && !$h->can_add()) {
	$phone = $h->str('biz.phone');
	$email = $h->str('biz.email');
	$email_url = $h->has_contact_form() ? $h->url('contact') . '#contact-form' : ($email !== '' ? 'mailto:' . $email : '');
	$actions = $phone !== '' ? '<a class="oclosed__go oclosed__phone" href="' . esc_url($h->tel_href()) . '">' . $h->e($phone) . '</a>' : '';
	if ($email_url !== '') {
		$actions .= '<a class="oclosed__go" href="' . esc_url($email_url) . '">' . $h->U('emailUs') . '</a>';
	}
	$closed = '<div class="oclosed" role="region" aria-label="' . $h->a($h->ux('openingHours')) . '"><div class="oclosed__in">' . $h->icon('clock')
		. '<p role="status"><b>' . $h->U('closedCta') . '</b> ' . $h->e($h->status_text()) . '</p>'
		. ($actions !== '' ? '<div class="oclosed__actions">' . $actions . '</div>' : '') . '</div></div>';
}

$basket = '<dialog id="tt-basket" class="basket-drawer" aria-labelledby="tt-basket-title"><div class="sbag__head"><h2 id="tt-basket-title">' . $h->U('yourOrder') . '</h2><span data-bag-label aria-live="polite" aria-atomic="true">' . $h->e($h->ux('itemsCount', array('n' => 0))) . '</span><form method="dialog"><button type="submit" class="icon-btn" aria-label="' . $h->a($h->ux('closeBasket')) . '">' . $h->icon('close') . '</button></form></div>'
	. '<div data-bag-content><div class="sbag__empty"><p><b>' . $h->U('bagEmpty') . '</b> ' . $h->U('bagEmptyText') . '</p><a href="' . esc_url($h->url('menu')) . '">' . $h->U('navMenu') . '</a></div></div></dialog>';

// Phones retain the quick basket total even if the header scrolls away.
$bagbar = TT_Cart::enabled() && in_array($view, array('home', 'menu', 'menu-landing', 'browse'), true)
	? '<div class="bagbar" id="bagbar" hidden><button type="button" class="bagbar__btn" data-action="open-bag" aria-haspopup="dialog" aria-controls="tt-basket"><span class="bagbar__count" data-bag-count>0</span><span>' . $h->U('viewBag') . '</span><span class="bagbar__total num" data-bag-total></span></button></div>'
	: '';

$banners = $promo !== '' ? '<div class="storefront-banners">' . $promo . '</div>' : '';
return $sprite . '<a class="tt-skip-link" href="#app">' . $h->U('skipToContent') . '</a>' . $banners . $header . $closed . $panel . (TT_Cart::enabled() ? $basket : '') . $bagbar
	. (in_array($view, array('home', 'menu', 'menu-landing', 'browse'), true) ? $h->view_file('order-dialogs') : '');
