<?php
/**
 * Sends deployment reports to the DeployWatchers deploy hook.
 *
 * @package DeployWatchers
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin wrapper around the deploy hook API: POST /api/v1/websites/{id}/deployments.
 */
final class DeployWatchers_Client {

	const DEFAULT_API_URL = 'https://deploywatchers.com';
	const LOG_OPTION      = 'deploywatchers_log';
	const LOG_SIZE        = 10;

	/**
	 * Deploy token: the DEPLOYWATCHERS_TOKEN constant wins over the saved option.
	 *
	 * @return string
	 */
	public static function token() {
		if ( defined( 'DEPLOYWATCHERS_TOKEN' ) && is_string( DEPLOYWATCHERS_TOKEN ) && '' !== DEPLOYWATCHERS_TOKEN ) {
			return DEPLOYWATCHERS_TOKEN;
		}

		return (string) get_option( 'deploywatchers_token', '' );
	}

	/**
	 * Whether the token comes from wp-config.php.
	 *
	 * @return bool
	 */
	public static function token_from_constant() {
		return defined( 'DEPLOYWATCHERS_TOKEN' ) && is_string( DEPLOYWATCHERS_TOKEN ) && '' !== DEPLOYWATCHERS_TOKEN;
	}

	/**
	 * Numeric website ID from the deploy hook URL.
	 *
	 * @return int
	 */
	public static function website_id() {
		return absint( get_option( 'deploywatchers_website_id', 0 ) );
	}

	/**
	 * Whether a token and website ID are set.
	 *
	 * @return bool
	 */
	public static function is_configured() {
		return '' !== self::token() && self::website_id() > 0;
	}

	/**
	 * Base URL of the DeployWatchers installation. Override with the DEPLOYWATCHERS_API_URL
	 * constant or the deploywatchers_api_url filter (for a test instance).
	 *
	 * @return string
	 */
	public static function api_url() {
		$url = defined( 'DEPLOYWATCHERS_API_URL' ) ? (string) DEPLOYWATCHERS_API_URL : self::DEFAULT_API_URL;

		return untrailingslashit( (string) apply_filters( 'deploywatchers_api_url', $url ) );
	}

	/**
	 * Reports a deployment.
	 *
	 * @param string $version Short description of what changed.
	 * @return array{ok: bool, message: string}
	 */
	public static function report( $version ) {
		if ( ! self::is_configured() ) {
			return self::result( false, __( 'Not configured: add a deploy token and website ID.', 'deploywatchers' ), $version );
		}

		$api_url = self::api_url();
		$scheme  = wp_parse_url( $api_url, PHP_URL_SCHEME );
		$local   = in_array( wp_get_environment_type(), array( 'local', 'development' ), true );
		if ( 'https' !== $scheme && ! ( 'http' === $scheme && $local ) ) {
			return self::result( false, __( 'The DeployWatchers URL must use https.', 'deploywatchers' ), $version );
		}

		$environment = (string) get_option( 'deploywatchers_environment', 'production' );
		$endpoint    = sprintf( '%s/api/v1/websites/%d/deployments', $api_url, self::website_id() );

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'user-agent'  => 'deploywatchers-wordpress/' . DEPLOYWATCHERS_VERSION,
				'headers'     => array(
					'Authorization' => 'Bearer ' . self::token(),
					'Accept'        => 'application/json',
				),
				'body'        => array_filter(
					array(
						'version'     => self::clean( $version, 100 ),
						'environment' => self::clean( $environment, 50, '/[^A-Za-z0-9_.\-]/' ),
					),
					'strlen'
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			/* translators: %s: error message from WordPress HTTP API. */
			return self::result( false, sprintf( __( 'Could not reach DeployWatchers: %s', 'deploywatchers' ), $response->get_error_message() ), $version );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		switch ( $code ) {
			case 202:
				$checks = is_array( $body ) && isset( $body['checks_queued'] ) ? (int) $body['checks_queued'] : 0;
				/* translators: %d: number of checks queued. */
				return self::result( true, sprintf( _n( 'Deployment recorded, %d check queued.', 'Deployment recorded, %d checks queued.', $checks, 'deploywatchers' ), $checks ), $version );
			case 401:
				return self::result( false, __( 'The deploy token was rejected. Create a new one on the website page in DeployWatchers.', 'deploywatchers' ), $version );
			case 403:
				return self::result( false, __( 'This token cannot report deployments for this website ID.', 'deploywatchers' ), $version );
			case 404:
				return self::result( false, __( 'Website not found. Check the website ID.', 'deploywatchers' ), $version );
			case 429:
				return self::result( false, __( 'Too many deployments in the last minute. Try again shortly.', 'deploywatchers' ), $version );
			default:
				/* translators: %d: HTTP status code. */
				return self::result( false, sprintf( __( 'Unexpected response from DeployWatchers (HTTP %d).', 'deploywatchers' ), $code ), $version );
		}
	}

	/**
	 * Recent results, newest first.
	 *
	 * @return array<int, array{time: int, ok: bool, message: string, version: string}>
	 */
	public static function log() {
		$log = get_option( self::LOG_OPTION, array() );

		return is_array( $log ) ? $log : array();
	}

	/**
	 * Keeps metadata within what the API accepts so an odd plugin name never fails the report.
	 *
	 * @param string $value   Raw value.
	 * @param int    $max     Maximum length.
	 * @param string $pattern Characters to replace.
	 * @return string
	 */
	private static function clean( $value, $max, $pattern = '/[^\w.\-+\/ ]/u' ) {
		$value = trim( (string) preg_replace( '/\s+/', ' ', (string) preg_replace( $pattern, ' ', (string) $value ) ) );

		return trim( function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max ) );
	}

	/**
	 * Stores and returns a result.
	 *
	 * @param bool   $ok      Success.
	 * @param string $message Human-readable message.
	 * @param string $version What was reported.
	 * @return array{ok: bool, message: string}
	 */
	private static function result( $ok, $message, $version ) {
		$log = self::log();
		array_unshift(
			$log,
			array(
				'time'    => time(),
				'ok'      => (bool) $ok,
				'message' => (string) $message,
				'version' => self::clean( $version, 100 ),
			)
		);
		update_option( self::LOG_OPTION, array_slice( $log, 0, self::LOG_SIZE ), false );

		return array(
			'ok'      => (bool) $ok,
			'message' => (string) $message,
		);
	}
}
