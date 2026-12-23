<?php
/**
 * Home sections and shared blocks. Ports of site.js: storyBlock() 323, history() 332, locDetails() 339,
 * locMedia() 187, blogTeaser() 347, vanSection() 362, faqSection() 482, pcBlock() 271,
 * heroReviews() 224, heroAlso() 214, heroApps() 213 and socialPanel() 559.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$name = static function () use ($h): string {
	return (string) $h->brand['name'];
};

$parts = array();

/* Postcode / collection picker in the hero dock. storefront.js handles the switch and the check. */
$parts['pc_block'] = static function (bool $live = true, string $input_id = 'pcIn', bool $details = false, string $context = '') use ($h): string {
	$preference = $context === 'catalogue';
	$entry = $context === 'order-entry';
	$native = TT_Routes::native_core() && !TT_Store::reviewing_recipe();
	$has_service = !$native && class_exists('TTOS_Operations');
	$delivery = !$native || TT_Core_Menu::delivery_enabled();
	$method = $has_service ? TTOS_Operations::current_checkout_method() : ($delivery ? 'delivery' : 'collection');
	$tabs = '';
	foreach (array('delivery' => array('bike', 'delivery'), 'collection' => array('store', 'collection')) as $mode => $m) {
		$tabs .= '<button type="button" data-action="pc-mode" data-mode="' . $mode . '"' . ($mode === 'delivery' && !$delivery ? ' hidden disabled' : '') . ' aria-pressed="' . ($mode === $method ? 'true' : 'false') . '">' . $h->icon($m[0]) . $h->U($m[1]) . '</button>';
	}
	if (!$preference && !empty($h->ordering['signin']) && !TT_Store::reviewing_recipe()) {
		return '<a class="sbtn sbtn--accent" href="' . esc_url($h->cta_url()) . '">' . $h->U('signInToPreorder') . '</a>';
	}
	if (!$preference && !$h->can_add() && !TT_Store::reviewing_recipe()) {
		return '<a class="sbtn sbtn--accent" href="' . esc_url($h->url('menu')) . '">' . $h->U('seeFullMenu') . '</a>';
	}
	$review = TT_Store::reviewing_recipe();
	$destination = $h->url($h->view === 'menu-landing' ? 'browse' : 'menu');
	$button = $h->str('home.orderButton');
	$button = $button !== '' && !TT_Routes::public_shell() ? $h->e($button) : $h->U($review ? 'orderNow' : $h->cta_key());
	$postcode = ($preference || $entry) && $has_service && function_exists('WC') && WC()->session
		? (string) WC()->session->get('ttos_order_postcode', '') : '';
	if ($preference) $button = $h->U('checkOrderPostcode');
	if ($entry) {
		$sign_in = !is_user_logged_in() && get_option('woocommerce_enable_guest_checkout') === 'no';
		$button = $h->U($sign_in ? 'continueToSignIn' : 'continueToMenu');
		$destination = $sign_in ? add_query_arg(array('tt_from' => 'order'), $h->url('account')) : $h->url('browse');
	}
	$fields = $has_service && !$review ? '<input type="hidden" name="ttos_action" value="select_fulfilment"><input type="hidden" name="ttos_confirm" value="' . ($preference ? '0' : '1') . '"><input type="hidden" name="ttos_fulfilment_method" value="' . $h->a($method) . '">'
		. '<input type="hidden" name="ttos_fulfilment_nonce" value="' . $h->a(wp_create_nonce('ttos_select_fulfilment')) . '">' : '';
	if ($entry && $fields !== '') $fields .= '<input type="hidden" name="ttos_menu_entry" value="1">';
	return '<form class="pc' . ($preference ? ' pc--catalogue' : '') . '" ' . ($review ? '' : 'data-form="postcode" ')
		. ($preference ? 'data-menu-fulfilment ' : '') . 'method="' . ($has_service && !$review ? 'post' : 'get') . '" action="' . esc_url($destination) . '">' . $fields . '<div class="pc__tabs" role="group" aria-label="' . $h->a($h->ux('orderMethod')) . '">' . $tabs . '</div>'
		. '<div class="pc__row"' . ($preference && $method === 'collection' ? ' hidden' : '') . '><label class="sr" for="' . $h->a($input_id) . '">' . $h->U('yourPostcode') . '</label><input id="' . $h->a($input_id) . '" ' . ($native ? 'data-core-postcode' : 'name="ttos_postcode"') . ' placeholder="' . $h->a($h->ux('enterPostcode')) . '" value="' . $h->a($postcode) . '" autocomplete="postal-code" maxlength="12"' . ($native && !$delivery ? ' hidden disabled' : ($preference ? ($method === 'delivery' ? ' required' : ' disabled') : '')) . '><button type="submit" class="sbtn sbtn--accent">' . $button . '</button></div>'
		. '<p class="pc__error" role="status" hidden></p>'
		. ($preference ? '<p class="pc__saved" role="status" hidden>' . $h->U('postcodeSaved') . '</p>' : '')
		. ($live ? '<p class="pc__live"><i></i>' . $h->e($native ? ($delivery ? __('Delivery and collection', 'takeaway-theme') : __('Collection', 'takeaway-theme')) : $h->ux('times', array('pickup' => $h->range('pickup'), 'delivery' => $h->range('delivery')))) . '</p>' : '')
		. ($details ? '<div class="pc__details"><span class="hh__status"><i></i>' . $h->e($h->status_text()) . '</span>' . $h->part('proof') . '</div>' : '')
		. '</form>';
};

