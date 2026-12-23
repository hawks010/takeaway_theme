<?php
/** Optional marketing sections with no dependencies on a particular shop or preset. */

defined('ABSPATH') || exit;

/* A look can send a section's button straight to a dish (dish-…) or a menu section (cat-…). */
$anchor = static function (array $section): string {
	$to = sanitize_html_class((string) ($section['anchor'] ?? ''));
	return $to !== '' ? '#' . $to : '';
};

$display = static function () use ($h, $anchor): string {
	$section = (array) $h->get('home.display');
	if (empty($section['title']) || empty($section['img'])) {
		return '';
	}

	$photo = $h->img($h->src($section['img']));
	// With notes, the dish becomes a labelled diagram.
	if (!empty($section['notes'])) {
		$notes = '';
		foreach (array_slice((array) $section['notes'], 0, 4) as $i => $n) {
			$notes .= '<li class="anatomy__note"><b>' . $h->e($n[0] ?? '') . '</b><span>' . $h->e($n[1] ?? '') . '</span><svg viewBox="0 0 60 70" aria-hidden="true"><path d="M8 4C44 6 52 26 44 62M30 50l14 13 10-16"/></svg></li>';
		}
		return '<section class="sec anatomy' . (($section['layout'] ?? '') === 'side' ? ' anatomy--side' : '') . '"><div class="wrap">' . $h->T('home.display.title', 'h2', 'sh2') . '<div class="anatomy__art"><figure>' . $photo . '</figure><ul>' . $notes . '</ul></div>'
			. '<a href="' . esc_url($h->url('browse') . $anchor($section)) . '" class="sbtn sbtn--accent">' . $h->e($section['linkLabel'] ?? $h->ux('seeFullMenu')) . ' ' . $h->arrow() . '</a></div></section>';
	}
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
		. '<a href="' . esc_url($h->url('browse') . $anchor($section)) . '" class="sbtn sbtn--dark">'
		. $h->e($section['linkLabel'] ?? $h->ux('seeFullMenu')) . ' ' . $h->arrow() . '</a>' . $credit . '</div></section>';
};

$feature = static function (string $key) use ($h, $bom, $anchor): string {
	$path = 'home.' . $key;
	$section = (array) $h->get($path);
	if (empty($section['title'])) {
		return '';
	}

	if ($key === 'arrival') {
		if ($h->look['skin'] === 'pub') {
			$hours = '';
			foreach ($h->hours() as $i => $row) {
				if (empty($row[0])) continue;
				$today = $i === $h->today;
				$hours .= '<div' . ($today ? ' class="is-today"' : '') . '><dt>' . $h->e($row[0])
					. ($today ? ' <em>' . $h->U('today') . '</em>' : '') . '</dt><dd>'
					. $h->e($h->hours_text($row)) . '</dd></div>';
			}
			$schedule = $hours !== '' ? '<section class="pub-arrival__schedule" aria-labelledby="pub-opening-hours">'
				. '<h3 id="pub-opening-hours">' . $h->U('openingHours') . '</h3><dl class="hours">' . $hours . '</dl></section>' : '';
			$copy = $h->T($path . '.title', 'h2', 'sh2') . $h->T($path . '.text', 'p', 'slede')
				. '<p class="pub-arrival__address">' . $h->e($h->address()) . '</p>'
				. '<a class="sbtn sbtn--ghost" href="' . esc_url($h->directions()) . '">' . $h->U('directions') . ' ' . $h->arrow() . '</a>';
			$photo = $h->PH($path . '.img', 'marketing-feature__photo');
			return '<section id="find-us" class="sec marketing-feature marketing-feature--arrival pub-arrival"><div class="wrap marketing-feature__inner pub-arrival__inner'
				. ($schedule === '' ? ' pub-arrival__inner--without-hours' : '') . '"><div class="pub-arrival__copy">' . $copy . '</div>'
				. $schedule . $photo . '</div></section>';
		}
		$link = '<p>' . $h->e($h->address()) . '</p><a class="slink" href="' . esc_url($h->directions()) . '">' . $h->U('directions') . ' ' . $h->arrow() . '</a>';
	} elseif (!empty($section['linkLabel'])) {
		$route = ($section['target'] ?? '') === 'about' ? 'about' : 'browse';
		$url = $h->url($route) . ($route === 'browse' ? $anchor($section) : '');
		if ($bom && $route === 'about') {
			$url = add_query_arg(array('tt_look' => $h->look['key']), $url);
		}
		$link = '<a class="sbtn sbtn--ghost" href="' . esc_url($url) . '">' . $h->T($path . '.linkLabel') . ' ' . $h->arrow() . '</a>';
	} else {
		$link = '';
	}
	$alt = $bom && $key === 'feature' ? __('The Bom Kitchen dining room with red lanterns and blossom', 'takeaway-theme') : '';
	$photo = $h->PH($path . '.img', 'marketing-feature__photo', false, $alt);
	$extra = '';
	if ($bom && $key === 'people') {
		$dish = $h->items(array_slice((array) $h->get('home.popular'), 4, 1))[0] ?? null;
		if ($dish && $h->cut($dish) !== '') {
			$extra = '<a class="bom-chef__dish" href="' . esc_url(add_query_arg(array('category' => $dish['cat']), $h->url('browse')) . '#dish-' . $dish['id']) . '">'
				. $h->img($h->cut($dish)) . '<span>' . $h->e($dish['name']) . ' · ' . $h->money((int) $dish['price']) . '</span>' . $h->arrow() . '</a>';
		}
	}
	return '<section class="sec marketing-feature marketing-feature--' . $h->a($key) . '"><div class="wrap marketing-feature__inner"><div>'
		. $h->T($path . '.title', 'h2', 'sh2') . $h->T($path . '.text', 'p', 'slede') . $link . '</div>'
		. $photo . $extra . '</div></section>';
};

$booking = '';
if ($h->str('home.bookHeading') !== '') {
	$target = $h->url('contact');
	if ($bom) {
		$target = add_query_arg(array('tt_look' => $h->look['key']), $target);
		if ($h->has_contact_form()) {
			$target .= '#contact-form';
		}
	}
	$label = $bom ? esc_html__('Request a table', 'takeaway-theme') : $h->U('navContact');
	$contact = '<a class="sbtn sbtn--accent" href="' . esc_url($target) . '">' . $label . ' ' . $h->arrow() . '</a>';
	if ($h->look['skin'] === 'korean') {
		$phone = $h->str('biz.phone');
		$contact = '<div class="marketing-booking__details"><p>' . $h->icon('pin') . $h->e($h->address()) . '</p>'
			. ($phone !== '' ? '<a href="' . esc_url($h->tel_href()) . '">' . $h->icon('phone') . $h->e($phone) . '</a>' : '')
			. $contact . '</div>';
	}
	$booking = '<section class="sec marketing-booking"><div class="wrap marketing-booking__inner"><div>'
		. $h->T('home.bookHeading', 'h2', 'sh2') . $h->T('home.bookIntro', 'p', 'slede')
		. '</div>' . $contact . '</div></section>';
}

return array(
	'booking' => $booking,
	'arrival' => $h->section('show.home.arrival', static function () use ($feature) { return $feature('arrival'); }),
	'display' => $h->section('show.home.display', $display),
	'feature' => $h->section('show.home.feature', static function () use ($feature) { return $feature('feature'); }),
	'people' => $h->section('show.home.people', static function () use ($feature) { return $feature('people'); }),
);
