<?php
/**
 * Basket and ordering state for the storefront. Takeaway OS decides whether the shop is open; the
 * server already blocks add-to-cart when it is not (TTOS_Operations::validate_add_to_cart_window,
 * TTOS_Production::block_add_to_cart_if_paused). This class only reflects that in the UI and hands
 * storefront.js what it needs to use the WooCommerce Store API.
 *
 * @package TakeawayTheme
 */

defined('ABSPATH') || exit;

final class TT_Cart {
	/** Strings storefront.js writes into the page. */
	const UI = array('itemsCount', 'itemCount', 'addedToBag', 'addFailed', 'checkout', 'subtotal', 'total', 'removeItem', 'oneMore', 'oneFewer', 'contactSent', 'contactFailed', 'fillRequired', 'copied', 'bagEmpty', 'bagEmptyText', 'openBag', 'openBagOne', 'fulfilmentFailed', 'invalidPostcode', 'customiserMinimum', 'customiserMaximum', 'previewCheckout');

	public static function init(): void {
		add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'), 21);
	}

	/** open | preorder | closed. Without Takeaway OS the shop counts as open. */
	public static function state(): array {
		$mode = 'open';
		if (TT_Routes::native_core() && !TT_Store::reviewing_recipe()) {
			$mode = TT_Routes::public_shell() ? 'browse' : TT_Core_Menu::ordering_mode();
			return array('mode' => $mode, 'open' => $mode === 'open', 'preorder' => $mode === 'preorder', 'signin' => false);
		}
		$preorders = false;
		if (class_exists('TTOS_Operations')) {
			$s = (array) TTOS_Operations::ordering_state('');
			$mode = !empty($s['open']) ? 'open' : (!empty($s['preorder_required']) ? 'preorder' : 'closed');
			$preorders = !empty($s['preorder_enabled']);
		}
		// A holiday closing date stops today's orders; pre-orders stay open only where the shop takes them.
		if ($mode === 'open' && class_exists('TT_Renderer') && TT_Renderer::holiday_today()) {
			$mode = $preorders ? 'preorder' : 'closed';
		}
		// Pre-orders are for signed-in customers. Everyone can still browse the menu.
		$signin = $mode === 'preorder' && !is_user_logged_in();
		return array('mode' => $mode, 'open' => $mode === 'open', 'preorder' => $mode === 'preorder', 'signin' => $signin);
	}

	public static function enabled(): bool {
		return TT_Store::reviewing_recipe() || (!TT_Routes::native_core() && (!class_exists('TTOS_Feature_Registry') || TTOS_Feature_Registry::enabled('online_ordering')));
	}

	/** window.TT_STORE. */
	public static function config(): array {
		$s = self::state();
		$native = TT_Routes::native_core();
		$native_menu = home_url('/menu/#native-order');
		$fulfilment = !$native && class_exists('TTOS_Operations') && method_exists('TTOS_Operations', 'available_fulfilment_methods') ? array(
			'url' => home_url('/'),
			'nonce' => wp_create_nonce('ttos_select_fulfilment'),
			'method' => TTOS_Operations::current_checkout_method(),
			'confirmed' => TTOS_Operations::confirmed_fulfilment(),
			'allowed' => TTOS_Operations::available_fulfilment_methods(),
		) : null;
		return array(
			// Sample dishes go in a pretend basket; the checkout keeps showing the real one.
			'preview'     => TT_Store::reviewing_recipe() && TT_Routes::view() !== 'checkout' ? (string) TT_Store::look()['key'] : '',
			'fulfilment'  => $fulfilment,
			'coreBranch'  => TT_Routes::native_core() ? TOS_CORE_THEME_BRANCH : 0,
			'coreDelivery'=> $native && !TT_Store::reviewing_recipe() && TT_Core_Menu::delivery_enabled(),
			'coreMenu'    => TT_Routes::native_core() && !TT_Store::reviewing_recipe() ? home_url('/menu/') : '',
			'api'         => TT_Routes::native_core() ? '' : rest_url('wc/store/v1/'),
			'nonce'       => $native ? '' : wp_create_nonce('wc_store_api'),
			'cartUrl'     => $native ? $native_menu : (function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/')),
			'checkoutUrl' => $native ? $native_menu : (function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : home_url('/checkout/')),
			'contact'     => admin_url('admin-ajax.php'),
			'state'       => array('open' => $s['open'], 'preorder' => $s['preorder'], 'signin' => $s['signin']),
			'items'       => array_column(TT_Menu_Source::items(), 'pid', 'id'),
			'variableProducts' => array_filter(array_column(TT_Menu_Source::items(), 'product_url', 'id')),
			'ui'          => array_combine(self::UI, array_map(array('TT_Store', 'ui'), self::UI)),
		);
	}

	public static function enqueue(): void {
		if (!class_exists('TT_Routes') || TT_Routes::view() === '' || !TT_Store::look()) {
			return;
		}
		$assets = trailingslashit(get_template_directory_uri()) . 'assets/';
		if (TT_Routes::native_core() && !TT_Store::reviewing_recipe()) {
			wp_enqueue_script('tt-core-dish', $assets . 'js/native-core.js', array(), (string) filemtime(get_template_directory() . '/assets/js/native-core.js'), true);
		}
		if (TT_Routes::native_core() && !TT_Store::reviewing_recipe()) {
			wp_enqueue_script('tt-storefront', $assets . 'js/storefront.js', array('tt-core-dish'), (string) filemtime(get_template_directory() . '/assets/js/storefront.js'), array('in_footer' => true, 'strategy' => 'defer'));
			wp_add_inline_script('tt-storefront', 'window.TT_STORE=' . wp_json_encode(self::config(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';', 'before');
			return;
		}
		wp_enqueue_style('tt-storefront-basket', $assets . 'css/storefront-basket.css', array('tt-storefront'), (string) filemtime(get_template_directory() . '/assets/css/storefront-basket.css'));
		wp_enqueue_script('tt-storefront-basket', $assets . 'js/storefront-basket.js', array('wp-element'), (string) filemtime(get_template_directory() . '/assets/js/storefront-basket.js'), array('in_footer' => true, 'strategy' => 'defer'));
		wp_enqueue_script('tt-storefront', $assets . 'js/storefront.js', array('tt-storefront-basket'), (string) filemtime(get_template_directory() . '/assets/js/storefront.js'), array('in_footer' => true, 'strategy' => 'defer'));
		wp_add_inline_script('tt-storefront-basket', 'window.TT_ORDER_UI=' . wp_json_encode(array(
			'coupon' => __('Have a discount code?', 'takeaway-theme'),
			'code' => __('Discount code', 'takeaway-theme'),
			'apply' => __('Apply', 'takeaway-theme'),
			'remove' => __('Remove', 'takeaway-theme'),
			'couponFailed' => __('The code could not be updated.', 'takeaway-theme'),
			'delivery' => __('Delivery', 'takeaway-theme'),
			'tax' => __('Tax', 'takeaway-theme'),
			'discount' => __('Discounts', 'takeaway-theme'),
			'adding' => __('Adding…', 'takeaway-theme'),
			'added' => __('Added', 'takeaway-theme'),
			'allergens' => __('Allergen information', 'takeaway-os'),
		)) . ';', 'before');
		wp_add_inline_script('tt-storefront', 'window.TT_STORE=' . wp_json_encode(self::config()) . ';', 'before');
	}
}
