<?php
/**
 * Settings: defaults, reading and sanitising.
 *
 * @package HCCB
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds every setting the plugin uses, in one option.
 */
class HCCB_Settings {

	/**
	 * Cached merged settings.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Layouts the banner supports.
	 *
	 * @return array
	 */
	public static function layouts() {
		return array(
			'box-left'   => __( 'Box, bottom left', 'hc-wp-consent-banner' ),
			'box-right'  => __( 'Box, bottom right', 'hc-wp-consent-banner' ),
			'bar-bottom' => __( 'Bar, bottom of page', 'hc-wp-consent-banner' ),
			'bar-top'    => __( 'Bar, top of page', 'hc-wp-consent-banner' ),
			'popup'      => __( 'Popup, centre of page', 'hc-wp-consent-banner' ),
		);
	}

	/**
	 * Every colour setting, with its label and default (light scheme).
	 *
	 * @return array
	 */
	public static function colour_fields() {
		return array(
			__( 'Banner', 'hc-wp-consent-banner' )             => array(
				'banner_bg'     => array( __( 'Background', 'hc-wp-consent-banner' ), '#ffffff' ),
				'banner_title'  => array( __( 'Title', 'hc-wp-consent-banner' ), '#212121' ),
				'banner_text'   => array( __( 'Text', 'hc-wp-consent-banner' ), '#212121' ),
				'banner_border' => array( __( 'Border', 'hc-wp-consent-banner' ), '#f4f4f4' ),
				'link'          => array( __( 'Links', 'hc-wp-consent-banner' ), '#1863dc' ),
			),
			__( 'Accept button', 'hc-wp-consent-banner' )      => array(
				'accept_bg'     => array( __( 'Background', 'hc-wp-consent-banner' ), '#1863dc' ),
				'accept_text'   => array( __( 'Text', 'hc-wp-consent-banner' ), '#ffffff' ),
				'accept_border' => array( __( 'Border', 'hc-wp-consent-banner' ), '#1863dc' ),
			),
			__( 'Necessary only button', 'hc-wp-consent-banner' ) => array(
				'reject_bg'     => array( __( 'Background', 'hc-wp-consent-banner' ), '#ffffff' ),
				'reject_text'   => array( __( 'Text', 'hc-wp-consent-banner' ), '#1863dc' ),
				'reject_border' => array( __( 'Border', 'hc-wp-consent-banner' ), '#1863dc' ),
			),
			__( 'Manage preferences link or button', 'hc-wp-consent-banner' ) => array(
				'customise_bg'     => array( __( 'Background', 'hc-wp-consent-banner' ), '#ffffff' ),
				'customise_text'   => array( __( 'Text', 'hc-wp-consent-banner' ), '#1863dc' ),
				'customise_border' => array( __( 'Border', 'hc-wp-consent-banner' ), '#1863dc' ),
			),
			__( 'Save preferences button', 'hc-wp-consent-banner' ) => array(
				'save_bg'     => array( __( 'Background', 'hc-wp-consent-banner' ), '#ffffff' ),
				'save_text'   => array( __( 'Text', 'hc-wp-consent-banner' ), '#1863dc' ),
				'save_border' => array( __( 'Border', 'hc-wp-consent-banner' ), '#1863dc' ),
			),
			__( 'Preference centre', 'hc-wp-consent-banner' )  => array(
				'modal_bg'      => array( __( 'Background', 'hc-wp-consent-banner' ), '#ffffff' ),
				'modal_text'    => array( __( 'Text', 'hc-wp-consent-banner' ), '#212121' ),
				'modal_border'  => array( __( 'Dividers', 'hc-wp-consent-banner' ), '#ebebeb' ),
				'toggle_on'     => array( __( 'Toggle on', 'hc-wp-consent-banner' ), '#1863dc' ),
				'toggle_off'    => array( __( 'Toggle off', 'hc-wp-consent-banner' ), '#d0d5d2' ),
				'always_active' => array( __( '"Always active" label', 'hc-wp-consent-banner' ), '#008000' ),
				'overlay'       => array( __( 'Page overlay', 'hc-wp-consent-banner' ), '#000000' ),
			),
			__( 'Revisit consent button', 'hc-wp-consent-banner' ) => array(
				'revisit_bg'   => array( __( 'Background', 'hc-wp-consent-banner' ), '#0056a7' ),
				'revisit_icon' => array( __( 'Icon', 'hc-wp-consent-banner' ), '#ffffff' ),
			),
		);
	}

