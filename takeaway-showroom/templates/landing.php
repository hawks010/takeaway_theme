<?php
/**
 * Showroom landing page: the Inkfire takeaway sales page (static design in sales/), with the
 * "Pick this look" enquiry form posting to the showroom lead endpoint.
 *
 * @package TakeawayShowroom
 */

defined('ABSPATH') || exit;

$tsr_release = 'releases/20261208/';
$tsr_dir     = TSR_DIR . 'sales/' . $tsr_release;
$tsr_base    = TSR_URL . 'sales/';
$tsr_release_url = $tsr_base . $tsr_release;
$tsr_logo = wp_get_attachment_image_url((int) get_option('tsr_showroom_logo_id'), 'full') ?: TSR_URL . 'demo/brand-logos-20261208/theme.webp';
$tsr_html = file_get_contents($tsr_dir . 'index.html');
if (!is_string($tsr_html)) {
	status_header(500);
	exit;
}
$tsr_v = (string) max((int) @filemtime($tsr_dir . 'styles.css'), (int) @filemtime($tsr_dir . 'app.js'), (int) @filemtime($tsr_dir . 'index.html'));

// Relative asset paths load from the plugin folder; the page itself is the site's home page.
$tsr_html = preg_replace(
	'#\b(src|href|poster)="((?:img|shots|media|assets)/[^"]*)"#',
	'$1="' . esc_url($tsr_base) . '$2"',
	$tsr_html
);
$tsr_html = preg_replace('#href="styles\.css(?:\?[^"]*)?"#', 'href="' . esc_url($tsr_release_url . 'styles.css?v=' . $tsr_v) . '"', $tsr_html);
$tsr_html = preg_replace('#src="app\.js(?:\?[^"]*)?"#', 'src="' . esc_url($tsr_release_url . 'app.js?v=' . $tsr_v) . '"', $tsr_html);
// The page uses native loading="lazy"; keep LiteSpeed's JS lazy-loader (and its placeholder swap) off these images.
$tsr_html = str_replace('<img ', '<img data-no-lazy="1" ', $tsr_html);

// Enquiry form: the spam token and the REST endpoint.
$tsr_html = str_replace(
	array('__TSR_TOKEN__', '__TSR_ENDPOINT__', '__TSR_RELEASE_URL__', '__TSR_LOGO_URL__'),
	array(esc_attr(TSR_Leads::form_token()), esc_url(rest_url(TSR_Leads::NS . TSR_Leads::ENQUIRY_ROUTE)), esc_url($tsr_release_url), esc_url($tsr_logo)),
	$tsr_html
);

// Scripts need the plugin URL for images they build.
$tsr_boot = '<script>window.TSR_SALES_BASE=' . wp_json_encode($tsr_base) . ';</script>';
$tsr_html = preg_replace('#(<script src="[^"]*app\.js)#', $tsr_boot . "\n" . '$1', $tsr_html, 1);

// WordPress head and footer (SEO tags, admin bar). WordPress prints the <title>, so drop the static one.
ob_start();
wp_head();
$tsr_head = (string) ob_get_clean();
require_once TSR_DIR . 'includes/class-share.php';
$tsr_head = TSR_Share::landing(home_url('/')) . "\n" . $tsr_head;
ob_start();
wp_footer();
$tsr_foot = (string) ob_get_clean();
if (preg_match('#<meta name="description"#i', $tsr_head)) {
	$tsr_html = preg_replace('#\s*<meta name="description"[^>]*>#', '', $tsr_html, 1);
}
$tsr_html = preg_replace('#\s*<title>.*?</title>#s', '', $tsr_html, 1);
$tsr_widths = '<link rel="stylesheet" href="' . esc_url(TSR_URL . 'demo/layout-widths.css?v=' . filemtime(TSR_DIR . 'demo/layout-widths.css')) . '">';
$tsr_html = str_replace('</head>', $tsr_widths . "\n" . $tsr_head . "\n</head>", $tsr_html);
$tsr_looks_script = '<script src="' . esc_url($tsr_base . 'look-link.js?v=' . filemtime(TSR_DIR . 'sales/look-link.js')) . '" defer></script>';
$tsr_html = str_replace('</body>', $tsr_looks_script . "\n" . $tsr_foot . "\n</body>", $tsr_html);

echo $tsr_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static page markup shipped with the plugin; dynamic values escaped above.
