<?php
/** Shared full-width call to order for the homepage and optional footer band. */
defined('ABSPATH') || exit;

return '<section class="cta"><div class="wrap cta__in"><h2>' . $h->U('ctaTitle') . '</h2><p>' . $h->U('ctaText') . '</p>'
	. '<a class="sbtn sbtn--dark" data-action="start-order" href="' . esc_url($h->url('menu')) . '">' . $h->U($h->cta_key()) . ' ' . $h->arrow() . '</a></div></section>';
