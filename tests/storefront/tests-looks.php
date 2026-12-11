<?php
test('All 20 approved looks and the legacy Chinese record load', function () {
	$files = look_files();
	eq(count($files), 21);
	eq(count(TT_Looks::all()), 20);
	check(!isset(TT_Looks::all()['chinese']) && TT_Looks::get('chinese'), 'existing clients retain their saved recipe');
	foreach ($files as $f) {
		$l = json_decode(file_get_contents($f), true);
		check(is_array($l), basename($f) . ' is not valid JSON');
		check(!empty($l['menu']['items']), $l['key'] . ' has no menu items');
		check((bool) preg_match('/^#[0-9a-f]{6}$/i', $l['brand']['brand']), $l['key'] . ' brand colour');
		check(!empty($l['brand']['font']), $l['key'] . ' font');
		check(in_array($l['heroStyle'], array_keys(TT_Layouts::HERO_VIEWS), true), $l['key'] . ' hero style ' . $l['heroStyle']);
		check(is_int($l['menu']['items'][0]['price']), $l['key'] . ' prices are pence');
	}
});
test('Roles fixtures cover the 17 looks and 6 edge cases', function () {
	$f = json_decode(file_get_contents(TT_LOOKS_DIR . 'roles-fixtures.json'), true);
	eq(count($f), 23);
	eq(count(array_filter(array_keys($f), fn($k) => strpos($k, 'edge-') === 0)), 6);
});
test('Every image a look names exists in the theme', function () {
	foreach (look_files() as $f) {
		$l = json_decode(file_get_contents($f), true);
		foreach ($l['menu']['items'] as $it) {
			if (empty($it['img'])) continue;
			check(file_exists(TT_LOOKS_DIR . 'img/' . $it['img'] . (strpos($it['img'], '.') !== false ? '' : '.webp')), $l['key'] . ' missing ' . $it['img']);
		}
	}
});
