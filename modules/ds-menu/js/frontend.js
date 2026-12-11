/* LeagueApps Menu — hamburger overlay + smooth mobile submenu accordion */
(function () {
	// The direct child .ds-submenu / .ds-mega panel of a menu item (if any).
	function panelOf( li ) {
		for ( var i = 0; i < li.children.length; i++ ) {
			var c = li.children[ i ];
			if ( c.classList && ( c.classList.contains( 'ds-submenu' ) || c.classList.contains( 'ds-mega' ) ) ) { return c; }
		}
		return null;
	}

	// Animate an accordion panel open/closed by transitioning height (0 <-> content).
	function slide( el, open ) {
		if ( ! el ) { return; }
		if ( open ) {
			el.style.height = 'auto';
			var h = el.scrollHeight;
			el.style.height = '0px';
			void el.offsetHeight; // force reflow so the transition runs
			el.style.height = h + 'px';
			var done = function () { el.style.height = 'auto'; el.removeEventListener( 'transitionend', done ); };
			el.addEventListener( 'transitionend', done );
		} else {
			el.style.height = el.scrollHeight + 'px';
			void el.offsetHeight;
			el.style.height = '0px';
		}
	}

	function toggleItem( li, open ) {
		var willOpen = ( 'boolean' === typeof open ) ? open : ! li.classList.contains( 'ds-open' );
		li.classList.toggle( 'ds-open', willOpen );
		var t = li.querySelector( ':scope > .ds-sub-toggle' );
		if ( t ) { t.setAttribute( 'aria-expanded', willOpen ? 'true' : 'false' ); }
		slide( panelOf( li ), willOpen );
	}

	// True when the link only moves to a section of the page already open
	// (/avc-north/#facility while on /avc-north/). The browser treats that as a
	// hash change, not a page load, so nothing else would close the overlay.
	// Compared exactly as the browser does: any other path or query string loads
	// a new page, which closes the overlay by itself.
	function isSamePageSection( a ) {
		if ( a.hash.length < 2 ) { return false; }
		var here = window.location.href;
		var hashAt = here.indexOf( '#' );
		if ( -1 !== hashAt ) { here = here.slice( 0, hashAt ); }
		return a.href.slice( 0, a.href.length - a.hash.length ) === here;
	}

	/* ---------------- Drill-down drawer (Mobile Menu Style = drill) ----------------
	   Panels are built at open time from the RENDERED WP-menu markup, so the drawer
	   always mirrors Appearance → Menus (nothing duplicated server-side). One level
	   per panel; drilling slides the next level in from the right; back walks out;
	   parents with a real URL can get an optional "Overview" link row. */
	var CHEV_R = '<svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="9 6 15 12 9 18"/></svg>';
	var CHEV_L = '<svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="15 6 9 12 15 18"/></svg>';
	var drillCount = 0;

	// Data tree from the rendered menu. Mega panels flatten into drill levels:
	// each mega column heading becomes a drillable row over its column links.
	function drillTree( wrap ) {
		function walkList( ul ) {
			var out = [];
			if ( ! ul ) { return out; }
			for ( var i = 0; i < ul.children.length; i++ ) {
				var li = ul.children[ i ];
				if ( ! li.classList || ! li.classList.contains( 'ds-menu-item' ) ) { continue; }
				var a = li.querySelector( ':scope > a' );
				if ( ! a ) { continue; }
				var labelEl = a.querySelector( 'span' );
				var node = {
					label: ( labelEl ? labelEl.textContent : a.textContent ).trim(),
					url: a.getAttribute( 'href' ) || '',
					target: a.getAttribute( 'target' ) || '',
					isButton: li.classList.contains( 'is-button' ),
					children: []
				};
				var mega = null;
				for ( var j = 0; j < li.children.length; j++ ) {
					if ( li.children[ j ].classList && li.children[ j ].classList.contains( 'ds-mega' ) ) { mega = li.children[ j ]; break; }
				}
				if ( mega ) {
					mega.querySelectorAll( '.ds-mega-col' ).forEach( function ( col ) {
						var head  = col.querySelector( '.ds-mega-head a' ) || col.querySelector( '.ds-mega-head' );
						var colNode = {
							label: head ? head.textContent.trim() : '',
							url: ( head && head.getAttribute ) ? ( head.getAttribute( 'href' ) || '' ) : '',
							target: '', isButton: false,
							children: walkList( col.querySelector( '.ds-submenu' ) )
						};
						if ( colNode.label ) { node.children.push( colNode ); }
					} );
				} else {
					var sub = null;
					for ( var k = 0; k < li.children.length; k++ ) {
						if ( li.children[ k ].classList && li.children[ k ].classList.contains( 'ds-submenu' ) ) { sub = li.children[ k ]; break; }
					}
					node.children = walkList( sub );
				}
				out.push( node );
			}
			return out;
		}
		return walkList( wrap.querySelector( '.ds-menu' ) );
	}

	function makeDrill( wrap ) {
		var drawer = document.createElement( 'div' );
		drawer.className = 'ds-drill';
		drawer.id = 'ds-drill-' + ( ++drillCount );
		drawer.setAttribute( 'aria-hidden', 'true' );
		drawer.setAttribute( 'inert', '' );
		wrap.appendChild( drawer );
		var panelsEl = document.createElement( 'div' );
		panelsEl.className = 'ds-drill-panels';
		drawer.appendChild( panelsEl );
		var stack = [];
		var panelCount = 0;
		var toggle = wrap.querySelector( '.ds-menu-toggle' );
		if ( toggle ) {
			toggle.setAttribute( 'aria-controls', drawer.id );
		}

		function normalizedUrl( value ) {
			if ( ! value || '#' === value ) { return ''; }
			try {
				var parsed = new URL( value, window.location.href );
				return parsed.origin + parsed.pathname.replace( /\/+$/, '' );
			} catch ( error ) {
				return value;
			}
		}

		function isDuplicateOverview( child, parent ) {
			return 'hide' === wrap.dataset.drillOverview
				&& 'overview' === child.label.trim().toLowerCase()
				&& normalizedUrl( child.url ) === normalizedUrl( parent.url );
		}

		// Persistent brand bar above the panels (site/partner logo from data attrs).
		var brand = null;
		if ( wrap.dataset.drillLogo ) {
			brand = document.createElement( 'div' );
			brand.className = 'ds-drill-brand ds-drill-brand--' + ( 'left' === wrap.dataset.drillLogoAlign ? 'left' : 'right' );
			var bimg = document.createElement( 'img' );
			bimg.src = wrap.dataset.drillLogo;
			bimg.alt = '';
			brand.appendChild( bimg );
			drawer.appendChild( brand );
		}

		function row( node, isRoot ) {
			var hasKids = node.children.length > 0;
			var el = document.createElement( hasKids ? 'button' : 'a' );
			el.className = 'ds-drill-row' + ( node.isButton ? ' ds-drill-cta' : '' );
			if ( hasKids ) { el.type = 'button'; } else {
				el.href = node.url || '#';
				if ( node.target ) { el.target = node.target; el.rel = 'noopener'; }
			}
			var label = document.createElement( 'span' );
			label.className = 'ds-drill-label';
			label.textContent = node.label;
			el.appendChild( label );
			if ( hasKids ) {
				el.setAttribute( 'aria-haspopup', 'true' );
				var chev = document.createElement( 'span' );
				chev.className = 'ds-drill-chev';
				chev.setAttribute( 'aria-hidden', 'true' );
				chev.innerHTML = CHEV_R;
				el.appendChild( chev );
				el.addEventListener( 'click', function () { push( node, el, true ); } );
			}
			return el;
		}

		function buildPanel( node ) {
			var p = document.createElement( 'div' );
			p.className = 'ds-drill-panel' + ( node.root ? ' is-root' : '' );
			p.tabIndex = -1;
			p.setAttribute( 'role', 'group' );
			p.setAttribute( 'aria-hidden', 'false' );
			p.dataset.panelLabel = node.root ? 'Main menu' : node.label;
			if ( node.root ) {
				p.setAttribute( 'aria-label', 'Main menu' );
			}
			if ( ! node.root ) {
				var back = document.createElement( 'button' );
				back.type = 'button';
				back.className = 'ds-drill-back';
				back.innerHTML = CHEV_L;
				var destination = stack.length ? stack[ stack.length - 1 ].dataset.panelLabel : 'Main menu';
				back.setAttribute( 'aria-label', 'Back to ' + destination );
				var copy = document.createElement( 'span' );
				copy.className = 'ds-drill-back-copy';
				var cue = document.createElement( 'span' );
				cue.className = 'ds-drill-back-cue';
				cue.textContent = 'Back';
				var title = document.createElement( 'span' );
				title.className = 'ds-drill-title';
				title.id = drawer.id + '-title-' + ( ++panelCount );
				title.textContent = node.label;
				copy.appendChild( cue );
				copy.appendChild( title );
				back.appendChild( copy );
				back.addEventListener( 'click', pop );
				p.appendChild( back );
				p.setAttribute( 'aria-labelledby', title.id );
				if ( 'hide' !== wrap.dataset.drillOverview && node.url && '#' !== node.url ) {
					var ov = document.createElement( 'a' );
					ov.className = 'ds-drill-overview';
					ov.href = node.url;
					var os = document.createElement( 'span' );
					os.textContent = 'Overview';
					var oh = document.createElement( 'small' );
					oh.textContent = node.label;
					ov.appendChild( os );
					ov.appendChild( oh );
					p.appendChild( ov );
				}
			}
			node.children.forEach( function ( c ) {
				if ( ! isDuplicateOverview( c, node ) ) {
					p.appendChild( row( c, !! node.root ) );
				}
			} );
			return p;
		}

		function push( node, trigger, moveFocus ) {
			var prev = stack[ stack.length - 1 ];
			if ( prev ) {
				prev.style.transform = 'translateX(-100%)';
				prev.setAttribute( 'aria-hidden', 'true' );
				prev.setAttribute( 'inert', '' );
			}
			var p = buildPanel( node );
			p.dsTrigger = trigger || null;
			panelsEl.appendChild( p );
			stack.push( p );
			requestAnimationFrame( function () {
				p.style.transform = 'translateX(0)';
				if ( moveFocus ) {
					var focusTarget = p.querySelector( '.ds-drill-back' ) || p;
					focusTarget.focus( { preventScroll: true } );
				}
			} );
		}

		function pop() {
			if ( stack.length < 2 ) { return; }
			var top = stack.pop();
			var trigger = top.dsTrigger;
			top.style.transform = 'translateX(100%)';
			top.setAttribute( 'aria-hidden', 'true' );
			top.setAttribute( 'inert', '' );
			setTimeout( function () { top.remove(); }, 320 );
			var current = stack[ stack.length - 1 ];
			current.removeAttribute( 'inert' );
			current.setAttribute( 'aria-hidden', 'false' );
			current.style.transform = 'translateX(0)';
			if ( trigger ) {
				requestAnimationFrame( function () { trigger.focus( { preventScroll: true } ); } );
			}
		}

		return {
			openRoot: function () {
				panelsEl.innerHTML = '';
				stack = [];
				push( { root: true, label: '', url: '', isButton: false, children: drillTree( wrap ) }, toggle, false );
			},
			clear: function () { panelsEl.innerHTML = ''; stack = []; },
			setOpen: function ( state ) {
				drawer.setAttribute( 'aria-hidden', state ? 'false' : 'true' );
				if ( state ) { drawer.removeAttribute( 'inert' ); } else { drawer.setAttribute( 'inert', '' ); }
			},
			activePanel: function () { return stack[ stack.length - 1 ] || null; },
			brand: brand,
			el: drawer
		};
	}

	function init( wrap ) {
		if ( wrap.dsMenuInit ) { return; }
		wrap.dsMenuInit = true;

		var toggle  = wrap.querySelector( '.ds-menu-toggle' );
		var close   = wrap.querySelector( '.ds-menu-close' );
		var isDrill = wrap.classList.contains( 'ds-menu-wrap--drill' );
		var drill   = null;
		var drillClearTimer = null;
		var originalRole = wrap.getAttribute( 'role' );
		var originalAriaModal = wrap.getAttribute( 'aria-modal' );
		var originalAriaLabel = wrap.getAttribute( 'aria-label' );
		var toggleLabel = toggle ? toggle.querySelector( '.ds-menu-toggle-label' ) : null;
		var toggleLabelText = toggleLabel ? toggleLabel.textContent : '';
		var toggleAriaLabel = toggle ? toggle.getAttribute( 'aria-label' ) : null;

		function restoreAttribute( name, value ) {
			if ( null === value ) { wrap.removeAttribute( name ); } else { wrap.setAttribute( name, value ); }
		}

		function open( state ) {
			var wasOpen = wrap.classList.contains( 'ds-menu-open' );
			wrap.classList.toggle( 'ds-menu-open', state );
			if ( toggle ) {
				toggle.setAttribute( 'aria-expanded', state ? 'true' : 'false' );
				toggle.setAttribute( 'aria-label', state ? 'Close menu' : ( toggleAriaLabel || 'Toggle menu' ) );
			}
			if ( toggleLabel ) { toggleLabel.textContent = state ? 'Close' : toggleLabelText; }
			document.body.classList.toggle( 'ds-menu-locked', state );
			if ( isDrill ) {
				if ( state ) {
					if ( drillClearTimer ) {
						clearTimeout( drillClearTimer );
						drillClearTimer = null;
					}
					if ( ! drill ) { drill = makeDrill( wrap ); }
					drill.setOpen( true );
					wrap.setAttribute( 'role', 'dialog' );
					wrap.setAttribute( 'aria-modal', 'true' );
					wrap.setAttribute( 'aria-label', 'Site menu' );
					drill.openRoot();
					// Right-aligned brand clears the pinned X + label, whose width
					// varies with the Hamburger Label — measure, don't guess.
					if ( drill.brand && toggle && -1 !== drill.brand.className.indexOf( 'ds-drill-brand--right' ) ) {
						requestAnimationFrame( function () {
							var t = toggle.getBoundingClientRect();
							// Measure to the DRAWER's right edge, not the viewport's. They are
							// the same for the full-screen drawer, but an off-canvas sidebar is
							// only as wide as its panel — using innerWidth there padded the
							// drawer logo clean out of view.
							var dr = drill.el ? drill.el.getBoundingClientRect().right : window.innerWidth;
							drill.brand.style.paddingRight = Math.max( 76, Math.round( dr - t.left + 14 ) ) + 'px';
						} );
					}
				} else if ( drill ) {
					drill.setOpen( false );
					drillClearTimer = setTimeout( function () {
						drill.clear();
						drillClearTimer = null;
					}, 280 ); // after the fade-out
				}
				if ( ! state ) {
					restoreAttribute( 'role', originalRole );
					restoreAttribute( 'aria-modal', originalAriaModal );
					restoreAttribute( 'aria-label', originalAriaLabel );
					if ( wasOpen && toggle ) {
						requestAnimationFrame( function () { toggle.focus( { preventScroll: true } ); } );
					}
				}
				return;
			}
			if ( ! state ) {
				// Reset every expanded accordion + clear inline heights so it reopens clean.
				wrap.querySelectorAll( '.ds-menu-item.ds-open' ).forEach( function ( li ) {
					li.classList.remove( 'ds-open' );
					var t = li.querySelector( ':scope > .ds-sub-toggle' );
					if ( t ) { t.setAttribute( 'aria-expanded', 'false' ); }
				} );
				wrap.querySelectorAll( '.ds-submenu, .ds-mega' ).forEach( function ( p ) { p.style.height = ''; } );
			}
		}

		if ( toggle ) { toggle.addEventListener( 'click', function () { open( ! wrap.classList.contains( 'ds-menu-open' ) ); } ); }
		if ( close ) { close.addEventListener( 'click', function () { open( false ); } ); }

		/* Off-canvas sidebar: clicking the scrim closes the panel. The scrim is a
		   ::before on the wrap, so scrim clicks report the wrap itself as the target
		   — the drawer, toggle and menu are all child elements and never match. */
		if ( wrap.classList.contains( 'ds-menu-wrap--offcanvas' ) ) {
			wrap.addEventListener( 'click', function ( e ) {
				if ( e.target === wrap && wrap.classList.contains( 'ds-menu-open' ) ) { open( false ); }
			} );
		}

		/* A menu link to a section of the page already open scrolled the page BEHIND
		   the overlay and left the overlay up, so the tap looked dead (absolutevb.com
		   AVC North links, 2026-12-10). Close the overlay here; the browser then
		   scrolls to the section as usual. A parent row that opens its submenu has
		   already called preventDefault and is skipped, and so is a new-tab click. */
		wrap.addEventListener( 'click', function ( e ) {
			if ( e.defaultPrevented || ! wrap.classList.contains( 'ds-menu-open' ) ) { return; }
			if ( 0 !== e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey ) { return; }
			var a = e.target.closest ? e.target.closest( 'a[href]' ) : null;
			if ( ! a || ! wrap.contains( a ) ) { return; }
			if ( a.target && '_self' !== a.target ) { return; }
			if ( isSamePageSection( a ) ) { open( false ); }
		} );

		if ( ! isDrill ) {
			// The +/- icon toggles its submenu.
			wrap.querySelectorAll( '.ds-sub-toggle' ).forEach( function ( btn ) {
				btn.addEventListener( 'click', function ( e ) {
					e.preventDefault();
					var li = btn.closest( '.ds-menu-item' );
					if ( li ) { toggleItem( li ); }
				} );
			} );

			// In the overlay, tapping ANYWHERE on a parent row (the whole line, not just
			// the icon) opens/closes its submenu instead of navigating. Leaf links and the
			// desktop bar are untouched — navigation still works when the overlay is closed.
			wrap.querySelectorAll( '.ds-menu-item.has-children > a' ).forEach( function ( a ) {
				a.addEventListener( 'click', function ( e ) {
					if ( ! wrap.classList.contains( 'ds-menu-open' ) ) { return; }
					var li = a.closest( '.ds-menu-item' );
					if ( ! li ) { return; }
					e.preventDefault();
					toggleItem( li );
				} );
			} );
		}

		document.addEventListener( 'keydown', function ( e ) {
			if ( ! wrap.classList.contains( 'ds-menu-open' ) ) { return; }
			if ( 'Escape' === e.key ) {
				e.preventDefault();
				open( false );
				return;
			}
			if ( 'Tab' === e.key && isDrill && drill ) {
				var panel = drill.activePanel();
				if ( ! panel ) { return; }
				var panelFocus = Array.prototype.slice.call( panel.querySelectorAll( 'a[href], button:not([disabled])' ) );
				var focusable = ( toggle ? [ toggle ] : [] ).concat( panelFocus );
				if ( ! focusable.length ) { return; }
				var first = focusable[0];
				var last = focusable[ focusable.length - 1 ];
				var active = document.activeElement;
				if ( e.shiftKey && ( active === first || active === panel || focusable.indexOf( active ) === -1 ) ) {
					e.preventDefault();
					last.focus();
				} else if ( ! e.shiftKey && active === last ) {
					e.preventDefault();
					first.focus();
				}
			}
		} );
	}

	/* Hover intent (GH #82): the top-level open state is JS-managed on desktop so
	   a cursor merely CROSSING a neighbouring trigger on its way into a wide open
	   mega panel doesn't swap panels. With nothing open, hover opens instantly;
	   with a panel open, switching (or closing over a childless item) requires
	   the pointer to DWELL on the new item; leaving the whole menu closes after
	   a short grace. CSS :hover stays as the no-JS fallback (the wrap only gets
	   .ds-js-hover once this boots) and :focus-within keeps keyboard support. */
	function initHoverIntent( wrap ) {
		if ( wrap.dsHoverInit ) { return; }
		wrap.dsHoverInit = true;
		var menu = wrap.querySelector( '.ds-menu' );
		if ( ! menu ) { return; }
		wrap.classList.add( 'ds-js-hover' );
		var SWITCH_MS = 120, CLOSE_MS = 220;
		var openLi = null, timer = null;

		function clearTimer() { if ( timer ) { clearTimeout( timer ); timer = null; } }
		function setOpen( li ) {
			if ( openLi === li ) { return; }
			if ( openLi ) { openLi.classList.remove( 'ds-hover-open' ); }
			openLi = li;
			if ( openLi ) { openLi.classList.add( 'ds-hover-open' ); }
		}
		wrap.addEventListener( 'mouseover', function ( e ) {
			if ( wrap.classList.contains( 'ds-menu-open' ) ) { return; } // mobile overlay: taps drive it
			var li = e.target && e.target.closest ? e.target.closest( '.ds-menu > .ds-menu-item' ) : null;
			if ( ! li || ! menu.contains( li ) ) { return; }
			if ( li === openLi ) { clearTimer(); return; } // back on the open item / inside its panel
			var next = li.classList.contains( 'has-children' ) ? li : null;
			if ( ! openLi ) { clearTimer(); setOpen( next ); return; } // nothing open: open instantly
			// A panel is open: only the VISIBLE label (the <a>) of another item may
			// switch away. The li hit-box is often far taller than the label (a
			// stretched header row), so its invisible strip overlaps what reads as
			// panel whitespace — dwelling there must not swap panels (GH #82,
			// pennathleticsclub). The open panel keeps priority everywhere else.
			var link = e.target.closest( '.ds-menu > .ds-menu-item > a' );
			if ( ! link || link.parentNode !== li ) { return; }
			clearTimer();
			timer = setTimeout( function () {
				timer = null;
				if ( link.matches( ':hover' ) ) { setOpen( next ); } // still on the label → intentional
			}, SWITCH_MS );
		} );
		menu.addEventListener( 'mouseenter', function () { clearTimer(); } );
		menu.addEventListener( 'mouseleave', function () {
			clearTimer();
			timer = setTimeout( function () { timer = null; setOpen( null ); }, CLOSE_MS );
		} );
		// Opening the mobile overlay must never leave a desktop panel stuck open.
		wrap.addEventListener( 'click', function () {
			if ( wrap.classList.contains( 'ds-menu-open' ) ) { clearTimer(); setOpen( null ); }
		} );
	}

	/* Mega smart viewport clamp (Keep Panel On Screen): if the panel would
	   overflow past either browser edge, shift it back in. The shift is applied
	   as an inline margin with !important — site CSS resetting nav margins with
	   !important beat both the css-var rule AND plain inline styles (seen on
	   pennathleticsclub, GH #82) — and verified empirically: if margin-left
	   didn't actually move the panel (right-anchored alignment), margin-right
	   is used instead. The --ds-mega-shift var is still set for the stylesheet
	   rules that compose it. Panels have layout while hidden, so this works at
	   rest too — clampAllMegas() runs at boot and on resize so hidden panels
	   never widen the page (the at-rest horizontal scrollbar report). */
	function clampMega( pan ) {
		pan.style.removeProperty( 'margin-left' );
		pan.style.removeProperty( 'margin-right' );
		pan.style.setProperty( '--ds-mega-shift', '0px' );
		var pr = pan.getBoundingClientRect();
		if ( ! pr.width ) { return; }
		var shift = 0;
		if ( pr.right > window.innerWidth - 8 ) { shift = ( window.innerWidth - 8 ) - pr.right; }
		else if ( pr.left < 8 ) { shift = 8 - pr.left; }
		if ( ! shift ) { return; }
		shift = Math.round( shift );
		pan.style.setProperty( '--ds-mega-shift', shift + 'px' );
		var cs   = window.getComputedStyle( pan );
		var base = parseFloat( cs.marginLeft ) || 0;
		pan.style.setProperty( 'margin-left', Math.round( base + shift ) + 'px', 'important' );
		var after = pan.getBoundingClientRect();
		if ( Math.abs( after.left - ( pr.left + shift ) ) > 1.5 ) {
			pan.style.removeProperty( 'margin-left' );
			var baseR = parseFloat( window.getComputedStyle( pan ).marginRight ) || 0;
			pan.style.setProperty( 'margin-right', Math.round( baseR - shift ) + 'px', 'important' );
		}
	}

	function megaPanels( wrap ) {
		var out = [];
		wrap.querySelectorAll( '.ds-menu > .ds-menu-item.is-mega' ).forEach( function ( li ) {
			for ( var m = 0; m < li.children.length; m++ ) {
				if ( li.children[ m ].classList && li.children[ m ].classList.contains( 'ds-mega' ) ) { out.push( li.children[ m ] ); break; }
			}
		} );
		return out;
	}

	// Clamp every mega panel; in mobile-overlay mode (hamburger visible) clear
	// the inline margins instead so they can never distort the stacked overlay.
	function clampAllMegas( wrap ) {
		if ( ! wrap.classList.contains( 'ds-menu-wrap--megasmart' ) ) { return; }
		var toggle = wrap.querySelector( '.ds-menu-toggle' );
		var mobile = wrap.classList.contains( 'ds-menu-open' ) || ( toggle && 'none' !== window.getComputedStyle( toggle ).display );
		megaPanels( wrap ).forEach( function ( pan ) {
			if ( mobile ) {
				pan.style.removeProperty( 'margin-left' );
				pan.style.removeProperty( 'margin-right' );
				pan.style.removeProperty( '--ds-mega-shift' );
			} else {
				clampMega( pan );
			}
		} );
	}

	function initMegaClamp( wrap ) {
		if ( wrap.dsClampInit ) { return; }
		wrap.dsClampInit = true;
		if ( ! wrap.classList.contains( 'ds-menu-wrap--megasmart' ) ) { return; }
		clampAllMegas( wrap );
		var t = null;
		window.addEventListener( 'resize', function () {
			if ( t ) { clearTimeout( t ); }
			t = setTimeout( function () { t = null; clampAllMegas( wrap ); }, 150 );
		} );
	}

	/* Edge flip: when a dropdown / nested flyout would overflow the viewport's
	   right edge (e.g. the last "More" item), flip it to open leftward instead
	   of overlapping or clipping. Desktop only — the overlay renders submenus
	   statically. Measured on hover (panels have layout while hidden). */
	function initFlip( wrap ) {
		if ( wrap.dsFlipInit ) { return; }
		wrap.dsFlipInit = true;
		wrap.addEventListener( 'mouseover', function ( e ) {
			if ( wrap.classList.contains( 'ds-menu-open' ) ) { return; } // mobile overlay
			var li = e.target && e.target.closest ? e.target.closest( '.ds-menu-item.has-children' ) : null;
			if ( ! li || ! wrap.contains( li ) ) { return; }

			// Re-clamp the hovered mega fresh (viewport may have changed).
			if ( li.classList.contains( 'is-mega' ) && wrap.classList.contains( 'ds-menu-wrap--megasmart' ) ) {
				var pan = null;
				for ( var m = 0; m < li.children.length; m++ ) {
					if ( li.children[ m ].classList && li.children[ m ].classList.contains( 'ds-mega' ) ) { pan = li.children[ m ]; break; }
				}
				if ( pan ) { clampMega( pan ); }
				return; // mega items never use the flyout flip below
			}

			flipOne( li );
		} );

		/* Also on load and on resize, not only on hover: a CLOSED flyout still has layout
		   (it is only invisible), so one that sticks out past the right edge widens the
		   whole page and every desktop page scrolls sideways until someone happens to hover
		   it (supernovaasvb: Resources > News reached x=1658 in a 1440 window). Desktop
		   dropdowns only: in the mobile overlay and the off-canvas drawer submenus are not
		   absolutely positioned, and mega panels have their own clamp. Document order puts
		   a parent before its flyouts, so a nested flyout is measured after its parent moved. */
		var flipAll = function () { flipAllIn( wrap ); };
		flipAll();
		window.addEventListener( 'load', flipAll );
		var ft = null;
		window.addEventListener( 'resize', function () {
			if ( ft ) { clearTimeout( ft ); }
			ft = setTimeout( function () { ft = null; flipAll(); }, 150 );
		} );
	}

	function flipAllIn( wrap ) {
		if ( wrap.classList.contains( 'ds-menu-open' ) ) { return; }
		var items = wrap.querySelectorAll( '.ds-menu-item.has-children' );
		for ( var k = 0; k < items.length; k++ ) {
			if ( items[ k ].classList.contains( 'is-mega' ) || items[ k ].closest( '.ds-mega' ) ) { continue; }
			flipOne( items[ k ] );
		}
	}

	function flipOne( li ) {
		var sub = null;
		for ( var i = 0; i < li.children.length; i++ ) {
			if ( li.children[ i ].classList && li.children[ i ].classList.contains( 'ds-submenu' ) ) { sub = li.children[ i ]; break; }
		}
		if ( ! sub || 'absolute' !== window.getComputedStyle( sub ).position ) { return; }
		li.classList.remove( 'ds-flip' );
		var r = sub.getBoundingClientRect();
		if ( r.width > 0 && r.right > window.innerWidth - 8 ) { li.classList.add( 'ds-flip' ); }
	}

	/* Rest guard: after the flip and the mega clamp have had their go, any CLOSED desktop
	   panel that still reaches past the right edge (a mega with Keep Panel On Screen off, a
	   flyout too wide to fit on either side) gets .ds-rest-out, which takes it out of layout
	   until it opens (css/frontend.css), so it cannot make the page scroll sideways. Runs at
	   boot, on load and on resize (after the 150 ms flip/clamp passes); an open panel is left
	   alone. All classes come off and the flip and clamp run again before anything is
	   measured: a panel out of layout has no box, so neither could place it. Hovering never
	   needs the class removed, because an open state puts the panel back in layout. */
	function guardRest( wrap ) {
		var panels = wrap.querySelectorAll( '.ds-menu .ds-submenu, .ds-menu .ds-mega' );
		var k;
		for ( k = 0; k < panels.length; k++ ) { panels[ k ].classList.remove( 'ds-rest-out' ); }
		if ( wrap.classList.contains( 'ds-menu-open' ) ) { return; } // mobile overlay
		flipAllIn( wrap );
		clampAllMegas( wrap );
		var edge = document.documentElement.clientWidth;
		var out = [];
		for ( k = 0; k < panels.length; k++ ) {
			var pan = panels[ k ];
			var li = pan.parentElement;
			if ( ! li || li.matches( ':hover, .ds-hover-open, :focus-within' ) ) { continue; }
			if ( 'absolute' !== window.getComputedStyle( pan ).position ) { continue; } // mega columns, drawers
			var r = pan.getBoundingClientRect();
			if ( r.width > 0 && r.right > edge + 0.5 ) { out.push( pan ); }
		}
		out.forEach( function ( pan ) { pan.classList.add( 'ds-rest-out' ); } );
	}

	function initRestGuard( wrap ) {
		if ( wrap.dsRestInit ) { return; }
		wrap.dsRestInit = true;
		var run = function () { guardRest( wrap ); };
		run();
		window.addEventListener( 'load', run );
		var t = null;
		window.addEventListener( 'resize', function () {
			if ( t ) { clearTimeout( t ); }
			t = setTimeout( function () { t = null; run(); }, 200 );
		} );
	}

	function boot() { document.querySelectorAll( '.ds-menu-wrap' ).forEach( function ( w ) { init( w ); initHoverIntent( w ); initFlip( w ); initMegaClamp( w ); initRestGuard( w ); } ); }

	if ( 'loading' !== document.readyState ) { boot(); } else { document.addEventListener( 'DOMContentLoaded', boot ); }
	// Re-init after a Beaver Builder partial refresh while editing.
	if ( 'undefined' !== typeof jQuery ) { jQuery( document ).on( 'fl-builder.layout-rendered', boot ); }
})();
