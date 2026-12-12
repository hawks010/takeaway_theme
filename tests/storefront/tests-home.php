<?php
// Task 5: renderer, chrome and home page.

/** Seed WooCommerce products from a look's starter menu (cut-outs included). */
function tt_seed_menu(string $key, ?string $name = null): void {
	$GLOBALS['products'] = []; $GLOBALS['terms'] = [];
	$look = TT_Looks::get($key);
	$tid = 100;
	$ids = [];
	foreach ($look['menu']['categories'] as $c) { $ids[$c[0]] = ++$tid; tt_term($tid, $c[0], $name ?? $c[1], $name ?? ($c[2] ?? '')); }
	$pid = 0;
	foreach ($look['menu']['items'] as $it) {
		$pid++;
		tt_product($pid, ['name' => $name ?? $it['name'], 'slug' => $it['id'], 'price' => (string) ($it['price'] / 100), 'image_id' => 1000 + $pid, 'category_ids' => [$ids[$it['cat']] ?? 0], 'short_description' => $name ?? ($it['desc'] ?? ''), 'menu_order' => $pid],
			['_tt_cut_id' => 2000 + $pid, '_ttos_badges' => $name ?? ($it['tag'] ?? ''), '_ttos_allergens' => $name ? '' : implode(',', $it['allergens'] ?? [])]);
	}
	TT_Menu_Source::flush();
}
function tt_home(string $key = 'burger'): string {
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look($key);
	return TT_Renderer::page('home');
}
function tt_classes(string $html): array {
	preg_match_all('/class="([^"]*)"/', $html, $m);
	$out = [];
	foreach ($m[1] as $c) foreach (preg_split('/\s+/', trim($c)) as $t) if ($t !== '') $out[$t] = true;
	return $out;
}
function tt_all_paths(array $v, string $p, array &$out): void {
	foreach ($v as $k => $x) { $q = $p === '' ? (string) $k : "$p.$k"; if (is_array($x)) tt_all_paths($x, $q, $out); elseif (is_string($x)) $out[] = $q; }
}

test('Home renders skin class and brand variables', function () {
	tt_seed_menu('burger');
	$html = tt_home('burger');
	check(isset(tt_classes($html)['site--burger']), 'skin class');
	check(isset(tt_classes($html)['hh__in']), 'stage hero');
	$body = TT_Renderer::body_attrs('home');
	check(strpos($body['style'], '--accent:#ff6a13') !== false, 'accent var: ' . $body['style']);
	check(strpos($body['style'], "--display:'Delicio'") !== false || strpos($body['style'], '--display:&#039;Delicio') !== false, 'display font');
	eq($body['data-skin'], 'burger');
	check(!in_array('has-sparks', $body['class'], true), 'no decorative sparks');
	tt_seed_menu('curry');
	check(isset(tt_classes(tt_home('curry'))['hhp']), 'photo hero');
	tt_seed_menu('neon');
	check(isset(tt_classes(tt_home('neon'))['hb']), 'bento hero');
	eq(TT_Renderer::page('home') !== '', true);
	delete_option(TT_Store::OPTION); TT_Store::flush();
	eq(TT_Renderer::page('home'), '', 'no look renders nothing');
});

test('Every show toggle removes its markup', function () {
	$markers = ['hero' => 'hh__in', 'rotator' => 'hh__thumbs', 'sticker' => 'sticker', 'hero_reviews' => 'hrev', 'proof' => 'hh__proof', 'marquee' => 'marquee', 'taster' => 'taster', 'arrival' => 'marketing-feature--arrival', 'display' => 'image-display', 'feature' => 'marketing-feature--feature', 'people' => 'marketing-feature--people', 'reels' => 'reel', 'reviews' => 'review', 'story' => 'story', 'history' => 'hist', 'location' => 'loc', 'zones' => 'zones', 'faq' => 'faq', 'blog' => 'posts', 'cta' => 'cta', 'van' => 'van__in'];
	foreach (array_keys(TT_Schema::SECTIONS) as $key) {
		if (strpos($key, 'show.home.') !== 0) continue;
		$name = substr($key, 10);
		check(isset($markers[$name]), "no marker for $key");
		$examples = ['van' => 'van', 'arrival' => 'pub', 'display' => 'pizza', 'feature' => 'parlour', 'people' => 'korean'];
		$look = $examples[$name] ?? 'burger';
		tt_seed_menu($look);
		$GLOBALS['caps']['manage_options'] = true;
		TT_Store::apply_look($look);
		TT_Store::set($key, true);
		check(isset(tt_classes(TT_Renderer::page('home'))[$markers[$name]]), "$key on: .{$markers[$name]} missing");
		TT_Store::set($key, false);
		check(!isset(tt_classes(TT_Renderer::page('home'))[$markers[$name]]), "$key off: .{$markers[$name]} still there");
		delete_option(TT_Store::OPTION); TT_Store::flush();
	}
});

