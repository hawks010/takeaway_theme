<?php
/** Read-only comparison of the real footer layouts on the Inkfire master. */
defined('ABSPATH') || exit;

$selection = isset($_GET['footer']) && is_string($_GET['footer']) ? sanitize_key(wp_unslash($_GET['footer'])) : '';
$layout = TT_Layouts::choice('footer.layout', $selection);
$newsletter = ($_GET['newsletter'] ?? '') !== '0';
$url = home_url('/footer-layouts/');
if (isset($_GET['tt_look']) && current_user_can('manage_options')) {
	$url = add_query_arg('tt_look', $h->look['key'], $url);
}
$links = '';
foreach (TT_Layouts::FOOTERS as $key => list($label, $note)) {
	$link = add_query_arg(array('footer' => $key, 'newsletter' => (int) $newsletter), $url);
	$links .= '<li><a href="' . esc_url($link) . '"' . ($key === $layout ? ' aria-current="page"' : '') . '><strong>'
		. $h->e($label) . '</strong><span>' . $h->e($note) . '</span></a></li>';
}
$toggle = add_query_arg(array('footer' => $layout, 'newsletter' => (int) !$newsletter), $url);
return '<div class="site site--' . $h->a($h->look['skin']) . '"><div class="wrap footer-layouts">'
	. '<h1>' . esc_html__('Footer layouts', 'takeaway-theme') . '</h1>'
	. '<nav aria-label="' . esc_attr__('Footer layouts', 'takeaway-theme') . '"><ul>' . $links . '</ul></nav>'
	. '<a class="footer-layouts__toggle" href="' . esc_url($toggle) . '">' . esc_html($newsletter ? __('Hide newsletter preview', 'takeaway-theme') : __('Show newsletter preview', 'takeaway-theme')) . '</a></div>'
	. $h->view_file('footer', array('layout' => $layout, 'newsletter' => $newsletter))
	. '</div>';
