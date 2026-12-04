<?php
/**
 * Plugin Name:       HC WP Consent Banner
 * Plugin URI:        https://github.com/HandycatsDev/hc-wp-consent-banner
 * Description:       A lightweight, brandable cookie consent banner with a preference centre, script blocking, Google Consent Mode v2 and WP Consent API support.
 * Version:           1.1.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Handy Cats
 * Author URI:        https://handycats.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hc-wp-consent-banner
 * Update URI:        https://github.com/HandycatsDev/hc-wp-consent-banner
 *
 * @package HCCB
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HCCB_VERSION', '1.1.2' );
define( 'HCCB_FILE', __FILE__ );
define( 'HCCB_DIR', plugin_dir_path( __FILE__ ) );
define( 'HCCB_URL', plugin_dir_url( __FILE__ ) );
define( 'HCCB_BASENAME', plugin_basename( __FILE__ ) );
define( 'HCCB_OPTION', 'hccb_settings' );
define( 'HCCB_GITHUB_REPO', 'HandycatsDev/hc-wp-consent-banner' );

require_once HCCB_DIR . 'includes/class-hccb-settings.php';
require_once HCCB_DIR . 'includes/class-hccb-template.php';
require_once HCCB_DIR . 'includes/class-hccb-frontend.php';
require_once HCCB_DIR . 'includes/class-hccb-blocker.php';
require_once HCCB_DIR . 'includes/class-hccb-integrations.php';
require_once HCCB_DIR . 'includes/class-hccb-updater.php';
require_once HCCB_DIR . 'includes/class-hccb-admin.php';

/**
 * Start the plugin.
 */
function hccb_init() {
	load_plugin_textdomain( 'hc-wp-consent-banner', false, dirname( HCCB_BASENAME ) . '/languages' );
	hccb_maybe_upgrade();

	HCCB_Updater::init();
	HCCB_Integrations::init();
	HCCB_Frontend::shortcodes();

	if ( is_admin() ) {
		HCCB_Admin::init();
	} else {
		HCCB_Frontend::init();
		HCCB_Blocker::init();
	}
}
// "init" (not "plugins_loaded") so translations load at the right time.
add_action( 'init', 'hccb_init', 0 );

/**
 * One-time changes when a site updates to a new version.
 */
function hccb_maybe_upgrade() {
	$installed = get_option( 'hccb_version', '1.0.0' );
	if ( version_compare( $installed, HCCB_VERSION, '>=' ) ) {
		return;
	}
	$settings = get_option( HCCB_OPTION );
	if ( is_array( $settings ) && version_compare( $installed, '1.1.0', '<' ) && isset( $settings['content'] ) ) {
		// 1.1.0: "Manage Preferences" replaces the old default label.
		if ( isset( $settings['content']['customise'] ) && 'Customise' === $settings['content']['customise'] ) {
			$settings['content']['customise'] = 'Manage Preferences';
		}
	}
	if ( is_array( $settings ) && version_compare( $installed, '1.1.2', '<' ) && isset( $settings['content'] ) ) {
		// 1.1.2: back to "Reject All" (1.1.0 and 1.1.1 used "Necessary Only").
		if ( isset( $settings['content']['reject'] ) && 'Necessary Only' === $settings['content']['reject'] ) {
			$settings['content']['reject'] = 'Reject All';
		}
	}
	if ( is_array( $settings ) && version_compare( $installed, '1.1.2', '<' ) ) {
		// Save directly, without running the form sanitiser.
		remove_all_filters( 'sanitize_option_' . HCCB_OPTION );
		update_option( HCCB_OPTION, $settings );
		HCCB_Settings::flush();
	}
	update_option( 'hccb_version', HCCB_VERSION );
}

/**
 * Store the defaults on first activation so the banner works straight away.
 */
function hccb_activate() {
	if ( false === get_option( HCCB_OPTION ) ) {
		add_option( HCCB_OPTION, HCCB_Settings::defaults() );
		update_option( 'hccb_version', HCCB_VERSION );
	}
}
register_activation_hook( __FILE__, 'hccb_activate' );

/**
 * Settings link on the Plugins screen.
 *
 * @param array $links Existing links.
 * @return array
 */
function hccb_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=hccb' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'hc-wp-consent-banner' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . HCCB_BASENAME, 'hccb_action_links' );
