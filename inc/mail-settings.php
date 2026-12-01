<?php
/**
 * Email settings on the Settings → Business page: the test inbox, the mailer
 * configuration status, a test email, production test mode and the delivery
 * log.
 *
 * Never shows the SMTP username or password.
 *
 * @package JMC_Theme
 */

declare(strict_types=1);

/**
 * Admin-post action that sends a test email.
 */
const JMC_MAIL_SEND_TEST_ACTION = 'jmc_mail_send_test';

/**
 * Admin-post action that starts or stops production test mode.
 */
const JMC_MAIL_TEST_MODE_ACTION = 'jmc_mail_test_mode';

/**
 * Transient prefix holding a user's last test email result, shown once.
 */
const JMC_MAIL_TEST_RESULT_TRANSIENT = 'jmc_mail_test_result_';

/**
 * Sanitise the test inbox setting.
 *
 * @param mixed $value Submitted value.
 *
 * @return string A valid email address, or an empty string.
 */
function jmc_sanitize_mail_test_to( mixed $value ): string {
	return jmc_mail_address( $value );
}

/**
 * URL of the Business settings page.
 *
 * @return string Admin URL.
 */
function jmc_business_settings_url(): string {
	return admin_url( 'options-general.php?page=' . JMC_BUSINESS_SETTINGS_PAGE );
}

/**
 * Describe where mail is going, for the status table and test email results.
 *
 * @param array{environment: string, destination: string, test_to: string, test_mode_until: int} $routing See `jmc_mail_routing()`.
 *
 * @return string Plain-text description.
 */
function jmc_mail_destination_label( array $routing ): string {
	if ( 'live' === $routing['destination'] ) {
		return __( 'The real recipients. Enquiries go to the business email address.', 'jmc-theme' );
	}

	if ( 'test' === $routing['destination'] ) {
		return sprintf(
			/* translators: %s: masked test inbox. */
			__( 'The test inbox %s, for every message.', 'jmc-theme' ),
			jmc_mask_email( $routing['test_to'] )
		);
	}

	return 'none' === jmc_mail_test_to()['source']
		? __( 'Nowhere: email is blocked because this isn’t the production site and no test inbox is set.', 'jmc-theme' )
		: __( 'Nowhere: email is blocked because the test inbox is not a valid address or is the live business inbox.', 'jmc-theme' );
}

add_action(
	'init',
	function (): void {
		// Set in wp-config.php: the field is hidden, and registering it would wipe the saved inbox on every save.
		if ( defined( 'JMC_MAIL_TEST_TO' ) ) {
			return;
		}

		register_setting(
			JMC_BUSINESS_SETTINGS_PAGE,
			JMC_MAIL_TEST_TO_OPTION,
			[
				'type'              => 'string',
				'description'       => __( 'Test inbox', 'jmc-theme' ),
				'sanitize_callback' => 'jmc_sanitize_mail_test_to',
				'default'           => '',
				'show_in_rest'      => false,
			]
		);
	}
);

add_action(
	'admin_init',
	function (): void {
		// Set in wp-config.php: nothing to edit here.
		if ( defined( 'JMC_MAIL_TEST_TO' ) ) {
			return;
		}

		add_settings_section(
			'jmc_business_email',
			__( 'Email', 'jmc-theme' ),
			'__return_null',
			JMC_BUSINESS_SETTINGS_PAGE
		);

		add_settings_field(
			JMC_MAIL_TEST_TO_OPTION,
			__( 'Test inbox', 'jmc-theme' ),
			function (): void {
				printf(
					'<input name="%1$s" id="%1$s" type="email" value="%2$s" class="regular-text" aria-describedby="%1$s-description" />',
					esc_attr( JMC_MAIL_TEST_TO_OPTION ),
					esc_attr( jmc_sanitize_mail_test_to( get_option( JMC_MAIL_TEST_TO_OPTION, '' ) ) )
				);

				printf(
					'<p class="description" id="%s-description">%s</p>',
					esc_attr( JMC_MAIL_TEST_TO_OPTION ),
					esc_html__( 'Receives all email from development and staging sites, and from the live site while email test mode is on. It can’t be the business email address (or the admin email address when no business email is set).', 'jmc-theme' )
				);
			},
			JMC_BUSINESS_SETTINGS_PAGE,
			'jmc_business_email',
			[ 'label_for' => JMC_MAIL_TEST_TO_OPTION ]
		);
	}
);

/**
 * Print an admin-post form with a single button.
 *
 * @param string               $action  Admin-post action, also the nonce action.
 * @param string               $label   Button label.
 * @param array<string,string> $fields  Extra hidden fields.
 * @param bool                 $primary Whether it's the primary button.
 *
 * @return void
 */
