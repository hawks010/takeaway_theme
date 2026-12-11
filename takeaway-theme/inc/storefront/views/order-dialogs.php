<?php
/** @var TT_Renderer $h */

defined('ABSPATH') || exit;

if (!$h->can_add() || !class_exists('TTOS_WooCommerce')) {
	return '';
}

ob_start();
?>
<dialog id="tt-method" class="storefront-method" aria-labelledby="tt-method-title">
	<h2 id="tt-method-title"><?php echo $h->U('orderMethod'); ?></h2>
	<form method="dialog" class="order-dialog__close"><button type="submit" class="icon-btn" aria-label="<?php echo $h->a(__('Close', 'takeaway-theme')); ?>"><?php echo $h->icon('close'); ?></button></form>
	<?php echo $h->part('pc_block', false, 'method-postcode'); ?>
</dialog>
<dialog id="tt-configure" class="storefront-method" aria-labelledby="tt-configure-title">
	<h2 id="tt-configure-title"></h2>
	<form method="dialog" class="order-dialog__close"><button type="submit" class="icon-btn" aria-label="<?php echo $h->a(__('Close', 'takeaway-theme')); ?>"><?php echo $h->icon('close'); ?></button></form>
	<form data-configure>
		<div data-configure-options></div>
		<label class="ttos-item-note"><?php echo $h->U('kitchenNote'); ?> <textarea name="note" rows="2" maxlength="500"></textarea></label>
		<label><?php echo $h->U('itemQuantity'); ?> <input type="number" name="quantity" min="1" step="1" value="1" required></label>
		<p role="status" class="order-dialog__error" hidden></p>
		<button type="submit" class="sbtn sbtn--accent"><?php echo $h->U('addConfigured'); ?></button>
	</form>
</dialog>
<?php foreach (TT_Menu_Source::items() as $item) :
	$groups = $item['product_url'] === '' ? TTOS_WooCommerce::get_option_groups($item['pid']) : array();
	if (!$groups || $item['sold']) continue;
	?>
	<template data-item-options="<?php echo (int) $item['pid']; ?>" data-title="<?php echo $h->a($item['name']); ?>">
		<?php
		echo TTOS_WooCommerce::product_allergen_markup(TTOS_WooCommerce::product_allergen_details($item['pid']), true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		TTOS_WooCommerce::render_option_groups($groups);
		?>
	</template>
<?php endforeach;
return ob_get_clean();
