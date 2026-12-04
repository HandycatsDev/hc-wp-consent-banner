<?php
/**
 * Remove plugin data when the plugin is deleted.
 *
 * @package HCCB
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'hccb_settings' );
delete_option( 'hccb_version' );
delete_site_transient( 'hccb_github_release' );
