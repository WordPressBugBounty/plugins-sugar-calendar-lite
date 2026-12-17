<?php

namespace Sugar_Calendar\Helpers;

use DateTime;
use DateTimeInterface;
use DateTimeZone;

/**
 * Converts an RRULE UNTIL value into the local last day Sugar Calendar stores.
 *
 * @since 3.20.0
 */
class RruleUntil {

	/**
	 * RRULE UNTIL as the local end-of-day Sugar Calendar stores, or null when unparsable.
	 *
	 * @since 3.20.0
	 *
	 * @param string $until RRULE UNTIL value: Ymd, Ymd\THis\Z, floating Ymd\THis, or '' for none.
	 * @param string $tz    Zone the series starts in.
	 *
	 * @return string|null
	 */
	public static function to_local_end_of_day( string $until, string $tz ) {

		if ( $until === '' ) {
			return '0000-00-00 00:00:00';
		}

		// A plain date is already the local last day; only a UTC instant needs converting.
		$date = DateTime::createFromFormat( '!Ymd', $until, new DateTimeZone( $tz ) );

		if ( ! $date instanceof DateTimeInterface ) {
			$zone = substr( $until, -1 ) === 'Z' ? 'UTC' : $tz;
			$date = DateTime::createFromFormat( 'Ymd\THis', rtrim( $until, 'Z' ), new DateTimeZone( $zone ) );
		}

		if ( ! $date instanceof DateTimeInterface ) {
			return null;
		}

		return $date->setTimezone( new DateTimeZone( $tz ) )->format( 'Y-m-d 23:59:59' );
	}
}
