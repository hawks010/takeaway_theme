<?php
/**
 * My account > Rewards, in the storefront look. Included by TTOS_Features::account_rewards_endpoint()
 * with $ttos_rewards = {loyalty, stamps_on, balance, per_pound, rate, stamps, target, coupon}.
 *
 * @package TakeawayTheme
 */

defined('ABSPATH') || exit;

$r = isset($ttos_rewards) ? (array) $ttos_rewards : array();
$ui = static function (string $key, array $vars = array()): string {
	$s = class_exists('TT_Store') ? TT_Store::ui($key) : '';
	foreach ($vars as $k => $v) {
		$s = str_replace('{' . $k . '}', (string) $v, $s);
	}
	return $s;
};
$stamps = min((int) ($r['stamps'] ?? 0), (int) ($r['target'] ?? 1));
$target = max(1, (int) ($r['target'] ?? 1));
?>
<section class="fx-rewards">
	<h2><?php echo esc_html($ui('yourRewards')); ?></h2>
	<?php if (!empty($r['loyalty'])) : ?>
		<div class="fx-rewards__card fx-points">
			<p class="fx-rewards__big"><?php echo esc_html(number_format((int) $r['balance'])); ?></p>
			<p><?php echo esc_html($ui('pointsBalance', array('n' => number_format((int) $r['balance'])))); ?> · <?php echo esc_html($ui('earnPoints', array('n' => rtrim(rtrim(number_format((float) $r['per_pound'], 2, '.', ''), '0'), '.')))); ?></p>
		</div>
	<?php endif; ?>
	<?php if (!empty($r['stamps_on'])) : ?>
		<div class="fx-rewards__card fx-stamps__card">
			<p class="eyebrow"><?php echo esc_html($ui('stampCard')); ?></p>
			<div class="mloy__dots" role="img" aria-label="<?php echo esc_attr($ui('stampsLabel', array('n' => $stamps, 'target' => $target))); ?>">
				<?php for ($i = 0; $i < $target; $i++) : ?><i<?php echo $i < $stamps ? ' class="on"' : ''; ?>></i><?php endfor; ?>
			</div>
			<?php if (!empty($r['coupon'])) : ?><p class="fx-rewards__code"><b><?php echo esc_html($r['coupon']); ?></b></p><?php endif; ?>
		</div>
	<?php endif; ?>
</section>
