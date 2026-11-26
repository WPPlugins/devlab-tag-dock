<?php
/**
 * Plugin Name:       DevLab Tag Dock
 * Plugin URI:        https://wordpress.org/plugins/devlab-tag-dock/
 * Description:       Adds Google Tag Manager, Google Analytics 4, Meta Pixel and site verification tags from their IDs. There is no code to paste.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            DevLab
 * Author URI:        https://devlab.ia.br
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       devlab-tag-dock
 *
 * @package DevLab_Tag_Dock
 */

defined( 'ABSPATH' ) || exit;

define( 'DEVLAB_HFS_VERSION', '0.1.0' );
define( 'DEVLAB_HFS_FILE', __FILE__ );
define( 'DEVLAB_HFS_DIR', plugin_dir_path( __FILE__ ) );
define( 'DEVLAB_HFS_URL', plugin_dir_url( __FILE__ ) );
define( 'DEVLAB_HFS_SLUG', 'devlab-tag-dock' );

/**
 * Simple autoloader for the plugin's classes.
 *
 * Maps DevLab_HFS_Some_Class to class-devlab-hfs-some-class.php, looked up
 * in /includes first and /admin second.
 *
 * @param string $class_name Fully qualified class name being loaded.
 * @return void
 */
function devlab_hfs_autoload( $class_name ) {
	if ( 0 !== strpos( $class_name, 'DevLab_HFS_' ) ) {
		return;
	}

	$file = 'class-' . strtolower( str_replace( '_', '-', $class_name ) ) . '.php';

	foreach ( array( 'includes', 'admin' ) as $folder ) {
		$path = DEVLAB_HFS_DIR . $folder . '/' . $file;

		if ( is_readable( $path ) ) {
			require_once $path;
			return;
		}
	}
}
spl_autoload_register( 'devlab_hfs_autoload' );

/**
 * Returns the single plugin instance.
 *
 * @return DevLab_HFS_Plugin
 */
function devlab_hfs() {
	return DevLab_HFS_Plugin::instance();
}

/**
 * Creates the settings option with its defaults on activation, so the front
 * end never needs an extra query to find out that the option does not exist.
 *
 * @return void
 */
function devlab_hfs_activate() {
	add_option( DevLab_HFS_Settings::OPTION, DevLab_HFS_Settings::defaults() );
}
register_activation_hook( __FILE__, 'devlab_hfs_activate' );

devlab_hfs();
