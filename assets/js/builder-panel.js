/**
 * Qaiyo Motion – Bricks builder panel (outer window).
 *
 * Wires the Motion group's "Play" button: reads the selected element's
 * current settings (the canvas DOM of Vue-rendered elements does not update
 * its attributes while editing) and replays the effect in the canvas.
 *
 * The builder state is reached through Bricks' Vue app; that is not a
 * documented API, so every step is feature-detected and falls back to the
 * element's attributes in the canvas.
 */
( function () {
	'use strict';

	var LIMITS = {
		qaimoDuration: [ 0.1, 5, 1000 ], // seconds in the panel, ms at runtime
		qaimoDelay: [ 0, 3000, 1 ],
		qaimoDistance: [ 0, 200, 1 ],
		qaimoOffset: [ 0, 50, 1 ],
		qaimoStep: [ 0, 300, 1 ],
		qaimoInset: [ 0, 400, 1 ],
		qaimoRadius: [ 0, 80, 1 ],
		qaimoFrom: [ 10, 100, 1 ],
		qaimoTo: [ 0, 90, 1 ]
	};
	var KEYS = {
		qaimoDuration: 'duration',
		qaimoDelay: 'delay',
		qaimoDistance: 'distance',
		qaimoOffset: 'offset',
		qaimoStep: 'step',
		qaimoInset: 'inset',
		qaimoRadius: 'radius',
		qaimoFrom: 'from',
		qaimoTo: 'to'
	};

	function unref( value ) {
		return value && typeof value === 'object' && 'value' in value && ! Array.isArray( value ) ? value.value : value;
	}

	function builderProps() {
		var host = document.querySelector( '[data-v-app]' );
		var app = host && host.__vue_app__;
		return app && app.config && app.config.globalProperties ? app.config.globalProperties : null;
	}

	/**
	 * Setting sources for the selected element: its own settings, then its
	 * global classes in order (Bricks' own inheritance).
	 *
	 * @return {?{id: string, sources: Array<Object>}} Element id and sources.
	 */
	function selected() {
		var props = builderProps();
		var element = props && unref( props.$_activeElement );
		if ( ! element || ! element.id ) {
			return null;
		}

		var settings = element.settings || {};
		var sources = [ settings ];
		var classes = unref( props.$_globalClasses ) || [];
		( settings._cssGlobalClasses || [] ).forEach( function ( id ) {
			for ( var i = 0; i < classes.length; i++ ) {
				if ( classes[ i ] && classes[ i ].id === id && classes[ i ].settings ) {
					sources.push( classes[ i ].settings );
				}
			}
		} );

		return { id: String( element.id ), sources: sources };
	}

	function lookup( sources, key ) {
		for ( var i = 0; i < sources.length; i++ ) {
			var value = sources[ i ][ key ];
			if ( value !== undefined && value !== null && value !== '' ) {
				return value;
			}
		}
		return null;
	}

	/**
	 * Builder settings -> the runtime's normalised settings.
	 *
	 * @param {Array<Object>} sources Setting sources.
	 * @return {Object} Settings for window.qaimo.play().
	 */
	function normalise( sources ) {
		var s = {
			effect: lookup( sources, 'qaimoEffect' ) || '',
			trigger: lookup( sources, 'qaimoTrigger' ) || 'view',
			direction: lookup( sources, 'qaimoDirection' ) || 'up',
			ease: lookup( sources, 'qaimoEase' ),
			repeat: !! lookup( sources, 'qaimoRepeat' ),
			mobileOff: !! lookup( sources, 'qaimoMobileOff' )
		};

		Object.keys( LIMITS ).forEach( function ( key ) {
			var n = parseFloat( lookup( sources, key ) );
			var lim = LIMITS[ key ];
			s[ KEYS[ key ] ] = isFinite( n ) ? Math.round( Math.min( lim[ 1 ], Math.max( lim[ 0 ], n ) ) * lim[ 2 ] ) : null;
		} );

		// Expand on scroll.
		s.mode = lookup( sources, 'qaimoExpandMode' ) === 'shrink' ? 'shrink' : 'grow';
		s.small = !! lookup( sources, 'qaimoExpandSmall' );

		// Add-ons (window.qaimoPanelExtensions) read their own settings the same way.
		( window.qaimoPanelExtensions || [] ).forEach( function ( extend ) {
			extend( s, function ( key ) {
				return lookup( sources, key );
			} );
		} );

		return s;
	}

	function canvasNode( win, id ) {
		var doc = win.document;
		return doc.querySelector( '[data-id="' + id + '"]' ) || doc.getElementById( 'brxe-' + id ) || doc.querySelector( '.is-active-element' );
	}

	function onPlay( event ) {
		var button = event.target.closest && event.target.closest( '[data-controlkey="qaimoPlay"]' );
		if ( ! button ) {
			return;
		}
		event.preventDefault();
		event.stopPropagation();

		var frame = document.getElementById( 'bricks-builder-iframe' );
		var win = frame && frame.contentWindow;
		if ( ! win || ! win.qaimo ) {
			return;
		}

		var current = selected();
		var node = current ? canvasNode( win, current.id ) : win.document.querySelector( '.is-active-element' );
		if ( ! node ) {
			return;
		}

		var settings = current ? normalise( current.sources ) : win.qaimo.normalise( node );
		if ( ! settings.effect ) {
			return;
		}
		win.qaimo.play( node, settings );
	}

	// Capture phase: run before (and instead of) Bricks' own apply handler.
	document.addEventListener( 'click', onPlay, true );
}() );
