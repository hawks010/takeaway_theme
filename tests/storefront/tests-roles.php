<?php
test('PHP roles match the prototype for every fixture', function () {
	foreach (tt_fixtures() as $case => $f) {
		$got = TT_Brand_Roles::vars($f['brand'], $f['brand']['font']);
		foreach ($f['vars'] as $k => $v) {
			check(array_key_exists($k, $got), "$case missing $k");
			eq(strtolower((string) $got[$k]), strtolower((string) $v), "$case $k: expected $v, got " . ($got[$k] ?? 'null'));
		}
		unset($got['--btn-radius']); // Phase 3 button shape: not a prototype colour role.
		eq(count($got), count($f['vars']), "$case variable count");
	}
});
test('Text roles pass 4.5:1 on their backgrounds', function () {
	foreach (tt_fixtures() as $case => $f) {
		if (strpos($case, 'edge-') !== 0) continue;
		$v = TT_Brand_Roles::vars($f['brand'], $f['brand']['font']);
		check(TT_Brand_Roles::contrast($v['--on-accent'], $v['--accent']) >= 4.5, "$case on-accent");
		check(TT_Brand_Roles::contrast($v['--on-pop'], $v['--pop']) >= 4.5, "$case on-pop");
		check(TT_Brand_Roles::contrast($v['--text'], $v['--surface']) >= 4.5, "$case text");
		check(TT_Brand_Roles::contrast($v['--accent-text'], $v['--surface']) >= 4.5, "$case accent-text");
	}
});
test('A low-contrast text override is corrected', function () {
	$b = ['brand' => '#7b1e2b', 'pop' => '#e8b04a', 'mood' => 'cream', 'font' => 'dmserif'];
	$v = TT_Brand_Roles::vars($b, 'dmserif', ['--text' => '#fff3a0', '--accent-text' => '#ffe14d']);
	check(TT_Brand_Roles::contrast($v['--text'], $v['--surface']) >= 4.5, 'text override not corrected: ' . $v['--text']);
	check(TT_Brand_Roles::contrast($v['--accent-text'], $v['--surface']) >= 4.5, 'accent-text override not corrected');
});
test('Overrides outside the role list and bad colours are ignored', function () {
	$b = ['brand' => '#7b1e2b', 'pop' => '#e8b04a', 'mood' => 'cream', 'font' => 'dmserif'];
	$base = TT_Brand_Roles::vars($b, 'dmserif');
	$v = TT_Brand_Roles::vars($b, 'dmserif', ['--evil' => '#000000', '--surface' => 'red;}body{x:1']);
	eq($v, $base);
});
test('style_attr escapes values', function () {
	$s = TT_Brand_Roles::style_attr(['--display' => "'Anton', Impact", '--x' => '"><script>']);
	check(strpos($s, '<script>') === false);
});