/* Tripadvisor and hygiene proof under the dock. */
$parts['proof'] = static function () use ($h): string {
	if (!$h->on('show.home.proof')) {
		return '';
	}
	$ta = $h->on('show.site.ratings') && (float) $h->str('biz.ta.rating') > 0 && (int) $h->str('biz.ta.count') > 0 ? '<span class="proof">' . $h->icon('tripadvisor') . '<b>' . $h->e($h->str('biz.ta.rating')) . '</b> ' . $h->e($h->ux('taProof', array('count' => $h->str('biz.ta.count')))) . '</span>' : '';
	$hy = $h->on('show.site.hygiene') && $h->str('biz.hygiene') !== '' ? '<span class="proof proof--fhrs"><b>' . ($h->is_scot() ? $h->U('pass') : $h->e($h->str('biz.hygiene'))) . '</b> ' . $h->U('foodHygiene') . '</span>' : '';
	if (!$ta && !$hy) return '';
	return '<div class="hh__proof">' . $ta . $hy . '</div>';
};

/* Google rating card with rotating reviews. */
$parts['hero_reviews'] = static function (bool $hygiene_fallback = false) use ($h): string {
	if (!$h->on('show.home.hero_reviews')) {
		return '';
	}
	$rv = array_values(array_filter((array) $h->get('home.reviews'), static function ($review): bool {
		return is_array($review) && trim((string) ($review['text'] ?? '')) !== '';
	}));
	if (!$rv) {
		$hygiene = $h->str('biz.hygiene');
		return $hygiene_fallback && $h->on('show.site.hygiene') && preg_match('/^[0-5]$/D', $hygiene)
			? '<div class="hrev hrev--hygiene"><span class="hrev__score"><b>' . $h->e($hygiene) . '</b><span>' . $h->U('foodHygiene') . '</span></span></div>'
			: '';
	}
	$faces = '';
	foreach (array_slice($rv, 0, 3) as $r) {
		$faces .= '<i>' . $h->e(mb_substr((string) ($r['name'] ?? ''), 0, 1)) . '</i>';
	}
	$quotes = '';
	foreach ($rv as $i => $r) {
		$quotes .= '<span class="hrev__q' . ($i === 0 ? ' is-on' : '') . '"' . ($i ? ' aria-hidden="true"' : '') . '><q>' . $h->e($r['text'] ?? '') . '</q><cite>' . $h->e(($r['name'] ?? '') . ' · ' . ($r['src'] ?? '')) . '</cite></span>';
	}
	$rating = $h->str('biz.google.rating');
	$count = $h->str('biz.google.count');
	$score = (!TT_Routes::native_core() || TT_Store::reviewing_recipe()) && $h->on('show.site.ratings') && is_numeric($rating) && (float) $rating > 0 && (float) $rating <= 5 && preg_match('/[1-9]/', $count)
		? '<span class="hrev__score"><b>' . $h->e($rating) . '</b>' . $h->stars(5) . '<small>' . $h->e($h->ux('googleCount', array('count' => $count))) . '</small></span>'
		: '';
	$jump = $h->on('show.home.reviews');
	return ($jump ? '<button type="button" class="hrev" data-action="jump" data-to="reviews">' : '<div class="hrev">')
		. '<span class="hrev__top"><span class="hrev__faces" aria-hidden="true">' . $faces . '<i>+</i></span>' . $score . '</span>'
		. '<span class="hrev__quotes">' . $quotes . '</span>' . ($jump ? '</button>' : '</div>');
};

$apps = static function () use ($h): string {
	if (!$h->on('show.site.apps')) {
		return '';
	}
	$a = (array) $h->get('biz.apps');
	return (!empty($a['ios']) ? '<a class="appb" href="' . esc_url((string) $a['ios']) . '" target="_blank" rel="noopener">' . $h->icon('apple') . '<span><small>' . $h->U('appStoreSmall') . '</small>' . $h->U('appStore') . '</span></a>' : '')
		. (!empty($a['android']) ? '<a class="appb" href="' . esc_url((string) $a['android']) . '" target="_blank" rel="noopener">' . $h->icon('gplay') . '<span><small>' . $h->U('googlePlaySmall') . '</small>' . $h->U('googlePlay') . '</span></a>' : '');
};
$partners = static function (string $cls = '') use ($h): string {
	if (!$h->on('show.site.partners')) {
		return '';
	}
	$out = '';
	foreach (TT_Renderer::PARTNERS as $k => $p) {
		$url = (string) ($h->get('biz.partners.' . $k) ?? '');
		if ($url !== '') {
			$out .= '<a class="partner" href="' . esc_url($url) . '" target="_blank" rel="noopener' . $cls . '" style="--pc:' . $p[1] . '"><i' . ($cls ? ' aria-hidden="true"' : '') . '></i>' . $h->U('partner' . ucfirst($k)) . '</a>';
		}
	}
	return $out;
};

$parts['hero_apps'] = static function () use ($h, $apps): string {
	$a = $apps();
	return $a !== '' ? '<div class="happs">' . $a . '</div>' : '';
};

