<?php
/**
 * Mail helper tests.
 *
 * @package JMC_Theme
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Verify the SMTP settings, environment recipient guard, masking and delivery log.
 */
final class MailHelperTest extends TestCase {

	private const NOW = 1893456000;

	private const DAY = 86400;

	/**
	 * A complete set of mail constants.
	 *
	 * @param array<string,mixed> $overrides Constants to replace.
	 *
	 * @return array<string,mixed>
	 */
	private static function constants( array $overrides = [] ): array {
		return array_replace(
			[
				'JMC_SMTP_HOST'       => 'smtp.example.com',
				'JMC_SMTP_PORT'       => 2525,
				'JMC_SMTP_ENCRYPTION' => 'tls',
				'JMC_SMTP_USERNAME'   => 'mailer',
				'JMC_SMTP_PASSWORD'   => 'app password',
				'JMC_MAIL_FROM'       => 'website@example.com',
				'JMC_MAIL_FROM_NAME'  => 'AMC Electrical',
			],
			$overrides
		);
	}

	/**
	 * A log entry.
	 *
	 * @param int    $time    Unix time.
	 * @param string $outcome Outcome.
	 *
	 * @return array{time: int, to: string, subject: string, outcome: string, error: string}
	 */
	private static function entry( int $time, string $outcome = 'sent' ): array {
		return [
			'time'    => $time,
			'to'      => 'a***@example.com',
			'subject' => 'Test',
			'outcome' => $outcome,
			'error'   => '',
		];
	}

	/**
	 * Complete constants give the SMTP settings.
	 */
	public function test_smtp_settings_from_complete_constants(): void {
		self::assertSame(
			[
				'host'       => 'smtp.example.com',
				'port'       => 2525,
				'encryption' => 'tls',
				'username'   => 'mailer',
				'password'   => 'app password',
				'from'       => 'website@example.com',
				'from_name'  => 'AMC Electrical',
			],
			jmc_smtp_settings( self::constants() )
		);
	}

	/**
	 * Missing or empty required constants fall back to the host's mailer.
	 *
	 * @dataProvider missing_constant_provider
	 *
	 * @param array<string,mixed> $overrides Constants to replace.
	 */
	public function test_smtp_settings_are_null_when_incomplete( array $overrides ): void {
		$constants = array_filter( self::constants( $overrides ), static fn ( mixed $value ): bool => null !== $value );

		self::assertNull( jmc_smtp_settings( $constants ) );
	}

	/**
	 * Incomplete constant sets.
	 *
	 * @return array<string, array{0: array<string,mixed>}>
	 */
	public static function missing_constant_provider(): array {
		return [
			'no constants'    => [ array_fill_keys( array_keys( self::constants() ), null ) ],
			'no host'         => [ [ 'JMC_SMTP_HOST' => null ] ],
			'empty host'      => [ [ 'JMC_SMTP_HOST' => '  ' ] ],
			'no username'     => [ [ 'JMC_SMTP_USERNAME' => null ] ],
			'no password'     => [ [ 'JMC_SMTP_PASSWORD' => '' ] ],
			'no from address' => [ [ 'JMC_MAIL_FROM' => null ] ],
			'invalid from'    => [ [ 'JMC_MAIL_FROM' => 'website' ] ],
			'array host'      => [ [ 'JMC_SMTP_HOST' => [ 'smtp.example.com' ] ] ],
		];
	}

	/**
	 * The port and encryption fall back to 2525 and STARTTLS.
	 *
	 * @dataProvider port_encryption_provider
	 *
	 * @param array<string,mixed> $overrides  Constants to replace.
	 * @param int                 $port       Expected port.
	 * @param string              $encryption Expected encryption.
	 */
	public function test_smtp_port_and_encryption_defaults( array $overrides, int $port, string $encryption ): void {
		$constants = array_filter( self::constants( $overrides ), static fn ( mixed $value ): bool => null !== $value );
		$settings  = jmc_smtp_settings( $constants );

		self::assertNotNull( $settings );
		self::assertSame( $port, $settings['port'] );
		self::assertSame( $encryption, $settings['encryption'] );
	}

