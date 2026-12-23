<?php
/** @var TT_Renderer $h */

defined('ABSPATH') || exit;

$browse = $h->url('browse');
$menu = TT_Menu_Source::items();
$categories = TT_Menu_Source::cats();
$category_art = TT_Menu_Source::category_images();
$can_order = TT_Cart::enabled() && $h->can_add();

foreach ($menu as $dish) {
	if (!isset($category_art[$dish['cat']]) && $h->cut($dish) !== '') {
		$category_art[$dish['cat']] = $h->cut($dish);
	}
}

$items = $h->items((array) $h->get('home.popular'));
if (!$items) {
	$items = array_values(array_filter($menu, static function (array $dish): bool {
		return !$dish['sold'];
	}));
}
$items = array_slice($items, 0, 4);

$hero_path = 'menuPage.hubHero';
$hero = $h->src($h->get($hero_path));
$previous_hero = $h->get('menuPage.hero');
if ($hero === '' && $previous_hero !== ($h->look['site']['menuPage']['hero'] ?? null)) {
	$hero_path = 'menuPage.hero';
	$hero = $h->src($previous_hero);
}
$rotator = (array) $h->get('home.rotator');
$hero_items = $h->items(array_column($rotator, 'id'));
$slides = array();
if ($hero !== '') {
	$slides[] = array('image' => $hero, 'dish' => null);
}
foreach (array_slice($hero_items ?: $items, 0, 4 - count($slides)) as $dish) {
	$image = $h->cut($dish);
	if ($image !== '' && !in_array($image, array_column($slides, 'image'), true)) {
		$slides[] = array('image' => $image, 'dish' => $dish);
	}
}
if (!$slides) {
	$slides[] = array('image' => '', 'dish' => null);
}

$cuisines = (array) $h->get('biz.cuisine');
$since = $h->str('biz.since');
$kicker = array_filter(array(
	implode(' / ', array_slice($cuisines, 0, 2)),
	$since !== '' ? sprintf(__('Since %s', 'takeaway-theme'), $since) : '',
));
$promo = $h->get('promo.on') && $h->on('show.site.promo') ? $h->str('promo.text') : '';
$rewards = TT_Features_Front::on('loyalty') || TT_Features_Front::on('stamp_cards');
$meal_deals = TT_Features_Front::on('meal_deals');
$h->args['menu_hub_offers'] = $rewards || $meal_deals || $promo !== '';

