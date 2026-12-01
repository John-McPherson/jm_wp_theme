<?php
/**
 * Prose block render regression tests.
 *
 * @package JMC_Theme
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Test the prose block render callback.
 */
final class ProseRenderTest extends TestCase {

	private const CONTENT = '<h2 class="jmc-heading">How we use your information</h2>'
		. '<p class="jmc-paragraph">We only use your details to reply to you.</p>'
		. '<ul class="jmc-list jmc-list--bullet"><li class="jmc-list__item">Your name</li></ul>';

	/**
	 * Omitted attributes render the default palette with no ID.
	 */
	public function test_renders_defaults(): void {
		$html = $this->render_prose( [] );

		self::assertSame( '<section class="jmc-section jmc-prose">', $this->section_tag( $html ) );
		self::assertStringNotContainsString( 'jmc-palette--', $html );
		self::assertStringNotContainsString( ' id=', $html );
	}

	/**
	 * The inner blocks sit, unchanged and in order, in one prose column
	 * inside the section container.
	 */
	public function test_wraps_content_in_prose_column(): void {
		$html = $this->render_prose( [] );

		self::assertMatchesRegularExpression(
			'#<section[^>]*>\s*<div class="jmc-section__container">\s*'
				. '<div class="jmc-section__column jmc-prose__content">\s*'
				. preg_quote( self::CONTENT, '#' )
				. '\s*</div>\s*</div>\s*</section>#',
			$html
		);
	}

	/**
	 * Supported palettes add their class.
	 *
	 * @dataProvider palette_provider
	 *
	 * @param string $palette Palette attribute value.
	 * @param string $classes Expected section classes.
	 */
	public function test_applies_palette( string $palette, string $classes ): void {
		$html = $this->render_prose( [ 'palette' => $palette ] );

		self::assertSame( "<section class=\"{$classes}\">", $this->section_tag( $html ) );
	}

	/**
	 * Palette values and the section classes they produce.
	 *
	 * @return array<string, array{string, string}>
	 */
	public function palette_provider(): array {
		return [
			'default'   => [ 'default', 'jmc-section jmc-prose' ],
			'secondary' => [ 'secondary', 'jmc-section jmc-prose jmc-palette--secondary' ],
			'inverse'   => [ 'inverse', 'jmc-section jmc-prose jmc-palette--inverse' ],
		];
	}

	/**
	 * Unsupported or malformed palettes fall back to the default palette.
	 *
	 * @dataProvider malformed_palette_provider
	 *
	 * @param mixed $palette Palette attribute value.
	 */
	public function test_ignores_malformed_palette( mixed $palette ): void {
		$html = $this->render_prose( [ 'palette' => $palette ] );

		self::assertSame( '<section class="jmc-section jmc-prose">', $this->section_tag( $html ) );
		self::assertStringNotContainsString( 'jmc-palette--', $html );
	}

	/**
	 * Palette values that are not supported.
	 *
	 * @return array<string, array{mixed}>
	 */
	public function malformed_palette_provider(): array {
		return [
			'unknown'    => [ 'primary' ],
			'wrong case' => [ 'Inverse' ],
			'empty'      => [ '' ],
			'array'      => [ [ 'inverse' ] ],
			'number'     => [ 1 ],
			'boolean'    => [ true ],
			'null'       => [ null ],
		];
	}

	/**
	 * The anchor and custom classes reach the section.
	 */
	public function test_applies_anchor_and_class_name(): void {
		$html = $this->render_prose(
			[
				'palette'   => 'secondary',
				'anchor'    => 'Your Rights',
				'className' => ' is-legal  is-narrow ',
			]
		);

		self::assertSame(
			'<section class="jmc-section jmc-prose jmc-palette--secondary is-legal is-narrow" id="your-rights">',
			$this->section_tag( $html )
		);
	}

	/**
	 * Empty and malformed anchors and class names add nothing.
	 *
	 * @dataProvider malformed_anchor_provider
	 *
	 * @param mixed $value Anchor and class name value.
	 */
	public function test_ignores_empty_or_malformed_anchor_and_class_name( mixed $value ): void {
		$html = $this->render_prose(
			[
				'anchor'    => $value,
				'className' => $value,
			]
		);

		self::assertSame( '<section class="jmc-section jmc-prose">', $this->section_tag( $html ) );
	}

	/**
	 * Anchor and class name values that add nothing.
	 *
	 * @return array<string, array{mixed}>
	 */
	public function malformed_anchor_provider(): array {
		return [
			'empty'  => [ '' ],
			'array'  => [ [ 'rights' ] ],
			'number' => [ 7 ],
			'null'   => [ null ],
		];
	}

	/**
	 * The anchor and custom classes are sanitised.
	 */
	public function test_sanitises_anchor_and_class_name(): void {
		$html = $this->render_prose(
			[
				'anchor'    => '"><em>Your</em> rights & choices',
				'className' => 'is-legal" onclick="alert(1)',
			]
		);

		self::assertSame(
			'<section class="jmc-section jmc-prose is-legal onclickalert1" id="your-rights-choices">',
			$this->section_tag( $html )
		);
		self::assertStringNotContainsString( '<em>', $html );
	}

	/**
	 * A section whose inner blocks all rendered nothing is omitted.
	 *
	 * @dataProvider empty_content_provider
	 *
	 * @param string $content Rendered inner-block content.
	 */
	public function test_renders_nothing_without_content( string $content ): void {
		self::assertSame( '', $this->render_prose( [ 'palette' => 'inverse' ], $content ) );
	}

	/**
	 * Inner content that holds no markup.
	 *
	 * @return array<string, array{string}>
	 */
	public function empty_content_provider(): array {
		return [
			'empty'      => [ '' ],
			'whitespace' => [ "\n\t  \n" ],
		];
	}

	/**
	 * Return the section's opening tag with its whitespace normalised.
	 *
	 * @param string $html Rendered markup.
	 *
	 * @return string The opening `<section>` tag, or an empty string.
	 */
	private function section_tag( string $html ): string {
		return 1 === preg_match( '#<section\s+([^>]*)>#', $html, $matches )
			? "<section {$matches[1]}>"
			: '';
	}

	/**
	 * Execute the real prose render callback.
	 *
	 * PHP notices and warnings are converted into exceptions so malformed
	 * attributes that trigger them fail the test.
	 *
	 * @param array<string, mixed> $attributes Block attributes to render.
	 * @param string               $content    Rendered inner-block content.
	 *
	 * @throws \Throwable If the render callback throws while generating markup.
	 *
	 * @return string Rendered markup.
	 */
	private function render_prose( array $attributes, string $content = self::CONTENT ): string {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Converts PHP warnings into PHPUnit failures.
		set_error_handler(
			static function ( int $severity, string $message, string $file, int $line ): bool {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Preserve the original PHP warning context.
				throw new \ErrorException( $message, 0, $severity, $file, $line );
			}
		);

		ob_start();

		try {
			require dirname( __DIR__, 3 ) . '/src/blocks/layouts/prose/render.php';

			return (string) ob_get_clean();
		} catch ( \Throwable $error ) {
			ob_end_clean();

			throw $error;
		} finally {
			restore_error_handler();
		}
	}
}
