<?php
/**
 * Send site mail over authenticated SMTP, keep non-production mail out of
 * live inboxes, and log every delivery attempt.
 *
 * SMTP is configured with constants in each environment's `wp-config.php`
 * (never in the database or the repository), so switching provider needs no
 * code change:
 *
 *     define( 'JMC_SMTP_HOST', 'smtp.example.com' );
 *     define( 'JMC_SMTP_PORT', 2525 );            // Optional; defaults to 2525.
 *     define( 'JMC_SMTP_ENCRYPTION', 'tls' );     // Optional; `tls` (STARTTLS) or `ssl` (port 465).
 *     define( 'JMC_SMTP_USERNAME', '…' );
 *     define( 'JMC_SMTP_PASSWORD', '…' );
 *     define( 'JMC_MAIL_FROM', 'website@example.com' );
 *     define( 'JMC_MAIL_FROM_NAME', 'AMC Electrical' );
 *     define( 'JMC_MAIL_TEST_TO', 'dev@example.com' ); // Optional; overrides the Business settings test inbox.
 *
 * Without them, mail goes through the host's default mailer and an admin
 * notice says so. Outside production all mail goes to the test inbox, or is
 * blocked when there isn't one; in production it can be sent to the test
 * inbox for an hour at a time (test mode).
 *
 * @package JMC_Theme
 */

declare(strict_types=1);

/**
 * Option holding the test inbox entered on the Business settings page.
 */
const JMC_MAIL_TEST_TO_OPTION = 'jmc_mail_test_to';

/**
 * Option holding the Unix time production test mode ends.
 */
const JMC_MAIL_TEST_MODE_OPTION = 'jmc_mail_test_mode_until';

/**
 * Option holding the delivery log.
 */
const JMC_MAIL_LOG_OPTION = 'jmc_mail_log';

/**
 * Error code for mail stopped because there's nowhere safe to send it.
 */
const JMC_MAIL_BLOCKED_ERROR = 'jmc_mail_blocked';

/**
 * Collect the mail constants defined in `wp-config.php`.
 *
 * @return array<string,mixed> Constant values keyed by name; undefined constants are omitted.
 */
function jmc_mail_constants(): array {
	$names = [
		'JMC_SMTP_HOST',
		'JMC_SMTP_PORT',
		'JMC_SMTP_ENCRYPTION',
		'JMC_SMTP_USERNAME',
		'JMC_SMTP_PASSWORD',
		'JMC_MAIL_FROM',
		'JMC_MAIL_FROM_NAME',
	];

	$constants = [];

	foreach ( $names as $name ) {
		if ( defined( $name ) ) {
			$constants[ $name ] = constant( $name );
		}
	}

	return $constants;
}

/**
 * Read the SMTP settings.
 *
 * @return array{host: string, port: int, encryption: string, username: string, password: string, from: string, from_name: string}|null
 *     The settings, or null when SMTP isn't fully configured.
 */
function jmc_smtp(): ?array {
	return jmc_smtp_settings( jmc_mail_constants() );
}

/**
 * Read the test inbox.
 *
 * @return array{to: string, source: string} See `jmc_mail_test_inbox()`.
 */
function jmc_mail_test_to(): array {
	// The live inbox: the business email, or the admin email that enquiries fall back to.
	$live = jmc_sanitize_business_email( get_option( JMC_BUSINESS_EMAIL_OPTION, '' ) );

	return jmc_mail_test_inbox(
		constant: defined( 'JMC_MAIL_TEST_TO' ) ? constant( 'JMC_MAIL_TEST_TO' ) : null,
		setting: get_option( JMC_MAIL_TEST_TO_OPTION, '' ),
		business_email: '' === $live ? get_option( 'admin_email', '' ) : $live
	);
}

/**
 * Work out where mail is going right now.
 *
 * @return array{environment: string, destination: string, test_to: string, test_mode_until: int}
 *     The environment, the destination (`live`, `test` or `blocked`), the test
 *     inbox, and when production test mode ends (0 when it's off or outside production).
 */
