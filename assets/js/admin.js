/**
 * Qaiyo Motion – settings screen: tabs, the effect filter and the page
 * transition preview. Without JavaScript every panel shows one under the
 * other and the filter stays hidden.
 */
( function () {
	'use strict';

	var wrap = document.querySelector( '.qaimo-wrap' );
	if ( ! wrap ) {
		return;
	}

	/* Tabs ------------------------------------------------------------------ */

	var nav = wrap.querySelector( '.qaimo-tabs' );
	var tabs = nav ? Array.prototype.slice.call( nav.querySelectorAll( '[data-qaimo-tab]' ) ) : [];
	var panels = Array.prototype.slice.call( wrap.querySelectorAll( '[data-qaimo-panel]' ) );
	var savebar = wrap.querySelector( '[data-qaimo-savebar]' );

	function show( name, focus ) {
		var known = tabs.some( function ( t ) {
			return t.getAttribute( 'data-qaimo-tab' ) === name;
		} );
		if ( ! known ) {
			name = 'effects';
		}
		tabs.forEach( function ( t ) {
			var on = t.getAttribute( 'data-qaimo-tab' ) === name;
			t.classList.toggle( 'nav-tab-active', on );
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			t.tabIndex = on ? 0 : -1;
			if ( on && focus ) {
				t.focus();
			}
		} );
		panels.forEach( function ( p ) {
			p.hidden = p.getAttribute( 'data-qaimo-panel' ) !== name;
		} );
		if ( savebar ) {
			savebar.hidden = name === 'effects';
		}
	}

	if ( nav && tabs.length ) {
		nav.hidden = false;
		wrap.classList.add( 'qaimo-js-tabs' );
		nav.addEventListener( 'click', function ( event ) {
			var tab = event.target.closest( '[data-qaimo-tab]' );
			if ( ! tab ) {
				return;
			}
			event.preventDefault();
			var name = tab.getAttribute( 'data-qaimo-tab' );
			show( name, false );
			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', '#' + name );
			}
		} );
		nav.addEventListener( 'keydown', function ( event ) {
			var i = tabs.indexOf( document.activeElement );
			if ( i === -1 ) {
				return;
			}
			var next = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[ event.key ];
			if ( next === undefined ) {
				return;
			}
			event.preventDefault();
			next = ( next + tabs.length ) % tabs.length;
			show( tabs[ next ].getAttribute( 'data-qaimo-tab' ), true );
		} );
		// After saving, come back to the tab the form was saved from.
		var form = document.getElementById( 'qaimo-settings-form' );
		var referer = form && form.querySelector( 'input[name="_wp_http_referer"]' );
		if ( form && referer ) {
			form.addEventListener( 'submit', function () {
				var active = nav.querySelector( '.nav-tab-active' );
				referer.value = referer.value.split( '#' )[ 0 ] + '#' + ( active ? active.getAttribute( 'data-qaimo-tab' ) : 'effects' );
			} );
		}
		window.addEventListener( 'hashchange', function () {
			show( window.location.hash.replace( '#', '' ), false );
		} );
		show( window.location.hash.replace( '#', '' ) || 'effects', false );
	}

	/* Effect filter ----------------------------------------------------------- */

	var filter = wrap.querySelector( '.qaimo-filter' );
	var cards = Array.prototype.slice.call( wrap.querySelectorAll( '.qaimo-fx' ) );
	if ( filter ) {
		filter.hidden = false;
		filter.addEventListener( 'click', function ( event ) {
			var chip = event.target.closest( '[data-qaimo-filter]' );
			if ( ! chip ) {
				return;
			}
			var want = chip.getAttribute( 'data-qaimo-filter' );
			Array.prototype.forEach.call( filter.querySelectorAll( '[data-qaimo-filter]' ), function ( c ) {
				c.setAttribute( 'aria-pressed', c === chip ? 'true' : 'false' );
			} );
			cards.forEach( function ( card ) {
				card.hidden = ! ( want === 'all' || want === card.getAttribute( 'data-qaimo-group' ) );
			} );
		} );
	}

	/* Page transition preview --------------------------------------------------- */

	var stage = wrap.querySelector( '[data-qaimo-pt-stage]' );
	var play = wrap.querySelector( '[data-qaimo-pt-play]' );
	if ( stage && play ) {
		play.addEventListener( 'click', function () {
			var picked = wrap.querySelector( 'input[data-qaimo-field="pt_style"]:checked' );
			var style = picked ? picked.value : 'none';
			var duration = parseFloat( ( wrap.querySelector( '[data-qaimo-field="pt_duration"]' ) || {} ).value );
			stage.className = 'qaimo-pt-stage';
			void stage.offsetWidth; // Restart the animation.
			stage.style.setProperty( '--qaimo-pt-play', ( isFinite( duration ) ? Math.min( 1.5, Math.max( 0.2, duration ) ) : 0.5 ) + 's' );
			stage.classList.add( 'is-playing', 'pt-' + style );
			window.setTimeout( function () {
				stage.className = 'qaimo-pt-stage';
			}, 2400 );
		} );
	}
}() );
