<?php
/**
 * Stamp card (module: stamp_cards). Home section in the style of the VOLT Club tile.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$s = TT_Features_Front::stamps();
$st = isset($h->args['stamps']) ? min((int) $h->args['stamps'], $s['target']) : $s['count'];
$reward = $h->str('order.stamp') !== '' ? $h->str('order.stamp') : $h->ux('order');
$dots = '';
for ($i = 0; $i < $s['target']; $i++) {
	$dots .= '<i' . ($i < $st ? ' class="on"' : '') . '></i>';
}
return '<section class="sec fx-stamps"><div class="wrap fx-stamps__in">' . $h->motif('motif--card')
	. '<div class="fx-stamps__copy"><p class="eyebrow">' . $h->U('stampCard') . '</p><h2 class="sh2">' . $h->e($h->ux('clubName', array('name' => $h->brand['name']))) . '</h2><p class="slede">' . $h->e($h->ux('clubText', array('reward' => $reward, 'target' => $s['target']))) . '</p></div>'
	. '<div class="fx-stamps__card"><div class="mloy__dots" role="img" aria-label="' . $h->a($h->ux('stampsLabel', array('n' => $st, 'target' => $s['target']))) . '">' . $dots . '</div>'
	. '<p class="mloy__t">' . $h->e($st >= $s['target'] ? $h->ux('cardFull') : $h->ux('stampsLeft', array('n' => $s['target'] - $st, 'reward' => $reward))) . '</p>'
	. '<a class="sbtn sbtn--accent" href="' . esc_url($h->url('rewards')) . '">' . $h->U('viewRewards') . ' ' . $h->arrow() . '</a></div></div></section>';
