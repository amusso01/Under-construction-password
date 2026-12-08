<?php
/**
 * Delete the plugin's settings when it is deleted from the Plugins screen.
 *
 * @package UnderConstructionPassword
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $ucpw_site_id ) {
		switch_to_blog( (int) $ucpw_site_id );
		delete_option( 'ucpw_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'ucpw_settings' );
}
