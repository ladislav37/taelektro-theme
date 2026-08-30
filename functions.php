<?php
/**
 * TA Elektro theme setup.
 *
 * The fonts are self-hosted rather than declared in theme.json so that the
 * unicode-range split from Google Fonts survives. Slovak needs the Latin
 * Extended block (l with caron, r with acute, d/t with caron), which lives in
 * a separate woff2 file; dropping the ranges would silently fall back to a
 * system face on exactly those characters.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Self-hosted theme updates via the Update URI header (WordPress 6.1+).
require_once __DIR__ . '/inc/updater.php';

// Speaker-model fields, editable from the post sidebar.
require_once __DIR__ . '/inc/model-meta.php';

// Make the theme's dynamic blocks known to the editor, not just to PHP.
require_once __DIR__ . '/inc/editor-blocks.php';

// Stop publishing the login name, the WordPress version and the pingback offer.
require_once __DIR__ . '/inc/hardening.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'assets/fonts.css', 'assets/theme.css' ) );
	set_post_thumbnail_size( 900, 900, false );
	add_image_size( 'taelektro-tile', 640, 640, true );
} );

add_action( 'wp_enqueue_scripts', function () {
	$dir = get_stylesheet_directory();
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style( 'taelektro-fonts', $uri . '/assets/fonts.css', array(), filemtime( $dir . '/assets/fonts.css' ) );
	wp_enqueue_style( 'taelektro', $uri . '/assets/theme.css', array( 'taelektro-fonts' ), filemtime( $dir . '/assets/theme.css' ) );
} );

/**
 * Number of images in a post's first gallery block, shown on the contact sheet.
 * Articles here are mostly photo sets, so the count is real information: it
 * tells the reader how much there is to look at before they click.
 */
function taelektro_gallery_count( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) return 0;
	if ( ! has_blocks( $post->post_content ) ) return 0;
	$n = 0;
	foreach ( parse_blocks( $post->post_content ) as $block ) {
		if ( 'core/gallery' !== $block['blockName'] ) continue;
		foreach ( $block['innerBlocks'] as $inner ) {
			if ( 'core/image' === $inner['blockName'] ) $n++;
		}
	}
	return $n;
}

/**
 * The wordmark, inlined so it inherits currentColor and can be recoloured by
 * CSS. It is vector-traced from the original 2011 header bitmap, so this is the
 * same lettering the shop has used all along, just resolution-independent.
 */
function taelektro_wordmark() {
	static $svg = null;
	if ( null === $svg ) {
		$path = get_stylesheet_directory() . '/assets/img/wordmark.svg';
		$svg  = is_readable( $path ) ? file_get_contents( $path ) : '';
	}
	return $svg;
}

/**
 * The shop's three product lines — the single source of truth, shared by the
 * homepage cards, the archive title and the shelf highlighting.
 *
 * photo  the _taelektro_line meta value identifying the photograph
 * cats   one or more category slugs. Several become a combined ?cat=a,b
 *        archive, which is the only way WordPress shows two categories at once.
 * page   a page path, used instead of cats when a line has its own page.
 */
function taelektro_lines() {
	return array(
		array(
			'photo' => 'sucastky',
			'title' => 'Elektronické súčiastky',
			'blurb' => 'Rezistory, kondenzátory, polovodiče, konektory a spájkovanie.',
			'cats'  => array( 'sucastky' ),
		),
		array(
			'photo' => 'ozvucenie',
			'title' => 'Ozvučovacia technika',
			'blurb' => 'Zostavy pre kluby, sály a prevádzky, reprosústavy, zosilňovače a mixáž.',
			'cats'  => array( 'ozvucenie', 'reproduktory' ),
		),
		array(
			'photo' => 'reproduktory',
			'title' => 'Reprosústavy z vlastnej výroby',
			'blurb' => 'Domáce hi-fi reprosústavy, ktoré staviame u nás na predajni.',
			'page'  => 'vlastna-vyroba',
		),
	);
}

