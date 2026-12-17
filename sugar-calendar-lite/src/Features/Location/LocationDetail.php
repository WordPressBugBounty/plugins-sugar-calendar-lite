<?php

namespace Sugar_Calendar\Features\Location;

use Sugar_Calendar\EventDetails\EventDetailInterface;
use Sugar_Calendar\EventDetails\EventDetailItem;
use Sugar_Calendar\EventDetails\EventDetailLine;

/**
 * The `place` detail from the Location typed into an event.
 *
 * Reads the saved meta, not `$event->location`: on the front end Pro Venues swaps that value for the venue's address.
 *
 * @since 3.20.0
 */
class LocationDetail implements EventDetailInterface {

	/**
	 * The detail key.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	public function key(): string {

		return 'place';
	}

	/**
	 * The typed Location of each shown date that has one, read from its series.
	 *
	 * @since 3.20.0
	 *
	 * @param EventDetailItem[] $items Shown dates.
	 *
	 * @return string[] Locations, keyed like `$items`.
	 */
	public function query( array $items ): array {

		$locations = [];

		foreach ( $items as $key => $item ) {
			$location = trim( (string) get_event_meta( $item->series_id(), 'location', true ) );

			if ( $location !== '' ) {
				$locations[ $key ] = $location;
			}
		}

		return $locations;
	}

	/**
	 * One Location to the `place` line, the same on every screen.
	 *
	 * @since 3.20.0
	 *
	 * @param mixed  $data   Location.
	 * @param string $screen An `EventDetailScreen` constant.
	 *
	 * @return EventDetailLine|null
	 */
	public function resolve( $data, string $screen ) {

		$address = trim( (string) $data );

		if ( $address === '' ) {
			return null;
		}

		return new EventDetailLine( $this->key(), 'location', [ [ 'text' => $address ] ], 40 );
	}
}
