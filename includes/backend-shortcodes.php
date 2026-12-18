<?php

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'cgrid_shortcodes_init' );
function cgrid_shortcodes_init() {
	add_shortcode( 'cinzagrid', 'cgrid_shortcode' ); // Main
	add_shortcode( 'cinza_grid', 'cgrid_shortcode' ); // Fallback
}

/**
 * Regex for a placeholder like %name('argument')%, capturing the argument.
 *
 * The quotes can also be encoded (&apos;, &#39;, &#039; or &#x27;), which is
 * how wp_kses saves them inside HTML attributes, e.g.
 * src="%imgurl(&apos;medium_large&apos;)%". The whole placeholder is always
 * replaced, so the quotes never reach the page.
 *
 * @param string $name Placeholder name, like 'imgurl'.
 * @return string
 */
function cgrid_skin_tag_pattern( $name ) {
	$quote = "(?:'|&apos;|&#0*39;|&#[xX]0*27;)";
	return '/%' . preg_quote( $name, '/' ) . '\\(' . $quote . '(.+?)' . $quote . '\\)%/';
}

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
// Grid shortcode
/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

function cgrid_shortcode( $atts = [], $content = null, $tag = 'cinzagrid' ) {

	// Enqueue scripts and styles
	wp_enqueue_script('isotope');
	wp_enqueue_style('animate');
	wp_enqueue_style('cgrid-frontend');

	// Normalize attribute keys to lowercase
	$atts = array_change_key_case( (array) $atts, CASE_LOWER );

	// Override default attributes with user attributes
	$cgrid_atts = shortcode_atts(
		array(
			'id' => '',
		), $atts, $tag
	);

	$grid_id = intval( $cgrid_atts['id'] );
	$cgrid_options = get_post_meta($grid_id, '_cgrid_options', true);
	$cgrid_skin = get_post_meta($grid_id, '_cgrid_skin', true);

	// Shortcode validation
	if ( empty($grid_id) || !$grid_id || empty($cgrid_options) ) {
		return "<p class='cgrid-error'>ERROR: Please enter a valid Cinza Grid ID.</p>";
	}

	$post_status = get_post_status($grid_id);
	if ($post_status === false || $post_status === 'draft') {
		return "<p class='cgrid-error'>ERROR: This Cinza Grid is not published yet.</p>";
	}

	// Fetch the post object to ensure it exists and is not trashed
	$post = get_post($grid_id);
	if (!$post || $post->post_status === 'trash') {
		return "<p class='cgrid-error'>ERROR: The Cinza Grid does not exist or has been deleted.</p>";
	}

	// Get setting values with validation
	$cgrid_posttype    = isset($cgrid_options['cgrid_posttype']) ? esc_attr($cgrid_options['cgrid_posttype']) : 'post';
	$cgrid_orderby     = isset($cgrid_options['cgrid_orderby']) ? esc_attr($cgrid_options['cgrid_orderby']) : 'date';
	$cgrid_orderby_meta= isset($cgrid_options['cgrid_orderby_meta']) ? esc_attr($cgrid_options['cgrid_orderby_meta']) : '';
	$cgrid_order       = isset($cgrid_options['cgrid_order']) ? esc_attr($cgrid_options['cgrid_order']) : 'ASC';
	$cgrid_num         = isset($cgrid_options['cgrid_num']) ? esc_attr($cgrid_options['cgrid_num']) : '-1';
	$cgrid_tax         = isset($cgrid_options['cgrid_tax']) ? esc_attr($cgrid_options['cgrid_tax']) : '';
	$cgrid_tax_terms   = isset($cgrid_options['cgrid_tax_terms']) ? esc_attr($cgrid_options['cgrid_tax_terms']) : '';
	$cgrid_sorting     = isset($cgrid_options['cgrid_sorting']) ? esc_attr($cgrid_options['cgrid_sorting']) : '';
	$cgrid_filters     = isset($cgrid_options['cgrid_filters']) ? esc_attr($cgrid_options['cgrid_filters']) : '';

	$cgrid_layout      = isset($cgrid_options['cgrid_layout']) ? esc_attr($cgrid_options['cgrid_layout']) : 'fitRows';
	$cgrid_full_width  = isset($cgrid_options['cgrid_full_width']) ? esc_attr($cgrid_options['cgrid_full_width']) : '0';
	$cgrid_query_string= isset($cgrid_options['cgrid_query_string']) ? esc_attr($cgrid_options['cgrid_query_string']) : '0';
	$cgrid_max_filter  = isset($cgrid_options['cgrid_max_filter']) ? esc_attr($cgrid_options['cgrid_max_filter']) : '-1';
	$cgrid_load_more   = isset($cgrid_options['cgrid_load_more']) ? max( 0, intval($cgrid_options['cgrid_load_more']) ) : 0;
	$cgrid_load_more_step = isset($cgrid_options['cgrid_load_more_step']) ? max( 0, intval($cgrid_options['cgrid_load_more_step']) ) : 0;
	if ( $cgrid_load_more_step < 1 ) {
		$cgrid_load_more_step = $cgrid_load_more;
	}
	$cgrid_load_more_scroll = ( isset($cgrid_options['cgrid_load_more_scroll']) && '1' === (string) $cgrid_options['cgrid_load_more_scroll'] ) ? 1 : 0;
	$cgrid_load_more_label  = ( isset($cgrid_options['cgrid_load_more_label']) && '' !== trim( $cgrid_options['cgrid_load_more_label'] ) ) ? $cgrid_options['cgrid_load_more_label'] : __( 'Load more', 'cinza-grid' );
	/* translators: {shown} and {total} are numbers of grid items. Keep the braces. */
	$cgrid_status_text = __( 'Showing {shown} of {total} items', 'cinza-grid' );
	// Load more and Limit items on filter both show part of the grid; the script below works out which part.
	$cgrid_limited     = ( $cgrid_load_more > 0 || intval( $cgrid_max_filter ) > 0 ) ? 1 : 0;

	$cgrid_breakpoint_1= 1;
	$cgrid_columns_1   = isset($cgrid_options['cgrid_columns_1']) ? esc_attr($cgrid_options['cgrid_columns_1']) : '1';
	$cgrid_height_1    = isset($cgrid_options['cgrid_height_1']) ? esc_attr($cgrid_options['cgrid_height_1']) : '0';
	$cgrid_spacing_1   = isset($cgrid_options['cgrid_spacing_1']) ? esc_attr($cgrid_options['cgrid_spacing_1']) : '20';

	$cgrid_breakpoint_2= isset($cgrid_options['cgrid_breakpoint_2']) ? esc_attr($cgrid_options['cgrid_breakpoint_2']) : '500';
	$cgrid_columns_2   = isset($cgrid_options['cgrid_columns_2']) ? esc_attr($cgrid_options['cgrid_columns_2']) : '2';
	$cgrid_height_2    = isset($cgrid_options['cgrid_height_2']) ? esc_attr($cgrid_options['cgrid_height_2']) : '0';
	$cgrid_spacing_2   = isset($cgrid_options['cgrid_spacing_2']) ? esc_attr($cgrid_options['cgrid_spacing_2']) : '20';

	$cgrid_breakpoint_3= isset($cgrid_options['cgrid_breakpoint_3']) ? esc_attr($cgrid_options['cgrid_breakpoint_3']) : '700';
	$cgrid_columns_3   = isset($cgrid_options['cgrid_columns_3']) ? esc_attr($cgrid_options['cgrid_columns_3']) : '3';
	$cgrid_height_3    = isset($cgrid_options['cgrid_height_3']) ? esc_attr($cgrid_options['cgrid_height_3']) : '0';
	$cgrid_spacing_3   = isset($cgrid_options['cgrid_spacing_3']) ? esc_attr($cgrid_options['cgrid_spacing_3']) : '20';

	$cgrid_breakpoint_4= isset($cgrid_options['cgrid_breakpoint_4']) ? esc_attr($cgrid_options['cgrid_breakpoint_4']) : '900';
	$cgrid_columns_4   = isset($cgrid_options['cgrid_columns_4']) ? esc_attr($cgrid_options['cgrid_columns_4']) : '4';
	$cgrid_height_4    = isset($cgrid_options['cgrid_height_4']) ? esc_attr($cgrid_options['cgrid_height_4']) : '0';
	$cgrid_spacing_4   = isset($cgrid_options['cgrid_spacing_4']) ? esc_attr($cgrid_options['cgrid_spacing_4']) : '20';

	$cgrid_breakpoint_5= isset($cgrid_options['cgrid_breakpoint_5']) ? esc_attr($cgrid_options['cgrid_breakpoint_5']) : '1200';
	$cgrid_columns_5   = isset($cgrid_options['cgrid_columns_5']) ? esc_attr($cgrid_options['cgrid_columns_5']) : '5';
	$cgrid_height_5    = isset($cgrid_options['cgrid_height_5']) ? esc_attr($cgrid_options['cgrid_height_5']) : '0';
	$cgrid_spacing_5   = isset($cgrid_options['cgrid_spacing_5']) ? esc_attr($cgrid_options['cgrid_spacing_5']) : '20';

	// Retrieves an array of the latest posts, or posts matching the given criteria
	// https://developer.wordpress.org/reference/functions/get_posts/
	$aux_orderby_meta   = in_array( $cgrid_orderby, array( 'meta_value', 'meta_value_num' ), true );
	$aux_taxonomy       = !empty($cgrid_tax) && !empty($cgrid_tax_terms);
	$aux_taxonomy_terms = explode(",", $cgrid_tax_terms);

	if ($aux_orderby_meta && $aux_taxonomy) {
		$args = array(
			'post_type'   => $cgrid_posttype,
			'post_status' => 'publish',
			'numberposts' => $cgrid_num,
			'meta_key'    => $cgrid_orderby_meta,
			'orderby'     => $cgrid_orderby,
			'order'       => $cgrid_order,
			'tax_query'   => array(
				array(
					'taxonomy' => $cgrid_tax,
					'field'    => 'slug',
					'terms'    => $aux_taxonomy_terms,
				),
			),
		);
	} else if (!$aux_orderby_meta && $aux_taxonomy) {
		$args = array(
			'post_type'   => $cgrid_posttype,
			'post_status' => 'publish',
			'numberposts' => $cgrid_num,
			'orderby'     => $cgrid_orderby,
			'order'       => $cgrid_order,
			'tax_query'   => array(
				array(
					'taxonomy' => $cgrid_tax,
					'field'    => 'slug',
					'terms'    => $aux_taxonomy_terms,
				),
			),
		);
	} else if ($aux_orderby_meta && !$aux_taxonomy) {
		$args = array(
			'post_type'   => $cgrid_posttype,
			'post_status' => 'publish',
			'numberposts' => $cgrid_num,
			'meta_key'    => $cgrid_orderby_meta,
			'orderby'     => $cgrid_orderby,
			'order'       => $cgrid_order,
		);
	} else {
		$args = array(
			'post_type'   => $cgrid_posttype,
			'post_status' => 'publish',
			'numberposts' => $cgrid_num,
			'orderby'     => $cgrid_orderby,
			'order'       => $cgrid_order,
		);
	}
	$posts = get_posts( $args );

	// Sorting
	$sorts = '';
	$sorts_data = '';

	if (!empty($cgrid_sorting)) {
		$sorts .= '<div id="cinza-grid-'.intval($grid_id).'-sorts" class="cinza-grid-button-group">';
			$sort_lines = preg_split("/\r\n|\n|\r/", $cgrid_sorting);
			$sorts_btns_temp = '';
			$original_order_flag = false;

			foreach ($sort_lines as $sort_line) {
				if (!empty($sort_line)) {
					$sort_atts = explode ("/", $sort_line);

					// escape labels and sanitize class key used in data-sort-by and JS map
					$sort_key_raw = isset($sort_atts[0]) ? trim($sort_atts[0]) : '';
					$sort_label_raw = isset($sort_atts[1]) ? trim($sort_atts[1]) : '';

					if ($sort_key_raw === 'default') {
						$sorts_btns_temp .= '<button class="button is-checked" data-sort-by="original-order">'. esc_html($sort_label_raw) .'</button>';
						$sorts_data      .= '';
						$original_order_flag = true;
					} else {
						$sort_key = sanitize_html_class($sort_key_raw);
						$sorts_btns_temp .= '<button class="button" data-sort-by="'. esc_attr($sort_key) .'">'. esc_html($sort_label_raw) .'</button>';
						$sorts_data      .= "'" . $sort_key . "': cgridSortValue('." . $sort_key . "'), ";
					}
				}
			}

			if ($original_order_flag == false) {
				$sorts .= '<button class="button is-checked" data-sort-by="original-order">Default</button>' . $sorts_btns_temp;
			} else {
				$sorts .= $sorts_btns_temp;
			}
		$sorts .= '</div>';
	}

	// Filter
	$filters = '';
	$filters_temp = isset($cgrid_options['cgrid_filters']) ? sanitize_textarea_field($cgrid_options['cgrid_filters']) : '';

	if (!empty($filters_temp)) {
		$filters = '<div id="cinza-grid-'.intval($grid_id).'-filters">';
			$filter_lines = preg_split("/\r\n|\n|\r/", $filters_temp);

			foreach ($filter_lines as $filter_line) {
				if (!empty($filter_line)) {

					$filter_first_split  = explode('/', $filter_line, 2);
					$filter_second_split = explode('/', isset($filter_first_split[1]) ? $filter_first_split[1] : '', 2);
					$filter_substring1   = isset($filter_first_split[0]) ? $filter_first_split[0] : '';
					$filter_substring2   = isset($filter_second_split[0]) ? $filter_second_split[0] : '';
					$filter_substring3   = isset($filter_second_split[1]) ? $filter_second_split[1] : '';

					$group_slug = sanitize_title( trim(strtolower($filter_substring2)) );

					$filters .= '<div class="cinza-grid-button-group" data-filter-group="'. esc_attr($group_slug) .'">';

						// First button
						$filters .= '<button class="button is-checked" data-filter="*">'. esc_html( trim($filter_substring2) ) .'</button>';

						// All other buttons
						$filter_buttons = explode(",", $filter_substring3);
						foreach ($filter_buttons as $filter_button) {
							$btn_label = trim($filter_button);
							if ( '' === $btn_label ) {
								continue;
							}
							$btn_class = cgrid_filter_class( $btn_label );
							$filters .= '<button class="button" data-filter=".'. esc_attr($btn_class) .'">'. esc_html($btn_label) .'</button>';
						}
					$filters .= '</div>';
				}
			}
		$filters .= '</div>';
	}

	if ($cgrid_layout == "fitrows") $cgrid_layout = "fitRows";

	$script = "<script>

	// Lay the grid out again once images have loaded. Only touch a grid the
	// ready handler below has already set up: on a fast or cached page, load
	// can fire first, and creating the grid here without its options left the
	// sort buttons with nothing to sort by.
	jQuery(window).on('load', function() {
		var grid = jQuery('#cinza-grid-".intval($grid_id)."');
		if ( grid.data('isotope') ) {
			grid.isotope('layout');
		}
	});

	jQuery(document).ready(function($) {

			// Sort by the text in an element, as a number when the text is a number
			// (prices, years, counts), so 9 comes before 10. Text sorts A to Z, ignoring capitals.
			function cgridSortValue( selector ) {
				return function( itemElem ) {
					var text = $( itemElem ).find( selector ).first().text().trim();
					var plain = text.replace( /[\s\$€£¥,%]/g, '' ); // drop spaces, currency signs, thousands commas and %
					if ( plain !== '' && /^-?\d*\.?\d+$/.test( plain ) ) {
						return parseFloat( plain );
					}
					return text.toLowerCase();
				};
			}

			// Which items the grid may show when it shows only part of them (Load more,
			// Limit items on filter). All items stay on the page; Isotope hides the rest.
			var cgridLimited   = ".intval($cgrid_limited)." === 1;
			var cgridLoadMore  = ".intval($cgrid_load_more).";
			var cgridStep      = ".intval($cgrid_load_more_step).";
			var cgridMaxFilter = ".intval($cgrid_max_filter).";
			var cgridShown     = cgridLoadMore;
			var cgridFilter    = '*';
			var cgridSort      = 'original-order';
			var gridElem       = $('#cinza-grid-".intval($grid_id)."');
			var moreWrap       = $('#cinza-grid-".intval($grid_id)."-more');
			var cgridSet       = gridElem.children('.cinza-grid-item').get();
			if ( cgridLoadMore > 0 ) {
				cgridSet = cgridSet.slice( 0, cgridLoadMore );
			}
			function cgridInSet( itemElem ) {
				return cgridSet.indexOf( itemElem || this ) !== -1;
			}

			// Items after the first ones start hidden in the HTML, so they don't flash
			// before the grid is set up. Isotope takes over hiding them from here.
			gridElem.children('.cinza-grid-later').removeClass('cinza-grid-later');

			var grid = gridElem.isotope
			({
					itemSelector: '.cinza-grid-item',
					layoutMode: '".esc_js($cgrid_layout)."',
					transitionDuration: '0.4s',
					filter: cgridLimited ? cgridInSet : '*',
					getSortData: {".$sorts_data."}
			});

			var cgridRelayoutTimer = null;
			function cgridRelayout() {
				clearTimeout( cgridRelayoutTimer );
				cgridRelayoutTimer = setTimeout( function() { grid.isotope('layout'); }, 100 );
			}

			// Work out which items to show (matching the filter, in the sort order,
			// up to the limit), lay the grid out, and update the Load more button.
			function cgridRefresh( focusNew ) {
				var iso = grid.data('isotope');
				var before = cgridSet.slice();
				var matching = iso.items.filter( function( item ) {
					return cgridFilter === '*' || $( item.element ).is( cgridFilter );
				});
				if ( cgridSort !== 'original-order' ) {
					matching = matching.slice().sort( function( a, b ) {
						var x = a.sortData[ cgridSort ], y = b.sortData[ cgridSort ];
						return x > y ? 1 : ( x < y ? -1 : 0 );
					});
				}
				var limit = cgridLoadMore > 0 ? cgridShown : matching.length;
				var capped = false;
				if ( cgridMaxFilter > 0 && cgridFilter !== '*' && limit > cgridMaxFilter ) {
					limit = cgridMaxFilter;
					capped = true;
				}
				cgridSet = matching.slice( 0, limit ).map( function( item ) { return item.element; } );

				grid.isotope({
					filter: cgridInSet,
					sortBy: cgridSort === 'original-order' ? 'original-order' : [ cgridSort, 'original-order' ]
				});

				var hasMore = cgridLoadMore > 0 && !capped && matching.length > cgridSet.length;
				if ( moreWrap.length ) {
					moreWrap.find('.cinza-grid-load-more-button').prop( 'hidden', !hasMore );
					moreWrap.find('.cinza-grid-status').text(
						'".esc_js($cgrid_status_text)."'.replace( '{shown}', cgridSet.length ).replace( '{total}', matching.length )
					);
				}

				// Images in newly shown items often load only now (lazy loading) and make
				// the item taller: lay the grid out again as each one arrives.
				var newItems = cgridSet.filter( function( el ) { return before.indexOf( el ) === -1; } );
				$( newItems ).find('img').each( function() {
					if ( !this.complete ) {
						$( this ).one( 'load', cgridRelayout );
					}
				});

				// After a click on Load more, move keyboard focus to the first new item.
				if ( focusNew ) {
					var firstNew = cgridSet.filter( function( el ) { return before.indexOf( el ) === -1; } )[0];
					if ( firstNew ) {
						setTimeout( function() {
							var target = $( firstNew ).find('a, button, input, select, textarea, [tabindex]').filter(':visible').first();
							if ( !target.length ) {
								target = $( firstNew ).attr( 'tabindex', '-1' );
							}
							target.trigger('focus');
						}, 450 );
					}
				}
			}

			if ( cgridLoadMore > 0 && moreWrap.length ) {
				cgridRefresh( false );

				moreWrap.on( 'click', '.cinza-grid-load-more-button', function() {
					cgridShown += cgridStep;
					cgridRefresh( true );
				});

				if ( ".intval($cgrid_load_more_scroll)." === 1 ) {
					// Infinite scroll: load more once the end of the grid comes near the bottom of the window.
					// A scroll that comes in while a load is still settling is kept and checked
					// once it's done, or a visitor already at the bottom of the page would get stuck.
					var cgridBusy = false, cgridPending = false;
					function cgridScrollCheck() {
						if ( moreWrap.find('.cinza-grid-load-more-button').prop('hidden') ) {
							return;
						}
						if ( cgridBusy ) {
							cgridPending = true;
							return;
						}
						if ( moreWrap[0].getBoundingClientRect().top < window.innerHeight + 200 ) {
							cgridBusy = true;
							cgridShown += cgridStep;
							cgridRefresh( false );
							setTimeout( function() {
								cgridBusy = false;
								if ( cgridPending ) {
									cgridPending = false;
									cgridScrollCheck();
								}
							}, 600 );
						}
					}
					window.addEventListener( 'scroll', cgridScrollCheck, { passive: true } );
				}
			}

			if( '".($sorts ? '1' : '')."' != '' )
			{
				// bind sort button click
				$('#cinza-grid-".intval($grid_id)."-sorts').on( 'click', 'button', function()
				{
						var sortByValue = $(this).attr('data-sort-by');
						grid.isotope('updateSortData');
						if ( cgridLimited ) {
							cgridSort = sortByValue;
							cgridRefresh( false );
						} else {
							grid.isotope({ sortBy: sortByValue });
						}
				});

				// change is-checked class on buttons
				$('#cinza-grid-".intval($grid_id)."-sorts').each( function( i, buttonGroup )
				{
						var buttonGroup = $( buttonGroup );
						buttonGroup.on( 'click', 'button', function() {
						buttonGroup.find('.is-checked').removeClass('is-checked');
						$( this ).addClass('is-checked');
						});
				});
		}

		if( '".($filters ? '1' : '')."' != '' )
		{
			// store filter for each group
			var filters = {};
			var filterButtonGroup = $('#cinza-grid-".intval($grid_id)."-filters');

			filterButtonGroup.on( 'click', '.button', function( event )
			{
				var button = $( event.currentTarget );

				// get group key
				var buttonGroup = button.parents('.cinza-grid-button-group');
				var filterGroup = buttonGroup.attr('data-filter-group');

				// set filter for group
				filters[ filterGroup ] = button.attr('data-filter');

				// combine filters
				var filterValue = concatValues( filters );

				if ( cgridLimited ) {
					// '*' is the All button; with several groups the value can be '*.cgf-red' or '**'
					cgridFilter = filterValue.replace( /\\*/g, '' ) || '*';
					cgridShown = cgridLoadMore; // a new filter starts again from the first items
					cgridRefresh( false );
				} else {
					// set filter for Isotope, which triggers the script for layout
					grid.isotope({ filter: filterValue });
				}

				// change query string in real time
				if( ".intval($cgrid_query_string)." == 1 ) {
					location.hash = 'filter=' + encodeURIComponent( filterValue.replace( /\.cgf-/g, '.' ) );
				}
			});

			// change is-checked class on buttons
			$('.cinza-grid-button-group').each( function( i, buttonGroup )
			{
				var buttonGroup = $( buttonGroup );
				buttonGroup.on( 'click', 'button', function( event )
				{
					buttonGroup.find('.is-checked').removeClass('is-checked');
					$( event.currentTarget ).addClass('is-checked');
				});
			});
		}

		// flatten object by concatenating values
		function concatValues( obj )
		{
			var value = '';
			for ( var prop in obj )
			{
				value += obj[ prop ];
			}
			return value;
		}

		// URL query string
		// Example: https://example.com/grid-page/#filter=.blue
		// Example: https://example.com/grid-page/#filter=.blue.small.scrollto-rowID

		function getHashFilter()
		{
			var matches = location.hash.match( /filter=([^&]+)/i );
			var hashFilter = matches && matches[1];
			hashFilter = hashFilter && decodeURIComponent( hashFilter );

			// Only accept class filters like .blue.small or *, anything else could run code through jQuery
			if ( hashFilter && !/^[A-Za-z0-9_.*, -]+$/.test( hashFilter ) ) {
				return null;
			}
			return hashFilter;
		}

		// Open the grid already filtered from a link like #filter=.blue.events,
		// with an optional .scrollto-elementID at the end.
		function onHashchange()
		{
			var hashFilter = getHashFilter();
			// Filter links are part of the Query string option: off means the address is ignored.
			if ( ".intval($cgrid_query_string)." != 1 || !hashFilter || typeof filterButtonGroup === 'undefined' ) {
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
				var button = filterButtonGroup.find( '[data-filter=\".cgf-' + part + '\"]' ).first();
				if ( !button.length ) {
					// Links saved from 2.1.0 and earlier wrote & as -amp- (food-amp-leisure)
					button = filterButtonGroup.find( '[data-filter=\".cgf-' + part.replace( /-amp-/g, '-' ) + '\"]' ).first();
				}
				button.click();
			});

			if ( scrollID ) {
				var target = document.getElementById( scrollID );
				if ( target ) {
					target.scrollIntoView({ behavior: 'smooth' });
				}
			}
		}
		$(window).on( 'hashchange', onHashchange );
		onHashchange();

	});
	</script>";

	// Grid items
	$grid = '<div id="cinza-grid-'.intval($grid_id).'" class="cinza-grid">';
	if ( !empty( $posts ) ){
		$debug = "";

		$item_index = 0;
		foreach ( $posts as $post ) {
			$grid_item = isset($cgrid_skin['cgrid_skin_content']) ? $cgrid_skin['cgrid_skin_content'] : '';
			$filter_classes = "";

			// Replace %date('l F j, Y')%
			$pattern_date = cgrid_skin_tag_pattern( 'date' );
			$grid_item = preg_replace_callback($pattern_date, function($matches) use ($post) {
				$date_format = $matches[1];
				return esc_html( get_the_date($date_format, $post->ID) );
			}, $grid_item);

			// Replace %meta('field_name')%
			$pattern_meta = cgrid_skin_tag_pattern( 'meta' );

			$grid_item = preg_replace_callback($pattern_meta, function($matches) use ($post) {
				$meta_field = $matches[1];

				return esc_html( get_post_meta($post->ID, $meta_field, true) );
			}, $grid_item);

			if (!empty($filters_temp)) {
				foreach ($filter_lines as $filter_line) {
					$filter_classes .= cgrid_filter_meta_replace($post, $filter_line);
				}
			}

			// Replace %tax('taxonomy_name')%
			$pattern_tax = cgrid_skin_tag_pattern( 'tax' );
			$grid_item = preg_replace_callback($pattern_tax, function($matches) use ($post) {
				$taxonomy_name = $matches[1];
				$term_list = get_the_terms($post->ID, $taxonomy_name);
				if ($term_list && !is_wp_error($term_list)) {
					$terms_array = array_map(function($term) {
						return esc_html($term->name);
					}, $term_list);
					return join(' ', $terms_array);
				} else {
					return "Invalid taxonomy.";
				}
			}, $grid_item);

			if (!empty($filters_temp)) {
				foreach ($filter_lines as $filter_line) {
					$filter_classes .= cgrid_filter_tax_replace($post, $filter_line);
				}
			}

			// Replace %taxsep('taxonomy_name')%
			$pattern_taxsep = cgrid_skin_tag_pattern( 'taxsep' );
			$grid_item = preg_replace_callback($pattern_taxsep, function($matches) use ($post) {
				$taxonomy_name = $matches[1];
				$term_list = get_the_terms($post->ID, $taxonomy_name);
				if ($term_list && !is_wp_error($term_list)) {
					$terms_array = array_map(function($term) {
						return esc_html($term->name);
					}, $term_list);
					return join(', ', $terms_array);
				} else {
					return "Invalid taxonomy.";
				}
			}, $grid_item);

			// Replace %taxurl('taxonomy_name')%
			$pattern_taxurl = cgrid_skin_tag_pattern( 'taxurl' );
			$grid_item = preg_replace_callback($pattern_taxurl, function($matches) use ($post) {
				$taxonomy_name = $matches[1];
				$term_list = get_the_terms($post->ID, $taxonomy_name);
				if ($term_list && !is_wp_error($term_list)) {
					$terms_array = array_map(function($term) use ($taxonomy_name) {
						return '<a href="' . esc_url(get_term_link($term->slug, $taxonomy_name)) . '">' . esc_html($term->name) . '</a>';
					}, $term_list);
					return join(', ', $terms_array);
				} else {
					return "Invalid taxonomy.";
				}
			}, $grid_item);

			// Replace %img('img_size')%
			$pattern_imgsize = cgrid_skin_tag_pattern( 'img' );
			$grid_item = preg_replace_callback($pattern_imgsize, function($matches) use ($post) {
				$size = $matches[1];
				return get_the_post_thumbnail($post->ID, $size);
			}, $grid_item);

			// Replace %imgurl('img_size')%
			$pattern_imgurlsize = cgrid_skin_tag_pattern( 'imgurl' );
			$grid_item = preg_replace_callback($pattern_imgurlsize, function($matches) use ($post) {
				$size = $matches[1];
				return esc_url( get_the_post_thumbnail_url($post->ID, $size) );
			}, $grid_item);

			// Replace PHP shortcode
			preg_match_all('/%\[([^\s\]]+)([^\]]*)\]%/', $grid_item, $shortcode_matches);
			foreach ($shortcode_matches[0] as $index => $shortcode_tag) {
				$shortcode_name   = $shortcode_matches[1][$index];
				// Decode quotes wp_kses encoded inside HTML attributes.
				$shortcode_params = preg_replace( '/&apos;|&#0*39;|&#[xX]0*27;/', "'", $shortcode_matches[2][$index] );
				$shortcode_output = do_shortcode("[$shortcode_name$shortcode_params id='{$post->ID}']"); // Add the post ID to the shortcode parameters
				$grid_item = str_replace($shortcode_tag, $shortcode_output, $grid_item);
			}

			// Replace easy tags
			$code1 = array(
				'%title%',
				'%url%',
				'%slug%',
				'%date%',
				'%img%',
				'%imgurl%',
				'%content%',
				'%excerpt%',
			);

			$code2 = array(
				esc_html( get_the_title($post->ID) ),
				esc_url( get_permalink($post->ID) ),
				sanitize_title( $post->post_name ),
				esc_html( get_the_date('F j, Y', $post->ID) ),
				get_the_post_thumbnail($post->ID,'full'),
				esc_url( get_the_post_thumbnail_url($post->ID,'full') ),
				wp_kses_post( wpautop( get_post_field('post_content', $post->ID) ) ),
				esc_html( get_the_excerpt($post->ID) ),
			);

			$characters = array("&amp;", "---", "/");
			$encoded_classes = str_replace($characters, '-', strtolower($filter_classes));
			if (!empty($filters_temp)) {
				$match_classes = array();
				foreach ($filter_lines as $filter_line) {
					$match_classes = array_merge( $match_classes, cgrid_filter_item_classes( $post, $filter_line ) );
				}
				if ( $match_classes ) {
					$encoded_classes .= ' ' . implode( ' ', array_unique( $match_classes ) );
				}
			}
			$later_class = ( $cgrid_load_more > 0 && $item_index >= $cgrid_load_more ) ? ' cinza-grid-later' : '';
			$item_index++;
			$grid .= '<div class="cinza-grid-item cinza-grid-'. intval($post->ID) . esc_attr($encoded_classes) . $later_class .'">'. str_replace($code1, $code2, $grid_item) .'</div>';
		}
	}
	$grid .= '</div>';

	if ( $cgrid_load_more > 0 ) {
		$grid .= '<div id="cinza-grid-'.intval($grid_id).'-more" class="cinza-grid-load-more">'
			. '<button type="button" class="button cinza-grid-load-more-button" aria-controls="cinza-grid-'.intval($grid_id).'"'. ( count( $posts ) > $cgrid_load_more ? '' : ' hidden' ) .'>'. esc_html( $cgrid_load_more_label ) .'</button>'
			. '<span class="cinza-grid-status" role="status"></span>'
			. '</div>';
	}

	// Style
	$style = "<style>";
	$style .= cgrid_css_breakpoint($grid_id, $cgrid_breakpoint_1, $cgrid_columns_1, $cgrid_full_width, $cgrid_height_1, $cgrid_spacing_1);
	$style .= cgrid_css_breakpoint($grid_id, $cgrid_breakpoint_2, $cgrid_columns_2, $cgrid_full_width, $cgrid_height_2, $cgrid_spacing_2);
	$style .= cgrid_css_breakpoint($grid_id, $cgrid_breakpoint_3, $cgrid_columns_3, $cgrid_full_width, $cgrid_height_3, $cgrid_spacing_3);
	$style .= cgrid_css_breakpoint($grid_id, $cgrid_breakpoint_4, $cgrid_columns_4, $cgrid_full_width, $cgrid_height_4, $cgrid_spacing_4);
	$style .= cgrid_css_breakpoint($grid_id, $cgrid_breakpoint_5, $cgrid_columns_5, $cgrid_full_width, $cgrid_height_5, $cgrid_spacing_5);
	$style .= "</style>";

	//return $debug . $sorts . $filters . $grid . $style . $script;
	return $sorts . $filters . $grid . $style . $script;
}