/**
 * Category ids actually asked for by a ?cat=a,b request.
 *
 * get_query_var('cat') cannot be used: WP_Query rewrites a comma-separated cat
 * request into a tax_query and leaves only ONE id behind in that variable, so a
 * two-category request reads as a single category. The untouched request
 * survives in $wp_query->query, and category__in holds the resolved set.
 */
function taelektro_requested_cat_ids() {
	global $wp_query;
	if ( ! $wp_query ) return array();

	$raw = isset( $wp_query->query['cat'] ) ? (string) $wp_query->query['cat'] : '';
	$ids = $raw !== '' ? array_map( 'absint', explode( ',', $raw ) ) : array();

	if ( count( $ids ) < 2 ) {
		$in = $wp_query->get( 'category__in' );
		if ( is_array( $in ) && count( $in ) > count( $ids ) ) $ids = array_map( 'absint', $in );
	}
	$ids = array_filter( $ids );
	return array_values( array_unique( $ids ) );
}

/** The product line whose categories exactly match the current request, if any. */
function taelektro_current_line() {
	$ids = taelektro_requested_cat_ids();
	if ( count( $ids ) < 2 ) return null;   // single categories name themselves
	sort( $ids );
	foreach ( taelektro_lines() as $line ) {
		if ( empty( $line['cats'] ) ) continue;
		$want = array();
		foreach ( $line['cats'] as $slug ) {
			$t = get_term_by( 'slug', $slug, 'category' );
			if ( $t ) $want[] = (int) $t->term_id;
		}
		sort( $want );
		if ( $want === $ids ) return $line;
	}
	return null;
}

/**
 * A combined ?cat=a,b archive has no name of its own, so WordPress renders
 * "Kategória:" followed by nothing. When the request matches a product line,
 * use that line's name — the same words the visitor clicked to get here.
 */
add_filter( 'get_the_archive_title', function ( $title ) {
	$line = taelektro_current_line();
	return $line ? esc_html( $line['title'] ) : $title;
} );

add_filter( 'document_title_parts', function ( $parts ) {
	$line = taelektro_current_line();
	if ( $line ) $parts['title'] = $line['title'];
	return $parts;
} );

/**
 * Contact-sheet tile meta: year, month and gallery count, rendered as panel
 * markings. Registered as a block so templates stay declarative.
 */