/* "Also on": delivery apps and the shop's own apps. Empty links are hidden. */
$parts['hero_also'] = static function (bool $only_partners = true) use ($h, $apps, $partners): string {
	$p = $partners();
	$a = $only_partners ? '' : $apps();
	if ($p === '' && $a === '') {
		return '';
	}
	return '<div class="halso">' . ($a !== '' ? '<div class="halso__row">' . $a . '</div>' : '')
		. ($p !== '' ? '<div class="halso__row"><span class="halso__lbl">' . $h->U('alsoOn') . '</span>' . $p . '</div>' : '') . '</div>';
};

/* Street food van: where the van is and whether the hatch is open. */
$parts['van'] = static function () use ($h): string {
	$v = $h->get('biz.van');
	if (!is_array($v)) {
		return '';
	}
	$t = $h->today_hours();
	$mins = (int) wp_date('G') * 60 + (int) wp_date('i');
	$to_m = static function (string $x): int {
		$p = array_map('intval', explode(':', $x . ':0'));
		return $p[0] * 60 + $p[1];
	};
	$open = false;
	if ($t[1] !== '' && $t[2] !== '') {
		$a = $to_m($t[1]);
		$b = $to_m($t[2]);
		$open = $b <= $a ? ($mins >= $a || $mins < $b) : ($mins >= $a && $mins < $b);
	}
	$status = $open ? $h->ux('vanOpen') : ($t[1] !== '' ? $h->ux('vanOpensAt', array('time' => $t[1])) : $h->ux('vanOff'));
	$week = '';
	foreach ((array) ($v['week'] ?? array()) as $w) {
		$w = array_values((array) $w);
		$week .= '<li><b>' . $h->e($w[0] ?? '') . '</b><span>' . $h->e($w[1] ?? '') . '</span><small>' . $h->e($w[2] ?? '') . '</small></li>';
	}
	return '<section class="sec van"><div class="wrap van__in"><div class="van__live' . ($open ? ' is-open' : '') . '"><p class="van__status"><i></i>' . $h->e($status) . '</p><h2 class="sh2">' . $h->U('findVan') . '</h2><p class="van__spot">' . $h->icon('pin') . '<span><b>' . $h->T('biz.van.spot', 'span') . '</b>' . $h->T('biz.van.look', 'span') . '</span></p><a class="sbtn sbtn--pop" href="' . esc_url($h->directions()) . '" target="_blank" rel="noopener">' . $h->U('directions') . ' ' . $h->arrow() . '</a></div>'
		. '<ol class="van__week">' . $week . '</ol>'
		. '<div class="van__steps"><h3>' . $h->U('skipQueue') . '</h3><ol><li><b>1</b>' . $h->U('vanStep1') . '</li><li><b>2</b>' . $h->U('vanStep2') . '</li><li><b>3</b>' . $h->U('vanStep3') . '</li></ol><a class="sbtn sbtn--accent" href="' . esc_url($h->url('menu')) . '">' . $h->U('orderAhead') . ' ' . $h->arrow() . '</a></div></div></section>';
};

/* Tonight's favourites. */
$parts['taster'] = static function (bool $bom = false) use ($h): string {
	$layout = TT_Layouts::choice('home.favouritesStyle', $h->str('home.favouritesStyle'));
	$cards = '';
	$ids = (array) $h->get('home.popular');
	$items = $h->items($ids);
	if (!$ids && ($layout === 'compact' || $layout === 'categories' || isset(TT_Layouts::OPENINGS[$h->str('home.heroStyle')]))) {
		$items = array_slice(array_values(array_filter(TT_Menu_Source::items(), static function ($dish) {
			return !$dish['sold'];
		})), 0, $layout === 'categories' ? null : 4);
	}
	$filters = '';
	if ($layout === 'categories') {
		$used = array_unique(array_column($items, 'cat'));
		foreach (TT_Menu_Source::cats() as $cat) {
			if (in_array($cat[0], $used, true) && count($used) > 1) {
				$filters .= '<button type="button" data-home-filter="' . $h->a($cat[0]) . '" aria-pressed="false">' . $h->e($cat[1]) . '</button>';
			}
		}
		if ($filters) {
			$filters = '<div class="home-filters"><button type="button" data-home-filter="" aria-pressed="true">' . $h->U('everything') . '</button>' . $filters . '</div>';
		}
	}
	if ($bom) {
		$items = array_slice($items, 0, 4);
	}
	foreach ($items as $i => $it) {
		if ($bom) {
			$url = add_query_arg(array('category' => $it['cat']), $h->url('browse')) . '#dish-' . $it['id'];
			$cards .= '<a class="tcard bom-dish" href="' . esc_url($url) . '">'
				. '<span class="tcard__img">' . $h->img($h->cut($it)) . '</span><span class="tcard__body">'
				. '<span class="tcard__name">' . $h->e($it['name']) . '</span><span class="tcard__meta">' . $h->money((int) $it['price']) . '</span>'
				. $h->icon('chev') . '</span></a>';
			continue;
		}
		$photo = !empty($it['taster']) ? $it['taster'] : ($layout === 'taster' ? $h->cut($it) : ($it['img'] ?: $h->cut($it)));
		$cards .= '<button type="button" data-category="' . $h->a($it['cat']) . '" class="tcard' . ($i === 0 ? ' tcard--big' : '') . '" data-action="item" data-id="' . $h->a($it['id']) . '"' . ($h->can_add() ? '' : ' disabled aria-disabled="true"') . '>'
			. ($i < 3 ? '<span class="tcard__rank">' . $h->e($h->ux('rank', array('n' => $i + 1))) . '</span>' : '')
			. '<span class="tcard__img">' . ($layout === 'price-list' ? '' : $h->img($photo)) . '</span><span class="tcard__body"><span class="tcard__name">' . $h->e($it['name']) . '</span>' . ($layout === 'taster' ? '' : '<span class="tcard__description">' . $h->e($it['desc']) . '</span>') . '<span class="tcard__meta">' . $h->money((int) $it['price']) . ($it['badge'] !== '' ? ' · ' . $h->e($it['badge']) : '') . '</span></span>'
			. ($h->can_add() ? '<span class="tcard__add" aria-hidden="true">' . $h->icon('plus') . '</span>' : '') . ($h->can_add() ? '<span class="sr">' . $h->U('viewOptions') . '</span>' : '') . '</button>';
	}
	if ($cards === '') {
		return '';
	}
	return '<section class="sec sec--taster sec--favourites-' . $h->a($layout) . '"><div class="wrap"><div class="sec__head"><div>' . $h->T('home.tasterTitle', 'h2', 'sh2') . $h->T('home.tasterLede', 'p', 'slede') . '</div><a class="slink" href="' . esc_url($h->url('browse') . (in_array($h->look['key'], array('van', 'hot-fold'), true) ? '#cat-' . ($h->look['menu']['categories'][0][0] ?? '') : '')) . '">' . $h->U('seeFullMenu') . ' ' . $h->arrow() . '</a></div>'
		. $filters . '<div class="taster">' . $cards . '</div></div></section>';
};

