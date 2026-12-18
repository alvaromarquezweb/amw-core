/**
 * AMW Core: tabs and file picker of the AMW panels.
 *
 * Tabs: .amw-core-tabs .nav-tab[data-amw-tab] show .amw-core-panel[data-amw-panel].
 * A panel with the data-amw-nosave attribute hides the fixed Save bar.
 */
( function () {
	'use strict';

	function initTabs( wrap ) {
		var tabs   = Array.prototype.slice.call( wrap.querySelectorAll( '.amw-core-tabs .nav-tab' ) );
		var panels = wrap.querySelectorAll( '.amw-core-panel' );

		function activate( tab, focus ) {
			var target = tab.getAttribute( 'data-amw-tab' );

			tabs.forEach( function ( item ) {
				var on = ( item === tab );
				item.classList.toggle( 'nav-tab-active', on );
				item.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				item.setAttribute( 'tabindex', on ? '0' : '-1' );
			} );

			Array.prototype.forEach.call( panels, function ( panel ) {
				var on = panel.getAttribute( 'data-amw-panel' ) === target;
				panel.classList.toggle( 'amw-core-active', on );
				if ( on ) {
					wrap.classList.toggle( 'amw-core-nosave', panel.hasAttribute( 'data-amw-nosave' ) );
				}
			} );

			if ( focus ) {
				tab.focus();
			}
		}

		tabs.forEach( function ( tab, index ) {
			tab.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				activate( tab, false );
			} );

			tab.addEventListener( 'keydown', function ( event ) {
				var next = null;

				if ( 'ArrowRight' === event.key || 'ArrowDown' === event.key ) {
					next = ( index + 1 ) % tabs.length;
				} else if ( 'ArrowLeft' === event.key || 'ArrowUp' === event.key ) {
					next = ( index - 1 + tabs.length ) % tabs.length;
				} else if ( 'Home' === event.key ) {
					next = 0;
				} else if ( 'End' === event.key ) {
					next = tabs.length - 1;
				}

				if ( null !== next ) {
					event.preventDefault();
					activate( tabs[ next ], true );
				}
			} );
		} );
	}

	// Show the chosen file in place of the native "no file selected" text.
	function initFile( input ) {
		var label = input.parentNode.querySelector( 'label[for="' + input.id + '"]' );
		var name  = label.querySelector( '.amw-core-file-name' );
		var empty = name.textContent;

		input.addEventListener( 'change', function () {
			var file = input.files[0];
			name.textContent = file ? file.name : empty;
			label.classList.toggle( 'amw-core-has-file', !! file );
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		Array.prototype.forEach.call( document.querySelectorAll( '.amw-core-wrap .amw-core-file' ), initFile );
		Array.prototype.forEach.call( document.querySelectorAll( '.amw-core-wrap' ), initTabs );
	} );
}() );
