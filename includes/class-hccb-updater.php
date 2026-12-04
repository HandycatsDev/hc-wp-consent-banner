<?php
/**
 * Updates from GitHub Releases, with WordPress auto-updates on by default.
 *
 * Each release on GitHub must have a tag such as "v1.2.0" and a zip asset
 * named "hc-wp-consent-banner.zip" (the release workflow builds it).
 *
 * For a private repository, define HCCB_GITHUB_TOKEN in wp-config.php with a
 * read-only token. A public repository needs no token.
 *
 * @package HCCB
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feeds GitHub release information into the WordPress update system.
 */
class HCCB_Updater {

	/**
	 * Transient holding the latest release.
	 */
	const CACHE = 'hccb_github_release';

	/**
	 * Name of the zip asset on each release.
	 */
	const ASSET = 'hc-wp-consent-banner.zip';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_folder' ), 10, 4 );
		add_filter( 'auto_update_plugin', array( __CLASS__, 'auto_update' ), 10, 2 );
		add_filter( 'http_request_args', array( __CLASS__, 'auth' ), 10, 2 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'flush' ), 10, 0 );
	}

	/**
	 * Optional GitHub token for a private repository.
	 *
	 * @return string
	 */
	private static function token() {
		return defined( 'HCCB_GITHUB_TOKEN' ) ? (string) HCCB_GITHUB_TOKEN : '';
	}

	/**
	 * Forget the cached release (after an update or on "Check now").
	 */
	public static function flush() {
		delete_site_transient( self::CACHE );
	}

	/**
	 * Fetch the latest release from GitHub, cached for six hours.
	 *
	 * @param bool $force Skip the cache.
	 * @return array|null
	 */
	public static function release( $force = false ) {
		$cached = $force ? false : get_site_transient( self::CACHE );
		if ( is_array( $cached ) ) {
			return empty( $cached['version'] ) ? null : $cached;
		}

		$response = wp_remote_get(
			'https://api.github.com/repos/' . HCCB_GITHUB_REPO . '/releases/latest',
			array(
				'timeout' => 10,
				'headers' => array( 'Accept' => 'application/vnd.github+json' ),
			)
		);

		$release = array();
		if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $data ) && ! empty( $data['tag_name'] ) && empty( $data['draft'] ) && empty( $data['prerelease'] ) ) {
				$package = '';
				foreach ( isset( $data['assets'] ) ? (array) $data['assets'] : array() as $asset ) {
					if ( isset( $asset['name'] ) && self::ASSET === $asset['name'] ) {
						// With a token, private assets must be fetched through the API URL.
						$package = self::token() ? $asset['url'] : $asset['browser_download_url'];
						break;
					}
				}
				if ( '' === $package && ! empty( $data['zipball_url'] ) ) {
					$package = $data['zipball_url'];
				}
				$release = array(
					'version'   => ltrim( $data['tag_name'], 'vV' ),
					'package'   => $package,
					'url'       => isset( $data['html_url'] ) ? $data['html_url'] : 'https://github.com/' . HCCB_GITHUB_REPO,
					'changelog' => isset( $data['body'] ) ? (string) $data['body'] : '',
					'published' => isset( $data['published_at'] ) ? $data['published_at'] : '',
				);
			}
		}

		// Cache failures too (for an hour) so a GitHub outage does not slow wp-admin.
		set_site_transient( self::CACHE, $release, empty( $release ) ? HOUR_IN_SECONDS : 6 * HOUR_IN_SECONDS );
		return empty( $release ) ? null : $release;
	}

	/**
	 * Add our update to the plugins update transient.
	 *
	 * @param object $transient Update transient.
	 * @return object
	 */
	public static function check( $transient ) {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}
		$release = self::release();
		if ( ! $release ) {
			return $transient;
		}

		$item = (object) array(
			'id'            => 'github.com/' . HCCB_GITHUB_REPO,
			'slug'          => dirname( HCCB_BASENAME ),
			'plugin'        => HCCB_BASENAME,
			'new_version'   => $release['version'],
			'url'           => $release['url'],
			'package'       => $release['package'],
			'requires_php'  => '7.4',
			'icons'         => array(),
			'banners'       => array(),
			'compatibility' => new stdClass(),
		);

		if ( version_compare( $release['version'], HCCB_VERSION, '>' ) ) {
			$transient->response[ HCCB_BASENAME ] = $item;
			unset( $transient->no_update[ HCCB_BASENAME ] );
		} else {
			$transient->no_update[ HCCB_BASENAME ] = $item;
		}
		return $transient;
	}

	/**
	 * "View details" popup on the Plugins screen.
	 *
	 * @param false|object|array $result Result so far.
	 * @param string             $action API action.
	 * @param object             $args   Arguments.
	 * @return false|object|array
	 */
	public static function info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || dirname( HCCB_BASENAME ) !== $args->slug ) {
			return $result;
		}
		$release = self::release();
		$version = $release ? $release['version'] : HCCB_VERSION;

		return (object) array(
			'name'          => 'HC WP Consent Banner',
			'slug'          => dirname( HCCB_BASENAME ),
			'version'       => $version,
			'author'        => '<a href="https://handycats.com">Handy Cats</a>',
			'homepage'      => 'https://github.com/' . HCCB_GITHUB_REPO,
			'requires'      => '6.0',
			'requires_php'  => '7.4',
			'last_updated'  => $release ? $release['published'] : '',
			'download_link' => $release ? $release['package'] : '',
			'sections'      => array(
				'description' => esc_html__( 'A lightweight, brandable cookie consent banner with a preference centre, script blocking, Google Consent Mode v2 and WP Consent API support.', 'hc-wp-consent-banner' ),
				'changelog'   => $release && '' !== $release['changelog'] ? wpautop( esc_html( $release['changelog'] ) ) : esc_html__( 'See the GitHub releases page.', 'hc-wp-consent-banner' ),
			),
		);
	}

	/**
	 * GitHub zipballs unpack to "Owner-repo-sha/"; rename to the plugin folder.
	 *
	 * @param string      $source        Unpacked source folder.
	 * @param string      $remote_source Parent folder.
	 * @param WP_Upgrader $upgrader      Upgrader.
	 * @param array       $extra         Extra args.
	 * @return string|WP_Error
	 */
	public static function fix_folder( $source, $remote_source, $upgrader, $extra = array() ) {
		global $wp_filesystem;
		if ( empty( $extra['plugin'] ) || HCCB_BASENAME !== $extra['plugin'] ) {
			return $source;
		}
		$wanted = trailingslashit( $remote_source ) . dirname( HCCB_BASENAME ) . '/';
		if ( trailingslashit( $source ) === $wanted ) {
			return $source;
		}
		if ( $wp_filesystem && $wp_filesystem->move( $source, $wanted, true ) ) {
			return $wanted;
		}
		return new WP_Error( 'hccb_rename_failed', __( 'Could not rename the update folder.', 'hc-wp-consent-banner' ) );
	}

	/**
	 * Turn on WordPress auto-updates for this plugin when the setting is on.
	 *
	 * @param bool|null $update Current decision.
	 * @param object    $item   Plugin update item.
	 * @return bool|null
	 */
	public static function auto_update( $update, $item ) {
		if ( isset( $item->plugin ) && HCCB_BASENAME === $item->plugin && HCCB_Settings::value( 'updates', 'auto_update' ) ) {
			return true;
		}
		return $update;
	}

	/**
	 * Add the token to GitHub requests for this repository, when one is set.
	 *
	 * @param array  $args Request args.
	 * @param string $url  Request URL.
	 * @return array
	 */
	public static function auth( $args, $url ) {
		$token = self::token();
		if ( '' === $token || false === strpos( $url, 'api.github.com/repos/' . HCCB_GITHUB_REPO ) ) {
			return $args;
		}
		$args['headers']                  = isset( $args['headers'] ) ? (array) $args['headers'] : array();
		$args['headers']['Authorization'] = 'Bearer ' . $token;
		if ( false !== strpos( $url, '/releases/assets/' ) ) {
			$args['headers']['Accept'] = 'application/octet-stream';
		}
		return $args;
	}
}
