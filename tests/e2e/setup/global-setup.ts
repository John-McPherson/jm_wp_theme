import { isMailCaptureActive } from '../helpers/enquiries';
import { clearPhpLog, PHP_LOG_PATH, readPhpLog } from '../helpers/php-log';
import { runWpCli } from '../helpers/wp-cli';

const MARKER = 'jmc-e2e: PHP debug log check';

/**
 * Confirms WordPress writes PHP errors where the suite reads them, then
 * empties the log so the run starts clean, and confirms the mail-capture
 * mu-plugin is loaded.
 *
 * Without this, a missing or misconfigured log would let every PHP check pass
 * silently, and a missing mu-plugin would let a test try to send real email.
 */
export default async function globalSetup(): Promise< void > {
	clearPhpLog();

	await runWpCli( [ 'eval', `error_log( ${ JSON.stringify( MARKER ) } );` ] );

	if ( ! readPhpLog().includes( MARKER ) ) {
		throw new Error(
			[
				`WordPress did not write to the PHP debug log at ${ PHP_LOG_PATH }.`,
				'Check that .wp-env.json sets WP_DEBUG_LOG and maps wp-content/jmc-e2e-logs to artifacts/e2e/php,',
				'then restart the environment with `npm run env:start`.',
			].join( '\n' )
		);
	}

	clearPhpLog();

	if ( ! ( await isMailCaptureActive() ) ) {
		throw new Error(
			[
				'The E2E mail-capture mu-plugin is not loaded, so tests could send real email.',
				'Check that .wp-env.json maps wp-content/mu-plugins to tests/e2e/mu-plugins,',
				'then restart the environment with `npm run env:start`.',
			].join( '\n' )
		);
	}
}
