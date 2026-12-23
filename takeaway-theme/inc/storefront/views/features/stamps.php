<?php
/**
 * Stamp card (module: stamp_cards). Home section in the style of the VOLT Club tile.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$card = TT_Features_Front::stamps();
$target = $card['target'];
$earned = max(0, min((int) ($h->args['stamps'] ?? $card['count']), $target));
$title = $h->str('home.clubTitle') ?: $h->ux('clubName', array('name' => $h->brand['name']));
ob_start();
?>
<section class="sec fx-stamps">
	<div class="wrap fx-stamps__in">
		<?php echo $h->motif('motif--card'); ?>
		<div class="fx-stamps__copy">
			<h2 class="sh2"<?php echo $h->de('home.clubTitle'); ?>><?php echo $h->e($title); ?></h2>
			<p class="slede"><?php echo $h->U('stampEarnText'); ?></p>
			<p><?php echo $h->e($h->stamp_offer($card)); ?></p>
			<?php if ($card['coupon_pence']) : ?><p><?php echo $h->U('stampRedeemText'); ?></p><?php endif; ?>
		</div>
		<div class="fx-stamps__card">
			<h3><?php echo $h->icon('gift') . $h->U('stampCardTitle'); ?></h3>
			<div class="fx-stamps__count"><?php echo $h->e($h->ux('stampsLabel', array('n' => $earned, 'target' => $target))); ?></div>
			<?php if ($target <= 12) : ?>
				<div class="mloy__dots" aria-hidden="true">
					<?php for ($i = 0; $i < $target; $i++) : ?><i<?php if ($i < $earned) echo ' class="on"'; ?>></i><?php endfor; ?>
				</div>
			<?php else : ?>
				<progress aria-label="<?php echo $h->a($h->ux('stampCardTitle')); ?>" max="<?php echo (int) $target; ?>" value="<?php echo (int) $earned; ?>"></progress>
			<?php endif; ?>
			<p class="mloy__t"><?php echo $h->e($h->stamp_progress($earned, $target)); ?></p>
			<a class="sbtn sbtn--accent" href="<?php echo esc_url($h->url('rewards')); ?>"><?php echo $h->U('viewRewards') . ' ' . $h->arrow(); ?></a>
		</div>
	</div>
</section>
<?php return (string) ob_get_clean();
