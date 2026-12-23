<?php
/**
 * Stacker hero: a sandwich the visitor builds. Each filling button drops a layer on; tapping a layer takes it off.
 * home.layers holds the lid, the base and the fillings (name, image, height in cm, on at the start).
 * assets/js/looks/<look>.js moves the layers; the first tower is laid out here, so it stands without JavaScript.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$layers = (array) $h->get('home.layers');
$first = $kit['slides'][0] ?? null;
$fillings = array_slice(array_values(array_filter((array) ($layers['fillings'] ?? array()), 'is_array')), 0, 6);
$layer = static function (string $img, string $cls, float $y, int $z, string $extra = '') use ($h): string {
	return '<img class="stk__layer' . $cls . '" src="' . esc_url($h->src($img)) . '" alt="" draggable="false" style="--y:' . $y . ';z-index:' . $z . '"' . $extra . '>';
};
// How much of each layer shows above the one below, as a share of the tower's width.
$step = 0.165;
$y = 0.155;
$z = 2;
$cm = 6;
$tower = $fillings ? $layer((string) ($layers['base'] ?? ''), ' stk__layer--base', 0, 1) : '';
$buttons = '';
$names = array();
foreach (array_reverse($fillings) as $f) {
	if (!empty($f['on'])) {
		$tower .= $layer((string) $f['img'], '', $y, $z++, ' data-cm="' . (int) ($f['cm'] ?? 2) . '"');
		$y += $step;
		$cm += (int) ($f['cm'] ?? 2);
	}
}
foreach ($fillings as $f) {
	$names[] = (string) $f['name'];
	$buttons .= '<button type="button" data-layer="' . esc_url($h->src((string) $f['img'])) . '" data-cm="' . (int) ($f['cm'] ?? 2) . '"><img src="' . esc_url($h->src((string) $f['img'])) . '" alt="" draggable="false"><span>' . $h->e($f['name']) . '</span></button>';
}
$tower .= $fillings ? $layer((string) ($layers['top'] ?? ''), ' stk__layer--top', $y, 40) : ($first ? '<img class="stk__whole" src="' . esc_url($first['img']) . '" alt="">' : '');
$text = trim($h->str('home.title'));
$label = $first ? $first['name'] . ': ' . implode(', ', $names) : implode(', ', $names);

return '<section class="hh hh--toy hh--stk"><div class="stk__in"><h1 class="stk__title" style="--n:' . max(6, mb_strlen($text)) . '"' . $h->de('home.title') . '>' . $h->e($text) . '</h1>'
	. '<div class="stk__counter" aria-hidden="true"></div><div class="wrap stk__row">' . $kit['copy']
	. '<div class="hh__stage stk__stage" data-toy><div class="stk__tower" role="img" aria-label="' . $h->a($label) . '">' . $tower . '</div>' . ($first ? $kit['tag']($first, 'stk__price') : '') . '</div>'
	. ($buttons !== '' ? '<div class="toy__card stk__tools"><div class="stk__top"><div class="toy__h">' . $h->U('heroStack') . '</div><output class="stk__tall" data-text="' . $h->a($h->ux('heroTall')) . '">' . $h->e($h->ux('heroTall', array('n' => $cm))) . '</output></div><div class="stk__fill">' . $buttons . '</div><button type="button" class="stk__squash" data-squash>' . $h->U('heroSquash') . '</button></div>' : '')
	. '</div></div>' . $kit['foot'] . '</section>';
