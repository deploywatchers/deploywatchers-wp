<?php
/**
 * Settings page: Settings -> DeployWatchers.
 *
 * @package DeployWatchers
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI for the deploy token, website ID and which changes to report.
 */
final class DeployWatchers_Settings {

	const PAGE  = 'deploywatchers';
	const GROUP = 'deploywatchers_settings';

	/**
	 * Hooks into the admin.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'settings' ) );
		add_action( 'admin_post_deploywatchers_test', array( __CLASS__, 'send_test' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( DEPLOYWATCHERS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Adds the page under Settings.
	 *
	 * @return void
	 */
	public static function menu() {
		add_options_page( 'DeployWatchers', 'DeployWatchers', 'manage_options', self::PAGE, array( __CLASS__, 'render' ) );
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'deploywatchers' ) . '</a>' );

		return $links;
	}

	/**
	 * Registers options with sanitizers.
	 *
	 * @return void
	 */
	public static function settings() {
		register_setting(
			self::GROUP,
			'deploywatchers_token',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_token' ),
				'show_in_rest'      => false,
				'default'           => '',
			)
		);
		register_setting(
			self::GROUP,
			'deploywatchers_website_id',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'show_in_rest'      => false,
				'default'           => 0,
			)
		);
		register_setting(
			self::GROUP,
			'deploywatchers_environment',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_environment' ),
				'show_in_rest'      => false,
				'default'           => 'production',
			)
		);
		register_setting(
			self::GROUP,
			'deploywatchers_events',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_events' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Keeps the saved token when the field is left empty.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_token( $value ) {
		$value = trim( sanitize_text_field( (string) $value ) );

		return '' === $value ? (string) get_option( 'deploywatchers_token', '' ) : $value;
	}

	/**
	 * Environment label as the API accepts it.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_environment( $value ) {
		$value = substr( (string) preg_replace( '/[^A-Za-z0-9_.\-]/', '', (string) $value ), 0, 50 );

		return '' === $value ? 'production' : $value;
	}

	/**
	 * Event checkboxes.
	 *
	 * @param mixed $value Submitted value.
	 * @return array<string, bool>
	 */
	public static function sanitize_events( $value ) {
		$value = is_array( $value ) ? $value : array();
		$clean = array();
		foreach ( array( 'plugins', 'themes', 'core', 'activation' ) as $kind ) {
			$clean[ $kind ] = ! empty( $value[ $kind ] );
		}

		return $clean;
	}

	/**
	 * Sends a test report from the settings page.
	 *
	 * @return void
	 */
	public static function send_test() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'deploywatchers' ), 403 );
		}
		check_admin_referer( 'deploywatchers_test' );

		$result = DeployWatchers_Client::report( 'WordPress test from settings' );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'                => self::PAGE,
					'deploywatchers_test' => $result['ok'] ? 'ok' : 'failed',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Renders the page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$events   = get_option( 'deploywatchers_events', array( 'plugins' => true, 'themes' => true, 'core' => true, 'activation' => false ) );
		$events   = is_array( $events ) ? $events : array();
		$has_tok  = '' !== DeployWatchers_Client::token();
		$from_cfg = DeployWatchers_Client::token_from_constant();
		$log      = DeployWatchers_Client::log();
		$signup   = 'https://deploywatchers.com/register?utm_source=wordpress&utm_medium=referral&utm_campaign=wp_plugin_2026_12&utm_content=settings_signup';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag set by our own redirect.
		$test = isset( $_GET['deploywatchers_test'] ) ? sanitize_key( wp_unslash( $_GET['deploywatchers_test'] ) ) : '';
		?>
		<div class="wrap">
			<h1>DeployWatchers</h1>

			<?php if ( 'ok' === $test || 'failed' === $test ) : ?>
				<div class="notice notice-<?php echo 'ok' === $test ? 'success' : 'error'; ?> is-dismissible">
					<p><?php echo esc_html( $log ? $log[0]['message'] : '' ); ?></p>
				</div>
			<?php endif; ?>

			<p>
				<?php esc_html_e( 'After plugins, themes or WordPress itself are updated, this plugin tells DeployWatchers, which then checks the site right away and alerts you if something broke.', 'deploywatchers' ); ?>
				<?php if ( ! DeployWatchers_Client::is_configured() ) : ?>
					<?php
					printf(
						/* translators: %s: link to sign up. */
						esc_html__( 'No account yet? %s, the free plan covers one website.', 'deploywatchers' ),
						'<a href="' . esc_url( $signup ) . '" target="_blank" rel="noopener">' . esc_html__( 'Sign up for free', 'deploywatchers' ) . '</a>'
					);
					?>
				<?php endif; ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( self::GROUP ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="deploywatchers_token"><?php esc_html_e( 'Deploy token', 'deploywatchers' ); ?></label></th>
						<td>
							<?php if ( $from_cfg ) : ?>
								<p><?php esc_html_e( 'Set in wp-config.php (DEPLOYWATCHERS_TOKEN).', 'deploywatchers' ); ?></p>
							<?php else : ?>
								<input type="password" id="deploywatchers_token" name="deploywatchers_token" class="regular-text" autocomplete="new-password" value="" placeholder="<?php echo $has_tok ? esc_attr__( 'Saved. Leave empty to keep it.', 'deploywatchers' ) : ''; ?>">
								<p class="description"><?php esc_html_e( 'In DeployWatchers, open the website page, find Deploy hook and click Create deploy token. The token can only report deployments for that website.', 'deploywatchers' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="deploywatchers_website_id"><?php esc_html_e( 'Website ID', 'deploywatchers' ); ?></label></th>
						<td>
							<input type="number" min="1" id="deploywatchers_website_id" name="deploywatchers_website_id" class="small-text" value="<?php echo esc_attr( (string) ( DeployWatchers_Client::website_id() ? DeployWatchers_Client::website_id() : '' ) ); ?>">
							<p class="description"><?php esc_html_e( 'The number in the deploy hook URL: /api/v1/websites/<ID>/deployments.', 'deploywatchers' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="deploywatchers_environment"><?php esc_html_e( 'Environment', 'deploywatchers' ); ?></label></th>
						<td><input type="text" id="deploywatchers_environment" name="deploywatchers_environment" class="regular-text" value="<?php echo esc_attr( (string) get_option( 'deploywatchers_environment', 'production' ) ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Report when', 'deploywatchers' ); ?></th>
						<td>
							<fieldset>
								<?php
								$labels = array(
									'plugins'    => __( 'Plugins are updated', 'deploywatchers' ),
									'themes'     => __( 'Themes are updated', 'deploywatchers' ),
									'core'       => __( 'WordPress core is updated', 'deploywatchers' ),
									'activation' => __( 'Plugins are activated or deactivated, or the theme is switched', 'deploywatchers' ),
								);
								foreach ( $labels as $kind => $label ) :
									?>
									<label><input type="checkbox" name="deploywatchers_events[<?php echo esc_attr( $kind ); ?>]" value="1" <?php checked( ! empty( $events[ $kind ] ) ); ?>> <?php echo esc_html( $label ); ?></label><br>
								<?php endforeach; ?>
								<p class="description"><?php esc_html_e( 'Automatic updates count too. Changes made within 30 seconds are sent as one deployment.', 'deploywatchers' ); ?></p>
							</fieldset>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<?php if ( DeployWatchers_Client::is_configured() ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="deploywatchers_test">
					<?php wp_nonce_field( 'deploywatchers_test' ); ?>
					<?php submit_button( __( 'Send a test deployment', 'deploywatchers' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>

			<?php if ( $log ) : ?>
				<h2><?php esc_html_e( 'Recent reports', 'deploywatchers' ); ?></h2>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Time', 'deploywatchers' ); ?></th><th><?php esc_html_e( 'Changes', 'deploywatchers' ); ?></th><th><?php esc_html_e( 'Result', 'deploywatchers' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $log as $entry ) : ?>
						<tr>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $entry['time'] ) ); ?></td>
							<td><?php echo esc_html( (string) $entry['version'] ); ?></td>
							<td><?php echo $entry['ok'] ? '&#10003; ' : '&#10007; '; ?><?php echo esc_html( (string) $entry['message'] ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}
