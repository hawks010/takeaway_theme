<?php
/**
 * The Golden Haddock's shop drawing and story. Included by home.php for this preset only.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$fish = '<svg class="gh-fish" viewBox="0 0 48 28" aria-hidden="true"><path d="M4 14s8-11 22-9c7 1 11 9 11 9S33 22 26 23C12 25 4 14 4 14Z M37 14l8-8v16l-8-8 M26 5l-7-3 1 5 M26 23l-7 3 1-5 M12 7c4 4 4 10 0 14"/><circle cx="9.5" cy="13" r="1"/></svg>';
ob_start();
?>
<section class="sec gh-story">
	<div class="wrap gh-story__grid">
		<div class="gh-story__art">
			<span class="gh-story__arch" aria-hidden="true"></span>
			<?php echo $h->PH('home.aboutImg', 'gh-story__shop', false, __('Drawing of The Golden Haddock shop with its striped awning', 'takeaway-theme')); ?>
			<span class="gh-story__caption"><?php echo $h->e(__('Your little corner of the coast.', 'takeaway-theme')); ?></span>
			<span class="gh-story__roundel" aria-hidden="true"><span><?php echo $h->e(__('The Golden', 'takeaway-theme')); ?></span><?php echo $fish; ?><span><?php echo $h->e(__('Haddock', 'takeaway-theme')); ?></span></span>
		</div>
		<div class="gh-story__copy">
			<p class="gh-eyebrow"><?php echo $h->e(__('Our little corner', 'takeaway-theme')); ?></p>
			<?php echo $h->part('gh_heading', 'home.aboutTitle'); ?>
			<?php echo $h->T('home.aboutText', 'p', 'gh-story__text'); ?>
			<div class="gh-story__signoff"><?php echo $fish; ?><span><?php echo $h->e(__('See you at the counter.', 'takeaway-theme')); ?></span></div>
			<a class="gh-story__link" href="<?php echo esc_url($h->url('about')); ?>"><?php echo $h->U('readOurStory'); ?></a>
		</div>
	</div>
</section>
<?php return (string) ob_get_clean();
