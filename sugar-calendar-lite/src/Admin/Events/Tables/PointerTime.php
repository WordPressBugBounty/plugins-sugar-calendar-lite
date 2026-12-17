<?php

namespace Sugar_Calendar\Admin\Events\Tables;

use Sugar_Calendar\Helpers\TimezoneFormat;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Builds the time row of the admin calendar popup.
 *
 * @since 3.20.0
 */
class PointerTime {

	/**
	 * The time zone piece inside a pointer date.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const ZONE = '#\s*<span class="sc-timezone">.*?</span>#';

	/**
	 * The time row: start - end, or "All Day", with the event's own time on a second line when its zone reads differently.
	 *
	 * @since 3.20.0
	 *
	 * @param object $event Event object.
	 * @param array  $dates Filtered pointer dates.
	 *
	 * @return string
	 */
	public static function html( $event, array $dates ): string {

		if ( isset( $dates['all_day_title'] ) ) {
			return esc_html( wp_strip_all_tags( $dates['all_day_title'] ) );
		}

		$start = (string) ( $dates['start'] ?? '' );
		$end   = (string) ( $dates['end'] ?? '' );

		if ( ! preg_match( self::ZONE, $start . $end ) ) {
			return self::range( $start, $end );
		}

		return self::zoned( $event, $start, $end );
	}

	/**
	 * The time row of an event that has a time zone.
	 *
	 * @since 3.20.0
	 *
	 * @param object $event Event object.
	 * @param string $start Escaped start, with its time zone piece.
	 * @param string $end   Escaped end, with its time zone piece, or an empty string.
	 *
	 * @return string
	 */
	private static function zoned( $event, string $start, string $end ): string {

		$start_tz = (string) $event->start_tz;
		$end_tz   = empty( $event->end_tz ) ? $start_tz : $event->end_tz;

		if ( self::is_shifted( $event->start, $start_tz ) || self::is_shifted( $event->end, $end_tz ) ) {
			return self::range( self::with_zone( $start, '' ), self::with_zone( $end, '' ) )
				. '<div class="sc-timezone">' . self::own_time( $event, $start_tz, $end_tz, $end !== '' ) . '</div>';
		}

		// One zone for both ends is named once, after the end.
		$is_shared = $end !== '' && $start_tz === $end_tz && ! $event->is_multi( 'j' );

		return self::range( self::with_zone( $start, $is_shared ? '' : $start_tz ), self::with_zone( $end, $end_tz ) );
	}

	/**
	 * The event's start and end as its own time zone reads them.
	 *
	 * @since 3.20.0
	 *
	 * @param object $event    Event object.
	 * @param string $start_tz Start time zone.
	 * @param string $end_tz   End time zone.
	 * @param bool   $has_end  Whether the popup shows an end.
	 *
	 * @return string
	 */
	private static function own_time( $event, string $start_tz, string $end_tz, bool $has_end ): string {

		$format = TimezoneFormat::strip( sugar_calendar_get_user_preference( 'time_format', 'g:i a' ) );
		$start  = sugar_calendar_format_date_i18n( $format, $event->start, $start_tz );

		if ( ! $has_end ) {
			return esc_html( TimezoneFormat::append( $start, $start_tz ) );
		}

		if ( $start_tz !== $end_tz ) {
			$start = TimezoneFormat::append( $start, $start_tz );
		}

		$end = TimezoneFormat::append( sugar_calendar_format_date_i18n( $format, $event->end, $end_tz ), $end_tz );

		return self::range( esc_html( $start ), esc_html( $end ) );
	}

	/**
	 * Whether a date reads differently in the calendar's time zone than in its own.
	 *
	 * @since 3.20.0
	 *
	 * @param string $date     Event date.
	 * @param string $timezone The date's own time zone.
	 *
	 * @return bool
	 */
	private static function is_shifted( string $date, string $timezone ): bool {

		$format = 'Y-m-d H:i';

		return sugar_calendar_format_date_i18n( $format, $date, $timezone ) !== sugar_calendar_format_date_i18n( $format, $date, $timezone, sugar_calendar_get_timezone() );
	}

	/**
	 * A pointer date with its time zone piece replaced by the zone's name, or removed.
	 *
	 * @since 3.20.0
	 *
	 * @param string $html     Escaped pointer date.
	 * @param string $timezone Time zone, or an empty string to remove the piece.
	 *
	 * @return string
	 */
	private static function with_zone( string $html, string $timezone ): string {

		$label = $timezone === '' ? '' : ' <span class="sc-timezone">' . esc_html( sugar_calendar_format_timezone( $timezone, true ) ) . '</span>';

		return (string) preg_replace_callback( self::ZONE, fn() => $label, $html );
	}

	/**
	 * A start and an end joined by a dash, or the start alone.
	 *
	 * @since 3.20.0
	 *
	 * @param string $start Escaped start.
	 * @param string $end   Escaped end.
	 *
	 * @return string
	 */
	private static function range( string $start, string $end ): string {

		return $end === '' ? $start : $start . ' - ' . $end;
	}
}
