<?php
/**
 * Render the hero block layout with an optional image and palette.
 *
 * On child pages the hero shows the core Breadcrumbs trail in place of its
 * label, unless the editor has turned breadcrumbs off.
 *
 * @package JMC_Theme
 */

declare(strict_types=1);

/**
 * Block attributes for the hero layout.
 *
 * @var array{
 *     anchor?: string,
 *     className?: string,
 *     imageId?: int|string,
 *     palette: string,
 *     showBreadcrumbs?: bool,
 * } $attributes
 * @var string   $content Rendered inner-block content.
 * @var WP_Block $block   Block instance, with the page in its context.
 */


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


$image_id = jmc_args_int(
	args: $attributes,
	key: 'imageId',
	fallback_value: 0,
	min: 1
);


$section_attributes = [
	'id'      => $attributes['anchor'] ?? null,
	'classes' => [
		'jmc-section',
		'jmc-hero',
		$palette_classes[ $palette ] ?? null,
		$attributes['className'] ?? null,
	],
];

$image_attributes = [
	'classes'     => [
		'jmc-hero__img',
	],
	'aria-hidden' => 'true',
];

$image_html = '';

if ( 0 < $image_id ) {
	// The hero image is the page's Largest Contentful Paint candidate, so it
	// loads eagerly at high priority, unless an earlier element on the page
	// (such as a first hero) has already taken core's single high-priority
	// slot. The slot is taken straight away: inside post content core only
	// marks it once the_content has filtered the images, too late to stop a
	// second hero in the same content also claiming it.
	$is_priority_image = wp_high_priority_element_flag();

	if ( $is_priority_image ) {
		wp_high_priority_element_flag( false );
	}

	ob_start();

	jmc_component(
		name: 'image',
		args: [
			'image_id'      => $image_id,
			'classes'       => 'jmc-hero__media',
			'size'          => 'full',
			// Full width on phones, the image column from tablet ($tablet) up.
			'sizes'         => '(min-width: 48rem) 50vw, 180vw',
			// Decorative, like the background it replaced.
			'alt'           => '',
			// Later heroes leave loading to WordPress and the browser.
			'loading'       => $is_priority_image ? 'eager' : false,
			'fetchpriority' => $is_priority_image ? 'high' : null,
			'decoding'      => 'async',
		]
	);

	$image_html = trim( (string) ob_get_clean() );

	// Hand the slot back when the attachment is not an image.
	if ( $is_priority_image && '' === $image_html ) {
		wp_high_priority_element_flag( true );
	}
}

// Breadcrumbs are on unless explicitly turned off.
$show_breadcrumbs = false !== ( $attributes['showBreadcrumbs'] ?? true );

$page_id   = (int) ( $block->context['postId'] ?? 0 );
$page_type = $block->context['postType'] ?? 'page';

$breadcrumbs = '';

// Only child pages have a trail worth showing; core renders nothing on the
// front page or when there is no trail.
if ( $show_breadcrumbs && 0 < $page_id && 0 < (int) wp_get_post_parent_id( $page_id ) ) {
	$breadcrumbs = trim(
		( new WP_Block(
			[
				'blockName'    => 'core/breadcrumbs',
				// Home becomes an icon (inc/breadcrumbs.php).
				'attrs'        => [
					'className'    => 'jmc-hero__breadcrumbs',
					'showHomeItem' => false,
				],
				'innerBlocks'  => [],
				'innerHTML'    => '',
				'innerContent' => [],
			],
			[
				'postId'   => $page_id,
				'postType' => is_string( $page_type ) ? $page_type : 'page',
			]
		) )->render()
	);
}

$hero_content = $content;

// The trail takes the place of the hero label: render the inner blocks
// without the first label paragraph. The label stays saved for when
// breadcrumbs are off.
if ( '' !== $breadcrumbs ) {
	$hero_content  = '';
	$label_dropped = false;

	foreach ( $block->inner_blocks as $inner_block ) {
		if ( ! $label_dropped
			&& 'jmc/paragraph' === $inner_block->name
			&& 'label' === ( $inner_block->attributes['variant'] ?? null )
		) {
			$label_dropped = true;
			continue;
		}

		$hero_content .= $inner_block->render();
	}
}

?>

<section <?php jmc_the_attributes( $section_attributes ); ?>>
	<div class="jmc-hero__text ">
		<?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core Breadcrumbs block markup, escaped by core.
		echo $breadcrumbs;

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered and filtered inner-block markup supplied by WordPress.
		echo $hero_content;
		?>
	</div>

	<?php if ( '' !== $image_html ) : ?>
		<div <?php jmc_the_attributes( $image_attributes ); ?>>
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated and escaped by wp_get_attachment_image() in the image component.
			echo $image_html;
			?>
		</div>
	<?php endif; ?>
</section>