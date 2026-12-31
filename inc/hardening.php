<?php
/**
 * Closes the things WordPress publishes by default that this site has no use for.
 *
 * Measured on the live site before writing any of this — every item below was
 * verified open, not assumed:
 *
 *   /wp-json/wp/v2/users   returned  {"id":1,"name":"TAElektro",…,"slug":"taelektro"}
 *   /?author=1             301 ->    /author/taelektro/
 *   <meta name="generator" content="WordPress 7.1">
 *   <link rel="EditURI" … href="…/xmlrpc.php?rsd">
 *
 * The username is the point. A login name is half of a credential pair, and
 * publishing it turns a brute-force attempt from guessing two things into
 * guessing one. It also undercuts the value of hiding wp-login.php: a bot that
 * reads the REST index does not need to find the login form to know who to
 * attack. So this is worth more than moving the login URL, and costs nothing at
 * runtime.
 *
 * This lives in the theme rather than in a hand-uploaded mu-plugin on purpose:
 * the theme is already the deployment channel, with versioned releases and an
 * update feed, so this code is reviewed and shipped the same way everything else
 * is. A file dropped straight into wp-content on production would be untracked.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Stop the REST API listing users to anyone who is not logged in.
 *
 * The endpoints are removed rather than the response filtered, so the route
 * simply does not exist for an anonymous caller. Logged-in requests are
 * untouched, which matters: the block editor needs /wp/v2/users to populate the
 * author panel, and breaking it would break editing.
 */
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( is_user_logged_in() ) {
		return $endpoints;
	}
	unset( $endpoints['/wp/v2/users'] );
	unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	return $endpoints;
} );

/**
 * Author archives publish the login name in a URL and add nothing here.
 *
 * There is one author, and every article is already reachable through the
 * contact sheet, the shelf index and search. A 301 to the front page rather than
 * a 404 because these URLs are not broken, they are redundant — and anything
 * that has linked one should be sent somewhere useful.
 */
/*
 * Priority 5, ahead of core's redirect_canonical at 10. That ordering is the
 * whole point: canonical redirect answers /?author=1 with
 * "Location: /author/taelektro/", which publishes the login name in the very
 * response meant to be tidying the URL. Running after it would redirect the
 * second request and leak on the first.
 */
add_action( 'template_redirect', function () {
	if ( ! is_author() ) {
		return;
	}
	wp_safe_redirect( home_url( '/' ), 301 );
	exit;
}, 5 );

/** Keep author URLs out of the sitemap too, rather than redirecting them later. */
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}, 10, 2 );

/**
 * Head cleanup.
 *
 * The generator tag states the exact WordPress version, which is free
 * reconnaissance: it tells a scanner whether a published vulnerability applies
 * before it tries anything. Removing it is not a fix for being out of date —
 * staying current is — but there is no reason to volunteer the number.
 *
 * The RSD link advertises xmlrpc.php, which .htaccess now refuses, so the link
 * would only point at a 403.
 */
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );

/**
 * The same version travels in the query string of core's own CSS and JS.
 *
 * It is replaced rather than removed. Removing it also removed the cache key:
 * on wp-admin a third of core's assets ended up with no version at all, so
 * their URLs were identical before and after a core upgrade and a browser or
 * CDN could go on serving the old admin CSS and JS against the new markup.
 *
 * The replacement is a keyed hash of the version. It changes whenever core
 * does, which is all a cache key has to do, and it cannot be turned back into
 * the number without the site's own salt.
 */
add_filter( 'style_loader_src', 'taelektro_mask_core_version', 10, 2 );
add_filter( 'script_loader_src', 'taelektro_mask_core_version', 10, 2 );
function taelektro_mask_core_version( $src, $handle ) {
	global $wp_version;
	if ( ! is_string( $src ) || '' === $src ) {
		return $src;
	}
	$query = wp_parse_url( $src, PHP_URL_QUERY );
	if ( ! $query ) {
		return $src;
	}
	wp_parse_str( $query, $args );
	// Only core's version, and only when it is exactly the version string. The
	// theme's own assets are versioned with filemtime and MUST keep it — that is
	// what busts a browser cache when a stylesheet changes — and a plugin whose
	// own version merely starts with the same digits is not core's to rewrite.
	if ( ! isset( $args['ver'] ) || $args['ver'] !== $wp_version ) {
		return $src;
	}
	static $token = null;
	if ( null === $token ) {
		$token = substr( wp_hash( 'taelektro-core-' . $wp_version ), 0, 10 );
	}
	return add_query_arg( 'ver', $token, $src );
}

/**
 * Pingbacks are a 2003 idea that survives mainly as a spam and reflection
 * vector: X-Pingback invites other servers to make requests on your behalf.
 * xmlrpc.php is blocked at the web server, so this only removes the invitation.
 */
add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
} );
