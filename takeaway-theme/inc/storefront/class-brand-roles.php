<?php
/**
 * Brand roles: two colours, a mood and a headline font become the named CSS roles the looks read.
 * A straight port of the prototype's brand engine (takeaway-studio-ux/site.js, MOODS, FONTS, roles()),
 * proven against assets/looks/roles-fixtures.json. Components only ever read roles, so an owner's
 * colour can never land somewhere it fails contrast.
 */

defined('ABSPATH') || exit;

final class TT_Brand_Roles {
	public static function available_font(string $font): string {
		$fallbacks = array('bargo' => 'bagel', 'bruge' => 'dmserif', 'davors' => 'spacegrotesk', 'delicio' => 'bagel', 'fastfood' => 'archivoblack', 'karage' => 'anton', 'orlando' => 'bricolage', 'pizano' => 'bungee', 'pizarie' => 'anton', 'qifolk' => 'lilita', 'ronce' => 'youngserif', 'snackback' => 'anton', 'yumie' => 'caprasimo');
		$file = $font === 'ronce' ? 'ronce.ttf' : $font . '.woff2';
		if (isset($fallbacks[$font]) && !is_file(get_template_directory() . '/assets/fonts/storefront/licensed/' . $file)) {
			return $fallbacks[$font];
		}
		return $font;
	}

	const MOODS = array(
		'light' => array('label' => 'Light', 'surface' => '#ffffff', 'surface2' => '#f5f5f7', 'text' => '#1d1d1f', 'text2' => '#5d5d63', 'line' => 'rgba(0,0,0,.09)'),
		'cream' => array('label' => 'Warm', 'surface' => '#fbf6ee', 'surface2' => '#f3e9d8', 'text' => '#2b2118', 'text2' => '#6b5a4a', 'line' => 'rgba(43,33,24,.12)'),
		'pop'   => array('label' => 'Bright cream', 'surface' => '#f3eee4', 'surface2' => '#ffffff', 'text' => '#141414', 'text2' => '#4a4a4a', 'line' => 'rgba(20,20,20,.12)'),
		'night' => array('label' => 'Night neon', 'surface' => '#0a0a12', 'surface2' => '#16162a', 'text' => '#f4f4fb', 'text2' => '#b4b4c8', 'line' => 'rgba(255,255,255,.1)'),
		'dark'  => array('label' => 'Dark', 'surface' => '#121212', 'surface2' => '#1e1e20', 'text' => '#f5f5f7', 'text2' => '#a1a1a6', 'line' => 'rgba(255,255,255,.12)'),
	);

