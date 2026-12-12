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

/* Header */
$nav = '';
foreach ($links as $l) {
	$current = $view === $l[0] || ($l[0] === 'menu' && in_array($view, array('browse', 'menu-landing'), true));
	$nav .= '<a href="' . esc_url($h->url($l[0])) . '"' . ($current ? ' aria-current="page"' : '') . '>' . $h->U($l[1]) . '</a>';
}
$logo = $b['logo'] ? $h->src_attr($b['logo']) : '';
$header = '<header class="nav" id="nav"><div class="nav__inner">'
	. '<a class="brand' . ($review ? ' brand--wordmark' : '') . '" href="' . esc_url($h->url('')) . '"><span class="brand__mark' . ($logo ? ' has-logo' : '') . '" aria-hidden="true">' . ($logo ? '<img src="' . $logo . '" alt="">' : '') . '</span><span class="brand__name"' . ($h->edit ? ' data-edit="brand.name"' : '') . '>' . $h->e($name) . '</span></a>'
	. '<nav class="nav__links" id="navLinks" aria-label="' . $h->a($h->ux('siteNav')) . '">' . $nav . '</nav>'
	. '<div class="nav__service" id="navService"></div>'
	. '<div class="nav__actions">'
	. '<button type="button" class="icon-btn nav__share" data-action="toggle-social" aria-expanded="false" aria-controls="socPanel" aria-label="' . $h->a($h->ux('openSocial')) . '">' . $h->icon('share') . '</button>'
	. '<a class="icon-btn" href="' . esc_url($h->url('account')) . '" data-route="account" aria-label="' . $h->a($h->ux('yourAccount')) . '">' . $h->icon('user') . '</a>'
	. (!in_array($view, array('checkout', 'order'), true) ? '<a class="nav__cta nav__tel" id="navCta" href="' . esc_url($h->tel_href()) . '" aria-label="' . $h->a($h->ux('callLabel', array('name' => $name, 'phone' => $h->str('biz.phone')))) . '">' . $h->icon('phone') . '<span class="nav__telnum">' . $h->e($h->str('biz.phone')) . '</span></a>' : '')
	. ($ordering_enabled ? '<button type="button" class="bag-btn" data-action="open-bag" aria-haspopup="dialog" aria-controls="tt-basket" aria-label="' . $h->a($h->ux('openBag', array('n' => 0))) . '">' . $h->icon('bag') . '<span class="bag-btn__count" data-bag-count>0</span></button>' : '')
	. '<button type="button" class="icon-btn nav__burger" data-action="open-nav" aria-expanded="false" aria-controls="navPanel" aria-label="' . $h->a($h->ux('openMenu')) . '"><span class="burger" aria-hidden="true"><span></span><span></span><span></span></span></button>'
	. '</div></div>'
	. '<section class="socp" id="socPanel" aria-labelledby="socTitle" hidden>' . $h->part('social_panel') . '</section>'
	. '</header>';
if ($view === 'menu-landing') {
	$header = $h->view_file('menu-hub-header');
}