/**
 * The CSS class that ties a filter button to the grid items it shows.
 *
 * A button labeled "Sci-Fi & Fantasy", the term name "Sci-Fi &amp; Fantasy"
 * and the slug "sci-fi-fantasy" all become cgf-sci-fi-fantasy, so buttons
 * match whether they use a term's name or its slug, with any capitals,
 * spaces or punctuation. The prefix keeps values that start with a digit,
 * like years, valid as CSS classes.
 *
 * @param string $value Button label, term name or slug, or field value.
 * @return string Class, or '' when nothing is left of the value.
 */
function cgrid_filter_class( $value ) {
	$value = html_entity_decode( (string) $value, ENT_QUOTES, 'UTF-8' );
	$slug  = sanitize_html_class( sanitize_title( $value ) );
	return '' === $slug ? '' : 'cgf-' . $slug;
}

/**
 * Matching classes for one post and one line of the Filters setting.
 *
 * %tax('taxonomy')% gives a class for each term's name and slug.
 * %meta('field')% gives a class for the field's value, or for each value
 * when the field holds a list (like an ACF checkbox field).
 *
 * @param WP_Post $post        Grid item.
 * @param string  $filter_line One line of the Filters setting.
 * @return string[]
 */
function cgrid_filter_item_classes( $post, $filter_line ) {
	$classes = array();

	if ( preg_match( cgrid_skin_tag_pattern( 'tax' ), $filter_line, $m ) ) {
		$terms = get_the_terms( $post->ID, trim( $m[1] ) );
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$classes[] = cgrid_filter_class( $term->name );
				$classes[] = cgrid_filter_class( $term->slug );
			}
		}
	} elseif ( preg_match( cgrid_skin_tag_pattern( 'meta' ), $filter_line, $m ) ) {
		$values = get_post_meta( $post->ID, trim( $m[1] ), true );
		foreach ( (array) $values as $value ) {
			if ( is_scalar( $value ) ) {
				$classes[] = cgrid_filter_class( $value );
			}
		}
	}

	return array_filter( $classes );
}

