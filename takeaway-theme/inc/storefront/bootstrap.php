<?php
/**
 * Storefront looks: the approved prototype looks rebuilt on real WooCommerce and Takeaway OS data.
 * Nothing changes on the front end until a look is applied (option ttos_storefront.look).
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/class-brand-roles.php';
require_once __DIR__ . '/class-looks.php';
require_once __DIR__ . '/class-layouts.php';
require_once __DIR__ . '/class-schema.php';
require_once __DIR__ . '/class-store.php';
require_once __DIR__ . '/class-menu-source.php';
require_once __DIR__ . '/class-renderer.php';
require_once __DIR__ . '/class-native-support.php';
require_once __DIR__ . '/class-routes.php';
require_once __DIR__ . '/class-cart.php';
require_once __DIR__ . '/class-core-menu.php';
require_once __DIR__ . '/class-features-front.php';
require_once __DIR__ . '/class-site-guard.php';
require_once __DIR__ . '/class-cli.php';
require_once __DIR__ . '/class-admin.php';
require_once __DIR__ . '/class-provisioning.php';
require_once __DIR__ . '/class-set-wizard.php';
require_once __DIR__ . '/class-editor-api.php';
require_once __DIR__ . '/class-core-content.php';
require_once __DIR__ . '/class-preview-bar.php';

add_filter('ttos_content_external_sections', array('TT_Store', 'external_section'));
add_action('ttos_setup_branding_saved', array('TT_Store', 'apply_setup_branding'), 10, 2);
TT_Storefront_Admin::init();
TT_Preview_Bar::init();
TT_Provisioning::init();
TT_Set_Wizard::init();
TT_Routes::init();
TT_Editor_API::init();
TT_Core_Content::init();
TT_Cart::init();
TT_Features_Front::init();
