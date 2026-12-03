<?php
/**
 * Plugin Name: JMC E2E mail capture
 * Description: Records every email the E2E site would send and sends none.
 *
 * Loaded only in the `wp-env` site, which maps `tests/e2e/mu-plugins` to
 * `wp-content/mu-plugins` (see `.wp-env.json`); it is never packaged with
 * the theme. It hooks `pre_wp_mail`, which runs after the theme's `wp_mail`
 * routing filter, so a captured message shows where the theme sent it (the
 * test inbox, with a `[Test]` subject). Mail the theme blocks is left
 * blocked. Specs read and clear the captured messages with WP-CLI
 * (`tests/e2e/helpers/enquiries.ts`).
 *
 * @package JMC_Theme
 */

declare(strict_types=1);

/**
 * Option holding the captured messages, oldest first.
 */
const JMC_E2E_MAIL_OPTION = 'jmc_e2e_mail';

add_filter(
	'pre_wp_mail',
	function ( mixed $result, array $atts ): mixed {
		// Another filter already decided, such as the theme blocking the message.
		if ( null !== $result ) {
			return $result;
		}

		$headers = $atts['headers'] ?? [];
		$headers = is_array( $headers ) ? $headers : explode( "\n", str_replace( "\r\n", "\n", (string) $headers ) );

		$messages   = (array) get_option( JMC_E2E_MAIL_OPTION, [] );
		$messages[] = [
			'to'      => is_array( $atts['to'] ?? null ) ? implode( ', ', $atts['to'] ) : (string) ( $atts['to'] ?? '' ),
			'subject' => (string) ( $atts['subject'] ?? '' ),
			'message' => (string) ( $atts['message'] ?? '' ),
			'headers' => array_values( array_filter( array_map( 'trim', array_map( 'strval', $headers ) ) ) ),
		];

		update_option( JMC_E2E_MAIL_OPTION, $messages, false );

		// Report success without sending, as a mail plugin that delivers the message itself would.
		return true;
	},
	10,
	2
);