add_action( 'init', function () {
	register_block_type( 'taelektro/tilemeta', array(
		'render_callback' => function () {
			$id    = get_the_ID();
			$count = taelektro_gallery_count( $id );
			$date  = get_the_date( 'Y · m', $id );
			$out   = '<p class="ta-tilemeta"><span class="ta-tilemeta__date">' . esc_html( $date ) . '</span>';
			if ( $count ) {
				$out .= '<span class="ta-tilemeta__count" aria-label="'
				      . esc_attr( sprintf( _n( '%d fotografia', '%d fotografií', $count, 'taelektro' ), $count ) )
				      . '">' . esc_html( $count ) . '&nbsp;foto</span>';
			}
			return $out . '</p>';
		},
	) );

	register_block_type( 'taelektro/logo', array(
		'render_callback' => function ( $attrs ) {
			$class = isset( $attrs['className'] ) ? $attrs['className'] : 'ta-logo';
			$home  = esc_url( home_url( '/' ) );
			$name  = esc_attr( get_bloginfo( 'name' ) );
			$mark  = '<a href="' . $home . '" rel="home" aria-label="' . $name . '">'
			       . '<span class="' . esc_attr( $class ) . '">' . taelektro_wordmark() . '</span></a>';

			// The front page has no article title, so the wordmark carries the
			// document heading there. Elsewhere the article or archive title is
			// the h1 and the masthead must not compete with it.
			if ( is_front_page() && 'ta-logo' === $class ) {
				return '<h1 class="ta-masthead__h1">' . $mark . '</h1>';
			}
			return $mark;
		},
	) );

	/**
	 * Service access — the way in for whoever maintains the site.
	 *
	 * Drawn as a slotted screw head in the footer corner, because that is what
	 * this actually is: on the instruments this theme is modelled on, the way
	 * into the works is a screw on the back panel. It is the same habit as
	 * .ta-scale — a device drawn in CSS rather than an icon borrowed from
	 * somewhere with no connection to the subject.
	 *
	 * Deliberately unanimated. The theme already has the wordmark draw-on, the
	 * meter-scale pulse and the shopfront crossfade; a fourth moving thing in
	 * the corner would be noise. It lights brass on hover and focus, nothing more.
	 *
	 * The link is public, which costs nothing: wp-login.php is reachable by
	 * anyone regardless, and the login NAME — the part actually worth
	 * protecting — is no longer published anywhere (see inc/hardening.php).
	 */
	register_block_type( 'taelektro/service', array(
		'render_callback' => function () {
			$logged_in = is_user_logged_in();

			// Already signed in? Then the useful destination is the desk, not
			// the door. One control, named for what it does at that moment.
			$url   = $logged_in ? admin_url() : wp_login_url( admin_url() );
			$label = $logged_in
				? __( 'Nástenka', 'taelektro' )
				: __( 'Prihlásenie', 'taelektro' );

			return sprintf(
				'<a class="ta-service" href="%s" title="%s" aria-label="%s">'
				. '<span class="ta-service__screw" aria-hidden="true"></span></a>',
				esc_url( $url ),
				esc_attr( $label ),
				esc_attr( $label )
			);
		},
	) );

	register_block_type( 'taelektro/nav', array(
		'render_callback' => function () {
			$menu = wp_nav_menu( array(
				'menu'        => 'main-menu',
				'container'   => false,
				'items_wrap'  => '%3$s',
				'depth'       => 1,
				'echo'        => false,
				'fallback_cb' => false,
			) );
			if ( ! $menu ) return '';
			// The menu items already carry <li> wrappers; strip them so the nav
			// can be a flat flex row without list semantics fighting the layout.
			$menu = preg_replace( '#</?li[^>]*>#', '', $menu );
			return '<nav class="ta-nav" aria-label="' . esc_attr__( 'Hlavné menu', 'taelektro' ) . '">' . $menu . '</nav>';
		},
	) );

	/**
	 * The shopfront band: photographs of the actual shop, crossfading slowly,
	 * with the address and opening hours on a plate over them.
	 *
	 * This exists so the homepage reads as a shop you can walk into rather than
	 * as a blog. A clickable carousel was deliberately avoided — people don't
	 * operate them, so content hidden on slide 4 is content nobody sees. A slow
	 * automatic crossfade shows more of the shop and needs no controls and no
	 * JavaScript.
	 *
	 * Photos are whatever carries the _taelektro_shopfront meta key, ordered by
	 * its value; see migration\import-shopfront.php. The wording below is the
	 * one place the shop's own details are hardcoded in the theme.
	 */
	register_block_type( 'taelektro/shopfront', array(
		'render_callback' => function () {
			$shots = get_posts( array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'numberposts' => 8,
				'meta_key'    => '_taelektro_shopfront',
				'orderby'     => 'meta_value_num',
				'order'       => 'ASC',
			) );
			if ( ! $shots ) return '';

			$slot = 6.0;   // seconds each photograph holds
			$fade = 1.5;   // seconds of crossfade
			$cycle = $slot * count( $shots );

			$imgs = '';
			foreach ( $shots as $i => $att ) {
				$src = wp_get_attachment_image_src( $att->ID, 'full' );
				if ( ! $src ) continue;
				$srcset = wp_get_attachment_image_srcset( $att->ID, 'large' );
				// A negative delay on the first photograph starts it already
				// faded in, so the band never opens on an empty frame.
				$delay = ( $i * $slot ) - $fade;
				$imgs .= '<img class="ta-shopfront__img" src="' . esc_url( $src[0] ) . '"'
				       . ( $srcset ? ' srcset="' . esc_attr( $srcset ) . '" sizes="100vw"' : '' )
				       . ' alt="" ' . ( $i ? 'loading="lazy" ' : '' )
				       . 'style="animation-delay:' . $delay . 's;animation-duration:' . $cycle . 's">';
			}

			$kontakt = get_page_by_path( 'kontakt' );
			$href    = $kontakt ? get_permalink( $kontakt ) : home_url( '/' );

			return '<section class="ta-shopfront" aria-label="' . esc_attr__( 'Naša predajňa', 'taelektro' ) . '">'
			     . '<div class="ta-shopfront__stack" aria-hidden="true">' . $imgs . '</div>'
			     . '<div class="ta-shopfront__plate"><div class="ta-shopfront__card">'
			     . '<p class="ta-shopfront__label">Predajňa</p>'
			     . '<p class="ta-shopfront__lead">Súčiastky, ozvučenie a reprosústavy z vlastnej výroby</p>'
			     . '<p class="ta-shopfront__addr">Orlia 11, Košice</p>'
			     . '<p class="ta-shopfront__hours">Po&ndash;Pi 9:00&ndash;18:00 &middot; So 9:00&ndash;12:00</p>'
			     . '<a class="ta-shopfront__link" href="' . esc_url( $href ) . '">Ako nás nájdete</a>'
			     . '</div></div></section>';
		},
	) );

	/**
	 * The model index for the Vlastná výroba page.
	 *
	 * A clickable list of the speaker models the shop builds, each linking to
	 * its own article for the full description and photographs. Driven entirely
	 * by post meta (see migration\tag-models.php), so adding a model means
	 * writing its article and setting three custom fields — never a theme edit.
	 *
	 * Designations are rendered as panel markings, which is what they are: a
	 * type number stamped on the back of a cabinet.
	 */
	register_block_type( 'taelektro/models', array(
		'render_callback' => function () {
			$posts = get_posts( array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'numberposts'    => -1,
				'meta_key'       => '_taelektro_model_order',
				'orderby'        => 'meta_value_num',
				'order'          => 'ASC',
			) );
			if ( ! $posts ) return '';

			$items = '';
			foreach ( $posts as $p ) {
				$designation = get_post_meta( $p->ID, '_taelektro_model', true );
				if ( ! $designation ) continue;
				$desc  = get_post_meta( $p->ID, '_taelektro_model_desc', true );
				$note  = get_post_meta( $p->ID, '_taelektro_model_note', true );
				$thumb = get_post_thumbnail_id( $p->ID );
				$img   = $thumb ? wp_get_attachment_image( $thumb, 'medium_large', false, array(
					'class' => 'ta-model__img', 'loading' => 'lazy',
				) ) : '';

				$items .= '<li class="ta-model">'
				        . '<a class="ta-model__hit" href="' . esc_url( get_permalink( $p ) ) . '">'
				        . '<span class="ta-model__frame">' . $img . '</span>'
				        . '<span class="ta-model__id">TA ELEKTRO <b>' . esc_html( $designation ) . '</b></span>'
				        . ( $note ? '<span class="ta-model__note">' . esc_html( $note ) . '</span>' : '' )
				        . ( $desc ? '<span class="ta-model__desc">' . esc_html( $desc ) . '</span>' : '' )
				        . '<span class="ta-model__more">' . esc_html( get_the_date( 'Y', $p ) )
				        . ' &middot; celý článok</span>'
				        . '</a></li>';
			}
			if ( ! $items ) return '';
			return '<ul class="ta-models">' . $items . '</ul>';
		},
	) );

	/**
	 * What the shop sells, in three lines.
	 *
	 * The shop has three distinct lines and the site previously advertised only
	 * the first. The third is the differentiator: the cabinets are built by the
	 * owner, so they carry a TA ELEKTRO maker's plate — worth stating plainly
	 * rather than leaving a visitor to infer it from the articles.
	 *
	 * Photographs are found by the _taelektro_line meta key, not by ID; see
	 * migration\import-lines.php.
	 */
	register_block_type( 'taelektro/lines', array(
		'render_callback' => function () {
			$lines = taelektro_lines();

			// Slovak counts: 1 článok, 2-4 články, 5+ článkov.
			$plural = function ( $n, $one, $few, $many ) {
				if ( 1 === $n ) return "$n $one";
				if ( $n >= 2 && $n <= 4 ) return "$n $few";
				return "$n $many";
			};

			$cards = '';
			foreach ( $lines as $line ) {
				$href = ''; $count = '';

				if ( ! empty( $line['page'] ) ) {
					$page = get_page_by_path( $line['page'] );
					if ( ! $page || 'publish' !== $page->post_status ) continue;
					$href = get_permalink( $page );
					$models = get_posts( array(
						'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1,
						'fields' => 'ids', 'meta_key' => '_taelektro_model',
					) );
					$count = $plural( count( $models ), 'model', 'modely', 'modelov' );
				} else {
					$ids = array(); $n = 0;
					foreach ( $line['cats'] as $slug ) {
						$t = get_term_by( 'slug', $slug, 'category' );
						if ( ! $t ) continue;
						$ids[] = (int) $t->term_id;
						$n    += (int) $t->count;
					}
					if ( ! $ids ) continue;
					$href  = 1 === count( $ids )
						? get_term_link( $ids[0], 'category' )
						: add_query_arg( 'cat', implode( ',', $ids ), home_url( '/' ) );
					$count = $plural( $n, 'článok', 'články', 'článkov' );
				}

				$att = get_posts( array(
					'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1,
					'fields' => 'ids', 'meta_key' => '_taelektro_line', 'meta_value' => $line['photo'],
				) );
				$img = $att ? wp_get_attachment_image( $att[0], 'medium_large', false, array(
					'class'   => 'ta-line__img',
					'loading' => 'lazy',
				) ) : '';

				$cards .= '<li class="ta-line">'
				        . '<a class="ta-line__hit" href="' . esc_url( $href ) . '">'
				        . '<span class="ta-line__frame">' . $img . '</span>'
				        . '<span class="ta-line__title">' . esc_html( $line['title'] ) . '</span>'
				        . '</a>'
				        . '<p class="ta-line__blurb">' . esc_html( $line['blurb'] ) . '</p>'
				        . '<p class="ta-line__n">' . esc_html( $count ) . '</p>'
				        . '</li>';
			}
			if ( ! $cards ) return '';

			return '<section class="ta-lines" aria-labelledby="ta-lines-h">'
			     . '<h2 class="ta-lines__head" id="ta-lines-h">Čo u nás nájdete</h2>'
			     . '<ul class="ta-lines__grid">' . $cards . '</ul>'
			     . '</section>';
		},
	) );

	/**
	 * The shelf index: every product category with its count, as a rail of
	 * panel markings. For a parts shop this is the primary way in — a customer
	 * looks for a kind of thing, not for a date.
	 */
	register_block_type( 'taelektro/shelves', array(
		'render_callback' => function () {
			$terms = get_terms( array(
				'taxonomy'   => 'category',
				'hide_empty' => true,
				'orderby'    => 'count',
				'order'      => 'DESC',
			) );
			if ( is_wp_error( $terms ) || ! $terms ) return '';
			// A combined ?cat=a,b archive queries several categories, so more than
			// one shelf can be the current one.
			$current = taelektro_requested_cat_ids();
			if ( ! $current && is_category() ) $current = array( (int) get_queried_object_id() );
			$out = '<nav class="ta-shelves" aria-label="' . esc_attr__( 'Sortiment', 'taelektro' ) . '"><ul>';
			foreach ( $terms as $t ) {
				$on = in_array( (int) $t->term_id, $current, true );
				$out .= '<li><a class="ta-shelf' . ( $on ? ' is-on' : '' ) . '" href="'
				      . esc_url( get_term_link( $t ) ) . '"'
				      . ( $on ? ' aria-current="page"' : '' ) . '>'
				      . '<span class="ta-shelf__name">' . esc_html( $t->name ) . '</span>'
				      . '<span class="ta-shelf__n">' . (int) $t->count . '</span></a></li>';
			}
			return $out . '</ul></nav>';
		},
	) );

	/**
	 * The article rail: the metadata plate that sits beside the prose.
	 *
	 * The article page had a 44rem text column inside a 78rem row, so two fifths
	 * of every article was empty and the page read as bare. Rather than widen the
	 * measure (which would hurt reading) the void now carries what a reader of a
	 * parts-shop article actually wants: when it was written, what it is filed
	 * under, how many photographs there are — and where to go and buy the thing.
	 *
	 * Rendered before the content so that when the float is dropped on narrow
	 * screens it lands above the prose, where metadata belongs.
	 */
	register_block_type( 'taelektro/rail', array(
		'render_callback' => function () {
			$id = get_the_ID();
			if ( ! $id ) return '';

			$rows = '';
			$row  = function ( $label, $value ) {
				return '<div class="ta-rail__row"><dt>' . esc_html( $label ) . '</dt><dd>' . $value . '</dd></div>';
			};

			$rows .= $row( 'Dátum', esc_html( get_the_date( 'j. F Y', $id ) ) );

			$cats = get_the_category_list( ', ', '', $id );
			if ( $cats ) $rows .= $row( 'Kategória', wp_kses_post( $cats ) );

			$count = taelektro_gallery_count( $id );
			if ( $count ) {
				$rows .= $row( 'Fotografie', esc_html( sprintf(
					_n( '%d fotografia', '%d fotografií', $count, 'taelektro' ), $count ) ) );
			}

			$tags = get_the_term_list( $id, 'post_tag', '', ', ' );
			if ( $tags && ! is_wp_error( $tags ) ) $rows .= $row( 'Značky', wp_kses_post( $tags ) );

			$kontakt = get_page_by_path( 'kontakt' );
			$href    = $kontakt ? get_permalink( $kontakt ) : home_url( '/' );

			return '<aside class="ta-rail" aria-label="' . esc_attr__( 'O článku', 'taelektro' ) . '">'
			     . '<dl class="ta-rail__list">' . $rows . '</dl>'
			     . '<div class="ta-rail__shop">'
			     . '<p class="ta-rail__shoplabel">Kde to nájdete</p>'
			     . '<p class="ta-rail__shopline">TA Elektro, Orlia 11, Košice</p>'
			     . '<p class="ta-rail__shopline">Po&ndash;Pi 9:00&ndash;18:00 &middot; So 9:00&ndash;12:00</p>'
			     . '<p class="ta-rail__shopline"><a href="tel:+421556854083">055 / 685 40 83</a></p>'
			     . '<a class="ta-rail__link" href="' . esc_url( $href ) . '">Kontakt a mapa</a>'
			     . '</div></aside>';
		},
	) );

	register_block_type( 'taelektro/meta', array(
		'render_callback' => function () {
			$id    = get_the_ID();
			$cats  = get_the_category_list( ', ', '', $id );
			$count = taelektro_gallery_count( $id );
			$out   = '<div class="ta-meta">';
			$out  .= '<span>' . esc_html( get_the_date( 'j. F Y', $id ) ) . '</span>';
			if ( $cats ) $out .= '<span>' . wp_kses_post( $cats ) . '</span>';
			if ( $count ) {
				$out .= '<span>' . esc_html( sprintf(
					_n( '%d fotografia', '%d fotografií', $count, 'taelektro' ), $count ) ) . '</span>';
			}
			return $out . '</div>';
		},
	) );
} );

/**
 * A combined archive shows two categories, so a single category's description
 * would misdescribe the page. Drop it; the heading already names the line.
 */
add_filter( 'term_description', function ( $desc ) {
	return taelektro_current_line() ? '' : $desc;
} );

/**
 * Announce a gallery instead of letting the prose simply stop and photographs
 * begin. The count is real information on a site where most articles are photo
 * sets, and the label doubles as the separator the page was missing.
 */
add_filter( 'render_block', function ( $html, $block ) {
	if ( 'core/gallery' !== ( $block['blockName'] ?? '' ) ) return $html;
	if ( ! is_singular() || ! in_the_loop() ) return $html;
	$n = 0;
	foreach ( $block['innerBlocks'] ?? array() as $inner ) {
		if ( 'core/image' === $inner['blockName'] ) $n++;
	}
	if ( ! $n ) return $html;
	$label = sprintf( _n( '%d fotografia', '%d fotografií', $n, 'taelektro' ), $n );
	return '<p class="ta-galhead"><span>Fotografie</span><span>' . esc_html( $label ) . '</span></p>' . $html;
}, 10, 2 );
