<?php
/**
 * Registers the theme's dynamic blocks with the block editor.
 *
 * See the header of assets/js/blocks.js for why this is needed at all.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Register the theme's dynamic blocks with the editor as well as the server.
 *
 * PHP registration renders them on the front end but leaves the editor unaware
 * of them, which turns each one into core/missing and shows the "your site does
 * not support this block" warning — the same thing the dead NextGEN plugin did.
 * This runs in both the post editor and the Site Editor, since the theme's
 * blocks live in templates as well as in page content.
 */
add_action( 'enqueue_block_editor_assets', function () {
	$rel  = '/assets/js/blocks.js';
	$path = get_stylesheet_directory() . $rel;
	if ( ! file_exists( $path ) ) return;

	wp_enqueue_script(
		'taelektro-blocks',
		get_stylesheet_directory_uri() . $rel,
		array( 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
		filemtime( $path ),
		true
	);
} );
