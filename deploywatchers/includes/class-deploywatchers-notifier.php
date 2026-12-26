<?php
/**
 * Detects plugin, theme and core updates and reports them as one deployment.
 *
 * @package DeployWatchers
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collects changes made in one update run and sends a single report shortly after,
 * so a bulk update or an auto-update batch becomes one deployment, not many.
 */
final class DeployWatchers_Notifier {

	const EVENT          = 'deploywatchers_send_report';
	const PENDING_OPTION = 'deploywatchers_pending';
	const DELAY          = 30;
	const CORE_ITEM      = 'WordPress core';

	/**
	 * Hooks into WordPress.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'upgrader_process_complete', array( __CLASS__, 'on_upgrade' ), 20, 2 );
		add_action( 'activated_plugin', array( __CLASS__, 'on_plugin_activated' ), 20 );
		add_action( 'deactivated_plugin', array( __CLASS__, 'on_plugin_deactivated' ), 20 );
		add_action( 'switch_theme', array( __CLASS__, 'on_theme_switch' ), 20 );
		add_action( self::EVENT, array( __CLASS__, 'send_pending' ) );
	}

	/**
	 * Clears the scheduled report when the plugin is deactivated.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::EVENT );
		delete_option( self::PENDING_OPTION );
	}

	/**
	 * Called after any upgrader run (manual, bulk or automatic).
	 *
	 * @param WP_Upgrader|null     $upgrader Upgrader instance.
	 * @param array<string, mixed> $extra    Details of the run.
	 * @return void
	 */
	public static function on_upgrade( $upgrader, $extra ) {
		if ( ! is_array( $extra ) || ( isset( $extra['action'] ) && 'update' !== $extra['action'] ) ) {
			return;
		}

		$type = isset( $extra['type'] ) ? $extra['type'] : '';

		if ( 'plugin' === $type && self::enabled( 'plugins' ) ) {
			$files = isset( $extra['plugins'] ) ? (array) $extra['plugins'] : ( isset( $extra['plugin'] ) ? array( $extra['plugin'] ) : array() );
			foreach ( $files as $file ) {
				self::queue( self::plugin_label( (string) $file ) );
			}
		} elseif ( 'theme' === $type && self::enabled( 'themes' ) ) {
			$themes = isset( $extra['themes'] ) ? (array) $extra['themes'] : ( isset( $extra['theme'] ) ? array( $extra['theme'] ) : array() );
			foreach ( $themes as $slug ) {
				$theme = wp_get_theme( (string) $slug );
				self::queue( trim( 'theme ' . $slug . ' ' . $theme->get( 'Version' ) ) );
			}
		} elseif ( 'core' === $type && self::enabled( 'core' ) ) {
			// This request still runs the old core; the version is added when the report is sent.
			self::queue( self::CORE_ITEM );
		}
	}

	/**
	 * Plugin activated.
	 *
	 * @param string $file Plugin file.
	 * @return void
	 */
	public static function on_plugin_activated( $file ) {
		if ( self::enabled( 'activation' ) && plugin_basename( DEPLOYWATCHERS_FILE ) !== $file ) {
			self::queue( 'activated ' . self::plugin_label( (string) $file ) );
		}
	}

	/**
	 * Plugin deactivated.
	 *
	 * @param string $file Plugin file.
	 * @return void
	 */
	public static function on_plugin_deactivated( $file ) {
		if ( self::enabled( 'activation' ) && plugin_basename( DEPLOYWATCHERS_FILE ) !== $file ) {
			self::queue( 'deactivated ' . self::plugin_slug( (string) $file ) );
		}
	}

	/**
	 * Active theme changed.
	 *
	 * @param string $name Theme name.
	 * @return void
	 */
	public static function on_theme_switch( $name ) {
		if ( self::enabled( 'activation' ) ) {
			self::queue( 'switched theme ' . get_stylesheet() );
		}
	}

	/**
	 * Cron callback: sends everything collected so far as one deployment.
	 *
	 * @return void
	 */
	public static function send_pending() {
		$items = get_option( self::PENDING_OPTION, array() );
		delete_option( self::PENDING_OPTION );
		if ( ! is_array( $items ) || array() === $items ) {
			return;
		}

		$items = array_values( array_unique( $items ) );
		$core  = array_search( self::CORE_ITEM, $items, true );
		if ( false !== $core ) {
			$items[ $core ] = 'WordPress ' . get_bloginfo( 'version' );
		}

		DeployWatchers_Client::report( self::summary( $items ) );
	}

	/**
	 * Builds a short version string such as "akismet 5.3.1 + theme astra 4.6".
	 *
	 * @param string[] $items Changed items.
	 * @return string
	 */
	public static function summary( array $items ) {
		$text = implode( ' + ', $items );
		if ( strlen( $text ) <= 100 ) {
			return $text;
		}

		/* translators: %d: number of updated items. */
		return sprintf( _n( '%d update', '%d updates', count( $items ), 'deploywatchers' ), count( $items ) ) . ': ' . implode( ' + ', $items );
	}

	/**
	 * Whether reporting for a kind of change is switched on.
	 *
	 * @param string $kind plugins, themes, core or activation.
	 * @return bool
	 */
	public static function enabled( $kind ) {
		$defaults = array(
			'plugins'    => true,
			'themes'     => true,
			'core'       => true,
			'activation' => false,
		);
		$events   = get_option( 'deploywatchers_events', $defaults );
		$events   = is_array( $events ) ? $events : $defaults;

		return DeployWatchers_Client::is_configured() && ! empty( $events[ $kind ] );
	}

	/**
	 * Adds an item and schedules the report.
	 *
	 * @param string $item Description of the change.
	 * @return void
	 */
	private static function queue( $item ) {
		$items   = get_option( self::PENDING_OPTION, array() );
		$items   = is_array( $items ) ? $items : array();
		$items[] = $item;
		update_option( self::PENDING_OPTION, array_slice( $items, -50 ), false );

		if ( ! wp_next_scheduled( self::EVENT ) ) {
			wp_schedule_single_event( time() + self::DELAY, self::EVENT );
		}
	}

	/**
	 * "slug version" for a plugin file.
	 *
	 * @param string $file Plugin file relative to the plugins directory.
	 * @return string
	 */
	private static function plugin_label( $file ) {
		$path    = WP_PLUGIN_DIR . '/' . $file;
		$version = '';
		if ( '' !== $file && file_exists( $path ) ) {
			if ( ! function_exists( 'get_plugin_data' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$data    = get_plugin_data( $path, false, false );
			$version = isset( $data['Version'] ) ? (string) $data['Version'] : '';
		}

		return trim( self::plugin_slug( $file ) . ' ' . $version );
	}

	/**
	 * Plugin slug from its file.
	 *
	 * @param string $file Plugin file.
	 * @return string
	 */
	private static function plugin_slug( $file ) {
		$dir = dirname( $file );

		return '.' === $dir ? basename( $file, '.php' ) : $dir;
	}
}
