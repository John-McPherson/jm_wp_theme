<?php
/**
 * Helpers for sending mail over authenticated SMTP, keeping non-production
 * mail away from live inboxes, and logging delivery attempts.
 *
 * Everything here is independent of WordPress so it can be unit tested in
 * isolation; `inc/mail.php` supplies the constants, environment, time and
 * stored log.
 *
 * @package JMC_Theme
 */

declare(strict_types=1);

/**
 * SMTP port used when `JMC_SMTP_PORT` isn't set: WP Engine's recommended port.
 */
const JMC_SMTP_DEFAULT_PORT = 2525;

/**
 * SMTP encryption methods: `tls` (STARTTLS) or `ssl` (implicit TLS, port 465).
 */
const JMC_SMTP_ENCRYPTIONS = [ 'tls', 'ssl' ];

/**
 * Most delivery attempts kept in the log.
 */
const JMC_MAIL_LOG_MAX_ENTRIES = 50;

/**
 * Delivery attempt outcomes.
 */
const JMC_MAIL_OUTCOMES = [ 'sent', 'failed', 'blocked' ];

/**
 * Seconds production test mode stays on: long enough for a post-release
 * check, short enough that real enquiries aren't redirected for long.
 */
const JMC_MAIL_TEST_MODE_SECONDS = 3600;

/**
 * Seconds of clock difference allowed between web servers when reading the
 * test mode end time, so a server running slightly behind doesn't switch
 * test mode off early.
 */
const JMC_MAIL_CLOCK_SKEW_SECONDS = 300;

/**
 * Header naming a message in the delivery log in place of its subject, for
 * messages whose subject holds personal data. Sent with the message; it only
 * ever holds a label such as `New enquiry #12`.
 */
const JMC_MAIL_LOG_SUBJECT_HEADER = 'X-JMC-Log-Subject';

/**
 * Build the SMTP settings from the `JMC_SMTP_*` and `JMC_MAIL_*` constants.
 *
 * The host, username, password and a valid From address are required; the
 * port defaults to 2525 and the encryption to `tls`.
 *
 * @param array<string,mixed> $constants Constant values keyed by constant name; undefined constants are omitted.
 *
 * @return array{host: string, port: int, encryption: string, username: string, password: string, from: string, from_name: string}|null
 *     The settings, or null when SMTP isn't fully configured.
 */
function jmc_smtp_settings( array $constants ): ?array {
	$string = static fn ( string $name ): string => is_scalar( $constants[ $name ] ?? null )
		? trim( (string) $constants[ $name ] )
		: '';

	$from = jmc_mail_address( $string( 'JMC_MAIL_FROM' ) );

	if ( '' === $string( 'JMC_SMTP_HOST' ) || '' === $string( 'JMC_SMTP_USERNAME' ) || '' === $string( 'JMC_SMTP_PASSWORD' ) || '' === $from ) {
		return null;
	}

	$port = filter_var(
		$constants['JMC_SMTP_PORT'] ?? null,
		FILTER_VALIDATE_INT,
		[
			'options' => [
				'min_range' => 1,
				'max_range' => 65535,
			],
		]
	);

	return [
		'host'       => $string( 'JMC_SMTP_HOST' ),
		'port'       => false === $port ? JMC_SMTP_DEFAULT_PORT : $port,
		'encryption' => jmc_html_allowed_value(
			value: strtolower( $string( 'JMC_SMTP_ENCRYPTION' ) ),
			allowed: JMC_SMTP_ENCRYPTIONS,
			fallback_value: 'tls'
		),
		// The password is used exactly as given: spaces can be part of it.
		'username'   => $string( 'JMC_SMTP_USERNAME' ),
		'password'   => is_scalar( $constants['JMC_SMTP_PASSWORD'] ) ? (string) $constants['JMC_SMTP_PASSWORD'] : '',
		'from'       => $from,
		'from_name'  => trim( (string) preg_replace( '/[\r\n]+/', ' ', $string( 'JMC_MAIL_FROM_NAME' ) ) ),
	];
}

