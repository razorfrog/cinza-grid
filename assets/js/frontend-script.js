/**
 * Cinza Grid front end.
 *
 * Each grid's settings come from the data-cgrid attribute on its .cinza-grid
 * element (JSON written by the shortcode). The code lives in this file rather
 * than in a <script> printed with the grid, because block themes run
 * wptexturize over the finished page and that can turn && in printed scripts
 * into &#038;&#038; (a syntax error that stopped every grid in 2.2.0 and 2.3.0).
 */
( function( $ ) {
	'use strict';

	// The text in an element, as a number when the text is a number (prices,
	// years, counts), so 9 comes before 10. Capitals are ignored.
	function sortValue( itemElem, selector ) {
		var text = $( itemElem ).find( selector ).first().text().trim();
		var plain = text.replace( /[\s$€£¥,%]/g, '' ); // drop spaces, currency signs, thousands commas and %
		if ( plain !== '' && /^-?\d*\.?\d+$/.test( plain ) ) {
			return parseFloat( plain );
		}
		return text.toLowerCase();
	}

	// Numbers first, then text from A to Z, then blanks. Comparing a number with
	// text directly is always false in JavaScript, which left mixed columns in no order.
	function compareValues( a, b ) {
		var typeA = a === '' ? 2 : ( typeof a === 'number' ? 0 : 1 );
		var typeB = b === '' ? 2 : ( typeof b === 'number' ? 0 : 1 );
		if ( typeA !== typeB ) {
			return typeA - typeB;
		}
		return a > b ? 1 : ( a < b ? -1 : 0 );
	}

	// The filter in a click's new address. It tells that address change apart from
	// a link or the Back button, see onHashchange().
	var clicked = null;

	// URL query string
	// Example: https://example.com/grid-page/#filter=.blue
	// Example: https://example.com/grid-page/#filter=.blue.small.scrollto-rowID
	function getHashFilter() {
		var matches = location.hash.match( /filter=([^&]+)/i );
		var hashFilter = matches && matches[1];
		try {
			hashFilter = hashFilter && decodeURIComponent( hashFilter );
		} catch ( e ) {
			return null;
		}

		// Only accept class filters like .blue.small or * (letters of any language), anything else could run code through jQuery
		if ( hashFilter && !/^[A-Za-z0-9_.*, \u0080-\uFFFF-]+$/.test( hashFilter ) ) {
			return null;
		}
		return hashFilter;
	}

	// The button that's on, by class for the look and by aria-pressed for screen readers
	function markChecked( group, button ) {
		group.find( '.is-checked' ).removeClass( 'is-checked' ).attr( 'aria-pressed', 'false' );
		button.addClass( 'is-checked' ).attr( 'aria-pressed', 'true' );
	}

	function initGrid( gridElem ) {
		// Set each grid up once. A grid another script already made into an Isotope
		// grid still gets its options: .isotope( options ) updates that instance.
		if ( gridElem.data( 'cgrid-init' ) ) {
			return;
		}
		gridElem.data( 'cgrid-init', true );

		var opts = gridElem.data( 'cgrid' ) || {};
		var gridId = gridElem.attr( 'id' );

		// The grid's own buttons. The same grid can be on a page twice, and both copies
		// have the same IDs: the second grid goes with the second set of buttons.
		var copy = Math.max( 0, $( '[id="' + gridId + '"]' ).index( gridElem ) );
		function part( name ) {
			return $( '[id="' + gridId + '-' + name + '"]' ).eq( copy );
		}

		// Which items the grid may show when it shows only part of them (Load more,
		// Limit items on filter). All items stay on the page; Isotope hides the rest.
		var limited   = !!opts.limited;
		var loadMore  = parseInt( opts.loadMore, 10 ) || 0;
		var step      = parseInt( opts.step, 10 ) || loadMore;
		var maxFilter = parseInt( opts.maxFilter, 10 ) || 0;
		var shown     = loadMore;
		var curFilter = '*';
		var curSort   = 'original-order';
		var moreWrap  = part( 'more' );
		var itemSet   = gridElem.children( '.cinza-grid-item' ).get();
		if ( loadMore > 0 ) {
			itemSet = itemSet.slice( 0, loadMore );
		}
		function inSet( itemElem ) {
			return itemSet.indexOf( itemElem || this ) !== -1;
		}

		// Isotope sorts by each item's place in the order, worked out here for all items at once.
		var sortData = {};
		function rankItems( key ) {
			var rank = 0;
			gridElem.children( '.cinza-grid-item' ).get().map( function( el ) {
				return { el: el, value: sortValue( el, '.' + key ) };
			}).sort( function( a, b ) {
				return compareValues( a.value, b.value );
			}).forEach( function( item, i, all ) {
				if ( i && compareValues( all[ i - 1 ].value, item.value ) !== 0 ) {
					rank++;
				}
				$.data( item.el, 'cgrid-rank-' + key, rank );
			});
		}
		$.each( opts.sorts || [], function( i, key ) {
			rankItems( key );
			sortData[ key ] = function( itemElem ) {
				if ( $.data( itemElem, 'cgrid-rank-' + key ) === undefined ) {
					rankItems( key ); // An item added later.
				}
				return $.data( itemElem, 'cgrid-rank-' + key );
			};
		});

		// Items after the first ones start hidden in the HTML, so they don't flash
		// before the grid is set up. Isotope takes over hiding them from here.
		gridElem.children( '.cinza-grid-later' ).removeClass( 'cinza-grid-later' );

		// Until now the CSS kept the items in rows, so the page didn't jump (see .cinza-grid-pending).
		gridElem.removeClass( 'cinza-grid-pending' );

		// Visitors who ask their system for less motion: items change place at once.
		var lessMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		var grid = gridElem.isotope({
			itemSelector: '.cinza-grid-item',
			layoutMode: opts.layout || 'fitRows',
			transitionDuration: lessMotion ? 0 : '0.4s',
			filter: limited ? inSet : '*',
			getSortData: sortData
		});

		// False once the grid is off the page, like in a popup that was closed.
		function onPage() {
			return !!grid.data( 'isotope' ) && document.documentElement.contains( gridElem[0] );
		}
		function layout() {
			if ( onPage() ) {
				grid.isotope( 'layout' );
			}
		}

		// Lay the grid out again once images have loaded.
		$( window ).on( 'load', layout );

		var relayoutTimer = null;
		function relayout() {
			clearTimeout( relayoutTimer );
			relayoutTimer = setTimeout( layout, 100 );
		}

		// An image without a width and height makes its item taller when it loads: lay the grid out
		// again. Photos further down load only when they come near the window, and a grid added
		// later (in a popup) gets no window load event.
		gridElem.find( 'img' ).each( function() {
			if ( !this.complete && !( this.getAttribute( 'width' ) && this.getAttribute( 'height' ) ) ) {
				$( this ).one( 'load', relayout );
			}
		});

		// A grid set up while hidden (in a closed popup or tab) has no width to work with:
		// lay it out once it shows.
		if ( window.ResizeObserver ) {
			var wasHidden = !gridElem[0].offsetWidth;
			new ResizeObserver( function() {
				var hidden = !gridElem[0].offsetWidth;
				if ( wasHidden && !hidden ) {
					// On the next frame: changing the grid's size in here makes Safari report an error.
					window.requestAnimationFrame( layout );
				}
				wasHidden = hidden;
			}).observe( gridElem[0] );
		}

		// Work out which items to show (matching the filter, in the sort order,
		// up to the limit), lay the grid out, and update the Load more button.
		function refresh( focusNew ) {
			var iso = grid.data( 'isotope' );
			var before = itemSet.slice();
			var matching = iso.items.filter( function( item ) {
				return curFilter === '*' || $( item.element ).is( curFilter );
			});
			if ( curSort !== 'original-order' ) {
				matching = matching.slice().sort( function( a, b ) {
					return a.sortData[ curSort ] - b.sortData[ curSort ];
				});
			}
			var limit = loadMore > 0 ? shown : matching.length;
			var capped = false;
			if ( maxFilter > 0 && curFilter !== '*' && limit >= maxFilter ) {
				limit = maxFilter;
				capped = true;
			}
			itemSet = matching.slice( 0, limit ).map( function( item ) { return item.element; } );

			grid.isotope({
				filter: inSet,
				sortBy: curSort === 'original-order' ? 'original-order' : [ curSort, 'original-order' ]
			});

			var hasMore = loadMore > 0 && !capped && matching.length > itemSet.length;
			if ( moreWrap.length ) {
				moreWrap.find( '.cinza-grid-load-more-button' ).prop( 'hidden', !hasMore );
				moreWrap.find( '.cinza-grid-status' ).text(
					String( opts.statusText || '' ).replace( '{shown}', itemSet.length ).replace( '{total}', matching.length )
				);
			}

			var newItems = itemSet.filter( function( el ) { return before.indexOf( el ) === -1; } );

			// Images in newly shown items often load only now (lazy loading) and make
			// the item taller: lay the grid out again as each one arrives.
			$( newItems ).find( 'img' ).each( function() {
				if ( !this.complete ) {
					$( this ).one( 'load', relayout );
				}
			});

			// After a click on Load more, move keyboard focus to the first new item.
			if ( focusNew && newItems[0] ) {
				var button = moreWrap.find( '.cinza-grid-load-more-button' )[0];
				setTimeout( function() {
					var active = document.activeElement;
					if ( !onPage() || ( active && active !== document.body && active !== button ) ) {
						return; // The visitor has moved on.
					}
					var target = $( newItems[0] ).find( 'a, button, input, select, textarea, [tabindex]' ).filter( ':visible' ).first();
					if ( !target.length ) {
						target = $( newItems[0] ).attr( 'tabindex', '-1' );
					}
					target.trigger( 'focus' );
				}, 450 );
			}
		}

		if ( loadMore > 0 && moreWrap.length ) {
			refresh( false );

			moreWrap.on( 'click', '.cinza-grid-load-more-button', function() {
				shown += step;
				refresh( true );
			});

			if ( opts.scroll ) {
				// Infinite scroll: load more once the end of the grid comes near the bottom of the window.
				// A scroll that comes in while a load is still settling is kept and checked
				// once it's done, or a visitor already at the bottom of the page would get stuck.
				var busy = false, pending = false;
				var scrollCheck = function() {
					if ( !onPage() || moreWrap.find( '.cinza-grid-load-more-button' ).prop( 'hidden' ) ) {
						return;
					}
					if ( busy ) {
						pending = true;
						return;
					}
					if ( moreWrap[0].getBoundingClientRect().top - 200 < window.innerHeight ) {
						busy = true;
						shown += step;
						refresh( false );
						setTimeout( function() {
							busy = false;
							if ( pending ) {
								pending = false;
								scrollCheck();
							}
						}, 600 );
					}
				};
				window.addEventListener( 'scroll', scrollCheck, { passive: true } );
			}
		}

		// Sort buttons
		var sortGroup = part( 'sorts' );
		sortGroup.on( 'click', 'button', function() {
			var sortByValue = $( this ).attr( 'data-sort-by' );
			$.each( opts.sorts || [], function( i, key ) { rankItems( key ); } );
			grid.isotope( 'updateSortData' );
			if ( limited ) {
				curSort = sortByValue;
				refresh( false );
			} else {
				grid.isotope({ sortBy: sortByValue });
			}
			markChecked( sortGroup, $( this ) );
		});

		// Filter buttons: one filter per group, combined. Groups go by their place,
		// as two of them can have the same label.
		var filters = [];
		var filterValue = '';
		var filterButtonGroup = part( 'filters' );
		var filterGroups = filterButtonGroup.find( '.cinza-grid-button-group' );

		// Show the items that match the chosen button of every group.
		function applyFilters() {
			// '*' is the All button
			filterValue = filters.join( '' ).replace( /\*/g, '' );
			if ( limited ) {
				curFilter = filterValue || '*';
				shown = loadMore; // a new filter starts again from the first items
				refresh( false );
			} else {
				// set filter for Isotope, which triggers the script for layout
				grid.isotope({ filter: filterValue || '*' });
			}
		}

		filterButtonGroup.on( 'click', '.button', function( event ) {
			var button = $( event.currentTarget );
			var buttonGroup = button.closest( '.cinza-grid-button-group' );

			filters[ filterGroups.index( buttonGroup ) ] = button.attr( 'data-filter' );
			applyFilters();
			markChecked( buttonGroup, button );

			// change query string in real time
			if ( opts.queryString ) {
				var oldHash = location.hash;
				location.hash = 'filter=' + encodeURIComponent( filterValue.replace( /\.cgf-/g, '.' ) || '*' );
				if ( location.hash !== oldHash ) {
					clicked = { hash: location.hash, grid: gridElem[0] };
				}
			}
		});

		// The button for one part of a filter link, in a group that has none chosen yet if
		// possible: two groups can have a button with the same name.
		function findButton( name, chosen ) {
			var buttons = filterButtonGroup.find( '.button' ).filter( function() {
				return $( this ).attr( 'data-filter' ) === '.cgf-' + name;
			});
			var free = buttons.filter( function() {
				return !chosen[ filterGroups.index( $( this ).closest( '.cinza-grid-button-group' ) ) ];
			});
			return free.length ? free.first() : buttons.first();
		}

		// Show what the address says: a link like #filter=.blue.events, with an optional
		// .scrollto-elementID at the end, or the filter from before after the Back button.
		function onHashchange() {
			// Filter links are part of the Query string option: off means the address is ignored.
			if ( !opts.queryString || !filterButtonGroup.length || !onPage() ) {
				return;
			}

			var hashFilter = getHashFilter();
			if ( !hashFilter && location.hash.length > 1 ) {
				return; // A link to another part of the page.
			}

			// A click in another grid on the page: follow it where this grid has the same
			// button, and keep the other groups as they are.
			var fromClick = clicked && clicked.hash === location.hash;
			if ( fromClick && clicked.grid === gridElem[0] ) {
				return;
			}

			var chosen = [];
			var scrollID = '';
			( hashFilter || '' ).split( '.' ).forEach( function( name ) {
				name = name.replace( /\*/g, '' ).trim(); // Links copied before 2.4.2 can have a * after a name.
				if ( !name ) {
					return;
				}
				if ( name.indexOf( 'scrollto-' ) === 0 ) {
					scrollID = name.replace( 'scrollto-', '' ); // IDs keep their capitals
					return;
				}
				name = name.toLowerCase();
				var button = findButton( name, chosen );
				if ( !button.length ) {
					// Links saved from 2.1.0 and earlier wrote & as -amp- (food-amp-leisure)
					button = findButton( name.replace( /-amp-/g, '-' ), chosen );
				}
				if ( button.length ) {
					chosen[ filterGroups.index( button.closest( '.cinza-grid-button-group' ) ) ] = button;
				}
			});

			var changed = false;
			filterGroups.each( function( i ) {
				var button = chosen[ i ];
				if ( !button ) {
					if ( fromClick ) {
						return;
					}
					button = $( this ).find( '[data-filter="*"]' ).first();
				}
				var value = button.attr( 'data-filter' );
				if ( value !== ( filters[ i ] || '*' ) ) {
					filters[ i ] = value;
					markChecked( $( this ), button );
					changed = true;
				}
			});
			if ( changed ) {
				applyFilters();
			}

			if ( scrollID && !fromClick ) {
				var target = document.getElementById( scrollID );
				if ( target ) {
					target.scrollIntoView({ behavior: lessMotion ? 'auto' : 'smooth' });
				}
			}
		}
		$( window ).on( 'hashchange', onHashchange );
		onHashchange();
	}

	function initAll() {
		if ( typeof $.fn.isotope !== 'function' ) {
			return;
		}
		$( '.cinza-grid[data-cgrid]' ).each( function() {
			initGrid( $( this ) );
		});
	}

	// Runs after every grid's own handler, which are added when the grids are set up.
	function forgetClick() {
		setTimeout( function() { clicked = null; }, 0 );
	}
	$( window ).on( 'hashchange', forgetClick );

	// This file loads in the footer, after the grids, so set them up right away
	// (before other scripts' ready handlers run), and again on ready in case an
	// optimization plugin moved the file higher up the page.
	initAll();
	$( initAll );

	// For grids added to the page later (loaded by AJAX, in a popup): call
	// window.cinzaGridInit() after inserting the grid's HTML.
	window.cinzaGridInit = initAll;
}( jQuery ) );
