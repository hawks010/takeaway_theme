<?php
/**
 * Lid hero: a big enamel pot. Press the button and the lid swings shut, the pot rattles,
 * then the lid swings open again: patterned cloth bursts out and the next dish rises.
 * Dishes come from home.rotator (up to 4). home.cloths names the colour set for each (0-3).
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$dir = get_template_directory() . '/assets/looks/patterns/';
$art = static fn(string $f): string => esc_url(get_template_directory_uri() . '/assets/looks/patterns/' . $f . '.svg');
$inline = static function (string $f) use ($dir): string {
	$svg = is_file($dir . $f . '.svg') ? (string) file_get_contents($dir . $f . '.svg') : '';
	return str_starts_with($svg, '<svg') ? $svg : '';
};
$slides = array_slice($kit['slides'], 0, 4);
$food = '';
$tags = '';
$picks = '';
foreach ($slides as $i => $x) {
	$on = $i === 0;
	$food .= '<img class="lid__food' . ($on ? ' is-on' : '') . '" src="' . esc_url($x['img']) . '" alt="' . ($on ? $h->a($x['name']) : '') . '" data-name="' . $h->a($x['name']) . '" draggable="false"' . ($on ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
	$tags .= '<div class="lid__tagwrap' . ($on ? ' is-on' : '') . '"' . ($on ? '' : ' hidden') . '>' . $kit['tag']($x, 'lid__tag') . '</div>';
	$picks .= '<button type="button" class="lid__pick" aria-pressed="' . ($on ? 'true' : 'false') . '"><img src="' . esc_url($x['cut']) . '" alt="" loading="lazy"><span>' . $h->e($x['word']) . '</span></button>';
}

// The headline: the dot of its last "i" becomes a tiny lid that hops when the big one opens.
$title = $h->str('home.title');
$words = preg_split('/\s+/u', trim($title), -1, PREG_SPLIT_NO_EMPTY);
$last = count($words) - 1;
$lines = '';
foreach ($words as $n => $w) {
	$safe = $h->e($w);
	if ($n === $last && ($p = mb_strrpos($w, 'i')) !== false) {
		$safe = $h->e(mb_substr($w, 0, $p)) . '<span class="lid__i">ı<svg viewBox="0 0 40 24" aria-hidden="true"><path d="M2 20C4 10 12 7 20 7s16 3 18 13z"/><path d="M16 7V3h8v4z"/></svg></span>' . $h->e(mb_substr($w, $p + 1));
	}
	$lines .= '<span class="lid__w">' . $safe . '</span> ';
}

$cloths = '';
foreach (array('fans', 'rings', 'leaves', 'weave') as $i => $p) {
	$cloths .= '<i class="lid__cloth lid__cloth--' . $i . ($i === 0 ? ' is-on' : '') . '" style="--pat:url(' . $art('african-' . $p) . ')"></i>';
}

$button = count($slides) > 1 ? '<button type="button" class="lid__go"><svg viewBox="0 0 40 24" aria-hidden="true"><path d="M2 20C4 10 12 7 20 7s16 3 18 13z"/><path d="M16 7V3h8v4z"/></svg><span>' . $h->U('heroPull') . '</span></button>' : '';

return '<section class="hh hh--toy hh--lid is-fresh" data-cloth="0"><div class="lid__scene">'
	. '<div class="lid__cloths" aria-hidden="true">' . $cloths . '</div><i class="lid__mat" aria-hidden="true"></i>'
	. '<div class="wrap lid__in"><div class="lid__left">'
	. '<h1 class="lid__title" aria-label="' . $h->a($title) . '"><span aria-hidden="true">' . $lines . '</span></h1>'
	. ($picks !== '' && count($slides) > 1 ? '<div class="lid__picks" role="group" aria-label="' . $h->a($h->ux('chooseDish')) . '">' . $picks . '</div>' : '')
	. $kit['copy'] . '</div>'
	. '<div class="hh__stage lid__stage" data-toy><div class="lid__art">'
	. '<div class="lid__burst" aria-hidden="true">' . $inline('african-burst') . '</div>'
	. '<div class="lid__disc" aria-hidden="true">' . $inline('african-lid') . '</div>'
	. '<img class="lid__back" src="' . $art('african-pot-back') . '" alt="" draggable="false">'
	. '<div class="lid__foods">' . $food . '</div>'
	. '<img class="lid__pot" src="' . $art('african-pot') . '" alt="" draggable="false">'
	. '<img class="lid__dome" src="' . $art('african-dome') . '" alt="" draggable="false">'
	. '</div><div class="lid__panel"><div class="lid__tags" aria-live="polite">' . $tags . '</div>' . $button . '</div></div>'
	. '</div></div>' . $kit['foot'] . '</section>';
