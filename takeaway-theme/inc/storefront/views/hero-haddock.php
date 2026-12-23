<?php
/**
 * The Golden Haddock's approved opening: painted lettering, newsprint, stamp and price ticket.
 * Included by hero-editorial.php for this preset only.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$favourite = $h->items(array('haddock'))[0] ?? null;
$fish = '<svg class="gh-fish" viewBox="0 0 48 28" aria-hidden="true"><path d="M4 14s8-11 22-9c7 1 11 9 11 9S33 22 26 23C12 25 4 14 4 14Z M37 14l8-8v16l-8-8 M26 5l-7-3 1 5 M26 23l-7 3 1-5 M12 7c4 4 4 10 0 14"/><circle cx="9.5" cy="13" r="1"/></svg>';
ob_start();
?>
<section class="layout-hero layout-hero--paper gh-hero">
	<div class="gh-hero__sea" aria-hidden="true"><i class="gh-hero__sun"></i><i class="gh-hero__scales"></i><i class="gh-hero__harbour"></i>
		<svg class="gh-gull gh-gull--a" viewBox="0 0 68 28"><path d="M2 20C14 4 26 4 34 16 42 4 54 4 66 20 54 12 44 13 34 25 24 13 14 12 2 20z"/></svg><svg class="gh-gull gh-gull--b" viewBox="0 0 68 28"><path d="M2 20C14 4 26 4 34 16 42 4 54 4 66 20 54 12 44 13 34 25 24 13 14 12 2 20z"/></svg><svg class="gh-gull gh-gull--c" viewBox="0 0 68 28"><path d="M2 20C14 4 26 4 34 16 42 4 54 4 66 20 54 12 44 13 34 25 24 13 14 12 2 20z"/></svg></div>
	<div class="wrap gh-hero__grid">
		<div class="gh-hero__copy">
			<?php if ($h->str('home.heroKicker') !== '') : ?>
				<?php echo $h->T('home.heroKicker', 'p', 'gh-hero__kicker'); ?>
			<?php endif; ?>
			<h1><?php echo $h->T('home.posterLabel'); ?> <?php echo $h->T('home.posterTagline', 'em'); ?></h1>
			<?php echo $h->T('home.lede', 'p', 'gh-hero__lede'); ?>
		</div>
		<div class="gh-hero__art">
			<span class="gh-hero__orbit" aria-hidden="true"></span>
			<span class="gh-hero__news" aria-hidden="true"></span>
			<?php echo $h->PH('home.hero', 'gh-hero__food', true, __('Battered haddock and chunky chips in paper, with a lemon wedge and a wooden fork', 'takeaway-theme')); ?>
			<span class="gh-hero__stamp" aria-hidden="true"><span><?php echo $h->e(__('Hot &', 'takeaway-theme')); ?></span><strong><?php echo $h->e(__('Golden', 'takeaway-theme')); ?></strong><?php echo $fish; ?></span>
			<span class="gh-hero__note" aria-hidden="true"><?php echo $h->e(__('Pass the vinegar.', 'takeaway-theme')); ?><svg viewBox="0 0 120 80"><path d="M5 8C80-3 112 26 71 58M71 58l4-17M71 58l18-5"/></svg></span>
			<?php if ($h->str('home.paperCaption') !== '') : ?>
				<a class="gh-hero__ticket" href="<?php echo esc_url($favourite ? $h->url('browse') . '#dish-' . $favourite['id'] : $h->url('menu')); ?>"<?php echo $favourite ? ' data-action="item" data-id="' . $h->a($favourite['id']) . '"' : ''; ?>>
					<?php echo $h->T('home.paperKicker', 'small'); ?>
					<?php echo $h->T('home.paperCaption', 'strong'); ?>
					<?php if ($favourite && $favourite['price'] > 0) : ?>
						<b><?php echo $h->e($h->money((int) $favourite['price'])); ?></b>
					<?php endif; ?>
				</a>
			<?php endif; ?>
		</div>
		<div class="gh-hero__order">
			<div class="gh-hero__card">
				<?php if ($h->str('home.orderHeading') !== '') : ?>
					<div class="gh-hero__card-head"><?php echo $h->T('home.orderHeading', 'h2') . $fish; ?></div>
				<?php endif; ?>
				<?php echo $h->part('pc_block', true, 'pcIn', true); ?>
			</div>
			<div class="gh-hero__after"><?php echo $h->e(__('A proper meal. A paper parcel. A happy you.', 'takeaway-theme')); ?></div>
		</div>
	</div>
</section>
<?php return (string) ob_get_clean();
