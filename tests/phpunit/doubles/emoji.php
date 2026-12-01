<?php
/**
 * WordPress test doubles for the emoji tests.
 *
 * `remove_action()` records its calls in `$GLOBALS['jmc_test_removed_actions']`.
 * Doubles are guarded so they never replace a definition supplied elsewhere.
 *
 * @package JMC_Theme
 */

declare(strict_types=1);

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- WordPress test doubles must retain their core names.

if ( ! function_exists( 'remove_action' ) ) {
	/**
	 * Record a removed action.
	 *
	 * @param string $hook_name Action name.
	 * @param string $callback  Callback name.
	 * @param int    $priority  Priority.
	 *
	 * @return bool Always true.
	 */
	function remove_action( string $hook_name, string $callback, int $priority = 10 ): bool {
		$GLOBALS['jmc_test_removed_actions'][ $hook_name ][] = [ $callback, $priority ];

		return true;
	}
}
