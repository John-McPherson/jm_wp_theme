<?php
/**
 * Emoji script removal tests.
 *
 * @package JMC_Theme
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/doubles/templates.php';
require_once dirname( __DIR__ ) . '/doubles/emoji.php';
require_once dirname( __DIR__, 3 ) . '/inc/emoji.php';

/**
 * Verify core's emoji script, styles, TinyMCE plugin and resource hint are removed.
 */
final class EmojiTest extends TestCase {

	/**
	 * Reset fixtures shared through globals.
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['jmc_test_removed_actions'] );

		parent::tearDown();
	}

	/**
	 * The script and styles are unhooked at the priorities core adds them with.
	 */
	public function test_unhooks_emoji_script_and_styles(): void {
		jmc_disable_emoji();

		$expected = [
			'wp_head'               => [ 'print_emoji_detection_script', 7 ],
			'admin_print_scripts'   => [ 'print_emoji_detection_script', 10 ],
			'embed_head'            => [ 'print_emoji_detection_script', 10 ],
			'wp_enqueue_scripts'    => [ 'wp_enqueue_emoji_styles', 10 ],
			'admin_enqueue_scripts' => [ 'wp_enqueue_emoji_styles', 10 ],
			'enqueue_embed_scripts' => [ 'wp_enqueue_emoji_styles', 10 ],
			'wp_print_styles'       => [ 'print_emoji_styles', 10 ],
			'admin_print_styles'    => [ 'print_emoji_styles', 10 ],
		];

		foreach ( $expected as $hook => $removal ) {
			self::assertContains( $removal, $GLOBALS['jmc_test_removed_actions'][ $hook ] ?? [], $hook );
		}
	}

	/**
	 * Removal runs after core adds its front-end hooks and after it adds its admin hooks.
	 */
	public function test_runs_on_init_and_admin_init(): void {
		foreach ( [ 'init', 'admin_init' ] as $hook ) {
			self::assertContains( [ 'jmc_disable_emoji', 10 ], $GLOBALS['jmc_test_actions'][ $hook ] ?? [], $hook );
		}
	}

	/**
	 * The classic editor loses only its emoji plugin.
	 */
	public function test_removes_tinymce_emoji_plugin(): void {
		self::assertContains(
			[ 'jmc_remove_emoji_tinymce_plugin', 10, 1 ],
			$GLOBALS['jmc_test_filters']['tiny_mce_plugins'] ?? []
		);
		self::assertSame(
			[ 'lists', 'wordpress' ],
			jmc_remove_emoji_tinymce_plugin( [ 'lists', 'wpemoji', 'wordpress' ] )
		);
	}

	/**
	 * Only the emoji CDN is dropped from DNS prefetch; other hosts and relations are kept.
	 */
	public function test_removes_emoji_dns_prefetch(): void {
		self::assertContains(
			[ 'jmc_remove_emoji_dns_prefetch', 10, 2 ],
			$GLOBALS['jmc_test_filters']['wp_resource_hints'] ?? []
		);

		$urls = [
			'https://s.w.org/images/core/emoji/2/svg/',
			[ 'href' => 'https://s.w.org/images/core/emoji/17.0.2/svg/' ],
			'https://fonts.example.com',
			[ 'href' => 'https://cdn.example.com' ],
		];

		self::assertSame(
			[ 'https://fonts.example.com', [ 'href' => 'https://cdn.example.com' ] ],
			jmc_remove_emoji_dns_prefetch( $urls, 'dns-prefetch' )
		);
		self::assertSame( $urls, jmc_remove_emoji_dns_prefetch( $urls, 'preconnect' ) );
	}
}
