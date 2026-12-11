<?php
/** Optional marketing sections with no dependencies on a particular shop or preset. */

defined('ABSPATH') || exit;

$display = static function () use ($h): string {
	$section = (array) $h->get('home.display');
	if (empty($section['title']) || empty($section['img'])) {
		return '';
	}

	$photo = $h->img($h->src($section['img']));
	$credit = '';
	if (!empty($section['credit'])) {
		$credit = '<p class="image-display__credit"><a href="' . esc_url($section['creditUrl'] ?? '') . '">' . $h->e($section['credit']) . '</a>';
		if (!empty($section['licence'])) {
			$credit .= ' · <a href="' . esc_url($section['licenceUrl'] ?? '') . '">' . $h->e($section['licence']) . '</a>';
		}
		if (!empty($section['modifications'])) {
			$credit .= ' · ' . $h->e($section['modifications']);
		}
		$credit .= '</p>';
	}
	return '<section class="image-display"><div class="wrap">' . $h->T('home.display.title', 'h2', 'sh2')
		. '<div class="image-display__art" aria-hidden="true"><svg viewBox="0 0 900 100" preserveAspectRatio="none" focusable="false"><path d="M-4 12C145 37 299 77 455 67S728 51 904 12"/></svg>'
		. str_repeat('<span>' . $photo . '</span>', 3) . '</div>'
		. '<a href="' . esc_url($h->url('browse')) . '" class="sbtn sbtn--dark">'
		. $h->e($section['linkLabel'] ?? $h->ux('seeFullMenu')) . ' ' . $h->arrow() . '</a>' . $credit . '</div></section>';
};

$feature = static function (string $key) use ($h): string {
	$path = 'home.' . $key;
	$section = (array) $h->get($path);
	if (empty($section['title'])) {
		return '';
	}

	if ($key === 'arrival') {
		$link = '<p>' . $h->e($h->address()) . '</p><a class="slink" href="' . esc_url($h->directions()) . '">' . $h->U('directions') . ' ' . $h->arrow() . '</a>';
	} elseif (!empty($section['linkLabel'])) {
		$route = ($section['target'] ?? '') === 'about' ? 'about' : 'browse';
		$link = '<a class="sbtn sbtn--ghost" href="' . esc_url($h->url($route)) . '">' . $h->T($path . '.linkLabel') . ' ' . $h->arrow() . '</a>';
	} else {
		$link = '';
	}
	return '<section class="sec marketing-feature marketing-feature--' . $h->a($key) . '"><div class="wrap marketing-feature__inner"><div>'
		. $h->T($path . '.title', 'h2', 'sh2') . $h->T($path . '.text', 'p', 'slede') . $link . '</div>'
		. $h->PH($path . '.img', 'marketing-feature__photo') . '</div></section>';
};

$booking = '';
if ($h->str('home.bookHeading') !== '') {
	$target = $h->url('contact');
	$booking = '<section class="sec marketing-booking"><div class="wrap marketing-booking__inner"><div>'
		. $h->T('home.bookHeading', 'h2', 'sh2') . $h->T('home.bookIntro', 'p', 'slede')
		. '</div><a class="sbtn sbtn--accent" href="' . esc_url($target) . '">' . $h->U('navContact') . ' ' . $h->arrow() . '</a></div></section>';
}

return array(
	'booking' => $booking,
	'arrival' => $h->section('show.home.arrival', static function () use ($feature) { return $feature('arrival'); }),
	'display' => $h->section('show.home.display', $display),
	'feature' => $h->section('show.home.feature', static function () use ($feature) { return $feature('feature'); }),
	'people' => $h->section('show.home.people', static function () use ($feature) { return $feature('people'); }),
);