/* Reels shelf and the reviews grid share one section. */
$parts['reels'] = static function (string $marquee = '') use ($h): string {
	$show_reels = $h->on('show.home.reels');
	$reels = $show_reels ? array_values(array_filter((array) $h->get('home.reels'), 'is_array')) : array();
	$reviews = $h->on('show.home.reviews') ? array_values(array_filter((array) $h->get('home.reviews'), 'is_array')) : array();
	$dishes = array();
	if ($show_reels && !$reels && TT_Store::reviewing_recipe()) {
		// A look may name its own shelf, so this row need not repeat the favourites above it.
		$featured = $h->items((array) ($h->get('home.shelf') ?: $h->get('home.popular')));
		$dishes = array_slice(array_filter($featured ?: TT_Menu_Source::items(), static function (array $item): bool {
			return !empty($item['taster']) || !empty($item['img']);
		}), 0, 5);
	}
	if (!$reels && !$reviews && !$dishes) {
		return '';
	}
	$r_html = '';
	foreach ($reels as $i => $r) {
		$handle = (string) ($r['handle'] ?? '');
		$r_html .= '<article class="reel" style="--d:' . ($i * 1.3) . 's">' . $h->PH('home.reels.' . $i . '.img', 'reel__img')
			. '<div class="reel__bar"><i></i></div><div class="reel__top"><span class="reel__av">' . $h->e(mb_strtoupper(mb_substr($handle, 1, 1))) . '</span>' . $h->T('home.reels.' . $i . '.handle') . '</div>'
			. '<div class="reel__foot">' . $h->T('home.reels.' . $i . '.caption', 'div') . '<span class="reel__views">' . $h->icon('play') . $h->T('home.reels.' . $i . '.views') . ' ' . $h->U('views') . '</span></div>'
			. (!empty($r['likes']) ? '<div class="reel__rail" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 20S3.5 15 3.5 8.900A4.600 4.600 0 0 1 12 6.500a4.600 4.600 0 0 1 8.500 2.400C20.500 15 12 20 12 20z"/></svg><b>' . $h->e($r['likes']) . '</b><svg viewBox="0 0 24 24"><path d="M4 5h16v11h-9l-5 4v-4H4z"/></svg><svg viewBox="0 0 24 24"><path d="M21 3 10 14M21 3l-7 18-4-7-7-4z"/></svg></div>' : '') . '</article>';
	}
	// A look can give its shelf real-life photos; dishes without one keep their cut-out.
	$photos = (array) $h->get('home.shelfPhotos');
	foreach ($dishes as $dish) {
		$photo = $photos[$dish['id'] ?? ''] ?? '';
		if ($photo !== '') {
			$r_html .= '<article class="reel reel--photo"><figure class="ph reel__img">' . $h->img($h->src($photo)) . '</figure>'
				. '<div class="reel__foot"><div>' . $h->e($dish['name']) . '</div></div></article>';
			continue;
		}
		$image = !empty($dish['taster']) ? $dish['taster'] : $dish['img'];
		$r_html .= '<article class="reel reel--dish"><figure class="ph reel__img">' . $h->img($image) . '</figure>'
			. '<div class="reel__foot"><div>' . $h->e($dish['name']) . '</div></div></article>';
	}
	$v_html = '';
	foreach ($reviews as $i => $r) {
		if (TT_Routes::native_core() && !TT_Store::reviewing_recipe()) {
			$v_html .= '<figure class="review">' . $h->stars((int) $r['rating'])
				. '<blockquote>' . $h->e($r['text']) . '</blockquote><figcaption>'
				. $h->e($r['name'] . ' · ' . $r['src']) . '</figcaption></figure>';
			continue;
		}
		$v_html .= '<figure class="review">' . $h->stars(5) . $h->T('home.reviews.' . $i . '.text', 'blockquote') . '<figcaption>' . $h->T('home.reviews.' . $i . '.name', 'b') . ' · ' . $h->e($r['src'] ?? '') . '</figcaption></figure>';
	}
	$has_shelf = $r_html !== '';
	$feed = $reels ? $h->str('home.feedTitle') : ''; // A social feed with its own heading; the reviews below keep theirs.
	$shelf_title = $feed !== '' ? $feed : ($dishes ? $h->ux('fromKitchen') : $h->str('home.reelsTitle'));
	$review_heading = $h->T('home.reelsTitle', 'h2', 'sh2') . $h->T('home.reelsLede', 'p', 'slede');
	$heading = $dishes ? '<h2 class="sh2">' . $h->U('fromKitchen') . '</h2>' : ($feed !== '' ? $h->T('home.feedTitle', 'h2', 'sh2') . $h->T('home.feedLede', 'p', 'slede') : $review_heading);
	return '<section class="sec sec--reels' . ($marquee !== '' ? ' sec--order-poster-reviews' : '') . ($has_shelf ? '' : ' sec--noreels') . '">' . $marquee . '<div class="wrap"><div class="sec__head"><div>' . $heading . '</div><div class="shelf__nav"' . ($has_shelf ? '' : ' hidden') . '><button type="button" data-action="reels" data-dir="-1" aria-label="' . $h->a($h->ux('scrollBack')) . '">' . $h->icon('back') . '</button><button type="button" data-action="reels" data-dir="1" aria-label="' . $h->a($h->ux('scrollForward')) . '">' . $h->icon('chev') . '</button></div></div></div>'
		. ($has_shelf ? '<div class="reels" id="reels" tabindex="0" role="region" aria-label="' . $h->a($shelf_title) . '">' . $r_html . '</div>' : '')
		. ($v_html !== '' ? '<div class="wrap">' . ($dishes || $feed !== '' ? '<div class="reels__review-heading">' . $review_heading . '</div>' : '') . '<div class="reviews" id="reviews">' . $v_html . '</div></div>' : '')
		. '</section>';
};

