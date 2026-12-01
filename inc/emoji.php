<?php
/**
 * Remove WordPress's emoji detection script and styles.
 *
 * Current browsers render emoji natively, so core's detection script, its
 * inline styles, the TinyMCE emoji plugin and the emoji CDN resource hint are
 * overhead on every page. The feed and email filters that swap emoji for
 * images are left alone: they don't load anything on the site.
 *
 * @package JMC_Theme
 */

declare(strict_types=1);

/**
 * Unhook core's emoji script and styles.
 *
 * Runs on `init` for the front end and on `admin_init` for the dashboard,
 * because core adds its admin hooks after the theme has loaded.
 *
 * @return void
 */
function jmc_disable_emoji(): void {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'embed_head', 'print_emoji_detection_script' );

	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'enqueue_embed_scripts', 'wp_enqueue_emoji_styles' );

	// Retained by core for backwards compatibility.
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
}

/**
 * Remove the emoji plugin from the classic editor.
 *
 * @param array<int, string> $plugins TinyMCE plugin names.
 *
 * @return array<int, string> Plugin names without `wpemoji`.
 */
function jmc_remove_emoji_tinymce_plugin( array $plugins ): array {
	return array_values( array_diff( $plugins, [ 'wpemoji' ] ) );
}

/**
 * Remove the emoji CDN from the DNS prefetch resource hints.
 *
 * @param array<int, string|array<string, string>> $urls          URLs, or attribute arrays with an `href`, to print.
 * @param string                                   $relation_type Relation type the URLs are printed for.
 *
 * @return array<int, string|array<string, string>> URLs without the emoji CDN.
 */
function jmc_remove_emoji_dns_prefetch( array $urls, string $relation_type ): array {
	if ( 'dns-prefetch' !== $relation_type ) {
		return $urls;
	}

	return array_values(
		array_filter(
			$urls,
			static function ( string|array $url ): bool {
				$href = is_array( $url ) ? (string) ( $url['href'] ?? '' ) : $url;

				return ! str_contains( $href, 's.w.org/images/core/emoji' );
			}
		)
	);
}

add_action( 'init', 'jmc_disable_emoji' );
add_action( 'admin_init', 'jmc_disable_emoji' );
add_filter( 'tiny_mce_plugins', 'jmc_remove_emoji_tinymce_plugin' );
add_filter( 'wp_resource_hints', 'jmc_remove_emoji_dns_prefetch', 10, 2 );
