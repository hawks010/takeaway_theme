<?php
/** @var TT_Renderer $h */
defined('ABSPATH') || exit;

$deals = $fargs[0] ?? TT_Features_Front::available_deals();
if (!$deals) return '';
$ordering = TT_Cart::enabled() && $h->can_add();
$parts = array('main' => 'dealMain', 'side' => 'dealSide', 'drink' => 'dealDrink');
$products = array();
ob_start();
?>
<dialog id="tt-meal" class="storefront-method storefront-customiser meal-builder" aria-labelledby="tt-meal-title" data-can-add="<?php echo $ordering ? '1' : '0'; ?>">
	<h2 id="tt-meal-title"><?php echo $h->U('customiseDeal'); ?></h2>
	<form method="dialog" class="order-dialog__close"><button type="submit" class="icon-btn" aria-label="<?php echo $h->a(__('Close', 'takeaway-theme')); ?>"><?php echo $h->icon('close'); ?></button></form>
	<form data-meal-builder>
		<div class="meal-builder__intro">
			<label class="fx-deal__pick" data-meal-picker hidden><span><?php echo $h->U('chooseMeal'); ?></span><select name="deal"></select></label>
			<p class="customiser__status" data-meal-kept hidden><?php echo $h->U('mealMainKept'); ?></p>
			<?php if (!$ordering) : ?><p class="customiser__status"><?php echo $h->U('closedCta'); ?></p><?php endif; ?>
		</div>
		<div data-meal-parts></div>
		<div class="customiser__footer">
			<p role="status" class="order-dialog__error" hidden></p>
			<div class="customiser__order">
				<label><?php echo $h->U('itemQuantity'); ?> <input type="number" name="quantity" min="1" step="1" value="1" required></label>
				<button type="submit" class="sbtn sbtn--accent" <?php disabled(!$ordering); ?>><?php echo $h->U('addDeal'); ?><span data-meal-price aria-live="polite"></span></button>
			</div>
		</div>
	</form>
</dialog>
<?php foreach ($deals as $deal) : ?>
	<template data-meal-deal="<?php echo $h->a($deal['id']); ?>" data-product="<?php echo (int) $deal['product_id']; ?>" data-title="<?php echo $h->a($deal['name']); ?>" data-price="<?php echo (int) round($deal['price'] * 100); ?>" data-upgrade="<?php echo TTOS_Features::meal_can_upgrade($deal) ? '1' : '0'; ?>">
		<?php foreach ($deal['choices'] as $part => $choices) : ?>
			<div class="meal-builder__part" data-meal-part="<?php echo $h->a($part); ?>">
				<label class="fx-deal__pick"><span><?php echo $h->U($parts[$part]); ?></span>
					<select name="<?php echo $h->a($part); ?>" required>
						<option value=""><?php echo $h->U('chooseOne'); ?></option>
						<?php foreach ($choices as $id => $title) : $products[$id] = true; ?>
							<option value="<?php echo (int) $id; ?>"><?php echo $h->e($title); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<div data-meal-options></div>
			</div>
		<?php endforeach; ?>
	</template>
<?php endforeach; ?>
<?php foreach (array_keys($products) as $id) : $groups = TTOS_WooCommerce::get_option_groups($id); ?>
	<template data-meal-product="<?php echo (int) $id; ?>">
		<?php
		echo TTOS_WooCommerce::product_allergen_markup(TTOS_WooCommerce::product_allergen_details($id), (bool) $groups); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		TTOS_WooCommerce::render_option_groups($groups);
		?>
		<label class="ttos-item-note"><?php echo $h->U('kitchenNote'); ?> <textarea name="note" rows="2" maxlength="500"></textarea></label>
	</template>
<?php endforeach; ?>
<?php return ob_get_clean();