function cgrid_filter_meta_replace($post, $filters_temp) {
	if (strpos($filters_temp, '%meta(') !== false) {
		$meta_start_position   = strpos($filters_temp, "%meta(");
		$meta_open_paranthesis = $meta_start_position + 5;
		$meta_close_paranthesis= $meta_start_position + strpos(substr($filters_temp, $meta_start_position, $meta_start_position+50), ")");
		$meta_code             = substr($filters_temp, $meta_start_position+1, $meta_close_paranthesis-$meta_start_position);
		$meta_code_args        = substr($filters_temp, $meta_open_paranthesis+2, $meta_close_paranthesis-$meta_open_paranthesis-3);
		$meta_formatted        = get_post_meta( $post->ID, $meta_code_args, true );
		if ( is_array( $meta_formatted ) ) { // List fields, like ACF checkboxes: these classes come from cgrid_filter_item_classes().
			return '';
		}
		// ensure valid CSS class fragment
		$meta_class            = sanitize_html_class( strtolower( preg_replace('/\s+/', '-', $meta_formatted) ) );
		return " " . $meta_class;
	}
}

function cgrid_filter_tax_replace($post, $filters_temp) {
	if (strpos($filters_temp, '%tax(') !== false) {
		$tax_start_position   = strpos($filters_temp, "%tax(");
		$tax_open_paranthesis = $tax_start_position + 5;
		$tax_close_paranthesis= $tax_start_position + strpos(substr($filters_temp, $tax_start_position, $tax_start_position+50), ")");
		$tax_code             = substr($filters_temp, $tax_start_position+1, $tax_close_paranthesis-$tax_start_position);
		$tax_code_args        = substr($filters_temp, $tax_open_paranthesis+1, $tax_close_paranthesis-$tax_open_paranthesis-2);
		$term_list            = get_the_terms( $post->ID, $tax_code_args );
		if ( $term_list && ! is_wp_error( $term_list ) ) {
			$terms_array = array();
			foreach ( $term_list as $term ) {
				// sanitize per-class
				$terms_array[] = sanitize_html_class( strtolower( preg_replace('/\s+/', '-', $term->name) ) );
			}
			$tax_formatted = join( ' ', $terms_array );
			return " " . $tax_formatted;
		}
	}
}

