/* Color fields: the WordPress color picker, with a Done button and Escape to close.
   Every change fires input and change events on the field, so the live
   preview sees it like any other field. */
( function ( $ ) {
	if ( ! $ || ! $.fn.wpColorPicker ) {
		return;
	}

	var i18n = window.bloomDesktopAnnouncementBarColorsI18n || {};

	function notify( input ) {
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	}

	$( '.bloom-desktop-announcement-bar-color' ).each( function () {
		var input = this;
		var $input = $( input );

		$input.wpColorPicker( {
			change: function ( event, ui ) {
				// The picker writes the field after this callback.
				input.value = ui.color.toString();
				notify( input );
			},
			clear: function () {
				input.value = '';
				notify( input );
			}
		} );

		var container = input.closest( '.wp-picker-container' );
		var wrap      = container ? container.querySelector( '.wp-picker-input-wrap' ) : null;
		if ( ! wrap ) {
			return;
		}

		var done = document.createElement( 'button' );
		done.type = 'button';
		done.className = 'button button-small button-primary bloom-desktop-announcement-bar-color-done';
		done.textContent = i18n.done || 'Done';
		done.addEventListener( 'click', function () {
			$input.wpColorPicker( 'close' );
			var toggle = container.querySelector( '.wp-color-result' );
			if ( toggle ) {
				toggle.focus();
			}
		} );
		wrap.appendChild( done );

		container.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && container.classList.contains( 'wp-picker-active' ) ) {
				event.preventDefault();
				done.click();
			}
		} );
	} );
} )( window.jQuery );