function jmc_mail_routing(): array {
	$environment = wp_get_environment_type();
	$test_to     = jmc_mail_test_to()['to'];
	$until       = 'production' === $environment
		? jmc_mail_test_mode_until( get_option( JMC_MAIL_TEST_MODE_OPTION, 0 ), time() )
		: 0;

	return [
		'environment'     => $environment,
		'destination'     => jmc_mail_destination( $environment, $test_to, $until > 0 ),
		'test_to'         => $test_to,
		'test_mode_until' => $until,
	];
}

/**
 * Seconds delivery log entries are kept: the enquiry retention period.
 *
 * @return int Seconds; 0 keeps entries until the log is full.
 */
function jmc_mail_log_max_age(): int {
	return absint( apply_filters( 'jmc_enquiry_retention_days', JMC_ENQUIRY_RETENTION_DAYS ) ) * DAY_IN_SECONDS;
}

/**
 * Read the delivery log.
 *
 * @return list<array{time: int, to: string, subject: string, outcome: string, error: string}> Entries, newest first.
 */
function jmc_mail_log(): array {
	return jmc_mail_log_entries( get_option( JMC_MAIL_LOG_OPTION, [] ), time(), jmc_mail_log_max_age() );
}

/**
 * Record a delivery attempt.
 *
 * Stores masked recipients and the log subject only: never message bodies,
 * enquirer details or credentials.
 *
 * @param mixed  $to      Recipients.
 * @param mixed  $subject Subject.
 * @param mixed  $headers Headers.
 * @param string $outcome `sent`, `failed` or `blocked`.
 * @param string $error   Error message, if any.
 *
 * @return void
 */
function jmc_mail_record( mixed $to, mixed $subject, mixed $headers, string $outcome, string $error = '' ): void {
	update_option(
		JMC_MAIL_LOG_OPTION,
		jmc_mail_log_add(
			log: get_option( JMC_MAIL_LOG_OPTION, [] ),
			entry: [
				'time'    => time(),
				'to'      => jmc_mask_recipients( $to ),
				'subject' => jmc_mail_log_subject( $subject, $headers ),
				'outcome' => $outcome,
				'error'   => jmc_mail_mask_text( $error ),
			],
			now: time(),
			max_age: jmc_mail_log_max_age()
		),
		false
	);
}

/*
 * Sending: authenticated SMTP and the From address, when configured.
 */