	/**
	 * Port and encryption values.
	 *
	 * @return array<string, array{0: array<string,mixed>, 1: int, 2: string}>
	 */
	public static function port_encryption_provider(): array {
		return [
			'omitted'            => [
				[
					'JMC_SMTP_PORT'       => null,
					'JMC_SMTP_ENCRYPTION' => null,
				],
				2525,
				'tls',
			],
			'ssl on 465'         => [
				[
					'JMC_SMTP_PORT'       => 465,
					'JMC_SMTP_ENCRYPTION' => 'SSL',
				],
				465,
				'ssl',
			],
			'port as string'     => [ [ 'JMC_SMTP_PORT' => '2587' ], 2587, 'tls' ],
			'port out of range'  => [ [ 'JMC_SMTP_PORT' => 70000 ], 2525, 'tls' ],
			'port not a number'  => [ [ 'JMC_SMTP_PORT' => 'smtp' ], 2525, 'tls' ],
			'unknown encryption' => [ [ 'JMC_SMTP_ENCRYPTION' => 'none' ], 2525, 'tls' ],
		];
	}

	/**
	 * Line breaks can't be injected into the From name.
	 */
	public function test_from_name_is_a_single_line(): void {
		$settings = jmc_smtp_settings( self::constants( [ 'JMC_MAIL_FROM_NAME' => "AMC\r\nBcc: x@example.com" ] ) );

		self::assertSame( 'AMC Bcc: x@example.com', $settings['from_name'] ?? null );
	}

	/**
	 * Production sends to real recipients unless test mode is on; elsewhere mail
	 * goes to the test inbox or nowhere, whatever test mode says.
	 *
	 * @dataProvider destination_provider
	 *
	 * @param string $environment Environment type.
	 * @param string $test_to     Test inbox.
	 * @param bool   $test_mode   Whether production test mode is on.
	 * @param string $expected    Expected destination.
	 */
	public function test_mail_destination( string $environment, string $test_to, bool $test_mode, string $expected ): void {
		self::assertSame( $expected, jmc_mail_destination( $environment, $test_to, $test_mode ) );
	}

	/**
	 * Environments, test inboxes and test mode.
	 *
	 * @return array<string, array{0: string, 1: string, 2: bool, 3: string}>
	 */
	public static function destination_provider(): array {
		return [
			'production'                         => [ 'production', '', false, 'live' ],
			'production with test inbox'         => [ 'production', 'test@example.com', false, 'live' ],
			'production test mode'               => [ 'production', 'test@example.com', true, 'test' ],
			'production test mode without inbox' => [ 'production', '', true, 'live' ],
			'production test mode invalid inbox' => [ 'production', 'test', true, 'live' ],
			'staging with test inbox'            => [ 'staging', 'test@example.com', false, 'test' ],
			'development with test inbox'        => [ 'development', 'test@example.com', false, 'test' ],
			'local with test inbox'              => [ 'local', 'test@example.com', false, 'test' ],
			'staging without test inbox'         => [ 'staging', '', false, 'blocked' ],
			'staging test mode without inbox'    => [ 'staging', '', true, 'blocked' ],
			'staging with invalid inbox'         => [ 'staging', 'not-an-address', false, 'blocked' ],
			'unknown environment'                => [ '', '', false, 'blocked' ],
		];
	}

	/**
	 * Test mode is on only until its end time, and never for longer than one period.
	 *
	 * @dataProvider mode_provider
	 *
	 * @param mixed $stored   Stored end time.
	 * @param int   $expected Expected end time, or 0 when off.
	 */
	public function test_mail_test_mode_until( mixed $stored, int $expected ): void {
		self::assertSame( $expected, jmc_mail_test_mode_until( $stored, self::NOW ) );
	}

