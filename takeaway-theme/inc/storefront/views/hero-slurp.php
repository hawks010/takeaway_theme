<?php
/**
 * Slurp hero: a huge bowl, and chopsticks you pull upwards so the noodles stretch.
 * home.bowls = [{id, label, img, bg, noodle}] repaint the scene; home.sticks is the chopsticks picture.
 * A letter written three times or more in the title ("Sluuurp") multiplies as the noodles rise.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$kit = include __DIR__ . '/hero-toy-kit.php';
$hex = static fn($v, $d) => preg_match('/^#[0-9a-f]{6}$/i', (string) $v) ? (string) $v : $d;
$bowls = array();
foreach (array_slice(array_filter((array) $h->get('home.bowls'), 'is_array'), 0, 5) as $b) {
	$it = TT_Menu_Source::item((string) ($b['id'] ?? ''));
	if ($it && !empty($b['img'])) {
		$bowls[] = array('label' => (string) ($b['label'] ?? $it['name']), 'price' => $h->money((int) $it['price']), 'img' => $h->src((string) $b['img']), 'bg' => $hex($b['bg'] ?? '', '#f0371c'), 'noodle' => $hex($b['noodle'] ?? '', '#ffe2a0'));
	}
}
$pics = '';
$rows = '';
foreach ($bowls as $i => $b) {
	$pics .= '<img class="slurp__bowl' . ($i === 0 ? ' is-on' : '') . '" src="' . esc_url($b['img']) . '" alt="" draggable="false"' . ($i === 0 ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
	$rows .= '<button type="button" class="slurp__pick" aria-pressed="' . ($i === 0 ? 'true' : 'false') . '" data-bg="' . $h->a($b['bg']) . '" data-noodle="' . $h->a($b['noodle']) . '"><i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 13l5 6L21 4"/></svg></i><span>' . $h->e($b['label']) . '</span><b>' . $h->e($b['price']) . '</b></button>';
}
$text = trim($h->str('home.title'));
$title = preg_match('/^(.*?)((\p{L})\3{2,})(.*)$/u', $text, $m)
	? $h->e($m[1]) . '<span class="slurp__more" data-letter="' . $h->a($m[3]) . '">' . $h->e($m[2]) . '</span>' . $h->e($m[4])
	: $h->e($text);
$first = $bowls[0] ?? array('bg' => '#f0371c', 'noodle' => '#ffe2a0');
$sticks = $h->str('home.sticks') !== '' ? $h->src($h->str('home.sticks')) : '';
$echo = str_repeat('<span data-word="' . $h->a(str_repeat($h->str('home.word') . ' ', 9)) . '"></span>', 7);

return '<section class="hh hh--toy hh--slurp" style="--bg:' . $h->a($first['bg']) . ';--noodle:' . $h->a($first['noodle']) . '"><div class="slurp__scene"><div class="slurp__echo" aria-hidden="true">' . $echo . '</div>'
	. '<h1 class="slurp__title" aria-label="' . $h->a($text) . '"><span aria-hidden="true">' . $title . '</span></h1>'
	. '<i class="slurp__cloud slurp__cloud--l" aria-hidden="true"></i><i class="slurp__cloud slurp__cloud--r" aria-hidden="true"></i>'
	. '<div class="hh__stage slurp__stage" data-toy>' . $pics . '<svg class="slurp__strands" aria-hidden="true"></svg>'
	. ($sticks !== '' ? '<button type="button" class="slurp__sticks" aria-label="' . $h->a($h->ux('heroPull')) . '"><img src="' . esc_url($sticks) . '" alt="" draggable="false"></button><p class="slurp__hint" aria-hidden="true"><svg viewBox="0 0 40 60"><path d="M20 56V8M5 23L20 6l15 17"/></svg>' . $h->U('heroPull') . '</p>' : '') . '</div>'
	. '<div class="wrap slurp__row">' . $kit['copy'] . ($rows !== '' ? '<div class="slurp__ticket"><div class="toy__h">' . $h->U('chooseDish') . '</div>' . $rows . '</div>' : '') . '</div></div>' . $kit['foot'] . '</section>';
