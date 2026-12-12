<?php
/** @var TT_Renderer $h */

defined('ABSPATH') || exit;

$preview = TT_Store::reviewing_recipe();
$ordering = TT_Cart::enabled() && !$preview;
$logo = $h->src($h->brand['logo']);
$browse = $h->url('browse');
$sticky = TT_Layouts::choice('header.sticky', $h->get('header.sticky'));
$links = array(
	array('', 'home', 'home'),
	array('menu', 'navMenu', 'menu'),
	array('about', 'navAbout', ''),
	array('contact', 'navContact', ''),
);
ob_start();
?>
<header class="site-header" id="nav" data-sticky="<?php echo $h->a($sticky); ?>">
	<div class="nav__inner">
		<a class="site-header__brand" href="<?php echo esc_url($h->url('')); ?>">
			<?php if ($logo !== '') : ?>
				<img src="<?php echo esc_url($logo); ?>" alt="<?php echo $h->a($h->brand['name']); ?>">
			<?php else : ?>
				<span class="photo-placeholder site-header__logo-placeholder" aria-hidden="true"><?php echo $h->icon('store'); ?></span>
				<strong<?php echo $h->de('brand.name'); ?>><?php echo $h->e($h->brand['name']); ?></strong>
			<?php endif; ?>
		</a>
		<?php if ($h->on('show.menu.search')) : ?>
			<form method="get" action="<?php echo esc_url($browse); ?>" role="search" class="site-header__search">
				<?php if (!get_option('permalink_structure')) : ?><input type="hidden" name="tt_view" value="browse"><input type="hidden" name="page_id" value="<?php echo (int) get_option('woocommerce_shop_page_id'); ?>"><?php endif; ?>
				<?php if ($preview) : ?><input type="hidden" name="tt_look" value="<?php echo $h->a($h->look['key']); ?>"><?php endif; ?>
				<label class="sr" for="site-header-query"><?php echo $h->U('searchMenu'); ?></label>
				<button type="submit" aria-label="<?php echo $h->a($h->ux('searchMenu')); ?>"><?php echo $h->icon('search'); ?></button>
				<input id="site-header-query" name="q" type="search" maxlength="120" placeholder="<?php echo $h->a($h->ux('searchMenu')); ?>">
			</form>
		<?php endif; ?>
		<nav class="site-header__links" aria-label="<?php echo $h->a($h->ux('siteNav')); ?>">
			<?php foreach ($links as list($page, $label, $icon)) :
				$current = $h->view === ($page === '' ? 'home' : $page) || ($page === 'menu' && in_array($h->view, array('menu-landing', 'browse'), true));
				$url = $page === 'menu' && $preview ? add_query_arg(array('tt_look' => $h->look['key']), $h->url($page)) : $h->url($page);
				?>
				<a href="<?php echo esc_url($url); ?>"<?php if ($current) : ?> aria-current="<?php echo $h->view === 'browse' ? 'true' : 'page'; ?>"<?php endif; ?>><?php echo ($icon !== '' ? $h->icon($icon) : '') . $h->U($label); ?></a>
			<?php endforeach; ?>
		</nav>
		<div class="site-header__actions">
			<?php if ($h->on('show.menu.search')) : ?>
				<a class="icon-btn site-header__search-link" href="<?php echo esc_url($browse . '#menu-filters'); ?>" aria-label="<?php echo $h->a($h->ux('searchMenu')); ?>"><?php echo $h->icon('search'); ?></a>
			<?php endif; ?>
			<?php if ($ordering) : ?>
				<button type="button" class="bag-btn site-header__order" data-action="open-bag" aria-haspopup="dialog" aria-controls="tt-basket">
					<?php echo $h->icon('bag'); ?><span class="site-header__order-label"><?php echo $h->U('navOrder'); ?></span><span class="site-header__order-count" data-bag-count data-hide-empty hidden>0</span>
				</button>
			<?php endif; ?>
			<a class="icon-btn site-header__account" href="<?php echo esc_url($h->url('account')); ?>" aria-label="<?php echo $h->a($h->ux('yourAccount')); ?>"><?php echo $h->icon('user'); ?></a>
			<button type="button" class="icon-btn nav__burger" data-action="open-nav" aria-expanded="false" aria-controls="navPanel" aria-label="<?php echo $h->a($h->ux('openMenu')); ?>">
				<span class="burger" aria-hidden="true"><span></span><span></span><span></span></span>
			</button>
		</div>
	</div>
</header>
<?php return ob_get_clean(); ?>
