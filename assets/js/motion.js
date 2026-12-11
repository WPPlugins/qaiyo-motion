/**
 * Qaiyo Motion – runtime.
 *
 * Reads the data-qaimo-* attributes Bricks writes on each element, sets the
 * element's CSS variables and adds .qaimo-in when the element should be in
 * its end state. Effects are registered in a small registry (reveal, lines
 * and stagger here; add-ons register theirs through window.qaimo.register).
 * Exposes window.qaimo.play() for the builder's Play button.
 */
( function () {
	'use strict';

	var root = document.documentElement;
	var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var phone = window.matchMedia( '(max-width: 767.98px)' );
	var wide = window.matchMedia( '(min-width: 1024px)' );

	var STEP_CAP = 800; // ms: a cascade (lines, items) never takes longer to start.

	var EASES = {
		soft: 'var(--qaimo-ease-soft)',
		smooth: 'var(--qaimo-ease-smooth)',
		standard: 'var(--qaimo-ease-standard)'
	};

	/* Registry ------------------------------------------------------------ */

	var effects = {};
	var settingFilters = [];
	var started = false;

	/**
	 * A site default from the :root tokens (settings page), or the fallback.
	 *
	 * @param {string} name     Custom property.
	 * @param {number} fallback Value when unset.
	 * @return {number} Number (ms for times).
	 */
	function token( name, fallback ) {
		var raw = window.getComputedStyle( root ).getPropertyValue( name );
		var n = /m?s\s*$/.test( raw ) ? toMs( raw ) : parseFloat( raw );
		return isFinite( n ) && raw.trim() !== '' ? n : fallback;
	}

	/**
	 * A number from an attribute or setting; null when missing.
	 *
	 * @param {*} value Raw value.
	 * @return {?number} Number or null.
	 */
	function num( value ) {
		if ( value === undefined || value === null || value === '' ) {
			return null;
		}
		var n = parseFloat( value );
		return isFinite( n ) ? n : null;
	}

	/**
	 * Normalised settings from an element's data attributes, then through the
	 * registered setting filters (add-ons adjust them there).
	 *
	 * @param {HTMLElement} el Element.
	 * @return {Object} Settings.
	 */
	function fromAttributes( el ) {
		var d = el.dataset;
		var s = {
			effect: d.qaimoEffect || '',
			trigger: d.qaimoTrigger || 'view',
			direction: d.qaimoDirection || 'up',
			ease: d.qaimoEase || null,
			duration: num( d.qaimoDuration ),
			delay: num( d.qaimoDelay ),
			distance: num( d.qaimoDistance ),
			offset: num( d.qaimoOffset ),
			step: num( d.qaimoStep ),
			split: d.qaimoSplit || 'lines',
			repeat: d.qaimoRepeat === 'true',
			mobileOff: d.qaimoMobile === 'off',
			// Expand on scroll.
			mode: d.qaimoMode === 'shrink' ? 'shrink' : 'grow',
			inset: num( d.qaimoInset ),
			radius: num( d.qaimoRadius ),
			from: num( d.qaimoFrom ),
			to: num( d.qaimoTo ),
			small: d.qaimoSmall === 'on',
			// Follows the pointer.
			pointer: num( d.qaimoPointer ),
			follow: d.qaimoFollow || 'soft',
			// Text lights up: opacity of the dimmed text in percent.
			dim: num( d.qaimoDim )
		};
		settingFilters.forEach( function ( fn ) {
			fn( s, el );
		} );
		return s;
	}

	/**
	 * Write the element's CSS variables. Unset values fall back to the tokens.
	 *
	 * @param {HTMLElement} el Element.
	 * @param {Object}      s  Settings.
	 */
	function applyVars( el, s ) {
		var style = el.style;
		var dist = s.distance !== null ? s.distance + 'px' : 'var(--qaimo-distance)';
		var neg = 'calc(-1 * ' + dist + ')';
		var x = '0px';
		var y = dist;

		if ( s.direction === 'down' ) {
			y = neg;
		} else if ( s.direction === 'left' ) {
			x = dist;
			y = '0px';
		} else if ( s.direction === 'right' ) {
			x = neg;
			y = '0px';
		}

		style.setProperty( '--qaimo-x', x );
		style.setProperty( '--qaimo-y', y );
		setOrClear( style, '--qaimo-dur', s.duration !== null ? s.duration + 'ms' : '' );
		setOrClear( style, '--qaimo-delay', s.delay !== null ? s.delay + 'ms' : '' );
		setOrClear( style, '--qaimo-e', s.ease && EASES[ s.ease ] ? EASES[ s.ease ] : '' );
	}

	function setOrClear( style, name, value ) {
		if ( value ) {
			style.setProperty( name, value );
		} else {
			style.removeProperty( name );
		}
	}

	/**
	 * Total time of one run in ms (for the cleanup fallback).
	 *
	 * @param {HTMLElement} el Element.
	 * @return {number} Milliseconds.
	 */
	function runTime( el ) {
		var cs = window.getComputedStyle( el );
		var dur = toMs( cs.getPropertyValue( '--qaimo-dur' ) ) || toMs( cs.getPropertyValue( '--qaimo-duration' ) ) || 1200;
		return dur + ( toMs( cs.getPropertyValue( '--qaimo-delay' ) ) || 0 ) + ( el.qaimoExtra || 0 );
	}

	/**
	 * A CSS time ("1.2s", "800ms") in milliseconds; 0 when unreadable.
	 *
	 * @param {string} value CSS time.
	 * @return {number} Milliseconds.
	 */
	function toMs( value ) {
		var n = parseFloat( value );
		if ( ! isFinite( n ) ) {
			return 0;
		}
		return /ms\s*$/.test( value ) ? n : n * 1000;
	}

	/**
	 * Move an element to its end state, animated unless motion is reduced.
	 *
	 * @param {HTMLElement} el      Element.
	 * @param {boolean}     animate Animate the change.
	 * @param {Function=}   done    Called when finished.
	 * @param {boolean=}    force   Animate even with reduced motion (explicit Play).
	 */
	function show( el, animate, done, force ) {
		if ( ! animate || ( reduce.matches && ! force ) ) {
			el.classList.add( 'qaimo-in' );
			if ( done ) {
				done();
			}
			return;
		}

		var finished = false;
		var finish = function () {
			if ( finished ) {
				return;
			}
			finished = true;
			el.classList.remove( 'qaimo-animating' );
			el.removeEventListener( 'transitionend', onEnd );
			if ( done ) {
				done();
			}
		};
		var onEnd = function ( event ) {
			if ( event.target === el && event.propertyName === 'transform' ) {
				finish();
			}
		};

		el.classList.add( 'qaimo-animating' );
		// Read layout so the start state is committed before the change.
		void el.offsetWidth;
		el.classList.add( 'qaimo-in' );
		el.addEventListener( 'transitionend', onEnd );
		window.setTimeout( finish, runTime( el ) + 150 );
	}

	function hide( el ) {
		el.classList.remove( 'qaimo-in', 'qaimo-animating' );
	}

	/* Text lines ------------------------------------------------------- */

	var SKIP = /^(SCRIPT|STYLE|NOSCRIPT|TEMPLATE|SVG|MATH|TEXTAREA|SELECT|OPTION|INPUT|CODE|PRE)$/i;
	var SPACE = /([ \t\n\r\f]+)/;
	// Scripts written without spaces between words: there is nothing to wrap per word.
	var UNSPACED = /[぀-ヿ㐀-鿿가-힯฀-๿]/;

	/**
	 * How the words of a split element get their delays. "lines" groups them
	 * into rendered lines; add-ons register more modes (words, letters).
	 */
	var modes = {
		lines: { measure: measureLines }
	};

	/**
	 * The text decoration an element's text inherits visually (an inline-block
	 * does not receive its ancestors' underline, so it is copied onto it).
	 *
	 * @param {Element} from First ancestor to look at.
	 * @return {string} CSS text-decoration value, or ''.
	 */
	function decorationFor( from ) {
		for ( var a = from; a && a.nodeType === 1 && a !== document.body; a = a.parentElement ) {
			var cs = window.getComputedStyle( a );
			if ( cs.textDecorationLine && cs.textDecorationLine !== 'none' ) {
				return cs.textDecoration;
			}
			if ( cs.display !== 'inline' ) {
				return '';
			}
		}
		return '';
	}

	/**
	 * Wrap every word of the element's text in place. Only text nodes are
	 * touched: links and other inline elements stay the same nodes, so they
	 * keep their behaviour, focus and event listeners.
	 *
	 * @param {HTMLElement} el Element.
	 */
	function split( el ) {
		if ( el.qaimoWords ) {
			return;
		}
		var walker = document.createTreeWalker( el, window.NodeFilter.SHOW_TEXT, {
			acceptNode: function ( node ) {
				for ( var p = node.parentElement; p && p !== el; p = p.parentElement ) {
					if ( SKIP.test( p.tagName ) || p.classList.contains( 'qaimo-w' ) ) {
						return window.NodeFilter.FILTER_REJECT;
					}
				}
				return /\S/.test( node.nodeValue ) ? window.NodeFilter.FILTER_ACCEPT : window.NodeFilter.FILTER_REJECT;
			}
		} );
		var nodes = [];
		while ( walker.nextNode() ) {
			nodes.push( walker.currentNode );
		}

		var words = [];
		nodes.forEach( function ( node ) {
			var decoration = decorationFor( node.parentElement );
			var frag = document.createDocumentFragment();
			node.nodeValue.split( SPACE ).forEach( function ( part ) {
				if ( part === '' ) {
					return;
				}
				if ( SPACE.test( part ) ) {
					frag.appendChild( document.createTextNode( part ) );
					return;
				}
				var outer = document.createElement( 'span' );
				var inner = document.createElement( 'span' );
				outer.className = 'qaimo-w';
				inner.className = 'qaimo-wi';
				if ( decoration ) {
					inner.style.textDecoration = decoration;
				}
				inner.textContent = part;
				outer.appendChild( inner );
				frag.appendChild( outer );
				words.push( outer );
			} );
			node.parentNode.replaceChild( frag, node );
		} );

		el.qaimoWords = words;
		el.classList.add( 'qaimo-split' );
	}

	/**
	 * Undo split(): the original text nodes come back, the markup is exactly
	 * as Bricks rendered it.
	 *
	 * @param {HTMLElement} el Element.
	 */
	function unsplit( el ) {
		var words = el.qaimoWords;
		if ( ! words ) {
			return;
		}
		var parents = [];
		words.forEach( function ( outer ) {
			var parent = outer.parentNode;
			if ( ! parent ) {
				return;
			}
			parent.replaceChild( document.createTextNode( outer.textContent ), outer );
			if ( parents.indexOf( parent ) === -1 ) {
				parents.push( parent );
			}
		} );
		parents.forEach( function ( parent ) {
			parent.normalize();
		} );
		el.qaimoWords = null;
		el.qaimoExtra = 0;
		el.classList.remove( 'qaimo-split' );
	}

	/**
	 * Group the words into rendered lines and give each line its delay. Runs
	 * right before every start, so fonts and the current width are final.
	 *
	 * @param {HTMLElement} el Element.
	 * @param {Object}      s  Settings.
	 * @return {number} Number of lines.
	 */
	function measureLines( el, s ) {
		var step = s.step !== null ? s.step : token( '--qaimo-stagger', 80 );
		var line = -1;
		var top = null;
		el.qaimoWords.forEach( function ( outer ) {
			var rect = outer.getClientRects()[ 0 ];
			var y = rect ? rect.top : top;
			if ( top === null || y > top + 2 ) {
				line++;
				top = y;
			}
			outer.firstChild.style.setProperty( '--qaimo-line-delay', Math.min( line * step, STEP_CAP ) + 'ms' );
		} );
		el.qaimoExtra = Math.min( Math.max( line, 0 ) * step, STEP_CAP );
		return line + 1;
	}

	var fontsReady = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();

	/**
	 * Start a text-lines element: wait for the fonts, wrap, measure, animate.
	 * A play-once element gets its original markup back afterwards.
	 *
	 * @param {HTMLElement} el    Element.
	 * @param {Object}      s     Settings.
	 * @param {Function=}   done  Called when finished.
	 * @param {boolean=}    force Animate even with reduced motion.
	 */
	function showLines( el, s, done, force ) {
		// Nothing to split per word in unspaced scripts: just show the text.
		if ( UNSPACED.test( el.textContent ) ) {
			show( el, false, done );
			return;
		}
		fontsReady.then( function () {
			var mode = modes[ s.split ] || modes.lines;
			split( el );
			if ( mode.prepare ) {
				mode.prepare( el, s );
			}
			mode.measure( el, s );
			show(
				el,
				true,
				function () {
					if ( ! s.repeat ) {
						unsplit( el );
					}
					if ( done ) {
						done();
					}
				},
				force
			);
		} );
	}

	/**
	 * Builder preview of text lines on a stand-in copy, so the builder's own
	 * (Vue-managed) DOM of the element is never rewritten.
	 *
	 * @param {HTMLElement} el Element on the canvas.
	 * @param {Object}      s  Settings.
	 */
	function previewLines( el, s ) {
		if ( el.qaimoPreviewing ) {
			return;
		}
		el.qaimoPreviewing = true;

		var copy = el.cloneNode( true );
		copy.removeAttribute( 'contenteditable' );
		copy.setAttribute( 'data-qaimo-effect', 'lines' );
		copy.setAttribute( 'data-qaimo-preview', '' );
		copy.setAttribute( 'aria-hidden', 'true' );
		copy.style.pointerEvents = 'none';
		if ( s.split && s.split !== 'lines' ) {
			copy.setAttribute( 'data-qaimo-split', s.split );
		} else {
			copy.removeAttribute( 'data-qaimo-split' );
		}
		applyVars( copy, s );

		var style = el.getAttribute( 'style' );
		el.parentNode.insertBefore( copy, el.nextSibling );
		el.style.display = 'none';

		showLines(
			copy,
			Object.assign( {}, s, { repeat: true } ),
			function () {
				copy.parentNode.removeChild( copy );
				if ( style === null ) {
					el.removeAttribute( 'style' );
				} else {
					el.setAttribute( 'style', style );
				}
				el.qaimoPreviewing = false;
			},
			true
		);
	}

	/* Stagger ------------------------------------------------------------- */

	/**
	 * Give each direct child (that has no motion of its own) its delay; the
	 * whole cascade is capped like the text lines.
	 *
	 * @param {HTMLElement} el Container.
	 * @param {Object}      s  Settings.
	 */
	function stagger( el, s ) {
		var step = s.step !== null ? s.step : token( '--qaimo-stagger', 80 );
		var i = 0;
		Array.prototype.forEach.call( el.children, function ( child ) {
			if ( child.hasAttribute( 'data-qaimo-effect' ) ) {
				return;
			}
			child.style.setProperty( '--qaimo-i', Math.min( i * step, STEP_CAP ) + 'ms' );
			i++;
		} );
		el.qaimoExtra = Math.min( Math.max( i - 1, 0 ) * step, STEP_CAP );
	}

	/* Expand on scroll ---------------------------------------------------- */

	var expandItems = [];
	var expandTicking = false;
	var EXPAND_PLAY_MS = 1400;

	/**
	 * Hooks an add-on may set: target(el, s) returns the element to cut (the
	 * section itself) instead of the colour layer, or null; progress(el, s,
	 * box, vh) returns the progress instead of the start/end points, or null.
	 */
	var expandHooks = { target: null, progress: null };

	/**
	 * Inset of the card at each side: the setting, or the width the content
	 * leaves free (the first child, usually the Bricks container) less the
	 * element's own side padding, so the padding stays visible around the
	 * content on the card; at least 16 px, so a full-width container on a
	 * phone still shows a card.
	 *
	 * @param {HTMLElement} el    Element.
	 * @param {?number}     inset Setting.
	 * @return {number} Pixels.
	 */
	function expandInset( el, inset ) {
		if ( inset !== null ) {
			return Math.max( 0, inset );
		}
		var child = el.firstElementChild;
		while ( child && /qaimo-expand-layer|bricks-background-video-wrapper/.test( child.className ) ) {
			child = child.nextElementSibling;
		}
		var cs = window.getComputedStyle( el );
		var pad = Math.min( parseFloat( cs.paddingLeft ) || 0, parseFloat( cs.paddingRight ) || 0 );
		return Math.max( 16, child ? ( el.clientWidth - child.getBoundingClientRect().width ) / 2 - pad : 0 );
	}

	/**
	 * Put the element under the effect: by default the section's background
	 * colour moves to a layer behind its content, which is what opens; an
	 * add-on may cut the section itself instead.
	 *
	 * @param {Object} item Expand item.
	 * @param {Object} s    Settings.
	 */
	function expandOpen( item, s ) {
		var whole = expandHooks.target ? expandHooks.target( item.el, s ) : null;
		var kind = whole ? 'element' : 'colour';
		if ( item.kind === kind ) {
			return;
		}
		expandClose( item );
		item.kind = kind;
		item.style = item.el.getAttribute( 'style' );
		// The card's corners ease into the element's own radius, not to 0.
		item.endRadius = parseFloat( window.getComputedStyle( item.el ).borderTopLeftRadius ) || 0;
		if ( whole ) {
			item.target = whole;
			return;
		}
		var cs = window.getComputedStyle( item.el );
		var layer = document.createElement( 'span' );
		layer.className = 'qaimo-expand-layer';
		layer.setAttribute( 'aria-hidden', 'true' );
		layer.style.backgroundColor = cs.backgroundColor;
		layer.style.borderRadius = cs.borderRadius;
		if ( cs.position === 'static' ) {
			item.el.style.position = 'relative';
		}
		item.el.style.isolation = 'isolate';
		item.el.style.backgroundColor = 'transparent';
		item.el.insertBefore( layer, item.el.firstChild );
		item.target = layer;
	}

	/**
	 * Undo expandOpen(): remove the layer and put the element's own style
	 * attribute back exactly.
	 *
	 * @param {Object} item Expand item.
	 */
	function expandClose( item ) {
		if ( ! item.kind ) {
			return;
		}
		if ( item.target !== item.el ) {
			item.target.remove();
		}
		if ( item.style === null ) {
			item.el.removeAttribute( 'style' );
		} else {
			item.el.setAttribute( 'style', item.style );
		}
		item.kind = null;
		item.target = null;
	}

	/**
	 * Cut the target to a card for a progress (0 = card, 1 = full width).
	 *
	 * @param {Object} item Expand item.
	 * @param {Object} s    Settings.
	 * @param {number} p    Progress.
	 */
	function expandApply( item, s, p ) {
		var q = s.mode === 'shrink' ? 1 - p : p;
		var k = 1 - q * q * ( 3 - 2 * q );
		var x = expandInset( item.el, s.inset ) * k;
		var end = item.endRadius || 0;
		var r = end + ( ( s.radius !== null ? Math.max( 0, s.radius ) : 32 ) - end ) * k;
		if ( x < 0.5 && Math.abs( r - end ) < 0.5 ) {
			item.target.style.removeProperty( 'clip-path' );
		} else {
			item.target.style.clipPath = 'inset(0px ' + x.toFixed( 1 ) + 'px round ' + r.toFixed( 1 ) + 'px)';
		}
	}

	/**
	 * Progress from the start and end points: the top of the element moving
	 * from `from` to `to` percent of the screen height.
	 *
	 * @param {Object}  s   Settings.
	 * @param {DOMRect} box Element box.
	 * @param {number}  vh  Screen height.
	 * @return {number} Progress, unclamped.
	 */
	function expandProgress( s, box, vh ) {
		var to = s.to !== null ? s.to : 20;
		var from = Math.max( s.from !== null ? s.from : 90, to + 5 );
		return ( ( vh * from ) / 100 - box.top ) / ( ( vh * ( from - to ) ) / 100 );
	}

	function addExpand( el ) {
		expandItems.push( { el: el, kind: null, target: null, style: null } );
		requestExpand();
	}

	function requestExpand() {
		if ( ! expandTicking && expandItems.length ) {
			expandTicking = true;
			window.requestAnimationFrame( expandFrame );
		}
	}

	function expandFrame() {
		expandTicking = false;
		var vh = window.innerHeight;
		expandItems.forEach( function ( item ) {
			// Settings are read each frame: an add-on's setting filter may
			// arrive after the element was set up.
			var s = item.el.qaimoSettings || fromAttributes( item.el );
			if ( ! item.el.isConnected || item.el.qaimoExpandPlaying ) {
				return;
			}
			if ( reduce.matches || ( ! wide.matches && ! s.small ) ) {
				expandClose( item );
				return;
			}
			expandOpen( item, s );
			var box = item.el.getBoundingClientRect();
			var p = expandHooks.progress ? expandHooks.progress( item.el, s, box, vh ) : null;
			if ( p === null || ! isFinite( p ) ) {
				p = expandProgress( s, box, vh );
			}
			expandApply( item, s, Math.max( 0, Math.min( 1, p ) ) );
		} );
	}

	/**
	 * Builder Play: run the whole expansion once, then put everything back.
	 *
	 * @param {HTMLElement} el Element.
	 * @param {Object}      s  Settings.
	 */
	function playExpand( el, s ) {
		if ( el.qaimoExpandPlaying ) {
			return;
		}
		el.qaimoExpandPlaying = true;
		var item = { el: el, kind: null, target: null, style: null };
		var t0 = null;
		expandOpen( item, s );
		expandApply( item, s, 0 );
		function frame( now ) {
			t0 = t0 === null ? now : t0;
			var p = Math.min( 1, ( now - t0 ) / EXPAND_PLAY_MS );
			expandApply( item, s, p );
			if ( p < 1 ) {
				window.requestAnimationFrame( frame );
				return;
			}
			window.setTimeout( function () {
				expandClose( item );
				el.qaimoExpandPlaying = false;
			}, 400 );
		}
		window.requestAnimationFrame( frame );
	}

	/* Follows the pointer ------------------------------------------------- */

	var pointerItems = [];
	var pointerTicking = false;
	var mouse = window.matchMedia( '(hover: hover) and (pointer: fine)' );
	var POINTER_NEAR = 200; // px around the viewport where elements are still updated
	var FOLLOWS = { quick: 0.18, soft: 0.08, slow: 0.04 };
	var pointerAt = null; // { x, y } in viewport pixels, null when the mouse is away

	/**
	 * Hooks an add-on may set: room(el, s) is how many times the free headroom
	 * the picture needs (default 1); offset(el, s, centreY, height, vh)
	 * returns an extra { x, y } in headroom units added to the pointer's; frame(item, s) runs
	 * after each step with item.x / item.y in pixels; rest(item) undoes it.
	 */
	var pointerHooks = { room: null, offset: null, frame: null, rest: null };

	/**
	 * Put the element under the effect. A background image moves to a layer
	 * behind the content (inside a frame of its own, so nothing else is cut);
	 * anything else is scaled and cut back to its own box.
	 *
	 * @param {Object} item Pointer item.
	 * @return {boolean} Whether it is ready (a lazy background is not yet).
	 */
	function pointerOpen( item ) {
		var el = item.el;
		var cs = window.getComputedStyle( el );
		var media = /^(IMG|VIDEO|PICTURE|SVG|CANVAS|IFRAME)$/i.test( el.tagName );
		var hasBg = ! media && cs.backgroundImage && cs.backgroundImage !== 'none';
		if ( ! hasBg && el.classList.contains( 'bricks-lazy-hidden' ) ) {
			return false;
		}
		item.style = el.getAttribute( 'style' );
		item.radius = parseFloat( cs.borderTopLeftRadius ) || 0;
		item.k = 0;
		if ( ! hasBg ) {
			item.kind = 'element';
			el.style.transformOrigin = '50% 50%';
			return true;
		}
		var frame = document.createElement( 'span' );
		var layer = document.createElement( 'span' );
		frame.className = 'qaimo-pointer-frame';
		frame.setAttribute( 'aria-hidden', 'true' );
		frame.style.borderRadius = cs.borderRadius;
		layer.className = 'qaimo-pointer-layer';
		[ 'backgroundImage', 'backgroundSize', 'backgroundPosition', 'backgroundRepeat', 'backgroundOrigin', 'backgroundClip' ].forEach( function ( p ) {
			layer.style[ p ] = cs[ p ];
		} );
		frame.appendChild( layer );
		if ( cs.position === 'static' ) {
			el.style.position = 'relative';
		}
		el.style.isolation = 'isolate';
		el.style.backgroundImage = 'none';
		el.insertBefore( frame, el.firstChild );
		item.kind = 'background';
		item.frame = frame;
		item.target = layer;
		return true;
	}

	/**
	 * Back to the designed state: remove the layer and put the element's own
	 * style attribute back exactly.
	 *
	 * @param {Object} item Pointer item.
	 */
	function pointerClose( item ) {
		if ( ! item.kind ) {
			return;
		}
		if ( pointerHooks.rest ) {
			pointerHooks.rest( item );
		}
		if ( item.frame ) {
			item.frame.remove();
		}
		if ( item.style === null ) {
			item.el.removeAttribute( 'style' );
		} else {
			item.el.setAttribute( 'style', item.style );
		}
		item.kind = null;
		item.frame = null;
		item.target = null;
		item.cx = 0;
		item.cy = 0;
		item.x = 0;
		item.y = 0;
	}

	function addPointer( el ) {
		pointerItems.push( { el: el, kind: null, style: null, cx: 0, cy: 0, x: 0, y: 0, k: 0 } );
		requestPointer();
	}

	function requestPointer() {
		if ( ! pointerTicking && pointerItems.length ) {
			pointerTicking = true;
			window.requestAnimationFrame( pointerFrame );
		}
	}

	function clamp1( n ) {
		return Math.max( -1, Math.min( 1, n ) );
	}

	function pointerFrame() {
		pointerTicking = false;
		var vw = window.innerWidth;
		var vh = window.innerHeight;
		var moving = false;

		pointerItems.forEach( function ( item ) {
			var el = item.el;
			// Settings are read each frame: an add-on's setting filter may
			// arrive after the element was set up.
			var s = el.qaimoSettings || fromAttributes( el );
			if ( reduce.matches || ! mouse.matches || ! el.isConnected ) {
				pointerClose( item );
				return;
			}
			var box = el.getBoundingClientRect();
			if ( box.bottom < -POINTER_NEAR || box.top > vh + POINTER_NEAR || ! box.width || ! box.height ) {
				return;
			}
			var room = pointerHooks.room ? Math.max( 1, pointerHooks.room( el, s ) || 1 ) : 1;
			var share = ( s.pointer !== null ? Math.max( 0, s.pointer ) : token( '--qaimo-pointer', 6 ) ) / 100;
			var follow = FOLLOWS[ s.follow ] || FOLLOWS.soft;
			var tx = 0;
			var ty = 0;
			// The designed centre: a moved element's box includes its own move.
			var own = item.kind === 'element';
			var cx = box.left + box.width / 2 - ( own ? item.x : 0 );
			var cy = box.top + box.height / 2 - ( own ? item.y : 0 );
			if ( pointerAt ) {
				// Opposite to the mouse by default; an add-on may turn or drop an axis.
				tx = clamp1( ( pointerAt.x - cx ) / ( vw / 2 ) ) * ( typeof s.pointerX === 'number' ? s.pointerX : -1 );
				ty = clamp1( ( pointerAt.y - cy ) / ( vh / 2 ) ) * ( typeof s.pointerY === 'number' ? s.pointerY : -1 );
			}
			var extra = pointerHooks.offset ? pointerHooks.offset( el, s, cy, box.height, vh ) : null;
			// Until the mouse first moves (or an add-on moves it) it stays exactly as designed.
			if ( ! item.kind && ( ( ! pointerAt && ! extra ) || ! pointerOpen( item ) ) ) {
				return;
			}
			if ( extra ) {
				tx += extra.x || 0;
				ty += extra.y || 0;
			}
			tx = Math.max( -room, Math.min( room, tx ) );
			ty = Math.max( -room, Math.min( room, ty ) );

			item.cx += ( tx - item.cx ) * follow;
			item.cy += ( ty - item.cy ) * follow;
			// The extra size grows in gently instead of jumping on the first move.
			item.k += ( 1 - item.k ) * follow;
			if ( Math.abs( tx - item.cx ) < 0.001 && Math.abs( ty - item.cy ) < 0.001 && item.k > 0.999 ) {
				item.cx = tx;
				item.cy = ty;
				item.k = 1;
			} else {
				moving = true;
			}

			var w = el.offsetWidth;
			var h = el.offsetHeight;
			var sc = 1 + share * room * item.k;
			item.x = item.cx * ( w / 2 ) * share * item.k;
			item.y = item.cy * ( h / 2 ) * share * item.k;
			var target = item.kind === 'background' ? item.target : el;
			target.style.scale = sc.toFixed( 4 );
			target.style.translate = item.x.toFixed( 2 ) + 'px ' + item.y.toFixed( 2 ) + 'px';
			if ( item.kind === 'element' ) {
				// Show exactly the element's own box of the moved, scaled copy.
				var ix = ( w / 2 ) * ( 1 - 1 / sc );
				var iy = ( h / 2 ) * ( 1 - 1 / sc );
				var r = item.radius / sc;
				el.style.clipPath = 'inset(' +
					( iy - item.y / sc ).toFixed( 2 ) + 'px ' +
					( ix + item.x / sc ).toFixed( 2 ) + 'px ' +
					( iy + item.y / sc ).toFixed( 2 ) + 'px ' +
					( ix - item.x / sc ).toFixed( 2 ) + 'px' +
					( r > 0 ? ' round ' + r.toFixed( 2 ) + 'px' : '' ) + ')';
			}
			if ( pointerHooks.frame ) {
				pointerHooks.frame( item, s );
			}
		} );

		if ( moving ) {
			requestPointer();
		}
	}

	function pointerMove( event ) {
		if ( event.pointerType && event.pointerType !== 'mouse' && event.pointerType !== 'pen' ) {
			return;
		}
		pointerAt = { x: event.clientX, y: event.clientY };
		requestPointer();
	}

	function pointerAway() {
		pointerAt = null;
		requestPointer();
	}

	/* Built-in effects ---------------------------------------------------- */

	/* Text lights up ------------------------------------------------------ */

	var litItems = [];
	var litTicking = false;
	var LIT_DIM = 0.4;
	// Background unknown (a picture, a gradient, see-through): a safe floor.
	var LIT_UNKNOWN = 0.6;
	// units(el, s): { units, index, soft } from an add-on (letters, lines),
	// or null; progress(el, s, box, vh): its own progress (unclamped), or null.
	var litHooks = { units: null, progress: null };

	/**
	 * A computed colour as [r, g, b, a] (0–255, 0–1), or null.
	 *
	 * @param {string} value rgb(), rgba() or color(srgb …).
	 * @return {?Array<number>} Colour.
	 */
	function litColour( value ) {
		var m = /^rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)(?:\s*[,/]\s*([\d.]+%?))?\s*\)$/.exec( value );
		var k = 1;
		if ( ! m ) {
			m = /^color\(srgb\s+([\d.]+)\s+([\d.]+)\s+([\d.]+)(?:\s*\/\s*([\d.]+%?))?\s*\)$/.exec( value );
			k = 255;
		}
		if ( ! m ) {
			return null;
		}
		var a = m[ 4 ] === undefined ? 1 : parseFloat( m[ 4 ] ) / ( /%$/.test( m[ 4 ] ) ? 100 : 1 );
		return [ m[ 1 ] * k, m[ 2 ] * k, m[ 3 ] * k, a ];
	}

	function litLuminance( c ) {
		var l = [ 0, 1, 2 ].map( function ( i ) {
			var v = c[ i ] / 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * l[ 0 ] + 0.7152 * l[ 1 ] + 0.0722 * l[ 2 ];
	}

	function litContrast( a, b ) {
		var x = litLuminance( a );
		var y = litLuminance( b );
		return ( Math.max( x, y ) + 0.05 ) / ( Math.min( x, y ) + 0.05 );
	}

	/**
	 * The solid colour behind an element, or null when it cannot be told (a
	 * picture, a gradient or a see-through colour on the way).
	 *
	 * @param {HTMLElement} el Element.
	 * @return {?Array<number>} Colour.
	 */
	function litBackdrop( el ) {
		for ( var a = el; a && a.nodeType === 1; a = a.parentElement ) {
			var cs = window.getComputedStyle( a );
			// Bricks hides a background picture until it is near the screen:
			// look at the element without that marker (put back at once).
			var lazy = a.classList.contains( 'bricks-lazy-hidden' );
			if ( lazy ) {
				a.classList.remove( 'bricks-lazy-hidden' );
			}
			var picture = cs.backgroundImage && cs.backgroundImage !== 'none';
			if ( lazy ) {
				a.classList.add( 'bricks-lazy-hidden' );
			}
			if ( picture ) {
				return null;
			}
			var c = litColour( cs.backgroundColor );
			if ( ! c ) {
				return null;
			}
			if ( c[ 3 ] >= 0.99 ) {
				return c;
			}
			if ( c[ 3 ] > 0.01 ) {
				return null;
			}
		}
		// Nothing painted: the browser's white canvas.
		return [ 255, 255, 255, 1 ];
	}

	/**
	 * The faintest the dimmed text may be: the lowest opacity that still
	 * meets WCAG AA against the background (4.5:1, or 3:1 for large text).
	 * Text that does not meet it even at full colour is dimmed only a little.
	 *
	 * @param {HTMLElement} el Element.
	 * @return {number} Opacity, 0–1.
	 */
	function litFloor( el ) {
		var cs = window.getComputedStyle( el );
		var text = litColour( cs.color );
		var back = litBackdrop( el );
		if ( ! text || ! back ) {
			return LIT_UNKNOWN;
		}
		var size = parseFloat( cs.fontSize ) || 16;
		var bold = ( parseInt( cs.fontWeight, 10 ) || 400 ) >= 700;
		var need = size >= 24 || ( bold && size >= 18.66 ) ? 3 : 4.5;
		if ( litContrast( text, back ) < need ) {
			return 0.85;
		}
		var lo = 0;
		var hi = 1;
		for ( var i = 0; i < 12; i++ ) {
			var o = ( lo + hi ) / 2;
			var mixed = [ 0, 1, 2 ].map( function ( j ) {
				return text[ j ] * o + back[ j ] * ( 1 - o );
			} );
			if ( litContrast( mixed, back ) >= need ) {
				hi = o;
			} else {
				lo = o;
			}
		}
		return Math.min( 1, Math.ceil( hi * 100 ) / 100 );
	}

	/**
	 * Wrap and number the units of an element (again after a resize: lines
	 * change with the width).
	 *
	 * @param {Object} item Item.
	 * @param {Object} s    Settings.
	 */
	function litIndex( item, s ) {
		var el = item.el;
		var plan = null;
		if ( UNSPACED.test( el.textContent ) ) {
			// Nothing to wrap per word: the whole text lights up as one.
			plan = { units: [ el ], index: [ 0 ], soft: 1 };
		} else {
			split( el );
			plan = litHooks.units ? litHooks.units( el, s ) : null;
			if ( ! plan ) {
				var units = ( el.qaimoWords || [] ).map( function ( outer ) {
					return outer.firstChild;
				} );
				plan = { units: units, index: null, soft: 3 };
			}
		}
		var last = 0;
		plan.units.forEach( function ( unit, i ) {
			var at = plan.index ? plan.index[ i ] : i;
			last = Math.max( last, at );
			unit.classList.add( 'qaimo-lit-u' );
			unit.style.setProperty( '--qaimo-lit-i', String( at ) );
		} );
		item.units = plan.units;
		item.span = last + plan.soft;
		el.style.setProperty( '--qaimo-lit-soft', String( plan.soft ) );
	}

	function litClose( item ) {
		if ( ! item.units ) {
			return;
		}
		item.units.forEach( function ( unit ) {
			unit.classList.remove( 'qaimo-lit-u' );
			unit.style.removeProperty( '--qaimo-lit-i' );
		} );
		[ '--qaimo-lit-p', '--qaimo-lit-dim', '--qaimo-lit-soft' ].forEach( function ( name ) {
			item.el.style.removeProperty( name );
		} );
		unsplit( item.el );
		item.units = null;
		item.p = null;
	}

	function addLit( el ) {
		var item = { el: el, units: null, span: 1, p: null, floorAt: 0, stale: false };
		litItems.push( item );
		fontsReady.then( function () {
			item.stale = true;
			requestLit();
		} );
		requestLit();
	}

	function requestLit() {
		if ( ! litTicking && litItems.length ) {
			litTicking = true;
			window.requestAnimationFrame( litFrame );
		}
	}

	function litFrame() {
		litTicking = false;
		var vh = window.innerHeight;
		var now = Date.now();
		var still = reduce.matches || root.classList.contains( 'qaimo-builder' );
		litItems.forEach( function ( item ) {
			var el = item.el;
			if ( ! el.isConnected ) {
				return;
			}
			if ( still ) {
				litClose( item );
				return;
			}
			var s = el.qaimoSettings || fromAttributes( el );
			if ( ! item.units || item.stale ) {
				item.stale = false;
				litIndex( item, s );
				item.floorAt = 0;
			}
			var box = el.getBoundingClientRect();
			// The background may change (Colour on scroll): measure the
			// contrast again now and then while the text is on screen.
			if ( now - item.floorAt > 400 && box.bottom > 0 && box.top < vh ) {
				item.floorAt = now;
				var dim = s.dim !== null ? s.dim / 100 : LIT_DIM;
				el.style.setProperty( '--qaimo-lit-dim', String( Math.max( dim, litFloor( el ) ) ) );
			}
			var p = litHooks.progress ? litHooks.progress( el, s, box, vh ) : null;
			if ( p === null || ! isFinite( p ) ) {
				// From where the page shows it first (or 85 % of the screen)
				// until its bottom reaches the middle of the screen.
				var from = Math.min( box.top + window.pageYOffset, vh * 0.85 );
				p = ( from - box.top ) / Math.max( box.height + from - vh * 0.5, vh * 0.3 );
			}
			p = Math.round( Math.max( 0, Math.min( 1, p ) ) * item.span * 100 ) / 100;
			if ( p !== item.p ) {
				item.p = p;
				el.style.setProperty( '--qaimo-lit-p', String( p ) );
			}
		} );
	}

	effects.lit = {
		setup: addLit
	};

	window.addEventListener( 'scroll', requestLit, { passive: true } );
	window.addEventListener( 'resize', function () {
		litItems.forEach( function ( item ) {
			item.stale = true;
		} );
		requestLit();
	} );
	reduce.addEventListener( 'change', requestLit );

	/* Glass background --------------------------------------------------- */

	var frostItems = [];
	var frostTicking = false;
	// progress(el, s, box, vh): an add-on's own progress (unclamped), or null.
	var frostHooks = { progress: null };

	function addFrost( el ) {
		frostItems.push( el );
		requestFrost();
	}

	function requestFrost() {
		if ( ! frostTicking && frostItems.length ) {
			frostTicking = true;
			window.requestAnimationFrame( frostFrame );
		}
	}

	/**
	 * How far the glass has come over each element: clear while the element
	 * is where the page shows it first (at the top of the page, or coming in
	 * at the bottom of the screen), fully there 40 % of a screen later.
	 */
	function frostFrame() {
		frostTicking = false;
		var vh = window.innerHeight;
		var still = reduce.matches || root.classList.contains( 'qaimo-builder' );
		frostItems.forEach( function ( el ) {
			if ( ! el.isConnected ) {
				return;
			}
			if ( still ) {
				el.style.removeProperty( '--qaimo-frost-k' );
				return;
			}
			var box = el.getBoundingClientRect();
			var s = el.qaimoSettings || fromAttributes( el );
			var p = frostHooks.progress ? frostHooks.progress( el, s, box, vh ) : null;
			if ( p === null || ! isFinite( p ) ) {
				var from = Math.min( box.top + window.pageYOffset, vh * 0.85 );
				p = ( from - box.top ) / ( vh * 0.4 );
			}
			el.style.setProperty( '--qaimo-frost-k', String( Math.round( Math.max( 0, Math.min( 1, p ) ) * 1000 ) / 1000 ) );
		} );
	}

	effects.frost = {
		setup: addFrost
	};

	window.addEventListener( 'scroll', requestFrost, { passive: true } );
	window.addEventListener( 'resize', requestFrost );
	reduce.addEventListener( 'change', requestFrost );

	effects.reveal = {};

	effects.lines = {
		start: function ( el, s ) {
			if ( reduce.matches ) {
				show( el, true );
			} else {
				showLines( el, s );
			}
		},
		play: function ( el, s ) {
			previewLines( el, s );
		}
	};

	effects.stagger = {
		prepare: stagger,
		start: function ( el, s ) {
			stagger( el, s );
			show( el, true );
		}
	};

	effects.expand = {
		setup: addExpand,
		play: playExpand
	};

	effects.pointer = {
		setup: addPointer
	};

	window.addEventListener( 'pointermove', pointerMove, { passive: true } );
	document.addEventListener( 'pointerleave', pointerAway );
	document.documentElement.addEventListener( 'mouseleave', pointerAway );
	window.addEventListener( 'blur', pointerAway );
	window.addEventListener( 'scroll', requestPointer, { passive: true } );
	window.addEventListener( 'resize', requestPointer );
	mouse.addEventListener( 'change', requestPointer );
	reduce.addEventListener( 'change', requestPointer );

	window.addEventListener( 'scroll', requestExpand, { passive: true } );
	window.addEventListener( 'resize', requestExpand );
	wide.addEventListener( 'change', requestExpand );
	reduce.addEventListener( 'change', requestExpand );

	/* Observers, one per (offset, repeat) pair. ------------------------- */

	var observers = {};

	/**
	 * The observer for an (offset, repeat) pair. Each observed node carries
	 * the elements it starts, per observer (today always itself).
	 *
	 * @param {Object} s Settings.
	 * @return {IntersectionObserver} Observer.
	 */
	function observerFor( s ) {
		var offset = s.offset !== null ? s.offset : token( '--qaimo-offset', 12 );
		var key = offset + ( s.repeat ? 'r' : 'o' );

		if ( ! observers[ key ] ) {
			observers[ key ] = new window.IntersectionObserver(
				function ( entries, observer ) {
					entries.forEach( function ( entry ) {
						var targets = ( entry.target.qaimoTargets && entry.target.qaimoTargets[ key ] ) || [];
						if ( entry.isIntersecting ) {
							targets.forEach( start );
							if ( ! s.repeat ) {
								observer.unobserve( entry.target );
							}
						} else if ( s.repeat ) {
							// Out of view (either way): ready to play again.
							targets.forEach( hide );
						}
					} );
				},
				{ rootMargin: '0px 0px -' + offset + '% 0px', threshold: 0.01 }
			);
			observers[ key ].qaimoKey = key;
		}

		return observers[ key ];
	}

	/**
	 * Watch `node` and start `el` when it enters.
	 *
	 * @param {HTMLElement} el   Element to start.
	 * @param {Object}      s    Its settings.
	 * @param {Element}     node Node to watch.
	 */
	function watch( el, s, node ) {
		var observer = observerFor( s );
		var key = observer.qaimoKey;
		node.qaimoTargets = node.qaimoTargets || {};
		( node.qaimoTargets[ key ] = node.qaimoTargets[ key ] || [] ).push( el );
		observer.observe( node );
	}

	/* Setup -------------------------------------------------------------- */

	/**
	 * Play an element's entrance with its own settings.
	 *
	 * @param {HTMLElement} el Element.
	 */
	function start( el ) {
		var s = el.qaimoSettings || fromAttributes( el );
		var def = effects[ s.effect ];
		el.qaimoStarted = true;
		if ( def && def.start ) {
			def.start( el, s );
		} else {
			show( el, true );
		}
	}

	function setup( el ) {
		if ( el.qaimoReady ) {
			return;
		}

		var s = fromAttributes( el );
		var def = effects[ s.effect ];
		// An effect nobody has registered (yet) is left alone; registering it
		// later sets the element up (see register()).
		if ( ! def ) {
			return;
		}
		el.qaimoReady = true;
		el.qaimoSettings = s;

		if ( def.setup ) {
			def.setup( el, s );
			return;
		}
		applyVars( el, s );

		if ( reduce.matches || ( s.mobileOff && phone.matches ) ) {
			show( el, false );
			return;
		}

		if ( s.trigger === 'load' ) {
			window.requestAnimationFrame( function () {
				window.requestAnimationFrame( function () {
					start( el );
				} );
			} );
			return;
		}

		watch( el, s, el );
	}

	function scan( node ) {
		if ( node.nodeType !== 1 || node.classList.contains( 'qaimo-w' ) ) {
			return;
		}
		if ( node.hasAttribute( 'data-qaimo-effect' ) ) {
			setup( node );
		}
		node.querySelectorAll( '[data-qaimo-effect]' ).forEach( setup );
	}

	/**
	 * Set up elements an add-on made known, and recompute the settings of the
	 * ones that have not started yet (a setting filter may have been added).
	 *
	 * @param {Element=} node Where to look; the whole document by default.
	 */
	function refresh( node ) {
		( node || document ).querySelectorAll( '[data-qaimo-effect]' ).forEach( function ( el ) {
			if ( ! el.qaimoReady ) {
				setup( el );
				return;
			}
			if ( el.qaimoStarted ) {
				return;
			}
			var s = fromAttributes( el );
			var def = effects[ s.effect ];
			el.qaimoSettings = s;
			if ( def && ! def.setup ) {
				applyVars( el, s );
			}
		} );
	}

	/**
	 * Register an effect.
	 *
	 * @param {string} name Effect slug (the data-qaimo-effect value).
	 * @param {Object} def  setup(el, s) replaces the default entrance handling;
	 *                      start(el, s) runs the entrance; prepare(el, s) readies
	 *                      children before a replay; replay(el, s, done) runs a
	 *                      builder replay inside the standard clean-up; play(el, s)
	 *                      replaces the whole builder replay.
	 */
	function register( name, def ) {
		effects[ name ] = def;
		if ( started ) {
			refresh();
		}
	}

	/**
	 * Add a function that adjusts every element's settings: fn(settings, el).
	 *
	 * @param {Function} fn Filter.
	 */
	function filter( fn ) {
		settingFilters.push( fn );
		if ( started ) {
			refresh();
		}
	}

	/**
	 * Replay an element from its start state (builder Play button).
	 *
	 * @param {HTMLElement} el       Element in this document.
	 * @param {Object=}     settings Normalised settings; defaults to the element's attributes.
	 */
	function play( el, settings ) {
		if ( ! el || el.nodeType !== 1 ) {
			return;
		}
		var s = settings || fromAttributes( el );
		var def = effects[ s.effect ];
		if ( ! def || el.qaimoPlaying ) {
			return;
		}
		// A scroll-driven effect may still show itself in the builder.
		if ( def.play ) {
			def.play( el, s );
			return;
		}
		if ( def.setup ) {
			return;
		}
		el.qaimoPlaying = true;

		// Everything a replay touches is put back exactly afterwards: in the
		// builder the element belongs to Bricks (Vue), on the front end it
		// keeps the state it had.
		var nodes = [ el ].concat( def.prepare ? Array.prototype.slice.call( el.children ) : [] );
		var styles = nodes.map( function ( n ) {
			return n.getAttribute( 'style' );
		} );
		var previous = el.getAttribute( 'data-qaimo-effect' );
		var wasIn = el.classList.contains( 'qaimo-in' );
		var finish = function () {
			nodes.forEach( function ( n, k ) {
				if ( styles[ k ] === null ) {
					n.removeAttribute( 'style' );
				} else {
					n.setAttribute( 'style', styles[ k ] );
				}
			} );
			el.removeAttribute( 'data-qaimo-preview' );
			el.classList.remove( 'qaimo-animating', 'qaimo-clipping' );
			el.classList.toggle( 'qaimo-in', wasIn );
			if ( previous === null ) {
				el.removeAttribute( 'data-qaimo-effect' );
			} else {
				el.setAttribute( 'data-qaimo-effect', previous );
			}
			el.qaimoPlaying = false;
		};

		if ( def.replay ) {
			el.classList.remove( 'qaimo-in' );
			def.replay( el, s, finish );
			return;
		}

		// The canvas copy of a Vue-rendered element may carry stale (or no)
		// attributes while editing, so set the effect for the preview only.
		el.setAttribute( 'data-qaimo-effect', s.effect );
		applyVars( el, s );
		if ( def.prepare ) {
			def.prepare( el, s );
		}
		el.setAttribute( 'data-qaimo-preview', '' );
		hide( el );
		// Commit the start state before animating.
		void el.offsetWidth;
		show( el, true, finish, true );
	}

	/* Glass ------------------------------------------------------------- */

	var glassScrollers = [];
	var glassTicking = false;
	var glassObserver = null;

	function glassScroll() {
		glassTicking = false;
		var y = window.scrollY || window.pageYOffset || 0;
		glassScrollers.forEach( function ( el ) {
			var at = num( el.getAttribute( 'data-qaimo-glass-at' ) );
			el.classList.toggle( 'qaimo-glass-on', y > ( at !== null ? at : token( '--qaimo-glass-at', 80 ) ) );
		} );
	}

	function glassCondense( el ) {
		el.classList.add( 'qaimo-glass-animating', 'qaimo-glass-in' );
		window.setTimeout( function () {
			el.classList.remove( 'qaimo-glass-animating' );
		}, 1600 );
	}

	/**
	 * Wire the glass behaviours in a subtree: "condenses when it scrolls into
	 * view" and "once the page is scrolled". The surface itself is plain CSS.
	 *
	 * @param {Element} node Root to scan.
	 */
	function glassScan( node ) {
		if ( node.nodeType !== 1 ) {
			return;
		}
		var found = Array.prototype.slice.call( node.querySelectorAll( '[data-qaimo-glass-show]' ) );
		if ( node.hasAttribute( 'data-qaimo-glass-show' ) ) {
			found.unshift( node );
		}
		found.forEach( function ( el ) {
			if ( el.qaimoGlass ) {
				return;
			}
			el.qaimoGlass = true;
			if ( el.getAttribute( 'data-qaimo-glass-show' ) === 'scroll' ) {
				glassScrollers.push( el );
				glassScroll();
				return;
			}
			if ( reduce.matches || ! glassObserver ) {
				el.classList.add( 'qaimo-glass-in' );
				return;
			}
			glassObserver.observe( el );
		} );
	}

	function glassStart( node ) {
		if ( 'IntersectionObserver' in window ) {
			glassObserver = new window.IntersectionObserver( function ( entries ) {
				entries.forEach( function ( e ) {
					if ( e.isIntersecting ) {
						glassObserver.unobserve( e.target );
						glassCondense( e.target );
					}
				} );
			}, { rootMargin: '0px 0px -12% 0px', threshold: 0.2 } );
		}
		window.addEventListener( 'scroll', function () {
			if ( ! glassTicking && glassScrollers.length ) {
				glassTicking = true;
				window.requestAnimationFrame( glassScroll );
			}
		}, { passive: true } );
		glassScan( node );
	}

	/* Colour on scroll -------------------------------------------------- */

	var shiftItems = [];
	var shiftTicking = false;
	var shiftLast = {};
	var shiftHold = false;
	var shiftBase = null;
	var shiftHooks = {
		readers: [],
		/**
		 * Add a reader fn(el, record): it adds colours to record.vars (mixed
		 * between sections), values to record.plain (taken from the nearer
		 * section) or html classes to record.classes. Existing sections are
		 * read again.
		 *
		 * @param {Function} fn Reader.
		 */
		reader: function ( fn ) {
			shiftHooks.readers.push( fn );
			shiftItems.forEach( shiftRead );
			shiftFrame();
		}
	};

	/**
	 * Read a section's own colours (Bricks wrote them) into its record.
	 *
	 * @param {Object} rec Record.
	 */
	function shiftRead( rec ) {
		var el = rec.el;
		el.classList.remove( 'qaimo-shift-on' );
		var cs = window.getComputedStyle( el );
		rec.timing = el.getAttribute( 'data-qaimo-shift' ) === 'scroll' ? 'scroll' : 'time';
		var bg = cs.getPropertyValue( '--qaimo-shift-bg' ).trim();
		var text = cs.getPropertyValue( '--qaimo-shift-text' ).trim();
		bg = bg || cs.backgroundColor;
		rec.vars = {
			'--qaimo-page-bg': bg,
			'--qaimo-page-bg2': bg,
			'--qaimo-page-text': text || cs.color
		};
		rec.plain = {};
		rec.classes = [];
		var heading = cs.getPropertyValue( '--qaimo-shift-heading' ).trim();
		if ( heading ) {
			rec.vars[ '--qaimo-page-heading' ] = heading;
			rec.classes.push( 'qaimo-shift-headings' );
		}
		shiftHooks.readers.forEach( function ( fn ) {
			fn( el, rec, cs );
		} );
		el.classList.add( 'qaimo-shift-on' );
	}

	function shiftSet( name, value ) {
		if ( shiftLast[ name ] !== value ) {
			shiftLast[ name ] = value;
			root.style.setProperty( name, value );
		}
	}

	/**
	 * The page's own colours (read before the page colour is taken over):
	 * what the page shows wherever no ticked section is at the middle.
	 *
	 * @return {Object} Record.
	 */
	function shiftPage() {
		var body = window.getComputedStyle( document.body || root );
		var bg = body.backgroundColor;
		if ( /^(transparent|rgba\(0, 0, 0, 0\))$/.test( bg ) ) {
			bg = window.getComputedStyle( root ).backgroundColor;
		}
		if ( /^(transparent|rgba\(0, 0, 0, 0\))$/.test( bg ) ) {
			bg = 'rgb(255, 255, 255)';
		}
		return {
			page: true,
			timing: 'time',
			vars: { '--qaimo-page-bg': bg, '--qaimo-page-bg2': bg, '--qaimo-page-text': body.color },
			plain: {},
			classes: []
		};
	}

	/**
	 * The colour set on the untouched section at a screen position (read
	 * before the page colour went over it), as a page record; the page's own
	 * colour where it has none.
	 *
	 * @param {number} y Screen position.
	 * @return {Object} Record.
	 */
	function shiftAround( y ) {
		var parent = shiftItems.length ? shiftItems[ 0 ].el.parentElement : null;
		var kids = parent ? parent.children : [];
		for ( var i = 0; i < kids.length; i++ ) {
			var kid = kids[ i ];
			var box = kid.getBoundingClientRect();
			if ( kid.qaimoShift || box.top > y || box.bottom <= y ) {
				continue;
			}
			var bg = kid.qaimoOwnBg;
			if ( ! bg || /^transparent$|, 0\)$/.test( bg ) ) {
				return shiftBase;
			}
			if ( ! kid.qaimoShiftBase ) {
				var vars = {};
				Object.keys( shiftBase.vars ).forEach( function ( name ) {
					vars[ name ] = shiftBase.vars[ name ];
				} );
				vars[ '--qaimo-page-bg' ] = bg;
				vars[ '--qaimo-page-bg2' ] = bg;
				kid.qaimoShiftBase = { page: true, timing: 'time', vars: vars, plain: {}, classes: [] };
			}
			return kid.qaimoShiftBase;
		}
		return shiftBase;
	}

	/**
	 * A record's colour for a variable; a colour only add-on sections set
	 * falls back to the text colour.
	 *
	 * @param {Object} rec  Record.
	 * @param {string} name Variable.
	 * @return {string} Colour.
	 */
	function shiftColour( rec, name ) {
		return rec.vars[ name ] || rec.vars[ '--qaimo-page-text' ];
	}

	/**
	 * Paint the page colour: the ticked section at the middle of the screen,
	 * or the page's own colour where none is. While the next one comes in
	 * (or a "follows the scroll" section leaves) the two are mixed.
	 */
	function shiftFrame() {
		shiftTicking = false;
		if ( ! shiftBase ) {
			return;
		}
		var vh = window.innerHeight || root.clientHeight;
		var mid = vh * 0.5;
		var list = shiftItems.filter( function ( rec ) {
			var box = rec.el.getBoundingClientRect();
			rec.top = box.top;
			rec.bottom = box.bottom;
			return box.width > 0 || box.height > 0;
		} );
		var cur = shiftBase;
		var at = -1;
		var passed = false;
		list.forEach( function ( rec, i ) {
			if ( rec.top <= mid && rec.bottom > mid ) {
				cur = rec;
				at = i;
			} else if ( rec.bottom <= mid && rec.bottom > 0 ) {
				passed = true;
			}
		} );
		if ( at === -1 && passed ) {
			// A ticked section has left the middle but is still on screen:
			// the whole screen takes the colour set on the section now at
			// the middle, until the ticked one is gone.
			cur = shiftAround( mid );
		}
		var edge = null;
		var next = null;
		var mover = null;
		if ( at !== -1 ) {
			// What follows the section: the next ticked one right below it,
			// or the page's own colour.
			edge = cur.bottom;
			next = list[ at + 1 ] && list[ at + 1 ].top <= edge + 2 ? list[ at + 1 ] : shiftAround( Math.min( edge + 2, vh - 1 ) );
			mover = next.page ? cur : next;
		} else {
			list.some( function ( rec ) {
				if ( rec.top > mid ) {
					edge = rec.top;
					next = mover = rec;
					return true;
				}
				return false;
			} );
		}
		var t = 0;
		if ( next && mover.timing === 'scroll' && ! reduce.matches && edge < vh ) {
			t = Math.max( 0, Math.min( 1, ( vh - edge ) / ( vh - mid ) ) );
		} else {
			next = null;
		}
		root.classList.toggle( 'qaimo-shift-scrub', !! next || shiftHold );
		shiftFlood( ! cur.page || passed || ( !! next && ! next.page && t > 0 ) );
		var names = Object.keys( cur.vars );
		if ( next ) {
			Object.keys( next.vars ).forEach( function ( name ) {
				if ( names.indexOf( name ) === -1 ) {
					names.push( name );
				}
			} );
		}
		names.forEach( function ( name ) {
			var a = shiftColour( cur, name );
			var b = next ? shiftColour( next, name ) : a;
			shiftSet( name, b !== a ? 'color-mix(in srgb, ' + a + ', ' + b + ' ' + ( Math.round( t * 1000 ) / 10 ) + '%)' : a );
		} );
		var near = next && t >= 0.5 ? next : cur;
		Object.keys( near.plain ).forEach( function ( name ) {
			shiftSet( name, near.plain[ name ] );
		} );
		list.forEach( function ( rec ) {
			rec.classes.forEach( function ( c ) {
				root.classList.toggle( c, near.classes.indexOf( c ) !== -1 );
			} );
		} );
	}

	/**
	 * While a ticked section's colour is on, the untouched sections around
	 * it fade clear too, so the whole screen takes the colour.
	 *
	 * @param {boolean} on A ticked section's colour is on.
	 */
	function shiftFlood( on ) {
		root.classList.toggle( 'qaimo-shift-flood', on );
	}

	function shiftQueue() {
		if ( ! shiftTicking && shiftItems.length ) {
			shiftTicking = true;
			window.requestAnimationFrame( shiftFrame );
		}
	}

	/**
	 * Take over the page colour from the sections in a subtree that have
	 * "Page colour on scroll" ticked.
	 *
	 * @param {Element} node Root to scan.
	 */
	function shiftScan( node ) {
		if ( node.nodeType !== 1 ) {
			return;
		}
		var found = Array.prototype.slice.call( node.querySelectorAll( '[data-qaimo-shift]' ) );
		if ( node.hasAttribute( 'data-qaimo-shift' ) ) {
			found.unshift( node );
		}
		var first = ! shiftBase && found.length > 0;
		if ( first ) {
			shiftBase = shiftPage();
			// The builder-only colour rules stop here, so the sections are
			// read with their own backgrounds.
			root.classList.add( 'qaimo-shift-active' );
		}
		found.forEach( function ( el ) {
			if ( el.qaimoShift ) {
				return;
			}
			var rec = { el: el };
			el.qaimoShift = rec;
			shiftRead( rec );
			shiftItems.push( rec );
		} );
		if ( ! found.length ) {
			return;
		}
		shiftItems.forEach( function ( rec ) {
			Array.prototype.forEach.call( rec.el.parentElement ? rec.el.parentElement.children : [], function ( kid ) {
				if ( ! kid.qaimoShift && ! kid.qaimoOwnBg ) {
					kid.qaimoOwnBg = window.getComputedStyle( kid ).backgroundColor;
					kid.classList.add( 'qaimo-shift-side' );
				}
			} );
		} );
		shiftItems.sort( function ( x, y ) {
			return x.el.compareDocumentPosition( y.el ) & 4 ? -1 : 1; // eslint-disable-line no-bitwise
		} );
		if ( first ) {
			// The first colour arrives without a fade.
			shiftHold = true;
			window.requestAnimationFrame( function () {
				window.requestAnimationFrame( function () {
					shiftHold = false;
					shiftFrame();
				} );
			} );
		}
		shiftFrame();
	}

	function shiftStart( node ) {
		window.addEventListener( 'scroll', shiftQueue, { passive: true } );
		window.addEventListener( 'resize', shiftQueue );
		shiftScan( node );
	}

	window.qaimo = {
		play: play,
		normalise: fromAttributes,
		register: register,
		filter: filter,
		api: {
			reduce: reduce,
			STEP_CAP: STEP_CAP,
			token: token,
			num: num,
			show: show,
			modes: modes,
			wide: wide,
			expand: expandHooks,
			pointer: pointerHooks,
			frost: frostHooks,
			lit: litHooks,
			shift: shiftHooks
		}
	};

	// The marker was removed (failsafe) or never set (builder canvas, delayed
	// by an optimiser): content is visible, so never hide it now.
	if ( ! root.classList.contains( 'qaimo-js' ) ) {
		return;
	}

	glassStart( document.body || root );
	shiftStart( document.body || root );

	if ( ! ( 'IntersectionObserver' in window ) ) {
		document.querySelectorAll( '[data-qaimo-effect]' ).forEach( function ( el ) {
			el.classList.add( 'qaimo-in' );
		} );
		root.classList.add( 'qaimo-ready' );
		return;
	}

	scan( document.body || root );
	started = true;

	// Query loop "load more", AJAX filters, popups added later.
	if ( 'MutationObserver' in window ) {
		new window.MutationObserver( function ( mutations ) {
			mutations.forEach( function ( m ) {
				m.addedNodes.forEach( function ( n ) {
					scan( n );
					glassScan( n );
					shiftScan( n );
				} );
			} );
		} ).observe( document.body || root, { childList: true, subtree: true } );
	}

	root.classList.add( 'qaimo-ready' );
}() );
