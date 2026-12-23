<?php
/** Media-led hero sections, assembled with the same shop content and ordering controls. */

defined('ABSPATH') || exit;

$layout = TT_Layouts::choice('home.heroStyle', $h->str('home.heroStyle'));
if ($layout === 'paper' && $h->look['key'] === 'chippy') {
	return include __DIR__ . '/hero-haddock.php';
}
$photo = $layout === 'screening' ? 'home.heroBg' : 'home.hero';
$widget = static function () use ($h): string {
	$title = $h->str('home.orderHeading');
	return '<div class="layout-hero__widget">' . ($title !== '' ? $h->T('home.orderHeading', 'h2', 'layout-hero__order-title') : '')
		. $h->part('pc_block', true, 'pcIn', true) . '</div>';
};
$visit = $h->str('home.visitLink');
$film_label = $h->str('home.filmLabel') ?: __('Play the film', 'takeaway-theme');
ob_start();
?>
<section class="layout-hero layout-hero--<?php echo $h->a($layout); ?>">
	<div class="wrap layout-hero__inner">
		<div class="layout-hero__copy">
			<?php if ($h->str('home.heroKicker') !== '') : ?>
				<?php echo $h->T('home.heroKicker', 'p', 'layout-hero__kicker'); ?>
			<?php endif; ?>
			<?php if ($h->str('home.posterTagline') !== '') : ?>
				<h1 class="sh2"><span><?php echo $h->T('home.posterLabel'); ?></span> <em><?php echo $h->T('home.posterTagline'); ?></em></h1>
			<?php else : ?>
				<?php echo $h->T('home.title', 'h1', 'sh2'); ?>
			<?php endif; ?>
			<?php echo $h->T('home.lede', 'p', 'slede'); ?>
			<?php if ($layout === 'panoramic' || $layout === 'editorial' || $layout === 'screening') : ?>
				<p class="layout-hero__status"><?php echo $h->e($h->status_text()); ?></p>
			<?php endif; ?>
			<?php if ($layout === 'panoramic' || $layout === 'split') : ?>
				<a class="sbtn sbtn--accent" data-action="start-order" href="<?php echo esc_url($h->url('menu')); ?>"><?php echo $h->U($layout === 'panoramic' ? 'orderAhead' : 'seeFullMenu') . ' ' . $h->arrow(); ?></a>
			<?php else : ?>
				<?php echo $widget(); ?>
				<?php if ($visit !== '') : ?>
					<a class="layout-hero__visit" href="<?php echo $h->look['skin'] === 'pub' ? '#find-us' : esc_url($h->directions()); ?>"><?php echo $h->e($visit) . ' ' . $h->arrow(); ?></a>
				<?php endif; ?>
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
				<button class="layout-hero__play sbtn sbtn--pop" type="button" data-action="play-hero-film"><?php echo $h->icon('play') . $h->e($film_label); ?></button>
			<?php elseif ($layout === 'paper' && $h->get($photo) && $h->str('home.paperTitle') !== '') : ?>
				<details class="layout-paper" open>
					<summary>
						<?php echo $h->T('home.paperTitle', 'strong'); ?>
						<?php echo $h->T('home.paperAction', 'span'); ?>
					</summary>
					<?php echo $h->PH($photo, 'layout-hero__food', true); ?>
					<?php if ($h->str('home.paperCaption') !== '') : ?>
						<div class="layout-paper__caption">
							<?php echo $h->T('home.paperKicker', 'small'); ?>
							<?php echo $h->T('home.paperCaption', 'strong'); ?>
						</div>
					<?php endif; ?>
				</details>
			<?php elseif ($h->get($photo)) : ?>
				<?php echo $h->PH($photo, 'layout-hero__food', true); ?>
			<?php endif; ?>
			<?php if ($layout === 'panoramic' && $h->str('biz.van.spot') !== '') : ?>
				<a class="layout-hero__pin" href="<?php echo esc_url($h->directions()); ?>">
					<strong><?php echo $h->T('biz.van.spot'); ?></strong>
					<?php echo $h->T('biz.van.look'); ?>
					<span><?php echo $h->e($visit ?: $h->ux('directions')) . ' ' . $h->arrow(); ?></span>
				</a>
			<?php endif; ?>
		</div>
		<?php if ($layout === 'panoramic') : ?>
			<?php echo $widget(); ?>
		<?php endif; ?>
	</div>
</section>
<?php return (string) ob_get_clean();
