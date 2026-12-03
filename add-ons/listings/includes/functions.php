<?php
/**
 * Holds miscellaneous functions for use in the WP Listings plugin
 *
 */
add_image_size( 'listings-full', 1060, 9999, false );
add_image_size( 'listings', 560, 380, true );

add_filter( 'template_include', 'wp_listings_template_include' );
function wp_listings_template_include( $template ) {

	global $wp_query;

	$post_type = 'listing';

	if ( $wp_query->is_search && get_post_type() == 'listing' ) {
		if ( file_exists(get_stylesheet_directory() . '/search-' . $post_type . '.php') ) {
			$template = get_stylesheet_directory() . '/search-' . $post_type . '.php';
			return $template;
		} else {
			return dirname( __FILE__ ) . '/views/archive-' . $post_type . '.php';
		}
	}
    if ( wp_listings_is_taxonomy_of($post_type) ) {
    	if ( file_exists(get_stylesheet_directory() . '/taxonomy-' . $post_type . '.php' ) ) {
    	    return get_stylesheet_directory() . '/taxonomy-' . $post_type . '.php';
    	} elseif ( file_exists(get_stylesheet_directory() . '/archive-' . $post_type . '.php' ) ) {
        	return get_stylesheet_directory() . '/archive-' . $post_type . '.php';
        } else {
            return dirname( __FILE__ ) . '/views/archive-' . $post_type . '.php';
        }
    }

	if ( is_post_type_archive( $post_type ) ) {
		if ( file_exists(get_stylesheet_directory() . '/archive-' . $post_type . '.php') ) {
			$template = get_stylesheet_directory() . '/archive-' . $post_type . '.php';
			return $template;
		} else {
			return dirname( __FILE__ ) . '/views/archive-' . $post_type . '.php';
		}
	}

	if ( is_single() && $post_type == get_post_type() ) {

		global $post;

		$custom_template = get_post_meta( $post->ID, '_wp_post_template', true );

		/** Prevent directory traversal */
		$custom_template = str_replace( '..', '', $custom_template );

		if( ! $custom_template )
			if( file_exists(get_stylesheet_directory() . '/single-' . $post_type . '.php') )
				return $template;
			else
				return dirname( __FILE__ ) . '/views/single-' . $post_type . '.php';
		else
			if( file_exists( get_stylesheet_directory() . "/{$custom_template}" ) )
				$template = get_stylesheet_directory() . "/{$custom_template}";
			elseif( file_exists( get_template_directory() . "/{$custom_template}" ) )
				$template = get_template_directory() . "/{$custom_template}";

	}

	return $template;
}

/**
 * Controls output of default state for the state custom field if there is one set
 */
function wp_listings_get_state($post_id = null) {
	$options = get_option('plugin_wp_listings_settings');
	if ( null == $post_id ) {
		global $post;
		$post_id = $post->ID;
	}

	$state = get_post_meta($post_id, '_listing_state', true);
	if (isset($options['wp_listings_default_state'])) {
		$default_state = $options['wp_listings_default_state'];
	}

	if ( empty($default_state) ) {
		$default_state = 'ST';
	}

	if ( empty($state) ) {
		return $default_state;
	}

	return $state;
}
/**
 * Controls output of city name
 */
function wp_listings_get_city($post_id = null) {
	if ( null == $post_id ) {
		global $post;
		$post_id = $post->ID;
	}

	$city = get_post_meta($post_id, '_listing_city', true);
	if ( '' == $city ) {
		$city = 'Cityname';
	}

	return $city;
}
/**
 * Returns a listing map coordinate as a float.
 *
 * Coordinates are printed into inline JavaScript, so anything that is not a
 * plain number is rejected rather than escaped.
 *
 * @param int    $post_id  Listing post ID.
 * @param string $meta_key Either '_listing_latitude' or '_listing_longitude'.
 * @return float|null The coordinate, or null when it is missing or not numeric.
 */
function wp_listings_get_coordinate( $post_id, $meta_key ) {
	$value = trim( (string) get_post_meta( $post_id, $meta_key, true ) );
	$limit = '_listing_latitude' === $meta_key ? 90 : 180;

	return wp_listings_is_valid_coordinate( $value, $limit ) ? (float) $value : null;
}
/**
 * Sanitizes a submitted map coordinate before it is stored.
 *
 * @param mixed $value Submitted latitude or longitude.
 * @param int   $limit 90 for latitude, 180 for longitude.
 * @return string The trimmed value when it is a valid coordinate, otherwise an empty string.
 */
function wp_listings_sanitize_coordinate( $value, $limit = 180 ) {
	$value = is_scalar( $value ) ? trim( (string) $value ) : '';

	return wp_listings_is_valid_coordinate( $value, $limit ) ? $value : '';
}
/**
 * Checks that a value is a finite number within +/- $limit degrees.
 *
 * @param string $value Coordinate as text.
 * @param int    $limit 90 for latitude, 180 for longitude.
 * @return bool
 */
