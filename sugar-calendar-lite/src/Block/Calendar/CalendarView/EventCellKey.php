<?php

namespace Sugar_Calendar\Block\Calendar\CalendarView;

/**
 * The key that tells one drawn event apart from another in the month and week views.
 *
 * Recurring occurrences are clones that keep their parent's `id`, so the event ID alone
 * makes every night of a series the same cell. The key never contains a hyphen, because
 * spacers are written as `<type>-<key>` and split on it.
 *
 * @since 3.19.0
 */
class EventCellKey {

	/**
	 * Get the cell key of an event: its ID, plus `o<occurrence id>` for a recurring occurrence.
	 *
	 * @since 3.19.0
	 *
	 * @param object $event The event.
	 *
	 * @return string
	 */
	public static function of( $event ) {

		$key = (string) absint( $event->id );

		if ( ! empty( $event->occurrence_id ) ) {
			$key .= 'o' . absint( $event->occurrence_id );
		}

		return $key;
	}

	/**
	 * Whether a formatted day entry is a spacer (`full-<key>` or `small-<key>`) rather than a cell key.
	 *
	 * @since 3.19.0
	 *
	 * @param mixed $entry A cell key or a spacer.
	 *
	 * @return bool
	 */
	public static function is_spacer( $entry ) {

		return is_string( $entry ) && strpos( $entry, '-' ) !== false;
	}
}