	/** Headline fonts. cw = average glyph width per em (used to fit words), lh = line height. */
	const FONTS = array(
		'anton'        => array('cw' => .53, 'lh' => .8,  'label' => 'Bold & loud',        'css' => "'Anton', Impact, 'Arial Narrow', sans-serif", 'upper' => true,  'track' => '0.01em',   'weight' => 400),
		'bricolage'    => array('cw' => .58, 'lh' => .86, 'label' => 'Modern & friendly',  'css' => "'Bricolage Grotesque', system-ui, sans-serif", 'upper' => false, 'track' => '-0.03em',  'weight' => 800),
		'fraunces'     => array('cw' => .56, 'lh' => .96, 'label' => 'Warm & crafted',     'css' => "'Fraunces', Georgia, serif", 'upper' => false, 'track' => '-0.02em', 'weight' => 700),
		'yellowtail'   => array('cw' => .5,  'lh' => 1.08,'label' => 'Handwritten script', 'css' => "'Yellowtail', 'Brush Script MT', cursive", 'upper' => false, 'track' => '0', 'weight' => 400),
		'caveat'       => array('cw' => .44, 'lh' => 1,   'label' => 'Chalkboard hand',    'css' => "'Caveat Brush', 'Comic Sans MS', cursive", 'upper' => false, 'track' => '0', 'weight' => 400),
		'marker'       => array('cw' => .62, 'lh' => 1.08,'label' => 'Marker pen',         'css' => "'Permanent Marker', 'Comic Sans MS', cursive", 'upper' => false, 'track' => '0', 'weight' => 400),
		'bungee'       => array('cw' => .74, 'lh' => .92, 'label' => 'Street block',       'css' => "'Bungee', Impact, sans-serif", 'upper' => true, 'track' => '0', 'weight' => 400),
		'lilita'       => array('cw' => .52, 'lh' => .95, 'label' => 'Chunky & cheerful',  'css' => "'Lilita One', 'Arial Black', sans-serif", 'upper' => false, 'track' => '0', 'weight' => 400),
		'abril'        => array('cw' => .56, 'lh' => .98, 'label' => 'Old sign-writing',   'css' => "'Abril Fatface', Georgia, serif", 'upper' => false, 'track' => '0', 'weight' => 400),
		'shrikhand'    => array('cw' => .72, 'lh' => 1,   'label' => 'Sweet & playful',    'css' => "'Shrikhand', 'Cooper Black', serif", 'upper' => false, 'track' => '0', 'weight' => 400),
		'archivo'      => array('cw' => .66, 'lh' => .88, 'label' => 'Punchy & American',  'css' => "'Archivo Black', 'Arial Black', sans-serif", 'upper' => true, 'track' => '-0.01em', 'weight' => 400),
		'caprasimo'    => array('cw' => .62, 'lh' => .95, 'label' => 'Retro & round',      'css' => "'Caprasimo', 'Cooper Black', serif", 'upper' => false, 'track' => '-0.01em', 'weight' => 400),
		'dmserif'      => array('cw' => .5,  'lh' => .95, 'label' => 'Classic & elegant',  'css' => "'DM Serif Display', Georgia, serif", 'upper' => false, 'track' => '-0.01em', 'weight' => 400),
		'spacegrotesk' => array('cw' => .56, 'lh' => .95, 'label' => 'Ultra modern',       'css' => "'Space Grotesk', 'Helvetica Neue', sans-serif", 'upper' => false, 'track' => '-0.045em', 'weight' => 700),
		'bebas'        => array('cw' => .4,  'lh' => .9,  'label' => 'Street poster',      'css' => "'Bebas Neue', 'Impact', sans-serif", 'upper' => true, 'track' => '0.01em', 'weight' => 400),
		'rubikmono'    => array('cw' => .86, 'lh' => .92, 'label' => 'Street stencil',     'css' => "'Rubik Mono One', 'Arial Black', monospace", 'upper' => true, 'track' => '-0.02em', 'weight' => 400),
		'youngserif'   => array('cw' => .58, 'lh' => .98, 'label' => 'Soulful serif',      'css' => "'Young Serif', Georgia, serif", 'upper' => false, 'track' => '-0.015em', 'weight' => 400),
		'bagel'        => array('cw' => .62, 'lh' => .92, 'label' => 'Fun & bubbly',       'css' => "'Bagel Fat One', 'Cooper Black', sans-serif", 'upper' => false, 'track' => '0', 'weight' => 400),
		// Licensed display fonts (assets/fonts/storefront/licensed). cw = 0.9 x measured uppercase advance.
		'ronce'        => array('cw' => .57, 'lh' => 1.04, 'label' => 'Traditional inn', 'css' => "'Ronce', 'Young Serif', Georgia, serif", 'upper' => false, 'track' => '-0.02em', 'weight' => 400),
		'bruge'        => array('cw' => .56, 'lh' => 1.02, 'label' => 'Classic pizzeria', 'css' => "'Bruge Vibes', 'DM Serif Display', Georgia, serif", 'upper' => true, 'track' => '-0.01em', 'weight' => 400),
		'bargo'        => array('cw' => .57, 'lh' => .92, 'label' => 'Bouncy & round',     'css' => "'Bargo', 'Arial Rounded MT Bold', 'Arial Black', sans-serif", 'upper' => false, 'track' => '0', 'weight' => 400),
		'davors'       => array('cw' => .58, 'lh' => .9,  'label' => 'Clean geometric',    'css' => "'Davors', 'Avenir Next', 'Helvetica Neue', sans-serif", 'upper' => false, 'track' => '-0.02em', 'weight' => 700),
		'delicio'      => array('cw' => .53, 'lh' => .95, 'label' => 'Soft & delicious',   'css' => "'Delicio', 'Arial Rounded MT Bold', 'Arial Black', sans-serif", 'upper' => false, 'track' => '0', 'weight' => 400),
		'fastfood'     => array('cw' => .7,  'lh' => .9,  'label' => 'Fast & heavy',       'css' => "'Fast Food', 'Arial Black', sans-serif", 'upper' => false, 'track' => '0', 'weight' => 400),
		'karage'       => array('cw' => .53, 'lh' => .9,  'label' => 'Sharp & spiky',      'css' => "'Karage', Impact, 'Arial Narrow', sans-serif", 'upper' => true, 'track' => '0', 'weight' => 400),
		'orlando'      => array('cw' => .61, 'lh' => .95, 'label' => 'Friendly & round',   'css' => "'Orlando', 'Avenir Next', 'Arial Black', sans-serif", 'upper' => false, 'track' => '-0.01em', 'weight' => 400),
		'pizano'       => array('cw' => .49, 'lh' => .92, 'label' => 'Chunky & quirky',    'css' => "'Pizano', 'Arial Black', sans-serif", 'upper' => false, 'track' => '0', 'weight' => 400),
		'pizarie'      => array('cw' => .45, 'lh' => .95, 'label' => 'Pizzeria sign',      'css' => "'Pizarie', 'Arial Black', sans-serif", 'upper' => false, 'track' => '0', 'weight' => 400),
		'qifolk'       => array('cw' => .47, 'lh' => .92, 'label' => 'Hand-cut folk',      'css' => "'Qifolk', Impact, 'Arial Narrow', sans-serif", 'upper' => false, 'track' => '0', 'weight' => 400),
		'snackback'    => array('cw' => .54, 'lh' => .92, 'label' => 'Retro snack bar',    'css' => "'Snackback', 'Arial Black', sans-serif", 'upper' => true, 'track' => '0', 'weight' => 400),
		'yumie'        => array('cw' => .64, 'lh' => .9,  'label' => 'Big & blocky',       'css' => "'Yumie', 'Arial Black', sans-serif", 'upper' => false, 'track' => '0', 'weight' => 400),
	);

