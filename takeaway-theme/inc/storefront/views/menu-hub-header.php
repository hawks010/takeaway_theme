<?php
/** @var TT_Renderer $h */

defined('ABSPATH') || exit;

$name = (string) $h->brand['name'];
$logo = $h->src($h->brand['logo']);
$menu = $h->url('menu');
$browse = $h->url('browse');
$review = TT_Store::reviewing_recipe();
$town = $h->str('biz.town');
$rating = $h->on('show.site.ratings') ? $h->str('biz.google.rating') : '';
$basket = !$review && TT_Cart::enabled();
if ($review) {
	$menu = add_query_arg(array('tt_look' => $h->look['key']), $menu);
}
ob_start();
?>
<header class="menu-hub-header wrap">
	<div class="menu-hub-header__shop">
		<a class="menu-hub-header__brand" href="<?php echo esc_url($h->url('')); ?>" aria-label="<?php echo $h->a(sprintf(__('%s website', 'takeaway-theme'), $name)); ?>">
			<?php if ($logo !== '') : ?>
				<img src="<?php echo esc_url($logo); ?>" alt="<?php echo $h->a($name); ?>">
			<?php else : ?>
				<span class="menu-hub-placeholder menu-hub-placeholder--logo" aria-hidden="true"><?php echo $h->icon('store'); ?></span>
				<strong><?php echo $h->e($name); ?></strong>
			<?php endif; ?>
		</a>
		<p class="menu-hub-header__status">
			<?php if ($basket && !$h->can_add()) : ?><strong><?php echo $h->U('closedCta'); ?></strong><?php endif; ?>
			<span><?php echo $h->e($h->status_text()); ?></span>
			<?php if ($town !== '') : ?><span><?php echo $h->e($town); ?></span><?php endif; ?>
			<?php if (is_numeric($rating) && (float) $rating > 0) : ?>
				<span class="menu-hub-header__rating" role="img" aria-label="<?php echo $h->a(sprintf(__('%s out of 5 stars', 'takeaway-theme'), $rating)); ?>"><?php echo $h->icon('star') . $h->e($rating); ?></span>
			<?php endif; ?>
		</p>
	</div>
	<?php if ($h->on('show.menu.search')) : ?>
		<div class="menu-hub-header__tools">
			<form method="get" action="<?php echo esc_url($browse); ?>" role="search" class="menu-hub-search">
				<?php if (!get_option('permalink_structure')) : ?><input type="hidden" name="tt_view" value="browse"><input type="hidden" name="page_id" value="<?php echo (int) get_option('woocommerce_shop_page_id'); ?>"><?php endif; ?>
				<?php if ($review) : ?><input type="hidden" name="tt_look" value="<?php echo $h->a($h->look['key']); ?>"><?php endif; ?>
				<label class="sr" for="menu-hub-query"><?php echo $h->U('searchMenu'); ?></label>
				<button type="submit" aria-label="<?php echo $h->a($h->ux('searchMenu')); ?>"><?php echo $h->icon('search'); ?></button>
				<input id="menu-hub-query" name="q" type="search" maxlength="120" placeholder="<?php echo $h->a(sprintf(__('Search the %s menu', 'takeaway-theme'), $name)); ?>">
			</form>
			<a class="menu-hub-icon-link" href="<?php echo esc_url($browse . '#menu-filters'); ?>" aria-label="<?php echo $h->a($h->ux('filters')); ?>" title="<?php echo $h->a($h->ux('filters')); ?>"><?php echo $h->icon('filters'); ?></a>
		</div>
	<?php endif; ?>
	<div class="menu-hub-header__links">
		<nav class="menu-hub-nav" aria-label="<?php echo $h->a(__('Menu hub', 'takeaway-theme')); ?>">
			<a href="<?php echo esc_url($menu); ?>" aria-current="page"><?php echo $h->icon('home') . $h->U('home'); ?></a>
			<a href="<?php echo esc_url($browse); ?>"><?php echo $h->icon('menu') . $h->U('navMenu'); ?></a>
			<?php if ($basket) : ?>
				<button type="button" class="menu-hub-nav__order" data-action="open-bag" aria-haspopup="dialog" aria-controls="tt-basket">
					<?php echo $h->icon('bag'); ?><span><?php echo $h->e(__('Order', 'takeaway-theme')); ?></span><span class="menu-hub-nav__count" data-bag-count data-hide-empty hidden>0</span>
				</button>
			<?php endif; ?>
			<?php if (!empty($h->args['menu_hub_offers'])) : ?>
				<a href="#menu-hub-offers"><?php echo $h->icon('gift'); ?><?php echo $h->e(__('Offers', 'takeaway-theme')); ?></a>
			<?php endif; ?>
			<a href="<?php echo esc_url($h->url('account')); ?>"><?php echo $h->icon('user'); ?><?php echo $h->e(__('Profile', 'takeaway-theme')); ?></a>
		</nav>
		<a class="menu-hub-icon-link" href="<?php echo esc_url($h->url('tracker')); ?>" aria-label="<?php echo $h->a(__('Track an order', 'takeaway-theme')); ?>" title="<?php echo $h->a(__('Track an order', 'takeaway-theme')); ?>"><?php echo $h->icon('receipt'); ?></a>
	</div>
</header>
<?php return ob_get_clean(); ?>