/* Story at a glance: a since stamp, a close-up photo, milestones and the founder's words. */
$parts['story'] = static function () use ($h, $name): string {
	$st = (array) $h->get('story');
	$steps = '';
	if (!$h->get('history') && !empty($st['steps'])) {
		foreach ((array) $st['steps'] as $i => $s) {
			$steps .= '<li><b' . $h->de('story.steps.' . $i . '.0') . '>' . $h->e($s[0] ?? '') . '</b><span' . $h->de('story.steps.' . $i . '.1') . '>' . $h->e($s[1] ?? '') . '</span></li>';
		}
		$steps = '<ol class="story__steps">' . $steps . '</ol>';
	}
	$detail = $h->src($h->get('home.aboutImg2'));
	$photo = $detail ?: $h->src($h->get('home.aboutImg'));
	$pol = $photo ? '<figure class="story__pol"' . ($h->edit ? ' data-edit-img="home.aboutImg2"' : '') . '>'
		. $h->img($photo, '') . ($h->edit || $h->str('story.cap') !== '' ? $h->T('story.cap', 'figcaption') : '') . '</figure>' : '';
	$stamp = $h->str('biz.since') !== '' ? '<span class="story__stamp" aria-hidden="true"><small>' . $h->U('since') . '</small><b>' . $h->e($h->str('biz.since')) . '</b></span>' : '';
	$quote = !empty($st['quote']) ? '<blockquote class="story__quote"><div class="story__words">“' . $h->T('story.quote') . '”</div><footer' . $h->de('story.by') . '>' . $h->e($st['by'] ?? '') . '</footer></blockquote>' : '';
	$more = $h->str('story.more') !== '' ? $h->T('story.more', 'p', 'story__more') : '';
	$points = '';
	foreach ((array) ($st['points'] ?? array()) as $i => $point) {
		$points .= '<div><dt' . $h->de('story.points.' . $i . '.0') . '>' . $h->e($point[0] ?? '') . '</dt><dd' . $h->de('story.points.' . $i . '.1') . '>' . $h->e($point[1] ?? '') . '</dd></div>';
	}
	$points = $points !== '' ? '<dl class="story__points">' . $points . '</dl>' : '';
	return '<section class="sec"><div class="wrap story"><div class="story__media">' . $h->PH('home.aboutImg', 'story__img', false, $h->ux('tableOfDishes', array('name' => $name())))
		. $pol . $stamp . '</div>'
		. '<div class="story__copy"><div class="eyebrow">' . $h->U('ourStory') . '</div>' . $h->T('home.aboutTitle', 'h2', 'sh2') . $h->T('home.aboutText', 'p', 'slede') . $more . $steps . $points . $quote . '<a class="sbtn sbtn--ghost" href="' . esc_url($h->url('about')) . '">' . $h->U('readOurStory') . ' ' . $h->arrow() . '</a></div></div></section>';
};

/* Then and now. Old photos are always shown in black and white (CSS). */
$parts['history'] = static function () use ($h): string {
	$hs = $h->get('history');
	if (!is_array($hs)) {
		return '';
	}
	$pic = static function (string $k) use ($h, $hs): string {
		return '<div class="hist__pic hist__pic--' . $k . '">' . $h->T('history.' . $k . '.year', 'span', 'hist__yr') . $h->PH('history.' . $k . '.img', 'hist__img') . $h->T('history.' . $k . '.caption', 'p', 'hist__cap') . '</div>';
	};
	$line = '';
	foreach ((array) ($hs['steps'] ?? array()) as $i => $s) {
		$line .= '<li>' . $h->T('history.steps.' . $i . '.0', 'b') . $h->T('history.steps.' . $i . '.1') . '</li>';
	}
	return '<section class="hist"><div class="wrap"><div class="hist__head"><div class="eyebrow">' . $h->U('thenAndNow') . '</div>' . $h->T('history.title', 'h2', 'sh2') . $h->T('history.lede', 'p', 'slede') . '</div>'
		. '<div class="hist__pair">' . $pic('then') . $pic('now') . '</div>'
		. '<ol class="hist__line">' . $line . '</ol></div></section>';
};