/* Mobile menu panel: rendered now, opened by storefront.js. */
$all = array_merge(array(array('', 'home')), $links, array(array('account', 'yourAccount')));
$label = static function (string $key, int $i) use ($h): string {
	return '<p class="navp__label" style="--i:' . $i . '"><span>' . $h->U($key) . '</span></p>';
};
$items = '';
foreach ($all as $i => $l) {
	$items .= '<li style="--i:' . ($i + 2) . '"><a href="' . esc_url($h->url($l[0])) . '"' . ($view === ($l[0] === '' ? 'home' : $l[0]) ? ' aria-current="page"' : '') . '><span>' . $h->U($l[1]) . '</span>' . $h->icon('chev') . '</a></li>';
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
	. '<div class="navp__quick" style="--i:0"><a class="navp__qa navp__qa--primary" href="' . esc_url($h->url('menu')) . '">' . $h->icon('bag') . '<span>' . $h->U($h->cta_key()) . '</span></a>'
	. '<a class="navp__qa" href="' . esc_url($h->tel_href()) . '">' . $h->icon('phone') . '<span>' . $h->U('callUs') . '</span></a>'
	. '<a class="navp__qa" href="' . esc_url($h->directions()) . '" target="_blank" rel="noopener noreferrer">' . $h->icon('pin') . '<span>' . $h->U('findUs') . '</span></a>'
	. '<button type="button" class="navp__qa" data-action="share-native">' . $h->icon('share') . '<span>' . $h->U('share') . '</span></button></div>'
	. $label('explore', 1)
	. '<nav class="navp__links" aria-label="' . $h->a($h->ux('siteNav')) . '"><ul>' . $items . '</ul></nav>'
	. '<div class="navp__card" style="--i:' . (count($all) + 2) . '">' . $label('visitOrCall', 0)
	. '<dl class="navp__contact"><div><dt>' . $h->U('today') . '</dt><dd class="navp__open">' . $h->e($t[1] !== '' ? $h->ux('open') . ' ' . $h->hours_text($t) : $h->ux('closedTodayShort')) . '</dd></div>'
	. '<div><dt>' . $h->U('call') . '</dt><dd><a href="' . esc_url($h->tel_href()) . '">' . $h->e($h->str('biz.phone')) . '</a></dd></div>'
	. '<div><dt>' . $h->U('address') . '</dt><dd>' . $h->e($h->address()) . '</dd></div>'
	. ($z ? '<div><dt>' . $h->U('deliveringToLabel') . '</dt><dd>' . $h->e(implode(', ', $z)) . '</dd></div>' : '') . '</dl>'
	. '<div class="navp__soc">' . $soc . '</div></div></div></div>';

$sprite = (string) file_get_contents(__DIR__ . '/sprite.svg');

/* Closed: no orders and no pre-orders right now (Takeaway OS decides). */
$closed = $view === 'menu-landing' || !$ordering_enabled || $h->can_add() ? '' : '<div class="oclosed" role="status"><div class="oclosed__in">' . $h->icon('clock') . '<p><b>' . $h->U('closedCta') . '</b> ' . $h->e($h->status_text()) . '</p><a class="oclosed__go" href="' . esc_url($h->url('contact')) . '">' . $h->U('callUs') . '</a></div></div>';

$basket = '<dialog id="tt-basket" class="basket-drawer" aria-labelledby="tt-basket-title"><div class="sbag__head"><h2 id="tt-basket-title">' . $h->U('yourOrder') . '</h2><span data-bag-label aria-live="polite" aria-atomic="true">' . $h->e($h->ux('itemsCount', array('n' => 0))) . '</span><form method="dialog"><button type="submit" class="icon-btn" aria-label="' . $h->a($h->ux('closeBasket')) . '">' . $h->icon('close') . '</button></form></div>'
	. '<div data-bag-content><div class="sbag__empty"><p><b>' . $h->U('bagEmpty') . '</b> ' . $h->U('bagEmptyText') . '</p><a href="' . esc_url($h->url('menu')) . '">' . $h->U('navMenu') . '</a></div></div></dialog>';

// Phones: the header bag button is hidden, so this bar opens the bag once it has something in it (storefront.js).
$bagbar = $ordering_enabled && in_array($view, array('home', 'menu', 'menu-landing', 'browse'), true)
	? '<div class="bagbar" id="bagbar" hidden><button type="button" class="bagbar__btn" data-action="open-bag" aria-haspopup="dialog" aria-controls="tt-basket"><span class="bagbar__count" data-bag-count>0</span><span>' . $h->U('viewBag') . '</span><span class="bagbar__total num" data-bag-total></span></button></div>'
	: '';

return $sprite . '<a class="tt-skip-link" href="#app">' . $h->U('skipToContent') . '</a>' . $promo . $header . $closed . $panel . ($ordering_enabled ? $basket : '') . $bagbar
	. (in_array($view, array('home', 'menu', 'menu-landing', 'browse'), true) ? $h->view_file('order-dialogs') : '');