	/**
	 * The consent categories, in display order.
	 *
	 * @return array
	 */
	public static function category_defaults() {
		return array(
			'necessary'     => array(
				'enabled'     => 1,
				'name'        => __( 'Necessary', 'hc-wp-consent-banner' ),
				'description' => __( 'Necessary cookies are required for the site to work, for example to keep you signed in or remember your consent choices. They cannot be turned off.', 'hc-wp-consent-banner' ),
				'cookies'     => "hccb_consent | 6 months | Stores your cookie consent choices.",
				'patterns'    => '',
			),
			'functional'    => array(
				'enabled'     => 1,
				'name'        => __( 'Functional', 'hc-wp-consent-banner' ),
				'description' => __( 'Functional cookies help with features such as embedded videos and maps, sharing content and collecting feedback.', 'hc-wp-consent-banner' ),
				'cookies'     => '',
				'patterns'    => "youtube.com/embed\nyoutube-nocookie.com/embed\nplayer.vimeo.com\ngoogle.com/maps/embed\nmaps.google.com",
			),
			'analytics'     => array(
				'enabled'     => 1,
				'name'        => __( 'Analytics', 'hc-wp-consent-banner' ),
				'description' => __( 'Analytics cookies help us understand how visitors use the site, such as the number of visitors and where they come from.', 'hc-wp-consent-banner' ),
				'cookies'     => "_ga | 1 year 1 month | Google Analytics: distinguishes visitors.\n_ga_* | 1 year 1 month | Google Analytics: keeps the session state.",
				'patterns'    => "googletagmanager.com/gtag/js\ngoogle-analytics.com\nclarity.ms\nstatic.hotjar.com",
			),
			'performance'   => array(
				'enabled'     => 0,
				'name'        => __( 'Performance', 'hc-wp-consent-banner' ),
				'description' => __( 'Performance cookies help us measure and improve how quickly the site loads and responds.', 'hc-wp-consent-banner' ),
				'cookies'     => '',
				'patterns'    => '',
			),
			'advertisement' => array(
				'enabled'     => 1,
				'name'        => __( 'Advertisement', 'hc-wp-consent-banner' ),
				'description' => __( 'Advertising cookies are used to show you relevant adverts and measure how well our advertising works.', 'hc-wp-consent-banner' ),
				'cookies'     => '',
				'patterns'    => "connect.facebook.net\ngoogleadservices.com\ngooglesyndication.com\ndoubleclick.net\nsnap.licdn.com\nanalytics.tiktok.com\nbat.bing.com\nstatic.ads-twitter.com",
			),
		);
	}

