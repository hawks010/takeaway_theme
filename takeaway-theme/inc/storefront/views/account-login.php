<?php
/**
 * Signed-out account page around the configured WooCommerce account content.
 *
 * @var TT_Renderer $h
 */

defined('ABSPATH') || exit;

$photo = '';
if (class_exists('TTOS_Settings')) {
	$branding = (array) TTOS_Settings::get('branding');
	$photo = $h->src((int) ($branding['hero_image_id'] ?? 0));
}
if ($photo === '' && class_exists('TTOS_Site_Content')) {
	$home = (array) TTOS_Site_Content::get('homepage');
	$photo = $h->src((int) (($home['hero_bg_image_id'] ?? 0) ?: ($home['hero_image_id'] ?? 0)));
}
if ($photo === '') {
	$photo = $h->src($h->get('home.heroBg')) ?: $h->src($h->get('home.aboutImg'));
}
$hours = $h->hours();
$today = $h->today_hours();
$socials = $h->socials();
$content = (string) ($h->args['content'] ?? '');
$reset = is_wc_endpoint_url('lost-password');

ob_start();
?>
<section class="account-entry">
	<div class="account-entry__login">
		<div class="account-entry__inner">
			<?php if (!preg_match('/<h1\b/i', $content)) : ?>
				<h1><?php
				if ($reset) {
					esc_html_e('Reset your password', 'takeaway-theme');
				} else {
					/* translators: %s is the restaurant name. */
					echo esc_html(sprintf(__('Sign in to %s', 'takeaway-theme'), (string) $h->brand['name']));
				}
				?></h1>
			<?php endif; ?>
			<?php if (!$reset) : ?>
				<p class="account-entry__intro"><?php esc_html_e('Track orders and reorder your favourites.', 'takeaway-theme'); ?></p>
                <?php if (strpos($content, 'id="reg_email"') !== false) : ?>
                    <a class="account-entry__menu" href="#reg_email"><?php esc_html_e('New here? Create an account', 'takeaway-theme'); ?></a>
                <?php endif; ?>
			<?php endif; ?>
			<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress has rendered the WooCommerce account page and its notices. ?>
			<a class="account-entry__menu" href="<?php echo esc_url($h->url('menu')); ?>"><?php esc_html_e('Browse the menu', 'takeaway-theme'); ?></a>
		</div>
	</div>
	<div class="account-entry__shop">
		<?php if ($photo !== '') : ?>
			<img src="<?php echo esc_url($photo); ?>" alt="" fetchpriority="high" decoding="async">
		<?php endif; ?>
		<?php if ($hours || $socials !== '') : ?>
			<div class="account-entry__details">
				<?php if ($hours) : ?>
					<details class="account-entry__hours">
						<summary>
							<strong><?php esc_html_e('Opening hours', 'takeaway-theme'); ?></strong>
							<?php if ($today[0] !== '') : ?>
								<span><?php esc_html_e('Today', 'takeaway-theme'); ?> · <?php echo esc_html($h->hours_text($today)); ?></span>
							<?php endif; ?>
						</summary>
						<dl>
							<?php foreach ($hours as $row) : ?>
								<div><dt><?php echo esc_html($row[0] ?? ''); ?></dt><dd><?php echo esc_html($h->hours_text($row)); ?></dd></div>
							<?php endforeach; ?>
						</dl>
					</details>
				<?php endif; ?>
				<?php if ($socials !== '') : ?>
					<nav class="account-entry__social" aria-label="<?php esc_attr_e('Find us on social media', 'takeaway-theme'); ?>"><?php echo $socials; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the shared storefront social links renderer. ?></nav>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
return $h->wrap(ob_get_clean(), 'site--sub site--woo');
