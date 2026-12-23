<?php
/**
 * Regions hero: the headline as a wall of woven letter tiles, beside a landscape you can change.
 * home.regions = [{id, name, en, line, img, scene, bg}]; scene is a file in assets/looks/patterns.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$hex = static fn($v, $d) => preg_match('/^#[0-9a-f]{6}$/i', (string) $v) ? (string) $v : $d;
$glyphs = array(
	'A' => 'M22 100V50A28 28 0 0 1 78 50V100M22 68H78',
	'B' => 'M58 50H22V22H58A14 14 0 0 1 58 50A14 14 0 0 1 58 78H22V50',
	'C' => 'M100 22H50A28 28 0 0 0 50 78H100',
	'D' => 'M22 22H50A28 28 0 0 1 50 78H22z',
	'E' => 'M100 22H22V78H100M22 50H100',
	'H' => 'M22 0V100M78 0V100M22 50H78',
	'I' => 'M50 0V100',
	'M' => 'M22 100V22L50 58L78 22V100',
	'N' => 'M22 100V50A28 28 0 0 1 78 50V100',
	'O' => 'M50 22A28 28 0 1 1 49.9 22z',
	'P' => 'M22 100V22H54A17 17 0 0 1 54 56H22',
	'R' => 'M22 100V22H54A16 16 0 0 1 54 54H22M50 54L82 100',
	'T' => 'M0 22H100M50 22V100',
	'U' => 'M22 0V50A28 28 0 0 0 78 50V0',
	'V' => 'M22 0L50 74L78 0',
	'L' => 'M22 0V78H100',
	'S' => 'M100 22H38A14 14 0 0 0 38 50H62A14 14 0 0 1 62 78H0',
	'G' => 'M100 22H50A28 28 0 0 0 50 78H78V52H54',
	'Y' => 'M22 0V28A22 22 0 0 0 78 28V0M50 50V100',
	'Z' => 'M0 22H78L22 78H100',
);
$sets = array('r', 'u', 'y', 'o', 'k', 'g');
$text = trim($h->str('home.title'));
$letters = preg_split('//u', strtoupper(preg_replace('/\s+/', '', $text)), -1, PREG_SPLIT_NO_EMPTY);
$known = $letters && count($letters) <= 16 && !array_diff($letters, array_keys($glyphs));
$tiles = '';
foreach ($known ? $letters : array() as $i => $ch) {
	$d = $glyphs[$ch];
	$tiles .= '<span class="mitad__tile mitad__tile--' . $sets[($i + intdiv($i, 4)) % 6] . '" style="--i:' . $i . '"><svg viewBox="0 0 100 100"><path d="' . $d . '" stroke-width="43"/><path d="' . $d . '" stroke-width="33"/><path d="' . $d . '" stroke-width="21"/><path d="' . $d . '" stroke-width="11"/></svg></span>';
}
$base = get_template_directory_uri() . '/assets/looks/patterns/';
$scenes = '';
$plates = '';
$tabs = '';
$n = 0;
$first = array('bg' => '#2aa7d8', 'line' => '');
foreach (array_slice(array_filter((array) $h->get('home.regions'), 'is_array'), 0, 4) as $r) {
	$it = TT_Menu_Source::item((string) ($r['id'] ?? ''));
	$file = basename((string) ($r['scene'] ?? ''));
	if (!$it || empty($r['img']) || !str_ends_with($file, '.svg')) {
		continue;
	}
	$on = $n === 0;
	$bg = $hex($r['bg'] ?? '', '#2aa7d8');
	if ($on) {
		$first = array('bg' => $bg, 'line' => (string) ($r['line'] ?? ''));
	}
	$scenes .= '<img class="mitad__scene' . ($on ? ' is-on' : '') . '" src="' . esc_url($base . $file) . '" alt="" draggable="false">';
	$plates .= '<img class="mitad__dish' . ($on ? ' is-on' : '') . '" src="' . esc_url($h->src((string) $r['img'])) . '" alt="" data-name="' . $h->a($it['name']) . '" draggable="false"' . ($on ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
	$tabs .= '<button type="button" class="mitad__tab" aria-pressed="' . ($on ? 'true' : 'false') . '" data-bg="' . $h->a($bg) . '" data-line="' . $h->a((string) ($r['line'] ?? '')) . '"><img src="' . esc_url($h->src((string) $r['img'])) . '" alt="" loading="lazy"><span><b lang="es">' . $h->e((string) ($r['name'] ?? '')) . '</b><small>' . $h->e((string) ($r['en'] ?? '')) . '</small><em>' . $h->e($it['name']) . ' · ' . $h->e($h->money((int) $it['price'])) . '</em></span></button>';
	$n++;
}

return '<section class="hh hh--toy hh--regions" style="--bg:' . $h->a($first['bg']) . '"><div class="mitad__world" aria-hidden="true">' . $scenes . '</div>'
	. '<div class="wrap mitad__in">'
	. ($known ? '<h1 class="mitad__wall" lang="es" aria-label="' . $h->a($text) . '">' . $tiles . '</h1>' : '<h1 class="mitad__plain">' . $h->e($text) . '</h1>')
	. '<div class="mitad__zero" aria-hidden="true"></div><div class="hh__stage mitad__stage" data-toy>' . $plates . '<div class="mitad__line" aria-live="polite">' . $h->e($first['line']) . '</div></div>'
	. '<div class="mitad__row"><i class="mitad__rail" aria-hidden="true"><b></b></i>' . $kit['copy'] . ($tabs !== '' ? '<div class="mitad__tabs" role="group" aria-label="' . $h->a($h->ux('chooseDish')) . '">' . $tabs . '</div>' : '') . '</div></div>' . $kit['foot'] . '</section>';