function wp_listings_is_valid_coordinate( $value, $limit ) {
	if ( ! is_numeric( $value ) ) {
		return false;
	}
	$number = (float) $value;

	return is_finite( $number ) && abs( $number ) <= $limit;
}
/**
 * Returns a rich-text listing field that is safe to print.
 *
 * Rich-text fields (gallery, video, map, contact form, room summaries) are
 * printed as HTML. Content written by an author who may not post unfiltered
 * HTML is filtered on output, so values stored before they were sanitized on
 * save, or written through another path, cannot run script. Video and map
 * embeds from known hosts are kept (see wp_listings_sanitize_rich_html()).
 *
 * @param WP_Post $post     Listing post.
 * @param string  $meta_key Rich-text meta key, e.g. '_listing_gallery'.
 * @return string Meta value, filtered when the author lacks unfiltered_html.
 */
function wp_listings_get_rich_meta( $post, $meta_key ) {
	$value = (string) get_post_meta( $post->ID, $meta_key, true );

	if ( '' === $value || user_can( (int) $post->post_author, 'unfiltered_html' ) ) {
		return $value;
	}

	return wp_listings_sanitize_rich_html( $value );
}
/**
 * Sanitizes rich-text listing HTML for users who cannot post unfiltered HTML.
 *
 * Allows post content plus embed iframes. Each iframe is rebuilt from its
 * parsed attributes and kept only when its src is https on an allowed embed
 * host; everything else about it, including inner content, is dropped.
 *
 * @param string $value Raw HTML.
 * @return string Sanitized HTML.
 */
function wp_listings_sanitize_rich_html( $value ) {
	$value = wp_kses( (string) $value, wp_listings_rich_meta_allowed_html() );

	return preg_replace_callback(
		'#<iframe\b([^>]*)>(?:.*?</iframe>)?#is',
		'wp_listings_rebuild_embed_iframe',
		$value
	);
}
/**
 * Rebuilds one iframe from its opening-tag attributes, or removes it.
 *
 * @param array $match preg match: [0] whole iframe, [1] opening-tag attributes.
 * @return string Clean iframe markup, or an empty string.
 */
function wp_listings_rebuild_embed_iframe( $match ) {
	$attributes = wp_kses_hair( $match[1], array( 'https' ) );
	if ( empty( $attributes['src']['value'] ) ) {
		return '';
	}

	$src    = $attributes['src']['value'];
	$scheme = wp_parse_url( $src, PHP_URL_SCHEME );
	$host   = wp_parse_url( $src, PHP_URL_HOST );
	if ( 'https' !== strtolower( (string) $scheme ) || ! in_array( strtolower( (string) $host ), wp_listings_allowed_embed_hosts(), true ) ) {
		return '';
	}

	$html = '<iframe src="' . esc_url( $src, array( 'https' ) ) . '"';
	foreach ( array( 'width', 'height', 'title', 'frameborder', 'loading', 'referrerpolicy' ) as $name ) {
		if ( isset( $attributes[ $name ]['value'] ) && '' !== $attributes[ $name ]['value'] ) {
			$html .= ' ' . $name . '="' . esc_attr( $attributes[ $name ]['value'] ) . '"';
		}
	}
	if ( isset( $attributes['allowfullscreen'] ) ) {
		$html .= ' allowfullscreen';
	}

	return $html . '></iframe>';
}
/**
 * Hosts that listing video and map embeds may load from.
 *
 * @return array Lowercase host names.
 */
function wp_listings_allowed_embed_hosts() {
	$hosts = array(
		'www.youtube.com',
		'youtube.com',
		'www.youtube-nocookie.com',
		'player.vimeo.com',
		'www.google.com',
		'maps.google.com',
		'my.matterport.com',
	);

	return array_map( 'strtolower', (array) apply_filters( 'wp_listings_allowed_embed_hosts', $hosts ) );
}
/**
 * HTML allowed in rich-text listing fields: post content plus embed iframes.
 *
 * @return array Allowed tags and attributes for wp_kses().
 */
function wp_listings_rich_meta_allowed_html() {
	$allowed           = wp_kses_allowed_html( 'post' );
	$allowed['iframe'] = array(
		'src'             => true,
		'width'           => true,
		'height'          => true,
		'title'           => true,
		'frameborder'     => true,
		'allowfullscreen' => true,
		'loading'         => true,
		'referrerpolicy'  => true,
	);

	return $allowed;
}
/**
 * Controls output of address
 */
