<?php
/**
 * Loyalty points (module: loyalty). Menu rail card: the earn rate, and the balance when signed in.
 * Spending happens at checkout (TTOS_Features::points_control / redeem_points).
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$p = TT_Features_Front::points();
$rate = rtrim(rtrim(number_format($p['per_pound'], 2, '.', ''), '0'), '.');
return '<div class="fx-points">' . $h->icon('gift') . '<p><b>' . $h->e($h->ux('earnPoints', array('n' => $rate))) . '</b>'
	. ($p['balance'] !== null ? '<span>' . $h->e($h->ux('pointsBalance', array('n' => number_format((int) $p['balance'])))) . '</span><a href="' . esc_url($h->url('account') . 'takeaway-rewards/') . '">' . $h->U('viewRewards') . '</a>'
		: '<a href="' . esc_url($h->url('account')) . '">' . $h->U('signInPoints') . '</a>')
	. '</p></div>';
