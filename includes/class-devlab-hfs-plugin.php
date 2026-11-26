<?php
/**
 * Plugin bootstrap.
 *
 * @package DevLab_Tag_Dock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin's components together.
 */
class DevLab_HFS_Plugin {

	/**
	 * Single instance.
	 *
	 * @var DevLab_HFS_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Returns the single instance, creating it on first use.
	 *
	 * @return DevLab_HFS_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Registers the components. Private: use DevLab_HFS_Plugin::instance().
	 */
	private function __construct() {
		// The saving rules (capability, validation) live in the settings class.
		new DevLab_HFS_Settings();

		// Output decides for itself whether anything should be printed. It is
		// created everywhere because page builders may fire the front-end hooks
		// inside the dashboard, and the "skip admin" switch must govern that.
		new DevLab_HFS_Output();

		// The admin UI is only loaded in the dashboard.
		if ( is_admin() ) {
			new DevLab_HFS_Admin();
		}
	}
}
