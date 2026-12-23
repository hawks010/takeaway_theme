<?php
/**
 * Dive hero: the sandwich is a submarine, and you drag it longer.
 * home.lengths = [inches, label, price in pence] for each size; home.sub = nose, body (tiles sideways) and tail pictures.
 * The word "long" in the title grows too. Server side it is the second size, so it reads without JavaScript.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$sub = (array) $h->get('home.sub');
$sizes = array();
foreach (array_slice((array) $h->get('home.lengths'), 0, 4) as $row) {
	if (is_array($row) && (float) ($row[0] ?? 0) > 0) {
		$sizes[] = array('in' => (float) $row[0], 'label' => (string) ($row[1] ?? ''), 'price' => $h->money((int) ($row[2] ?? 0)));
	}
}
$at = min(1, max(0, count($sizes) - 1));
$parts = '';
foreach (array('body', 'nose', 'tail') as $k) {
	$src = !empty($sub[$k]) ? $h->src((string) $sub[$k]) : '';
	$parts .= $src === '' ? '' : '<span class="dive__' . $k . '" style="background-image:url(\'' . esc_url($src) . '\')"></span>';
}
$first = $kit['slides'][0] ?? null;
if ($parts === '' && $first) {
	$parts = '<img class="dive__whole" src="' . esc_url($first['img']) . '" alt="">';
}
$text = trim($h->str('home.title'));
$buttons = '';
foreach ($sizes as $i => $s) {
	$buttons .= '<button type="button" class="dive__size" data-inches="' . $h->a((string) $s['in']) . '" data-price="' . $h->a($s['price']) . '" aria-pressed="' . ($i === $at ? 'true' : 'false') . '"><b>' . $h->e($s['label']) . '</b><span>' . $h->e($s['price']) . '</span></button>';
}
$in = $sizes ? $sizes[$at]['in'] : 12;
$tower = '<svg class="dive__tower" viewBox="0 0 220 170" aria-hidden="true"><path d="M126 70V34c0-16 10-24 26-24h20" fill="none" stroke="#06392a" stroke-width="30" stroke-linecap="round"/><path d="M126 70V34c0-16 10-24 26-24h20" fill="none" stroke="#ff6f2e" stroke-width="18" stroke-linecap="round"/><ellipse cx="186" cy="13" rx="9" ry="13" fill="#fff6df" stroke="#06392a" stroke-width="6"/><path d="M30 170l14-82c2-14 10-20 24-20h84c14 0 22 6 24 20l14 82z" fill="#ff6f2e" stroke="#06392a" stroke-width="6" stroke-linejoin="round"/><g stroke="#06392a" stroke-width="6"><circle cx="76" cy="118" r="19" fill="#fff6df"/><circle cx="142" cy="118" r="19" fill="#fff6df"/></g><g class="dive__eyes" fill="#06392a"><circle cx="80" cy="119" r="8"/><circle cx="146" cy="119" r="8"/></g></svg>';
$prop = '<svg class="dive__prop" viewBox="0 0 60 140" aria-hidden="true"><g stroke="#06392a" stroke-width="5" fill="#ffd23c"><ellipse cx="30" cy="36" rx="14" ry="32"/><ellipse cx="30" cy="104" rx="14" ry="32"/></g><circle cx="30" cy="70" r="13" fill="#ff6f2e" stroke="#06392a" stroke-width="5"/></svg>';

return '<section class="hh hh--toy hh--dive" style="--in:' . $h->a((string) $in) . '"><div class="dive__sea"><i class="dive__wave dive__wave--1"></i><i class="dive__wave dive__wave--2"></i><i class="dive__wave dive__wave--3"></i>'
	. '<h1 class="dive__title" style="--n:' . max(6, mb_strlen($text)) . '" aria-label="' . $h->a($text) . '"><span aria-hidden="true">' . $h->e($text) . '</span></h1>'
	. '<div class="hh__stage dive__stage" data-toy><div class="dive__sub" role="img" aria-label="' . $h->a($first['name'] ?? $h->str('home.word')) . '">' . $prop . $tower . $parts . '<i class="dive__grab" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 7l-5 5 5 5M15 7l5 5-5 5"/></svg></i></div></div>'
	. '<i class="dive__bubbles" aria-hidden="true"><b></b><b></b><b></b><b></b><b></b><b></b></i></div>'
	. '<div class="dive__bed"><div class="wrap toy__row">' . $kit['copy']
	. ($buttons !== '' ? '<div class="toy__card dive__tools"><div class="toy__h"><span>' . $h->U('heroLength') . '</span><output class="dive__inches">' . $h->e((string) (int) $in) . '″</output></div><div class="dive__sizes">' . $buttons . '</div><input class="dive__range" type="range" min="' . $h->a((string) $sizes[0]['in']) . '" max="' . $h->a((string) end($sizes)['in']) . '" value="' . $h->a((string) $in) . '" step="1" aria-label="' . $h->a($h->ux('heroLengthLabel')) . '"></div>' : '')
	. '</div></div>' . $kit['foot'] . '</section>';
