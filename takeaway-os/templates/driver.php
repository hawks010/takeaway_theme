<?php
/**
 * Standalone driver page (/driver/). Rendered outside the theme so it stays
 * fast on a phone and works the same with every storefront look.
 *
 * @var array $config root, nonce, shop, logout
 */
defined('ABSPATH') || exit;
$ttos_ver = rawurlencode(TTOS_VERSION . '.' . max(filemtime(TTOS_DIR . 'assets/driver.js'), filemtime(TTOS_DIR . 'assets/driver.css')));
?><!doctype html>
<html lang="<?php echo esc_attr(get_bloginfo('language') ?: 'en-GB'); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#111111">
<title><?php echo esc_html(sprintf(__('%s deliveries', 'takeaway-os'), $config['shop'])); ?></title>
<link rel="manifest" href="<?php echo esc_url(home_url('/driver/manifest.webmanifest')); ?>">
<link rel="stylesheet" href="<?php echo esc_url(TTOS_URL . 'assets/driver.css?ver=' . $ttos_ver); ?>">
</head>
<body>
<header class="drv-head">
  <div>
    <p class="drv-shop"><?php echo esc_html($config['shop']); ?></p>
    <h1><?php esc_html_e('My deliveries', 'takeaway-os'); ?></h1>
  </div>
  <a class="drv-logout" href="<?php echo esc_url($config['logout']); ?>"><?php esc_html_e('Log out', 'takeaway-os'); ?></a>
</header>
<p class="drv-status" id="drv-status" role="status" aria-live="polite"><?php esc_html_e('Loading your deliveries…', 'takeaway-os'); ?></p>
<div class="drv-run" id="drv-run" hidden>
  <a class="drv-btn drv-route" id="drv-route" target="_blank" rel="noopener" hidden><?php esc_html_e('Route all stops', 'takeaway-os'); ?></a>
  <button type="button" class="drv-btn drv-primary" id="drv-all" hidden></button>
</div>
<main id="drv-list" class="drv-list" aria-busy="true"></main>
<p class="drv-cash" id="drv-cash" hidden></p>
<template id="drv-card">
  <article class="drv-card">
    <header class="drv-card-head"><strong class="drv-id"></strong><span class="drv-stage"></span></header>
    <p class="drv-eta"></p>
    <p class="drv-name"></p>
    <p class="drv-address"></p>
    <p class="drv-notes"></p>
    <p class="drv-money"></p>
    <div class="drv-links">
      <a class="drv-btn drv-nav" target="_blank" rel="noopener"><?php esc_html_e('Navigate', 'takeaway-os'); ?></a>
      <a class="drv-btn drv-call"><?php esc_html_e('Call', 'takeaway-os'); ?></a>
    </div>
    <button type="button" class="drv-btn drv-primary drv-action"></button>
    <details class="drv-problem">
      <summary><?php esc_html_e('Report a problem', 'takeaway-os'); ?></summary>
      <div class="drv-problem-quick">
        <button type="button" class="drv-btn" data-problem="<?php esc_attr_e('No answer at the door', 'takeaway-os'); ?>"><?php esc_html_e('No answer', 'takeaway-os'); ?></button>
        <button type="button" class="drv-btn" data-problem="<?php esc_attr_e('Cannot find the address', 'takeaway-os'); ?>"><?php esc_html_e('Can’t find address', 'takeaway-os'); ?></button>
        <button type="button" class="drv-btn" data-problem="<?php esc_attr_e('Customer refused the order', 'takeaway-os'); ?>"><?php esc_html_e('Refused', 'takeaway-os'); ?></button>
        <button type="button" class="drv-btn" data-problem=""><?php esc_html_e('Something else', 'takeaway-os'); ?></button>
      </div>
    </details>
  </article>
</template>
<script>window.TTOSDriver = <?php echo wp_json_encode(array(
    'root' => $config['root'],
    'nonce' => $config['nonce'],
    'i18n' => array(
        'none' => __('No deliveries assigned to you right now.', 'takeaway-os'),
        'offline' => __('No connection. Showing the last list. Retrying…', 'takeaway-os'),
        'updated' => __('Updated %s', 'takeaway-os'),
        'onMyWay' => __('On my way', 'takeaway-os'),
        'delivered' => __('Delivered', 'takeaway-os'),
        'waiting' => __('Waiting for the kitchen', 'takeaway-os'),
        'ready' => __('Ready to collect from the kitchen', 'takeaway-os'),
        'out' => __('On the way', 'takeaway-os'),
        'paid' => __('Paid', 'takeaway-os'),
        'cash' => __('Collect payment: %s', 'takeaway-os'),
        'allOut' => __('On my way with all %s', 'takeaway-os'),
        'cashToday' => __('Cash to hand in today: %s', 'takeaway-os'),
        'stop' => __('Stop %s', 'takeaway-os'),
        'checkPay' => __('Payment not confirmed (%s). Call the shop before handing over.', 'takeaway-os'),
        'arriving' => __('Arriving %s', 'takeaway-os'),
        'failed' => __('That did not save. Refresh and check the order.', 'takeaway-os'),
        'order' => __('Order #%s', 'takeaway-os'),
        'problemAsk' => __('What went wrong?', 'takeaway-os'),
        'problemSent' => __('Problem sent to the shop. Call them if you need help now.', 'takeaway-os'),
    ),
)); ?>;</script>
<script src="<?php echo esc_url(TTOS_URL . 'assets/driver.js?ver=' . $ttos_ver); ?>" defer></script>
</body>
</html>