	/**
	 * Full default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		$colours = array();
		foreach ( self::colour_fields() as $group ) {
			foreach ( $group as $key => $field ) {
				$colours[ $key ] = $field[1];
			}
		}

		return array(
			'general'      => array(
				'enabled'           => 1,
				'layout'            => 'box-left',
				'consent_expiry'    => 180,
				'reload_on_consent' => 0,
				'show_reject'       => 1,
				'show_customise'    => 1,
				'customise_style'   => 'link',
				'show_close'        => 0,
				'revisit_enabled'   => 1,
				'revisit_position'  => 'left',
				'policy_url'        => '',
				'revision'          => 1,
			),
			'colours'      => $colours,
			'design'       => array(
				'banner_radius'   => 6,
				'button_radius'   => 4,
				'font_family'     => '',
				'font_size'       => 14,
				'overlay_opacity' => 40,
				'popup_overlay'   => 1,
			),
			'content'      => array(
				'title'         => __( 'We value your privacy', 'hc-wp-consent-banner' ),
				'message'       => __( 'We use cookies to improve your browsing experience, show personalised content and analyse our traffic. By clicking "Accept All", you consent to our use of cookies.', 'hc-wp-consent-banner' ),
				'read_more'     => __( 'Cookie Policy', 'hc-wp-consent-banner' ),
				'accept'        => __( 'Accept All', 'hc-wp-consent-banner' ),
				'reject'        => __( 'Necessary Only', 'hc-wp-consent-banner' ),
				'customise'     => __( 'Manage Preferences', 'hc-wp-consent-banner' ),
				'save'          => __( 'Save My Preferences', 'hc-wp-consent-banner' ),
				'pref_title'    => __( 'Customise Consent Preferences', 'hc-wp-consent-banner' ),
				'pref_intro'    => __( 'We use cookies to help you navigate efficiently and perform certain functions. You will find detailed information about all cookies under each consent category below. Necessary cookies are always on because the site needs them to work.', 'hc-wp-consent-banner' ),
				'always_active' => __( 'Always Active', 'hc-wp-consent-banner' ),
				'show_cookies'  => __( 'Show cookies', 'hc-wp-consent-banner' ),
				'no_cookies'    => __( 'No cookies to display.', 'hc-wp-consent-banner' ),
				'revisit'       => __( 'Cookie settings', 'hc-wp-consent-banner' ),
				'close'         => __( 'Close', 'hc-wp-consent-banner' ),
				'placeholder'   => __( 'This content is blocked until you accept %s cookies.', 'hc-wp-consent-banner' ),
				'placeholder_button' => __( 'Manage preferences', 'hc-wp-consent-banner' ),
			),
			'categories'   => self::category_defaults(),
			'integrations' => array(
				'block_scripts'      => 1,
				'block_iframes'      => 1,
				'gcm_enabled'        => 0,
				'gcm_wait'           => 500,
				'gcm_url_passthrough' => 0,
				'gcm_ads_redaction'  => 0,
				'wp_consent_api'     => 1,
			),
			'updates'      => array(
				'auto_update' => 1,
			),
		);
	}

	/**
	 * Settings merged over the defaults, so new keys always exist.
	 *
	 * @return array
	 */
	public static function get() {
		if ( null === self::$cache ) {
			$saved       = get_option( HCCB_OPTION, array() );
			self::$cache = self::merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		return self::$cache;
	}

	/**
	 * Drop the in-memory cache (after saving).
	 */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Read one value.
	 *
	 * @param string $section Section key.
	 * @param string $key     Field key.
	 * @return mixed
	 */
	public static function value( $section, $key ) {
		$all = self::get();
		return isset( $all[ $section ][ $key ] ) ? $all[ $section ][ $key ] : null;
	}

	/**
	 * Merge saved values over defaults, keeping only known keys.
	 *
	 * @param array $defaults Defaults.
	 * @param array $saved    Saved values.
	 * @return array
	 */
	private static function merge( $defaults, $saved ) {
		$out = $defaults;
		foreach ( $defaults as $key => $default ) {
			if ( ! array_key_exists( $key, $saved ) ) {
				continue;
			}
			if ( is_array( $default ) && is_array( $saved[ $key ] ) ) {
				$out[ $key ] = self::merge( $default, $saved[ $key ] );
			} elseif ( ! is_array( $default ) && ! is_array( $saved[ $key ] ) ) {
				$out[ $key ] = $saved[ $key ];
			}
		}
		return $out;
	}

	/**
	 * Enabled categories, in order.
	 *
	 * @return array
	 */
	public static function active_categories() {
		$cats = self::get()['categories'];
		return array_filter(
			$cats,
			function ( $cat, $slug ) {
				return 'necessary' === $slug || ! empty( $cat['enabled'] );
			},
			ARRAY_FILTER_USE_BOTH
		);
	}

	/**
	 * Parse a category's cookie list ("name | duration | description" per line).
	 *
	 * @param string $text Raw textarea value.
	 * @return array
	 */
	public static function parse_cookies( $text ) {
		$rows = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts  = array_map( 'trim', explode( '|', $line, 3 ) );
			$rows[] = array(
				'name'        => $parts[0],
				'duration'    => isset( $parts[1] ) ? $parts[1] : '',
				'description' => isset( $parts[2] ) ? $parts[2] : '',
			);
		}
		return $rows;
	}

