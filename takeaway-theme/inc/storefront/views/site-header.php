<?php
/** @var TT_Renderer $h */

defined('ABSPATH') || exit;

$preview = TT_Store::reviewing_recipe();
$ordering = TT_Cart::enabled();
$opening = $h->str('home.heroStyle');
$custom_header = $h->view === 'home' && isset(TT_Layouts::OPENINGS[$opening]) && $h->on('show.home.hero');
$logo = $custom_header ? $h->src($h->brand['logo']) : $h->logo_for_surface();
$inverse = $custom_header ? $h->logo_for_surface(true) : '';
$browse = $h->url('browse');
$sticky = TT_Layouts::choice('header.sticky', $h->get('header.sticky'));
$logged_in = is_user_logged_in();
$account_items = $logged_in && function_exists('wc_get_account_menu_items') && function_exists('wc_get_account_endpoint_url')
	? wc_get_account_menu_items()
	: array();
$account_label = $logged_in ? 'yourAccount' : (get_option('woocommerce_enable_myaccount_registration') === 'yes' ? 'signInOrRegister' : 'signIn');
$links = array(
	array('menu', 'navMenu', 'menu'),
	array('about', 'navAbout', ''),
	array('contact', 'navContact', ''),
	array('allergens', 'navAllergens', ''),
);
ob_start();
$closure = $h->closure_notice();
if ($closure) echo '<section class="closure-note" aria-label="' . $h->a($h->ux('openingHours')) . '">' . $h->icon('clock') . '<span>' . $h->e($h->closure_text($closure)) . '</span></section>';
?>
<header class="site-header" id="nav" data-sticky="<?php echo $h->a($sticky); ?>">
	<div class="nav__inner">
		<a class="site-header__brand" href="<?php echo esc_url($h->url('')); ?>">
			<?php if ($logo !== '') : ?>
				<img src="<?php echo esc_url($logo); ?>" alt="<?php echo $h->a($h->brand['name']); ?>">
				<?php if ($inverse !== '') : ?>
					<img class="opening-inverse" src="<?php echo esc_url($inverse); ?>" alt="<?php echo $h->a($h->brand['name']); ?>">
				<?php endif; ?>
			<?php else : ?>
				<span class="photo-placeholder site-header__logo-placeholder" aria-hidden="true"><?php echo $h->icon('store'); ?></span>
				<strong<?php echo $h->de('brand.name'); ?>><?php echo $h->e($h->brand['name']); ?></strong>
			<?php endif; ?>
		</a>
		<nav class="site-header__links" aria-label="<?php echo $h->a($h->ux('siteNav')); ?>">
			<?php foreach ($links as list($page, $label, $icon)) :
				$current = $h->view === $page || ($page === 'menu' && $h->view === 'menu-landing') ? 'page' : '';
				if ($page === 'menu' && $h->view === 'browse') $current = 'location';
				if ($page === 'allergens') {
					$id = is_callable(array('TTOS_Page_Manager', 'get_page_id')) ? (int) TTOS_Page_Manager::get_page_id('allergens') : 0;
					if (is_page($id ?: 'allergen-information')) $current = 'page';
				}
				$url = $page === 'menu' && $preview ? add_query_arg(array('tt_look' => $h->look['key']), $h->url($page)) : $h->url($page);
				?>
				<a href="<?php echo esc_url($url); ?>"<?php if ($current) : ?> aria-current="<?php echo $h->a($current); ?>"<?php endif; ?>><?php echo ($icon !== '' ? $h->icon($icon) : '') . $h->U($label); ?></a>
			<?php endforeach; ?>
		</nav>
		<div class="site-header__actions">
			<?php if ($h->on('show.menu.search')) : ?>
				<details class="site-header__disclosure">
					<summary class="icon-btn" aria-label="<?php echo $h->a($h->ux('searchMenu')); ?>"><?php echo $h->icon('search'); ?></summary>
					<div class="site-header__panel site-header__search-panel">
						<form method="get" action="<?php echo esc_url($browse . '#menu-filters'); ?>" role="search" class="site-header__search">
							<?php if (!get_option('permalink_structure')) : ?><input type="hidden" name="tt_view" value="browse"><input type="hidden" name="page_id" value="<?php echo (int) get_option('woocommerce_shop_page_id'); ?>"><?php endif; ?>
							<?php if ($preview) : ?><input type="hidden" name="tt_look" value="<?php echo $h->a($h->look['key']); ?>"><?php endif; ?>
							<label class="sr" for="site-header-query"><?php echo $h->U('searchMenu'); ?></label>
							<input id="site-header-query" name="q" type="search" maxlength="120" placeholder="<?php echo $h->a($h->ux('searchMenu')); ?>">
							<button type="submit" aria-label="<?php echo $h->a($h->ux('searchMenu')); ?>"><?php echo $h->icon('search'); ?></button>
						</form>
					</div>
				</details>
			<?php endif; ?>
			<button type="button" class="icon-btn nav__share" data-action="toggle-social" aria-expanded="false" aria-controls="socPanel" aria-label="<?php echo $h->a($h->ux('openSocial')); ?>"><?php echo $h->icon('share'); ?></button>
			<?php if ($account_items) : ?>
				<details class="site-header__disclosure">
					<summary class="icon-btn" aria-label="<?php echo $h->a($h->ux($account_label)); ?>"><?php echo $h->icon('user'); ?></summary>
					<nav class="site-header__panel site-header__account-panel" aria-label="<?php echo $h->a($h->ux($account_label)); ?>">
						<ul>
							<?php foreach ($account_items as $endpoint => $label) : ?>
								<li><a href="<?php echo esc_url(wc_get_account_endpoint_url($endpoint)); ?>"><?php echo $h->e($label); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</nav>
				</details>
			<?php else : ?>
				<a class="icon-btn site-header__account" href="<?php echo esc_url($h->url('account')); ?>" aria-label="<?php echo $h->a($h->ux($account_label)); ?>"><?php echo $h->icon('user'); ?></a>
			<?php endif; ?>
			<?php if ($h->view === 'home' && in_array($opening, array('inn', 'grill-grid'), true) && $h->on('show.home.hero') && $h->on('show.home.phone') && $h->str('biz.phone') !== '') : ?>
				<a class="opening-phone" href="<?php echo esc_url($h->tel_href()); ?>"><?php echo $h->icon('phone') . $h->e($h->str('biz.phone')); ?></a>
			<?php endif; ?>
			<div class="site-header__tools">
				<?php if ($ordering) : ?>
					<button type="button" class="site-header__order" data-action="open-bag" aria-haspopup="dialog" aria-controls="tt-basket" aria-label="<?php echo $h->a($h->ux('openBag', array('n' => 0))); ?>">
						<?php echo $h->icon('bag'); ?><span class="site-header__order-count" data-bag-count data-hide-empty hidden aria-hidden="true">0</span>
					</button>
				<?php endif; ?>
				<button type="button" class="icon-btn site-header__menu-toggle" data-action="open-nav" aria-haspopup="dialog" aria-expanded="false" aria-controls="navPanel" aria-label="<?php echo $h->a($h->ux('openMenu')); ?>">
					<span class="burger" aria-hidden="true"><span></span><span></span><span></span></span>
				</button>
			</div>
		</div>
	</div>
	<section class="socp" id="socPanel" aria-labelledby="socTitle" hidden><?php echo $h->part('social_panel'); ?></section>
</header>
<?php return ob_get_clean(); ?>
