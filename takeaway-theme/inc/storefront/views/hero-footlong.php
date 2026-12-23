<?php
/**
 * Footlong hero: two lines of huge type with one long dish lying between them, like a filled roll.
 * The title splits at its comma ("New York, by the foot."). Visitors draw sauce on the dish; assets/js/looks/<look>.js does that.
 * Slides and thumbs carry the hero-stage.php classes, so storefront.js drives the switcher.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$stage = '';
foreach ($kit['slides'] as $i => $x) {
	$stage .= '<div class="hh__slide' . ($i === 0 ? ' is-on' : '') . '" role="group" aria-roledescription="slide" aria-label="' . $h->a($x['name']) . '"' . ($i ? ' aria-hidden="true"' : '') . '>'
		. '<figure class="ph hh__food foot__dish"><img src="' . esc_url($x['img']) . '" alt="" draggable="false" decoding="async"' . ($i ? ' loading="lazy"' : ' fetchpriority="high"') . '></figure>' . $kit['tag']($x, 'foot__price', $i > 0) . '</div>';
}

$text = trim($h->str('home.title'));
$split = array_map('trim', explode(',', $text, 2));
if (!$h->edit && count($split) === 2 && $split[0] !== '' && $split[1] !== '') {
	$title = '<h1 class="foot__title"><span class="sr">' . $h->e($text) . '</span><span class="foot__t1" style="--n:' . mb_strlen($split[0]) . '" aria-hidden="true">' . $h->e($split[0]) . '</span><span class="foot__t2" style="--n:' . mb_strlen($split[1]) . '" aria-hidden="true">' . $h->e($split[1]) . '</span></h1>';
} else {
	$title = '<h1 class="foot__title"><span class="foot__t1" style="--n:' . max(8, mb_strlen($text)) . '"' . $h->de('home.title') . '>' . $h->e($text) . '</span></h1>';
}
$bottle = '<svg viewBox="0 0 24 44" aria-hidden="true"><path d="M12 43l-3-9h6zM8 34h8v-4H8zM4 30h16V8a5 5 0 0 0-5-5H9a5 5 0 0 0-5 5z"/></svg>';
$sauces = '';
foreach (array('mustard' => 'sauceMustard', 'ketchup' => 'sauceKetchup', 'mayo' => 'sauceMayo') as $sauce => $key) {
	$sauces .= '<button type="button" class="foot__sauce foot__sauce--' . $sauce . '" data-sauce="' . $sauce . '" aria-pressed="' . ($sauce === 'mustard' ? 'true' : 'false') . '">' . $bottle . '<span>' . $h->U($key) . '</span></button>';
}
$mascot = $h->str('home.mascot') !== '' ? '<img class="foot__mascot" src="' . esc_url($h->src($h->str('home.mascot'))) . '" alt="">' : '';

return '<section class="hh hh--toy hh--foot"><div class="foot__in"><span class="foot__band" aria-hidden="true"></span>' . $title
	. '<div class="hh__stage foot__stage" data-toy aria-roledescription="carousel" aria-label="' . $h->a($h->ux('signatureDishes')) . '">' . $stage . '<canvas class="foot__canvas" aria-hidden="true"></canvas></div>' . $mascot
	. '<div class="wrap toy__row">' . $kit['copy']
	. '<div class="toy__card foot__tools"><div class="toy__h">' . $h->U('heroSauce') . '</div><div class="foot__sauces" role="group" aria-label="' . $h->a($h->ux('heroSauce')) . '">' . $sauces . '</div><div class="foot__acts"><button type="button" data-squeeze>' . $h->U('heroSqueeze') . '</button><button type="button" data-wipe>' . $h->U('heroWipe') . '</button></div></div>'
	. ($kit['pick'] !== '' ? '<div class="toy__card toy__pick">' . $kit['pick'] . '</div>' : '') . '</div></div>' . $kit['foot'] . '</section>';
