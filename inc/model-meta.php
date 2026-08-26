<?php
/**
 * Makes the speaker-model fields editable from the block editor.
 *
 * The model index on the Vlastná výroba page is driven by post meta, which was
 * originally written by a migration script. Those keys begin with an underscore,
 * which marks them PROTECTED: WordPress hides protected meta from the Custom
 * Fields panel entirely, so there was no way to add or edit a model without
 * running a script.
 *
 * Registering them with show_in_rest and an auth_callback exposes them to the
 * editor, and the small panel in assets/js/model-panel.js gives them real
 * fields. The keys are unchanged, so existing data keeps working.
 *
 * Setting a designation is what puts an article into the index; clearing it
 * takes the article out again. No separate list to maintain.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** The fields, in the order they appear in the panel. */
function taelektro_model_fields() {
	return array(
		'_taelektro_model' => array(
			'type'  => 'string',
			'label' => __( 'Označenie', 'taelektro' ),
			'help'  => __( 'Napríklad "XI" alebo "RETRO 80\'s". Prázdne = článok nie je v zozname modelov.', 'taelektro' ),
		),
		'_taelektro_model_order' => array(
			'type'  => 'integer',
			'label' => __( 'Poradie', 'taelektro' ),
			'help'  => __( 'Podľa čísla modelu. Zoznam je zoradený vzostupne.', 'taelektro' ),
		),
		'_taelektro_model_desc' => array(
			'type'  => 'string',
			'label' => __( 'Krátky popis', 'taelektro' ),
			'help'  => __( 'Jedna veta na kartu: pásma, meniče, impedancia, výkon.', 'taelektro' ),
		),
		'_taelektro_model_note' => array(
			'type'  => 'string',
			'label' => __( 'Odznak', 'taelektro' ),
			'help'  => __( 'Nepovinné. Napríklad "špeciálna edícia — jeden pár".', 'taelektro' ),
		),
	);
}

add_action( 'init', function () {
	foreach ( taelektro_model_fields() as $key => $field ) {
		register_post_meta( 'post', $key, array(
			'type'              => $field['type'],
			'single'            => true,
			'show_in_rest'      => true,
			'default'           => 'integer' === $field['type'] ? 0 : '',
			'sanitize_callback' => 'integer' === $field['type']
				? 'absint'
				: 'sanitize_text_field',
			// Protected meta needs an explicit grant, and it must be per-post
			// rather than a blanket edit_posts.
			'auth_callback'     => function ( $allowed, $meta_key, $post_id ) {
				return current_user_can( 'edit_post', $post_id );
			},
		) );
	}
} );

add_action( 'enqueue_block_editor_assets', function () {
	// Only where the fields apply.
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && 'post' !== $screen->post_type ) return;

	$rel  = '/assets/js/model-panel.js';
	$path = get_stylesheet_directory() . $rel;
	if ( ! file_exists( $path ) ) return;

	wp_enqueue_script(
		'taelektro-model-panel',
		get_stylesheet_directory_uri() . $rel,
		array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n' ),
		filemtime( $path ),
		true
	);

	// The panel reads its labels from here, so the wording lives in PHP with the
	// rest of the theme's copy rather than being duplicated in JavaScript.
	wp_add_inline_script(
		'taelektro-model-panel',
		'window.taelektroModelFields = ' . wp_json_encode( taelektro_model_fields() ) . ';',
		'before'
	);
} );