	/** Colour roles an owner may override. Text roles are re-checked against their backgrounds. */
	const OVERRIDABLE = array('--accent', '--pop', '--surface', '--surface-2', '--text', '--text-2', '--accent-text', '--pop-ink', '--on-accent', '--on-pop', '--hero-bg', '--on-hero', '--hero-pop-text');

	/** [text role, background role, minimum ratio] pairs enforced after an override touches either side. */
	const PAIRS = array(
		array('--text', '--surface', 4.5),
		array('--text-2', '--surface', 4.5),
		array('--accent-text', '--surface', 4.5),
		array('--on-accent', '--accent', 4.5),
		array('--on-pop', '--pop', 4.5),
		array('--on-hero', '--hero-bg', 4.5),
		array('--hero-pop-text', '--hero-bg', 4.5),
	);

	/** Button shapes an owner can pick. */
	const BUTTON_RADIUS = array('pill' => '999px', 'rounded' => '14px', 'square' => '4px');

	public static function vars(array $brand, string $font_key, array $overrides = array()): array {
		$m = self::MOODS[$brand['mood'] ?? ''] ?? self::MOODS['light'];
		$f = self::FONTS[$font_key] ?? self::FONTS['bricolage'];
		$b = self::hex_or((string) ($brand['brand'] ?? ''), '#1d1d1f');
		$p = self::hex_or((string) ($brand['pop'] ?? ''), '#ffffff');
		$on_b = self::on_color($b);

		$v = array(
			'--accent' => $b, '--on-accent' => $on_b, '--accent-ink' => $on_b, '--accent-text' => self::readable($b, $m['surface'], 5.2),
			'--pop' => $p, '--on-pop' => self::on_color($p), '--pop-ink' => self::readable($p, $m['surface'], 3),
			'--surface' => $m['surface'], '--surface-2' => $m['surface2'], '--text' => $m['text'], '--text-2' => $m['text2'], '--s-line' => $m['line'],
			'--hero-bg' => $b, '--on-hero' => $on_b, '--hero-pop' => self::readable($p, $b, 3), '--hero-pop-text' => self::readable($p, $b, 4.6),
			'--btn-radius' => self::BUTTON_RADIUS[$brand['button'] ?? 'pill'] ?? '999px',
			'--display' => $f['css'], '--display-case' => $f['upper'] ? 'uppercase' : 'none',
			'--display-track' => $f['track'], '--display-weight' => (string) $f['weight'], '--cw' => (string) $f['cw'], '--display-lh' => (string) $f['lh'],
		);

		$touched = array();
		foreach ($overrides as $role => $colour) {
			$hex = is_string($colour) ? self::normalise_hex($colour) : null;
			if (!in_array($role, self::OVERRIDABLE, true) || $hex === null) {
				continue;
			}
			$v[$role] = $hex;
			$touched[$role] = true;
		}
		if ($touched) {
			if (isset($touched['--on-accent'])) {
				$v['--accent-ink'] = $v['--on-accent'];
			}
			foreach (self::PAIRS as $pair) {
				list($fg, $bg, $min) = $pair;
				if (isset($touched[$fg]) || isset($touched[$bg])) {
					$v[$fg] = self::readable($v[$fg], $v[$bg], $min);
				}
			}
		}
		return $v;
	}

