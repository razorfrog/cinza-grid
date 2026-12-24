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

	// Sort by the text in an element, as a number when the text is a number
	// (prices, years, counts), so 9 comes before 10. Text sorts A to Z, ignoring capitals.
	function sortValue( selector ) {
		return function( itemElem ) {
			var text = $( itemElem ).find( selector ).first().text().trim();
			var plain = text.replace( /[\s$€£¥,%]/g, '' ); // drop spaces, currency signs, thousands commas and %
			if ( plain !== '' && /^-?\d*\.?\d+$/.test( plain ) ) {
				return parseFloat( plain );
			}
			return text.toLowerCase();
		};
	}

	// flatten object by concatenating values
	function concatValues( obj ) {
		var value = '';
		for ( var prop in obj ) {
			if ( Object.prototype.hasOwnProperty.call( obj, prop ) ) {
				value += obj[ prop ];
			}
		}
		return value;
	}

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

		// Only accept class filters like .blue.small or *, anything else could run code through jQuery
		if ( hashFilter && !/^[A-Za-z0-9_.*, -]+$/.test( hashFilter ) ) {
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

		// Which items the grid may show when it shows only part of them (Load more,
		// Limit items on filter). All items stay on the page; Isotope hides the rest.
		var limited   = !!opts.limited;
		var loadMore  = parseInt( opts.loadMore, 10 ) || 0;
		var step      = parseInt( opts.step, 10 ) || loadMore;
		var maxFilter = parseInt( opts.maxFilter, 10 ) || 0;
		var shown     = loadMore;
		var curFilter = '*';
		var curSort   = 'original-order';
		var moreWrap  = $( '#' + gridId + '-more' );
		var itemSet   = gridElem.children( '.cinza-grid-item' ).get();
		if ( loadMore > 0 ) {
			itemSet = itemSet.slice( 0, loadMore );
		}
		function inSet( itemElem ) {
			return itemSet.indexOf( itemElem || this ) !== -1;
		}

		var sortData = {};
		$.each( opts.sorts || [], function( i, key ) {
			sortData[ key ] = sortValue( '.' + key );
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

		// Lay the grid out again once images have loaded.
		$( window ).on( 'load', function() {
			grid.isotope( 'layout' );
		});

		var relayoutTimer = null;
		function relayout() {
			clearTimeout( relayoutTimer );
			relayoutTimer = setTimeout( function() { grid.isotope( 'layout' ); }, 100 );
		}

		// Photos further down load only when they come near the window, and one without a width
		// and height makes its item taller then: lay the grid out again.
		gridElem.find( 'img[loading="lazy"]' ).each( function() {
			if ( !this.complete && !( this.getAttribute( 'width' ) && this.getAttribute( 'height' ) ) ) {
				$( this ).one( 'load', relayout );
			}
		});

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
					// Same test as Isotope's own sort, so both agree when a column mixes numbers and text.
					var x = a.sortData[ curSort ], y = b.sortData[ curSort ];
					return x > y ? 1 : ( x < y ? -1 : 0 );
				});
			}
			var limit = loadMore > 0 ? shown : matching.length;
			var capped = false;
			if ( maxFilter > 0 && curFilter !== '*' && limit > maxFilter ) {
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
				setTimeout( function() {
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
					if ( moreWrap.find( '.cinza-grid-load-more-button' ).prop( 'hidden' ) ) {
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
		var sortGroup = $( '#' + gridId + '-sorts' );
		sortGroup.on( 'click', 'button', function() {
			var sortByValue = $( this ).attr( 'data-sort-by' );
			grid.isotope( 'updateSortData' );
			if ( limited ) {
				curSort = sortByValue;
				refresh( false );
			} else {
				grid.isotope({ sortBy: sortByValue });
			}
			markChecked( sortGroup, $( this ) );
		});

		// Filter buttons: one filter per group, combined
		var filters = {};
		var filterButtonGroup = $( '#' + gridId + '-filters' );

		filterButtonGroup.on( 'click', '.button', function( event ) {
			var button = $( event.currentTarget );
			var buttonGroup = button.parents( '.cinza-grid-button-group' );
			var filterGroup = buttonGroup.attr( 'data-filter-group' );

			filters[ filterGroup ] = button.attr( 'data-filter' );
			var filterValue = concatValues( filters );

			if ( limited ) {
				// '*' is the All button; with several groups the value can be '*.cgf-red' or '**'
				curFilter = filterValue.replace( /\*/g, '' ) || '*';
				shown = loadMore; // a new filter starts again from the first items
				refresh( false );
			} else {
				// set filter for Isotope, which triggers the script for layout
				grid.isotope({ filter: filterValue });
			}

			markChecked( buttonGroup, button );

			// change query string in real time
			if ( opts.queryString ) {
				location.hash = 'filter=' + encodeURIComponent( filterValue.replace( /\.cgf-/g, '.' ) );
			}
		});

		// Open the grid already filtered from a link like #filter=.blue.events,
		// with an optional .scrollto-elementID at the end.
		function onHashchange() {
			var hashFilter = getHashFilter();
			// Filter links are part of the Query string option: off means the address is ignored.
			if ( !opts.queryString || !hashFilter || !filterButtonGroup.length ) {
				return;
			}

			var parts = hashFilter.replace( /^\./, '' ).split( '.' );
			var scrollID = '';

			parts.forEach( function( part ) {
				part = part.trim();
				if ( !part || part === '*' ) {
					return;
				}
				if ( part.indexOf( 'scrollto-' ) === 0 ) {
					scrollID = part.replace( 'scrollto-', '' ); // IDs keep their capitals
					return;
				}
				part = part.toLowerCase();
				var button = filterButtonGroup.find( '[data-filter=".cgf-' + part + '"]' ).first();
				if ( !button.length ) {
					// Links saved from 2.1.0 and earlier wrote & as -amp- (food-amp-leisure)
					button = filterButtonGroup.find( '[data-filter=".cgf-' + part.replace( /-amp-/g, '-' ) + '"]' ).first();
				}
				button.trigger( 'click' );
			});

			if ( scrollID ) {
				var target = document.getElementById( scrollID );
				if ( target ) {
					target.scrollIntoView({ behavior: 'smooth' });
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

	// This file loads in the footer, after the grids, so set them up right away
	// (before other scripts' ready handlers run), and again on ready in case an
	// optimization plugin moved the file higher up the page.
	initAll();
	$( initAll );

	// For grids added to the page later (loaded by AJAX, in a popup): call
	// window.cinzaGridInit() after inserting the grid's HTML.
	window.cinzaGridInit = initAll;
}( jQuery ) );
