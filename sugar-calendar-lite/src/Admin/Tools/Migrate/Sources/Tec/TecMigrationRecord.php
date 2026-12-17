<?php

namespace Sugar_Calendar\Admin\Tools\Migrate\Sources\Tec;

/**
 * Which TEC add-ons and features the source site used, recorded once per finished migration.
 *
 * An add-on counts when its class is loaded, its plugin is active, or its data is in the
 * database: users often deactivate TEC add-ons before they migrate.
 * The slugs are read by telemetry and the SCE Ops dashboard; never rename one.
 *
 * @since 3.20.0
 */
class TecMigrationRecord {

	/**
	 * The option holding the record: `addons` and `features` (slug lists) and `date` (Y-m-d, GMT).
	 *
	 * @since 3.20.0
	 */
	const OPTION_KEY = 'sugar_calendar_tec_migration_record';

	/**
	 * The add-ons detected, by slug: a class, a plugin file, post types and meta keys that prove it.
	 *
	 * @since 3.20.0
	 */
	const ADDONS = [
		'events-calendar-pro' => [
			'class'      => 'Tribe__Events__Pro__Main',
			'plugin'     => 'events-calendar-pro/events-calendar-pro.php',
			'post_types' => [ 'tribe_event_series' ],
			'meta_keys'  => [ '_EventRecurrence' ],
		],
		'event-tickets'       => [
			'class'      => 'Tribe__Tickets__Main',
			'plugin'     => 'event-tickets/event-tickets.php',
			'post_types' => [ 'tribe_rsvp_tickets', 'tec_tc_ticket', 'tribe_tpp_tickets' ],
			'meta_keys'  => [],
		],
		'event-tickets-plus'  => [
			'class'      => 'Tribe__Tickets_Plus__Main',
			'plugin'     => 'event-tickets-plus/event-tickets-plus.php',
			'post_types' => [],
			'meta_keys'  => [ '_tribe_wooticket_for_event', '_tribe_eddticket_for_event' ],
		],
		'community-events'    => [
			'class'      => '',
			'plugin'     => 'the-events-calendar-community-events/tribe-community-events.php',
			'post_types' => [],
			'meta_keys'  => [],
		],
		'virtual-events'      => [
			'class'      => 'Tribe\Events\Virtual\Plugin',
			'plugin'     => 'events-virtual/events-virtual.php',
			'post_types' => [],
			'meta_keys'  => [ '_tribe_events_is_virtual' ],
		],
		'filter-bar'          => [
			'class'      => 'Tribe__Events__Filterbar__View',
			'plugin'     => 'the-events-calendar-filterbar/the-events-calendar-filter-view.php',
			'post_types' => [],
			'meta_keys'  => [],
		],
		'eventbrite-tickets'  => [
			'class'      => 'Tribe__Events__Tickets__Eventbrite__Main',
			'plugin'     => 'tribe-eventbrite/tribe-eventbrite.php',
			'post_types' => [],
			'meta_keys'  => [ '_EventBriteId' ],
		],
	];

	/**
	 * The features detected by their data, by slug: post types and meta keys that prove it.
	 *
	 * @since 3.20.0
	 */
	const FEATURES = [
		'recurring-events' => [
			'post_types' => [ 'tribe_event_series' ],
			'meta_keys'  => [ '_EventRecurrence' ],
		],
		'organizers'       => [
			'post_types' => [ 'tribe_organizer' ],
			'meta_keys'  => [],
		],
		'venues'           => [
			'post_types' => [ 'tribe_venue' ],
			'meta_keys'  => [],
		],
		'tickets'          => [
			'post_types' => [ 'tec_tc_ticket', 'tribe_tpp_tickets' ],
			'meta_keys'  => [ '_tribe_wooticket_for_event', '_tribe_eddticket_for_event' ],
		],
		'rsvps'            => [
			'post_types' => [ 'tribe_rsvp_tickets' ],
			'meta_keys'  => [],
		],
	];

	/**
	 * Detect the add-ons and features and store them with today's date.
	 *
	 * @since 3.20.0
	 *
	 * @return array The stored record.
	 */
	public function save() {

		$record = [
			'addons'   => $this->detect_addons(),
			'features' => $this->detect( self::FEATURES ),
			'date'     => gmdate( 'Y-m-d' ),
		];

		update_option( self::OPTION_KEY, $record, false );

		return $record;
	}

	/**
	 * The stored record, with empty lists and date when no migration finished.
	 *
	 * @since 3.20.0
	 *
	 * @return array
	 */
	public static function get() {

		$record = get_option( self::OPTION_KEY, [] );
		$record = is_array( $record ) ? $record : [];

		return [
			'addons'   => self::known_slugs( $record['addons'] ?? [], self::ADDONS ),
			'features' => self::known_slugs( $record['features'] ?? [], self::FEATURES ),
			'date'     => isset( $record['date'] ) ? (string) $record['date'] : '',
		];
	}

	/**
	 * The add-ons present now: by class, by active plugin, or by their data.
	 *
	 * @since 3.20.0
	 *
	 * @return string[]
	 */
	private function detect_addons() {

		$active = (array) get_option( 'active_plugins', [] );
		$found  = [];

		foreach ( self::ADDONS as $slug => $addon ) {
			if (
				( $addon['class'] !== '' && class_exists( $addon['class'] ) ) ||
				in_array( $addon['plugin'], $active, true ) ||
				$this->has_data( $addon )
			) {
				$found[] = $slug;
			}
		}

		if ( ! in_array( 'community-events', $found, true ) && ( new TecItemReader() )->has_community_events() ) {
			$found[] = 'community-events';
		}

		return self::known_slugs( $found, self::ADDONS );
	}

	/**
	 * The slugs of a map whose data is in the database.
	 *
	 * @since 3.20.0
	 *
	 * @param array $map The slug map, ADDONS or FEATURES.
	 *
	 * @return string[]
	 */
	private function detect( $map ) {

		return array_keys( array_filter( $map, [ $this, 'has_data' ] ) );
	}

	/**
	 * Whether a post of one of the types, or one of the post meta keys, exists.
	 *
	 * @since 3.20.0
	 *
	 * @param array $signals The `post_types` and `meta_keys` lists.
	 *
	 * @return bool
	 */
	private function has_data( $signals ) {

		global $wpdb;

		if ( ! empty( $signals['post_types'] ) ) {
			$in = implode( ',', array_fill( 0, count( $signals['post_types'] ), '%s' ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			if ( $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->posts} WHERE post_type IN ( {$in} ) LIMIT 1", $signals['post_types'] ) ) ) {
				return true;
			}
		}

		if ( ! empty( $signals['meta_keys'] ) ) {
			$in = implode( ',', array_fill( 0, count( $signals['meta_keys'] ), '%s' ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			if ( $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key IN ( {$in} ) LIMIT 1", $signals['meta_keys'] ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The slugs that a map knows, in the map's order.
	 *
	 * @since 3.20.0
	 *
	 * @param mixed $slugs The slugs.
	 * @param array $map   The slug map, ADDONS or FEATURES.
	 *
	 * @return string[]
	 */
	private static function known_slugs( $slugs, $map ) {

		return array_values( array_intersect( array_keys( $map ), (array) $slugs ) );
	}
}
