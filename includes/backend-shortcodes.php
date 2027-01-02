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

/**
 * Regex for any template tag: %title%, %meta('field')% or %[shortcode]%.
 *
 * Groups: 1 simple tag, 2 tag with an argument, 3 its argument, 4 shortcode
 * name, 5 shortcode parameters. Shortcode parameters may hold whole HTML tags
 * but not part of one, so a shortcode can't hide where an HTML tag starts.
 *
 * @return string Regex without delimiters.
 */
function cgrid_skin_any_tag_pattern() {
	$quote = "(?:'|&apos;|&#0*39;|&#[xX]0*27;)";
	return '%(?:(title|url|slug|date|img|imgurl|content|excerpt)%'
		. '|(date|meta|tax|taxsep|taxurl|img|imgurl)\\(' . $quote . '(.+?)' . $quote . '\\)%'
		. '|\\[([^\\s\\]<>]+)((?:[^\\]<]++|<[^\\]<>]*+>)*+)\\]%)';
}

/**
 * Split a grid item template into fixed HTML and tags, noting where each tag sits.
 *
 * Reads the template the way a browser does, so each tag's value can be
 * escaped for its place. Only the template is read: values are added later by
 * cgrid_render_skin() and never searched for more tags.
 *
 * Each part is one of:
 *  - a string: HTML to print as it is
 *  - array( 'match' => regex groups, 'context' => ..., 'attr' => ..., 'css' => bool,
 *    'script' => bool ): a tag. css: inside a CSS value or selector. script: inside <script>
 *  - array( 'value' => parts, 'is_url' => bool, 'unquoted' => bool, 'element' => name ): a whole
 *    attribute value, when it needs a check once it is filled in
 *
 * Contexts: text (between HTML tags), raw (script, style, textarea, title),
 * comment, name and name_part (an HTML tag's name, or more of it), tag (inside
 * an HTML tag but not in a value), quoted and unquoted (attribute values).
 *
 * @param string $skin Grid item template.
 * @return array
 */
