/**
 * "Reprosústava" panel in the post sidebar.
 *
 * Lets the shop's own speaker models be added and edited from the editor instead
 * of by a migration script. Setting a designation puts the article into the model
 * index on the Vlastná výroba page; clearing it takes the article out.
 *
 * Written in plain JavaScript with wp.element.createElement rather than JSX, so
 * the theme needs no build step — what is committed is what runs.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.components || ! wp.data ) return;

	var el = wp.element.createElement;
	var __ = ( wp.i18n && wp.i18n.__ ) || function ( s ) { return s; };

	// PluginDocumentSettingPanel moved from wp.editPost to wp.editor in WP 6.6.
	// Support both so the panel does not vanish on an older or newer install.
	var Panel =
		( wp.editor && wp.editor.PluginDocumentSettingPanel ) ||
		( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( ! Panel ) return;

	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var fields = window.taelektroModelFields || {};

	function ModelPanel() {
		var select = wp.data.useSelect;
		var dispatch = wp.data.useDispatch;

		var data = select( function ( s ) {
			var editor = s( 'core/editor' );
			return {
				postType: editor.getCurrentPostType(),
				meta: editor.getEditedPostAttribute( 'meta' ) || {},
			};
		}, [] );

		var editPost = dispatch( 'core/editor' ).editPost;

		// Models are articles; pages never carry these fields.
		if ( 'post' !== data.postType ) return null;

		function setMeta( key, value ) {
			var next = {};
			next[ key ] = value;
			editPost( { meta: next } );
		}

		var controls = Object.keys( fields ).map( function ( key ) {
			var field = fields[ key ];
			var value = data.meta[ key ];
			var isNumber = 'integer' === field.type;
			var isLong = '_taelektro_model_desc' === key;
			var Control = isLong ? TextareaControl : TextControl;

			return el( Control, {
				key: key,
				label: field.label,
				help: field.help,
				value: undefined === value || null === value ? ( isNumber ? 0 : '' ) : value,
				type: isNumber ? 'number' : undefined,
				rows: isLong ? 3 : undefined,
				__nextHasNoMarginBottom: true,
				onChange: function ( next ) {
					setMeta( key, isNumber ? parseInt( next, 10 ) || 0 : next );
				},
			} );
		} );

		return el(
			Panel,
			{
				name: 'taelektro-model',
				title: __( 'Reprosústava (vlastná výroba)', 'taelektro' ),
				className: 'taelektro-model-panel',
			},
			controls
		);
	}

	wp.plugins.registerPlugin( 'taelektro-model-panel', { render: ModelPanel, icon: null } );
} )( window.wp );
