<?php
/** @var TT_Renderer $h */

defined('ABSPATH') || exit;

$preview = TT_Store::reviewing_recipe();
if (!$preview && !class_exists('TTOS_WooCommerce')) {
	return '';
}

$ordering = TT_Cart::enabled() && $h->can_add();
$deals = $preview ? array() : TT_Features_Front::available_deals();
ob_start();
?>
<?php if (!$preview && in_array($h->view, array('menu', 'menu-landing'), true) && TT_Cart::enabled()) :
	$sign_in = !is_user_logged_in() && get_option('woocommerce_enable_guest_checkout') === 'no';
	?>
<dialog id="tt-order-entry" class="storefront-method order-entry" aria-labelledby="tt-order-entry-title" data-needs-account="<?php echo $sign_in ? '1' : '0'; ?>" data-can-order="<?php echo $ordering ? '1' : '0'; ?>">
	<h2 id="tt-order-entry-title"><?php echo $h->U($ordering ? 'orderEntryTitle' : 'closedCta'); ?></h2>
	<form method="dialog" class="order-dialog__close"><button type="submit" class="icon-btn" aria-label="<?php echo $h->a(__('Close', 'takeaway-theme')); ?>"><?php echo $h->icon('close'); ?></button></form>
	<?php if ($ordering) : ?>
		<?php if ($sign_in) : ?><p><?php echo $h->U('orderEntrySignIn'); ?></p><?php endif; ?>
		<?php echo $h->part('pc_block', false, 'entry-postcode', false, 'order-entry'); ?>
		<a class="order-entry__browse" href="<?php echo esc_url($h->url('browse')); ?>"><?php echo $h->U('justBrowse') . $h->arrow(); ?></a>
	<?php else : ?>
		<p><?php echo $h->U('orderEntryBrowseOnly'); ?></p>
		<p><?php echo $h->e($h->status_text()); ?></p>
		<a class="sbtn sbtn--accent" href="<?php echo esc_url($h->url('browse')); ?>"><?php echo $h->U('justBrowse') . $h->arrow(); ?></a>
	<?php endif; ?>
</dialog>
<?php endif; ?>
<?php if ($ordering) : ?>
<dialog id="tt-method" class="storefront-method" aria-labelledby="tt-method-title">
	<h2 id="tt-method-title"><?php echo $h->U('orderMethod'); ?></h2>
	<form method="dialog" class="order-dialog__close"><button type="submit" class="icon-btn" aria-label="<?php echo $h->a(__('Close', 'takeaway-theme')); ?>"><?php echo $h->icon('close'); ?></button></form>
	<?php echo $h->part('pc_block', false, 'method-postcode'); ?>
</dialog>
<?php endif; ?>
<dialog id="tt-configure" class="storefront-method storefront-customiser" aria-labelledby="tt-configure-title">
	<h2 id="tt-configure-title"><?php echo $h->U('customiseDeal'); ?></h2>
	<form method="dialog" class="order-dialog__close"><button type="submit" class="icon-btn" aria-label="<?php echo $h->a(__('Close', 'takeaway-theme')); ?>"><?php echo $h->icon('close'); ?></button></form>
	<form data-configure>
		<div data-configure-options></div>
		<label class="ttos-item-note"><?php echo $h->U('kitchenNote'); ?> <textarea name="note" rows="2" maxlength="500"></textarea></label>
		<div class="customiser__footer">
			<p role="status" class="order-dialog__error" hidden></p>
			<div class="customiser__order">
				<label><?php echo $h->U('itemQuantity'); ?> <input type="number" name="quantity" min="1" step="1" value="1" required></label>
				<button type="submit" class="sbtn sbtn--accent"><?php echo $h->U('addConfigured'); ?><span data-configure-price aria-live="polite"></span></button>
			</div>
		</div>
	</form>
</dialog>
<?php foreach (TT_Menu_Source::items() as $item) :
	if (!TT_Menu_Source::orderable($item) || !empty($item['product_url'])) continue;
	$groups = TT_Menu_Source::option_groups($item);
	$can_add = ($ordering || $preview) && !$item['sold'];
	$meal = false;
	foreach ($deals as $deal) {
		if (TTOS_Features::meal_can_upgrade($deal) && isset($deal['choices']['main'][$item['pid']])) {
			$meal = true;
			break;
		}
	}
	?>
	<template data-item-options="<?php echo $h->a($preview ? $item['id'] : (string) (int) $item['pid']); ?>" data-title="<?php echo $h->a($item['name']); ?>" data-price="<?php echo (int) $item['price']; ?>" data-can-add="<?php echo $can_add ? '1' : '0'; ?>">
		<div class="customiser__intro">
			<div class="customiser__photo"><?php echo $h->img($item['img']) ?: $h->photo_placeholder(); ?></div>
			<div><strong><?php echo $h->money($item['price']); ?></strong>
			<?php if ($item['desc'] !== '') : ?><p><?php echo $h->e($item['desc']); ?></p><?php endif; ?></div>
		</div>
		<?php if (!$can_add) : ?><p class="customiser__status"><?php echo $h->U($item['sold'] ? 'soldOutToday' : 'closedCta'); ?></p><?php endif; ?>
		<?php
		if ($preview) {
			echo $item['allergens'] ? '<div class="ttos-product-allergens"><strong>' . $h->U('itemAllergens') . '</strong> ' . $h->e($h->ux('containsList', array('list' => strtolower(implode(', ', $item['allergens']))))) . '</div>' : '';
		} else echo TTOS_WooCommerce::product_allergen_markup(TTOS_WooCommerce::product_allergen_details($item['pid']), (bool) $groups); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        if ($preview) {
            // Sample options are rendered directly from the preset, without a commerce plugin.
            foreach ($groups as $index => $group) {
                $type = $group['type'] === 'single' ? 'radio' : 'checkbox';
                $field = 'ttos_options[' . $index . ']' . ($type === 'checkbox' ? '[]' : '');
                ?>
                <fieldset class="ttos-config-fieldset" data-min="<?php echo (int) $group['min']; ?>" data-max="<?php echo (int) $group['max']; ?>">
                    <legend><?php echo esc_html($group['name']); ?><?php echo $group['required'] ? ' *' : ''; ?></legend>
                    <?php foreach ($group['options'] as $option) : ?>
                        <label class="ttos-config-option"><input type="<?php echo esc_attr($type); ?>" name="<?php echo esc_attr($field); ?>" value="<?php echo esc_attr($option['label']); ?>" data-price="<?php echo esc_attr((string) $option['price']); ?>"> <span><?php echo esc_html($option['label']); ?><?php if ($option['price']) echo ' +' . $h->money((int) round($option['price'] * 100)); ?></span></label>
                    <?php endforeach; ?>
                </fieldset>
                <?php
            }
        } else TTOS_WooCommerce::render_option_groups($groups);
		?>
		<?php if ($meal) : ?><button type="button" class="customiser__meal" data-meal-upgrade aria-haspopup="dialog"><?php echo $h->U('makeItAMeal') . $h->arrow(); ?></button><?php endif; ?>
	</template>
<?php endforeach;
return ob_get_clean() . ($preview ? '' : $h->feature('meal_deals', 'meal-builder', $deals));
