<?php
/**
 * Updates from GitHub releases.
 *
 * Any plugin whose "Update URI" header is https://github.com/alvaromarquezweb/<folder>
 * is checked here, so the Core updates itself and the other AMW plugins. The "Update
 * URI" header also stops WordPress.org from offering an update for the same slug.
 *
 * @package AMW_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AMW_CORE_GITHUB_OWNER', 'alvaromarquezweb' );

add_filter( 'update_plugins_github.com', 'amw_core_github_update', 10, 3 );

/**
 * Repository name from an "Update URI" header.
 *
 * @param string $update_uri Header value.
 * @return string Repository name, or an empty string if it is not one of ours.
 */
function amw_core_github_repo( $update_uri ) {
	$pattern = '#^https://github\.com/' . preg_quote( AMW_CORE_GITHUB_OWNER, '#' ) . '/([a-z0-9-]+)/?$#';

	return preg_match( $pattern, (string) $update_uri, $match ) ? $match[1] : '';
}

/**
 * Tell WordPress about the latest release of a plugin hosted on GitHub.
 *
 * @param array|false $update      Update data from an earlier filter, or false.
 * @param array       $plugin_data Plugin header data.
 * @param string      $plugin_file Plugin file relative to the plugins folder.
 * @return array|false Update data, or the value received.
 */
function amw_core_github_update( $update, $plugin_data, $plugin_file ) {
	$uri  = isset( $plugin_data['UpdateURI'] ) ? $plugin_data['UpdateURI'] : '';
	$repo = amw_core_github_repo( $uri );

	// The folder must match the repository, so a release can only replace its own plugin.
	if ( '' === $repo || dirname( $plugin_file ) !== $repo ) {
		return $update;
	}

	$release = amw_core_github_release( $repo );

	if ( ! $release ) {
		return $update;
	}

	// WordPress compares the version with the installed one.
	return array(
		'id'      => $uri,
		'slug'    => $repo,
		'plugin'  => $plugin_file,
		'version' => $release['version'],
		'url'     => $release['url'],
		'package' => $release['package'],
	);
}

/**
 * Latest release of a repository, cached for 12 hours.
 *
 * @param string $repo Repository name.
 * @return array|null Version, url and package, or null if there is none.
 */
function amw_core_github_release( $repo ) {
	$cache = get_site_transient( 'amw_core_updates' );
	$cache = is_array( $cache ) ? $cache : array();

	// "Check again" on the Updates screen: the flag only skips the cache.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$force = isset( $_GET['force-check'] );

	if ( ! $force && isset( $cache[ $repo ] ) && time() - $cache[ $repo ]['checked'] < 12 * HOUR_IN_SECONDS ) {
		return $cache[ $repo ]['release'];
	}

	$release = amw_core_github_fetch( $repo );

	// A failed request is tried again in one hour, not in twelve.
	$cache[ $repo ] = array(
		'checked' => null === $release ? time() - 11 * HOUR_IN_SECONDS : time(),
		'release' => $release,
	);
	set_site_transient( 'amw_core_updates', $cache, DAY_IN_SECONDS );

	return $release;
}

/**
 * Ask GitHub for the latest release.
 *
 * The release must carry a zip named <repo>.zip: the automatic source zip has the
 * wrong folder name and would install a second copy of the plugin.
 *
 * @param string $repo Repository name.
 * @return array|null Version, url and package, or null if the answer is not usable.
 */
function amw_core_github_fetch( $repo ) {
	$base     = 'https://github.com/' . AMW_CORE_GITHUB_OWNER . '/' . $repo . '/';
	$response = wp_remote_get(
		'https://api.github.com/repos/' . AMW_CORE_GITHUB_OWNER . '/' . $repo . '/releases/latest',
		array(
			'timeout' => 10,
			'headers' => array(
				'Accept'     => 'application/vnd.github+json',
				'User-Agent' => 'AMW-Core/' . AMW_CORE_VERSION,
			),
		)
	);

	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return null;
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( ! is_array( $data ) || empty( $data['tag_name'] ) || empty( $data['assets'] ) || ! is_array( $data['assets'] ) ) {
		return null;
	}

	$version = ltrim( (string) $data['tag_name'], 'vV' );

	if ( ! preg_match( '/^\d+(\.\d+){1,2}$/', $version ) ) {
		return null;
	}

	foreach ( $data['assets'] as $asset ) {
		if ( isset( $asset['name'], $asset['browser_download_url'] ) && $repo . '.zip' === $asset['name'] && 0 === strpos( $asset['browser_download_url'], $base . 'releases/download/' ) ) {
			return array(
				'version' => $version,
				'url'     => $base . 'releases/tag/' . rawurlencode( (string) $data['tag_name'] ),
				'package' => $asset['browser_download_url'],
			);
		}
	}

	return null;
}