test('No hard-coded copy', function () {
	foreach (['burger', 'curry', 'neon', 'van'] as $key) {
		tt_test_reset();
		tt_seed_menu($key, 'Ʃ');
		$GLOBALS['caps']['manage_options'] = true;
		TT_Store::apply_look($key);
		$look = TT_Looks::get($key);
		$paths = [];
		tt_all_paths($look['site'], '', $paths);
		foreach ($paths as $p) {
			$f = TT_Schema::fields($key)[TT_Schema::key_for($p)] ?? null;
			if ($f && in_array($f['type'], ['text', 'textarea'], true)) check(TT_Store::set($p, 'Ʃ') === true, "set $p");
		}
		foreach (array_keys($look['ui']) as $k) check(TT_Store::set('ui.' . $k, 'Ʃ') === true, "set ui.$k");
		TT_Store::set('brand.name', 'Ʃ');
		$GLOBALS['caps']['edit_theme_options'] = false;
		$html = TT_Renderer::page('home');
		$html = preg_replace('#<(script|style|svg|template)\b.*?</\1>#s', '', $html);
		$text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
		// Decorative glyphs and separators (✦ ↗ · + “ ” ( ) /) are not copy.
		$left = preg_replace('/[Ʃ0-9£.:–,\s✦↗·+“”()\/]+/u', '', $text);
		eq($left, '', "$key: hard-coded copy left: " . mb_substr($left, 0, 300));
	}
});

test('Every ui key the views use exists', function () {
	$ui = json_decode(file_get_contents(TT_LOOKS_DIR . 'ui.json'), true);
	check(is_array($ui) && count($ui) >= 30, 'ui.json has at least 30 strings');
	$src = '';
	foreach (glob(TT_STOREFRONT_DIR . '{class-renderer.php,views/*.php}', GLOB_BRACE) as $f) $src .= file_get_contents($f);
	preg_match_all('/(?:->U|->ux)\(\'([A-Za-z0-9]+)\'\s*[,)]/', $src, $m);
	foreach (array_unique($m[1]) as $k) check(isset($ui[$k]), "ui.json lacks $k");
	foreach (TT_Renderer::HYG as $k) check(isset($ui[$k]), "ui.json lacks $k");
});

test('Everything hidden still leaves header, footer and legal links', function () {
	tt_seed_menu('burger');
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look('burger');
	foreach (array_keys(TT_Schema::SECTIONS) as $k) TT_Store::set($k, false);
	$html = TT_Renderer::page('home');
	$c = tt_classes($html);
	check(isset($c['site-header']), 'header');
	check(isset($c['sfoot']), 'footer');
	check(strpos($html, 'privacy-policy') !== false, 'privacy link');
	check(strpos($html, 'terms-and-conditions') !== false, 'terms link');
	check(!isset($c['hh__in']) && !isset($c['marquee']) && !isset($c['faq']), 'sections gone');
});

test('All copy is escaped', function () {
	tt_seed_menu('burger');
	$GLOBALS['caps']['manage_options'] = true;
	TT_Store::apply_look('burger');
	TT_Store::set('home.marquee', 'Hot <img src=x onerror=alert(1)> deals');
	TT_Store::set('ui.openToday', '<b>Open</b>');
	$GLOBALS['options']['ttos_site_content']['business_info'] = ['business_name' => 'Jo"s <script>x</script>'];
	TT_Store::flush();
	$html = TT_Renderer::page('home');
	check(strpos($html, '<img src=x') === false, 'marquee escaped');
	check(strpos($html, '<script>x') === false, 'name escaped');
	check(strpos($html, '<b>Open</b>') === false, 'ui escaped');
	check(strpos($html, '&lt;img src=x') !== false || strpos($html, 'Hot') !== false, 'text still shown');
});