/**
 * Validate a single email address.
 *
 * @param mixed $value Possible email address.
 *
 * @return string The trimmed address, or an empty string when it isn't valid.
 */
function jmc_mail_address( mixed $value ): string {
	if ( ! is_string( $value ) ) {
		return '';
	}

	$value = trim( $value );

	return false === filter_var( $value, FILTER_VALIDATE_EMAIL ) ? '' : $value;
}

/**
 * Decide where mail goes in an environment.
 *
 * Production sends to the real recipients, or to the test inbox while test
 * mode is on; it never blocks mail, so leads can't be lost. Every other
 * environment sends all mail to the test inbox, or sends nothing when there
 * isn't one, so it can never reach the client's live inbox.
 *
 * @param string $environment Environment type, as `wp_get_environment_type()` returns.
 * @param string $test_to     Test inbox, as `jmc_mail_test_inbox()` resolves it.
 * @param bool   $test_mode   Whether production test mode is on.
 *
 * @return string `live`, `test` or `blocked`.
 */
function jmc_mail_destination( string $environment, string $test_to, bool $test_mode = false ): string {
	$has_inbox = '' !== jmc_mail_address( $test_to );

	if ( 'production' === $environment ) {
		return $test_mode && $has_inbox ? 'test' : 'live';
	}

	return $has_inbox ? 'test' : 'blocked';
}

/**
 * Read when production test mode ends.
 *
 * Test mode is stored as the Unix time it ends, so it switches itself off
 * even if nobody stops it.
 *
 * @param mixed $stored Stored end time.
 * @param int   $now    Current Unix time.
 *
 * @return int The end time while test mode is on, otherwise 0.
 */
function jmc_mail_test_mode_until( mixed $stored, int $now ): int {
	$until = is_numeric( $stored ) ? (int) $stored : 0;

	// An end time further away than one test-mode period can't have been set by the theme.
	return $until > $now && $until <= $now + JMC_MAIL_TEST_MODE_SECONDS + JMC_MAIL_CLOCK_SKEW_SECONDS ? $until : 0;
}

/**
 * Resolve the test inbox that receives all mail outside production.
 *
 * The `JMC_MAIL_TEST_TO` constant wins over the Business settings value, so
 * an environment can lock it in `wp-config.php`. An inbox that matches the
 * live inbox is rejected, so a non-production site can't be pointed back at
 * the client's live inbox.
 *
 * @param mixed $constant       `JMC_MAIL_TEST_TO`, or null when it isn't defined.
 * @param mixed $setting        Test inbox saved on the Business settings page.
 * @param mixed $business_email Live inbox: the business email address, or the admin email when it isn't set.
 *
 * @return array{to: string, source: string} The inbox (empty when there's no
 *     usable one) and where it came from: `constant`, `setting` or `none`.
 */
function jmc_mail_test_inbox( mixed $constant, mixed $setting, mixed $business_email ): array {
	$source = null === $constant ? 'setting' : 'constant';
	$to     = jmc_mail_address( null === $constant ? $setting : $constant );

	if ( '' === $to ) {
		return [
			'to'     => '',
			'source' => 'constant' === $source ? 'constant' : 'none',
		];
	}

	if ( 0 === strcasecmp( $to, jmc_mail_address( $business_email ) ) ) {
		$to = '';
	}

	return [
		'to'     => $to,
		'source' => $source,
	];
}

/**
 * Split `wp_mail()` headers into lines.
 *
 * Accepts headers as passed to `wp_mail()` (a newline-separated string or a
 * list of lines) and as passed to its `wp_mail_succeeded` and
 * `wp_mail_failed` hooks (header values keyed by name).
 *
 * @param mixed $headers Headers.
 *
 * @return list<string> Non-empty header lines.
 */
