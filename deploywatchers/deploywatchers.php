<?php
/**
 * Plugin Name:       DeployWatchers
 * Plugin URI:        https://deploywatchers.com/?utm_source=wordpress&utm_medium=referral&utm_campaign=wp_plugin_2026_12&utm_content=plugin_uri
 * Description:       Checks SSL, DNS, redirects, security headers, robots.txt, sitemap and noindex from outside your server after plugin, theme and core updates.
 * Version:           1.0.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            DeployWatchers
 * Author URI:        https://deploywatchers.com/?utm_source=wordpress&utm_medium=referral&utm_campaign=wp_plugin_2026_12&utm_content=author_uri
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       deploywatchers
 *
 * @package DeployWatchers
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DEPLOYWATCHERS_VERSION', '1.0.1' );
define( 'DEPLOYWATCHERS_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-deploywatchers-client.php';
require_once __DIR__ . '/includes/class-deploywatchers-notifier.php';

DeployWatchers_Notifier::register();

if ( is_admin() ) {
	require_once __DIR__ . '/includes/class-deploywatchers-settings.php';
	DeployWatchers_Settings::register();
}

register_activation_hook(
	__FILE__,
	static function () {
		// The token is only read when reporting, so keep it out of the autoloaded options.
		add_option( 'deploywatchers_token', '', '', false );
		add_option( 'deploywatchers_log', array(), '', false );
	}
);
register_deactivation_hook( __FILE__, array( 'DeployWatchers_Notifier', 'deactivate' ) );
