<?php

/**
 * Lists all the terms of a given taxonomy
 *
 * Adds the taxonomy title and a list of the terms associated with that taxonomy
 * used in custom post type templates.
 */
function wp_listings_list_terms($taxonomy) {
	$the_tax_object = get_taxonomy($taxonomy);
	$terms = get_terms($taxonomy);
	$term_list = '';

	$count = count($terms); $i=0;
	if ($count > 0) {
	    foreach ($terms as $term) {
	        $i++;
	    	$term_list .= '<li><a href="' . esc_url( site_url( $taxonomy . '/' . $term->slug ) ) . '" title="' . esc_attr( sprintf( __( 'View all post filed under %s', 'gbd' ), $term->name ) ) . '">' . esc_html( $term->name ) . ' (' . absint( $term->count ) . ')</a></li>';
	    }
		echo '<div class="' . esc_attr( $taxonomy ) . ' term-list-container">';
		echo '<h3 class="taxonomy-name">' . esc_html( $the_tax_object->label ) . '</h3>';
		echo "<ul class=\"term-list\">{$term_list}</ul>";
		echo '</div> <!-- .' . esc_html( $taxonomy ) . ' .term-list-container -->';
	}
}


/**
 * Returns true if the queried taxonomy is a taxonomy of the given post type
 */
function wp_listings_is_taxonomy_of($post_type) {
	$taxonomies = get_object_taxonomies($post_type);
	$queried_tax = get_query_var('taxonomy');

	if ( in_array($queried_tax, $taxonomies) ) {
		return true;
	}

	return false;
}

/**
 * Display navigation to next/previous listing when applicable.
 *
 * @since 0.1.0
 */
function wp_listings_post_nav() {
	// Don't print empty markup if there's nowhere to navigate.
	$previous = ( is_attachment() ) ? get_post( get_post()->post_parent ) : get_adjacent_post( false, '', true );
	$next     = get_adjacent_post( false, '', false );

	if ( ! $next && ! $previous ) {
		return;
	}

	?>
	<nav class="navigation listing-navigation" role="navigation">
		<h1 class="screen-reader-text"><?php esc_html_e( 'Listing navigation', 'wp-listings' ); ?></h1>
		<div class="nav-links">
			<?php
			if ( is_attachment() ) :
				previous_post_link( '%link', __( '<span class="meta-nav">Published In</span>%title', 'wp-listings' ) );
			else :
				previous_post_link( '%link', __( '<span class="meta-nav">Previous Listing</span>%title', 'wp-listings' ) );
				next_post_link( '%link', __( '<span class="meta-nav">Next Listing</span>%title', 'wp-listings' ) );
			endif;
			?>
		</div><!-- .nav-links -->
	</nav><!-- .navigation -->
	<?php
}


/**
 * Display navigation to next/previous set of listings when applicable.
 *
 * @since 0.1.0
 */
function wp_listings_paging_nav() {
	// Don't print empty markup if there's only one page.
	if ( $GLOBALS['wp_query']->max_num_pages < 2 ) {
		return;
	}

	$paged        = get_query_var( 'paged' ) ? intval( get_query_var( 'paged' ) ) : 1;
	$pagenum_link = html_entity_decode( get_pagenum_link() );
	$query_args   = array();
	$url_parts    = explode( '?', $pagenum_link );

	if ( isset( $url_parts[1] ) ) {
		wp_parse_str( $url_parts[1], $query_args );
	}

	$pagenum_link = remove_query_arg( array_keys( $query_args ), $pagenum_link );
	$pagenum_link = trailingslashit( $pagenum_link ) . '%_%';

	$format  = $GLOBALS['wp_rewrite']->using_index_permalinks() && ! strpos( $pagenum_link, 'index.php' ) ? 'index.php/' : '';
	$format .= $GLOBALS['wp_rewrite']->using_permalinks() ? user_trailingslashit( 'page/%#%', 'paged' ) : '?paged=%#%';

	// Set up paginated links.
	$links = paginate_links( array(
		'base'     => $pagenum_link,
		'format'   => $format,
		'total'    => $GLOBALS['wp_query']->max_num_pages,
		'current'  => $paged,
		'mid_size' => 1,
		'add_args' => array_map( 'urlencode', $query_args ),
		'prev_text' => __( '&larr; Previous', 'wp-listings' ),
		'next_text' => __( 'Next &rarr;', 'wp-listings' ),
	) );

	if ( $links ) :

	?>
	<nav class="navigation archive-listing-navigation" role="navigation">
		<h1 class="screen-reader-text"><?php esc_html_e( 'Listings navigation', 'wp-listings' ); ?></h1>
		<div class="pagination loop-pagination">
			<?php echo $links; ?>
		</div><!-- .pagination -->
	</nav><!-- .navigation -->
	<?php
	endif;
}

/**
 * Return registered image sizes.
 *
 * Return a two-dimensional array of just the additionally registered image sizes, with width, height and crop sub-keys.
 *
 * @since 1.0.1
 *
 * @global array $_wp_additional_image_sizes Additionally registered image sizes.
 *
 * @return array Two-dimensional, with width, height and crop sub-keys.
 */
function wp_listings_get_additional_image_sizes() {

	global $_wp_additional_image_sizes;

	if ( $_wp_additional_image_sizes )
		return $_wp_additional_image_sizes;

	return array();

}


/*
 * function to set column classes based on parameter
 */
function get_column_class($columns) {
    $column_class = '';

    // Max of six columns
    $columns = ( $columns > 6 ) ? 6 : (int)$columns;

    // column class
    switch ($columns) {
        case 0:
        case 1:
            $column_class = '';
            break;
        case 2:
            $column_class = 'one-half';
            break;
        case 3:
            $column_class = 'one-third';
            break;
        case 4:
            $column_class = 'one-fourth';
            break;
        case 5:
            $column_class = 'one-fifth';
            break;
        case 6:
            $column_class = 'one-sixth';
            break;
    }

    return $column_class;
}

// Advanced field helper functions

function generate_adv_field_list( $post ) {
	$adv_field_data = get_post_meta( $post->ID, '_advanced_fields', true );
	$adv_custom_options = get_option( 'wp_listings_advanced_field_display_options' );
	// Check if both are arrays.
	if ( is_array( $adv_field_data ) && is_array( $adv_custom_options ) ) {
		foreach ( $adv_field_data as $key => $value ) {
			if ( ! can_display_adv_field($key) ) {
				unset($adv_field_data[$key]);
			}
		}
	} else {
		return [];
	}

	$field_count = count( $adv_field_data );
	$col1 = array_slice( $adv_field_data, 0, (($field_count / 2) + ($field_count % 2)) );
	$col2 = array_slice( $adv_field_data, (($field_count / 2) + ($field_count % 2)), $field_count / 2 );
	return [ 'col1' => $col1, 'col2' => $col2 ];
}

function get_adv_field_display_name($adv_key) {
	$adv_custom_options = get_option( 'wp_listings_advanced_field_display_options' );
	if ( isset( $adv_custom_options[ $adv_key ] ) && '' !== $adv_custom_options[ $adv_key ]['custom_name'] ) {
		return $adv_custom_options[ $adv_key ]['custom_name'];
	}
	return $adv_key;
}

function can_display_adv_field($adv_key) {
	$adv_custom_options = get_option( 'wp_listings_advanced_field_display_options' );
	if ( isset( $adv_custom_options[ $adv_key ] ) && 'show' === $adv_custom_options[ $adv_key ]['display_field'] ) {
		return true;
	}
	return false;
}

