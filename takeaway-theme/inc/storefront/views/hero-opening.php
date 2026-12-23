<?php
/** Shared home openings. Menus, fulfilment, offers and rewards remain shop-owned. */
defined('ABSPATH') || exit;

$layout = TT_Layouts::choice('home.heroStyle', $h->str('home.heroStyle'));
$plates = array();
if (in_array($layout, array('inn', 'colour-split', 'split-photo'), true) && $h->str('home.tableStyle') === 'table-spread') {
	for ($slot = 1; $slot <= 9; $slot++) {
		$src = $h->src($h->get('home.plate' . $slot));
		if ($src) $plates[$slot] = $src;
	}
}
$tiles = $layout === 'grill-grid';
$group_lead = !$tiles && ($layout !== 'split-photo' || $h->look['skin'] !== 'curry');
$picks = $tiles && $h->on('show.home.rotator') ? array_slice(array_filter($h->items((array) $h->get('home.popular')), static function ($item) use ($h) {
	return $h->cut($item) !== '';
}), 0, 4) : array();
$reviews = $tiles ? (string) ($view_args['grill_reviews'] ?? '') : '';
$club = $tiles && $reviews === '' && TT_Features_Front::on('stamp_cards');
$offer = $tiles && $h->on('show.site.promo') && $h->get('promo.on') && $h->str('promo.text') !== '';
$film = '';
if ($layout === 'cinema' && TT_Core_Content::social_enabled()) {
	$attachment = $h->get('home.openingFilm');
	if ($attachment === null && $h->str('home.heroFilm') === 'approved/parlour-lifestyle.mp4') {
		$film = $h->src($h->str('home.heroFilm'));
	} elseif ($attachment && is_numeric($attachment) && get_post_mime_type((int) $attachment) === 'video/mp4') {
		$film = wp_get_attachment_url((int) $attachment);
	}
}
$captions = $film ? TT_Core_Content::captions($h->str('home.filmCues')) : array();
$poster = $h->src($h->get('home.openingPhoto'));
if ($film && $attachment === null && $h->str('home.openingPhoto') === 'openings/parlour.webp') {
	$poster = $h->src($h->get('home.heroBg'));
}
// A look may plate its own hero dishes (id => picture) and put a photograph behind the reviews.
$platters = $tiles && TT_Store::reviewing_recipe() ? array_filter((array) $h->get('home.platters'), 'is_string') : array();
$reviews_photo = $reviews !== '' ? $h->src($h->get('home.reviewsPhoto')) : '';
$delivery = $h->range('delivery');
$pickup = $h->range('pickup');
$times = (int) $delivery > 0 && (int) $pickup > 0;
$menu = $h->url('menu');
$preview = TT_Store::reviewing_recipe();
$curry_demo_table = $preview && $h->look['key'] === 'curry' && $layout === 'split-photo' && $plates;
if ($preview) {
	$menu = add_query_arg(array('tt_look' => $h->look['key']), $menu);
}
$available = $h->can_add() || $preview;
$order = '<div class="opening__order">'
	. ($available && $h->str('home.orderHeading') !== '' ? $h->T('home.orderHeading', 'h2', 'opening__label') : '')
	. $h->part('pc_block', $times)
	. '</div>';
ob_start();
?>
			<div class="opening__copy">
				<?php if ($h->str('home.lede') !== '') echo $h->T('home.lede', 'p', 'opening__lede'); ?>
				<p class="opening__hours"><?php echo $h->icon('clock') . $h->e($h->status_text()); ?></p>
				<?php if (!$offer) echo $order; ?>
				<?php if ($captions) : ?>
					<details><summary><?php esc_html_e('Film transcript', 'takeaway-theme'); ?></summary><p><?php echo esc_html($captions['text']); ?></p></details>
				<?php endif; ?>
				<?php if ($available || $h->str('home.visitLink') !== '') : ?>
					<div class="opening__links">
						<?php if ($available) : ?><a href="<?php echo esc_url($menu . '#cat-' . ($h->look['menu']['categories'][0][0] ?? '')); ?>"><?php echo $h->U('seeFullMenu') . $h->arrow(); ?></a><?php endif; ?>
						<?php if ($h->str('home.visitLink') !== '') : ?><a href="<?php echo $h->look['skin'] === 'pub' ? '#find-us' : esc_url($h->directions()); ?>"><?php echo $h->T('home.visitLink') . $h->arrow(); ?></a><?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
