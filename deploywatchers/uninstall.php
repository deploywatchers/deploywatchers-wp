<?php
/**
 * Removes all plugin data on uninstall.
 *
 * @package DeployWatchers
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

foreach ( array( 'deploywatchers_token', 'deploywatchers_website_id', 'deploywatchers_environment', 'deploywatchers_events', 'deploywatchers_log', 'deploywatchers_pending' ) as $deploywatchers_option ) {
	delete_option( $deploywatchers_option );
}
wp_clear_scheduled_hook( 'deploywatchers_send_report' );
