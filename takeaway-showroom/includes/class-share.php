<?php
/** Shared by WordPress and the static showroom exporter. */
final class TSR_Share {
	const RELEASE = 'share-20261217';

	private static function esc(string $s): string {
		return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}

	private static function tags(string $root, string $key, string $site, string $title, string $description): string {
		$root = rtrim($root, '/');
		$url = $root . ($key === 'inkfire' ? '/' : '/demo/' . rawurlencode($key) . '/');
		$file = $root . '/demo-assets/' . self::RELEASE . '/' . rawurlencode($key);
		$alt = $key === 'inkfire' ? 'Takeaway websites by Inkfire featuring The Crispy Wok and Bom Kitchen' : $site . ' demo website';
		$tags = array(
			'og:type' => 'website', 'og:locale' => 'en_GB', 'og:site_name' => $site,
			'og:url' => $url, 'og:title' => $title, 'og:description' => $description,
			'og:image' => $file . '.jpg', 'og:image:type' => 'image/jpeg',
			'og:image:width' => '1200', 'og:image:height' => '630', 'og:image:alt' => $alt,
			'twitter:card' => 'summary_large_image', 'twitter:title' => $title,
			'twitter:description' => $description, 'twitter:image' => $file . '.jpg', 'twitter:image:alt' => $alt,
		);
		$lines = array('<link rel="canonical" href="' . self::esc($url) . '">');
		foreach ($tags as $name => $value) {
			$attr = strpos($name, 'og:') === 0 ? 'property' : 'name';
			$lines[] = '<meta ' . $attr . '="' . $name . '" content="' . self::esc($value) . '">';
		}
		$icon = self::esc($file . '.png');
		$lines[] = '<link rel="icon" id="shopIcon" type="image/png" sizes="180x180" href="' . $icon . '">';
		$lines[] = '<link rel="apple-touch-icon" sizes="180x180" href="' . $icon . '">';
		return implode("\n", $lines);
	}

	public static function landing(string $root): string {
		return self::tags($root, 'inkfire', 'Inkfire', 'Takeaway websites with online ordering | Inkfire',
			'Explore the designs, try ordering as a customer and see how to manage your menu and orders in Takeaway OS.');
	}

	public static function demo(string $html, array $preset, string $root): string {
		$key = $preset['key'];
		$name = $preset['name'];
		$labels = array('crispy-wok' => 'Chinese takeaway', 'hot-fold' => 'Chinese dumpling bar', 'neon' => 'Fried chicken', 'bubble' => 'Bubble tea');
		$label = $labels[$key] ?? $preset['label'];
		$title = $name . ' | ' . $label . ' in ' . $preset['town'] . ' · Inkfire demo';
		$description = $preset['title'] . ' Explore the menu at ' . $name . ' and try ordering online in this interactive demo by Inkfire.';
		$head = '<title>' . self::esc($title) . '</title>' . "\n"
			. '<meta name="description" content="' . self::esc($description) . '">' . "\n"
			. '<meta name="robots" content="noindex, follow">' . "\n"
			. '<meta name="theme-color" content="' . self::esc($preset['brand']) . '">' . "\n"
			. self::tags($root, $key, $name, $title, $description);
		$html = str_replace('<body data-preset="burger">', '<body data-preset="' . self::esc($key) . '">', $html);
		$fallback = '<div class="seo-fallback"><h1>' . self::esc($name) . '</h1><p>' . self::esc($description) . '</p></div>';
		// Replace only the prototype metadata block. Keep release styles and boot scripts intact.
		$html = preg_replace_callback('~<title>.*?(?:<script type="application/ld\+json" id="ld">.*?</script>|<link rel="apple-touch-icon"[^>]*>)~s',
			static function () use ($head) { return $head; }, $html, 1);
		$html = preg_replace_callback('~<div class="seo-fallback">.*?</div>~s', static function () use ($fallback) { return $fallback; }, $html, 1);
		// Refresh the per-layout JS cached by visitors when the metadata contract changes.
		return preg_replace('~(/demo-assets/(?:releases/[a-z0-9-]+/)?[a-z0-9-]*site[0-9-]*\.js)(?:\?v=[^"]*)?(")~', '$1?v=' . self::RELEASE . '$2', $html);
	}
}
