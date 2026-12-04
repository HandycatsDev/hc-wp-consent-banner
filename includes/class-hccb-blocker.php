<?php
/**
 * Blocks scripts and iframes until the visitor consents to their category.
 *
 * The page is always served with matching scripts blocked (so it is safe to
 * cache); the banner script unblocks them in the browser once consent exists.
 *
 * @package HCCB
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rewrites matching <script> and <iframe> tags in the page output.
 */
class HCCB_Blocker {

	/**
	 * Pattern => category slug.
	 *
	 * @var array
	 */
	private static $patterns = array();

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'start' ), 1 );
	}

	/**
	 * Start buffering the page if blocking is on.
	 */
	public static function start() {
		$s = HCCB_Settings::get();
		if ( ! HCCB_Frontend::should_load() || is_customize_preview() ) {
			return;
		}
		if ( empty( $s['integrations']['block_scripts'] ) && empty( $s['integrations']['block_iframes'] ) ) {
			return;
		}
		self::$patterns = self::patterns();
		if ( empty( self::$patterns ) ) {
			return;
		}
		ob_start( array( __CLASS__, 'process' ) );
	}

	/**
	 * Build the pattern map from the enabled optional categories.
	 *
	 * @return array
	 */
	public static function patterns() {
		$s   = HCCB_Settings::get();
		$map = array();
		foreach ( HCCB_Settings::active_categories() as $slug => $cat ) {
			if ( 'necessary' === $slug ) {
				continue;
			}
			foreach ( HCCB_Settings::parse_patterns( $cat['patterns'] ) as $pattern ) {
				// With Consent Mode on, Google tags load and follow the consent signals instead.
				if ( ! empty( $s['integrations']['gcm_enabled'] ) && preg_match( '/googletagmanager\.com|google-analytics\.com/i', $pattern ) ) {
					continue;
				}
				if ( ! isset( $map[ $pattern ] ) ) {
					$map[ $pattern ] = $slug;
				}
			}
		}
		/**
		 * Filter the blocking patterns.
		 *
		 * @param array $map Pattern (plain text, matched case-insensitively) => category slug.
		 */
		return (array) apply_filters( 'hccb_block_patterns', $map );
	}

	/**
	 * Find the category for a URL or inline script body.
	 *
	 * @param string $haystack Text to test.
	 * @param bool   $inline   Testing an inline script body.
	 * @return string|null
	 */
	private static function match( $haystack, $inline = false ) {
		if ( '' === $haystack ) {
			return null;
		}
		foreach ( self::$patterns as $pattern => $slug ) {
			if ( $inline && self::is_embed_pattern( $pattern ) ) {
				continue;
			}
			if ( false !== stripos( $haystack, $pattern ) ) {
				return $slug;
			}
		}
		return null;
	}

	/**
	 * Read one attribute from a tag's attribute string.
	 *
	 * @param string $attrs Attribute string.
	 * @param string $name  Attribute name.
	 * @return string|null
	 */
	private static function attr( $attrs, $name ) {
		if ( preg_match( '/\s' . preg_quote( $name, '/' ) . '\s*=\s*(["\'])(.*?)\1/is', $attrs, $m ) ) {
			return $m[2];
		}
		if ( preg_match( '/\s' . preg_quote( $name, '/' ) . '\s*=\s*([^\s"\'>]+)/i', $attrs, $m ) ) {
			return $m[1];
		}
		return null;
	}

	/**
	 * Remove one attribute from a tag's attribute string.
	 *
	 * @param string $attrs Attribute string.
	 * @param string $name  Attribute name.
	 * @return string
	 */
	private static function remove_attr( $attrs, $name ) {
		return preg_replace( '/\s' . preg_quote( $name, '/' ) . '\s*=\s*(?:(["\']).*?\1|[^\s"\'>]+)/is', '', $attrs );
	}

	/**
	 * Output buffer callback.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	public static function process( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<html' ) ) {
			return $html;
		}
		$s       = HCCB_Settings::get();
		$scripts = ! empty( $s['integrations']['block_scripts'] );
		$iframes = ! empty( $s['integrations']['block_iframes'] );
		$out     = '';
		$pos     = 0;
		$len     = strlen( $html );

		// Walk the page script by script, so iframes are only rewritten in real
		// markup (never inside JS strings) and no regex has to span a large script.
		while ( $pos < $len && preg_match( '#<script\b[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE, $pos ) ) {
			$open_at = $m[0][1];
			$open    = $m[0][0];
			$body_at = $open_at + strlen( $open );
			$close   = stripos( $html, '</script>', $body_at );
			if ( false === $close ) {
				break;
			}
			$markup = substr( $html, $pos, $open_at - $pos );
			$out   .= $iframes ? self::iframes( $markup ) : $markup;
			$body   = substr( $html, $body_at, $close - $body_at );
			$out   .= $scripts ? self::script( $open, $body ) : $open . $body;
			$out   .= '</script>';
			$pos    = $close + 9;
		}
		$rest = substr( $html, $pos );
		return $out . ( $iframes ? self::iframes( $rest ) : $rest );
	}

	/**
	 * Rewrite iframes in a piece of markup that contains no scripts.
	 *
	 * @param string $markup Markup.
	 * @return string
	 */
	private static function iframes( $markup ) {
		if ( false === stripos( $markup, '<iframe' ) ) {
			return $markup;
		}
		$result = preg_replace_callback( '#<iframe\b([^>]*)>#i', array( __CLASS__, 'iframe' ), $markup );
		return null === $result ? $markup : $result;
	}

	/**
	 * Whether a pattern describes an embed (iframe) rather than a script.
	 * Embed patterns are not tested against inline script bodies, where they
	 * usually appear as settings for video or map widgets.
	 *
	 * @param string $pattern Pattern.
	 * @return bool
	 */
	private static function is_embed_pattern( $pattern ) {
		return (bool) preg_match( '#/embed|player\.vimeo\.com|maps\.google\.|google\.[a-z.]+/maps#i', $pattern );
	}

	/**
	 * Block one script tag if it matches.
	 *
	 * @param string $open Opening tag.
	 * @param string $body Script body.
	 * @return string Opening tag (rewritten if blocked) followed by the body.
	 */
	private static function script( $open, $body ) {
		$attrs = substr( $open, 7, -1 );
		$id    = (string) self::attr( $attrs, 'id' );
		// Our own scripts, scripts already handled, and wp_localize_script data.
		if ( false !== stripos( $attrs, 'data-hccb-' ) || 0 === strpos( $id, 'hccb-' ) || '-js-extra' === substr( $id, -9 ) ) {
			return $open . $body;
		}
		$type = self::attr( $attrs, 'type' );
		$type = null === $type ? '' : strtolower( trim( $type ) );
		if ( ! in_array( $type, array( '', 'text/javascript', 'application/javascript', 'module' ), true ) ) {
			return $open . $body;
		}
		$src  = self::attr( $attrs, 'src' );
		$slug = null !== $src ? self::match( $src ) : self::match( $body, true );
		if ( null === $slug ) {
			return $open . $body;
		}
		$attrs  = self::remove_attr( $attrs, 'type' );
		$attrs .= ' type="text/plain" data-hccb-category="' . esc_attr( $slug ) . '"';
		if ( 'module' === $type ) {
			$attrs .= ' data-hccb-type="module"';
		}
		return '<script' . $attrs . '>' . $body;
	}

	/**
	 * Block one iframe if it matches.
	 *
	 * @param array $m Regex match.
	 * @return string
	 */
	private static function iframe( $m ) {
		$attrs = $m[1];
		if ( false !== stripos( $attrs, 'data-hccb-' ) ) {
			return $m[0];
		}
		$src  = self::attr( $attrs, 'src' );
		$slug = null !== $src ? self::match( $src ) : null;
		if ( null === $slug ) {
			return $m[0];
		}
		$attrs  = self::remove_attr( $attrs, 'src' );
		$attrs .= ' data-hccb-src="' . esc_attr( $src ) . '" data-hccb-category="' . esc_attr( $slug ) . '"';
		return '<iframe' . $attrs . '>';
	}
}