function cgrid_parse_skin( $skin ) {
	$pattern     = '/' . cgrid_skin_any_tag_pattern() . '/A';
	$url_attrs   = array_merge( wp_kses_uri_attributes(), array( 'xlink:href' ) );
	$parts       = array();
	$html        = '';
	$context     = 'text';
	$attr        = '';     // Name of the current attribute.
	$attr_ended  = false;  // Whitespace was found after the attribute name.
	$quote       = '';
	$value_start = 0;      // Index in $parts of the current attribute value.
	$raw_element = '';     // Element whose content is raw text, like script.
	$comment_end = '';
	$element     = '';     // Name of the current HTML tag, '' when a template tag is part of it.
	$before      = '';     // Text before this point in the current attribute value, script or style (those two start with the >).
	$length      = strlen( $skin );
	$i           = 0;

	// Group the parts of a finished attribute value that needs a check later.
	$end_value = function() use ( &$parts, &$html, &$attr, &$value_start, &$context, &$element, $url_attrs ) {
		if ( '' !== $html ) {
			$parts[] = $html;
			$html    = '';
		}
		// A name can start with a template tag whose value is empty, like %meta('x')%href.
		$attr     = strtolower( substr( $attr, (int) strrpos( '%' . $attr, '%' ) ) );
		$value    = array_slice( $parts, $value_start );
		$is_url   = in_array( $attr, $url_attrs, true );
		$unquoted = 'unquoted' === $context;
		if ( ( $is_url || $unquoted ) && array_filter( $value, 'is_array' ) ) {
			$group = array(
				'value'    => $value,
				'is_url'   => $is_url,
				'unquoted' => $unquoted,
				'element'  => $element,
			);
			array_splice( $parts, $value_start, count( $value ), array( $group ) );
		}
		$attr = '';
	};

	while ( $i < $length ) {
		$char = $skin[ $i ];

		// The start of an attribute value.
		if ( 'value' === $context && false === strpos( " \t\n\r\f>", $char ) ) {
			$before = '';
			if ( '' !== $html ) {
				$parts[] = $html;
				$html    = '';
			}
			if ( '"' === $char || "'" === $char ) {
				$parts[]     = $char;
				$value_start = count( $parts );
				$quote       = $char;
				$context     = 'quoted';
				$i++;
				continue;
			}
			$value_start = count( $parts );
			$context     = 'unquoted';
		}

		// A template tag.
		if ( '%' === $char && preg_match( $pattern, $skin, $match, 0, $i ) ) {
			if ( 'text' === $context && ( '<' === substr( $html, -1 ) || '</' === substr( $html, -2 ) ) ) {
				$context     = 'name'; // Like <%meta('element')% class="...">.
				$element     = '';
				$attr        = '';
				$raw_element = '';
			}
			if ( '' !== $html ) {
				$parts[] = $html;
				$html    = '';
			}
			$attr_name = strtolower( substr( $attr, (int) strrpos( '%' . $attr, '%' ) ) );
			$in_css    = 'raw' === $context ? 'style' === strtolower( $raw_element ) : ( 'style' === $attr_name && in_array( $context, array( 'quoted', 'unquoted' ), true ) );
			$parts[]   = array(
				'match'   => $match,
				'context' => $context,
				'attr'    => $attr_name,
				// A tag where a CSS rule or declaration starts, like style="%meta('css')%", may hold whole declarations.
				'css'     => $in_css && ! preg_match( '/(?:^>?|[;{}]|\*\/)\s*$/D', $before ),
				'script'  => 'raw' === $context && 'script' === strtolower( $raw_element ),
			);
			$before   .= '%';
			if ( 'name' === $context ) {
				$context = 'name_part'; // The name goes on until a space, / or >.
			} elseif ( 'tag' === $context ) {
				$attr       = $attr_ended ? '%' : $attr . '%';
				$attr_ended = false;
			}
			$i += strlen( $match[0] );
			continue;
		}

		switch ( $context ) {
			case 'text':
				if ( '<' !== $char ) {
					break;
				}
				if ( preg_match( '/<!--(-?>)?/A', $skin, $match, 0, $i ) ) {
					$html .= $match[0];
					$i    += strlen( $match[0] );
					if ( ! isset( $match[1] ) ) {
						$context     = 'comment';
						$comment_end = '/--!?>/A';
					}
					continue 2;
				}
				if ( preg_match( '/<(\/?)([a-z][^\s\/>%]*)/Ai', $skin, $match, 0, $i ) ) {
					$html       .= $match[0];
					$i          += strlen( $match[0] );
					$context     = ( $i < $length && '%' === $skin[ $i ] ) ? 'name_part' : 'tag'; // Like <h%meta('level')%>.
					$attr        = '';
					$element     = 'tag' === $context ? strtolower( $match[2] ) : '';
					$raw_element = ( '' === $match[1] && in_array( strtolower( $match[2] ), array( 'script', 'style', 'textarea', 'title' ), true ) ) ? $match[2] : '';
					continue 2;
				}
				if ( preg_match( '/<[!?]|<\/[^%]/A', $skin, $match, 0, $i ) ) {
					$context     = 'comment';
					$comment_end = '/>/A';
					$html       .= $char;
					$i++;
					continue 2;
				}
				break;

			case 'raw':
				if ( '<' === $char && preg_match( '/<\/' . $raw_element . '[\s\/>]/Ai', $skin, $match, 0, $i ) ) {
					$context = 'text';
					continue 2;
				}
				break;

			case 'comment':
				if ( preg_match( $comment_end, $skin, $match, 0, $i ) ) {
					$html   .= $match[0];
					$i      += strlen( $match[0] );
					$context = 'text';
					continue 2;
				}
				break;

			case 'name_part':
				if ( false !== strpos( " \t\n\r\f/>", $char ) ) {
					$context = 'tag';
					continue 2;
				}
				break;

			case 'tag':
			case 'value':
				if ( '>' === $char ) {
					$context = '' !== $raw_element ? 'raw' : 'text';
					$attr    = '';
					$before  = '';
				} elseif ( 'value' === $context ) {
					break; // Whitespace before the value.
				} elseif ( '=' === $char && '' !== $attr ) {
					$context = 'value';
				} elseif ( '/' === $char ) {
					$attr = '';
				} elseif ( false !== strpos( " \t\n\r\f", $char ) ) {
					$attr_ended = true;
				} else {
					$attr       = $attr_ended ? $char : $attr . $char;
					$attr_ended = false;
				}
				break;

			case 'quoted':
				if ( $quote === $char ) {
					$end_value();
					$context    = 'tag';
					$attr_ended = false;
				}
				break;

			case 'unquoted':
				if ( false !== strpos( " \t\n\r\f>", $char ) ) {
					$end_value();
					$context    = 'tag';
					$attr_ended = false;
					continue 2;
				}
				if ( '"' === $char || "'" === $char ) {
					$html .= '"' === $char ? '&quot;' : '&#039;'; // Never the start of a quoted value.
					$i++;
					continue 2;
				}
				break;
		}

		$html   .= $char;
		$before .= $char;
		$i++;
	}

	if ( 'quoted' === $context || 'unquoted' === $context ) {
		$end_value();
	}
	if ( '' !== $html ) {
		$parts[] = $html;
	}

	return $parts;
}

