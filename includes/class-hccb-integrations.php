<?php
/**
 * Third-party integrations: WP Consent API and caching/optimisation plugins.
 *
 * @package HCCB
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Small hooks that make other plugins play nicely with the banner.
 */
class HCCB_Integrations {

	/**
	 * Hook in.
	 */
	public static function init() {
		// WP Consent API: declare that this plugin sets consent.
		if ( HCCB_Settings::value( 'integrations', 'wp_consent_api' ) ) {
			add_filter( 'wp_consent_api_registered_' . HCCB_BASENAME, '__return_true' );
			// Tell server-side checks (wp_has_consent) that consent is opt-in.
			add_filter(
				'wp_get_consent_type',
				function () {
					return 'optin';
				}
			);
		}

		// Keep the banner scripts out of delay/defer/combine features, so the
		// banner and Consent Mode defaults run before anything they control.
		add_filter( 'rocket_delay_js_exclusions', array( __CLASS__, 'exclusions' ) );
		add_filter( 'rocket_exclude_js', array( __CLASS__, 'exclusions' ) );
		add_filter( 'rocket_exclude_defer_js', array( __CLASS__, 'exclusions' ) );
		add_filter( 'rocket_excluded_inline_js_content', array( __CLASS__, 'inline_exclusions' ) );
		add_filter( 'litespeed_optm_js_defer_exc', array( __CLASS__, 'exclusions' ) );
		add_filter( 'litespeed_optimize_js_excludes', array( __CLASS__, 'exclusions' ) );
		add_filter( 'autoptimize_filter_js_exclude', array( __CLASS__, 'autoptimize' ) );
		add_filter( 'sgo_js_minify_exclude', array( __CLASS__, 'handles' ) );
		add_filter( 'sgo_js_async_exclude', array( __CLASS__, 'handles' ) );
		add_filter( 'sgo_javascript_combine_exclude', array( __CLASS__, 'handles' ) );
	}

	/**
	 * Add file/inline markers to an exclusion list.
	 *
	 * @param mixed $list Existing list.
	 * @return array
	 */
	public static function exclusions( $list ) {
		$list   = is_array( $list ) ? $list : array();
		$list[] = 'hc-wp-consent-banner/assets/js/banner';
		$list[] = 'hccb-bootstrap';
		$list[] = 'hccbConfig';
		return $list;
	}

	/**
	 * WP Rocket inline-script exclusions.
	 *
	 * @param mixed $list Existing list.
	 * @return array
	 */
	public static function inline_exclusions( $list ) {
		$list   = is_array( $list ) ? $list : array();
		$list[] = 'hccbStoredConsent';
		$list[] = 'hccbConfig';
		return $list;
	}

	/**
	 * Autoptimize exclusions (comma-separated string).
	 *
	 * @param string $list Existing list.
	 * @return string
	 */
	public static function autoptimize( $list ) {
		return trim( (string) $list . ', hc-wp-consent-banner/assets/js/banner, hccbStoredConsent, hccbConfig', ', ' );
	}

	/**
	 * SiteGround Optimizer exclusions (script handles).
	 *
	 * @param mixed $list Existing list.
	 * @return array
	 */
	public static function handles( $list ) {
		$list   = is_array( $list ) ? $list : array();
		$list[] = 'hccb-banner';
		return $list;
	}
}