function jmc_mail_header_lines( mixed $headers ): array {
	if ( is_string( $headers ) ) {
		$headers = preg_split( '/\r\n|\r|\n/', $headers );
	}

	if ( ! is_array( $headers ) ) {
		return [];
	}

	$lines = [];

	foreach ( $headers as $name => $line ) {
		if ( ! is_string( $line ) || '' === trim( $line ) ) {
			continue;
		}

		$lines[] = is_string( $name ) ? $name . ': ' . $line : $line;
	}

	return $lines;
}

/**
 * Send a message to the test inbox instead of its recipients.
 *
 * Replaces the `To` recipients and drops `Cc` and `Bcc` headers so no copy
 * reaches a real inbox. Other headers, including `Reply-To`, are kept.
 *
 * @param array<string,mixed> $atts    `wp_mail()` arguments (`to`, `subject`, `message`, `headers`, `attachments`).
 * @param string              $test_to Test inbox.
 *
 * @return array<string,mixed> The arguments with `to` and `headers` replaced.
 */
function jmc_mail_redirect( array $atts, string $test_to ): array {
	$atts['to']      = $test_to;
	$atts['headers'] = array_values(
		array_filter(
			jmc_mail_header_lines( $atts['headers'] ?? [] ),
			static fn ( string $line ): bool => 1 !== preg_match( '/^\s*b?cc\s*:/i', $line )
		)
	);

	return $atts;
}

/**
 * Prepare a message for where mail is going.
 *
 * Mail for the test inbox is redirected there and its subject is marked
 * `[Test]`, so it is never mistaken for a real enquiry. Blocked mail is
 * stopped before it is sent, and also loses its recipients, so a mail plugin
 * that sends without checking for the block still can't reach anyone. Live
 * mail is left as it is.
 *
 * @param array<string,mixed> $atts        `wp_mail()` arguments.
 * @param string              $destination `live`, `test` or `blocked`, from `jmc_mail_destination()`.
 * @param string              $test_to     Test inbox.
 *
 * @return array<string,mixed> The arguments to send.
 */
function jmc_mail_prepare( array $atts, string $destination, string $test_to ): array {
	if ( 'blocked' === $destination ) {
		return jmc_mail_redirect( $atts, '' );
	}

	if ( 'test' !== $destination ) {
		return $atts;
	}

	$atts            = jmc_mail_redirect( $atts, $test_to );
	$atts['subject'] = '[Test] ' . ( is_string( $atts['subject'] ?? null ) ? $atts['subject'] : '' );

	return $atts;
}

/**
 * Mask every email address in a piece of text, such as an SMTP error.
 *
 * @param string $text Text.
 *
 * @return string The text on one line with addresses masked, at most 300 characters.
 */
function jmc_mail_mask_text( string $text ): string {
	$text = (string) preg_replace_callback(
		'/[^\s<>"\'(),;:@]+@[^\s<>"\'(),;:@]+/u',
		static fn ( array $matches ): string => jmc_mask_email( $matches[0] ),
		$text
	);

	return mb_substr( trim( (string) preg_replace( '/\s+/', ' ', $text ) ), 0, 300 );
}

/**
 * Mask an email address for display, e.g. `alex@example.com` → `a***@example.com`.
 *
 * Accepts `Name <address>` and keeps only the masked address.
 *
 * @param string $email Email address.
 *
 * @return string The masked address, or `***` when it isn't an address.
 */
function jmc_mask_email( string $email ): string {
	if ( 1 === preg_match( '/<([^>]*)>/', $email, $matches ) ) {
		$email = $matches[1];
	}

	$email = trim( $email );
	$at    = strrpos( $email, '@' );

	if ( false === $at || 0 === $at ) {
		return '***';
	}

	return mb_substr( $email, 0, 1 ) . '***' . substr( $email, $at );
}

/**
 * Mask every recipient of a message.
 *
 * @param mixed $to Recipients as a comma-separated string or a list.
 *
 * @return string Masked recipients, comma-separated.
 */
