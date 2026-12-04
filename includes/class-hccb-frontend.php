<?php
/**
 * Front-end output: head bootstrap, assets, banner markup and shortcodes.
 *
 * @package HCCB
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts the banner on the site.
 */
class HCCB_Frontend {

	/**
	 * Name of the consent cookie.
	 */
	const COOKIE = 'hccb_consent';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'wp', array( __CLASS__, 'maybe_hook' ) );
	}

	/**
	 * Register shortcodes (everywhere, so AJAX-rendered content works too).
	 */
	public static function shortcodes() {
		add_shortcode( 'hccb_cookie_list', array( __CLASS__, 'shortcode_cookie_list' ) );
		add_shortcode( 'hccb_preferences', array( __CLASS__, 'shortcode_preferences' ) );
	}

	/**
	 * Add the output hooks once the request is parsed.
	 */
	public static function maybe_hook() {
		if ( ! self::should_load() ) {
			return;
		}
		add_action( 'wp_head', array( __CLASS__, 'head_bootstrap' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ), 5 );
	}

	/**
	 * Whether the banner should run on this request.
	 *
	 * @return bool
	 */
	public static function should_load() {
		$load = (bool) HCCB_Settings::value( 'general', 'enabled' );
		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() ) {
			$load = false;
		}
		// Page builder editors.
		if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['et_fb'] ) || isset( $_GET['fl_builder'] ) || isset( $_GET['bricks'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$load = false;
		}
		/**
		 * Filter whether the consent banner loads on this request.
		 *
		 * @param bool $load Whether to load.
		 */
		return (bool) apply_filters( 'hccb_should_load', $load );
	}

	/**
	 * Slugs of enabled, optional categories.
	 *
	 * @return array
	 */
	private static function optional_categories() {
		return array_values( array_diff( array_keys( HCCB_Settings::active_categories() ), array( 'necessary' ) ) );
	}

	/**
	 * Inline script printed first in <head>: reads stored consent and sets
	 * Google Consent Mode defaults before any Google tag loads.
	 */
	public static function head_bootstrap() {
		$s   = HCCB_Settings::get();
		$cfg = array(
			'name'   => self::COOKIE,
			'rev'    => (int) $s['general']['revision'],
			'gcm'    => (bool) $s['integrations']['gcm_enabled'],
			'wait'   => (int) $s['integrations']['gcm_wait'],
			'up'     => (bool) $s['integrations']['gcm_url_passthrough'],
			'redact' => (bool) $s['integrations']['gcm_ads_redaction'],
			'api'    => (bool) $s['integrations']['wp_consent_api'],
		);
		?>
<script id="hccb-bootstrap" data-hccb-ignore>
(function(c){
	var consent=null;
	try{var m=document.cookie.match(new RegExp('(?:^|; )'+c.name+'=([^;]*)'));if(m){var v=JSON.parse(decodeURIComponent(m[1]));if(v&&v.rev===c.rev&&v.cats){consent=v;}}}catch(e){}
	window.hccbStoredConsent=consent;
	if(c.gcm){
		window.dataLayer=window.dataLayer||[];
		window.gtag=window.gtag||function(){window.dataLayer.push(arguments);};
		var g=function(k){return consent&&consent.cats[k]?'granted':'denied';};
		window.gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',functionality_storage:'denied',personalization_storage:'denied',security_storage:'granted',wait_for_update:c.wait});
		if(c.redact){window.gtag('set','ads_data_redaction',true);}
		if(c.up){window.gtag('set','url_passthrough',true);}
		if(consent){window.gtag('consent','update',{ad_storage:g('advertisement'),ad_user_data:g('advertisement'),ad_personalization:g('advertisement'),analytics_storage:g('analytics'),functionality_storage:g('functional'),personalization_storage:g('functional'),security_storage:'granted'});}
	}
	if(c.api){window.wp_consent_type='optin';try{document.dispatchEvent(new CustomEvent('wp_consent_type_defined'));}catch(e){}}
})(<?php echo wp_json_encode( $cfg ); ?>);
</script>
		<?php
	}

	/**
	 * Styles and scripts.
	 */
	public static function enqueue() {
		$s = HCCB_Settings::get();

		wp_enqueue_style( 'hccb-banner', HCCB_URL . 'assets/css/banner.css', array(), HCCB_VERSION );
		wp_enqueue_script( 'hccb-banner', HCCB_URL . 'assets/js/banner.js', array(), HCCB_VERSION, array( 'in_footer' => true ) );

		$cookies = array();
		$names   = array();
		foreach ( HCCB_Settings::active_categories() as $slug => $cat ) {
			$names[ $slug ]   = $cat['name'];
			$cookies[ $slug ] = wp_list_pluck( HCCB_Settings::parse_cookies( $cat['cookies'] ), 'name' );
		}

		$config = array(
			'cookieName'        => self::COOKIE,
			'expiryDays'        => (int) $s['general']['consent_expiry'],
			'revision'          => (int) $s['general']['revision'],
			'reload'            => (bool) $s['general']['reload_on_consent'],
			'categories'        => self::optional_categories(),
			'categoryNames'     => $names,
			'cookies'           => $cookies,
			'gcm'               => (bool) $s['integrations']['gcm_enabled'],
			'consentApi'        => (bool) $s['integrations']['wp_consent_api'],
			'path'              => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
			'domain'            => defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
			'placeholder'       => $s['content']['placeholder'],
			'placeholderButton' => $s['content']['placeholder_button'],
		);

		wp_add_inline_script( 'hccb-banner', 'window.hccbConfig = ' . wp_json_encode( $config ) . ';', 'before' );
	}

	/**
	 * Banner markup in the footer.
	 */
	public static function footer() {
		echo HCCB_Template::render( HCCB_Settings::get() ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/**
	 * [hccb_cookie_list] – the cookie list, grouped by category.
	 *
	 * @param array $atts Attributes. "category" limits to one category slug.
	 * @return string
	 */
	public static function shortcode_cookie_list( $atts ) {
		$atts    = shortcode_atts( array( 'category' => '' ), $atts, 'hccb_cookie_list' );
		$content = HCCB_Settings::value( 'content', 'no_cookies' );
		$html    = '<div class="hccb-cookie-list">';
		foreach ( HCCB_Settings::active_categories() as $slug => $cat ) {
			if ( '' !== $atts['category'] && $atts['category'] !== $slug ) {
				continue;
			}
			$html .= '<h3>' . esc_html( $cat['name'] ) . '</h3>';
			$html .= '<p>' . wp_kses( $cat['description'], HCCB_Settings::allowed_html() ) . '</p>';
			$html .= HCCB_Template::cookie_table( $cat, array( 'no_cookies' => $content ) );
		}
		return $html . '</div>';
	}

	/**
	 * [hccb_preferences] – a link that reopens the preference centre.
	 *
	 * @param array $atts Attributes. "text" sets the label.
	 * @return string
	 */
	public static function shortcode_preferences( $atts ) {
		$atts = shortcode_atts( array( 'text' => HCCB_Settings::value( 'content', 'revisit' ) ), $atts, 'hccb_preferences' );
		return '<a href="#hccb-preferences" class="hccb-open-preferences">' . esc_html( $atts['text'] ) . '</a>';
	}
}
