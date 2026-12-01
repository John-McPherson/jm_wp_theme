<?php
/**
 * Preload the body font.
 *
 * WordPress prints the theme.json `@font-face` rules near the end of
 * `<head>`, and the browser only requests a face once a rendered element
 * needs it. Preloading the regular body face starts that download with the
 * stylesheet, so body text above the fold swaps in sooner. Only one face is
 * preloaded: each preload competes with the hero image for bandwidth.
 *
 * The URL must match the `src` WordPress resolves from theme.json, or the
 * browser downloads the file twice.
 *
 * @package JMC_Theme
 */

declare(strict_types=1);

/**
 * Build the font preload link tag.
 *
 * @return string Escaped link tag.
 */
function jmc_get_font_preload_links(): string {
	return sprintf(
		'<link %s>' . "\n",
		jmc_get_the_attributes(
			[
				'rel'         => 'preload',
				'href'        => get_theme_file_uri( 'build/assets/fonts/SourceSans3-Regular.woff2' ),
				'as'          => 'font',
				'type'        => 'font/woff2',
				// Fonts are always fetched in CORS mode, so the preload must be too.
				'crossorigin' => 'anonymous',
			]
		)
	);
}

/**
 * Print the font preload link tag.
 *
 * @return void
 */
function jmc_print_font_preloads(): void {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes are escaped by jmc_get_the_attributes().
	echo jmc_get_font_preload_links();
}

// Early in `<head>`, ahead of the stylesheets.
add_action( 'wp_head', 'jmc_print_font_preloads', 1 );
