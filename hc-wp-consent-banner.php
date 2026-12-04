<?php
/**
 * Plugin Name:       HC WP Consent Banner
 * Plugin URI:        https://github.com/HandycatsDev/hc-wp-consent-banner
 * Description:       A lightweight, brandable cookie consent banner with a preference centre, script blocking, Google Consent Mode v2 and WP Consent API support.
 * Version:           1.0.0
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

define( 'HCCB_VERSION', '1.0.0' );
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
 * Store the defaults on first activation so the banner works straight away.
 */
function hccb_activate() {
	if ( false === get_option( HCCB_OPTION ) ) {
		add_option( HCCB_OPTION, HCCB_Settings::defaults() );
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
