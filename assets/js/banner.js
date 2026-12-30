/* Bloom Desktop Announcement Bar: close button, countdown and placements.
   The banners are HTML from the server; without this script they still show,
   with their text, links and buttons. */
( function () {
	'use strict';

	var PREFIX = 'bloom-desktop-banner:';
	var DAY    = 864e5;
	var i18n   = window.bloomDesktopAnnouncementBarI18n || {};

	var reducedMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' );

	/* ── Closed banners ──────────────────────────────────── */

	// Closed for some days (localStorage) or until the tab is closed (sessionStorage).
	function isClosed( key ) {
		try {
			if ( window.sessionStorage.getItem( PREFIX + key ) ) {
				return true;
			}
			var until = parseInt( window.localStorage.getItem( PREFIX + key ), 10 );
			return until > Date.now();
		} catch ( e ) {
			return false;
		}
	}

	function remember( key, days ) {
		try {
			if ( days > 0 ) {
				window.localStorage.setItem( PREFIX + key, String( Date.now() + days * DAY ) );
			} else {
				window.sessionStorage.setItem( PREFIX + key, '1' );
			}
		} catch ( e ) {}
	}

	/* ── Banners fixed to the top or bottom ──────────────── */

	var spacer = null;

	function setStyle( element, property, value ) {
		if ( element.style[ property ] !== value ) {
			element.style[ property ] = value;
		}
	}

	// Several banners fixed to the same edge are stacked instead of covering
	// each other. Returns the height they take.
	function stack( selector, edge, margin ) {
		var used = 0;
		document.querySelectorAll( selector + ':not([data-preview])' ).forEach( function ( banner ) {
			// Back to the place the stylesheet gives it, which depends on the
			// layout, the admin bar and the width of the screen.
			banner.style[ edge ] = '';
			var style = getComputedStyle( banner );
			// Hidden on this device, or closed.
			if ( 'none' === style.display || banner.classList.contains( 'is-closing' ) ) {
				return;
			}
			var base = parseFloat( style[ edge ] ) || 0;
			if ( used ) {
				banner.style[ edge ] = ( base + used ) + 'px';
			}
			used += banner.offsetHeight + ( margin ? parseFloat( style[ margin ] ) || 0 : base );
		} );
		return used;
	}

	function updateFixed() {
		stack( '.bloom-desktop-banner--sticky', 'top', 'marginBottom' );

		// Room at the end of the page, so nothing is hidden behind the bottom banners.
		var height = stack( '.bloom-desktop-banner--bottom', 'bottom', '' );

		if ( ! height ) {
			if ( spacer ) {
				spacer.parentNode.removeChild( spacer );
				spacer = null;
			}
			return;
		}

		if ( ! spacer ) {
			spacer = document.createElement( 'div' );
			spacer.className = 'bloom-desktop-banner-spacer';
			spacer.setAttribute( 'aria-hidden', 'true' );
			document.body.appendChild( spacer );
		}
		setStyle( spacer, 'height', Math.ceil( height ) + 'px' );
	}

	var fixedObserver = window.ResizeObserver ? new window.ResizeObserver( updateFixed ) : null;
	if ( ! fixedObserver ) {
		window.addEventListener( 'resize', updateFixed );
	}

	/* ── Removing and closing ────────────────────────────── */

	function remove( banner ) {
		if ( fixedObserver ) {
			fixedObserver.unobserve( banner );
		}
		if ( banner.parentNode ) {
			banner.parentNode.removeChild( banner );
		}
		updateFixed();
	}

	// After closing, the focus goes to the page content, not back to the top of the page.
	function focusContent() {
		var main = document.querySelector( 'main, [role="main"], #main, #content, #primary' );
		if ( ! main ) {
			return;
		}
		if ( ! main.hasAttribute( 'tabindex' ) ) {
			main.setAttribute( 'tabindex', '-1' );
		}
		main.focus( { preventScroll: true } );
	}

	function close( banner ) {
		var key  = banner.getAttribute( 'data-dismiss-key' );
		var days = parseInt( banner.getAttribute( 'data-close-days' ), 10 ) || 0;

		remember( key, days );

		var hadFocus = banner.contains( document.activeElement );

		// The same banner shown twice on the page closes everywhere.
		document.querySelectorAll( '.bloom-desktop-banner[data-dismiss-key="' + key + '"]:not([data-preview])' ).forEach( function ( item ) {
			var done = false;
			function finish() {
				if ( done ) {
					return;
				}
				done = true;
				remove( item );
			}

			if ( ( reducedMotion && reducedMotion.matches ) || ! ( 'onanimationend' in window ) ) {
				finish();
				return;
			}
			item.classList.add( 'is-closing' );
			item.addEventListener( 'animationend', finish );
			window.setTimeout( finish, 400 );
		} );

		if ( hadFocus ) {
			focusContent();
		}
	}

	/* ── Countdown ───────────────────────────────────────── */

	function pad( value ) {
		return value < 10 ? '0' + value : String( value );
	}

	function startCountdown( banner ) {
		var box = banner.querySelector( '.bloom-desktop-banner-countdown[data-countdown]' );
		if ( ! box ) {
			return;
		}

		var target  = parseInt( box.getAttribute( 'data-countdown' ), 10 );
		var action  = box.getAttribute( 'data-action' );
		var preview = banner.hasAttribute( 'data-preview' );
		var parts   = {};
		var timer   = null;

		box.querySelectorAll( '[data-unit]' ).forEach( function ( part ) {
			parts[ part.getAttribute( 'data-unit' ) ] = part;
		} );

		function tick() {
			// The preview draws a new banner on each change; the old one stops here.
			if ( ! document.documentElement.contains( box ) ) {
				window.clearInterval( timer );
				return;
			}

			var left   = Math.max( 0, Math.floor( ( target - Date.now() ) / 1000 ) );
			var values = {
				days: Math.floor( left / 86400 ),
				hours: Math.floor( ( left % 86400 ) / 3600 ),
				minutes: Math.floor( ( left % 3600 ) / 60 ),
				seconds: left % 60
			};

			Object.keys( parts ).forEach( function ( unit ) {
				var number = parts[ unit ].querySelector( 'b' );
				var text   = pad( values[ unit ] );
				if ( number && number.textContent !== text ) {
					number.textContent = text;
				}
			} );

			// No days left: the days are not shown.
			if ( parts.days ) {
				parts.days.hidden = 0 === values.days;
			}

			if ( 0 === left ) {
				window.clearInterval( timer );
				if ( 'hide' === action && ! preview ) {
					remove( banner );
				}
			}
		}

		tick();
		timer = window.setInterval( tick, 1000 );
	}

	/* ── Placement ───────────────────────────────────────── */

	// The theme's "Skip to content" link stays the first thing the keyboard reaches.
	function skipLink() {
		var link = document.querySelector( 'body > .skip-link, body > a[href="#content"], body > a[href="#main"], body > a[href="#primary"], #wp-skip-link' );
		return link && link.parentNode === document.body ? link : null;
	}

	function moveToTop( banner ) {
		var skip = skipLink();
		document.body.insertBefore( banner, skip ? skip.nextSibling : document.body.firstChild );
	}

	// Top banners printed right after <body> go after the skip link.
	function afterSkipLink( banner ) {
		var skip = skipLink();
		if ( ! skip || banner.parentNode !== document.body ) {
			return;
		}
		if ( skip.compareDocumentPosition( banner ) & Node.DOCUMENT_POSITION_PRECEDING ) {
			var anchor = skip.nextSibling;
			// Keeps the order of several top banners.
			while ( anchor && anchor.classList && anchor.classList.contains( 'bloom-desktop-banner' ) ) {
				anchor = anchor.nextSibling;
			}
			document.body.insertBefore( banner, anchor );
		}
	}

	function place( banner ) {
		var selector = banner.getAttribute( 'data-target' );
		if ( null === selector ) {
			if ( banner.classList.contains( 'bloom-desktop-banner--top' ) || banner.classList.contains( 'bloom-desktop-banner--sticky' ) ) {
				afterSkipLink( banner );
			}
			return;
		}

		var target = null;
		try {
			target = selector ? document.querySelector( selector ) : null;
		} catch ( e ) {
			// Not a valid selector: the banner shows at the top of the page.
		}

		if ( target && ! banner.contains( target ) ) {
			target.insertBefore( banner, target.firstChild );
		} else {
			moveToTop( banner );
		}
		banner.removeAttribute( 'hidden' );
	}

	/* ── Full width at the top ───────────────────────────── */

	// A bar placed right in <body> reaches the edges of the window, even when
	// the theme gives <body> side padding (its content would otherwise push the bar in).
	var edgeBanners = [];

	function fillWidth( banner ) {
		banner.style.marginLeft = '';
		banner.style.marginRight = '';
		banner.style.width = '';

		if ( banner.parentNode !== document.body ) {
			return;
		}

		var style = getComputedStyle( document.body );
		var left = parseFloat( style.paddingLeft ) || 0;
		var right = parseFloat( style.paddingRight ) || 0;
		if ( left || right ) {
			banner.style.marginLeft = -left + 'px';
			banner.style.marginRight = -right + 'px';
			banner.style.width = 'auto';
		}
	}

	function trackWidth( banner ) {
		// Floating cards keep their space around on purpose, and bottom bars are
		// fixed to the window edges already.
		if ( banner.classList.contains( 'bloom-desktop-banner--layout-floating' ) || banner.classList.contains( 'bloom-desktop-banner--bottom' ) ) {
			return;
		}
		if ( ! edgeBanners.length ) {
			window.addEventListener( 'resize', function () {
				edgeBanners.forEach( fillWidth );
			} );
		}
		edgeBanners.push( banner );
		fillWidth( banner );
	}

	// Themes without wp_body_open print top banners in the footer; they go to the top here.
	function moveFooterBanners() {
		document.querySelectorAll( '.bloom-desktop-banner-move[data-move="top"]' ).forEach( function ( wrap ) {
			var banners = Array.prototype.slice.call( wrap.querySelectorAll( '.bloom-desktop-banner' ) );
			banners.reverse().forEach( moveToTop );
			wrap.parentNode.removeChild( wrap );
		} );
	}

	/* ── Setup ───────────────────────────────────────────── */

	function setup( banner ) {
		if ( banner.getAttribute( 'data-ready' ) ) {
			return;
		}
		banner.setAttribute( 'data-ready', '1' );

		var preview = banner.hasAttribute( 'data-preview' );

		if ( ! preview ) {
			if ( isClosed( banner.getAttribute( 'data-dismiss-key' ) ) ) {
				remove( banner );
				return;
			}

			// Pages served from a cache can still hold a banner past its end.
			var end = parseInt( banner.getAttribute( 'data-end' ), 10 );
			if ( end ) {
				if ( end <= Date.now() ) {
					remove( banner );
					return;
				}
				if ( end - Date.now() < DAY ) {
					window.setTimeout( function () {
						remove( banner );
					}, end - Date.now() );
				}
			}

			place( banner );
			trackWidth( banner );
		}

		var button = banner.querySelector( '.bloom-desktop-banner-close' );
		if ( button ) {
			button.hidden = false;
			button.addEventListener( 'click', function () {
				// In the admin preview the button is only shown.
				if ( ! preview ) {
					close( banner );
				}
			} );
		}

		// Escape closes the banner while the focus is in it.
		if ( button && ! preview ) {
			banner.addEventListener( 'keydown', function ( event ) {
				if ( 'Escape' === event.key ) {
					close( banner );
				}
			} );
		}

		startCountdown( banner );

		var fixed = banner.classList.contains( 'bloom-desktop-banner--bottom' ) || banner.classList.contains( 'bloom-desktop-banner--sticky' );
		if ( fixed && ! preview ) {
			if ( fixedObserver ) {
				fixedObserver.observe( banner );
			}
			updateFixed();
		}
	}

	function init( root ) {
		( root || document ).querySelectorAll( '.bloom-desktop-banner' ).forEach( setup );
	}

	// For the admin preview, which draws new banners as the settings change.
	window.bloomDesktopAnnouncementBar = {
		init: init,
		i18n: i18n
	};

	function start() {
		moveFooterBanners();
		init( document );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
