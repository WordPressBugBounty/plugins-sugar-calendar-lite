<?php

namespace Sugar_Calendar\Block\Common;

/**
 * IDs a block is filtered by, per filter type: from the block settings or from the visitor's filter.
 *
 * @since 3.19.0
 */
class FilterIds {

	/**
	 * Calendar IDs.
	 *
	 * @since 3.19.0
	 *
	 * @param array $attributes The block attributes.
	 *
	 * @return array
	 */
	public static function calendars( $attributes ) {

		return self::get( $attributes, 'calendars' );
	}

	/**
	 * Venue IDs.
	 *
	 * @since 3.19.0
	 *
	 * @param array $attributes The block attributes.
	 *
	 * @return array
	 */
	public static function venues( $attributes ) {

		/**
		 * Filter the venue IDs.
		 *
		 * @since 3.19.0
		 *
		 * @param array $venue_ids Venue IDs.
		 */
		return apply_filters( 'sugar_calendar_blocks_get_venues_filter', self::get( $attributes, 'venues' ) ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName -- Released hook name, kept for compatibility.
	}

	/**
	 * Speaker IDs.
	 *
	 * @since 3.19.0
	 *
	 * @param array $attributes The block attributes.
	 *
	 * @return array
	 */
	public static function speakers( $attributes ) {

		/**
		 * Filter the speaker IDs.
		 *
		 * @since 3.19.0
		 *
		 * @param array $speaker_ids Speaker IDs.
		 */
		return apply_filters( 'sugar_calendar_blocks_get_speakers_filter', self::get( $attributes, 'speakers' ) ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName -- Released hook name, kept for compatibility.
	}

	/**
	 * Organizer IDs.
	 *
	 * @since 3.19.0
	 *
	 * @param array $attributes The block attributes.
	 *
	 * @return array
	 */
	public static function organizers( $attributes ) {

		/**
		 * Filter the organizer IDs.
		 *
		 * @since 3.19.0
		 *
		 * @param array $organizer_ids Organizer IDs.
		 */
		return apply_filters( 'sugar_calendar_block_common_organizers_filter_ids', self::get( $attributes, 'organizers' ) ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName -- Named like the other block filter hooks; Polylang hooks into it.
	}

	/**
	 * Tag IDs.
	 *
	 * @since 3.19.0
	 *
	 * @param array $attributes The block attributes.
	 *
	 * @return array
	 */
	public static function tags( $attributes ) {

		/**
		 * Filter the tag IDs.
		 *
		 * @since 3.19.0
		 *
		 * @param array $tags Tag IDs.
		 */
		return apply_filters( 'sugar_calendar_block_common_abstract_block_get_tags', array_map( 'absint', self::get( $attributes, 'tags' ) ) ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName -- Released hook name, kept for compatibility.
	}

	/**
	 * IDs from the block settings, or else from the visitor's filter (`<key>Filter`).
	 *
	 * Always a list: block markup written by hand can hold a single ID or a comma list.
	 *
	 * @since 3.19.0
	 *
	 * @param array  $attributes The block attributes.
	 * @param string $key        Attribute key, for example `speakers`.
	 *
	 * @return int[]
	 */
	private static function get( $attributes, $key ) {

		$ids = ! empty( $attributes[ $key ] ) ? $attributes[ $key ] : [];

		if ( empty( $ids ) && ! empty( $attributes[ "{$key}Filter" ] ) ) {
			$ids = $attributes[ "{$key}Filter" ];
		}

		return array_values( wp_parse_id_list( $ids ) );
	}
}
