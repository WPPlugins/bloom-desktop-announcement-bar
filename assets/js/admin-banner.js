/* Banner editor and look settings: live preview, contrast check, fields shown
   only when they apply, image picker, page filter, tabs and copy buttons.
   The color pickers are set up by admin-colors.js. */
( function () {
	'use strict';

	var cfg   = window.bloomDesktopAnnouncementBarAdmin || {};
	var i18n  = cfg.i18n || {};
	var FIELD = cfg.field || 'bloom_desktop_announcement_bar';

	/* ── Tabs of the settings page ───────────────────────── */
	( function () {
		var links  = document.querySelectorAll( '.bloom-desktop-tab-link' );
		var panels = document.querySelectorAll( '.bloom-desktop-tab-panel' );

		if ( ! links.length ) {
			return;
		}

		function activate( tabId ) {
			links.forEach( function ( l ) {
				l.classList.toggle( 'nav-tab-active', l.getAttribute( 'href' ) === '#' + tabId );
			} );
			panels.forEach( function ( p ) {
				p.style.display = p.id === tabId ? 'block' : 'none';
			} );
			try { localStorage.setItem( 'bloom_desktop_announcement_bar_active_tab', tabId ); } catch ( e ) {}

			// The guide tab has nothing to save.
			var saveBtn = document.getElementById( 'bloom-desktop-save-btn' );
			if ( saveBtn ) { saveBtn.style.display = tabId === 'tab-guide' ? 'none' : ''; }
		}

		links.forEach( function ( link ) {
			link.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				activate( this.getAttribute( 'href' ).slice( 1 ) );
			} );
		} );

		// A tab named in the address (#tab-layout) wins over the last one used.
		var hash  = window.location.hash.slice( 1 );
		var saved = '';
		try { saved = localStorage.getItem( 'bloom_desktop_announcement_bar_active_tab' ) || ''; } catch ( e ) {}
		if ( hash && document.getElementById( hash ) && document.getElementById( hash ).classList.contains( 'bloom-desktop-tab-panel' ) ) {
			saved = hash;
		}
		activate( ( saved && document.getElementById( saved ) ) ? saved : 'tab-general' );
	} )();

	/* ── Fields ──────────────────────────────────────────── */

	function controls( key ) {
		return document.querySelectorAll( '[name="' + FIELD + '[' + key + ']"]' );
	}

	// Current value of an option: the checked radio, '1' or '' for a checkbox.
	function valueOf( key ) {
		var list = controls( key );
		for ( var i = 0; i < list.length; i++ ) {
			var el = list[ i ];
			if ( 'radio' === el.type ) {
				if ( el.checked ) {
					return el.value;
				}
			} else if ( 'checkbox' === el.type ) {
				return el.checked ? '1' : '';
			} else {
				return el.value;
			}
		}
		return '';
	}

	// Every option of the form, as the server reads it.
	function collect() {
		var options = {};
		var prefix  = FIELD + '[';

		document.querySelectorAll( '[name^="' + prefix + '"]' ).forEach( function ( el ) {
			var name = el.name.slice( prefix.length );
			var key  = name.slice( 0, name.indexOf( ']' ) );
			var list = '[]' === name.slice( name.indexOf( ']' ) + 1 );

			if ( list ) {
				options[ key ] = options[ key ] || [];
				if ( el.checked ) {
					options[ key ].push( el.value );
				}
			} else if ( 'radio' === el.type ) {
				if ( el.checked ) {
					options[ key ] = el.value;
				}
			} else if ( 'checkbox' === el.type ) {
				options[ key ] = el.checked;
			} else {
				options[ key ] = el.value;
			}
		} );

		return options;
	}

	// Fields that only apply to some values of another one: data-show-if="position:top,sticky".
	function updateConditions() {
		document.querySelectorAll( '[data-show-if]' ).forEach( function ( el ) {
			var rule   = el.getAttribute( 'data-show-if' ).split( ':' );
			var values = ( rule[1] || '' ).split( ',' );
			el.hidden  = -1 === values.indexOf( valueOf( rule[0] ) );
		} );
	}

	/* ── Live preview ────────────────────────────────────── */

	var stage    = document.getElementById( 'bloom-desktop-announcement-bar-preview' );
	// Where, to whom and when the banner shows, in words.
	var summary  = document.querySelector( '.bloom-desktop-announcement-bar-summary' );
	// Below the preview and, in the editor, next to the color fields.
	var warnings = document.querySelectorAll( '.bloom-desktop-announcement-bar-contrast-list' );
	var timer    = null;
	var sequence = 0;

	function banner() {
		return stage ? stage.querySelector( '.bloom-desktop-banner' ) : null;
	}

	function editorText() {
		var id = cfg.textEditor;
		if ( ! id ) {
			return null;
		}
		var editor = window.tinymce && window.tinymce.get( id );
		if ( editor && ! editor.isHidden() ) {
			return editor.getContent();
		}
		var textarea = document.getElementById( id );
		return textarea ? textarea.value : '';
	}

	// Colors change at once, while the preview is drawn again on the server.
	function applyColors() {
		var current = banner();
		if ( ! current ) {
			return;
		}
		document.querySelectorAll( '.bloom-desktop-announcement-bar-color[data-variable]' ).forEach( function ( input ) {
			var value = input.value.trim();
			if ( 'gradient_end' === input.getAttribute( 'data-option' ) && 'gradient' !== valueOf( 'style' ) ) {
				value = '';
			}
			if ( value ) {
				current.style.setProperty( input.getAttribute( 'data-variable' ), value );
			} else {
				current.style.removeProperty( input.getAttribute( 'data-variable' ) );
			}
		} );
	}

	function render() {
		if ( ! stage ) {
			return;
		}

		var body = new window.FormData();
		body.append( 'action', 'bloom_desktop_announcement_bar_preview' );
		body.append( 'nonce', cfg.previewNonce );
		body.append( 'post_id', String( cfg.postId || 0 ) );
		body.append( 'options', JSON.stringify( collect() ) );

		var text = editorText();
		if ( null !== text ) {
			body.append( 'text', text );
		}

		var mine = ++sequence;

		window.fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( result ) {
				// An older answer that arrives after a newer one is ignored.
				if ( mine !== sequence ) {
					return;
				}
				if ( ! result || ! result.success ) {
					throw new Error( 'preview' );
				}
				if ( summary && 'string' === typeof result.data.summary && summary.innerHTML !== result.data.summary ) {
					summary.innerHTML = result.data.summary;
				}
				if ( result.data.html ) {
					stage.innerHTML = result.data.html;
				} else {
					stage.innerHTML = '';
					var empty = document.createElement( 'p' );
					empty.className = 'bloom-desktop-announcement-bar-preview-empty';
					empty.textContent = i18n.empty || '';
					stage.appendChild( empty );
				}
				if ( window.bloomDesktopAnnouncementBar ) {
					window.bloomDesktopAnnouncementBar.init( stage );
				}
				checkContrast();
			} )
			.catch( function () {
				if ( mine !== sequence ) {
					return;
				}
				showWarnings( [ { message: i18n.previewError || '' } ] );
			} );
	}

	function schedule() {
		applyColors();
		window.clearTimeout( timer );
		timer = window.setTimeout( render, 250 );
	}

	/* ── Contrast check ──────────────────────────────────── */
	/* The colors are read from the preview as drawn, so empty fields (the
	   colors of the style) count too. */

	var canvas = document.createElement( 'canvas' );
	var ctx    = canvas.getContext && canvas.getContext( '2d', { willReadFrequently: true } );
	canvas.width = canvas.height = 1;

	// Any CSS color to [r, g, b, a], with the browser's own parser.
	function toRgba( css ) {
		ctx.clearRect( 0, 0, 1, 1 );
		ctx.fillStyle = '#000';
		ctx.fillStyle = String( css ).trim();
		ctx.fillRect( 0, 0, 1, 1 );
		var d = ctx.getImageData( 0, 0, 1, 1 ).data;
		return [ d[0], d[1], d[2], d[3] / 255 ];
	}

	function blend( top, bottom ) {
		return [ 0, 1, 2 ].map( function ( i ) {
			return top[ i ] * top[3] + bottom[ i ] * ( 1 - top[3] );
		} );
	}

	function luminance( rgb ) {
		var c = rgb.map( function ( v ) {
			v /= 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
	}

	function ratio( a, b ) {
		var la = luminance( a );
		var lb = luminance( b );
		return ( Math.max( la, lb ) + 0.05 ) / ( Math.min( la, lb ) + 0.05 );
	}

	function worst( fg, bgs ) {
		return Math.min.apply( null, bgs.map( function ( bg ) {
			return ratio( fg, bg );
		} ) );
	}

	function toHsl( rgb ) {
		var r = rgb[0] / 255, g = rgb[1] / 255, b = rgb[2] / 255;
		var max = Math.max( r, g, b ), min = Math.min( r, g, b );
		var h = 0, s = 0, l = ( max + min ) / 2;
		if ( max !== min ) {
			var d = max - min;
			s = l > 0.5 ? d / ( 2 - max - min ) : d / ( max + min );
			h = max === r ? ( g - b ) / d + ( g < b ? 6 : 0 ) : max === g ? ( b - r ) / d + 2 : ( r - g ) / d + 4;
			h /= 6;
		}
		return [ h, s, l ];
	}

	function toRgb( h, s, l ) {
		function hue( p, q, t ) {
			t = t < 0 ? t + 1 : t > 1 ? t - 1 : t;
			if ( t < 1 / 6 ) { return p + ( q - p ) * 6 * t; }
			if ( t < 1 / 2 ) { return q; }
			if ( t < 2 / 3 ) { return p + ( q - p ) * ( 2 / 3 - t ) * 6; }
			return p;
		}
		if ( 0 === s ) {
			return [ l, l, l ].map( function ( v ) { return Math.round( v * 255 ); } );
		}
		var q = l < 0.5 ? l * ( 1 + s ) : l + s - l * s;
		var p = 2 * l - q;
		return [ hue( p, q, h + 1 / 3 ), hue( p, q, h ), hue( p, q, h - 1 / 3 ) ].map( function ( v ) {
			return Math.round( v * 255 );
		} );
	}

	function toHex( rgb ) {
		return '#' + rgb.map( function ( v ) {
			return ( '0' + Math.round( v ).toString( 16 ) ).slice( -2 );
		} ).join( '' );
	}

	// The closest readable color of the same hue: only the lightness changes.
	// When no lightness is enough, the one with the most contrast.
	function readable( fg, bgs, min ) {
		var hsl  = toHsl( fg );
		var best = null, bestGap = Infinity, most = null, mostRatio = 0;
		for ( var step = 0; step <= 100; step++ ) {
			var rgb = toRgb( hsl[0], hsl[1], step / 100 );
			var r   = worst( rgb, bgs );
			var gap = Math.abs( step / 100 - hsl[2] );
			if ( r >= min && gap < bestGap ) {
				best    = rgb;
				bestGap = gap;
			}
			if ( r > mostRatio ) {
				most      = rgb;
				mostRatio = r;
			}
		}
		return toHex( best || most );
	}

	function setColor( key, hex ) {
		var input = controls( key )[0];
		if ( ! input ) {
			return;
		}
		if ( window.jQuery && window.jQuery.fn.wpColorPicker && input.closest( '.wp-picker-container' ) ) {
			// The picker writes the field and fires input and change (admin-colors.js).
			window.jQuery( input ).wpColorPicker( 'color', hex );
		} else {
			input.value = hex;
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	}

	var lastMessages = '';

	function warningBox( item ) {
		var box = document.createElement( 'div' );
		box.className = 'bloom-desktop-announcement-bar-contrast';

		var icon = document.createElement( 'span' );
		icon.className = 'dashicons dashicons-warning';
		icon.setAttribute( 'aria-hidden', 'true' );
		box.appendChild( icon );

		var text = document.createElement( 'div' );
		text.className = 'bloom-desktop-announcement-bar-contrast-text';
		if ( item.title ) {
			var title = document.createElement( 'strong' );
			title.textContent = item.title;
			text.appendChild( title );
		}
		var message = document.createElement( 'span' );
		message.textContent = item.message;
		text.appendChild( message );
		box.appendChild( text );

		if ( item.fixTo ) {
			var fix = document.createElement( 'button' );
			fix.type = 'button';
			fix.className = 'button button-primary';
			fix.textContent = i18n.fix || 'Fix';
			fix.addEventListener( 'click', function () {
				setColor( item.key, item.fixTo );
			} );
			box.appendChild( fix );
		}

		return box;
	}

	// Warnings, each with a button that fixes it when a color can.
	function showWarnings( list ) {
		var messages = list.map( function ( item ) { return item.message; } ).join( '|' );
		// Rewrite only on change, so screen readers don't hear every drag of the picker.
		if ( messages === lastMessages ) {
			return;
		}
		lastMessages = messages;

		warnings.forEach( function ( place ) {
			place.innerHTML = '';
			list.forEach( function ( item ) {
				place.appendChild( warningBox( item ) );
			} );
		} );
	}

	function checkContrast() {
		var current = banner();
		if ( ! ctx || ! current ) {
			showWarnings( [] );
			return;
		}

		var style = getComputedStyle( current );
		var bgs   = [ toRgba( style.getPropertyValue( '--bloom-desktop-banner-bg' ) ) ];
		if ( current.classList.contains( 'bloom-desktop-banner--gradient' ) ) {
			bgs.push( toRgba( style.getPropertyValue( '--bloom-desktop-banner-bg-end' ) ) );
		}
		// A see-through background shows the white page behind it.
		bgs = bgs.map( function ( bg ) {
			return blend( bg, [ 255, 255, 255 ] );
		} );

		var link    = current.querySelector( '.bloom-desktop-banner-text a, .bloom-desktop-banner-button--link' );
		var primary = current.querySelector( '.bloom-desktop-banner-button--primary' );
		var checks  = [
			{ key: 'text_color', name: i18n.text, el: current, backgrounds: bgs },
			{ key: 'link_color', name: i18n.links, el: link, backgrounds: bgs }
		];
		if ( primary ) {
			var buttonBg = blend( toRgba( getComputedStyle( primary ).backgroundColor ), bgs[0] );
			checks.push( { key: 'button_text', name: i18n.button, el: primary, backgrounds: [ buttonBg ] } );
		}

		var list = [];
		checks.forEach( function ( check ) {
			if ( ! check.el ) {
				return;
			}
			var fg = blend( toRgba( getComputedStyle( check.el ).color ), check.backgrounds[0] );
			var r  = worst( fg, check.backgrounds );
			// Text needs 4.5:1 (WCAG AA).
			if ( r >= 4.5 ) {
				return;
			}
			// No text color may be enough for both ends of a gradient.
			var fixTo  = readable( fg, check.backgrounds, 4.5 );
			var canFix = worst( toRgba( fixTo ), check.backgrounds ) >= 4.5;
			list.push( {
				key: check.key,
				fixTo: canFix ? fixTo : '',
				title: i18n.lowTitle,
				message: ( ( canFix ? i18n.low : i18n.noFix ) || '%1$s is hard to read: contrast %2$s:1, aim for at least %3$s:1.' )
					.replace( '%1$s', check.name )
					.replace( '%2$s', r.toFixed( 1 ) )
					.replace( '%3$s', '4.5' )
			} );
		} );

		showWarnings( list );
	}

	/* ── Reset the look ──────────────────────────────────── */

	function setField( key, value ) {
		controls( key ).forEach( function ( el ) {
			if ( 'radio' === el.type ) {
				el.checked = el.value === String( value );
			} else if ( 'checkbox' === el.type ) {
				el.checked = !! value;
			} else if ( el.classList.contains( 'bloom-desktop-announcement-bar-color' ) ) {
				if ( value ) {
					setColor( key, value );
				} else {
					var container = el.closest( '.wp-picker-container' );
					var clear     = container ? container.querySelector( '.wp-picker-clear' ) : null;
					if ( clear ) {
						// The picker's own Clear also empties its swatch (admin-colors.js).
						clear.click();
					} else {
						el.value = '';
					}
				}
			} else {
				el.value = String( value );
			}
		} );
	}

	document.querySelectorAll( '[data-action="reset-look"]' ).forEach( function ( button ) {
		var status = button.parentNode.querySelector( '.bloom-desktop-announcement-bar-reset-status' );
		button.addEventListener( 'click', function () {
			if ( ! window.confirm( i18n.resetConfirm || '' ) ) {
				return;
			}
			var look = cfg.lookDefaults || cfg.defaultLook || {};
			Object.keys( look ).forEach( function ( key ) {
				setField( key, look[ key ] );
			} );
			updateConditions();
			schedule();
			if ( status ) {
				status.textContent = i18n.resetDone || '';
			}
		} );
	} );

	/* ── Image ───────────────────────────────────────────── */

	( function () {
		var box = document.querySelector( '.bloom-desktop-announcement-bar-image-field' );
		if ( ! box || ! window.wp || ! window.wp.media ) {
			return;
		}

		var input   = box.querySelector( '[data-option="image_id"]' );
		var preview = box.querySelector( '.bloom-desktop-announcement-bar-image-preview' );
		var remove  = box.querySelector( '[data-action="remove-image"]' );
		var frame   = null;

		function changed() {
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}

		box.querySelector( '[data-action="choose-image"]' ).addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = window.wp.media( {
					title: i18n.chooseImage,
					button: { text: i18n.useImage },
					library: { type: 'image' },
					multiple: false
				} );
				frame.on( 'select', function () {
					var image = frame.state().get( 'selection' ).first().toJSON();
					var size  = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail : image;
					input.value = image.id;
					preview.innerHTML = '';
					var img = document.createElement( 'img' );
					img.src = size.url;
					img.alt = image.alt || '';
					preview.appendChild( img );
					remove.hidden = false;
					changed();
				} );
			}
			frame.open();
		} );

		remove.addEventListener( 'click', function () {
			input.value = '0';
			preview.innerHTML = '';
			remove.hidden = true;
			changed();
		} );
	} )();

	/* ── Buttons: added one at a time ────────────────────── */

	( function () {
		var box = document.querySelector( '.bloom-desktop-announcement-bar-buttons' );
		if ( ! box ) {
			return;
		}
		var slots = Array.prototype.slice.call( box.querySelectorAll( '[data-button-slot]' ) );
		var add   = box.querySelector( '[data-action="add-button"]' );

		function refresh() {
			var free = slots.some( function ( slot ) { return slot.hidden; } );
			add.parentNode.hidden = ! free;
		}

		add.addEventListener( 'click', function () {
			var slot = slots.filter( function ( item ) { return item.hidden; } )[0];
			if ( ! slot ) {
				return;
			}
			slot.hidden = false;
			refresh();
			var first = slot.querySelector( 'input[type="text"], input:not([type])' );
			if ( first ) {
				first.focus();
			}
		} );

		slots.forEach( function ( slot ) {
			var n = slot.getAttribute( 'data-button-slot' );
			slot.querySelector( '[data-action="remove-button"]' ).addEventListener( 'click', function () {
				// Empty fields mean no button, as the server reads them.
				setField( 'button' + n + '_text', '' );
				setField( 'button' + n + '_url', '' );
				setField( 'button' + n + '_style', slot.getAttribute( 'data-default-style' ) );
				setField( 'button' + n + '_new_tab', false );
				slot.hidden = true;
				refresh();
				add.focus();
				schedule();
			} );
		} );

		refresh();
	} )();

	/* ── Content search ──────────────────────────────────── */

	( function () {
		var search = document.getElementById( 'bloom-desktop-announcement-bar-page-search' );
		var list   = document.getElementById( 'bloom-desktop-announcement-bar-page-list' );
		if ( ! search || ! list ) {
			return;
		}
		var count = document.querySelector( '.bloom-desktop-announcement-bar-page-count' );
		var none  = list.querySelector( '.bloom-desktop-announcement-bar-page-none' );
		var wait  = null;
		var turn  = 0;

		// Shows the entries that match, and hides the groups left empty.
		function filter( term, done ) {
			var shown = 0;
			list.querySelectorAll( '[data-type]' ).forEach( function ( group ) {
				var inGroup = 0;
				group.querySelectorAll( 'label' ).forEach( function ( label ) {
					var name  = label.querySelector( 'span' ).textContent.toLowerCase();
					var match = ! term || -1 !== name.indexOf( term ) || label.hasAttribute( 'data-found' );
					label.hidden = ! match;
					inGroup += match ? 1 : 0;
				} );
				var more = group.querySelector( '.bloom-desktop-announcement-bar-page-more' );
				if ( more ) {
					more.hidden = !! term;
				}
				group.hidden = 0 === inGroup;
				shown += inGroup;
			} );
			none.hidden = ! done || shown > 0;
			if ( count && done ) {
				count.textContent = term ? ( i18n.pagesShown || '%d' ).replace( '%d', shown ) : '';
			}
		}

		// Entries brought by an earlier search go, unless they were selected.
		function clearFound() {
			list.querySelectorAll( '[data-found]' ).forEach( function ( label ) {
				if ( label.querySelector( 'input' ).checked ) {
					label.removeAttribute( 'data-found' );
				} else {
					label.parentNode.removeChild( label );
				}
			} );
		}

		function add( items ) {
			items.forEach( function ( item ) {
				var group = list.querySelector( '[data-type="' + item.type + '"]' );
				if ( ! group || list.querySelector( '[data-option="pages"][value="' + item.id + '"]' ) ) {
					return;
				}
				var box = document.createElement( 'div' );
				box.innerHTML = item.html;
				var label = box.firstChild;
				label.setAttribute( 'data-found', '' );
				group.insertBefore( label, group.querySelector( '.bloom-desktop-announcement-bar-page-more' ) );
			} );
		}

		search.addEventListener( 'input', function () {
			var term = search.value.trim();
			var mine = ++turn;

			window.clearTimeout( wait );
			clearFound();
			filter( term.toLowerCase(), ! term );
			if ( ! term ) {
				return;
			}

			wait = window.setTimeout( function () {
				var body = new window.FormData();
				body.append( 'action', 'bloom_desktop_announcement_bar_search' );
				body.append( 'nonce', cfg.searchNonce );
				body.append( 'term', term );
				window.fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
					.then( function ( response ) {
						return response.json();
					} )
					.then( function ( result ) {
						if ( mine === turn && result && result.success ) {
							add( result.data );
						}
					} )
					.catch( function () {} )
					.then( function () {
						if ( mine === turn ) {
							filter( term.toLowerCase(), true );
						}
					} );
			}, 300 );
		} );

		// Enter in the search must not submit the post form.
		search.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' === event.key ) {
				event.preventDefault();
			}
		} );
	} )();

	/* ── Where it shows must be chosen before publishing ─── */

	( function () {
		var publish = document.getElementById( 'publish' );
		var message = document.querySelector( '.bloom-desktop-announcement-bar-choose' );
		if ( ! publish || ! message ) {
			return;
		}

		// Before the handlers of WordPress, which lock the buttons. Drafts can be saved without it.
		document.addEventListener( 'click', function ( event ) {
			if ( event.target !== publish || valueOf( 'page_rule' ) ) {
				return;
			}
			event.preventDefault();
			event.stopImmediatePropagation();

			var box = message.closest( '.postbox' );
			if ( box ) {
				box.classList.remove( 'closed' );
			}
			message.hidden = false;
			var first = controls( 'page_rule' )[0];
			first.focus( { preventScroll: true } );
			first.closest( 'fieldset' ).scrollIntoView( { block: 'center' } );
		}, true );

		document.addEventListener( 'change', function () {
			if ( valueOf( 'page_rule' ) ) {
				message.hidden = true;
			}
		} );
	} )();

	/* ── Copy the shortcode ──────────────────────────────── */

	document.querySelectorAll( '[data-copy]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var input  = button.parentNode.querySelector( 'input' );
			var status = document.querySelector( '.bloom-desktop-announcement-bar-copied' );
			function done() {
				if ( status ) {
					status.textContent = i18n.copied || '';
					window.setTimeout( function () { status.textContent = ''; }, 2500 );
				}
			}
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( input.value ).then( done );
			} else {
				input.select();
				document.execCommand( 'copy' );
				done();
			}
		} );
	} );

	/* ── Computer or phone preview ───────────────────────── */

	document.querySelectorAll( '.bloom-desktop-announcement-bar-devices [data-device]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var box = button.closest( '.bloom-desktop-announcement-bar-preview' );
			box.classList.toggle( 'bloom-desktop-announcement-bar-preview--mobile', 'mobile' === button.getAttribute( 'data-device' ) );
			box.querySelectorAll( '[data-device]' ).forEach( function ( other ) {
				other.setAttribute( 'aria-pressed', other === button ? 'true' : 'false' );
			} );
			checkContrast();
		} );
	} );

	/* ── Listen to the fields ────────────────────────────── */

	function onField( event ) {
		var target = event.target;
		if ( ! target || ! target.closest ) {
			return;
		}
		if ( target.hasAttribute( 'data-option' ) ) {
			updateConditions();
			schedule();
		} else if ( cfg.textEditor && target.id === cfg.textEditor ) {
			// The Code tab of the text editor.
			schedule();
		}
	}

	document.addEventListener( 'input', onField );
	document.addEventListener( 'change', onField );

	// The Visual tab of the text editor.
	if ( window.jQuery && cfg.textEditor ) {
		window.jQuery( document ).on( 'tinymce-editor-init', function ( event, editor ) {
			if ( editor.id === cfg.textEditor ) {
				editor.on( 'input change keyup undo redo SetContent', schedule );
			}
		} );
	}

	updateConditions();
	checkContrast();
} )();
