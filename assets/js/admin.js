/* HC WP Consent Banner – settings screen: tabs, colour pickers, presets and live preview. */
( function ( $ ) {
	'use strict';

	var data = window.hccbAdmin || {};
	var $preview = $( '#hccb-preview-root' );

	var dark = {
		banner_bg: '#1f1f1f',
		banner_title: '#ffffff',
		banner_text: '#e6e6e6',
		banner_border: '#333333',
		link: '#8ab4ff',
		accept_bg: '#ffffff',
		accept_text: '#1f1f1f',
		accept_border: '#ffffff',
		reject_bg: '#1f1f1f',
		reject_text: '#ffffff',
		reject_border: '#ffffff',
		customise_bg: '#1f1f1f',
		customise_text: '#ffffff',
		customise_border: '#ffffff',
		save_bg: '#1f1f1f',
		save_text: '#ffffff',
		save_border: '#ffffff',
		modal_bg: '#1f1f1f',
		modal_text: '#e6e6e6',
		modal_border: '#333333',
		toggle_on: '#8ab4ff',
		toggle_off: '#555555',
		always_active: '#7ddc7d',
		overlay: '#000000',
		revisit_bg: '#ffffff',
		revisit_icon: '#1f1f1f'
	};

	/* ---------- Colour maths ---------- */

	function rgb( hex ) {
		hex = String( hex || '' ).replace( '#', '' );
		if ( 3 === hex.length ) {
			hex = hex.replace( /(.)/g, '$1$1' );
		}
		var n = parseInt( hex, 16 );
		return isNaN( n ) ? [ 0, 0, 0 ] : [ ( n >> 16 ) & 255, ( n >> 8 ) & 255, n & 255 ];
	}

	function luminance( hex ) {
		var c = rgb( hex ).map( function ( v ) {
			v /= 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * c[ 0 ] + 0.7152 * c[ 1 ] + 0.0722 * c[ 2 ];
	}

	function contrast( a, b ) {
		var l1 = luminance( a );
		var l2 = luminance( b );
		return ( Math.max( l1, l2 ) + 0.05 ) / ( Math.min( l1, l2 ) + 0.05 );
	}

	function readableOn( hex ) {
		return contrast( hex, '#ffffff' ) >= contrast( hex, '#111111' ) ? '#ffffff' : '#111111';
	}

	/* ---------- Tabs ---------- */

	var tabs = $( '.hccb-tabs .nav-tab' ).map( function () {
		return String( $( this ).data( 'tab' ) );
	} ).get();

	function showTab( tab ) {
		// Only ever use a known tab name in selectors.
		if ( -1 === tabs.indexOf( tab ) ) {
			tab = 'general';
		}
		$( '.hccb-tabs .nav-tab' ).removeClass( 'nav-tab-active' ).removeAttr( 'aria-current' );
		$( '.hccb-tabs [data-tab="' + tab + '"]' ).addClass( 'nav-tab-active' ).attr( 'aria-current', 'page' );
		$( '[data-panel]' ).hide();
		$( '[data-panel="' + tab + '"]' ).show();
		var withPreview = -1 !== [ 'general', 'colours', 'content' ].indexOf( tab );
		$( '.hccb-preview-pane' ).toggle( withPreview );
		$( '.hccb-layout' ).toggleClass( 'hccb-no-preview', ! withPreview );
		// Keep the tab after saving.
		$( '.hccb-form input[name="_wp_http_referer"]' ).val( function ( i, v ) {
			return String( v ).split( '#' )[ 0 ] + '#' + tab;
		} );
	}

	$( '.hccb-tabs' ).on( 'click', '.nav-tab', function ( e ) {
		e.preventDefault();
		var tab = $( this ).data( 'tab' );
		if ( window.history.replaceState ) {
			window.history.replaceState( null, '', '#' + tab );
		}
		showTab( tab );
	} );

	showTab( ( window.location.hash || '#general' ).slice( 1 ) );

	/* ---------- Live preview ---------- */

	function setVar( name, value ) {
		if ( $preview.length ) {
			if ( '' === value ) {
				$preview[ 0 ].style.removeProperty( name );
			} else {
				$preview[ 0 ].style.setProperty( name, value );
			}
		}
	}

	$( '.hccb-colour-picker' ).each( function () {
		var $input = $( this );
		$input.wpColorPicker( {
			change: function ( e, ui ) {
				setVar( $input.data( 'var' ), ui.color.toString() );
			},
			clear: function () {
				setVar( $input.data( 'var' ), $input.data( 'default-color' ) );
			}
		} );
	} );

	$( '.hccb-brand-picker' ).wpColorPicker( {
		change: function ( e, ui ) {
			checkBrand( ui.color.toString() );
		}
	} );

	$( 'input[data-var]' ).not( '.hccb-colour-picker' ).on( 'input change', function () {
		var $i = $( this );
		var v = $.trim( $i.val() );
		setVar( $i.data( 'var' ), '' === v ? '' : v + ( $i.data( 'unit' ) || '' ) );
	} );

	var textTargets = {
		'content.title': '.hccb-title',
		'content.accept': '.hccb-btn-accept',
		'content.reject': '.hccb-btn-reject',
		'content.customise': '.hccb-btn-customise',
		'content.save': '.hccb-btn-save',
		'content.pref_title': '.hccb-modal-title',
		'content.always_active': '.hccb-always-active',
		'content.show_cookies': '.hccb-cookies summary',
		'content.pref_intro': '.hccb-intro p',
		'content.read_more': '.hccb-link'
	};

	$.each( textTargets, function ( key, selector ) {
		$( '[data-preview="' + key + '"]' ).on( 'input', function () {
			$preview.find( selector ).text( $( this ).val() );
		} );
	} );

	$( '[data-preview="content.message"]' ).on( 'input', function () {
		var $p = $preview.find( '.hccb-message p' );
		var $link = $p.find( '.hccb-link' ).detach();
		$p.text( $( this ).val() + ' ' ).append( $link );
	} );

	$( '[data-preview="general.layout"]' ).on( 'change', function () {
		$preview[ 0 ].className = $preview[ 0 ].className.replace( /hccb-layout-\S+/, 'hccb-layout-' + $( this ).val() );
	} );

	$( '[data-preview="general.customise_style"]' ).on( 'change', function () {
		var link = 'link' === $( this ).val();
		var $btn = $preview.find( '.hccb-actions .hccb-btn-customise' ).toggleClass( 'hccb-btn-link', link );
		// A link sits after the choices; a button joins them.
		if ( link ) {
			$btn.appendTo( $preview.find( '.hccb-actions' ) );
		} else {
			$btn.prependTo( $preview.find( '.hccb-choices' ) );
		}
	} );

	$( '[data-preview="general.revisit_position"]' ).on( 'change', function () {
		$preview.find( '.hccb-revisit' ).removeClass( 'hccb-revisit-left hccb-revisit-right' ).addClass( 'hccb-revisit-' + $( this ).val() );
	} );

	var visibility = {
		'general.show_reject': '.hccb-actions .hccb-btn-reject',
		'general.show_customise': '.hccb-actions .hccb-btn-customise',
		'general.show_close': '.hccb-banner > .hccb-close',
		'general.revisit_enabled': '.hccb-revisit'
	};

	$.each( visibility, function ( key, selector ) {
		$( 'input[data-preview="' + key + '"]' ).on( 'change', function () {
			$preview.find( selector ).prop( 'hidden', ! this.checked );
		} );
	} );

	/* ---------- Presets ---------- */

	function applyColours( colours ) {
		$.each( colours, function ( key, value ) {
			var $input = $( '#hccb-colour-' + key );
			if ( $input.length ) {
				$input.wpColorPicker( 'color', value );
			}
		} );
	}

	function checkBrand( brand ) {
		var bg = $( '#hccb-colour-banner_bg' ).val() || '#ffffff';
		var ratio = contrast( brand, bg );
		var $warn = $( '.hccb-brand-warning' );
		if ( ! $warn.length ) {
			$warn = $( '<p class="hccb-brand-warning" role="status"></p>' ).insertAfter( '.hccb-presets .description' );
		}
		if ( ratio < 3 ) {
			$warn.text( 'This colour has low contrast against the banner background (' + ratio.toFixed( 1 ) + ':1). Links and outlined buttons may be hard to read; aim for at least 3:1, ideally 4.5:1.' ).show();
		} else {
			$warn.hide();
		}
	}

	$( '[data-hccb-preset]' ).on( 'click', function () {
		var preset = $( this ).data( 'hccb-preset' );
		if ( 'brand' === preset ) {
			var brand = $( '#hccb-brand-colour' ).val();
			if ( ! /^#[0-9a-f]{3,6}$/i.test( brand ) ) {
				return;
			}
			var on = readableOn( brand );
			applyColours( {
				accept_bg: brand,
				accept_border: brand,
				accept_text: on,
				reject_text: brand,
				reject_border: brand,
				customise_text: brand,
				customise_border: brand,
				save_text: brand,
				save_border: brand,
				link: brand,
				toggle_on: brand,
				revisit_bg: brand,
				revisit_icon: on
			} );
			checkBrand( brand );
			return;
		}
		if ( ! window.confirm( data.confirm ) ) {
			return;
		}
		applyColours( 'dark' === preset ? dark : data.light );
	} );
}( jQuery ) );
