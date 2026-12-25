<?php
/**
 * Updates from GitHub releases through WordPress' own update system.
 *
 * The theme header "Update URI: https://github.com/<owner>/<repo>" makes
 * WordPress ask this filter (update_themes_github.com) instead of
 * WordPress.org. A release is offered when its tag (e.g. v1.2.0) is newer
 * than the installed version and it carries a zip asset named
 * "<theme-slug>.zip" (built by the repository's release workflow).
 *
 * Private repositories: define OTV_GITHUB_TOKEN (a read-only, fine-grained
 * token) in wp-config.php.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * owner/repo from the Update URI header, or ''.
 */
function otv_updater_repo(): string {
	$uri = (string) wp_get_theme( get_template() )->get( 'UpdateURI' );
	if ( ! preg_match( '~^https://github\.com/([^/]+/[^/]+?)/?$~', $uri, $m ) ) {
		return '';
	}
	return (string) apply_filters( 'otv_updater_repo', $m[1] );
}

/**
 * HTTP headers for the GitHub API.
 */
function otv_updater_headers( string $accept = 'application/vnd.github+json' ): array {
	$headers = array(
		'Accept'               => $accept,
		'X-GitHub-Api-Version' => '2022-11-28',
		'User-Agent'           => 'WordPress-theme-updater',
	);
	if ( defined( 'OTV_GITHUB_TOKEN' ) && OTV_GITHUB_TOKEN ) {
		$headers['Authorization'] = 'Bearer ' . OTV_GITHUB_TOKEN;
	}
	return $headers;
}

/**
 * Latest release data (cached), or null.
 */
function otv_updater_latest_release( bool $force = false ): ?array {
	$repo = otv_updater_repo();
	if ( '' === $repo ) {
		return null;
	}
	$key    = 'otv_gh_release_' . md5( $repo );
	$cached = $force ? false : get_site_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached ? $cached : null;
	}

	$res  = wp_remote_get( 'https://api.github.com/repos/' . $repo . '/releases/latest', array( 'timeout' => 10, 'headers' => otv_updater_headers() ) );
	$data = 200 === wp_remote_retrieve_response_code( $res ) ? json_decode( (string) wp_remote_retrieve_body( $res ), true ) : null;

	$release = array();
	if ( is_array( $data ) && ! empty( $data['tag_name'] ) && empty( $data['draft'] ) && empty( $data['prerelease'] ) ) {
		$slug = get_template();
		foreach ( (array) ( $data['assets'] ?? array() ) as $asset ) {
			if ( ( $asset['name'] ?? '' ) === $slug . '.zip' ) {
				$package = ( defined( 'OTV_GITHUB_TOKEN' ) && OTV_GITHUB_TOKEN ) ? (string) $asset['url'] : (string) $asset['browser_download_url'];
				// Install only from this repository's release downloads.
				if ( 0 !== stripos( $package, 'https://github.com/' . $repo . '/releases/download/' ) && 0 !== stripos( $package, 'https://api.github.com/repos/' . $repo . '/releases/assets/' ) ) {
					break;
				}
				$release = array(
					'version'   => ltrim( (string) $data['tag_name'], 'vV' ),
					'url'       => (string) $data['html_url'],
					'package'   => $package,
					'published' => (string) ( $data['published_at'] ?? '' ),
				);
				break;
			}
		}
	}
	// Cache failures for an hour, successes for six.
	set_site_transient( $key, $release, $release ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
	return $release ? $release : null;
}

add_filter(
	'update_themes_github.com',
	static function ( $update, $theme_data, $theme_stylesheet ) {
		if ( get_template() !== $theme_stylesheet ) {
			return $update;
		}
		$release = otv_updater_latest_release();
		if ( ! $release || version_compare( $release['version'], (string) $theme_data['Version'], '<=' ) ) {
			return $update;
		}
		return array(
			'theme'        => $theme_stylesheet,
			'version'      => $release['version'],
			'url'          => $release['url'],
			'package'      => $release['package'],
			'requires'     => (string) ( $theme_data['RequiresWP'] ?? '' ),
			'requires_php' => (string) ( $theme_data['RequiresPHP'] ?? '' ),
		);
	},
	10,
	3
);

/*
 * Private repositories: the asset download must go through the API with the
 * token and "Accept: application/octet-stream".
 */
add_filter(
	'http_request_args',
	static function ( $args, $url ) {
		/* Cheap checks first: this runs on every HTTP request the site makes. */
		if ( ! defined( 'OTV_GITHUB_TOKEN' ) || ! OTV_GITHUB_TOKEN || ! str_starts_with( (string) $url, 'https://api.github.com/repos/' ) ) {
			return $args;
		}
		$repo = otv_updater_repo();
		if ( '' !== $repo && str_starts_with( $url, 'https://api.github.com/repos/' . $repo . '/releases/assets/' ) ) {
			$args['headers'] = array_merge( (array) ( $args['headers'] ?? array() ), otv_updater_headers( 'application/octet-stream' ) );
		}
		return $args;
	},
	10,
	2
);

/*
 * "Check again" on Dashboard > Updates also refreshes the release cache.
 * Priority 9: before core's own theme check on this hook, which reads it.
 */
add_action(
	'load-update-core.php',
	static function () {
		// This runs before the screen's own permission check.
		if ( isset( $_GET['force-check'] ) && current_user_can( 'update_themes' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			otv_updater_latest_release( true );
		}
	},
	9
);
