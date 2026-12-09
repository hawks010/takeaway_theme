<?php
/**
 * Plugin Name:       Takeaway Showroom
 * Plugin URI:        https://inkfire.co.uk
 * Description:       Sales showroom for Takeaway OS: a landing page with every storefront look, live demos at /demo/{look}/, and "Pick this look" enquiries. Install on the Inkfire demo site only, never on a client site.
 * Version:           0.1.0
 * Author:            Inkfire
 * Author URI:        https://inkfire.co.uk
 * Text Domain:       takeaway-showroom
 * Requires at least: 6.4
 * Requires PHP:      7.4
 */

defined('ABSPATH') || exit;

define('TSR_VERSION', '0.1.0');
define('TSR_FILE', __FILE__);
define('TSR_DIR', plugin_dir_path(__FILE__));
define('TSR_URL', plugin_dir_url(__FILE__));

require_once TSR_DIR . 'includes/class-showroom.php';
require_once TSR_DIR . 'includes/class-leads.php';

TSR_Showroom::hooks();
TSR_Leads::hooks();

register_activation_hook(__FILE__, array('TSR_Showroom', 'activate'));
register_deactivation_hook(__FILE__, array('TSR_Showroom', 'deactivate'));
