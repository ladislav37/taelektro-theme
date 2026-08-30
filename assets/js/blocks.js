/**
 * Registers the theme's dynamic blocks with the EDITOR.
 *
 * They are rendered in PHP, which is enough for the front end — but a block the
 * editor has never heard of is turned into core/missing and shown as
 * "Vaša webová stránka neobsahuje podporu pre blok …", the same warning the dead
 * NextGEN plugin produced. Server-side registration alone does not reach the
 * editor; this file is what makes the editor recognise them.
 *
 * Two kinds of preview:
 *   ssr    the block does not depend on the post being edited, so the editor
 *          shows its real server-rendered output
 *   label  the block depends on the current post or the front-end document, so a
 *          live preview would be misleading — it gets an honest placeholder
 *          saying where it renders instead
 *
 * Plain JavaScript via wp.element.createElement, so the theme needs no build step.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element ) return;

	var el = wp.element.createElement;
	var __ = ( wp.i18n && wp.i18n.__ ) || function ( s ) { return s; };
	var SSR = wp.serverSideRender;
	var Placeholder = wp.components && wp.components.Placeholder;

	var BLOCKS = [
		// name,                    title,                            icon,           preview
		[ 'taelektro/models',    'Modely reprosústav',              'grid-view',    'ssr' ],
		[ 'taelektro/lines',     'Čo u nás nájdete',                'category',     'ssr' ],
		[ 'taelektro/shelves',   'Sortiment (kategórie)',           'menu',         'ssr' ],
		[ 'taelektro/shopfront', 'Predajňa (fotografie)',           'store',        'ssr' ],
		[ 'taelektro/logo',      'Logo TA Elektro',                 'admin-appearance', 'ssr'   ],
		[ 'taelektro/nav',       'Hlavné menu',                     'menu-alt',     'ssr'   ],
		[ 'taelektro/service',   'Prístup k správe (skrutka)',      'admin-network', 'ssr'  ],
		[ 'taelektro/rail',      'Bočný panel článku',              'index-card',   'label' ],
		[ 'taelektro/tilemeta',  'Značky dlaždice',                 'tag',          'label' ],
		[ 'taelektro/meta',      'Údaje článku',                    'info-outline', 'label' ]
	];

	BLOCKS.forEach( function ( def ) {
		var name = def[ 0 ], title = def[ 1 ], icon = def[ 2 ], mode = def[ 3 ];

		// The server may already have registered it via block.json in future; do
		// not fight an existing registration.
		if ( wp.blocks.getBlockType( name ) ) return;

		wp.blocks.registerBlockType( name, {
			apiVersion: 3,
			title: __( title, 'taelektro' ),
			category: 'theme',
			icon: icon,
			description: __( 'Blok témy TA Elektro. Obsah sa vytvára na serveri.', 'taelektro' ),
			supports: { html: false, reusable: false, inserter: true },

			edit: function ( props ) {
				var blockProps = wp.blockEditor.useBlockProps
					? wp.blockEditor.useBlockProps()
					: {};

				if ( 'ssr' === mode && SSR ) {
					return el(
						'div',
						blockProps,
						el( SSR, {
							block: name,
							attributes: props.attributes,
							EmptyResponsePlaceholder: function () {
								return el(
									Placeholder || 'p',
									{ label: title },
									__( 'Zobrazí sa na stránke.', 'taelektro' )
								);
							}
						} )
					);
				}

				// Context-dependent: say plainly where it renders rather than
				// showing a preview that cannot be right here.
				return el(
					'div',
					blockProps,
					el(
						Placeholder || 'p',
						{ label: title, icon: icon },
						__( 'Vykreslí sa na stránke podľa aktuálneho článku.', 'taelektro' )
					)
				);
			},

			// Dynamic: nothing is stored in post content but the delimiter.
			save: function () { return null; }
		} );
	} );
} )( window.wp );