add_action(
	'phpmailer_init',
	function ( PHPMailer\PHPMailer\PHPMailer $phpmailer ): void {
		$smtp = jmc_smtp();

		if ( null === $smtp ) {
			return;
		}

		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer property names.
		$phpmailer->isSMTP();
		$phpmailer->Host       = $smtp['host'];
		$phpmailer->Port       = $smtp['port'];
		$phpmailer->SMTPSecure = 'ssl' === $smtp['encryption'] ? 'ssl' : 'tls';
		$phpmailer->SMTPAuth   = true;
		$phpmailer->Username   = $smtp['username'];
		$phpmailer->Password   = $smtp['password'];
		// Fail in seconds rather than minutes, so a visitor isn't left waiting on the enquiry form.
		$phpmailer->Timeout = 15;
		// Bounces go to the From address unless the provider rewrites the Return-Path.
		$phpmailer->Sender = $smtp['from'];
		// phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}
);

add_filter(
	'wp_mail_from',
	function ( string $from ): string {
		$smtp = jmc_smtp();

		// The provider only accepts mail from an address it is set up to send as.
		return null === $smtp ? $from : $smtp['from'];
	},
	PHP_INT_MAX
);

add_filter(
	'wp_mail_from_name',
	function ( string $name ): string {
		$smtp = jmc_smtp();

		return null === $smtp || '' === $smtp['from_name'] ? $name : $smtp['from_name'];
	},
	PHP_INT_MAX
);

/*
 * Routing: send to the test inbox outside production (and in production test
 * mode), or stop the message when there's nowhere safe to send it. The
 * `wp_mail` filter runs last among `wp_mail` filters; recipients are reset
 * again on `phpmailer_init`, which runs after every filter, so no plugin can
 * add a real recipient afterwards.
 */

add_filter(
	'wp_mail',
	function ( array $atts ): array {
		$routing = jmc_mail_routing();

		return jmc_mail_prepare( $atts, $routing['destination'], $routing['test_to'] );
	},
	PHP_INT_MAX
);

add_filter(
	'pre_wp_mail',
	function ( mixed $result, array $atts ): mixed {
		if ( 'blocked' !== jmc_mail_routing()['destination'] ) {
			return $result;
		}

		// Reported as a failure, so the enquiry is flagged and can be resent, and the attempt is logged as blocked.
		do_action(
			'wp_mail_failed',
			new WP_Error(
				JMC_MAIL_BLOCKED_ERROR,
				__( 'Not sent: this isn’t the production site and no test inbox is set.', 'jmc-theme' ),
				$atts
			)
		);

		return false;
	},
	// Runs first, so a mail plugin that sends from `pre_wp_mail` sees the block before it can send.
	PHP_INT_MIN,
	2
);

add_action(
	'phpmailer_init',
	function ( PHPMailer\PHPMailer\PHPMailer $phpmailer ): void {
		$routing = jmc_mail_routing();

		if ( 'live' === $routing['destination'] ) {
			return;
		}

		// Drops any To, Cc or Bcc another plugin added after the `wp_mail` filter; Reply-To is kept.
		$phpmailer->clearAllRecipients();

		if ( 'test' === $routing['destination'] ) {
			$phpmailer->addAddress( $routing['test_to'] );
		}
	},
	PHP_INT_MAX
);

/*
 * Delivery log.
 */

add_action(
	'wp_mail_succeeded',
	function ( array $mail_data ): void {
		jmc_mail_record(
			to: $mail_data['to'] ?? '',
			subject: $mail_data['subject'] ?? '',
			headers: $mail_data['headers'] ?? [],
			outcome: 'sent'
		);
	}
);

add_action(
	'wp_mail_failed',
	function ( WP_Error $error ): void {
		$data = $error->get_error_data();
		$data = is_array( $data ) ? $data : [];

		jmc_mail_record(
			to: $data['to'] ?? '',
			subject: $data['subject'] ?? '',
			headers: $data['headers'] ?? [],
			outcome: JMC_MAIL_BLOCKED_ERROR === $error->get_error_code() ? 'blocked' : 'failed',
			error: $error->get_error_message()
		);
	}
);

/*
 * Admin notices: test mode is on (every screen, so it isn't forgotten), and
 * SMTP isn't configured or mail is blocked (dashboard, enquiries and
 * Business settings).
 */

add_action(
	'admin_notices',
	function (): void {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}

		$routing = jmc_mail_routing();

		if ( 'test' === $routing['destination'] && $routing['test_mode_until'] > 0 ) {
			printf(
				'<div class="notice notice-warning"><p><strong>%s</strong> %s</p></div>',
				esc_html__( 'Email test mode is on.', 'jmc-theme' ),
				esc_html(
					sprintf(
						/* translators: 1: masked test inbox, 2: time test mode ends. */
						__( 'All email from this site, including enquiries, is going to the test inbox %1$s until %2$s.', 'jmc-theme' ),
						jmc_mask_email( $routing['test_to'] ),
						wp_date( (string) get_option( 'time_format' ), $routing['test_mode_until'] )
					)
				)
			);
		}

		$screen  = get_current_screen();
		$screens = [ 'dashboard', 'edit-' . JMC_ENQUIRY_POST_TYPE, JMC_ENQUIRY_POST_TYPE, 'settings_page_' . JMC_BUSINESS_SETTINGS_PAGE ];

		if ( ! $screen || ! in_array( $screen->id, $screens, true ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( 'blocked' === $routing['destination'] ) {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'Email from this site is blocked: this isn’t the production site and no test inbox is set. Set a test inbox in Settings → Business, or JMC_MAIL_TEST_TO in wp-config.php.', 'jmc-theme' )
			);
		}

		if ( null === jmc_smtp() ) {
			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				esc_html__( 'Email is being sent with the host’s default mailer, so enquiries may land in spam. Set the JMC_SMTP_HOST, JMC_SMTP_USERNAME, JMC_SMTP_PASSWORD and JMC_MAIL_FROM constants in wp-config.php to send through the business’s email provider.', 'jmc-theme' )
			);
		}
	}
);