function wp_listings_get_address($post_id = null) {
	if ( null == $post_id ) {
		global $post;
		$post_id = $post->ID;
	}

	$address = get_post_meta($post_id, '_listing_address', true);
	if ( '' == $address ) {
		$address = 'Address Unavailable';
	}

	return $address;
}
/**
 * Displays the status (active, pending, sold, for rent) of a listing
 */
function wp_listings_get_status($post_id = null, $single = 0) {
	if ( null == $post_id ) {
		global $post;
		$post_id = $post->ID;
	}

	$listing_status = wp_get_object_terms($post_id, 'status');
	if ( empty($listing_status) || is_wp_error($listing_status) ) {
		return;
	}

	$status = null;
	foreach($listing_status as $term) {
		if ( $term->name != 'Featured') {
			$status .= $term->name;
			if($single == 0) {
				return $status;
			}
			$status .= '<br />';
		}
	}

	return $status;
}
/**
 * Displays the property type (residential, condo, comemrcial, etc) of a listing
 */
function wp_listings_get_property_types($post_id = null) {
	if ( null == $post_id ) {
		global $post;
		$post_id = $post->ID;
	}

	$listing_property_types = wp_get_object_terms($post_id, 'property-types');
	if ( empty($listing_property_types) || is_wp_error($listing_property_types) ) {
		return;
	}

	foreach($listing_property_types as $type) {
		return $type->name;
	}
}
/**
 * Displays the location term of a listing
 */
function wp_listings_get_locations($post_id = null) {
	if ( null == $post_id ) {
		global $post;
		$post_id = $post->ID;
	}

	$listing_locations = wp_get_object_terms($post_id, 'locations');
	if ( empty($listing_locations) || is_wp_error($listing_locations) ) {
		return;
	}

	foreach($listing_locations as $location) {
		return $location->name;
	}
}

function wp_listings_post_number( $query ) {

	if ( !$query->is_main_query() || is_admin() || !is_post_type_archive('listing') ) {
		return;
	}

	$options = get_option('plugin_wp_listings_settings');

	$archive_posts_num = $options['wp_listings_archive_posts_num'];

	if ( empty($archive_posts_num) ) {
		$archive_posts_num = '9';
	}

	$query->query_vars['posts_per_page'] = $archive_posts_num;

}
add_action( 'pre_get_posts', 'wp_listings_post_number' );

/**
 * Add Listings to "At a glance" Dashboard widget
 */
add_filter( 'dashboard_glance_items', 'impress_listings_glance_items', 10, 1 );
function impress_listings_glance_items( $items = array() ) {

    $post_types = array( 'listing' );

    foreach( $post_types as $type ) {

        if( ! post_type_exists( $type ) ) continue;

        $num_posts = wp_count_posts( $type );

        if( $num_posts ) {

            $published = intval( $num_posts->publish );
            $post_type = get_post_type_object( $type );

            $text = _n( '%s ' . $post_type->labels->singular_name, '%s ' . $post_type->labels->name, $published, 'wp-listings' );
            $text = sprintf( $text, number_format_i18n( $published ) );

            if ( current_user_can( $post_type->cap->edit_posts ) ) {
                $items[] = sprintf( '<a class="%1$s-count" href="edit.php?post_type=%1$s">%2$s</a>', $type, $text ) . "\n";
            } else {
                $items[] = sprintf( '<span class="%1$s-count">%2$s</span>', $type, $text ) . "\n";
            }
        }
    }

    return $items;
}

/**
 * Better Jetpack Related Posts Support for Listings
 */
function wp_listings_jetpack_relatedposts( $headline ) {
  if ( is_singular( 'listing' ) ) {
    $headline = sprintf(
        '<h3 class="jp-relatedposts-headline"><em>%s</em></h3>',
        esc_html( 'Similar Listings' )
        );
  }
  return $headline;
}
add_filter( 'jetpack_relatedposts_filter_headline', 'wp_listings_jetpack_relatedposts' );

/**
 * Add Listings to Jetpack Omnisearch
 */
if ( class_exists( 'Jetpack_Omnisearch_Posts' ) ) {
	new Jetpack_Omnisearch_Posts( 'listing' );
}

/**
 * Add Listings to Jetpack sitemap
 */
add_filter( 'jetpack_sitemap_post_types', 'wp_listings_jetpack_sitemap' );
function wp_listings_jetpack_sitemap() {
	$post_types[] = 'listing';
	return $post_types;
}

/**
 * Function to return term image for use on front end
 * @param  num  $term_id the id of the term
 * @param  boolean $html    use html wrapper with wp_get_attachment_image
 * @return mixed  the image with html markup or the image id
 */
function wp_listings_term_image( $term_id, $html = true, $size = 'full' ) {
	$image_id = get_term_meta( $term_id, 'wpl_term_image', true );
	return $image_id && $html ? wp_get_attachment_image( $image_id, $size, false, array('class' => 'wp-listings-term-image') ) : $image_id;
}