	/**
	 * Stored end times.
	 *
	 * @return array<string, array{0: mixed, 1: int}>
	 */
	public static function mode_provider(): array {
		return [
			'never started'        => [ false, 0 ],
			'running'              => [ self::NOW + 600, self::NOW + 600 ],
			'just started'         => [ self::NOW + 3600, self::NOW + 3600 ],
			'stored as a string'   => [ (string) ( self::NOW + 60 ), self::NOW + 60 ],
			'ended now'            => [ self::NOW, 0 ],
			'ended earlier'        => [ self::NOW - 1, 0 ],
			'clock slightly ahead' => [ self::NOW + 3700, self::NOW + 3700 ],
			'longer than allowed'  => [ self::NOW + 3901, 0 ],
			'not a time'           => [ 'soon', 0 ],
		];
	}

	/**
	 * The constant wins over the setting, and neither may be the business inbox.
	 *
	 * @dataProvider inbox_provider
	 *
	 * @param mixed                             $constant `JMC_MAIL_TEST_TO`, or null when undefined.
	 * @param mixed                             $setting  Saved test inbox.
	 * @param array{to: string, source: string} $expected Resolved inbox.
	 */
	public function test_mail_test_inbox( mixed $constant, mixed $setting, array $expected ): void {
		self::assertSame( $expected, jmc_mail_test_inbox( $constant, $setting, 'Office@AMC.example' ) );
	}

	/**
	 * Constant and setting combinations.
	 *
	 * @return array<string, array{0: mixed, 1: mixed, 2: array{to: string, source: string}}>
	 */
	public static function inbox_provider(): array {
		return [
			'neither'                    => [
				null,
				'',
				[
					'to'     => '',
					'source' => 'none',
				],
			],
			'setting only'               => [
				null,
				' dev@example.com ',
				[
					'to'     => 'dev@example.com',
					'source' => 'setting',
				],
			],
			'constant only'              => [
				'qa@example.com',
				'',
				[
					'to'     => 'qa@example.com',
					'source' => 'constant',
				],
			],
			'constant wins over setting' => [
				'qa@example.com',
				'dev@example.com',
				[
					'to'     => 'qa@example.com',
					'source' => 'constant',
				],
			],
			'invalid constant blocks'    => [
				'qa',
				'dev@example.com',
				[
					'to'     => '',
					'source' => 'constant',
				],
			],
			'invalid setting'            => [
				null,
				'dev',
				[
					'to'     => '',
					'source' => 'none',
				],
			],
			'malformed setting'          => [
				null,
				[ 'dev@example.com' ],
				[
					'to'     => '',
					'source' => 'none',
				],
			],
			'setting is business inbox'  => [
				null,
				'office@amc.example',
				[
					'to'     => '',
					'source' => 'setting',
				],
			],
			'constant is business inbox' => [
				'OFFICE@amc.example',
				'',
				[
					'to'     => '',
					'source' => 'constant',
				],
			],
		];
	}

	/**
	 * Without a business email address, any valid test inbox is accepted.
	 */
	public function test_mail_test_inbox_without_business_email(): void {
		self::assertSame(
			[
				'to'     => 'dev@example.com',
				'source' => 'setting',
			],
			jmc_mail_test_inbox( null, 'dev@example.com', '' )
		);
	}

