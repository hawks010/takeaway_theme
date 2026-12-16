<?php
/** Food-led hero variants using a circular backdrop, with native ordering controls. */

defined('ABSPATH') || exit;

$style = TT_Layouts::choice('home.heroStyle', $h->str('home.heroStyle'));
$photo = $h->get('home.hero');
$highlights = (array) $h->get('home.heroHighlights');
$status = $h->status_text();
$link = $h->url('menu');
ob_start();
?>
<section class="plate-hero plate-hero--<?php echo $h->a($style); ?>">
	<div class="wrap plate-hero__inner">
		<div class="plate-hero__copy">
			<?php if ($h->str('home.heroKicker') !== '') : ?>
				<?php echo $h->T('home.heroKicker', 'p', 'plate-hero__kicker'); ?>
			<?php endif; ?>
			<?php if ($h->str('home.posterTagline') !== '') : ?>
				<h1 class="plate-hero__title">
					<?php echo $h->T('home.posterLabel'); ?>
					<?php if ($h->str('home.heroSeal') !== '') : ?>
						<?php echo $h->T('home.heroSeal', 'span', 'plate-hero__seal'); ?>
					<?php endif; ?>
					<?php echo $h->T('home.posterTagline', 'em'); ?>
				</h1>
			<?php else : ?>
				<?php echo $h->T('home.title', 'h1', 'plate-hero__title'); ?>
			<?php endif; ?>
			<?php echo $h->T('home.lede', 'p', 'plate-hero__lede'); ?>
			<?php if ($style !== 'plate') : ?>
				<div class="plate-hero__actions">
					<a class="sbtn sbtn--accent" href="<?php echo esc_url($h->url('browse')); ?>"><?php echo $h->U('seeFullMenu') . ' ' . $h->arrow(); ?></a>
					<?php if ($style === 'restaurant') : ?>
						<a class="sbtn sbtn--ghost" href="<?php echo esc_url($h->url('about')); ?>"><?php echo $h->U('readOurStory') . ' ' . $h->arrow(); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<?php if ($style === 'restaurant') : ?>
				<p class="plate-hero__status"><?php echo $h->e($status); ?></p>
				<?php if ($highlights) : ?>
					<ul class="plate-hero__highlights">
						<?php foreach ($highlights as $i => $label) : ?>
							<li><?php echo $h->T('home.heroHighlights.' . $i); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			<?php else : ?>
				<div class="plate-hero__order">
					<?php echo $h->part('pc_block', true, 'plate-postcode'); ?>
				</div>
			<?php endif; ?>
			<?php if (in_array($h->look['skin'], array('chinese', 'crispy-wok'), true)) echo $h->part('hero_reviews', true); ?>
		</div>
		<?php if ($photo) : ?>
			<div class="plate-hero__art">
				<?php echo $h->PH('home.hero', 'plate-hero__dish', true); ?>
				<?php $dish = $h->items((array) $h->get('home.popular'))[0] ?? null; ?>
				<?php if ($dish && $style === 'plate') : ?>
					<a class="plate-hero__caption" href="<?php echo esc_url($link); ?>"<?php if ($h->can_add()) { echo ' data-action="item" data-id="' . $h->a($dish['id']) . '"'; } ?>>
						<?php echo $h->e($dish['name']) . ' ' . $h->money((int) $dish['price']); ?>
					</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
return (string) ob_get_clean();
