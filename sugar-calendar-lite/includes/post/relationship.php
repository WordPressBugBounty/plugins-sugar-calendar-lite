<?php
/**
 * Sugar Calendar Post Relationships
 *
 * @package Plugins/Site/Events/Hooks
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || exit;

/** Posts *********************************************************************/

/**
 * Transition event statuses when a post of the primary type also updates.
 *
 * @since 2.0.0
 */
function sugar_calendar_transition_post_status( $new_status = '', $old_status = '', $post = false ) {

	// Get the post type being transitioned
	$post_type = get_post_type( $post );

	// Bail if no known post type
	if ( empty( $post_type ) ) {
		return;
	}

	// Bail if not supported post type
	if ( ! in_array( $post_type, sugar_calendar_allowed_post_types(), true ) ) {
		return;
	}

	// Get the event
	$event = sugar_calendar_get_event_by_object( $post->ID, 'post' );

	// Bail if no event
	if ( empty( $event ) || ! $event->exists() ) {
		return;
	}

	// Update the event status to match
	sugar_calendar_update_event( $event->id, array(
		'status' => $post->post_status
	) );
}

/**
 * Delete events for a given post ID.
 *
 * Hooked to `before_delete_post` (not `deleted_post`) so the event lookup below
 * still resolves — it keys off the post id, which no longer exists once the post
 * has been deleted. Ensures the `wp_sc_events` row is removed with the post.
 *
 * @since 2.0.0
 *
 * @param int $post_id
 * @return array
 */
function sugar_calendar_delete_post_events( $post_id = 0 ) {
	return sugar_calendar_delete_events( array(
		'object_id'   => $post_id,
		'object_type' => 'post'
	) );
}

/** Taxonomies ****************************************************************/

/**
 * Get which taxonomy term is being queried.
 *
 * First this checks the global $_REQUEST, then it checks the $query.
 *
 * @since 2.0.6
 *
 * @param string       $taxonomy
 * @param object|Query $query
 *
 * @return mixed False if no term, String(slug) if term
 */
function sugar_calendar_get_taxonomy_term_for_query( $taxonomy = '', $query = false ) {

	// Default return value
	$retval = false;

	// Sanitize the requested term
	if ( ! empty( $_REQUEST[ $taxonomy ] ) ) {
		$retval = sanitize_text_field( $_REQUEST[ $taxonomy ] );

	// Sanitize the queried term
	} elseif ( ! empty( $query->query_vars[ $taxonomy ] ) ) {
		$retval = sanitize_key( $query->query_vars[ $taxonomy ] );
	}

	// Return the term, or false
	return $retval;
}

/**
 * Get all of the requested terms being queried for.
 *
 * Eventually gets fed into WP_Tax_Query.
 *
 * @since 2.0.19
 *
 * @param object $query
 * @return array
 */
function sugar_calendar_get_requested_terms( $query = false ) {

	// Default return value
	$retval = array();

	// Get the taxonomies
	$taxos = sugar_calendar_get_object_taxonomies( '', 'names' );

	// Bail if no taxonomies
	if ( empty( $taxos ) ) {
		return $retval;
	}

	// Get the term slug
	foreach ( $taxos as $tax ) {

		// Look for requested term in query
		$term = sugar_calendar_get_taxonomy_term_for_query( $tax, $query );

		// Break out of loop if term found for query
		if ( ! empty( $term ) ) {
			array_push( $retval, array(
				'tax'  => $tax,
				'term' => $term
			) );
		}
	}

	// Filter & return
	return (array) apply_filters( 'sugar_calendar_get_requested_terms', $retval, $query );
}

/**
 * Filter events query variables and maybe add the taxonomy and term.
 *
 * This filter is necessary to ensure events queries are cached using the
 * taxonomy and term they are queried by.
 *
 * @since 2.0.0
 * @since 3.19.0 Key the cache on term ID arrays too.
 *
 * @param object|Query $query
 */
function sugar_calendar_pre_get_events_by_taxonomy( $query ) {

	// The term lookup below skips arrays (`sanitize_key()` returns ''), so blocks
	// filtering by term IDs shared one cached result per date range.
	foreach ( sugar_calendar_get_object_taxonomies( '', 'names' ) as $tax ) {
		if ( ! empty( $query->query_vars[ $tax ] ) && is_array( $query->query_vars[ $tax ] ) ) {
			$query->set_query_var( $tax, $query->query_vars[ $tax ] );
		}
	}

	// Get the requested term
	$terms = sugar_calendar_get_requested_terms( $query );

	// Bail if terms are empty
	if ( empty( $terms ) ) {
		return;
	}

	// Loop through terms and add them to primary query vars
	foreach ( $terms as $term ) {

		// Add the taxonomy & term to query vars
		$query->set_query_var( $term['tax'], $term['term'] );
	}
}

/**
 * Check if the query_vars contains taxonomies.
 *
 * @since 3.7.0
 *
 * @param object|Query $query Query object.
 *
 * @return bool
 */
function sugar_calendar_query_vars_contains_taxonomies( $query = false ) {

	// Bail if query is not an instance of \Sugar_Calendar\Event_Query.
	if ( ! $query instanceof \Sugar_Calendar\Event_Query ) {
		return false;
	}

	// Bail if query_vars is not set.
	if ( ! property_exists( $query, 'query_vars' ) ) {
		return false;
	}

	/**
	 * Allowed taxonomies filter.
	 *
	 * @since 3.7.0
	 *
	 * @param array $taxonomies Supported taxonomies for queries.
	 *
	 * @return array
	 */
	$taxonomies = (array) apply_filters(
		'sugar_calendar_query_vars_contains_taxonomies',
		[
			'sc_event_category',
		]
	);

	// Get the query_vars.
	$query_vars = $query->query_vars;

	// Check intersection of taxonomies and query_vars.
	$intersect = array_intersect( $taxonomies, array_keys( $query_vars ) );

	// Return true if there is an intersection.
	return ! empty( $intersect );
}