	/**
	 * Redirected mail goes only to the test inbox, keeping Reply-To.
	 *
	 * @dataProvider redirect_headers_provider
	 *
	 * @param mixed $headers Original headers.
	 */
	public function test_redirect_replaces_recipients_and_drops_copies( mixed $headers ): void {
		$atts = jmc_mail_redirect(
			[
				'to'          => [ 'business@example.com', 'owner@example.com' ],
				'subject'     => 'New enquiry',
				'message'     => 'Body',
				'headers'     => $headers,
				'attachments' => [],
			],
			'test@example.com'
		);

		self::assertSame( 'test@example.com', $atts['to'] );
		self::assertSame(
			[ 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: "Alex" <alex@example.com>' ],
			$atts['headers']
		);
		self::assertSame( 'New enquiry', $atts['subject'] );
		self::assertSame( 'Body', $atts['message'] );
	}

	/**
	 * Headers as an array and as a string.
	 *
	 * @return array<string, array{0: mixed}>
	 */
	public static function redirect_headers_provider(): array {
		$lines = [
			'Content-Type: text/plain; charset=UTF-8',
			'Cc: copy@example.com',
			'Reply-To: "Alex" <alex@example.com>',
			'BCC : hidden@example.com',
		];

		return [
			'array'  => [ $lines ],
			'string' => [ implode( "\r\n", $lines ) . "\r\n" ],
		];
	}

	/**
	 * Redirecting a message without headers gives an empty header list.
	 */
	public function test_redirect_without_headers(): void {
		self::assertSame( [], jmc_mail_redirect( [ 'to' => 'a@example.com' ], 'test@example.com' )['headers'] );
	}

	/**
	 * Addresses are masked down to their first character and domain.
	 *
	 * @dataProvider mask_provider
	 *
	 * @param mixed  $to       Recipients.
	 * @param string $expected Masked recipients.
	 */
	public function test_mask_recipients( mixed $to, string $expected ): void {
		self::assertSame( $expected, jmc_mask_recipients( $to ) );
	}

	/**
	 * Recipients and their masks.
	 *
	 * @return array<string, array{0: mixed, 1: string}>
	 */
	public static function mask_provider(): array {
		return [
			'single address'       => [ 'alex@example.com', 'a***@example.com' ],
			'named address'        => [ 'Alex Smith <alex@example.com>', 'a***@example.com' ],
			'comma-separated'      => [ 'alex@example.com, sam@example.org', 'a***@example.com, s***@example.org' ],
			'list'                 => [ [ 'alex@example.com', 'sam@example.org' ], 'a***@example.com, s***@example.org' ],
			'not an address'       => [ 'alex', '***' ],
			'starts with at'       => [ '@example.com', '***' ],
			'empty'                => [ '', '' ],
			'not a string or list' => [ 42, '' ],
		];
	}

	/**
	 * The log subject header replaces subjects that hold personal data.
	 */
	public function test_log_subject_uses_header_label(): void {
		self::assertSame(
			'New enquiry #12',
			jmc_mail_log_subject(
				'[AMC] New enquiry from Alex Smith',
				[ 'Reply-To: alex@example.com', 'x-jmc-log-subject:  New enquiry #12 ' ]
			)
		);
	}

	/**
	 * Without the header, the subject is logged on one line and truncated.
	 */
	public function test_log_subject_falls_back_to_subject(): void {
		self::assertSame( 'Password reset', jmc_mail_log_subject( "Password\nreset", '' ) );
		self::assertSame( 150, mb_strlen( jmc_mail_log_subject( str_repeat( 'é', 200 ), [] ) ) );
		self::assertSame( '', jmc_mail_log_subject( null, null ) );
	}

	/**
	 * New entries go first and the log keeps only the newest entries.
	 */
	public function test_log_is_capped_to_the_newest_entries(): void {
		$log = [];

		for ( $i = 1; $i <= 5; $i++ ) {
			$log = jmc_mail_log_add(
				log: $log,
				entry: self::entry( self::NOW + $i ),
				now: self::NOW + $i,
				max_age: 365 * self::DAY,
				max_entries: 3
			);
		}

		self::assertSame( [ self::NOW + 5, self::NOW + 4, self::NOW + 3 ], array_column( $log, 'time' ) );
	}

	/**
	 * The default cap is 50 entries.
	 */
	public function test_log_default_cap(): void {
		$log = array_map( static fn ( int $i ): array => self::entry( self::NOW - $i ), range( 1, 60 ) );

		self::assertCount( 50, jmc_mail_log_add( $log, self::entry( self::NOW ), self::NOW, 0 ) );
	}

	/**
	 * Entries older than the retention period expire.
	 */
	public function test_log_entries_expire(): void {
		$log = [
			self::entry( self::NOW - 400 * self::DAY ),
			self::entry( self::NOW - 365 * self::DAY ),
			self::entry( self::NOW - self::DAY, 'failed' ),
		];

		self::assertSame(
			[ self::NOW, self::NOW - self::DAY, self::NOW - 365 * self::DAY ],
			array_column( jmc_mail_log_add( $log, self::entry( self::NOW ), self::NOW, 365 * self::DAY ), 'time' )
		);
		self::assertCount( 1, jmc_mail_log_entries( $log, self::NOW, 30 * self::DAY ) );
		self::assertCount( 3, jmc_mail_log_entries( $log, self::NOW, 0 ) );
	}

	/**
	 * Malformed stored logs and entries are ignored.
	 */
	public function test_log_ignores_malformed_entries(): void {
		self::assertSame( [], jmc_mail_log_entries( 'corrupt', self::NOW, 0 ) );

		$entries = jmc_mail_log_entries(
			[
				'not an entry',
				[ 'outcome' => 'sent' ],
				[
					'time'    => '1893456000',
					'outcome' => 'sent',
				],
				[
					'time'    => self::NOW,
					'outcome' => 'delivered',
				],
				[
					'time'    => self::NOW,
					'outcome' => 'blocked',
					'to'      => [ 'x' ],
				],
			],
			self::NOW,
			0
		);

		self::assertSame(
			[
				[
					'time'    => self::NOW,
					'to'      => '',
					'subject' => '',
					'outcome' => 'blocked',
					'error'   => '',
				],
			],
			$entries
		);
	}

	/**
	 * Headers keyed by name, as wp_mail's hooks pass them, become lines.
	 */
	public function test_header_lines_from_named_headers(): void {
		self::assertSame(
			[ 'Content-Type: text/plain', 'X-JMC-Log-Subject: New enquiry #12' ],
			jmc_mail_header_lines(
				[
					'Content-Type'      => 'text/plain',
					'Empty'             => ' ',
					'X-JMC-Log-Subject' => 'New enquiry #12',
				]
			)
		);
		self::assertSame( 'New enquiry #12', jmc_mail_log_subject( 'From Alex', [ 'X-JMC-Log-Subject' => 'New enquiry #12' ] ) );
	}

	/**
	 * Mail for the test inbox is redirected and marked; other mail is untouched.
	 */
	public function test_prepare_redirects_only_test_mail(): void {
		$atts = [
			'to'      => 'business@example.com',
			'subject' => 'New enquiry',
			'headers' => [ 'Cc: copy@example.com', 'Reply-To: alex@example.com' ],
		];

		$test = jmc_mail_prepare( $atts, 'test', 'qa@example.com' );

		self::assertSame( 'qa@example.com', $test['to'] );
		self::assertSame( '[Test] New enquiry', $test['subject'] );
		self::assertSame( [ 'Reply-To: alex@example.com' ], $test['headers'] );
		self::assertSame( $atts, jmc_mail_prepare( $atts, 'live', 'qa@example.com' ) );
	}

	/**
	 * Blocked mail has no recipients left, in case a mail plugin ignores the block.
	 */
	public function test_prepare_strips_blocked_recipients(): void {
		$blocked = jmc_mail_prepare(
			[
				'to'      => 'business@example.com',
				'subject' => 'New enquiry',
				'headers' => "Cc: copy@example.com\nBCC: hidden@example.com\nReply-To: alex@example.com",
			],
			'blocked',
			''
		);

		self::assertSame( '', $blocked['to'] );
		self::assertSame( 'New enquiry', $blocked['subject'] );
		self::assertSame( [ 'Reply-To: alex@example.com' ], $blocked['headers'] );
	}

	/**
	 * Addresses in error text are masked and the text is kept short.
	 */
	public function test_mask_text(): void {
		self::assertSame(
			'SMTP Error: The following recipients failed: o***@amc.example (<a***@example.com>)',
			jmc_mail_mask_text( "SMTP Error: The following recipients failed: office@amc.example\n(<alex@example.com>)" )
		);
		self::assertSame( 'Could not connect to SMTP host.', jmc_mail_mask_text( ' Could not connect to SMTP host. ' ) );
		self::assertSame( 300, mb_strlen( jmc_mail_mask_text( str_repeat( 'x ', 400 ) ) ) );
	}
}