/**
 * Fill in a parsed template for one post.
 *
 * @param array   $parts        Parts from cgrid_parse_skin().
 * @param WP_Post $post         Grid item.
 * @param bool    $allow_hidden Whether %meta()% may show hidden fields, see cgrid_allow_hidden_fields().
 * @return string
 */
function cgrid_render_skin( $parts, $post, $allow_hidden = false ) {
	$output = '';
	foreach ( $parts as $part ) {
		if ( is_string( $part ) ) {
			$output .= $part;
		} elseif ( isset( $part['value'] ) ) {
			$value = cgrid_render_skin( $part['value'], $post, $allow_hidden );
			if ( $part['is_url'] ) {
				$value = cgrid_skin_check_url( $part['value'], $value, $part['element'] );
			}
			// An empty value without quotes would take the next attribute as its value.
			$output .= ( $part['unquoted'] && '' === $value ) ? '""' : $value;
		} else {
			list( $type, $value ) = cgrid_skin_tag_value( $part['match'], $post, $part['context'], $allow_hidden );
			if ( 'shortcode' !== $type && $part['css'] ) {
				$value = cgrid_skin_css_value( $value );
			} elseif ( 'shortcode' !== $type && $part['script'] ) {
				$value = cgrid_skin_script_value( 'html' === $type ? esc_attr( $value ) : $value );
			}
			$output .= cgrid_skin_escape( $value, $type, $part['context'], $part['attr'] );
		}
	}
	return $output;
}

/**
 * The value of one template tag, safe to print between HTML tags.
 *
 * @param array   $match        Groups from cgrid_skin_any_tag_pattern().
 * @param WP_Post $post         Grid item.
 * @param string  $context      Context from cgrid_parse_skin().
 * @param bool    $allow_hidden Whether %meta()% may show hidden fields.
 * @return array Type (text, html or shortcode) and value.
 */
function cgrid_skin_tag_value( $match, $post, $context = 'text', $allow_hidden = false ) {

	// %[shortcode]%
	if ( isset( $match[4] ) ) {
		// Decode quotes wp_kses encoded inside HTML attributes.
		$params = preg_replace( '/&apos;|&#0*39;|&#[xX]0*27;/', "'", $match[5] );
		// Tags in the parameters. Brackets are encoded so a value can't end the shortcode,
		// and = where the shortcode prints attributes, so a value can't add one.
		$search  = 'tag' === $context ? array( '[', ']', '=' ) : array( '[', ']' );
		$replace = 'tag' === $context ? array( '&#91;', '&#93;', '&#61;' ) : array( '&#91;', '&#93;' );
		$params  = preg_replace_callback( '/' . cgrid_skin_any_tag_pattern() . '/', function( $param_match ) use ( $post, $search, $replace, $allow_hidden ) {
			list( , $value ) = cgrid_skin_tag_value( $param_match, $post, 'text', $allow_hidden );
			return str_replace( $search, $replace, esc_attr( $value ) );
		}, $params );
		return array( 'shortcode', do_shortcode( "[{$match[4]}{$params} id='{$post->ID}']" ) ); // Add the post ID to the shortcode parameters
	}

	// %name('argument')%
	if ( isset( $match[2] ) && '' !== $match[2] ) {
		$argument = $match[3];
		switch ( $match[2] ) {
			case 'date':
				return array( 'text', esc_html( get_the_date( $argument, $post->ID ) ) );
			case 'meta':
				return array( 'text', esc_html( cgrid_meta_text( cgrid_get_field( $post->ID, $argument, $allow_hidden ) ) ) );
			case 'img':
				return array( 'html', get_the_post_thumbnail( $post->ID, $argument ) );
			case 'imgurl':
				return array( 'text', esc_url( get_the_post_thumbnail_url( $post->ID, $argument ) ) );
		}

		// tax, taxsep and taxurl
		$term_list = get_the_terms( $post->ID, $argument );
		if ( is_wp_error( $term_list ) ) {
			return array( 'text', 'Invalid taxonomy.' ); // No taxonomy has this name.
		}
		if ( ! $term_list ) {
			return array( 'text', '' );
		}
		$terms_array = array();
		foreach ( $term_list as $term ) {
			$name          = esc_html( $term->name );
			$terms_array[] = 'taxurl' === $match[2] ? '<a href="' . esc_url( get_term_link( $term->slug, $argument ) ) . '">' . $name . '</a>' : $name;
		}
		return array( 'taxurl' === $match[2] ? 'html' : 'text', join( 'tax' === $match[2] ? ' ' : ', ', $terms_array ) );
	}

	// %name%
	switch ( $match[1] ) {
		case 'title':
			return array( 'text', esc_html( get_the_title( $post->ID ) ) );
		case 'url':
			return array( 'text', esc_url( get_permalink( $post->ID ) ) );
		case 'slug':
			return array( 'text', sanitize_title( $post->post_name ) );
		case 'date':
			return array( 'text', esc_html( get_the_date( 'F j, Y', $post->ID ) ) );
		case 'img':
			return array( 'html', get_the_post_thumbnail( $post->ID, 'full' ) );
		case 'imgurl':
			return array( 'text', esc_url( get_the_post_thumbnail_url( $post->ID, 'full' ) ) );
		case 'content':
			if ( post_password_required( $post ) ) {
				return array( 'html', '' ); // Empty until the visitor enters the post's password.
			}
			return array( 'html', wp_kses_post( wpautop( get_post_field( 'post_content', $post->ID ) ) ) );
		case 'excerpt':
			return array( 'text', esc_html( get_the_excerpt( $post->ID ) ) );
	}
	return array( 'text', '' );
}