	/**
	 * Parse a pattern list (one per line).
	 *
	 * @param string $text Raw textarea value.
	 * @return array
	 */
	public static function parse_patterns( $text ) {
		return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $text ) ) ) );
	}

	/**
	 * Sanitise a hex colour, falling back to the default.
	 *
	 * @param string $value    Input.
	 * @param string $fallback Default.
	 * @return string
	 */
	private static function colour( $value, $fallback ) {
		$value = sanitize_hex_color( trim( (string) $value ) );
		return $value ? $value : $fallback;
	}

	/**
	 * Clamp an integer.
	 *
	 * @param mixed $value Input.
	 * @param int   $min   Minimum.
	 * @param int   $max   Maximum.
	 * @return int
	 */
	private static function int( $value, $min, $max ) {
		return max( $min, min( $max, (int) $value ) );
	}

	/**
	 * Sanitise the whole settings array from the admin form.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$current  = self::get();
		// options.php has already unslashed the input.
		$input    = is_array( $input ) ? $input : array();
		$out      = $defaults;

		// General.
		$g                                    = isset( $input['general'] ) ? (array) $input['general'] : array();
		$out['general']['enabled']            = empty( $g['enabled'] ) ? 0 : 1;
		$out['general']['layout']             = ( isset( $g['layout'] ) && array_key_exists( $g['layout'], self::layouts() ) ) ? $g['layout'] : $defaults['general']['layout'];
		$out['general']['consent_expiry']     = self::int( isset( $g['consent_expiry'] ) ? $g['consent_expiry'] : 180, 1, 3650 );
		$out['general']['reload_on_consent']  = empty( $g['reload_on_consent'] ) ? 0 : 1;
		$out['general']['show_reject']        = empty( $g['show_reject'] ) ? 0 : 1;
		$out['general']['show_customise']     = empty( $g['show_customise'] ) ? 0 : 1;
		$out['general']['customise_style']    = ( isset( $g['customise_style'] ) && 'button' === $g['customise_style'] ) ? 'button' : 'link';
		$out['general']['show_close']         = empty( $g['show_close'] ) ? 0 : 1;
		$out['general']['revisit_enabled']    = empty( $g['revisit_enabled'] ) ? 0 : 1;
		$out['general']['revisit_position']   = ( isset( $g['revisit_position'] ) && 'right' === $g['revisit_position'] ) ? 'right' : 'left';
		$out['general']['policy_url']         = isset( $g['policy_url'] ) ? esc_url_raw( trim( $g['policy_url'] ) ) : '';
		// WordPress can run this callback twice on one save, so only bump the
		// revision when the input has not been bumped already.
		$current_rev                          = max( 1, (int) $current['general']['revision'] );
		$input_rev                            = isset( $g['revision'] ) ? (int) $g['revision'] : 0;
		$out['general']['revision']           = max( $current_rev, $input_rev );
		if ( ! empty( $g['reset_consent'] ) && $input_rev <= $current_rev ) {
			++$out['general']['revision'];
		}

		// Colours.
		$c = isset( $input['colours'] ) ? (array) $input['colours'] : array();
		foreach ( $defaults['colours'] as $key => $default ) {
			$out['colours'][ $key ] = self::colour( isset( $c[ $key ] ) ? $c[ $key ] : '', $default );
		}

		// Design.
		$d                                   = isset( $input['design'] ) ? (array) $input['design'] : array();
		$out['design']['banner_radius']      = self::int( isset( $d['banner_radius'] ) ? $d['banner_radius'] : 6, 0, 40 );
		$out['design']['button_radius']      = self::int( isset( $d['button_radius'] ) ? $d['button_radius'] : 4, 0, 40 );
		$out['design']['font_size']          = self::int( isset( $d['font_size'] ) ? $d['font_size'] : 14, 10, 24 );
		$out['design']['overlay_opacity']    = self::int( isset( $d['overlay_opacity'] ) ? $d['overlay_opacity'] : 40, 0, 100 );
		$out['design']['popup_overlay']      = empty( $d['popup_overlay'] ) ? 0 : 1;
		$out['design']['font_family']        = isset( $d['font_family'] ) ? preg_replace( '/[^a-zA-Z0-9 ,\'"\-_]/', '', $d['font_family'] ) : '';

		// Content.
		$t = isset( $input['content'] ) ? (array) $input['content'] : array();
		foreach ( $defaults['content'] as $key => $default ) {
			if ( ! isset( $t[ $key ] ) ) {
				continue;
			}
			$out['content'][ $key ] = 'message' === $key || 'pref_intro' === $key
				? wp_kses( $t[ $key ], self::allowed_html() )
				: sanitize_text_field( $t[ $key ] );
		}

		// Categories.
		$cats = isset( $input['categories'] ) ? (array) $input['categories'] : array();
		foreach ( $defaults['categories'] as $slug => $default ) {
			$cat                                     = isset( $cats[ $slug ] ) ? (array) $cats[ $slug ] : array();
			$out['categories'][ $slug ]['enabled']     = 'necessary' === $slug ? 1 : ( empty( $cat['enabled'] ) ? 0 : 1 );
			$out['categories'][ $slug ]['name']        = isset( $cat['name'] ) && '' !== trim( $cat['name'] ) ? sanitize_text_field( $cat['name'] ) : $default['name'];
			$out['categories'][ $slug ]['description'] = isset( $cat['description'] ) ? wp_kses( $cat['description'], self::allowed_html() ) : $default['description'];
			$out['categories'][ $slug ]['cookies']     = isset( $cat['cookies'] ) ? sanitize_textarea_field( $cat['cookies'] ) : $default['cookies'];
			$out['categories'][ $slug ]['patterns']    = isset( $cat['patterns'] ) ? sanitize_textarea_field( $cat['patterns'] ) : $default['patterns'];
		}

		// Integrations.
		$i                                          = isset( $input['integrations'] ) ? (array) $input['integrations'] : array();
		$out['integrations']['block_scripts']       = empty( $i['block_scripts'] ) ? 0 : 1;
		$out['integrations']['block_iframes']       = empty( $i['block_iframes'] ) ? 0 : 1;
		$out['integrations']['gcm_enabled']         = empty( $i['gcm_enabled'] ) ? 0 : 1;
		$out['integrations']['gcm_wait']            = self::int( isset( $i['gcm_wait'] ) ? $i['gcm_wait'] : 500, 0, 10000 );
		$out['integrations']['gcm_url_passthrough'] = empty( $i['gcm_url_passthrough'] ) ? 0 : 1;
		$out['integrations']['gcm_ads_redaction']   = empty( $i['gcm_ads_redaction'] ) ? 0 : 1;
		$out['integrations']['wp_consent_api']      = empty( $i['wp_consent_api'] ) ? 0 : 1;

		// Updates.
		$u                                 = isset( $input['updates'] ) ? (array) $input['updates'] : array();
		$out['updates']['auto_update']     = empty( $u['auto_update'] ) ? 0 : 1;

		self::flush();
		return $out;
	}

	/**
	 * Tags allowed in the banner message and descriptions.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		return array(
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'br'     => array(),
		);
	}
}
