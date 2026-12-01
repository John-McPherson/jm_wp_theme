<?php
/**
 * Render the prose section: long-form headings, paragraphs and lists.
 *
 * @package JMC_Theme
 */

declare(strict_types=1);

/**
 * Block attributes for the prose layout.
 *
 * @var array{
 *     anchor?: string,
 *     className?: string,
 *     palette?: string
 * } $attributes
 * @var string $content Rendered inner-block content.
 */

// Headings, paragraphs and lists omit themselves when empty, so a prose
// section with no text renders nothing rather than an empty band.
if ( '' === trim( $content ) ) {
	return;
}

$palette = jmc_html_allowed_value(
	value: $attributes['palette'] ?? null,
	allowed: [
		'default',
		'secondary',
		'inverse',
	],
	fallback_value: 'default'
);

$palette_classes = [
	'default'   => null,
	'secondary' => 'jmc-palette--secondary',
	'inverse'   => 'jmc-palette--inverse',
];

$custom_classes = is_string( $attributes['className'] ?? null )
	? preg_split( '/\s+/', trim( $attributes['className'] ) )
	: [];

$section_attributes = [
	'classes' => array_filter(
		[
			'jmc-section',
			'jmc-prose',
			$palette_classes[ $palette ] ?? null,
			...$custom_classes,
		]
	),
];

if ( is_string( $attributes['anchor'] ?? null ) && '' !== $attributes['anchor'] ) {
	$section_attributes['id'] = sanitize_title( $attributes['anchor'] );
}

?>

<section <?php jmc_the_attributes( $section_attributes ); ?>>
	<div class="jmc-section__container">
		<div class="jmc-section__column jmc-prose__content">
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered and filtered inner-block markup supplied by WordPress.
			echo $content;
			?>
		</div>
	</div>
</section>