	public static function style_attr(array $vars): string {
		$out = array();
		foreach ($vars as $k => $val) {
			if (!preg_match('/^--[a-z0-9-]+$/', (string) $k)) {
				continue;
			}
			$out[] = $k . ':' . str_replace(array('<', '>', '"', ';', '{', '}'), '', (string) $val);
		}
		return esc_attr(implode(';', $out));
	}

	public static function contrast(string $a, string $b): float {
		$x = self::lum($a);
		$y = self::lum($b);
		return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
	}

	public static function on_color(string $bg): string {
		if (self::contrast($bg, '#ffffff') >= 4.5) {
			return '#ffffff';
		}
		return self::contrast($bg, '#1d1d1f') >= self::contrast($bg, '#ffffff') ? '#1d1d1f' : '#ffffff';
	}

	public static function readable(string $fg, string $bg, float $min = 4.5): string {
		$c = $fg;
		$t = 0.0;
		$to = self::lum($bg) > 0.35 ? '#000000' : '#ffffff';
		while (self::contrast($c, $bg) < $min && $t < 1) {
			$t += 0.04;
			$c = self::mix($fg, $to, $t);
		}
		return $c;
	}

	public static function mix(string $a, string $b, float $t): string {
		$x = self::rgb($a);
		$y = self::rgb($b);
		$o = array();
		foreach ($x as $i => $val) {
			$o[] = $val + ($y[$i] - $val) * $t;
		}
		return self::to_hex($o);
	}

	public static function lum(string $h): float {
		$c = array_map(static function ($v) {
			$v /= 255;
			return $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4);
		}, self::rgb($h));
		return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
	}

	private static function rgb(string $h): array {
		$h = ltrim($h, '#');
		if (strlen($h) === 3) {
			$h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
		}
		$n = ctype_xdigit($h) ? hexdec($h) : 0;
		return array(($n >> 16) & 255, ($n >> 8) & 255, $n & 255);
	}

	private static function to_hex(array $a): string {
		$s = '#';
		foreach ($a as $v) {
			// JS Math.round: halves round up.
			$s .= str_pad(dechex((int) floor(max(0, min(255, $v)) + 0.5)), 2, '0', STR_PAD_LEFT);
		}
		return $s;
	}

	private static function normalise_hex(string $c): ?string {
		$c = trim($c);
		if (!preg_match('/^#([a-f0-9]{3}|[a-f0-9]{6})$/i', $c)) {
			return null;
		}
		return strtolower(self::to_hex(self::rgb($c)));
	}

	private static function hex_or(string $c, string $fallback): string {
		return self::normalise_hex($c) ?? $fallback;
	}
}
