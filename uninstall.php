<?php
/**
 * Uninstall: animals and photos always stay. Settings are removed only if asked for.
 *
 * @package rescue-pets
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
wp_clear_scheduled_hook( 'rpets_daily_sync' );
$rpets_settings = (array) get_option( 'rpets_settings', array() );
if ( ! empty( $rpets_settings['delete_data'] ) && '1' === $rpets_settings['delete_data'] ) {
	foreach ( array( 'rpets_settings', 'rpets_sync_log', 'rpets_migrated', 'rpets_rewrite_version', 'rpets_flush_rewrite' ) as $rpets_opt ) {
		delete_option( $rpets_opt );
	}
	delete_transient( 'rpets_pf_token' );
}