/**
 * Filter events queries and maybe JOIN by taxonomy term relationships.
 *
 * @since 2.0.0
 * @since 3.7.0 Add filter to support multiple taxonomies.
 * @since 3.7.2 Fix issue with legacy shortcode.
 *
 * @param array        $clauses SQL clauses.
 * @param object|Query $query   Query object.
 *
 * @return array
 */
function sugar_calendar_join_by_taxonomy_term( $clauses = [], $query = false ) {

	// Default arguments.
	$args = [];

	// Support multiple taxonomies.
	if (
		sugar_calendar_query_vars_contains_taxonomies( $query )
	) {

		// Add the taxonomy and terms to the query.
		if ( ! empty( $query->query_vars['sc_event_category'] ) ) {

			$sc_event_cat_args = [
				'taxonomy' => 'sc_event_category',
				'terms'    => $query->query_vars['sc_event_category'],
			];

			if ( is_string( $sc_event_cat_args['terms'] ) ) {
				$sc_event_cat_args['field'] = 'slug';
			}

			$args[] = $sc_event_cat_args;
		}

		/**
		 * Filter the arguments for the taxonomy query.
		 *
		 * @since 3.7.0
		 *
		 * @param array        $args  The query arguments.
		 * @param object|Query $query The query object.
		 *
		 * @return array
		 */
		$args = apply_filters( 'sugar_calendar_join_by_taxonomy_term_args', $args, $query );

	} else {
		// Old usage.

		// Get the requested terms.
		$terms = sugar_calendar_get_requested_terms( $query );

		// Bail if terms are empty.
		if ( empty( $terms ) ) {
			return $clauses;
		}

		// Loop through terms.
		foreach ( $terms as $term ) {

			// No term (NOT EXISTS).
			if ( in_array( $term['term'], [ '-1', '__sc_none__' ], true ) ) {
				array_push(
					$args,
					[
						'taxonomy' => $term['tax'],
						'operator' => 'NOT EXISTS',
					]
				);

			// Specific term.
			} elseif ( ! empty( $term['tax'] ) && ! empty( $term['term'] ) ) {
				array_push(
					$args,
					[
						'taxonomy' => $term['tax'],
						'terms'    => $term['term'],
						'field'    => 'slug',
					]
				);
			}
		}
	}

	// Bail if no arguments.
	if ( empty( $args ) ) {
		return;
	}

	/**
	 * Filter taxonomy query arguments before creating WP_Tax_Query.
	 *
	 * Allows integrations (like WPML) to modify term IDs to include
	 * translations before the SQL is generated.
	 *
	 * @since 3.12.0
	 *
	 * @param array        $args  Taxonomy query arguments.
	 * @param object|Query $query The Event_Query object.
	 *
	 * @return array Modified taxonomy query arguments.
	 */
	$args = apply_filters( 'sugar_calendar_taxonomy_relationships_query_args', $args, $query );

	// Get a taxonomy query object.
	$tax_query = new WP_Tax_Query( $args );

	// Get clauses.
	$sql_clauses   = $tax_query->get_sql( 'sc_e', 'object_id' );

	/**
	 * Filter taxonomy SQL clauses for multilingual support.
	 *
	 * Allows integrations (like WPML) to modify the JOIN/WHERE clauses
	 * to handle translated posts that may have different object_ids.
	 *
	 * @since 3.12.0
	 *
	 * @param array  $sql_clauses Array with 'join' and 'where' keys.
	 * @param object $tax_query   The WP_Tax_Query object.
	 * @param object $query       The Event_Query object.
	 */
	$sql_clauses = apply_filters( 'sugar_calendar_taxonomy_relationships_query_clauses', $sql_clauses, $tax_query, $query );

	$join_clauses  = [ $clauses['join'], $sql_clauses['join']  ];
	$where_clauses = [ $clauses['where'], $sql_clauses['where'] ];

	// Join clauses.
	$clauses['join']  = implode( '', array_filter( $join_clauses ) );
	$clauses['where'] = implode( '', array_filter( $where_clauses ) );

	// Return new clauses.
	return $clauses;
}

/**
 * Join events query with the posts table to exclude ghost events.
 *
 * Ghost events are sc_events records whose associated WordPress post
 * has been deleted.
 *
 * @since 3.11.0
 *
 * @param array $clauses Query clauses.
 * @param Query $query   Current Query instance.
 *
 * @return array Modified clauses with INNER JOIN on wp_posts.
 */
function sugar_calendar_exclude_ghost_events( $clauses = [], $query = false ) {

	/**
	 * Filter whether to exclude ghost events from queries.
	 *
	 * @since 3.11.0
	 *
	 * @param bool  $exclude Whether to exclude ghost events. Default true.
	 * @param Query $query   Current Query instance.
	 */
	$exclude = apply_filters( 'sugar_calendar_exclude_ghost_events', true, $query );

	if ( empty( $exclude ) ) {
		return $clauses;
	}

	global $wpdb;

	$clauses['join'] .= " INNER JOIN {$wpdb->posts} ON sc_e.object_id = {$wpdb->posts}.ID";

	return $clauses;
}
