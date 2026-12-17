<?php

namespace Sugar_Calendar\EventDetails;

/**
 * The detail data of the events one place shows: every detail's `query()`, run once for the whole list.
 *
 * Holds data only; an `EventDetailResolver` turns it into lines for one screen, so one batch serves any screen.
 *
 * @since 3.20.0
 */
class EventDetailBatch {

	/**
	 * What the place shows, one item per shown date, keyed by event key.
	 *
	 * @since 3.20.0
	 *
	 * @var EventDetailItem[]
	 */
	private $items;

	/**
	 * Details to load, keyed by line key.
	 *
	 * @since 3.20.0
	 *
	 * @var EventDetailInterface[]
	 */
	private $details;

	/**
	 * Data per line key, then per event key; null until loaded.
	 *
	 * @since 3.20.0
	 *
	 * @var array|null
	 */
	private $data = null;

	/**
	 * Constructor.
	 *
	 * @since 3.20.0
	 *
	 * @param array                  $events  Events the place shows, flat or grouped by day.
	 * @param EventDetailInterface[] $details Details to load, keyed by line key.
	 */
	public function __construct( array $events, array $details ) {

		$this->items   = self::items( self::keyed( $events ) );
		$this->details = $details;
	}

	/**
	 * A batch of every registered detail for these events.
	 *
	 * @since 3.20.0
	 *
	 * @param array $events Events the place shows, flat or grouped by day.
	 *
	 * @return EventDetailBatch
	 */
	public static function from_events( array $events ): self {

		return new self( $events, EventDetailRegistry::all() );
	}

	/**
	 * The details this batch loads, keyed by line key.
	 *
	 * @since 3.20.0
	 *
	 * @return EventDetailInterface[]
	 */
	public function details(): array {

		return $this->details;
	}

	/**
	 * One detail's data for one event, or null when it has none.
	 *
	 * @since 3.20.0
	 *
	 * @param string $line_key Line key.
	 * @param object $event    Event.
	 *
	 * @return mixed
	 */
	public function data( string $line_key, $event ) {

		$this->load();

		return $this->data[ $line_key ][ self::key( $event ) ] ?? null;
	}

	/**
	 * Run every detail's query once, on first use.
	 *
	 * @since 3.20.0
	 */
	private function load() {

		if ( $this->data !== null ) {
			return;
		}

		$this->data = [];

		if ( ! empty( $this->items ) ) {
			$series_ids = [];

			foreach ( $this->items as $item ) {
				$series_ids[] = $item->series_id();
			}

			$series_ids = array_values( array_unique( $series_ids ) );

			update_eventmeta_cache( $series_ids );
		}

		foreach ( $this->details as $line_key => $detail ) {
			$this->data[ $line_key ] = empty( $this->items ) ? [] : $detail->query( $this->items );
		}
	}

	/**
	 * The key an event's data is stored under: one per shown date, so repeat dates can differ.
	 *
	 * @since 3.20.0
	 *
	 * @param object $event Event.
	 *
	 * @return string
	 */
	private static function key( $event ): string {

		return (int) $event->id . ':' . (int) ( $event->occurrence_id ?? 0 );
	}

	/**
	 * One item per shown event, with its series id and date id worked out once for every detail.
	 *
	 * @since 3.20.0
	 *
	 * @param object[] $events Events keyed by event key.
	 *
	 * @return EventDetailItem[]
	 */
	private static function items( array $events ): array {

		$series_ids = [];

		foreach ( $events as $key => $event ) {
			$series_ids[ $key ] = (int) $event->id;
		}

		/**
		 * Filters the series event id of each shown event; Pro maps repeat dates to their series.
		 *
		 * @since 3.20.0
		 *
		 * @param int[]    $series_ids Series event ids, keyed by event key.
		 * @param object[] $events     Events, keyed by event key.
		 */
		$series_ids = (array) apply_filters( 'sugar_calendar_event_detail_series_ids', $series_ids, $events ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName

		$items = [];

		foreach ( $events as $key => $event ) {
			$items[ $key ] = new EventDetailItem( $event, (int) ( $series_ids[ $key ] ?? $event->id ), (int) ( $event->occurrence_id ?? 0 ) );
		}

		return $items;
	}

	/**
	 * The events as one list keyed by event key, from events that may be grouped by day as the Event List keeps them.
	 *
	 * @since 3.20.0
	 *
	 * @param array $events Events, flat or grouped by day.
	 *
	 * @return object[]
	 */
	private static function keyed( array $events ): array {

		$keyed = [];

		foreach ( $events as $item ) {
			$group = is_array( $item ) ? $item : [ $item ];

			foreach ( $group as $event ) {
				if ( is_object( $event ) ) {
					$keyed[ self::key( $event ) ] = $event;
				}
			}
		}

		return $keyed;
	}
}