<?php
$copy = (string) ob_get_clean();
ob_start();
?>
<section class="opening opening--<?php echo $h->a($layout); ?><?php if ($platters) echo ' opening--platters'; ?><?php if ($curry_demo_table) echo ' opening--curry-demo-table'; ?>">
	<div class="wrap opening__grid">
		<?php if ($group_lead) : ?><div class="opening__lead"><?php endif; ?>
			<div class="opening__intro">
				<?php if ($h->str('home.heroKicker') !== '') echo $h->T('home.heroKicker', 'p', 'opening__eyebrow'); ?>
				<?php echo $h->T('home.title', 'h1', 'opening__title'); ?>
			</div>
		<?php if ($group_lead) : ?>
			<?php echo $copy; ?>
		</div>
		<?php endif; ?>
		<?php if ($plates) : ?>
			<div class="table-stage"<?php echo $h->edit ? '' : ' aria-hidden="true"'; ?>>
				<div class="table-spread">
					<?php foreach ($plates as $slot => $src) : ?>
						<img <?php if ($h->edit) : ?>data-edit-img="home.plate<?php echo (int) $slot; ?>"<?php endif; ?> data-plate="<?php echo (int) $slot; ?>" src="<?php echo esc_url($src); ?>" alt=""<?php echo $slot === 1 ? ' fetchpriority="high"' : ' decoding="async"'; ?>>
					<?php endforeach; ?>
				</div>
			</div>
		<?php else : ?>
		<div class="opening__media">
			<?php if ($picks) : ?>
				<div class="grill-picks">
					<div class="grill-picks__stage" aria-live="polite">
						<?php foreach ($picks as $i => $item) : ?>
							<?php if ($preview) : ?>
								<a class="grill-picks__dish" href="<?php echo esc_url($h->url('browse') . '#cat-' . rawurlencode($item['cat'])); ?>"<?php if ($i) echo ' hidden'; ?>>
							<?php else : ?>
								<button type="button" class="grill-picks__dish" data-action="item" data-id="<?php echo $h->a($item['id']); ?>"<?php if ($i) echo ' hidden'; if (!$available) echo ' disabled'; ?>>
							<?php endif; ?>
								<img<?php if (isset($platters[$item['id']]) || ($item['cut'] !== '' && $item['cut'] !== $item['img'])) echo ' class="grill-picks__cut"'; ?> src="<?php echo esc_url(isset($platters[$item['id']]) ? $h->src($platters[$item['id']]) : $h->cut($item)); ?>" alt="" decoding="async"<?php echo $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"'; ?>>
								<span class="grill-picks__label">
									<span><?php echo $h->e($item['name']); ?></span>
									<span class="grill-picks__price"><?php echo $h->money((int) $item['price']); ?></span>
									<?php if ($available) echo $h->icon('chev'); ?>
								</span>
							<?php if ($preview) : ?></a><?php else : ?></button><?php endif; ?>
						<?php endforeach; ?>
					</div>
					<?php if (count($picks) > 1) : ?>
						<div class="grill-picks__switch">
							<?php foreach ($picks as $i => $item) : ?>
								<button type="button" data-pick="<?php echo (int) $i; ?>" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>"><?php echo $h->img(isset($platters[$item['id']]) ? $h->src($platters[$item['id']]) : $h->cut($item), $item['name']); ?></button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php elseif ($film) : ?>
				<video data-film-error="<?php echo esc_attr__('Film unavailable', 'takeaway-theme'); ?>" controls playsinline preload="none"<?php if ($poster !== '') echo ' poster="' . esc_url($poster) . '"'; ?> aria-label="<?php echo $h->a($h->str('home.filmLabel') ?: $h->brand['name']); ?>">
					<source src="<?php echo esc_url($film); ?>" type="video/mp4">
				<?php if ($captions) : ?>
						<track kind="captions" default srclang="<?php echo esc_attr($h->str('home.filmLanguage') ?: 'en'); ?>" src="<?php echo esc_attr($captions['track']); ?>">
					<?php endif; ?>
					<a href="<?php echo esc_url($film); ?>"><?php esc_html_e('Open film', 'takeaway-theme'); ?></a>
				</video>
				<button type="button" class="opening__play" data-action="play-hero-film"><?php echo $h->icon('play') . ($h->str('home.filmLabel') !== '' ? $h->T('home.filmLabel') : esc_html__('Play film', 'takeaway-theme')); ?></button>
			<?php else : ?>
				<?php echo $h->PH('home.openingPhoto', 'opening__photo', true, $h->str('home.openingAlt'), true); ?>
			<?php endif; ?>
		</div>
		<?php endif; ?>
		<?php if (!$group_lead) echo $copy; ?>
		<?php if ($club || $offer || $reviews !== '') : ?>
			<div class="opening__tiles">
				<?php if ($reviews !== '') : ?>
					<section class="opening__club opening__club--reviews<?php if ($reviews_photo !== '') echo ' opening__club--photo'; ?>">
						<?php if ($reviews_photo !== '') : ?><img class="opening__club-photo" src="<?php echo esc_url($reviews_photo); ?>" alt="" decoding="async"><?php endif; ?>
						<?php echo $h->T('home.reelsTitle', 'h2'); ?>
						<?php echo $reviews; ?>
					</section>
				<?php endif; ?>
				<?php if ($club) :
					$card = TT_Features_Front::stamps();
					$earned = max(0, min((int) ($h->args['stamps'] ?? $card['count']), $card['target']));
					?>
					<section class="opening__club">
						<h2><?php echo $h->str('home.clubTitle') !== '' ? $h->T('home.clubTitle') : $h->e($h->ux('clubName', array('name' => $h->brand['name']))); ?></h2>
						<p><?php echo $h->e($h->stamp_offer($card)); ?></p>
						<div class="opening__club-guide">
							<p><?php echo $h->U('stampEarnText'); ?></p>
							<?php if ($card['coupon_pence']) : ?><p><?php echo $h->U('stampRedeemText'); ?></p><?php endif; ?>
						</div>
						<?php if ($card['target'] <= 12) : ?>
							<div class="opening__stamps" aria-hidden="true">
								<?php for ($stamp = 0; $stamp < $card['target']; ++$stamp) : ?>
									<span><?php if ($stamp < $earned) echo $h->icon('check'); ?></span>
								<?php endfor; ?>
							</div>
						<?php else : ?>
						<progress aria-label="<?php echo $h->a($h->ux('rewardsTitle')); ?>" max="<?php echo (int) $card['target']; ?>" value="<?php echo (int) $earned; ?>"></progress>
						<?php endif; ?>
						<p class="opening__club-progress">
							<strong><?php echo $h->e($h->ux('stampsLabel', array('n' => $earned, 'target' => $card['target']))); ?></strong>
							<span><?php echo $h->e($h->stamp_progress($earned, $card['target'])); ?></span>
						</p>
						<a href="<?php echo esc_url($h->url('rewards')); ?>"><?php echo $h->U('viewRewards') . $h->arrow(); ?></a>
					</section>
				<?php endif; ?>
				<?php if ($offer) : ?>
					<section class="opening__offer">
						<div class="opening__offer-head">
							<h2><?php echo $h->str('home.offerTitle') !== '' ? $h->T('home.offerTitle') : $h->U('thisWeek'); ?></h2>
							<?php if ($h->str('promo.code') !== '') : ?>
								<button type="button" data-action="promo-copy"><?php echo $h->e($h->str('promo.code')) . ' ' . $h->icon('link') . ' ' . $h->U('copy'); ?></button>
							<?php endif; ?>
						</div>
						<?php echo preg_replace('/£\d+(?:\.\d{2})?/u', '<strong class="opening__price">$0</strong>', $h->T('promo.text', 'div', 'opening__offer-text'), $platters ? 1 : 0); ?>
						<?php echo $h->PH('home.offerPhoto', 'opening__offer-photo'); ?>
						<?php echo $order; ?>
					</section>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php return (string) ob_get_clean();