/**
 * Escape a tag's value for the place it has in the template.
 *
 * esc_attr() doesn't encode entities twice, so values that are already
 * escaped come out unchanged.
 *
 * @param string $value   Value from cgrid_skin_tag_value().
 * @param string $type    text, html or shortcode.
 * @param string $context Context from cgrid_parse_skin().
 * @param string $attr    Attribute name in lowercase, if any.
 * @return string
 */
function cgrid_skin_escape( $value, $type, $context, $attr ) {
	switch ( $context ) {
		case 'text':
			return $value;

		case 'raw':
			return 'html' === $type ? esc_attr( $value ) : $value;

		case 'comment':
			return ' ' . str_replace( '-', '_', esc_attr( $value ) ) . ' '; // Can't end the comment.

		case 'name':
			$allowed = wp_kses_allowed_html( 'post' );
			return isset( $allowed[ strtolower( $value ) ] ) && 'textarea' !== strtolower( $value ) ? $value : 'span';

		case 'name_part':
			return preg_replace( '/[^A-Za-z0-9-]/', '', $value );

		case 'tag':
			// A shortcode may print whole attributes. A post's value may not.
			return 'shortcode' === $type ? $value : str_replace( '=', '', esc_attr( $value ) );
	}

	// The page in srcdoc is read as HTML again, so entities need encoding once more.
	if ( 'srcdoc' === $attr && 'shortcode' !== $type ) {
		return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8', true );
	}

	// Event handlers, like onclick="show('%title%')": also escape for a JavaScript string.
	if ( 'shortcode' !== $type && 0 === strpos( $attr, 'on' ) ) {
		$value = html_entity_decode( $value, ENT_QUOTES, 'UTF-8' );
		$value = substr( wp_json_encode( $value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), 1, -1 );
		$value = strtr( $value, array( '`' => '\u0060', '$' => '\u0024' ) ); // Can't end a `template string` or run code in one.
	}

	$value = esc_attr( $value );

	if ( 'unquoted' === $context ) {
		$value = strtr( $value, array(
			' '  => '&#32;',
			"\t" => '&#9;',
			"\n" => '&#10;',
			"\r" => '&#13;',
			"\f" => '&#12;',
			'='  => '&#61;',
			'`'  => '&#96;',
		) );
	}

	return $value;
}

/**
 * Make a value safe inside a JavaScript or JSON string in a <script>.
 *
 * Quotes, < and > are already encoded as HTML entities.
 *
 * @param string $value Value from cgrid_skin_tag_value().
 * @return string
 */
function cgrid_skin_script_value( $value ) {
	return strtr( $value, array(
		'\\' => '\\\\',
		'`'  => '\u0060',
		'$'  => '\u0024',
		"\n" => '\n',
		"\r" => '\r',
	) );
}

/**
 * Keep a value inside the one CSS value or selector it is used in, like
 * style="color: %meta('color')%": it can't add more declarations or rules.
 *
 * @param string $value Value from cgrid_skin_tag_value().
 * @return string
 */
