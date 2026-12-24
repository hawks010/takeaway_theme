<?php
/** General WordPress page in the preset chrome without WooCommerce conditionals. */
defined('ABSPATH') || exit;
$content = (string) ($h->args['content'] ?? '');
$title = (string) ($h->args['title'] ?? '');
$heading = $title !== '' && !preg_match('/<h1\b/i', $content) ? '<h1 class="sh2">' . $h->e($title) . '</h1>' : '';
return $h->wrap('<section class="wrap native-core-body native-support"><div class="native-support__content">' . $heading . $content . '</div></section>', 'site--sub');
