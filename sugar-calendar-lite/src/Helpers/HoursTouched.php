<?php

namespace Sugar_Calendar\Helpers;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * The clock hours an event touches, end hour included (GLOSSARY "Time of day").
 *
 * Helpers::get_time_of_day_sql() asks the database the same question; DayTimeFilterTest
 * fails if the two answers drift apart.
 *
 * @since 3.19.0
 */
class HoursTouched {

	/**
	 * Get the hours (0-23) between a start and an end.
	 *
	 * @since 3.19.0
	 *
	 * @param DateTimeInterface $start Start.
	 * @param DateTimeInterface $end   End.
	 *
	 * @return int[]
	 */
	public static function between( DateTimeInterface $start, DateTimeInterface $end ) {

		// Read both as the clock times they show, as the SQL reads the stored columns: a start and end in different zones would otherwise disagree with it.
		$utc   = new DateTimeZone( 'UTC' );
		$start = new DateTimeImmutable( $start->format( 'Y-m-d H:i:s' ), $utc );
		$end   = new DateTimeImmutable( $end->format( 'Y-m-d H:i:s' ), $utc );

		$start_hour = (int) $start->format( 'G' );
		$end_hour   = (int) $end->format( 'G' );

		if ( $end->getTimestamp() - $start->getTimestamp() >= DAY_IN_SECONDS ) {
			return range( 0, 23 );
		}

		// Across midnight the clock hours wrap: 22:00 to 01:00 touches 22, 23, 0 and 1.
		if ( $end->format( 'Ymd' ) !== $start->format( 'Ymd' ) ) {
			return array_merge( range( $start_hour, 23 ), range( 0, $end_hour ) );
		}

		return range( $start_hour, $end_hour );
	}
}
