<?php
/**
 * Page not found, inside the active preset.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

return $h->wrap($h->pg_head('<p class="eyebrow">' . esc_html__('Page not found', 'takeaway-theme') . '</p><h1 class="sh1">' . esc_html__('Lost your appetite? Not for long.', 'takeaway-theme') . '</h1>'
	. '<p class="slede">' . esc_html__('That page has moved or never existed, but the food is exactly where it should be.', 'takeaway-theme') . '</p>'
	. '<p class="pg-band__go"><a class="sbtn sbtn--accent" href="' . esc_url($h->url('menu')) . '">' . $h->U('browseFullMenu') . ' ' . $h->arrow() . '</a> <a class="pg-band__link" href="' . esc_url($h->url('contact')) . '">' . $h->U('navContact') . '</a></p>'), 'site--sub');
