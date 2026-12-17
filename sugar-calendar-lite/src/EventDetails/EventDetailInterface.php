<?php

namespace Sugar_Calendar\EventDetails;

/**
 * A feature's event detail: how it loads its data for a list of events, and what line it shows on a screen.
 *
 * `query()` makes the data and `resolve()` reads it, so the data shape stays inside the feature's class.
 *
 * @since 3.20.0
 */
interface EventDetailInterface {

	/**
	 * The detail key, e.g. `place`.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	public function key(): string;

	/**
	 * The data this detail needs for the shown dates, loaded in one go for the whole list.
	 *
	 * @since 3.20.0
	 *
	 * @param EventDetailItem[] $items One per shown date, keyed by the batch.
	 *
	 * @return array Data keyed like `$items`; leave out items with nothing to show.
	 */
	public function query( array $items ): array;

	/**
	 * One event's data and the screen, to the line to show.
	 *
	 * @since 3.20.0
	 *
	 * @param mixed  $data   What `query()` returned for the event.
	 * @param string $screen An `EventDetailScreen` constant.
	 *
	 * @return EventDetailLine|null Null hides the line.
	 */
	public function resolve( $data, string $screen );
}