function cgrid_css_breakpoint($grid_id, $breakpoint, $col, $full_width, $height, $space) {
	$style = "
	@media only screen and (min-width: ". intval($breakpoint) ."px) {";

		if (boolval($full_width)) {
			if ($col == 1) {
				$style .= "
				#cinza-grid-".intval($grid_id)." {
					width: calc(100vw - 2 * ". intval($space) ."px);
					margin-left: calc(-50vw + ". intval($space) ."px);
					position: relative;
					left: 50%;
					right: 50%;
				}
				#cinza-grid-".intval($grid_id)." .cinza-grid-item {
					width: 100%;
					min-height: ". intval($height) ."px;
					margin: 0px 0px ". intval($space) ."px 0px;
				}";
			} else {
				$style .=  "
				#cinza-grid-".intval($grid_id)." {
					width: calc(100vw - ". intval($space) ."px);
					margin-left: calc(-50vw + ". intval($space) ."px / 2);
					position: relative;
					left: 50%;
					right: 50%;
				}
				#cinza-grid-".intval($grid_id)." .cinza-grid-item {
					width: calc(100% / ". intval($col) ." - ". intval($space) ."px - 0.5px); /* -0.5px to be safe */
					min-height: ". intval($height) ."px;
					margin: calc(". intval($space) ."px / 2);
				}";
			}
		} else {
			if ($col == 1) {
				$style .= "
				#cinza-grid-".intval($grid_id)." {
					width: 100%;
					margin: 0px;
				}
				#cinza-grid-".intval($grid_id)." .cinza-grid-item {
					width: 100%;
					min-height: ". intval($height) ."px;
					margin: 0px 0px ". intval($space) ."px 0px;
				}";
			} else {
				$style .=  "
				#cinza-grid-".intval($grid_id)." {
					width: calc(100% + ". intval($space) ."px);
					margin: 0 calc(-". intval($space) ."px / 2);
				}
				#cinza-grid-".intval($grid_id)." .cinza-grid-item {
					width: calc(100% / ". intval($col) ." - ". intval($space) ."px - 0.5px); /* -0.5px to be safe */
					min-height: ". intval($height) ."px;
					margin: calc(". intval($space) ."px / 2);
				}";
			}
		}
	$style .= "}";

	return $style;
}
