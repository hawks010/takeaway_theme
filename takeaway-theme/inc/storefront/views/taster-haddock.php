<?php
/**
 * The Golden Haddock's menu cards. Included by home.php for this preset only.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$items = $h->items((array) $h->get('home.popular'));
if (!$items) {
	return $h->part('taster');
}
$review = TT_Store::reviewing_recipe();
$menu = $review ? add_query_arg(array('tt_look' => $h->look['key']), $h->url('menu')) : $h->url('menu');
$used = array_unique(array_column($items, 'cat'));
// Short filter names for the preset's own categories. Renamed categories show as written.
$short = array('Fish suppers' => 'Fish', 'Chippy classics' => 'Classics', 'Sides and sauces' => 'On the side');
ob_start();
?>
<section class="sec sec--taster sec--favourites-categories gh-menu">
	<div class="wrap">
		<div class="gh-menu__head">
			<div>
				<p class="gh-eyebrow"><?php echo $h->e(__('The menu', 'takeaway-theme')); ?></p>
				<?php echo $h->part('gh_heading', 'home.tasterTitle'); ?>
			</div>
			<div class="gh-menu__intro">
				<?php echo $h->T('home.tasterLede', 'p'); ?>
				<?php if (count($used) > 1) : ?>
					<div class="gh-menu__filters" role="group" aria-label="<?php echo esc_attr__('Filter menu favourites', 'takeaway-theme'); ?>">
						<button type="button" data-home-filter="" aria-pressed="true"><?php echo $h->U('everything'); ?></button>
						<?php foreach (TT_Menu_Source::cats() as $cat) : if (!in_array($cat[0], $used, true)) continue; ?>
							<button type="button" data-home-filter="<?php echo $h->a($cat[0]); ?>" aria-pressed="false"><?php echo $h->e($short[$cat[1]] ?? $cat[1]); ?></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<div class="gh-menu__grid">
			<?php foreach ($items as $i => $it) :
				$label = $it['name'] . $h->ux('viewOptions');
				$badge = (string) $it['badge'];
				?>
				<article class="gh-card" data-category="<?php echo $h->a($it['cat']); ?>">
					<div class="gh-card__img">
						<?php if ($i === 0 && $badge !== '') : ?><span class="gh-card__label"><?php echo $h->e($badge); ?></span><?php endif; ?>
						<?php if ($it['id'] === 'peas') : ?><span class="gh-card__note" aria-hidden="true"><?php echo $h->e(__('Don’t forget these!', 'takeaway-theme')); ?></span><?php endif; ?>
						<?php echo $h->img(!empty($it['taster']) ? $it['taster'] : ($it['img'] ?: $h->cut($it))); ?>
					</div>
					<h3><?php echo $h->e($it['name']); ?></h3>
					<p><?php echo $h->e($it['desc']); ?></p>
					<div class="gh-card__foot">
						<span><b><?php echo $h->e($h->money((int) $it['price'])); ?></b><?php echo $i > 0 && $badge !== '' ? ' · ' . $h->e($badge) : ''; ?></span>
						<?php if ($h->can_add() || $review) : ?>
							<button type="button" class="gh-card__add" data-action="item" data-id="<?php echo $h->a($it['id']); ?>" aria-label="<?php echo $h->a($label); ?>"><?php echo $h->icon('plus'); ?></button>
						<?php else : ?>
							<a class="gh-card__add" href="<?php echo esc_url($menu); ?>" aria-label="<?php echo $h->a($label); ?>"><?php echo $h->icon('plus'); ?></a>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<div class="gh-menu__foot">
			<a class="gh-menu__all" href="<?php echo esc_url($menu); ?>"><?php echo $h->U('seeFullMenu'); ?></a>
			<a href="<?php echo esc_url($h->url('allergens')); ?>"><?php echo $h->U('legalAllergens'); ?></a>
		</div>
	</div>
</section>
<?php return (string) ob_get_clean();