function jmc_mask_recipients( mixed $to ): string {
	$recipients = is_array( $to ) ? $to : explode( ',', is_string( $to ) ? $to : '' );
	$recipients = array_filter(
		$recipients,
		static fn ( mixed $recipient ): bool => is_string( $recipient ) && '' !== trim( $recipient )
	);

	return implode( ', ', array_map( 'jmc_mask_email', $recipients ) );
}

/**
 * Choose the subject recorded in the delivery log.
 *
 * Uses the `X-JMC-Log-Subject` header when the message has one, so subjects
 * holding personal data (such as an enquirer's name) are never stored.
 *
 * @param mixed $subject Message subject.
 * @param mixed $headers `wp_mail()` headers.
 *
 * @return string Subject for the log, at most 150 characters.
 */
function jmc_mail_log_subject( mixed $subject, mixed $headers ): string {
	$label = is_string( $subject ) ? $subject : '';

	foreach ( jmc_mail_header_lines( $headers ) as $line ) {
		$parts = explode( ':', $line, 2 );

		if ( 2 === count( $parts ) && 0 === strcasecmp( trim( $parts[0] ), JMC_MAIL_LOG_SUBJECT_HEADER ) ) {
			$label = $parts[1];
			break;
		}
	}

	return mb_substr( trim( (string) preg_replace( '/\s+/', ' ', $label ) ), 0, 150 );
}

/**
 * Read the delivery log, dropping malformed and expired entries.
 *
 * @param mixed $log     Stored log.
 * @param int   $now     Current Unix time.
 * @param int   $max_age Seconds an entry is kept; 0 keeps entries forever.
 *
 * @return list<array{time: int, to: string, subject: string, outcome: string, error: string}> Entries, newest first.
 */
function jmc_mail_log_entries( mixed $log, int $now, int $max_age ): array {
	$entries = [];

	foreach ( is_array( $log ) ? $log : [] as $entry ) {
		if (
			! is_array( $entry )
			|| ! is_int( $entry['time'] ?? null )
			|| ! in_array( $entry['outcome'] ?? null, JMC_MAIL_OUTCOMES, true )
			|| ( $max_age > 0 && $entry['time'] < $now - $max_age )
		) {
			continue;
		}

		$entries[] = [
			'time'    => $entry['time'],
			'to'      => is_string( $entry['to'] ?? null ) ? $entry['to'] : '',
			'subject' => is_string( $entry['subject'] ?? null ) ? $entry['subject'] : '',
			'outcome' => $entry['outcome'],
			'error'   => is_string( $entry['error'] ?? null ) ? $entry['error'] : '',
		];
	}

	usort( $entries, static fn ( array $a, array $b ): int => $b['time'] <=> $a['time'] );

	return $entries;
}

/**
 * Add a delivery attempt to the log.
 *
 * Expired and malformed entries are dropped and the log is capped, keeping
 * the newest entries.
 *
 * @param mixed                                                                         $log         Stored log.
 * @param array{time: int, to: string, subject: string, outcome: string, error: string} $entry       New entry.
 * @param int                                                                           $now         Current Unix time.
 * @param int                                                                           $max_age     Seconds an entry is kept; 0 keeps entries forever.
 * @param int                                                                           $max_entries Most entries kept.
 *
 * @return list<array{time: int, to: string, subject: string, outcome: string, error: string}> The new log, newest first.
 */
function jmc_mail_log_add(
	mixed $log,
	array $entry,
	int $now,
	int $max_age,
	int $max_entries = JMC_MAIL_LOG_MAX_ENTRIES
): array {
	$entries = jmc_mail_log_entries(
		log: array_merge( [ $entry ], is_array( $log ) ? $log : [] ),
		now: $now,
		max_age: $max_age
	);

	return array_slice( $entries, 0, max( 0, $max_entries ) );
}
