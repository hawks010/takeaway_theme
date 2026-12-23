<?php
/** Shared full-width call to order for the homepage and optional footer band. */
defined('ABSPATH') || exit;

$mascot = $h->str('home.mascotCta') !== '' ? '<img class="cta__mascot" src="' . esc_url($h->src($h->str('home.mascotCta'))) . '" alt="" loading="lazy">' : '';
return '<section class="cta">' . $mascot . '<div class="wrap cta__in"><h2>' . $h->han($h->U('ctaTitle')) . '</h2><p>' . $h->U('ctaText') . '</p>'
	. '<a class="sbtn sbtn--dark" data-action="start-order" href="' . esc_url($h->cta_url()) . '">' . $h->U($h->cta_key()) . ' ' . $h->arrow() . '</a></div></section>';
