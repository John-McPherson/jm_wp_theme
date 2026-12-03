import { evalWithArgs } from './wp-cli';

/**
 * Domain of every email address the E2E suite submits, so the enquiries it
 * stores can be found and deleted without touching anyone else's.
 */
export const E2E_ENQUIRY_DOMAIN = 'e2e.example.com';

/** An enquiry as stored in WordPress. */
export type StoredEnquiry = {
	id: number;
	postStatus: string;
	/** Delivery status: `accepted`, `sent`, `failed` or `spam`. */
	status: string;
	values: Record< string, string >;
};

/** A message recorded by the E2E mail-capture mu-plugin. */
export type CapturedMail = {
	to: string;
	subject: string;
	message: string;
	headers: string[];
};

/**
 * Parse the JSON printed on the last line of a `wp eval` command.
 *
 * @param stdout Command output.
 */
function lastLineJson< T >( stdout: string ): T {
	return JSON.parse( stdout.split( '\n' ).at( -1 ) ?? 'null' ) as T;
}

/**
 * The enquiries stored for an email address, newest first.
 *
 * @param email Enquirer's email address.
 */
export async function getEnquiries(
	email: string
): Promise< StoredEnquiry[] > {
	const stdout = await evalWithArgs(
		[
			'$ids = get_posts( [',
			'"post_type" => JMC_ENQUIRY_POST_TYPE, "post_status" => "any",',
			'"posts_per_page" => -1, "fields" => "ids",',
			'"meta_key" => JMC_ENQUIRY_EMAIL_META, "meta_value" => strtolower( $args ),',
			'] );',
			'echo wp_json_encode( array_map( fn ( $id ) => [',
			'"id" => $id, "postStatus" => get_post_status( $id ),',
			'"status" => jmc_get_enquiry_status( $id ),',
			'"values" => (object) jmc_get_enquiry_values( $id ),',
			'], $ids ) );',
		].join( ' ' ),
		email
	);

	return lastLineJson< StoredEnquiry[] >( stdout );
}

/**
 * Delete every enquiry submitted from an address at `E2E_ENQUIRY_DOMAIN`,
 * including any left behind by an interrupted run.
 */
export async function deleteE2eEnquiries(): Promise< void > {
	await evalWithArgs(
		[
			'$ids = get_posts( [',
			'"post_type" => JMC_ENQUIRY_POST_TYPE, "post_status" => "any",',
			'"posts_per_page" => -1, "fields" => "ids",',
			'"meta_query" => [ [ "key" => JMC_ENQUIRY_EMAIL_META, "value" => "@" . $args, "compare" => "LIKE" ] ],',
			'] );',
			'foreach ( $ids as $id ) { wp_delete_post( $id, true ); }',
		].join( ' ' ),
		E2E_ENQUIRY_DOMAIN
	);
}

/**
 * Forget every visitor's recent submissions, so the suite's own enquiries
 * (all from the same address) never reach the hourly rate limit.
 */
export async function resetEnquiryRateLimit(): Promise< void > {
	await evalWithArgs(
		[
			'global $wpdb;',
			'$names = $wpdb->get_col( $wpdb->prepare(',
			'"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",',
			'$wpdb->esc_like( "_transient_" . $args ) . "%"',
			') );',
			'foreach ( $names as $name ) { delete_transient( substr( $name, strlen( "_transient_" ) ) ); }',
		].join( ' ' ),
		'jmc_enquiry_rate_'
	);
}

/**
 * Whether the mail-capture mu-plugin is loaded, so no test can send email.
 */
export async function isMailCaptureActive(): Promise< boolean > {
	const stdout = await evalWithArgs(
		'echo wp_json_encode( defined( "JMC_E2E_MAIL_OPTION" ) );',
		null
	);

	return lastLineJson< boolean >( stdout );
}

/**
 * Messages captured since the last `clearCapturedMail()`, oldest first.
 */
export async function getCapturedMail(): Promise< CapturedMail[] > {
	const stdout = await evalWithArgs(
		'echo wp_json_encode( array_values( (array) get_option( JMC_E2E_MAIL_OPTION, [] ) ) );',
		null
	);

	return lastLineJson< CapturedMail[] >( stdout );
}

/**
 * Forget the captured messages.
 */
export async function clearCapturedMail(): Promise< void > {
	await evalWithArgs( 'delete_option( JMC_E2E_MAIL_OPTION );', null );
}
