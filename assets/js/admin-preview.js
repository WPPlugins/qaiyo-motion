/**
 * Qaiyo Motion – settings screen preview.
 *
 * Plays the sample elements with the values currently in the form, so the
 * defaults can be tuned before saving.
 */
( function () {
	'use strict';

	var form = document.getElementById( 'qaimo-settings-form' );
	if ( ! form || ! window.qaimo ) {
		return;
	}

	// The preview start states are scoped to the builder canvas class.
	document.documentElement.classList.add( 'qaimo-builder' );

	function field( name ) {
		var input = form.querySelector( '[data-qaimo-field="' + name + '"]' );
		if ( ! input || input.value === '' ) {
			return null;
		}
		if ( input.tagName === 'SELECT' ) {
			return input.value;
		}
		var n = parseFloat( input.value );
		if ( ! isFinite( n ) ) {
			return null;
		}
		var min = parseFloat( input.min );
		var max = parseFloat( input.max );
		return Math.min( isFinite( max ) ? max : n, Math.max( isFinite( min ) ? min : n, n ) );
	}

	function seconds( name ) {
		var s = field( name );
		return s === null ? null : Math.round( s * 1000 );
	}

	// The glass sample follows the blur field as you type.
	var glass = document.querySelector( '[data-qaimo-glass-sample]' );
	function syncGlass() {
		var blur = field( 'glass_blur' );
		if ( glass ) {
			glass.style.setProperty( '--qaimo-glass-blur', ( blur === null ? 18 : blur ) + 'px' );
		}
	}
	form.addEventListener( 'input', syncGlass );
	syncGlass();

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest && event.target.closest( '[data-qaimo-play]' );
		if ( ! button ) {
			return;
		}
		var effect = button.getAttribute( 'data-qaimo-play' );
		var sample = document.querySelector( '[data-qaimo-sample="' + effect + '"]' );
		if ( ! sample ) {
			return;
		}
		var settings = {
			effect: effect,
			trigger: 'view',
			direction: 'up',
			ease: field( 'ease' ),
			duration: seconds( effect + '_duration' ) !== null ? seconds( effect + '_duration' ) : seconds( 'reveal_duration' ),
			delay: null,
			distance: field( 'distance' ),
			offset: null,
			step: field( 'step' ),
			split: 'lines',
			repeat: false,
			mobileOff: false
		};
		// An add-on may adjust the preview of its own effects (window.qaimoAdminPreview.<effect>).
		var adjust = ( window.qaimoAdminPreview || {} )[ effect ];
		if ( typeof adjust === 'function' ) {
			adjust( settings, field );
		}
		window.qaimo.play( sample, settings );
	} );
}() );
