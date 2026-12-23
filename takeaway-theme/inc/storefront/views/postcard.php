<?php
/** A photo, handwritten caption and optional pinned note. @var TT_Renderer $h */
defined('ABSPATH') || exit;

if ($h->str('home.postcard.title') === '') return '';
$line = static function (string $key, string $tag = 'div') use ($h): string {
	$path = 'home.postcard.' . $key;
	return $h->str($path) === '' ? '' : $h->T($path, $tag, 'postcard__' . $key);
};
return '<section class="sec postcard"><div class="wrap postcard__in"><div class="postcard__copy">'
	. $line('kicker') . $line('title', 'h2') . $line('subtitle') . $line('body', 'p')
	. ($h->str('home.postcard.cta') ? '<a class="sbtn" href="' . esc_url($h->url('menu')) . '">' . $line('cta', 'span') . '</a>' : '')
	. '</div><div class="postcard__art"><div class="postcard__print">'
	. $h->PH('home.postcard.img', 'postcard__photo', false, $h->str('home.postcard.alt'), true)
	. $line('caption') . '</div>'
	. ($h->str('home.postcard.note') ? '<div class="postcard__slip">' . $line('noteTitle') . $line('note') . '</div>' : '')
	. $line('badge') . '</div></div></section>';