/* Address, phone, hours, delivery areas and facilities. Shared by home, about and contact. */
$parts['loc_details'] = static function () use ($h): string {
	$t = $h->today;
	$hours = '';
	foreach ($h->hours() as $i => $row) {
		$row = array_values((array) $row);
		$hours .= '<div' . ($i === $t ? ' class="is-today"' : '') . '><dt>' . $h->e($row[0] ?? '') . ($i === $t ? ' <em>' . $h->U('today') . '</em>' : '') . '</dt><dd>' . $h->e($h->hours_text($row)) . '</dd></div>';
	}
	$zones = '';
	if ($h->on('show.home.zones') && $h->zones()) {
		foreach ($h->zones() as $z) {
			$zones .= '<b>' . $h->e($z) . '</b>';
		}
		$zones = '<p class="zones"><span>' . $h->U('weDeliverTo') . '</span>' . $zones . '</p>';
	}
	$facs = '';
	foreach ((array) $h->get('biz.facilities') as $i => $f) {
		if (is_string($f) && trim($f) !== '') {
			$facs .= '<li>' . $h->icon('check') . '<span' . $h->de('biz.facilities.' . $i) . '>' . $h->e(trim($f)) . '</span></li>';
		}
	}
	return '<div class="loc__cards"><div class="loc__card">' . $h->icon('pin') . '<div><b>' . $h->e($h->str('biz.street')) . '</b><span>' . $h->e($h->str('biz.town') . ' ' . $h->str('biz.postcode')) . '</span><a class="slink" href="' . esc_url($h->directions()) . '" target="_blank" rel="noopener">' . $h->U('getDirections') . ' ' . $h->arrow() . '</a></div></div>'
		. '<div class="loc__card">' . $h->icon('phone') . '<div><b><a href="' . esc_url($h->tel_href()) . '">' . $h->e($h->str('biz.phone')) . '</a></b><span>' . $h->U('callToOrder') . '</span></div></div></div>'
		. '<dl class="hours">' . $hours . '</dl>'
		. $zones
		. '<div class="visit"><ul class="facs" aria-label="' . $h->a($h->ux('atTheShop')) . '">' . $facs . '</ul>' . $h->hygiene_badge() . '</div>';
};

$parts['loc_media'] = static function () use ($h, $name): string {
	$shop = $h->get('biz.shopImg');
	return '<div class="loc__media">' . ($shop ? '<div class="loc__shop">' . $h->PH('biz.shopImg', 'loc__shopimg', false, $h->ux('shopfrontAlt', array('name' => $name(), 'street' => $h->str('biz.street')))) . '<span class="loc__look">' . $h->icon('store') . (in_array($shop, array('approved/crispy-wok-shop.webp', 'approved/hot-fold-shop.webp'), true) ? 'Illustrative shopfront' : $h->U('lookForSign')) . '</span></div>' : '')
		. ($h->on('show.site.map') ? '<div class="loc__map">' . $h->map_frame() . '</div>' : '') . '</div>';
};

$parts['location'] = static function () use ($h): string {
	return '<section class="sec sec--tint"><div class="wrap loc"><div class="loc__copy"><p class="eyebrow">' . $h->U('visitOrOrder') . '</p>' . $h->T('home.locTitle', 'h2', 'sh2') . $h->part('loc_details') . '</div>' . $h->part('loc_media') . '</div></section>';
};

/* FAQ: generated answers from live details, then the owner's own questions. */
$hours_summary = static function () use ($h): string {
	$hs = $h->hours();
	$days = array();
	foreach ($hs as $r) {
		$days[] = (string) ($r[0] ?? '');
	}
	$out = array();
	$n = count($hs);
	for ($i = 0; $i < $n; $i++) {
		$j = $i;
		while ($j < $n - 1 && ($hs[$j + 1][1] ?? '') === ($hs[$i][1] ?? '') && ($hs[$j + 1][2] ?? '') === ($hs[$i][2] ?? '') && ($hs[$j + 1][3] ?? array()) === ($hs[$i][3] ?? array())) {
			$j++;
		}
		$span = $j > $i ? $days[$i] . ' ' . $h->ux($j > $i + 1 ? 'dayRangeTo' : 'dayRangeAnd') . ' ' . $days[$j] : $days[$i];
		$out[] = $span . ' ' . (!empty($hs[$i][1]) ? $h->hours_text($hs[$i]) : $h->ux('closedLower'));
		$i = $j;
	}
	return implode(', ', $out) . '.';
};