function jmc_mail_action_form( string $action, string $label, array $fields = [], bool $primary = false ): void {
	printf( '<form action="%s" method="post">', esc_url( admin_url( 'admin-post.php' ) ) );
	printf( '<input type="hidden" name="action" value="%s" />', esc_attr( $action ) );

	foreach ( $fields as $name => $value ) {
		printf( '<input type="hidden" name="%s" value="%s" />', esc_attr( $name ), esc_attr( $value ) );
	}

	wp_nonce_field( $action );
	submit_button( $label, $primary ? 'primary' : 'secondary', 'submit', false );
	echo '</form>';
}

/**
 * Print the email status, test email, test mode and delivery log panel.
 *
 * @return void
 */
function jmc_mail_settings_panel(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$smtp    = jmc_smtp();
	$routing = jmc_mail_routing();
	$format  = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

	echo '<h2>' . esc_html__( 'Email delivery', 'jmc-theme' ) . '</h2>';

	$result = get_transient( JMC_MAIL_TEST_RESULT_TRANSIENT . get_current_user_id() );

	if ( is_array( $result ) && isset( $result['sent'], $result['message'] ) ) {
		delete_transient( JMC_MAIL_TEST_RESULT_TRANSIENT . get_current_user_id() );

		printf(
			'<div class="notice notice-%s inline"><p>%s</p></div>',
			$result['sent'] ? 'success' : 'error',
			esc_html( (string) $result['message'] )
		);
	}

	$rows = [
		__( 'Sending with', 'jmc-theme' )  => null === $smtp
			? __( 'The host’s default mailer: SMTP isn’t configured in wp-config.php, so email may land in spam.', 'jmc-theme' )
			: sprintf(
				/* translators: 1: SMTP host, 2: port, 3: encryption method. */
				__( 'SMTP: %1$s, port %2$d (%3$s)', 'jmc-theme' ),
				$smtp['host'],
				$smtp['port'],
				'ssl' === $smtp['encryption'] ? 'SSL' : 'STARTTLS'
			),
		__( 'From', 'jmc-theme' )          => null === $smtp
			? __( 'WordPress’s default address', 'jmc-theme' )
			: trim( $smtp['from_name'] . ' <' . $smtp['from'] . '>' ),
		__( 'Environment', 'jmc-theme' )   => $routing['environment'],
		__( 'Email goes to', 'jmc-theme' ) => jmc_mail_destination_label( $routing ),
	];

	echo '<table class="form-table" role="presentation"><tbody>';

	foreach ( $rows as $label => $value ) {
		printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html( $label ), esc_html( $value ) );
	}

	echo '</tbody></table>';

	echo '<h3>' . esc_html__( 'Send a test email', 'jmc-theme' ) . '</h3>';
	printf(
		'<p>%s</p>',
		esc_html__( 'Sends a short test message to the business email address (or wherever email goes on this site, above) and shows whether the mail provider accepted it.', 'jmc-theme' )
	);
	jmc_mail_action_form( JMC_MAIL_SEND_TEST_ACTION, __( 'Send test email', 'jmc-theme' ) );

	if ( 'production' === $routing['environment'] ) {
		echo '<h3>' . esc_html__( 'Email test mode', 'jmc-theme' ) . '</h3>';

		if ( 'test' === $routing['destination'] && $routing['test_mode_until'] > 0 ) {
			printf(
				'<p>%s</p>',
				esc_html(
					sprintf(
						/* translators: 1: masked test inbox, 2: time test mode ends. */
						__( 'On: all email, including enquiries, is going to %1$s until %2$s.', 'jmc-theme' ),
						jmc_mask_email( $routing['test_to'] ),
						wp_date( (string) get_option( 'time_format' ), $routing['test_mode_until'] )
					)
				)
			);
			jmc_mail_action_form( JMC_MAIL_TEST_MODE_ACTION, __( 'Stop test mode now', 'jmc-theme' ), [ 'mode' => 'stop' ] );
		} elseif ( '' === $routing['test_to'] ) {
			printf(
				'<p>%s</p>',
				esc_html__( 'Set a test inbox to send all email there for an hour, for example to check the enquiry form after a release.', 'jmc-theme' )
			);
		} else {
			printf(
				'<p>%s</p>',
				esc_html(
					sprintf(
						/* translators: %s: masked test inbox. */
						__( 'Sends all email, including enquiries, to %s for one hour, for example to check the enquiry form after a release. Enquiries are still saved and can be resent to the business.', 'jmc-theme' ),
						jmc_mask_email( $routing['test_to'] )
					)
				)
			);
			jmc_mail_action_form( JMC_MAIL_TEST_MODE_ACTION, __( 'Send all email to the test inbox for 1 hour', 'jmc-theme' ), [ 'mode' => 'start' ] );
		}
	}

	echo '<h3>' . esc_html__( 'Recent email', 'jmc-theme' ) . '</h3>';

	$log = jmc_mail_log();

	if ( [] === $log ) {
		echo '<p>' . esc_html__( 'No email has been sent yet.', 'jmc-theme' ) . '</p>';
		return;
	}

	$outcomes = [
		'sent'    => __( 'Accepted by the mail provider', 'jmc-theme' ),
		'failed'  => __( 'Failed', 'jmc-theme' ),
		'blocked' => __( 'Blocked (not production)', 'jmc-theme' ),
	];

	printf(
		'<table class="widefat striped"><caption class="screen-reader-text">%s</caption><thead><tr><th scope="col">%s</th><th scope="col">%s</th><th scope="col">%s</th><th scope="col">%s</th><th scope="col">%s</th></tr></thead><tbody>',
		esc_html__( 'Recent email delivery attempts, newest first', 'jmc-theme' ),
		esc_html__( 'Time', 'jmc-theme' ),
		esc_html__( 'To', 'jmc-theme' ),
		esc_html__( 'Subject', 'jmc-theme' ),
		esc_html__( 'Outcome', 'jmc-theme' ),
		esc_html__( 'Error', 'jmc-theme' )
	);

	foreach ( $log as $entry ) {
		printf(
			'<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
			esc_html( wp_date( $format, $entry['time'] ) ),
			esc_html( $entry['to'] ),
			esc_html( $entry['subject'] ),
			esc_html( $outcomes[ $entry['outcome'] ] ),
			esc_html( '' === $entry['error'] ? '—' : $entry['error'] )
		);
	}

	echo '</tbody></table>';
}

