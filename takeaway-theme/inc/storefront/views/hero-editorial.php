<?php
/** Media-led hero sections, assembled with the same shop content and ordering controls. */

defined('ABSPATH') || exit;

$layout = TT_Layouts::choice('home.heroStyle', $h->str('home.heroStyle'));
$photo = $layout === 'screening' ? 'home.heroBg' : 'home.hero';
ob_start();
?>
<section class="layout-hero layout-hero--<?php echo $h->a($layout); ?>">
	<div class="wrap layout-hero__inner">
		<div class="layout-hero__copy">
			<?php if ($h->str('home.posterTagline') !== '') : ?>
				<h1 class="sh2"><span><?php echo $h->T('home.posterLabel'); ?></span> <em><?php echo $h->T('home.posterTagline'); ?></em></h1>
			<?php else : ?>
				<?php echo $h->T('home.title', 'h1', 'sh2'); ?>
			<?php endif; ?>
			<?php echo $h->T('home.lede', 'p', 'slede'); ?>
			<?php if ($layout === 'split') : ?>
				<a class="sbtn sbtn--accent" data-action="start-order" href="<?php echo esc_url($h->url('menu')); ?>"><?php echo $h->U('seeFullMenu') . ' ' . $h->arrow(); ?></a>
			<?php else : ?>
				<?php echo $h->part('pc_block', true, 'pcIn', true); ?>
			<?php endif; ?>
		</div>
		<div class="layout-hero__media">
			<?php if ($layout === 'panoramic' && $h->get('home.heroBg')) : ?>
				<?php echo $h->PH('home.heroBg', 'layout-hero__background', true); ?>
			<?php endif; ?>
			<?php if ($layout === 'screening' && $h->get('home.heroFilm')) : ?>
				<video controls playsinline preload="none" poster="<?php echo $h->src_attr($h->get($photo)); ?>" aria-label="<?php echo $h->a($h->brand['name']); ?>">
					<source src="<?php echo $h->src_attr($h->get('home.heroFilm')); ?>" type="video/mp4">
				</video>
			<?php elseif ($layout === 'paper' && $h->get($photo) && $h->str('home.paperTitle') !== '') : ?>
				<details class="layout-paper">
					<summary>
						<?php echo $h->T('home.paperTitle', 'strong'); ?>
						<?php echo $h->T('home.paperAction', 'span'); ?>
					</summary>
					<?php echo $h->PH($photo, 'layout-hero__food', true); ?>
				</details>
			<?php elseif ($h->get($photo)) : ?>
				<?php echo $h->PH($photo, 'layout-hero__food', true); ?>
			<?php endif; ?>
		</div>
	</div>
</section>
<?php return (string) ob_get_clean();