$parts['faq'] = static function () use ($h, $name, $hours_summary): string {
	$z = $h->zones();
	$fee = $h->money((int) $h->order('fee'));
	$min = $h->money((int) $h->order('min'));
	$auto = array();
	if ($z && TT_Routes::native_core() && !TT_Store::reviewing_recipe()) {
		$auto[] = array($h->ux('faqAreasQ'), sprintf(__('We deliver to %s. Check your full postcode for delivery availability, fees and minimum order.', 'takeaway-theme'), implode(', ', $z)));
	} elseif ($z) {
		$auto[] = array($h->ux('faqAreasQ'), $h->ux('faqAreasA', array('street' => $h->str('biz.street'), 'town' => $h->str('biz.town'), 'zones' => implode(', ', $z), 'fee' => $fee, 'min' => $min, 'delivery' => $h->range('delivery'))));
	}
	$auto[] = array($h->ux('faqHoursQ'), $hours_summary());
	$live_van = TT_Routes::native_core() && !TT_Store::reviewing_recipe() && $h->look['key'] === 'van';
	$auto[] = array($h->ux('faqCollectQ'), $live_van ? __('Check the published food truck schedule for collection locations and times.', 'takeaway-theme') : $h->ux('faqCollectA', array('pickup' => $h->range('pickup'), 'address' => $h->address())));

	$cuisine = array_values(array_filter((array) $h->get('biz.cuisine'), 'is_string'));
	$kind = (string) ($cuisine[0] ?? $h->ux('food'));
	$kind = preg_match('/s$/', $kind) ? strtolower((string) preg_replace(array('/(?<=r)ies$/', '/(?<=ch|sh|ss|x)es$|s$/'), array('y', ''), $kind)) : $kind;
	$rated = $h->on('show.site.ratings') && is_numeric($h->str('biz.google.rating')) && (float) $h->str('biz.google.rating') > 0 && preg_match('/[1-9]/', $h->str('biz.google.count'));
	$summary = $h->ux($rated ? 'summary' : 'summaryWithoutRating', array(
		'name'    => $name(),
		'a'       => $h->ux(preg_match('/^[aeiou]/i', $kind) ? 'articleAn' : 'articleA'),
		'kind'    => $kind,
		'address' => $h->address(),
		'since'   => $h->str('biz.since') !== '' ? $h->ux('cookingSince', array('year' => $h->str('biz.since'))) : '',
		'ways'    => $z ? $h->ux('deliveryToOr', array('zones' => implode(', ', $z))) : '',
		'rating'  => $h->str('biz.google.rating'),
		'count'   => $h->str('biz.google.count'),
		'hygiene' => $h->str('biz.hygiene') === '' ? '' : ($h->is_scot() ? $h->ux('hygPassSentence') : $h->ux('hygStarSentence', array('n' => $h->str('biz.hygiene')))),
	));

	if ($live_van && $h->address() === '') $summary = sprintf(__('%s — check the published food truck schedule for the next stop.', 'takeaway-theme'), $name());
	$cats = TT_Menu_Source::cats();
	$mains = array();
	if ($cats) {
		foreach (TT_Menu_Source::items() as $it) {
			if ($it['cat'] === $cats[0][0]) {
				$mains[] = (int) $it['price'];
			}
		}
	}
	$t = $h->today_hours();
	$facts = array(
		array('factCuisine', implode(', ', $cuisine)),
		array('factPrice', $h->str('biz.price') . ($mains ? ' · ' . $h->ux('mainsFrom', array('price' => $h->money(min($mains)))) : '')),
		array('factDelivery', TT_Routes::native_core() && !TT_Store::reviewing_recipe() ? ($z ? implode(', ', $z) : __('Collection only', 'takeaway-theme')) : implode(', ', $z) . ' · ' . $h->ux('minutes', array('range' => $h->range('delivery')))),
		array('factCollection', $h->ux('readyIn', array('range' => $h->range('pickup')))),
		array('today', $t[1] !== '' ? $h->hours_text($t) : $h->ux('closed')),
		array('factRating', $h->ux('ratingFact', array('rating' => $h->str('biz.google.rating'), 'count' => $h->str('biz.google.count')))),
		array('foodHygiene', $h->hyg_words()),
	);
	if (!$rated) {
		$facts = array_values(array_filter($facts, static function ($fact) { return $fact[0] !== 'factRating'; }));
	}
	if ($h->str('biz.hygiene') === '') $facts = array_values(array_filter($facts, static fn($fact) => $fact[0] !== 'foodHygiene'));
	$diet = array_values(array_filter((array) $h->get('biz.diet'), 'is_string'));
	if ($diet) {
		$facts[] = array('factDietary', implode(', ', $diet));
	}
	$dl = '';
	foreach ($facts as $f) {
		$dl .= '<div><dt>' . $h->U($f[0]) . '</dt><dd>' . $h->e($f[1]) . '</dd></div>';
	}
	$q = static function (array $qa, int $i, string $path = '') use ($h): string {
		return '<details class="faq__q"' . ($i === 0 ? ' open' : '') . '><summary><span' . ($path !== '' ? $h->de($path . '.0') : '') . '>' . $h->e($qa[0] ?? '') . '</span><i aria-hidden="true"></i></summary><p' . ($path !== '' ? $h->de($path . '.1') : '') . '>' . $h->e($qa[1] ?? '') . '</p></details>';
	};
	$list = '';
	foreach ($auto as $i => $qa) {
		$list .= $q($qa, $i);
	}
	foreach (array_values((array) $h->get('faq')) as $i => $qa) {
		$list .= $q(array_values((array) $qa), count($auto) + $i, 'faq.' . $i);
	}
	return '<section class="sec faq" id="faq"><div class="wrap faq__in"><div class="faq__aside"><p class="eyebrow">' . $h->U('goodToKnow') . '</p><h2 class="sh2">' . $h->U('faqTitle') . '</h2><p class="faq__sum">' . $h->e($summary) . '</p>'
		. '<dl class="facts">' . $dl . '</dl></div>'
		. '<div class="faq__list">' . $list . '</div></div></section>';
};

