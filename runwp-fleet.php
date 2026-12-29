<?php
/**
 * Plugin Name: RunWP Fleet
 * Plugin URI: https://runwp.ai
 * Description: Connects this site to your Run WP fleet: health, versions and known vulnerabilities, for all your WordPress sites in one place. Read only.
 * Version: 0.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Meow Apps
 * Author URI: https://meowapps.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: runwp-fleet
 */

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

define( 'RUNWP_VERSION', '0.1.0' );
define( 'RUNWP_FILE', __FILE__ );
// The platform the site pairs with. A constant, so a test site can point elsewhere.
if ( ! defined( 'RUNWP_PLATFORM' ) ) {
  define( 'RUNWP_PLATFORM', 'https://runwp.ai' );
}

require_once __DIR__ . '/includes/connection.php';
require_once __DIR__ . '/includes/tools.php';
require_once __DIR__ . '/includes/endpoint.php';
require_once __DIR__ . '/includes/admin.php';

add_action( 'rest_api_init', 'runwp_register_endpoint' );
add_action( 'admin_menu', 'runwp_admin_menu' );
add_action( 'admin_post_runwp_connect', 'runwp_start_pairing' );
add_action( 'admin_post_runwp_leave', 'runwp_leave' );
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'runwp_action_links' );

register_uninstall_hook( __FILE__, 'runwp_uninstall' );

function runwp_uninstall() {
  delete_option( 'runwp_connection' );
}
