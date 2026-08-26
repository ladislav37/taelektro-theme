<?php
/**
 * Self-hosted theme updates.
 *
 * WordPress 6.1+ lets a theme own its own update channel: core reads the
 * `Update URI` header from style.css and fires update_themes_{hostname}. This
 * file answers that filter, so "update available" appears in Appearance >
 * Themes exactly as it would for a wordpress.org theme — with no plugin.
 *
 * This theme is NOT suitable for the wordpress.org directory: it hardcodes the
 * shop's address, opening hours, product-line copy and category slugs, and
 * embeds the brand wordmark. The directory is for themes for general public use
 * and would reject it. Hence a private channel.
 *
 * How it works:
 *   style.css      Update URI -> the raw URL of update.json
 *   update.json    { version, url, package, ... } published in the repo
 *   package        a zip whose ROOT FOLDER is "taelektro"
 *
 * The last point matters: GitHub's auto-generated release zips unpack to
 * "repo-tag/", which WordPress would install as a SECOND theme instead of
 * updating this one. Always attach the zip built by build.sh as a release asset.
 *
 * Failure is always silent and safe: any network error, bad JSON or missing key
 * leaves the update response untouched, so a broken feed can never break
 * wp-admin or offer a bogus update.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Fetch and cache update.json.
 *
 * Cached for six hours on success and fifteen minutes on failure, so a dead
 * feed is retried soon but does not hit the network on every admin page.
 */
function taelektro_update_manifest( $uri ) {
	$key    = 'taelektro_update_' . md5( $uri );
	$cached = get_site_transient( $key );

	if ( is_array( $cached ) ) {
		return isset( $cached['__error'] ) ? null : $cached;
	}

	$response = wp_remote_get( $uri, array(
		'timeout' => 10,
		'headers' => array( 'Accept' => 'application/json' ),
	) );

	$fail = function () use ( $key ) {
		set_site_transient( $key, array( '__error' => true ), 15 * MINUTE_IN_SECONDS );
		return null;
	};

	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return $fail();
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $data ) || empty( $data['version'] ) || empty( $data['package'] ) ) {
		return $fail();
	}

	set_site_transient( $key, $data, 6 * HOUR_IN_SECONDS );
	return $data;
}

/**
 * Answer core's update check for whichever host the Update URI points at.
 */
function taelektro_check_update( $update, $theme_data, $theme_stylesheet, $locales ) {
	// Another theme could share the same host; only ever answer for ourselves.
	if ( get_stylesheet() !== $theme_stylesheet && 'taelektro' !== $theme_stylesheet ) {
		return $update;
	}
	if ( empty( $theme_data['UpdateURI'] ) ) {
		return $update;
	}
	// An unreplaced placeholder must not cause requests to a nonexistent repo.
	if ( str_contains( $theme_data['UpdateURI'], 'YOUR-GITHUB-USER' ) ) {
		return $update;
	}

	$manifest = taelektro_update_manifest( $theme_data['UpdateURI'] );
	if ( ! $manifest ) {
		return $update;
	}
	if ( version_compare( $manifest['version'], $theme_data['Version'], '<=' ) ) {
		return $update;   // already current
	}

	return array(
		'id'           => $theme_data['UpdateURI'],
		'theme'        => $theme_stylesheet,
		'version'      => $manifest['version'],
		'url'          => isset( $manifest['url'] ) ? $manifest['url'] : '',
		'package'      => $manifest['package'],
		'tested'       => isset( $manifest['tested'] ) ? $manifest['tested'] : '',
		'requires_php' => isset( $manifest['requires_php'] ) ? $manifest['requires_php'] : '',
	);
}

/**
 * Register against the host named in our own Update URI, so moving the feed to
 * another domain needs only a style.css edit — no code change here.
 */
$taelektro_update_uri = wp_get_theme( 'taelektro' )->get( 'UpdateURI' );
if ( $taelektro_update_uri ) {
	$taelektro_update_host = wp_parse_url( sanitize_url( $taelektro_update_uri ), PHP_URL_HOST );
	if ( $taelektro_update_host ) {
		add_filter( "update_themes_{$taelektro_update_host}", 'taelektro_check_update', 10, 4 );
	}
}
unset( $taelektro_update_uri, $taelektro_update_host );
