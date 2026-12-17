<?php
/**
 * Plugin Name:       Takeaway OS
 * Plugin URI:        https://inkfire.co.uk
 * Description:       A clean takeaway management overlay for WordPress and WooCommerce: launch wizard, menu builder, order cockpit, CRM, modules and restaurant settings.
 * Version:           1.3.13-rc.5
 * Author:            Inkfire
 * Author URI:        https://inkfire.co.uk
 * Text Domain:       takeaway-os
 * Requires at least: 7.1
 * Requires PHP:      8.2
 * Requires Plugins:  woocommerce
 * WC requires at least: 11.3
 */

defined('ABSPATH') || exit;

define('TTOS_VERSION', '1.3.13-rc.5');
define('TTOS_FILE', __FILE__);
define('TTOS_DIR', plugin_dir_path(__FILE__));
define('TTOS_URL', plugin_dir_url(__FILE__));
define('TTOS_BASENAME', plugin_basename(__FILE__));

require_once TTOS_DIR . 'includes/class-platform.php';
if (version_compare(PHP_VERSION, TTOS_Platform::MIN_PHP, '<')) {
    add_action('admin_notices', static function () {
        TTOS_Platform::admin_notice(array('php' => sprintf('Takeaway OS needs PHP %s or newer. This server runs PHP %s.', TTOS_Platform::MIN_PHP, PHP_VERSION)));
    });
    return;
}

$ttos_files = array(
    'includes/class-settings.php',
    'includes/class-feature-registry.php',
    'includes/class-packages.php',
    'includes/class-admin-shell.php',
    'includes/class-site-content.php',
    'includes/class-public-ui.php',
    'includes/class-page-manager.php',
    'includes/class-activator.php',
    'includes/class-plugin-checker.php',
    'includes/class-setup-health.php',
    'includes/class-mail-log.php',
    'includes/class-emails.php',
    'includes/class-onboarding.php',
    'includes/class-woocommerce.php',
    'includes/class-order-experience.php',
    'includes/class-vat.php',
    'includes/class-reorder.php',
    'includes/class-analytics.php',
    'includes/class-features.php',
    'includes/class-operations.php',
    'includes/class-hardening.php',
    'includes/class-oauth-connectors.php',
    'includes/class-intake-rest.php',
    'includes/class-atomic-option.php',
    'includes/class-customer-profiles.php',
    'includes/class-customer-privacy.php',
    'includes/class-customer-account.php',
    'includes/class-customer-referrals.php',
    'includes/class-legacy-customer-privacy.php',
    'includes/class-production.php',
    'includes/class-client-intake.php',
    'includes/class-admin.php',
    'includes/class-shortcodes.php',
    // Phase completions: import engine, retention REST, accounting bridge, dashboard REST, schema
    'includes/class-import.php',
    'includes/class-retention.php',
    'includes/class-accounting.php',
    'includes/class-dashboard-rest.php',
    'includes/class-lock.php',
    'includes/class-manager-today.php',
    'includes/class-manager-orders.php',
    'includes/class-content-drafts.php',
    'includes/class-manager-preview.php',
    'includes/class-manager-menu.php',
    'includes/class-manager-launch.php',
    'includes/class-growth-drafts.php',
    'includes/class-drivers.php',
    'includes/class-delivery-eta.php',
    'includes/class-schema.php',
);

foreach ($ttos_files as $ttos_file) {
    require_once TTOS_DIR . $ttos_file;
}

register_activation_hook(TTOS_FILE, array('TTOS_Activator', 'activate'));
register_deactivation_hook(TTOS_FILE, array('TTOS_Activator', 'deactivate'));

add_action('before_woocommerce_init', function () {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', TTOS_FILE, true);
    }
});

add_action('plugins_loaded', function () {
    $ttos_platform_failures = TTOS_Platform::current_failures();
    if ($ttos_platform_failures) {
        add_action('admin_notices', static function () use ($ttos_platform_failures) {
            TTOS_Platform::admin_notice($ttos_platform_failures);
        });
        return;
    }
    TTOS_Activator::maybe_upgrade();
    TTOS_Settings::hooks();
    TTOS_Feature_Registry::hooks();
    TTOS_Site_Content::hooks();
    TTOS_Public_UI::hooks();
    TTOS_Plugin_Checker::hooks();
    TTOS_Setup_Health::hooks();
    TTOS_Emails::hooks();
    TTOS_WooCommerce::hooks();
    TTOS_Order_Experience::hooks();
    TTOS_Vat::hooks();
    TTOS_Reorder::hooks();
    TTOS_Analytics::hooks();
    TTOS_Features::hooks();
    TTOS_Operations::hooks();
    TTOS_Hardening::hooks();
    TTOS_Intake_REST::hooks();
    TTOS_Production::hooks();
    TTOS_Client_Intake::hooks();
    TTOS_Admin::hooks();
    TTOS_Shortcodes::hooks();
    // New: import, retention, accounting, dashboard REST, JSON-LD schema
    TTOS_Import::hooks();
    TTOS_Retention::hooks();
    TTOS_Accounting::hooks();
    TTOS_Dashboard_REST::hooks();
    TTOS_Manager_Preview::hooks();
    TTOS_Customer_Privacy::hooks();
    TTOS_Customer_Account::hooks();
    TTOS_Customer_Referrals::hooks();
    TTOS_Schema::hooks();
    TTOS_Drivers::hooks();
    TTOS_Delivery_ETA::hooks();
    TTOS_Content_Drafts::hooks();
});
