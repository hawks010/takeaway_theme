<?php
/** @var TT_Renderer $h */

defined('ABSPATH') || exit;

$browse = $h->url('browse');
$preview_key = TT_Store::reviewing_recipe() ? (string) $h->look['key'] : '';
if ($preview_key !== '') {
	$browse = add_query_arg(array('tt_look' => $preview_key), $browse);
}
$items = $h->items((array) $h->get('home.popular'));
$menu = TT_Menu_Source::items();
$photo = $h->src($h->get('home.heroBg')) ?: $h->src($h->get('menuPage.hero'));
$confirmed = class_exists('TTOS_Operations') ? TTOS_Operations::confirmed_fulfilment() : '';
$categories = TT_Menu_Source::cats();
$category_art = array();
foreach ($menu as $dish) {
	if ($dish['img'] !== '' && !isset($category_art[$dish['cat']])) {
		$category_art[$dish['cat']] = $dish['img'];
	}
}

ob_start();
?>
<div class="site site--menu-landing">
	<section class="mhero menu-photo menu-landing-hero">
		<?php if ($photo !== '') : ?><img src="<?php echo esc_url($photo); ?>" alt="" class="menu-photo__img" fetchpriority="high"><?php endif; ?>
		<div class="menu-photo__copy">
			<p class="mhero__status"><?php echo $h->e($h->status_text()); ?></p>
			<h1 class="mhero__title"><?php echo $h->e($h->brand['name']); ?></h1>
			<?php echo $h->T('menuPage.lede', 'p', 'mhero__lede'); ?>
			<a class="sbtn sbtn--pop" href="<?php echo esc_url($browse); ?>"><?php echo $h->U('browseFullMenu') . ' ' . $h->arrow(); ?></a>
		</div>
	</section>
	<div class="wrap menu-landing">
		<div class="menu-landing__tools">
			<?php if ($h->can_add()) : ?>
				<button type="button" class="sbtn sbtn--line" data-action="open-time" aria-haspopup="dialog" aria-controls="tt-method">
					<?php echo $confirmed !== '' ? $h->U($confirmed) . ' · ' . $h->U('change') : $h->U('orderMethod'); ?>
				</button>
			<?php endif; ?>
			<?php if ($h->on('show.menu.search')) : ?>
				<form method="get" action="<?php echo esc_url($browse); ?>" class="menu-landing__search">
					<?php if (!get_option('permalink_structure')) : ?><input type="hidden" name="tt_view" value="browse"><input type="hidden" name="page_id" value="<?php echo (int) get_option('woocommerce_shop_page_id'); ?>"><?php endif; ?>
					<?php if ($preview_key !== '') : ?><input type="hidden" name="tt_look" value="<?php echo $h->a($preview_key); ?>"><?php endif; ?>
					<label class="search"><?php echo $h->icon('search'); ?><span class="sr"><?php echo $h->U('searchMenu'); ?></span><input type="search" name="q" maxlength="120" placeholder="<?php echo $h->a($h->ux('searchMenu')); ?>"></label>
					<button class="sbtn sbtn--accent" type="submit"><?php echo $h->U('searchMenu'); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php if ($categories) : ?>
			<nav class="menu-landing__cats" aria-label="<?php echo $h->a($h->ux('menuSections')); ?>">
				<?php foreach ($categories as $category) : ?>
					<a href="<?php echo esc_url(add_query_arg(array('category' => $category[0]), $browse)); ?>">
						<?php if (isset($category_art[$category[0]])) echo $h->img($category_art[$category[0]]); ?>
						<span><?php echo $h->e($category[1]); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
		<?php if ($items && $h->on('show.menu.popular')) : ?>
			<section class="menu-landing__popular">
				<h2 class="h2"><?php echo $h->U('popularNow'); ?></h2>
				<div class="menu-landing__grid">
					<?php foreach ($items as $dish) : ?>
						<?php $dish_link = $dish['pid'] > 0 ? get_permalink($dish['pid']) : add_query_arg(array('category' => $dish['cat']), $browse); ?>
						<a class="card" href="<?php echo esc_url($dish_link); ?>">
							<?php if ($dish['img'] !== '') : ?><div class="card__img"><?php echo $h->img($dish['img']); ?></div><?php endif; ?>
							<div class="card__body"><div class="card__name"><?php echo $h->e($dish['name']); ?></div><span class="card__meta"><?php echo $h->money($dish['price']); ?></span></div>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>
		<div class="menu-landing__offers">
			<?php if (TT_Features_Front::on('loyalty') || TT_Features_Front::on('stamp_cards')) : ?><a href="<?php echo esc_url($h->url('rewards')); ?>"><?php echo $h->e(__('Rewards', 'takeaway-theme')); ?></a><?php endif; ?>
			<?php if (TT_Features_Front::on('meal_deals')) : ?><a href="<?php echo esc_url($h->url('meal-deals')); ?>"><?php echo $h->e(__('Meal deals', 'takeaway-theme')); ?></a><?php endif; ?>
		</div>
	</div>
	<?php echo $h->view_file('footer'); ?>
</div>
<?php return ob_get_clean();