function cgrid_skin_css_value( $value ) {
	$value = html_entity_decode( $value, ENT_QUOTES, 'UTF-8' ); // Entities end with a ; too.
	$value = str_replace( array( ';', '{', '}' ), '', $value );
	$value = str_replace( array( '/*', '*/' ), ' ', $value );
	$value = preg_replace( '/\\\\+$/D', '', $value ); // A last \ would escape what follows.
	return esc_html( $value );
}

/**
 * Block unsafe schemes, like javascript:, that a post's value brings into a
 * link or source attribute. A scheme typed in the template itself is kept.
 *
 * @param array  $parts   Parts of the attribute's value.
 * @param string $value   The value, filled in and escaped.
 * @param string $element HTML tag the attribute is on.
 * @return string The value, or '#' when its scheme isn't allowed.
 */
function cgrid_skin_check_url( $parts, $value, $element = '' ) {
	$start = is_string( $parts[0] ) ? html_entity_decode( $parts[0], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
	if ( preg_match( '/[:\/?#]/', $start ) ) {
		return $value;
	}

	// Browsers ignore control characters and spaces around a scheme.
	$plain = preg_replace( '/[\x00-\x20]+/', '', html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	if ( preg_match( '/^([a-z][a-z0-9+.\-]*):/i', $plain, $match )
		&& ! in_array( strtolower( $match[1] ), wp_allowed_protocols(), true )
		// An image in a data: link is safe as an image, but an SVG can run scripts in a frame.
		&& ! ( in_array( $element, array( 'img', 'source', 'video', 'input', 'image' ), true ) && preg_match( '/^data:image\//i', $plain ) ) ) {
		return '#';
	}

	return $value;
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
	$grid    = $grid_id > 0 ? get_post( $grid_id ) : null;

	// Shortcode validation
	if ( ! $grid || 'cinza_grid' !== $grid->post_type ) {
		return "<p class='cgrid-error'>ERROR: Please enter a valid Cinza Grid ID.</p>";
	}
	if ( 'trash' === $grid->post_status ) {
		return "<p class='cgrid-error'>ERROR: The Cinza Grid does not exist or has been deleted.</p>";
	}
	if ( 'publish' !== $grid->post_status ) {
		return "<p class='cgrid-error'>ERROR: This Cinza Grid is not published yet.</p>";
	}
	$cgrid_options = get_post_meta( $grid_id, '_cgrid_options', true );
	if ( empty( $cgrid_options ) || ! is_array( $cgrid_options ) ) {
		return "<p class='cgrid-error'>ERROR: Please enter a valid Cinza Grid ID.</p>";
	}

	// A grid inside one of its own items would never end.
	static $rendering = array();
	if ( isset( $rendering[ $grid_id ] ) ) {
		return '';
	}
	$rendering[ $grid_id ] = true;
	try {
		return cgrid_render_grid( $grid_id, $cgrid_options );
	} finally {
		unset( $rendering[ $grid_id ] );
	}
}

/**
 * Post types a grid can show: posts, pages and public custom post types.
 *
 * @return string[]
 */
function cgrid_post_types() {
	$post_types = array_merge( array( 'post', 'page' ), array_values( get_post_types( array( 'public' => true, '_builtin' => false ) ) ) );
	$post_types = array_filter( $post_types, function( $post_type ) {
		return 0 !== strpos( $post_type, 'cinza_' ) && 0 !== strpos( $post_type, 'wpb_' );
	} );

	/**
	 * Filters the post types a grid can show. Every published post of these
	 * types can be shown by anyone who can make a grid.
	 *
	 * @since 2.4.1
	 * @param string[] $post_types Post type names.
	 */
	return array_values( (array) apply_filters( 'cgrid_post_types', $post_types ) );
}

/**
 * Whether a grid may use hidden custom fields (names that start with _).
 *
 * They can hold private data, so only when the person who made the grid and
 * the one who last saved it can both edit other people's posts (Editors and
 * Administrators). Author 0 is a grid made by a script, such as WP-CLI, not by
 * a user: WordPress records the ID of anyone who is logged in.
 *
 * @param int $grid_id Grid.
 * @return bool
 */
function cgrid_allow_hidden_fields( $grid_id ) {
	// Grids last saved before 2.4.1 have only WordPress's own record of who did.
	$saved_by = get_post_meta( $grid_id, '_cgrid_saved_by', true );
	if ( '' === $saved_by ) {
		$saved_by = get_post_meta( $grid_id, '_edit_last', true );
	}

	$author = (int) get_post_field( 'post_author', $grid_id );
	$allow  = ( 0 === $author || user_can( $author, 'edit_others_posts' ) )
		&& ( '' === $saved_by || user_can( (int) $saved_by, 'edit_others_posts' ) );

	/**
	 * Filters whether a grid may use hidden custom fields.
	 *
	 * @since 2.4.1
	 * @param bool $allow   Whether it may.
	 * @param int  $grid_id Grid.
	 */
	return (bool) apply_filters( 'cgrid_allow_hidden_fields', $allow, $grid_id );
}

/**
 * A custom field's value, or '' for a hidden field the grid may not use.
 *
 * @param int    $post_id      Grid item.
 * @param string $key          Field name.
 * @param bool   $allow_hidden See cgrid_allow_hidden_fields().
 * @return mixed
 */
function cgrid_get_field( $post_id, $key, $allow_hidden ) {
	if ( ! $key || ( ! $allow_hidden && is_protected_meta( $key, 'post' ) ) ) {
		return '';
	}
	return get_post_meta( $post_id, $key, true );
}

/**
 * A custom field's value as text.
 *
 * A list (like an ACF checkbox field) becomes its values separated by commas.
 * Objects that can't be printed are left out.
 *
 * @param mixed $value Value from cgrid_get_field().
 * @return string
 */
function cgrid_meta_text( $value ) {
	if ( is_array( $value ) ) {
		$values = array_map( 'cgrid_meta_text', $value );
		return implode( ', ', array_filter( $values, 'strlen' ) );
	}
	if ( is_object( $value ) ) {
		return method_exists( $value, '__toString' ) ? (string) $value : '';
	}
	return (string) $value;
}

/**
 * Print one grid. cgrid_shortcode() has checked that it may be shown.
 *
 * @param int   $grid_id       Grid.
 * @param array $cgrid_options Its settings.
 * @return string
 */
function cgrid_render_grid( $grid_id, $cgrid_options ) {

	$cgrid_skin   = get_post_meta( $grid_id, '_cgrid_skin', true );
	$allow_hidden = cgrid_allow_hidden_fields( $grid_id );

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

	// The setting is saved as id, but WordPress only knows ID and would order by date.
	if ( 'id' === $cgrid_orderby ) {
		$cgrid_orderby = 'ID';
	}

	// Saved settings can name any post type, so check it here too.
	if ( ! in_array( $cgrid_posttype, cgrid_post_types(), true ) ) {
		return "<p class='cgrid-error'>ERROR: This Cinza Grid's post type is not available.</p>";
	}

	// The order would give away something about a hidden field's values.
	if ( ! $allow_hidden && '' !== $cgrid_orderby_meta && is_protected_meta( $cgrid_orderby_meta, 'post' ) ) {
		$cgrid_orderby      = 'date';
		$cgrid_orderby_meta = '';
	}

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
	$sort_keys = array();

	if (!empty($cgrid_sorting)) {
		$sorts .= '<div id="cinza-grid-'.intval($grid_id).'-sorts" class="cinza-grid-button-group" role="group" aria-label="'. esc_attr__( 'Sort', 'cinza-grid' ) .'">';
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
						$sorts_btns_temp .= '<button class="button is-checked" aria-pressed="true" data-sort-by="original-order">'. esc_html($sort_label_raw) .'</button>';
						$original_order_flag = true;
					} else {
						$sort_key = sanitize_html_class($sort_key_raw);
						$sorts_btns_temp .= '<button class="button" aria-pressed="false" data-sort-by="'. esc_attr($sort_key) .'">'. esc_html($sort_label_raw) .'</button>';
						if ( '' !== $sort_key ) {
							$sort_keys[] = $sort_key;
						}
					}
				}
			}

			if ($original_order_flag == false) {
				$sorts .= '<button class="button is-checked" aria-pressed="true" data-sort-by="original-order">Default</button>' . $sorts_btns_temp;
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

					$filters .= '<div class="cinza-grid-button-group" role="group" aria-label="'. esc_attr( trim($filter_substring2) ) .'" data-filter-group="'. esc_attr($group_slug) .'">';

						// First button
						$filters .= '<button class="button is-checked" aria-pressed="true" data-filter="*">'. esc_html( trim($filter_substring2) ) .'</button>';

						// All other buttons
						$filter_buttons = explode(",", $filter_substring3);
						foreach ($filter_buttons as $filter_button) {
							$btn_label = trim($filter_button);
							if ( '' === $btn_label ) {
								continue;
							}
							$btn_class = cgrid_filter_class( $btn_label );
							if ( '' === $btn_class ) {
								continue;
							}
							$filters .= '<button class="button" aria-pressed="false" data-filter=".'. esc_attr($btn_class) .'">'. esc_html($btn_label) .'</button>';
						}
					$filters .= '</div>';
				}
			}
		$filters .= '</div>';
	}

	if ($cgrid_layout == "fitrows") $cgrid_layout = "fitRows";

	// Settings for assets/js/frontend-script.js, which sets the grid up. The
	// code isn't printed with the grid: block themes run wptexturize over the
	// finished page, and that broke printed scripts (2.2.0 and 2.3.0).
	$cgrid_config = array(
		'layout'      => $cgrid_layout,
		'limited'     => (bool) $cgrid_limited,
		'loadMore'    => intval( $cgrid_load_more ),
		'step'        => intval( $cgrid_load_more_step ),
		'scroll'      => (bool) $cgrid_load_more_scroll,
		'maxFilter'   => intval( $cgrid_max_filter ),
		'queryString' => ( 1 === intval( $cgrid_query_string ) ),
		'statusText'  => $cgrid_status_text,
		'sorts'       => $sort_keys,
	);
	wp_enqueue_script( 'cgrid-frontend' );

	// Grid items
	$grid = '<div id="cinza-grid-'.intval($grid_id).'" class="cinza-grid cinza-grid-pending" data-cgrid="'. esc_attr( wp_json_encode( $cgrid_config ) ) .'">';
	if ( !empty( $posts ) ){
		$debug = "";

		$skin_content = isset($cgrid_skin['cgrid_skin_content']) ? (string) $cgrid_skin['cgrid_skin_content'] : '';
		$skin_parts   = cgrid_parse_skin( $skin_content );

		// Load every featured image's data at once, instead of with separate queries for each item.
		if ( false !== strpos( $skin_content, '%img' ) ) {
			$thumbnail_query        = new WP_Query();
			$thumbnail_query->posts = $posts;
			update_post_thumbnail_cache( $thumbnail_query );
		}

		$item_index = 0;

		// Photos in the first two rows load with the page; the rest wait until they come near
		// the window (since 2.4.0). The rows are counted at the widest breakpoint.
		$eager_items = 2 * max( 1, intval($cgrid_columns_1), intval($cgrid_columns_2), intval($cgrid_columns_3), intval($cgrid_columns_4), intval($cgrid_columns_5) );
		$eager_items = max( 0, intval( apply_filters( 'cgrid_eager_items', $eager_items, $grid_id ) ) );
		foreach ( $posts as $post ) {
			$filter_classes = "";

			if (!empty($filters_temp)) {
				foreach ($filter_lines as $filter_line) {
					$filter_classes .= cgrid_filter_meta_replace($post, $filter_line, $allow_hidden);
				}
				foreach ($filter_lines as $filter_line) {
					$filter_classes .= cgrid_filter_tax_replace($post, $filter_line);
				}
			}

			$characters = array("&amp;", "---", "/");
			$encoded_classes = str_replace($characters, '-', strtolower($filter_classes));
			if (!empty($filters_temp)) {
				$match_classes = array();
				foreach ($filter_lines as $filter_line) {
					$match_classes = array_merge( $match_classes, cgrid_filter_item_classes( $post, $filter_line, $allow_hidden ) );
				}
				if ( $match_classes ) {
					$encoded_classes .= ' ' . implode( ' ', array_unique( $match_classes ) );
				}
			}
			$later_class = ( $cgrid_load_more > 0 && $item_index >= $cgrid_load_more ) ? ' cinza-grid-later' : '';
			$item_html = cgrid_render_skin( $skin_parts, $post, $allow_hidden );
			if ( $item_index >= $eager_items ) {
				$item_html = cgrid_lazy_images( $item_html );
			}
			$item_index++;
			$grid .= '<div class="cinza-grid-item cinza-grid-'. intval($post->ID) . esc_attr($encoded_classes) . $later_class .'">'. $item_html .'</div>';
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
	return $sorts . $filters . $grid . $style;
}

/**
 * Add loading="lazy" to the images in a grid item that don't say how to load.
 *
 * Only images with a width and a height: without them the browser can't keep their space free,
 * and the page would jump as they load (%imgurl% in a skin's own <img> tag, usually).
 *
 * @param string $html Grid item.
 * @return string
 */
function cgrid_lazy_images( $html ) {
	// Every tag is read whole, with its attribute values, so a > inside one (an alt text) doesn't
	// end the tag and an <img> written inside one (a data attribute) isn't taken for an image.
	// The same goes for comments and for elements that hold plain text.
	$pattern = '/<!--.*?-->|<(script|style|textarea|title)\b.*?<\/\1\s*>|<[a-z](?:[^>"\']|"[^"]*"|\'[^\']*\')*+>/is';
	$lazy    = preg_replace_callback( $pattern, function( $match ) {
		if ( ! preg_match( '/^<img\b/i', $match[0] ) ) {
			return $match[0];
		}
		$names = preg_replace( '/"[^"]*"|\'[^\']*\'/', '', $match[0] );
		if ( preg_match( '/\s(loading|fetchpriority)\s*=/i', $names ) ) {
			return $match[0];
		}
		if ( ! preg_match( '/\swidth\s*=/i', $names ) || ! preg_match( '/\sheight\s*=/i', $names ) ) {
			return $match[0];
		}
		return '<img loading="lazy"' . substr( $match[0], 4 );
	}, $html );
	return null === $lazy ? $html : $lazy;
}

/**
 * The CSS class that ties a filter button to the grid items it shows.
 *
 * A button labeled "Sci-Fi & Fantasy", the term name "Sci-Fi &amp; Fantasy"
 * and the slug "sci-fi-fantasy" all become cgf-sci-fi-fantasy, so buttons
 * match whether they use a term's name or its slug, with any capitals,
 * spaces or punctuation. The prefix keeps values that start with a digit,
 * like years, valid as CSS classes. Letters of any language are kept
 * (since 2.4.2): "Новости" becomes cgf-новости.
 *
 * @param string $value Button label, term name or slug, or field value.
 * @return string Class, or '' when nothing is left of the value.
 */
function cgrid_filter_class( $value ) {
	$value = html_entity_decode( (string) $value, ENT_QUOTES, 'UTF-8' );
	$title = rawurldecode( sanitize_title( $value ) ); // WordPress writes other alphabets as %d0%bd.
	$slug  = preg_replace( '/[^A-Za-z0-9_\x{80}-\x{FFFF}-]|[\p{Z}\p{C}]/u', '', $title );
	if ( null === $slug ) { // Not valid UTF-8.
		$slug = sanitize_html_class( sanitize_title( $value ) );
	}
	if ( '' === $slug && '' !== trim( $value ) ) {
		$slug = 'x' . substr( md5( trim( $value ) ), 0, 8 ); // Only symbols, like "+" or an emoji.
	}
	return '' === $slug ? '' : 'cgf-' . $slug;
}

/**
 * Matching classes for one post and one line of the Filters setting.
 *
 * %tax('taxonomy')% gives a class for each term's name and slug.
 * %meta('field')% gives a class for the field's value, or for each value
 * when the field holds a list (like an ACF checkbox field).
 *
 * @param WP_Post $post         Grid item.
 * @param string  $filter_line  One line of the Filters setting.
 * @param bool    $allow_hidden Whether hidden fields may be used.
 * @return string[]
 */
function cgrid_filter_item_classes( $post, $filter_line, $allow_hidden = false ) {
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
		$values = cgrid_get_field( $post->ID, trim( $m[1] ), $allow_hidden );
		foreach ( (array) $values as $value ) {
			if ( is_scalar( $value ) ) {
				$classes[] = cgrid_filter_class( $value );
			}
		}
	}

	return array_filter( $classes );
}

function cgrid_filter_meta_replace($post, $filters_temp, $allow_hidden = false) {
	if (strpos($filters_temp, '%meta(') !== false) {
		$meta_start_position   = strpos($filters_temp, "%meta(");
		$meta_open_paranthesis = $meta_start_position + 5;
		$meta_close_paranthesis= $meta_start_position + strpos(substr($filters_temp, $meta_start_position, $meta_start_position+50), ")");
		$meta_code             = substr($filters_temp, $meta_start_position+1, $meta_close_paranthesis-$meta_start_position);
		$meta_code_args        = substr($filters_temp, $meta_open_paranthesis+2, $meta_close_paranthesis-$meta_open_paranthesis-3);
		$meta_formatted        = cgrid_get_field( $post->ID, $meta_code_args, $allow_hidden );
		if ( is_array( $meta_formatted ) ) { // List fields, like ACF checkboxes: these classes come from cgrid_filter_item_classes().
			return '';
		}
		// ensure valid CSS class fragment
		$meta_class            = sanitize_html_class( strtolower( preg_replace('/\s+/', '-', cgrid_meta_text( $meta_formatted ) ) ) );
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
	$col   = max( 1, intval( $col ) );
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
