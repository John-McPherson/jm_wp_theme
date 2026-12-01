<?php
/**
 * Theme font tests.
 *
 * @package JMC_Theme
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 3 ) . '/inc/fonts.php';

/**
 * Verify the font preload and that theme.json matches the subset font files.
 */
final class FontsTest extends TestCase {

	/**
	 * Every `fontFace` entry registered in theme.json.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function font_faces(): array {
		$theme = json_decode(
			(string) file_get_contents( dirname( __DIR__, 3 ) . '/theme.json' ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local fixture.
			true,
			512,
			JSON_THROW_ON_ERROR
		);

		$faces = [];

		foreach ( $theme['settings']['typography']['fontFamilies'] as $family ) {
			foreach ( $family['fontFace'] ?? [] as $face ) {
				$faces[] = $face;
			}
		}

		return $faces;
	}

	/**
	 * The regular body face is preloaded as a CORS font request.
	 */
	public function test_preloads_the_regular_body_font(): void {
		self::assertSame(
			'<link rel="preload" href="https://example.com/wp-content/themes/amc_electrical/build/assets/fonts/SourceSans3-Regular.woff2" as="font" type="font/woff2" crossorigin="anonymous">' . "\n",
			jmc_get_font_preload_links()
		);
	}

	/**
	 * The preload prints early in the front-end head.
	 */
	public function test_hooks_front_end_head_early(): void {
		self::assertContains(
			[ 'jmc_print_font_preloads', 1 ],
			$GLOBALS['jmc_test_actions']['wp_head'] ?? []
		);
	}

	/**
	 * The preloaded file is one theme.json registers, so the browser reuses it.
	 */
	public function test_preloaded_font_is_registered_in_theme_json(): void {
		$sources = array_merge( ...array_column( $this->font_faces(), 'src' ) );

		self::assertContains( 'file:./build/assets/fonts/SourceSans3-Regular.woff2', $sources );
	}

	/**
	 * Every registered face ships in the source assets and declares the subset's range.
	 */
	public function test_font_faces_match_the_subset_files(): void {
		$script = (string) file_get_contents( dirname( __DIR__, 3 ) . '/scripts/fonts/subset.sh' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local fixture.

		self::assertSame( 1, preg_match( "/^UNICODES='([^']+)'/m", $script, $matches ) );

		$faces = $this->font_faces();

		self::assertNotEmpty( $faces );

		foreach ( $faces as $face ) {
			foreach ( $face['src'] as $src ) {
				self::assertFileExists(
					dirname( __DIR__, 3 ) . '/src/assets/fonts/' . basename( $src ),
					$src
				);
			}

			self::assertSame(
				$matches[1],
				str_replace( ' ', '', (string) ( $face['unicodeRange'] ?? '' ) ),
				$face['src'][0]
			);
		}
	}
}