add_action( 'jmc_business_settings_after_form', 'jmc_mail_settings_panel' );

add_action(
	'admin_post_' . JMC_MAIL_SEND_TEST_ACTION,
	function (): void {
		check_admin_referer( JMC_MAIL_SEND_TEST_ACTION );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to send a test email.', 'jmc-theme' ), '', [ 'response' => 403 ] );
		}

		$to = jmc_sanitize_business_email( get_option( JMC_BUSINESS_EMAIL_OPTION, '' ) );

		if ( '' === $to ) {
			$to = (string) get_option( 'admin_email', '' );
		}

		$site    = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$routing = jmc_mail_routing();
		$smtp    = jmc_smtp();

		$error   = '';
		$capture = static function ( WP_Error $mail_error ) use ( &$error ): void {
			$error = $mail_error->get_error_message();
		};

		add_action( 'wp_mail_failed', $capture );
		$sent = wp_mail(
			$to,
			/* translators: %s: site name. */
			sprintf( __( '[%s] Test email', 'jmc-theme' ), $site ),
			sprintf(
				/* translators: %s: site name. */
				__( 'This is a test email from %s, sent from Settings → Business. If you can read it, the website can send email.', 'jmc-theme' ),
				$site
			)
		);
		remove_action( 'wp_mail_failed', $capture );

		$message = $sent
			? sprintf(
				/* translators: 1: mail server, 2: where the email went. */
				__( 'Sent: %1$s accepted the test email. It goes to: %2$s Check that it arrived, and not in spam.', 'jmc-theme' ),
				null === $smtp ? __( 'the host’s default mailer', 'jmc-theme' ) : $smtp['host'],
				'live' === $routing['destination'] ? jmc_mask_email( $to ) . '.' : jmc_mail_destination_label( $routing )
			)
			: sprintf(
				/* translators: %s: error message. */
				__( 'Not sent: %s', 'jmc-theme' ),
				'' === $error ? __( 'the mail provider did not accept the message.', 'jmc-theme' ) : jmc_mail_mask_text( $error )
			);

		set_transient(
			JMC_MAIL_TEST_RESULT_TRANSIENT . get_current_user_id(),
			[
				'sent'    => $sent,
				'message' => $message,
			],
			5 * MINUTE_IN_SECONDS
		);

		wp_safe_redirect( jmc_business_settings_url() );
		exit;
	}
);

add_action(
	'admin_post_' . JMC_MAIL_TEST_MODE_ACTION,
	function (): void {
		check_admin_referer( JMC_MAIL_TEST_MODE_ACTION );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change email test mode.', 'jmc-theme' ), '', [ 'response' => 403 ] );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by check_admin_referer() above.
		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';

		if ( 'start' === $mode && 'production' === wp_get_environment_type() && '' !== jmc_mail_test_to()['to'] ) {
			update_option( JMC_MAIL_TEST_MODE_OPTION, time() + JMC_MAIL_TEST_MODE_SECONDS, false );
		} elseif ( 'stop' === $mode ) {
			delete_option( JMC_MAIL_TEST_MODE_OPTION );
		}

		wp_safe_redirect( jmc_business_settings_url() );
		exit;
	}
);
