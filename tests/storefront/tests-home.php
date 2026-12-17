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
	check(isset(tt_classes(tt_home('curry'))['opening--split-photo']), 'split photo hero');
	tt_seed_menu('neon');
	check(isset(tt_classes(tt_home('neon'))['hb']), 'bento hero');
	eq(TT_Renderer::page('home') !== '', true);
	delete_option(TT_Store::OPTION); TT_Store::flush();
	eq(TT_Renderer::page('home'), '', 'no look renders nothing');
});

test('Every show toggle removes its markup', function () {
	$markers = ['postcard' => 'postcard', 'phone' => 'opening-phone', 'hero' => 'hh__in', 'rotator' => 'hh__thumbs', 'sticker' => 'sticker', 'hero_reviews' => 'hrev', 'proof' => 'hh__proof', 'marquee' => 'marquee', 'taster' => 'taster', 'arrival' => 'marketing-feature--arrival', 'display' => 'image-display', 'feature' => 'marketing-feature--feature', 'people' => 'marketing-feature--people', 'reels' => 'reel', 'reviews' => 'review', 'story' => 'story', 'history' => 'hist', 'location' => 'loc', 'zones' => 'zones', 'faq' => 'faq', 'blog' => 'posts', 'cta' => 'cta', 'van' => 'van__in'];
	foreach (array_keys(TT_Schema::SECTIONS) as $key) {
		if (strpos($key, 'show.home.') !== 0) continue;
		$name = substr($key, 10);
		check(isset($markers[$name]), "no marker for $key");
		$examples = ['postcard' => 'chippy', 'phone' => 'pub', 'van' => 'van', 'arrival' => 'pub', 'display' => 'pizza', 'feature' => 'parlour', 'people' => 'korean'];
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

test('Pub visit uses saved opening hours and the footer uses the matching light logo', function () {
	tt_home('pub');
	$days = TTOS_Site_Content::get('opening_times');
	$days['days']['monday'] = array_merge($days['days']['monday'], ['closed' => '0', 'open' => '11:15', 'close' => '21:45']);
	TTOS_Site_Content::update_section('opening_times', $days);
	TT_Store::flush();
	$page = TT_Renderer::page('home');
	$visit = substr($page, strpos($page, 'class="sec marketing-feature marketing-feature--arrival pub-arrival"'));
	$visit = strstr($visit, '</div></section>', true);
	check(str_contains($visit, 'id="pub-opening-hours"'), 'visit includes opening hours');
	check(str_contains($visit, '11:15–21:45'), 'visit uses the saved schedule');
	$footer = strstr($page, '<footer class="sfoot');
	check(str_contains($footer, 'openings/pub-light.webp'), 'footer uses the inverse pub wordmark');
	$GLOBALS['images'] = [321];
	eq(TT_Store::set('brand.logo', 321), true);
	$footer = strstr(TT_Renderer::page('home'), '<footer class="sfoot');
	check(!str_contains($footer, 'pub-light.webp'), 'a rebranded pub does not inherit the demo inverse mark');
	check(str_contains($footer, 'sfoot__name'), 'the footer brand remains present');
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
		$text = tt_unbranded_copy($html);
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

test('Homepage openings follow recipes, never inner pages', function () {
	foreach (['pub'=>'inn','parlour'=>'cinema','chicken'=>'grill-grid','curry'=>'split-photo','greek'=>'featured-dish','italian'=>'colour-split'] as $key => $layout) {
		tt_seed_menu($key);
		$html = tt_home($key);
		check(isset(tt_classes($html)['opening--'.$layout]), $key);
		check(in_array('opening-'.$layout, TT_Renderer::body_attrs('home')['class'], true), 'matched header');
		foreach (['about','contact','menu','woo'] as $view) {
			check(!in_array('has-opening', TT_Renderer::body_attrs($view)['class'], true), 'shared header');
		}
		check(file_exists(TT_LOOKS_DIR.'img/'.TT_Store::value('home.openingPhoto')), 'photo present');
		check(strpos($html, '0–0 min') === false, 'no invalid lead times');
	}
});
test('Opening choices survive draft, preview and publish without replacing shop content', function () {
	tt_editor_site('pub');
	$original = TT_Renderer::page('home');
	foreach (['home.openingPhoto'=>'','home.title'=>'From the test kitchen','home.feature.title'=>'Catering trays','show.home.feature'=>true,'home.heroStyle'=>'cinema'] as $path=>$value) {
		eq(tt_status(tt_api('field', compact('path','value'))), 200, $path);
	}
	eq(TT_Renderer::page('home'), $original);
	tt_preview(true);
	$html = TT_Renderer::page('home');
	foreach (['opening--cinema','photo-placeholder','From the test kitchen','Catering trays'] as $value) check(strpos($html,$value)!==false,$value);
	tt_preview(false);
	eq(tt_status(tt_api('publish')), 200);
	eq(TT_Store::value('home.heroStyle'), 'cinema');
	$menu = TT_Renderer::page('menu');
	check(is_wp_error(TT_Store::set('home.openingFilm','https://example.org/a.mp4')), 'reject external film');
	eq(TT_Store::set('home.heroStyle','inn'),true);
	eq(TT_Store::value('home.title'),'From the test kitchen');
	eq(TT_Renderer::page('menu'), $menu);
});
test('Cinema film is optional and bento tiles collapse without features', function () {
	check(strpos(tt_home('parlour'), '<video') !== false, 'cinema film');
	eq(TT_Store::set('home.openingFilm',''),true);
	check(strpos(TT_Renderer::page('home'),'<video')===false, 'still fallback');
	tt_home('chicken');
	eq(TT_Store::set('show.site.promo',false),true);
	eq(TT_Store::set('show.features.stamps',false),true);
	$html = TT_Renderer::page('home');
	check(strpos($html,'opening__tiles')===false, 'no blank tiles');
	check(str_contains($html, 'class="opening__copy">') && str_contains($html, 'class="opening__order"'), 'ordering remains available without a promotion');
});

test('Chicken bento keeps the dish options and shows loyalty in one place', function () {
	tt_seed_menu('chicken');
	tt_home('chicken');
	tt_module('stamp_cards', true);
	$GLOBALS['logged_in'] = true;
	$html = TT_Renderer::page('home', ['stamps' => 2]);
	$classes = tt_classes($html);
	check(isset($classes['grill-picks__label'], $classes['grill-picks__price']), 'independent name and price layout');
	eq(substr_count($html, 'data-pick='), 4, 'four dish options');
	$offer = strstr($html, '<section class="opening__offer">');
	check($offer !== false && str_contains(strstr($offer, '</section>', true), 'class="opening__order"'), 'order form is inside the offer');
	eq(substr_count($html, 'id="pcIn"'), 1, 'only one postcode form');
	check(strpos($html, 'grill-picks__switch') < strpos($html, 'opening__order'), 'dish switcher precedes the order form in reading order');
	check(isset($classes['opening__club'], $classes['opening__club-progress']), 'bento shows reward terms and progress');
	check(str_contains($html, 'order placed through your account is completed') && str_contains($html, 'enter the code at checkout'), 'the Club explains earning and redeeming');
	check(!isset($classes['fx-stamps']), 'standalone reward card is suppressed');
	eq(TT_Store::set('show.home.hero', false), true);
	$classes = tt_classes(TT_Renderer::page('home'));
	check(!isset($classes['opening__club']) && isset($classes['fx-stamps']), 'standalone reward card returns with the hero hidden');
	tt_module('stamp_cards', false);
	check(!isset(tt_classes(TT_Renderer::page('home'))['fx-stamps']), 'the module still controls visibility');
});

test('Preset marquees sit above feedback and saved positions take precedence', function () {
	foreach (['chicken', 'curry', 'pub', 'van'] as $key) {
		tt_test_reset();
		$html = tt_home($key);
		check(preg_match('/<section\b[^>]*class="[^"]*sec--order-poster-reviews[^"]*"[^>]*><div class="marquee">/', $html) === 1, $key);
		eq(substr_count($html, '<div class="marquee">'), 1, $key);
	}
	eq(TT_Store::set('home.marqueePosition', 'after-hero'), true);
	$html = TT_Renderer::page('home');
	check(!str_contains($html, 'sec--order-poster-reviews'), 'explicit placement is respected');
	eq(substr_count($html, '<div class="marquee">'), 1, 'standalone marquee remains available');
	$html = tt_home('parlour');
	check(!str_contains($html, 'sec--order-poster-reviews'), 'no empty feedback section');
	eq(substr_count($html, '<div class="marquee">'), 1, 'a preset without feedback keeps its marquee');
});

test('Coal & Cluck preview shows reviews in the bento and keeps one separate loyalty card', function () {
	tt_host('takeaway.inkfire.dev', 'takeaway.inkfire.dev');
	$GLOBALS['caps']['manage_options'] = true;
	$GLOBALS['logged_in'] = true;
	$_GET['tt_look'] = 'chicken';
	tt_module('stamp_cards', true);
	TT_Store::flush();
	TT_Menu_Source::flush();
	$html = TT_Renderer::page('home');
	check(str_contains($html, 'opening__club--reviews') && str_contains($html, 'Jordan B.'), 'the preview shows Chicken’s reviews');
	eq(substr_count($html, 'class="sec fx-stamps"'), 1, 'loyalty moves out of the hero');
	check(!str_contains($html, 'opening__club-progress'), 'loyalty progress does not repeat in the hero');
});

test('Crispy Wok shows configured hygiene proof without claiming unconfigured reviews', function () {
	tt_host('takeaway.inkfire.dev', 'takeaway.inkfire.dev');
	$GLOBALS['caps']['manage_options'] = true;
	$_GET['tt_look'] = 'crispy-wok';
	TT_Store::flush();
	TT_Menu_Source::flush();
	$html = TT_Renderer::page('home');
	check(str_contains($html, 'hrev--hygiene'), 'configured food hygiene replaces the missing rating');
	check(!str_contains($html, 'data-to="reviews"'), 'there is no action targeting missing reviews');
});

test('Private demos show their photo shelf or bespoke Korean favourites and keep the Curry transition scoped', function () {
	tt_host('takeaway.inkfire.dev', 'takeaway.inkfire.dev');
	$GLOBALS['caps']['manage_options'] = true;
	foreach (TT_Looks::all() as $key => $look) {
		$_GET['tt_look'] = $key;
		TT_Store::flush();
		TT_Menu_Source::flush();
		$html = TT_Renderer::page('home');
		if ($key === 'korean') {
			check(str_contains($html, 'site--bom-home'), 'Bom Kitchen uses the bespoke homepage');
			eq(substr_count($html, 'class="tcard bom-dish"'), 4, 'four signature dishes');
			check(str_contains($html, 'bom-chef__dish'), 'Kimbap stays with the chef feature');
			check(!str_contains($html, 'id="reels"'), 'signature photography takes the place of the repeated shelf');
			continue;
		}
		check(str_contains($html, 'id="reels"'), $key . ' has a photo shelf');
		eq(str_contains($html, 'opening--curry-demo-table'), $key === 'curry', $key);
		if ($key === 'curry') {
			eq(substr_count($html, 'data-plate='), 8, 'the Curry tabletop contains eight plates and sides');
		}
		if (empty($look['site']['home']['reels'])) {
			check(str_contains($html, 'reel--dish'), $key . ' uses its menu photos');
			check(!str_contains($html, 'reel__views'), $key . ' menu photos have no social metrics');
		}
	}
	$_GET['tt_look'] = 'pub';
	eq(TT_Store::set('show.home.reels', false), true);
	check(!str_contains(TT_Renderer::page('home'), 'id="reels"'), 'a saved visibility preference still wins');
	unset($_GET['tt_look']);
	tt_host('shop.example', 'shop.example');
	tt_seed_menu('pub');
	check(!str_contains(tt_home('pub'), 'reel--dish'), 'a merchant does not acquire demo photos');
	tt_seed_menu('curry');
	check(!str_contains(tt_home('curry'), 'opening--curry-demo-table'), 'the green section blend is confined to the demo');
});

test('Featured dish layouts keep Woo details when switching off photography', function () {
	tt_seed_menu('pub', 'Shop special');
	tt_home('pub');
	foreach (['price-list', 'photo-grid'] as $style) {
		eq(TT_Store::set('home.favouritesStyle', $style), true);
		$html = TT_Renderer::page('home');
		check(preg_match('/<section [^>]*class="sec sec--taster sec--favourites-' . $style . '".*?<\/section>/s', $html, $section), $style);
		check(strpos($section[0], 'Shop special') !== false, 'Woo name');
		check(strpos($section[0], 'data-action="item"') !== false, 'same product action');
		eq(strpos($section[0], '<img ') !== false, $style === 'photo-grid');
	}
});
test('Private featured photos have an asset and a source for every card', function () {
	$credits = json_decode(file_get_contents(TT_LOOKS_DIR.'img/openings/credits.json'), true);
	foreach (['pub','parlour','italian'] as $key) {
		$look = TT_Looks::get($key);
		$items = array_column($look['menu']['items'], null, 'id');
		foreach ($look['site']['home']['popular'] as $id) {
			$photo = $items[$id]['taster'] ?? '';
			check(is_file(TT_LOOKS_DIR.'img/'.$photo), $key.' '.$id);
			check(isset($credits['photos'][basename($photo, '.webp')]), $photo);
		}
	}
});

test('Blank opening picks follow Woo order and selected dishes retain their saved order', function () {
	tt_seed_menu('pub');
	tt_home('pub');
	eq(TT_Store::set('home.popular', []), true);
	$html = TT_Renderer::page('home');
	check(preg_match('/<section [^>]*class="sec sec--taster .*?<\/section>/s', $html, $match), 'fallback available');
	eq(substr_count($match[0], 'data-action="item"'), 4);
	eq(TT_Store::set('home.popular', ['toffee','pie']), true);
	$html = TT_Renderer::page('home');
	check(preg_match('/<section [^>]*class="sec sec--taster .*?<\/section>/s', $html, $match), 'owner selection');
	preg_match_all('/data-id="([^"]+)"/', $match[0], $ids);
	eq($ids[1], ['toffee','pie']);
});

test('Tabletop layouts use individual replaceable dishes with a single-photo fallback', function () {
	foreach (['pub'=>'table-', 'italian'=>'trattoria-'] as $key => $file) {
		delete_option(TT_Store::OPTION);
		$html = tt_home($key);
		eq(substr_count($html, 'data-plate="'), 9);
		for ($slot = 1; $slot <= 9; $slot++) {
			$asset = 'openings/'.$file.$slot.'.webp';
			check(is_file(TT_LOOKS_DIR.'img/'.$asset), $asset);
			check(strpos($html, $asset) !== false, 'photo path');
		}
		eq(TT_Store::set('home.plate3',''),true);
		eq(substr_count(TT_Renderer::page('home'), 'data-plate="'), 8);
		eq(TT_Store::set('home.tableStyle','single-photo'),true);
		$fallback = TT_Renderer::page('home');
		check(strpos($fallback, 'table-spread') === false && strpos($fallback,'opening__photo') !== false, 'photo fallback');
	}
});

test('Postcard and filtered menu travel between recipes', function () {
	tt_seed_menu('chippy');
	$html = tt_home('chippy');
	check(strpos($html, 'postcard__print') !== false && substr_count($html,'data-home-filter=') > 1, 'postcard and categories');
	tt_home('burger');
	eq(TT_Store::set('home.postcard.title','Salt & vinegar'),true);
	eq(TT_Store::set('show.home.postcard',true),true);
	check(strpos(TT_Renderer::page('home'),'Salt &amp; vinegar') !== false, 'editable and escaped');
});

test('Grill picks respect the switcher toggle', function () {
	tt_seed_menu('chicken');
	$html = tt_home('chicken');
	eq(substr_count($html, 'data-pick="'), 4);
	eq(TT_Store::set('show.home.rotator',false),true);
	check(strpos(TT_Renderer::page('home'),'grill-picks') === false, 'switcher hidden');
});
