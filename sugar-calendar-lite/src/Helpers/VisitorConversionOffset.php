<?php

namespace Sugar_Calendar\Helpers;

/**
 * The offset a zone-less event's `<time datetime>` needs when visitor time zone conversion is on.
 *
 * The blocks place such an event in the zone Row::set_datetime_objects() reads it in, so the
 * conversion script must see that same offset; without one the browser takes the time as the
 * visitor's own. With conversion off the time stays floating.
 *
 * @since 3.19.0
 */
class VisitorConversionOffset {

	/**
	 * Get the offset (`+0000`) a `datetime` attribute needs, or '' when the event keeps its own or none.
	 *
	 * @since 3.19.0
	 *
	 * @param object $event          The event.
	 * @param string $event_time     The stored datetime being output.
	 * @param string $event_timezone The event's own time zone for that datetime, if any.
	 * @param bool   $converting     Whether visitor time zone conversion is on.
	 *
	 * @return string
	 */
	public static function for_event( $event, $event_time, $event_timezone, $converting ) {

		if ( ! $converting || ! empty( $event_timezone ) || $event->is_all_day() ) {
			return '';
		}

		// The same call Row::set_datetime_objects() makes, so it reads UTC while time zones are off, whatever zone the site names.
		return sugar_calendar_get_datetime_object( $event_time, sugar_calendar_get_timezone() )->format( 'O' );
	}
}
