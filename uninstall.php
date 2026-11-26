<?php
/**
 * Removes the plugin's data when it is deleted from the Plugins screen.
 *
 * @package DevLab_Tag_Dock
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes the option and the per-user "notice dismissed" flag of one site.
 *
 * @return void
 */
function devlab_hfs_uninstall_site() {
	delete_option( 'devlab_hfs_settings' );
	delete_metadata( 'user', 0, 'devlab_hfs_notice_dismissed', '', true );
}

if ( is_multisite() ) {
	$devlab_hfs_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $devlab_hfs_site_ids as $devlab_hfs_site_id ) {
		switch_to_blog( $devlab_hfs_site_id );
		devlab_hfs_uninstall_site();
		restore_current_blog();
	}
} else {
	devlab_hfs_uninstall_site();
}