ob_start();
?>
<div class="site site--menu-landing">
	<div class="wrap menu-landing">
		<section class="menu-landing-hero" aria-labelledby="menu-hub-title" data-hub-hero>
			<div class="menu-landing-hero__copy">
				<?php if ($kicker) : ?><p class="menu-landing-hero__kicker"><?php echo $h->e(implode(' · ', $kicker)); ?></p><?php endif; ?>
				<h1 id="menu-hub-title"><?php echo $h->str('home.title') !== '' ? $h->T('home.title') : $h->e($h->brand['name']); ?></h1>
				<?php echo $h->T('menuPage.lede', 'p', 'menu-landing-hero__lede'); ?>
				<div class="menu-landing-hero__actions">
					<a class="menu-hub-cta" href="<?php echo esc_url($browse); ?>">
						<?php echo $h->U('browseAllDishes') . $h->arrow(); ?>
					</a>
					<?php if ($can_order) : ?>
						<button type="button" class="menu-hub-method" data-action="order-entry" aria-haspopup="dialog" aria-controls="tt-order-entry"><?php echo $h->U('orderEntryTitle'); ?></button>
					<?php endif; ?>
					<a class="menu-hub-allergens" href="<?php echo esc_url($h->url('allergens')); ?>"><?php echo $h->U('legalAllergens'); ?></a>
				</div>
				<?php if (count($slides) > 1) : ?>
					<div class="menu-landing-hero__dots" role="group" aria-label="<?php echo $h->a(__('Featured images', 'takeaway-theme')); ?>" data-hub-dots hidden>
						<?php foreach ($slides as $index => $slide) : ?>
							<?php $label = $slide['dish'] ? (string) $slide['dish']['name'] : __('Menu hero image', 'takeaway-theme'); ?>
							<button type="button" data-hub-slide="<?php echo (int) $index; ?>" aria-label="<?php echo $h->a($label); ?>" aria-pressed="<?php echo $index === 0 ? 'true' : 'false'; ?>" aria-controls="menu-hub-image-<?php echo (int) $index; ?>"><span></span></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
			<div class="menu-landing-hero__stage">
				<?php foreach ($slides as $index => $slide) : ?>
					<figure class="menu-landing-hero__art" id="menu-hub-image-<?php echo (int) $index; ?>" data-hub-art<?php if ($index > 0) : ?> hidden<?php endif; ?>>
						<?php if ($hero !== '' && $index === 0) : ?>
							<?php echo $h->PH($hero_path, 'menu-landing-hero__photo', true); ?>
						<?php elseif ($slide['image'] !== '') : ?>
							<img src="<?php echo esc_url($slide['image']); ?>" alt="" decoding="async"<?php echo $index === 0 ? ' fetchpriority="high"' : ' loading="lazy"'; ?>>
						<?php else : ?>
							<?php echo $h->photo_placeholder('menu-hub-placeholder--hero'); ?>
						<?php endif; ?>
						<?php if ((TT_Store::look()['key'] ?? '') === 'hot-fold' && $slide['dish']) :
                            $others = array_filter($slides, static fn($other) => $other['dish'] && $other['image'] !== $slide['image']);
                            foreach (array_slice($others, 0, 2) as $other) : ?>
                                <span class="hf-side" aria-hidden="true"><img src="<?php echo esc_url($other['image']); ?>" alt="" decoding="async"></span>
                            <?php endforeach;
                        endif; ?>
                        <?php if ($slide['dish']) : ?>
							<figcaption><?php echo $h->e($slide['dish']['name']); ?> <strong><?php echo $h->money($slide['dish']['price']); ?></strong></figcaption>
						<?php elseif ($slide['image'] === '' && $h->edit) : ?>
							<?php echo $h->PH('menuPage.hubHero', 'menu-landing-hero__photo'); ?>
						<?php endif; ?>
					</figure>
				<?php endforeach; ?>
			</div>
		</section>

		<?php if ($categories) : ?>
			<nav class="menu-landing__cats" aria-label="<?php echo $h->a($h->ux('menuSections')); ?>">
				<a href="<?php echo esc_url($browse); ?>">
					<span class="menu-landing__cat-art"><?php echo $h->img(reset($category_art) ?: '') ?: $h->photo_placeholder(); ?></span>
					<span><?php echo $h->e(__('All', 'takeaway-theme')); ?></span>
				</a>
				<?php foreach ($categories as $category) : ?>
					<a href="<?php echo esc_url(add_query_arg(array('category' => $category[0]), $browse) . '#cat-' . $category[0]); ?>">
						<span class="menu-landing__cat-art"><?php echo $h->img($category_art[$category[0]] ?? '') ?: $h->photo_placeholder(); ?></span>
						<span><?php echo $h->e($category[1]); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<?php if ($items && $h->on('show.menu.popular')) : ?>
			<section class="menu-landing__popular" aria-labelledby="menu-hub-picks">
				<div class="menu-landing__heading">
					<h2 id="menu-hub-picks"><?php echo $h->e(__('Popular picks', 'takeaway-theme')); ?></h2>
					<a href="<?php echo esc_url($browse); ?>"><?php echo $h->e(__('View all', 'takeaway-theme')); ?> <?php echo $h->arrow(); ?></a>
				</div>
				<div class="menu-landing__grid">
					<?php foreach ($items as $dish) : ?>
						<?php $dish_link = $dish['pid'] > 0 ? get_permalink($dish['pid']) : add_query_arg(array('category' => $dish['cat']), $browse) . '#dish-' . $dish['id']; ?>
						<article class="menu-hub-card">
							<div class="menu-hub-card__top">
								<?php if ($dish['badge'] !== '') : ?><span class="menu-hub-card__badge"><?php echo $h->e($dish['badge']); ?></span><?php endif; ?>
								<button class="menu-hub-card__fav icon-btn" type="button" data-action="fav" data-id="<?php echo $h->a($dish['id']); ?>" aria-pressed="false" aria-label="<?php echo $h->a($h->ux('saveFav', array('name' => $dish['name']))); ?>"><?php echo $h->icon('heart'); ?></button>
							</div>
							<a class="menu-hub-card__dish" href="<?php echo esc_url($dish_link); ?>"<?php if (TT_Menu_Source::orderable($dish)) : ?> data-action="item" data-id="<?php echo $h->a($dish['id']); ?>"<?php endif; ?>>
								<span class="menu-hub-card__photo"><?php echo $h->img($h->cut($dish)) ?: $h->photo_placeholder(); ?></span>
								<h3><?php echo $h->e($dish['name']); ?></h3>
							</a>
							<?php if ($dish['desc'] !== '') : ?><p><?php echo $h->e($dish['desc']); ?></p><?php endif; ?>
							<div class="menu-hub-card__end">
								<strong><?php echo $h->money($dish['price']); ?></strong>
								<?php echo $h->item_action($dish); ?>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</section>
		<?php elseif (!$menu) : ?>
			<div class="menu-landing__empty"><h2><?php echo $h->U('menuEmpty'); ?></h2><p><?php echo $h->U('menuEmptyText'); ?></p></div>
		<?php endif; ?>

		<?php if ($h->args['menu_hub_offers']) : ?>
			<section class="menu-landing__offers" id="menu-hub-offers" aria-labelledby="menu-hub-offers-title">
				<h2 id="menu-hub-offers-title"><?php echo $h->e(__('Offers', 'takeaway-theme')); ?></h2>
				<?php if ($promo !== '') : ?><p><?php echo $h->e($promo); ?></p><?php endif; ?>
				<div>
					<?php if ($rewards) : ?><a href="<?php echo esc_url($h->url('rewards')); ?>"><?php echo $h->e(__('Rewards', 'takeaway-theme')); ?> <?php echo $h->arrow(); ?></a><?php endif; ?>
					<?php if ($meal_deals) : ?><a href="<?php echo esc_url($h->url('meal-deals')); ?>"><?php echo $h->e(__('Meal deals', 'takeaway-theme')); ?> <?php echo $h->arrow(); ?></a><?php endif; ?>
				</div>
			</section>
		<?php endif; ?>
	</div>
	<?php echo $h->view_file('footer'); ?>
</div>
<?php return ob_get_clean(); ?>
