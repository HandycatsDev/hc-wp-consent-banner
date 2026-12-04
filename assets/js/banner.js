/**
 * HC WP Consent Banner – front-end behaviour.
 *
 * Shows the banner, stores the visitor's choice, unblocks scripts and embeds
 * for consented categories, and passes consent to Google Consent Mode and the
 * WP Consent API.
 */
( function () {
	'use strict';

	var cfg = window.hccbConfig;
	if ( ! cfg ) {
		return;
	}

	var root, banner, modal, overlay, revisit, lastFocus;
	// Read straight away so window.hccb answers correctly while the page loads.
	var consent = readConsent();

	function readConsent() {
		try {
			var m = document.cookie.match( new RegExp( '(?:^|; )' + cfg.cookieName + '=([^;]*)' ) );
			if ( ! m ) {
				return null;
			}
			var v = JSON.parse( decodeURIComponent( m[ 1 ] ) );
			return v && v.rev === cfg.revision && v.cats ? v : null;
		} catch ( e ) {
			return null;
		}
	}

	function uid() {
		if ( window.crypto && window.crypto.randomUUID ) {
			return window.crypto.randomUUID();
		}
		return Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2 );
	}

	function writeConsent( cats, action ) {
		var v = {
			rev: cfg.revision,
			id: ( consent && consent.id ) || uid(),
			ts: Date.now(),
			action: action,
			cats: cats
		};
		var expires = new Date( Date.now() + cfg.expiryDays * 864e5 ).toUTCString();
		var cookie = cfg.cookieName + '=' + encodeURIComponent( JSON.stringify( v ) ) +
			'; expires=' + expires + '; path=' + cfg.path + '; SameSite=Lax';
		if ( cfg.domain ) {
			cookie += '; domain=' + cfg.domain;
		}
		if ( 'https:' === window.location.protocol ) {
			cookie += '; Secure';
		}
		document.cookie = cookie;
		return v;
	}

	function allCats( on ) {
		var cats = { necessary: 1 };
		cfg.categories.forEach( function ( c ) {
			cats[ c ] = on ? 1 : 0;
		} );
		return cats;
	}

	function toggles() {
		return modal ? Array.prototype.slice.call( modal.querySelectorAll( 'input[data-hccb-category]' ) ) : [];
	}

	function catsFromToggles() {
		var cats = allCats( false );
		toggles().forEach( function ( t ) {
			cats[ t.getAttribute( 'data-hccb-category' ) ] = t.checked ? 1 : 0;
		} );
		return cats;
	}

	function setToggles( cats ) {
		toggles().forEach( function ( t ) {
			t.checked = !! ( cats && cats[ t.getAttribute( 'data-hccb-category' ) ] );
		} );
	}

	/* ---------- Unblocking ---------- */

	// Unblock in page order: an inline script waits for the external scripts
	// before it to load, as it would have on a normal page load.
	function unblockScripts( cats ) {
		var blocked = Array.prototype.filter.call(
			document.querySelectorAll( 'script[type="text/plain"][data-hccb-category]' ),
			function ( el ) {
				return !! cats[ el.getAttribute( 'data-hccb-category' ) ];
			}
		);
		var i = 0;
		function next() {
			if ( i >= blocked.length ) {
				return;
			}
			var el = blocked[ i++ ];
			if ( ! el.parentNode ) {
				next();
				return;
			}
			var s = document.createElement( 'script' );
			Array.prototype.forEach.call( el.attributes, function ( a ) {
				if ( 'type' !== a.name && 0 !== a.name.indexOf( 'data-hccb-' ) ) {
					s.setAttribute( a.name, a.value );
				}
			} );
			if ( el.getAttribute( 'data-hccb-type' ) ) {
				s.type = el.getAttribute( 'data-hccb-type' );
			}
			var wait = false;
			if ( el.src ) {
				s.async = el.hasAttribute( 'async' );
				wait = ! s.async && ! el.hasAttribute( 'defer' );
			} else {
				s.text = el.text;
			}
			if ( wait ) {
				s.addEventListener( 'load', next );
				s.addEventListener( 'error', next );
			}
			el.parentNode.replaceChild( s, el );
			if ( ! wait ) {
				next();
			}
		}
		next();
	}

	function placeholderFor( iframe ) {
		var prev = iframe.previousElementSibling;
		return prev && prev.classList.contains( 'hccb-placeholder' ) ? prev : null;
	}

	function syncIframes( cats ) {
		var frames = document.querySelectorAll( 'iframe[data-hccb-src]' );
		Array.prototype.forEach.call( frames, function ( frame ) {
			var cat = frame.getAttribute( 'data-hccb-category' );
			var ph = placeholderFor( frame );
			if ( cats && cats[ cat ] ) {
				frame.src = frame.getAttribute( 'data-hccb-src' );
				frame.removeAttribute( 'data-hccb-src' );
				frame.style.display = '';
				if ( ph ) {
					ph.parentNode.removeChild( ph );
				}
				return;
			}
			if ( ph ) {
				return;
			}
			var name = ( cfg.categoryNames && cfg.categoryNames[ cat ] ) || cat;
			ph = document.createElement( 'div' );
			ph.className = 'hccb-placeholder';
			ph.setAttribute( 'style', root ? root.getAttribute( 'style' ) : '' );
			var w = frame.getAttribute( 'width' );
			var h = frame.getAttribute( 'height' );
			if ( w ) {
				ph.style.maxWidth = /^\d+$/.test( w ) ? w + 'px' : w;
			}
			ph.style.minHeight = ( h && /^\d+$/.test( h ) ? Math.min( parseInt( h, 10 ), 480 ) : 200 ) + 'px';
			var p = document.createElement( 'p' );
			p.textContent = cfg.placeholder.replace( '%s', name.toLowerCase() );
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'hccb-btn hccb-btn-accept';
			b.setAttribute( 'data-hccb-open', '' );
			b.textContent = cfg.placeholderButton;
			ph.appendChild( p );
			ph.appendChild( b );
			frame.parentNode.insertBefore( ph, frame );
			frame.style.display = 'none';
		} );
	}

	/* ---------- Signals to other tools ---------- */

	function gcmUpdate( cats ) {
		var g = function ( k ) {
			return cats[ k ] ? 'granted' : 'denied';
		};
		if ( cfg.gcm && 'function' === typeof window.gtag ) {
			window.gtag( 'consent', 'update', {
				ad_storage: g( 'advertisement' ),
				ad_user_data: g( 'advertisement' ),
				ad_personalization: g( 'advertisement' ),
				analytics_storage: g( 'analytics' ),
				functionality_storage: g( 'functional' ),
				personalization_storage: g( 'functional' ),
				security_storage: 'granted'
			} );
		}
		if ( window.dataLayer && window.dataLayer.push ) {
			window.dataLayer.push( { event: 'hccb_consent_update', hccb_consent: cats } );
		}
	}

	function consentApi( cats ) {
		if ( ! cfg.consentApi || 'function' !== typeof window.wp_set_consent ) {
			return;
		}
		var a = function ( v ) {
			return v ? 'allow' : 'deny';
		};
		var stats = cats.analytics || cats.performance;
		window.wp_set_consent( 'functional', 'allow' );
		window.wp_set_consent( 'preferences', a( cats.functional ) );
		window.wp_set_consent( 'statistics', a( stats ) );
		window.wp_set_consent( 'statistics-anonymous', a( stats ) );
		window.wp_set_consent( 'marketing', a( cats.advertisement ) );
	}

	function deleteCookies( prev, cats ) {
		var host = window.location.hostname;
		var parts = host.split( '.' );
		var domains = [ '', host, '.' + host ];
		if ( parts.length > 2 ) {
			domains.push( '.' + parts.slice( -2 ).join( '.' ) );
		}
		var existing = document.cookie.split( ';' ).map( function ( c ) {
			return c.split( '=' )[ 0 ].trim();
		} );
		cfg.categories.forEach( function ( c ) {
			if ( ! prev.cats[ c ] || cats[ c ] ) {
				return;
			}
			( cfg.cookies[ c ] || [] ).forEach( function ( name ) {
				var prefix = '*' === name.slice( -1 ) ? name.slice( 0, -1 ) : null;
				existing.forEach( function ( e ) {
					if ( e === name || ( null !== prefix && 0 === e.indexOf( prefix ) ) ) {
						domains.forEach( function ( d ) {
							document.cookie = e + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + ( d ? '; domain=' + d : '' );
						} );
					}
				} );
			} );
		} );
	}

	function apply( c ) {
		unblockScripts( c.cats );
		syncIframes( c.cats );
		gcmUpdate( c.cats );
		consentApi( c.cats );
	}

	/* ---------- UI ---------- */

	function usesPopupOverlay() {
		return root.classList.contains( 'hccb-has-popup-overlay' );
	}

	function showBanner() {
		banner.hidden = false;
		if ( usesPopupOverlay() && overlay ) {
			overlay.hidden = false;
		}
		if ( root.classList.contains( 'hccb-layout-popup' ) ) {
			var first = banner.querySelector( '.hccb-btn' );
			if ( first ) {
				first.focus();
			}
		}
	}

	function hideBanner() {
		banner.hidden = true;
		if ( overlay && modal.hidden ) {
			overlay.hidden = true;
		}
	}

	function showRevisit() {
		if ( revisit ) {
			revisit.hidden = false;
		}
	}

	function openModal() {
		lastFocus = document.activeElement;
		setToggles( consent ? consent.cats : null );
		modal.hidden = false;
		if ( overlay ) {
			overlay.hidden = false;
		}
		root.classList.add( 'hccb-modal-open' );
		modal.focus();
	}

	function closeModal( restoreFocus ) {
		if ( modal.hidden ) {
			return;
		}
		modal.hidden = true;
		root.classList.remove( 'hccb-modal-open' );
		if ( overlay && ( banner.hidden || ! usesPopupOverlay() ) ) {
			overlay.hidden = true;
		}
		if ( restoreFocus && lastFocus && lastFocus.focus && null !== lastFocus.offsetParent ) {
			lastFocus.focus();
		}
	}

	// After a choice the focused button disappears; move focus somewhere sensible.
	function focusAfterChoice() {
		var active = document.activeElement;
		if ( active && active !== document.body && null !== active.offsetParent ) {
			return;
		}
		if ( revisit && ! revisit.hidden ) {
			revisit.focus();
		} else if ( active && active.blur ) {
			active.blur();
		}
	}

	function trapFocus( e ) {
		var items = modal.querySelectorAll( 'button, [href], input, summary, [tabindex]:not([tabindex="-1"])' );
		var list = Array.prototype.filter.call( items, function ( el ) {
			return null !== el.offsetParent;
		} );
		if ( ! list.length ) {
			return;
		}
		var first = list[ 0 ];
		var last = list[ list.length - 1 ];
		if ( e.shiftKey && ( document.activeElement === first || document.activeElement === modal ) ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && document.activeElement === last ) {
			e.preventDefault();
			first.focus();
		}
	}

	function save( cats, action ) {
		var prev = consent;
		consent = writeConsent( cats, action );
		hideBanner();
		closeModal( true );
		showRevisit();
		focusAfterChoice();

		var revoked = !! prev && cfg.categories.some( function ( c ) {
			return prev.cats[ c ] && ! cats[ c ];
		} );
		if ( revoked ) {
			deleteCookies( prev, cats );
		}
		apply( consent );

		var evt;
		try {
			evt = new CustomEvent( 'hccb:consent', { detail: consent } );
		} catch ( e ) {
			evt = document.createEvent( 'CustomEvent' );
			evt.initCustomEvent( 'hccb:consent', false, false, consent );
		}
		document.dispatchEvent( evt );

		// Scripts already running cannot be stopped, so reload when consent is withdrawn.
		if ( cfg.reload || revoked ) {
			window.location.reload();
		}
	}

	function handleAction( action ) {
		switch ( action ) {
			case 'accept':
				save( allCats( true ), 'accept' );
				break;
			case 'reject':
				save( allCats( false ), 'reject' );
				break;
			case 'save':
				save( catsFromToggles(), 'custom' );
				break;
			case 'customise':
				openModal();
				break;
			case 'close-modal':
				closeModal( true );
				break;
		}
	}

	function init() {
		root = document.getElementById( 'hccb-root' );
		if ( ! root ) {
			return;
		}
		banner = root.querySelector( '[data-hccb-banner]' );
		modal = root.querySelector( '[data-hccb-modal]' );
		overlay = root.querySelector( '[data-hccb-overlay]' );
		revisit = root.querySelector( '[data-hccb-revisit]' );
		consent = readConsent();

		root.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '[data-hccb-action]' );
			if ( btn && root.contains( btn ) ) {
				handleAction( btn.getAttribute( 'data-hccb-action' ) );
			} else if ( overlay && e.target === overlay && ! modal.hidden ) {
				closeModal( true );
			}
		} );

		document.addEventListener( 'click', function ( e ) {
			var t = e.target.closest( '.hccb-open-preferences, a[href="#hccb-preferences"], [data-hccb-open]' );
			if ( t ) {
				e.preventDefault();
				openModal();
			}
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( modal.hidden ) {
				return;
			}
			if ( 'Escape' === e.key ) {
				closeModal( true );
			} else if ( 'Tab' === e.key ) {
				trapFocus( e );
			}
		} );

		if ( consent ) {
			apply( consent );
			showRevisit();
		} else {
			syncIframes( null );
			showBanner();
		}

		if ( '#hccb-preferences' === window.location.hash ) {
			openModal();
		}
	}

	window.hccb = {
		getConsent: function () {
			return consent;
		},
		hasConsent: function ( category ) {
			return 'necessary' === category || !! ( consent && consent.cats[ category ] );
		},
		open: function () {
			openModal();
		},
		acceptAll: function () {
			handleAction( 'accept' );
		},
		rejectAll: function () {
			handleAction( 'reject' );
		}
	};

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
