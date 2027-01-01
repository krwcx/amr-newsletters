<?php
/**
 * Plugin Name:       Amr - Newsletters
 * Description:       Minimal newsletters plugin. Collects email addresses via a shortcode with double opt-in confirmation, and lets you manage subscribers in the admin.
 * Version:           0.1.0
 * Author:            Amr Ali
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       amr-newsletters
 * Domain Path:       /languages
 * Requires at least: 6.2
 * Requires PHP:      7.4
 *
 * @package Amr_Newsletters
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Currently plugin version.
 */
define( 'AMR_NEWSLETTERS_VERSION', '0.1.0' );

/**
 * Plugin slug (folder name / text domain).
 */
define( 'AMR_NEWSLETTERS_SLUG', 'amr-newsletters' );

/**
 * Absolute path to the main plugin file.
 */
define( 'AMR_NEWSLETTERS_FILE', __FILE__ );

/**
 * Plugin basename, e.g. amr-newsletters/amr-newsletters.php.
 */
define( 'AMR_NEWSLETTERS_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Absolute path to the plugin directory (trailing slash).
 */
define( 'AMR_NEWSLETTERS_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Public URL of the plugin directory (trailing slash).
 */
define( 'AMR_NEWSLETTERS_URL', plugin_dir_url( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 */
function amr_newsletters_activate() {
	require_once AMR_NEWSLETTERS_DIR . 'includes/class-amr-newsletters-activator.php';
	Amr_Newsletters_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function amr_newsletters_deactivate() {
	require_once AMR_NEWSLETTERS_DIR . 'includes/class-amr-newsletters-deactivator.php';
	Amr_Newsletters_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'amr_newsletters_activate' );
register_deactivation_hook( __FILE__, 'amr_newsletters_deactivate' );

/**
 * The core plugin class.
 */
require_once AMR_NEWSLETTERS_DIR . 'includes/class-amr-newsletters.php';

/**
 * Begins execution of the plugin.
 *
 * @return Amr_Newsletters
 */
function amr_newsletters() {
	static $plugin = null;

	if ( null === $plugin ) {
		$plugin = new Amr_Newsletters();
	}

	return $plugin;
}

amr_newsletters()->run();