/* From the kitchen: the latest journal posts. */
$parts['blog'] = static function () use ($h): string {
	$posts = array_values(array_filter((array) $h->get('posts'), 'is_array'));
	if (!$posts || !$h->get('biz.blog')) {
		return '';
	}
	$cards = '';
	foreach ($posts as $i => $p) {
		$cards .= '<a class="post" href="' . esc_url($h->url('blog') . rawurlencode((string) ($p['slug'] ?? '')) . '/') . '"><span class="post__img">' . $h->img($h->src($p['img'] ?? '')) . '</span>' . $h->T('posts.' . $i . '.date', 'span', 'post__date') . $h->T('posts.' . $i . '.title', 'span', 'post__title') . $h->T('posts.' . $i . '.excerpt', 'span', 'post__ex') . '</a>';
	}
	return '<section class="sec sec--blog"><div class="wrap"><div class="sec__head"><div><h2 class="sh2">' . $h->U('fromKitchen') . '</h2><p class="slede">' . $h->U('fromKitchenLede') . '</p></div><a class="slink" href="' . esc_url($h->url('blog')) . '">' . $h->U('allPosts') . ' ' . $h->arrow() . '</a></div><div class="posts">' . $cards . '</div></div></section>';
};

/* The Golden Haddock's headings: painted capitals, then a signwritten second sentence. Editors get one plain field. */
$parts['gh_heading'] = static function (string $path) use ($h): string {
	$lines = preg_split('/(?<=[.!?])\s+/u', $h->str($path), 2);
	if ($h->edit || count($lines) < 2) {
		return $h->T($path, 'h2', 'gh-heading');
	}
	return '<h2 class="gh-heading">' . $h->e($lines[0]) . ' <em>' . $h->e($lines[1]) . '</em></h2>';
};

/* Social panel in the header. storefront.js opens it. */
$parts['social_panel'] = static function () use ($h, $name, $partners): string {
	$n = $name();
	$card = static function (string $href, string $ic, string $title, string $sub) use ($h): string {
		return '<a class="socp__card" href="' . esc_url($href) . '" target="_blank" rel="noopener noreferrer" aria-label="' . $h->a($h->ux('opensNewTab', array('name' => $title))) . '"><span class="socp__icon" aria-hidden="true">' . $h->icon($ic) . '</span><span class="socp__copy"><strong>' . $h->e($title) . '</strong><span>' . $h->e($sub) . '</span></span><span class="socp__arrow" aria-hidden="true">↗</span></a>';
	};
	$cards = '';
	if ($h->on('show.site.socials')) {
		foreach (TT_Renderer::SOCIAL as $k => $label) {
			$url = (string) ($h->get('biz.social.' . $k) ?? '');
			if ($url !== '') {
				$cards .= $card($url, $k, $h->ux('soc' . ucfirst($k)), $h->ux('soc' . ucfirst($k) . 'Sub'));
			}
		}
	}
	if ($h->on('show.site.ratings')) {
		if ($h->str('biz.google.rating') !== '') {
			$cards .= $card('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($n . ' ' . $h->address()), 'google', $h->ux('googleReviews'), $h->ux('starsCount', array('rating' => $h->str('biz.google.rating'), 'count' => $h->str('biz.google.count'))));
		}
		if ($h->str('biz.tripadvisor') !== '') {
			$cards .= $card($h->str('biz.tripadvisor'), 'tripadvisor', $h->ux('tripadvisor'), $h->ux('ratingCount', array('rating' => $h->str('biz.ta.rating'), 'count' => $h->str('biz.ta.count'))));
		}
	}
	$p = $partners(' noreferrer');
	$url = home_url('/');
	return '<div class="socp__head"><div><p class="socp__eyebrow">' . $h->e($h->ux('elsewhere', array('name' => $n))) . '</p><h2 id="socTitle">' . $h->U('followKitchen') . '</h2></div><button type="button" class="socp__close" data-action="close-social" aria-label="' . $h->a($h->ux('closeSocial')) . '">' . $h->icon('close') . '</button></div>'
		. '<p class="socp__intro">' . $h->U('socIntro') . '</p>'
		. '<nav class="socp__grid" aria-label="' . $h->a($h->ux('socialLinksOf', array('name' => $n))) . '">' . $cards . '</nav>'
		. ($p !== '' ? '<div class="socp__also"><span>' . $h->U('alsoOn') . '</span>' . $p . '</div>' : '')
		. '<div class="socp__share"><span>' . $h->e($h->ux('shareName', array('name' => $n))) . '</span><div><button type="button" class="socp__sbtn" data-action="share-native">' . $h->icon('share') . '<span>' . $h->U('share') . '</span></button><a class="socp__sbtn" href="' . esc_url('https://wa.me/?text=' . rawurlencode($n . ' – ' . $url)) . '" target="_blank" rel="noopener noreferrer">' . $h->icon('whatsapp') . '<span>' . $h->U('whatsapp') . '</span></a><button type="button" class="socp__sbtn" data-action="share-copy">' . $h->icon('link') . '<span>' . $h->U('copyLink') . '</span></button></div></div>';
};

return $parts;
