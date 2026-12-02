<?php

namespace Sugar_Calendar;

use DateTime;
use DateTimeZone;
use Exception;
use Sugar_Calendar\Options;
use Sugar_Calendar\Plugin;
use Sugar_Calendar\Helpers\WP;
use Sugar_Calendar\Features\Tags\Common\Helpers as TagsHelpers;
use Sugar_Calendar\Features\FeaturedEvents\Common\Featured;
use Sugar_Calendar\Helpers\Helpers as CommonHelpers;
use Sugar_Calendar\Helpers\UpcomingEventsSql;
use Sugar_Calendar\Helpers\VisitorConversionOffset;

/**
 * Class with all the misc helper functions that don't belong elsewhere.
 *
 * @since 3.0.0
 */
class Helpers {

	/**
	 * Import Plugin_Upgrader class from core.
	 *
	 * @since 3.0.0
	 */
	public static function include_plugin_upgrader() {

		/** \WP_Upgrader class */
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		/** \Plugin_Upgrader class */
		require_once ABSPATH . 'wp-admin/includes/class-plugin-upgrader.php';
	}

	/**
	 * Whether the current request is a WP CLI request.
	 *
	 * @since 3.0.0
	 */
	public static function is_wp_cli() {

		return defined( 'WP_CLI' ) && WP_CLI;
	}

	/**
	 * Whether the license is valid or not.
	 *
	 * @since 3.1.0
	 *
	 * @return bool
	 */
	public static function is_license_valid() {

		$key     = sugar_calendar()->get_license_key();
		$license = Options::get( 'license' );

		if ( empty( $key ) || empty( $license ) ) {
			return false;
		}

		$is_expired  = isset( $license['is_expired'] ) && $license['is_expired'] === true;
		$is_disabled = isset( $license['is_disabled'] ) && $license['is_disabled'] === true;
		$is_invalid  = isset( $license['is_invalid'] ) && $license['is_invalid'] === true;

		return ! $is_expired && ! $is_disabled && ! $is_invalid;
	}

	/**
	 * Whether the application fee is supported or not.
	 *
	 * @since 3.1.0
	 *
	 * @return bool
	 */
	public static function is_application_fee_supported() {

		// Before WP 6.8 core loads plugin.php only in admin and AJAX requests; the Dashboard's
		// card listeners reach this on any request, including the cron license check.
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		if (
			! class_exists( 'Sugar_Calendar\AddOn\Ticketing\Plugin' ) ||
			! \is_plugin_active( 'sc-event-ticketing/sc-event-ticketing.php' )
		) {
			return true;
		}

		$event_ticketing_addon = new \Sugar_Calendar\AddOn\Ticketing\Plugin();

		if ( ! property_exists( $event_ticketing_addon, 'version' ) ) {
			return true;
		}

		return version_compare( $event_ticketing_addon->version, '1.2.0', '<' );
	}

	/**
	 * Clean the incoming data.
	 *
	 * @since 3.1.0
	 * @since 3.5.0 Add 'venues` and 'venuesFilter' to the expected data.
	 *
	 * @param array $incoming_data Data needed to be cleaned.
	 *
	 * @return array
	 */
	public static function clean_block_data_from_ajax( $incoming_data ) { // phpcs:ignore Generic.Metrics.NestingLevel.MaxExceeded, Generic.Metrics.CyclomaticComplexity.MaxExceeded

		$expected_data = [
			'attributes'         => [
				'default' => [],
				'type'    => 'attributes',
			],
			'calendars'          => [
				'default' => [],
				'type'    => 'array',
			],
			'tags'               => [
				'default' => [],
				'type'    => 'array',
			],
			'venues'             => [
				'default' => [],
				'type'    => 'array',
			],
			'calendarsFilter'    => [
				'default' => [],
				'type'    => 'array',
			],
			'tagsFilter'         => [
				'default' => [],
				'type'    => 'array',
			],
			'venuesFilter'       => [
				'default' => [],
				'type'    => 'array',
			],
			'speakers'           => [
				'default' => [],
				'type'    => 'array',
			],
			'speakersFilter'     => [
				'default' => [],
				'type'    => 'array',
			],
			'organizers'         => [
				'default' => [],
				'type'    => 'array',
			],
			'organizersFilter'   => [
				'default' => [],
				'type'    => 'array',
			],
			'featuredOnly'       => [
				'default' => false,
				'type'    => 'bool',
			],
			'daysOfWeek'         => [
				'default' => [],
				'type'    => 'array',
			],
			'timeOfDay'          => [
				'default' => [],
				'type'    => 'key_array',
			],
			'id'                 => [
				'default' => '',
				'type'    => 'string',
			],
			'month'              => [
				'default' => 0,
				'type'    => 'int',
			],
			'search'             => [
				'default' => '',
				'type'    => 'string',
			],
			'year'               => [
				'default' => 0,
				'type'    => 'int',
			],
			'accentColor'        => [
				'default' => '',
				'type'    => 'string',
			],
			'display'            => [
				'default' => 'month',
				'type'    => 'string',
			],
			'appearance'         => [
				'default' => 'light',
				'type'    => 'string',
			],
			'visitor_tz_convert' => [
				'default' => 0,
				'type'    => 'int',
			],
			'visitor_tz'         => [
				'default' => '',
				'type'    => 'string',
			],
			'updateDisplay'      => [
				'default' => false,
				'type'    => 'bool',
			],
			'day'                => [
				'default' => 0,
				'type'    => 'int',
			],
			'paged'              => [
				'default' => 0,
				'type'    => 'int',
			],
			'action'             => [
				'default' => '',
				'type'    => 'string',
			],
		];

		$clean_data = [
			'from_ajax' => true,
		];

		foreach ( $incoming_data as $block_data_key => $block_data_val ) {

			if ( ! array_key_exists( $block_data_key, $expected_data ) ) {
				continue;
			}

			$temp_data = null;

			switch ( $expected_data[ $block_data_key ]['type'] ) {
				case 'array':
					$temp_data = array_map( 'absint', (array) $block_data_val );
					break;

				case 'key_array':
					$temp_data = array_map( 'sanitize_key', (array) $block_data_val );
					break;

				case 'attributes':
					$temp_data = self::sanitize_attributes( $block_data_val );
					break;

				case 'string':
					$temp_data = sanitize_text_field( $block_data_val );
					break;

				case 'int':
					$temp_data = absint( $block_data_val );
					break;

				case 'bool':
					if ( empty( $block_data_val ) ) {
						$temp_data = false;
					} elseif ( $block_data_val === 'false' ) {
						$temp_data = false;
					} elseif ( $block_data_val === 'true' ) {
						$temp_data = true;
					} else {
						$temp_data = boolval( $block_data_val );
					}
					break;
			}

			if ( empty( $temp_data ) ) {
				$temp_data = $expected_data[ $block_data_key ]['default'];
			}

			$clean_data[ $block_data_key ] = $temp_data;
		}

		return $clean_data;
	}

	/**
	 * SQL restricting events to a set of weekdays.
	 *
	 * Mirrors `EventListView\EventView::get_event_days()`, which reports every day a
	 * multi-day event covers, not just the day it starts on: a Friday-to-Monday event
	 * is a Saturday event too. Seven offsets is the whole span that can matter, because
	 * an event running a week or longer covers every weekday and matches regardless.
	 *
	 * Fails closed on an unusable alias, so a mistake shows as "no events" rather than
	 * silently dropping the restriction and showing every event.
	 *
	 * Takes the columns rather than a table alias because the Pro recurring query filters
	 * on an occurrence's own dates, which reach it through a UNION under different names.
	 *
	 * @since 3.15.0
	 *
	 * @param string $start_col Qualified column holding the start datetime.
	 * @param string $end_col   Qualified column holding the end datetime.
	 * @param array  $days      Weekdays as PHP `w` values, 0 (Sunday) to 6 (Saturday).
	 *
	 * @return string
	 */
	public static function get_days_of_week_sql( $start_col, $end_col, $days ) {

		// Keep only real weekdays, as PHP `w` values (0 = Sunday).
		$days = array_intersect( range( 0, 6 ), array_map( 'absint', (array) $days ) );

		if ( empty( $days ) || count( $days ) === 7 ) {
			return '';
		}

		if ( ! self::is_safe_sql_column( $start_col ) || ! self::is_safe_sql_column( $end_col ) ) {
			return ' AND 1 = 0';
		}

		$list  = implode( ',', $days );
		$parts = [];

		for ( $offset = 0; $offset <= 6; $offset++ ) {
			$parts[] = sprintf(
				'( DATEDIFF( %1$s, %2$s ) >= %3$d AND ( DAYOFWEEK( DATE_ADD( %2$s, INTERVAL %3$d DAY ) ) - 1 ) IN ( %4$s ) )',
				$end_col,
				$start_col,
				$offset,
				$list
			);
		}

		return ' AND ( ' . implode( ' OR ', $parts ) . ' )';
	}

	/**
	 * Whether a string is a plain qualified column this class may drop into SQL.
	 *
	 * @since 3.15.0
	 *
	 * @param string $column Column reference, e.g. `wp_sc_events.start`.
	 *
	 * @return bool
	 */
	private static function is_safe_sql_column( $column ) {

		return (bool) preg_match( '/^[A-Za-z0-9_]+\.`?[A-Za-z0-9_]+`?$/', (string) $column );
	}

	/**
	 * SQL restricting events to a set of day divisions.
	 *
	 * Mirrors `Helper::get_time_day_division_of_event()`: an all-day event reports only
	 * `all_day`, and a timed event matches every division its hours run through, with
	 * night being the two ranges either side of midnight.
	 *
	 * Fails closed on an unusable alias, as `get_days_of_week_sql()` does.
	 *
	 * @since 3.15.0
	 *
	 * @param string $start_col   Qualified column holding the start datetime.
	 * @param string $end_col     Qualified column holding the end datetime.
	 * @param string $all_day_col Qualified column holding the all-day flag.
	 * @param array  $divisions   Division keys: all_day, morning, afternoon, evening, night.
	 *
	 * @return string
	 */
	public static function get_time_of_day_sql( $start_col, $end_col, $all_day_col, $divisions ) {

		$ranges = [
			'morning'   => [ [ 6, 11 ] ],
			'afternoon' => [ [ 12, 17 ] ],
			'evening'   => [ [ 18, 23 ] ],
			'night'     => [ [ 0, 5 ], [ 21, 23 ] ],
		];

		$known     = array_merge( [ 'all_day' ], array_keys( $ranges ) );
		$divisions = array_intersect( $known, array_map( 'sanitize_key', (array) $divisions ) );

		if ( empty( $divisions ) || count( $divisions ) === count( $known ) ) {
			return '';
		}

		if (
			! self::is_safe_sql_column( $start_col ) ||
			! self::is_safe_sql_column( $end_col ) ||
			! self::is_safe_sql_column( $all_day_col )
		) {
			return ' AND 1 = 0';
		}

		$parts = [];

		foreach ( $divisions as $division ) {

			if ( $division === 'all_day' ) {
				$parts[] = sprintf( '%s = 1', $all_day_col );

				continue;
			}

			$hour_tests = [];

			foreach ( $ranges[ $division ] as $range ) {
				// A day or more touches every hour; across midnight the hours wrap from the start hour to 23, then 0 to the end hour.
				$hour_tests[] = sprintf(
					'( TIMESTAMPDIFF( SECOND, %1$s, %2$s ) >= %5$d OR ( DATE( %1$s ) = DATE( %2$s ) AND HOUR( %1$s ) <= %3$d AND HOUR( %2$s ) >= %4$d ) OR ( DATE( %1$s ) <> DATE( %2$s ) AND ( HOUR( %1$s ) <= %3$d OR HOUR( %2$s ) >= %4$d ) ) )',
					$start_col,
					$end_col,
					$range[1],
					$range[0],
					DAY_IN_SECONDS
				);
			}

			$parts[] = sprintf(
				'( %1$s = 0 AND ( %2$s ) )',
				$all_day_col,
				implode( ' OR ', $hour_tests )
			);
		}

		return ' AND ( ' . implode( ' OR ', $parts ) . ' )';
	}

	/**
	 * Get the URL for an svg icon.
	 *
	 * @since 3.1.0
	 *
	 * @param string $icon Icon name.
	 *
	 * @return string
	 */
	public static function get_svg_url( $icon ) {

		return SC_PLUGIN_ASSETS_URL . 'images/icons/' . $icon . '.svg';
	}

	/**
	 * Whether the current request is on the admin editor.
	 *
	 * @since 3.1.0
	 *
	 * @return bool
	 */
	public static function is_on_admin_editor() {

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
		return defined( 'REST_REQUEST' ) && REST_REQUEST && ! empty( $_GET['context'] ) && ( $_GET['context'] === 'edit' );
	}

	/**
	 * Sanitize the attributes.
	 *
	 * @since 3.1.0
	 * @since 3.3.0 Add 'appearance' attribute.
	 *
	 * @param array $attributes Attributes to sanitize.
	 *
	 * @return array
	 */
	public static function sanitize_attributes( $attributes ) {

		$sanitized_attributes = [];

		$event_list_attr = [
			[
				'name'    => 'blockId',
				'type'    => 'string',
				'default' => '',
			],
			[
				'name'    => 'venues',
				'type'    => 'array_int',
				'default' => [],
			],
			[
				'name'    => 'tags',
				'type'    => 'array_int',
				'default' => [],
			],
			[
				'name'    => 'speakers',
				'type'    => 'array_int',
				'default' => [],
			],
			[
				'name'    => 'organizers',
				'type'    => 'array_int',
				'default' => [],
			],
			[
				'name' => 'groupEventsByWeek',
				'type' => 'boolean',
			],
			[
				'name'    => 'eventsPerPage',
				'type'    => 'int',
				'default' => 10,
			],
			[
				'name'    => 'maximumEventsToShow',
				'type'    => 'int',
				'default' => 10,
			],
			[
				'name' => 'showBlockHeader',
				'type' => 'boolean',
			],
			[
				'name' => 'allowUserChangeDisplay',
				'type' => 'boolean',
			],
			[
				'name' => 'showSearch',
				'type' => 'boolean',
			],
			[
				'name' => 'showFilters',
				'type' => 'boolean',
			],
			[
				'name' => 'showDateCards',
				'type' => 'boolean',
			],
			[
				'name' => 'featuredOnly',
				'type' => 'boolean',
			],
			[
				'name' => 'showFeaturedImages',
				'type' => 'boolean',
			],
			[
				'name' => 'showDescriptions',
				'type' => 'boolean',
			],
			[
				'name'    => 'imagePosition',
				'type'    => 'string',
				'default' => 'right',
			],
			[
				'name'    => 'appearance',
				'type'    => 'string',
				'default' => 'light',
			],
		];

		foreach ( $event_list_attr as $attr ) {

			if ( $attr['type'] === 'boolean' ) {

				$sanitized_attributes[ $attr['name'] ] = ! empty( $attributes[ $attr['name'] ] ) && $attributes[ $attr['name'] ] === 'true';

			} elseif ( $attr['type'] === 'string' ) {

				$sanitized_attributes[ $attr['name'] ] = ! empty( $attributes[ $attr['name'] ] )
					? sanitize_text_field( $attributes[ $attr['name'] ] )
					: $attr['default'];

			} elseif ( $attr['type'] === 'int' ) {

				$sanitized_attributes[ $attr['name'] ] = ! empty( $attributes[ $attr['name'] ] )
					? absint( $attributes[ $attr['name'] ] )
					: $attr['default'];
			} elseif ( $attr['type'] === 'array_int' ) {

				$sanitized_attributes[ $attr['name'] ] = ! empty( $attributes[ $attr['name'] ] )
					? array_values( wp_parse_id_list( $attributes[ $attr['name'] ] ) )
					: $attr['default'];
			}
		}

		return $sanitized_attributes;
	}

	/**
	 * Get the date/time label.
	 *
	 * @since 3.1.0
	 *
	 * @param \Sugar_Calendar\Event $event The event object.
	 *
	 * @return string
	 */
	public static function get_event_datetime_label( $event ) {

		if ( $event->is_multi() ) {
			return __( 'Date/Time:', 'sugar-calendar-lite' );
		}

		return __( 'Date:', 'sugar-calendar-lite' );
	}

	/**
	 * Get the multi-day date/time.
	 *
	 * @since 3.1.0
	 * @since 3.8.2 Add start date timezone format removal for same timezone events.
	 *
	 * @param Event $event The event object.
	 *
	 * @return string|false
	 */
	public static function get_multi_day_event_datetime( $event ) {

		if ( ! $event->is_multi() ) {
			return false;
		}

		$date_format = Options::get( 'date_format' );

		$start_date = sugar_calendar_format_date_i18n( $date_format, $event->start );
		$end_date   = sugar_calendar_format_date_i18n( $date_format, $event->end );

		if ( $event->is_all_day() ) {
			return sprintf(
				/* translators: 1: start date, 2: end date. */
				esc_html__( '%1$s - %2$s', 'sugar-calendar-lite' ),
				$start_date,
				$end_date
			);
		}

		$time_format = Options::get( 'time_format' );

		return sprintf(
			/* translators: 1: start date, 2: start time, 3: end date, 4: end time. */
			'%1$s at %2$s - %3$s at %4$s',
			'<span class="sc-frontend-single-event__details__val-date">' . self::get_event_time_output( $event, $date_format ) . '</span>',
			'<span class="sc-frontend-single-event__details__val-time">' .
				self::get_event_time_output(
					$event,
					self::maybe_remove_timezone_format( $time_format, 'time', $event ),
					'start',
					false,
					( ! self::event_has_multiple_timezones( $event ) ) // Hide the conversion timezone if the event has same timezone.
				) .
			'</span>',
			'<span class="sc-frontend-single-event__details__val-date">' . self::get_event_time_output( $event, $date_format, 'end' ) . '</span>',
			'<span class="sc-frontend-single-event__details__val-time">' . self::get_event_time_output( $event, $time_format, 'end' ) . '</span>'
		);
	}

	/**
	 * Get the event date.
	 *
	 * @since 3.1.0
	 * @since 3.1.2 Refactor the method to output the datetime.
	 * @since 3.8.2 Add start date timezone format removal for same timezone events.
	 *
	 * @param Event  $event        The event object.
	 * @param string $date_or_time Accept either 'date' or 'time'.
	 */
	public static function get_event_datetime( $event, $date_or_time = 'date' ) {

		if ( $date_or_time === 'time' && $event->is_all_day() ) {
			return esc_html__( 'All Day', 'sugar-calendar-lite' );
		}

		$format = 'date_format';

		if ( $date_or_time === 'time' ) {
			$format = 'time_format';
		}

		$format = Options::get( $format );
		$output = self::get_event_time_output(
			$event,
			self::maybe_remove_timezone_format( $format, $date_or_time, $event ),
			'start',
			false,
			( ! self::event_has_multiple_timezones( $event ) ) // Hide the conversion timezone if the event has same timezone.
		);

		if ( ! empty( $event->end ) && $event->start !== $event->end ) {
			if (
				$date_or_time === 'time' ||
				$event->is_multi()
			) {
				$output .= ' - ' . self::get_event_time_output( $event, $format, 'end' );
			}
		}

		return $output;
	}

	/**
	 * Remove the timezone format from the format.
	 *
	 * @param string $format       Date time format.
	 * @param string $date_or_time Accept either 'date' or 'time'.
	 * @param Event  $event        The event object.
	 *
	 * @since 3.8.2
	 *
	 * @return string
	 */
	public static function maybe_remove_timezone_format( $format, $date_or_time, $event ) {

		// Works only for time.
		if ( $date_or_time !== 'time' ) {
			return $format;
		}

		// If start and end timezone are not the same, return the format.
		if ( self::event_has_multiple_timezones( $event ) ) {
			return $format;
		}

		/**
		 * Filters the time format characters to remove and validate.
		 *
		 * @since 3.8.2
		 *
		 * @param array  $format_chars    Array containing timezone symbols, time identifiers, and separators.
		 * @param string $format          The format saved in the options.
		 * @param string $date_or_time    Accept either 'date' or 'time'.
		 * @param Event  $event           The event object.
		 *
		 * @return array
		 */
		$format_chars = apply_filters(
			'sugar_calendar_helpers_maybe_remove_timezone_format_characters',
			[
				'timezone_format_symbols' => [ 'e', 'O', 'T', 'Z', 'P' ],
				'time_format_identifiers' => [ 'g', 'G', 'h', 'H', 'i', 's', 'u', 'A', 'a' ],
				'format_separators'       => [ ':', '/', '-', ',', ';', ' ' ],
			],
			$format,
			$date_or_time,
			$event
		);

		// Return if no timezone symbols are found.
		if ( empty( $format_chars['timezone_format_symbols'] ) ) {
			return $format;
		}

		foreach ( $format_chars['timezone_format_symbols'] as $symbol ) {
			$format = str_replace( $symbol, '', $format );
		}

		// Character-by-character time format validation and cleanup.
		$chars       = str_split( $format );
		$chars_count = count( $chars );

		$last_valid_index = -1;

		for ( $i = 1; $i < $chars_count - 1; $i++ ) {

			$prev_char = $chars[ $i - 1 ];
			$curr_char = $chars[ $i ];
			$next_char = $chars[ $i + 1 ];

			// Check if current character is a separator.
			if ( in_array( $curr_char, $format_chars['format_separators'], true ) ) {

				// Check if previous and next characters are time identifiers.
				if ( in_array( $prev_char, $format_chars['time_format_identifiers'], true ) && in_array( $next_char, $format_chars['time_format_identifiers'], true ) ) {

					$last_valid_index = $i + 1; // Include the next character.
				}
			}
		}

		// If we found a valid separator pattern, cut the string.
		if ( $last_valid_index > 0 ) {
			$format = implode( '', array_slice( $chars, 0, $last_valid_index + 1 ) );
		}

		// Normalize excess whitespace.
		return preg_replace( '/\s+/', ' ', trim( $format ) );
	}

	/**
	 * Check if an event has different start and end timezones.
	 *
	 * @since 3.8.2
	 *
	 * @param Event $event The event object.
	 *
	 * @return bool True if the event has different start and end timezones.
	 */
	public static function event_has_multiple_timezones( $event ) {

		// All-day events don't have timezones.
		if ( $event->is_all_day() ) {
			return false;
		}

		// If both timezones are empty, they're the same.
		if ( empty( $event->start_tz ) && empty( $event->end_tz ) ) {
			return false;
		}

		// Compare the timezones.
		return $event->start_tz !== $event->end_tz;
	}

	/**
	 * Get the UTC offset (e.g. `+0100`) for the `<time datetime>` attribute,
	 * computed from the event's OWN stored time zone -- independent of the
	 * site's `timezone_type` setting.
	 *
	 * `sugar_calendar_get_timezone_object()` bails to `false` whenever
	 * `sugar_calendar_is_timezone_floating()` is true, which it is for any
	 * site with `timezone_type` set to "off" (the plugin default). That
	 * short-circuit is correct for the DISPLAYED time (a floating-mode site
	 * intentionally shows the raw stored wall time with no conversion), but
	 * it also discarded the timezone before the machine-readable `datetime`
	 * attribute's offset was computed, so every event rendered `+0000`
	 * regardless of its real zone. This replicates only the normalization
	 * `sugar_calendar_get_timezone_object()` performs AFTER its floating
	 * bail, so the attribute's offset is always correct while the
	 * server-rendered text and `data-timezone` are left untouched. One
	 * client-side consequence is intended: with "Visitor Conversion" on,
	 * `sc-time-zones.js` re-formats the visible text from this attribute, so
	 * those sites now convert from the event's real zone instead of reading
	 * the stored wall time as UTC.
	 *
	 * @since 3.13.0
	 *
	 * @param string $event_time The event's stored datetime (e.g. `start`, `end`).
	 * @param string $timezone   The event's stored time zone (Olson ID, manual
	 *                           `UTC+N` offset, `floating`, or empty).
	 *
	 * @return string The offset in `+HHMM`/`-HHMM` format, or '' if the event
	 *                is genuinely floating or the stored time zone can't be parsed.
	 */
	private static function get_event_time_output_offset( $event_time, $timezone ) {

		$offset = '';

		if ( ! empty( $timezone ) && ( strtolower( $timezone ) !== 'floating' ) ) {

			// Same normalization `sugar_calendar_get_timezone_object()` does,
			// minus its `sugar_calendar_is_timezone_floating()` bail.
			$normalized_tz = sugar_calendar_validate_timezone(
				$timezone,
				[
					'allow_utc'    => true,
					'allow_manual' => true,
					'allow_empty'  => true,
				]
			);

			$normalized_tz = sugar_calendar_is_manual_timezone_offset( $normalized_tz )
				? sugar_calendar_get_manual_timezone_offset_id( $normalized_tz )
				: $normalized_tz;

			if ( ! empty( $normalized_tz ) ) {

				try {

					$dto = new DateTime( $event_time, new DateTimeZone( $normalized_tz ) );

					$offset = $dto->format( 'O' );

				} catch ( Exception $e ) {

					// Unparseable stored time zone -- degrade to no offset
					// rather than fatal the page.
					$offset = '';
				}
			}
		}

		/**
		 * Filters the computed `<time datetime>` offset for an event time output.
		 *
		 * The pre-3.13.0 code path ran the offset through the
		 * `sugar_calendar_get_timezone_offset` filter; this is the
		 * equivalent extension point for the per-event-timezone offset
		 * computed here.
		 *
		 * @since 3.13.0
		 *
		 * @param string $offset     The computed offset (e.g. `+0100`), or '' if none.
		 * @param string $event_time The event's stored datetime.
		 * @param string $timezone   The event's stored time zone.
		 */
		return apply_filters( 'sugar_calendar_helpers_event_time_output_offset', $offset, $event_time, $timezone );
	}

	/**
	 * Get the event time output.
	 *
	 * The output is the event time wrapped in `<time>` tag with the datetime attribute.
	 *
	 * @since 3.1.2
	 * @since 3.2.0 Support 'recurrence_end' as the event time type.
	 * @since 3.8.2 Add support for conversion format.
	 * @since 3.13.0 Compute the `<time datetime>` offset from the event's own
	 *               time zone, independent of the `timezone_type` setting.
	 *
	 * @param Event  $event             The event object.
	 * @param string $format            The format saved in the options.
	 * @param string $event_time_type   Accepts 'start', 'end', 'recurrence_start', 'recurrence_end'.
	 * @param bool   $output_array      Whether to output an array or not.
	 * @param bool   $conversion_format Whether to use the conversion format.
	 *
	 * @return string|array
	 */
	public static function get_event_time_output(
		$event,
		$format,
		$event_time_type = 'start',
		$output_array = false,
		$conversion_format = false
	) { // phpcs:ignore Generic.Metrics.CyclomaticComplexity.TooHigh

		// Default format.
		$time_attr_format = 'Y-m-d\TH:i:s';
		$time_attr_tz     = 'floating';

		if ( $event_time_type === 'end' ) {
			$event_timezone = $event->end_tz;
			$event_time     = $event->end;
		} elseif ( $event_time_type === 'recurrence_end' ) {
			$event_timezone = $event->recurrence_end_tz;
			$event_time     = $event->recurrence_end;
		} elseif ( $event_time_type === 'recurrence_start' && ! empty( $event->parent_event_start ) ) {
			$event_timezone = $event->start_tz;
			$event_time     = $event->parent_event_start;
		} else {
			$event_timezone = $event->start_tz;
			$event_time     = $event->start;
		}

		if ( ! empty( $event_timezone ) ) {

			$offset = self::get_event_time_output_offset( $event_time, $event_timezone );

			$time_attr_format = "Y-m-d\TH:i:s{$offset}";
			$time_attr_tz     = $event_timezone;
		}

		$time_attr_format .= VisitorConversionOffset::for_event( $event, $event_time, $event_timezone, (bool) Options::get( 'timezone_convert' ) );

		// The `<time>` datetime attribute.
		if ( $event_time_type === 'end' ) {
			$time_attr_dt = $event->end_date( $time_attr_format );

			// Fallback timezone to start time timezone if it's not empty.
			if ( $time_attr_tz === 'floating' && ! empty( $event->start_tz ) ) {
				$time_attr_tz = $event->start_tz;
			}
		} else {
			$time_attr_dt = $event->start_date( $time_attr_format );
		}

		if ( $output_array ) {
			return [
				'datetime' => $time_attr_dt,
				'value'    => sugar_calendar_format_date_i18n( $format, $event_time, $time_attr_tz ),
			];
		}

		$conversion_format_attr = '';

		if ( $conversion_format ) {

			/**
			 * Filters the conversion time format.
			 *
			 * @since 3.8.2
			 *
			 * @param string $conversion_time_format The conversion time format.
			 * @param Event  $event                  The event object.
			 * @param string $event_time_type        Accepts 'start', 'end', 'recurrence_start', 'recurrence_end'.
			 */
			$conversion_time_format = apply_filters(
				'sugar_calendar_helpers_get_event_time_output_conversion_time_format',
				$format,
				$event,
				$event_time_type
			);

			$conversion_format_attr = wp_sprintf( ' data-conversion-format="%s"', $conversion_time_format );
		}

		return sprintf(
			'<time datetime="%1$s" title="%2$s" data-timezone="%3$s"%5$s>%4$s</time>',
			esc_attr( $time_attr_dt ),
			esc_attr( $time_attr_dt ),
			esc_attr( $time_attr_tz ),
			esc_html( sugar_calendar_format_date_i18n( $format, $event_time, $time_attr_tz ) ),
			$conversion_format_attr
		);
	}

	/**
	 * Whether to allow visitor timezone conversion for the calendar shortcode.
	 *
	 * @since 3.1.2
	 *
	 * @return int
	 */
	public static function should_allow_visitor_tz_convert_cal_shortcode() {

		return absint(
			/**
			 * Filter whether to allow visitor timezone conversion for the calendar shortcode.
			 *
			 * @since 3.1.2
			 *
			 * @param int $allow_visitor_tz_convert_cal_shortcode Whether to allow visitor timezone conversion for the calendar shortcode.
			 */
			apply_filters(
				'sugar_calendar_helpers_allow_visitor_tz_convert_cal_shortcode',
				absint( Options::get( 'timezone_convert' ) )
			)
		);
	}

	/**
	 * Get the valid UTC offset given a UTC string.
	 *
	 * Example.
	 * If the passed `$utc_string` is UTC+7.5, the function will return +07:30.
	 *
	 * @since 3.2.1
	 *
	 * @param string $utc_string The UTC string.
	 *
	 * @return false|string
	 */
	public static function get_valid_utc_offset( $utc_string ) { // phpcs:ignore Generic.Metrics.CyclomaticComplexity.TooHigh

		$utc_string = trim( strtoupper( $utc_string ) );

		if ( strpos( $utc_string, 'UTC' ) !== 0 ) {
			return false;
		}

		if ( ! preg_match( '/^UTC([+-])(\d{1,2})(\.5)?$/', $utc_string, $matches ) ) {
			return false;
		}

		$sign      = $matches[1];
		$hours     = intval( $matches[2] );
		$half_hour = isset( $matches[3] ) && $matches[3] === '.5';

		// Validate hours.
		if ( $hours > 14 ) {
			return false;
		}

		// Special case for UTC+14 and UTC-12.
		if (
			( $sign === '+' && $hours === 14 && $half_hour ) ||
			( $sign === '-' && $hours === 12 && $half_hour )
		) {
			return false;
		}

		// Calculate total offset in minutes.
		$total_minutes = $hours * 60 + ( $half_hour ? 30 : 0 );

		if ( $sign === '-' ) {
			$total_minutes = -$total_minutes;
		}

		// Format the offset string directly from the calculated minutes.
		$abs_minutes = abs( $total_minutes );
		$hours       = floor( $abs_minutes / 60 );
		$minutes     = $abs_minutes % 60;
		$sign        = ( $total_minutes >= 0 ) ? '+' : '-';

		return sprintf( '%s%02d:%02d', $sign, $hours, $minutes );
	}

	/**
	 * Get the manual UTC offset timezone to display.
	 *
	 * @since 3.2.1
	 *
	 * @param string $timezone The timezone string.
	 *
	 * @return string
	 */
	public static function get_manual_utc_offset_timezone_display( $timezone ) {

		$offset = self::get_valid_utc_offset( $timezone );

		if ( $offset ) {
			return $timezone;
		}

		// Get the manual offset.
		$offset = sugar_calendar_get_manual_timezone_offset( 'now', $timezone );

		// Make the offset string.
		$offset_st = ( $offset > 0 )
			? "-{$offset}"
			: '+' . absint( $offset );

		// Make the Unknown time zone string.
		$retval = "Etc/GMT{$offset_st}";

		// Filter & return.
		return $retval;
	}

	/**
	 * Whether password-protected events should be filtered out of front-end
	 * block queries for the current request.
	 *
	 * Returns true for anonymous visitors and roles below editor.
	 * Returns false for editor, admin, and any custom role granted edit_posts.
	 *
	 * Used by the Calendar block, the Event List block, and the popover AJAX
	 * endpoint to scope password-protected event exclusion at the request
	 * level. Per-row capability checks (current_user_can('edit_post', $id))
	 * cannot be expressed in SQL, so we use the broader edit_posts cap as
	 * the request-scope gate — matching WP_Query's has_password semantics.
	 *
	 * @since 3.11.1
	 *
	 * @return bool True when password-protected events should be hidden.
	 */
	public static function should_filter_password_protected_events() {

		return ! current_user_can( 'edit_posts' );
	}

	/**
	 * Get the event-related post types: the core `sc_event` post type plus
	 * the Pro `sc_recurring_event` post type (used by AdvancedRecurring after
	 * migrating an event with a recurrence pattern).
	 *
	 * `'sc_recurring_event'` is a literal string, not a Pro class reference —
	 * this keeps the method Lite-safe; the post type simply never exists on a
	 * Lite install, so it's a harmless no-op there.
	 *
	 * @since 3.14.0
	 *
	 * @return string[] Event post type slugs.
	 */
	public static function get_event_post_types() {

		return [ sugar_calendar_get_event_post_type_id(), 'sc_recurring_event' ];
	}

	/**
	 * Get the wp_posts IDs of every published, password-protected event post.
	 *
	 * Covers both the core `sc_event` post type and the Pro `sc_recurring_event`
	 * post type (used by AdvancedRecurring after migrating an event with a
	 * recurrence pattern). Cached per-request via a static property so repeat
	 * calls within a single block render don't re-query. Typically returns an
	 * empty array because most sites have no password-protected events.
	 *
	 * @since 3.11.1
	 *
	 * @return int[] Post IDs of password-protected event posts (both post types).
	 */
	public static function get_password_protected_event_ids() {

		static $cache = null;

		if ( $cache !== null ) {
			return $cache;
		}

		global $wpdb;

		$post_types   = self::get_event_post_types();
		$placeholders = implode( ', ', array_fill( 0, count( $post_types ), '%s' ) );

		$ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query against a custom Sugar Calendar table.
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $placeholders is a fixed string of '%s' tokens, not user input.
				"SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( {$placeholders} ) AND post_status = %s AND post_password != ''",
				...array_merge( $post_types, [ 'publish' ] )
			)
		);

		$cache = array_map( 'intval', $ids );

		return $cache;
	}

	/**
	 * Get the upcoming events list with recurring events.
	 *
	 * @since 3.3.0
	 * @since 3.4.0 Added support for the 'search' parameter.
	 * @since 3.4.0 Use `$wpdb->prefix` instead of hardcoding 'wp_'.
	 * @since 3.5.0 Added support for the 'venues' parameter.
	 * @since 3.6.0 Changed the method signature to accept an array of arguments.
	 * @since 3.7.0 Fixed issue with not displaying on-going events.
	 * @since 3.7.0 Added support for the 'tags' parameter.
	 * @since 3.7.2 Fixed issue with non-array calendar args.
	 * @since 3.11.0 Added support to `show_past_only` args.
	 * @since 3.11.1 Added optional `has_password` arg.
	 * @since 3.14.0 Added optional `featured` arg.
	 * @since 3.18.0 Added optional `starting_from_today` arg.
	 *
	 * @param array $args       The arguments to get the events.
	 *                          Pass `'has_password' => false` to exclude password-protected
	 *                          events when the current user lacks the `edit_posts` capability.
	 *                          Omit (default) to preserve current behavior for non-block callers.
	 *                          Pass `'featured' => true` to return only featured events.
	 *                          Pass `'starting_from_today' => true` to leave out events that
	 *                          started before today and are still running.
	 * @param array $attributes The block attributes.
	 *
	 * @return Event[]
	 */
	public static function get_upcoming_events_list_with_recurring( $args, $attributes ) { // phpcs:ignore Generic.Metrics.CyclomaticComplexity.TooHigh

		$default_args = [
			'number'              => 5,
			'calendar_ids'        => [],
			'search'              => '',
			'offset'              => 0,
			'show_past_only'      => false,
			'event_order'         => 'asc',
			'featured'            => false,
			'days_of_week'        => [],
			'time_of_day'         => [],
			'starting_from_today' => false,
		];

		$args = wp_parse_args(
			$args,
			$default_args
		);

		$args['number'] = absint( $args['number'] );

		if ( empty( $args['number'] ) ) {
			$args['number'] = $default_args['number'];
		}

		// Include an additional `1` result to check if there are more events.
		++$args['number'];

		$args['offset'] = absint( $args['offset'] );

		if ( empty( $args['offset'] ) ) {
			$args['offset'] = $default_args['offset'];
		}

		// Validate event_order to prevent unexpected values.
		if ( ! in_array( $args['event_order'], [ 'asc', 'desc' ], true ) ) {
			$args['event_order'] = 'asc';
		}

		/**
		 * Filters the upcoming events list with recurring events.
		 *
		 * @since 3.6.0
		 *
		 * @param Event[]|false $upcoming_events The upcoming events list with recurring events.
		 * @param array         $args            The arguments to get the events.
		 * @param array         $attributes      The block attributes.
		 */
		$upcoming_events = apply_filters(
			'sugar_calendar_helpers_get_upcoming_events_list_with_recurring',
			false,
			$args,
			$attributes
		);

		if ( $upcoming_events !== false ) {
			return $upcoming_events;
		}

		global $wpdb;

		$calendars_left_join = '';
		$where_calendars     = '';

		// Get the category left join and where queries if necessary.
		if ( ! empty( $args['calendar_ids'] ) ) {

			if ( ! is_array( $args['calendar_ids'] ) ) {
				$args['calendar_ids'] = [ $args['calendar_ids'] ];
			}

			$term_taxonomy_ids = array_filter( array_map( 'absint', $args['calendar_ids'] ) );

			// Convert term IDs to term taxonomy IDs for the SQL query.
			$term_taxonomy_ids = get_terms(
				[
					'taxonomy'   => 'sc_event_category',
					'include'    => $term_taxonomy_ids,
					'fields'     => 'tt_ids',
					'hide_empty' => false,
				]
			);

			if ( ! empty( $term_taxonomy_ids ) ) {
				/**
				 * Filters the term taxonomy IDs for calendar filters in upcoming events query.
				 *
				 * @since 3.12.0
				 *
				 * @param array $term_taxonomy_ids Array of term taxonomy IDs.
				 * @param array $args              The arguments to get the events.
				 * @param array $attributes        The block attributes.
				 */
				$term_taxonomy_ids = apply_filters(
					'sugar_calendar_helpers_upcoming_events_calendar_ids',
					$term_taxonomy_ids,
					$args,
					$attributes
				);
			}

			if ( ! empty( $term_taxonomy_ids ) ) {
				$calendars_left_join = 'LEFT JOIN ' . $wpdb->term_relationships . ' AS cal_terms ON ' . $wpdb->prefix . 'sc_events.object_id = cal_terms.object_id';
				$where_calendars     = $wpdb->prepare(
					'AND ( cal_terms.term_taxonomy_id IN (%1$s) )',
					implode( ',', $term_taxonomy_ids )
				);
			}
		}

		// DISTINCT before the LIMIT: an event in two picked calendars or tags joins twice and
		// would repeat on the next page. MySQL needs the ORDER BY columns selected with DISTINCT.
		$select_query = 'SELECT DISTINCT ' . $wpdb->prefix . 'sc_events.id, ' . $wpdb->prefix . 'sc_events.`start`, ' . $wpdb->prefix . 'sc_events.`end` FROM ' . $wpdb->prefix . 'sc_events';

		// Whether the caller opted in to hiding password-protected events
		// (the Calendar / Event List blocks set this; other callers don't).
		$filter_password_protected =
			isset( $args['has_password'] )
			&& $args['has_password'] === false
			&& self::should_filter_password_protected_events();

		// Force the wp_posts JOIN if the password filter is active, even when
		// the ghost-event filter is overridden off — we need the post_password
		// column in scope for the WHERE clause below.
		$exclude_ghost = apply_filters( 'sugar_calendar_exclude_ghost_events', true );

		if ( $exclude_ghost || $filter_password_protected ) {
			$select_query .= ' INNER JOIN ' . $wpdb->posts . ' ON ' . $wpdb->prefix . 'sc_events.object_id = ' . $wpdb->posts . '.ID';
		}

		if ( ! empty( $calendars_left_join ) ) {
			$select_query .= ' ' . $calendars_left_join;
		}

		$now = UpcomingEventsSql::get_now();

		// Date filter: past events use `end < NOW()`, upcoming uses `end >= NOW()`.
		$date_operator = ! empty( $args['show_past_only'] ) ? '<' : '>=';

		$where_query = $wpdb->prepare(
			'WHERE ' . $wpdb->prefix . 'sc_events.status = "publish" AND ' . $wpdb->prefix . 'sc_events.object_subtype = "sc_event" AND '
			. $wpdb->prefix . 'sc_events.`end` ' . $date_operator . ' %s', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Whitelisted comparison operator (< or >=), not user input.
			$now
		);

		$where_query .= UpcomingEventsSql::starting_from_today( $args, $now, $wpdb->prefix . 'sc_events.`start`' );

		// Exclude password-protected events when the caller opted in.
		if ( $filter_password_protected ) {
			$where_query .= ' AND ' . $wpdb->posts . '.post_password = \'\'';
		}

		// Restrict to featured events when the caller opted in.
		if ( ! empty( $args['featured'] ) ) {
			$where_query .= Featured::get_exists_sql( $wpdb->prefix . 'sc_events' );
		}

		if ( ! empty( $args['days_of_week'] ) ) {
			$where_query .= self::get_days_of_week_sql(
				$wpdb->prefix . 'sc_events.`start`',
				$wpdb->prefix . 'sc_events.`end`',
				$args['days_of_week']
			);
		}

		if ( ! empty( $args['time_of_day'] ) ) {
			$where_query .= self::get_time_of_day_sql(
				$wpdb->prefix . 'sc_events.`start`',
				$wpdb->prefix . 'sc_events.`end`',
				$wpdb->prefix . 'sc_events.`all_day`',
				$args['time_of_day']
			);
		}

		if ( ! empty( $where_calendars ) ) {
			$where_query .= ' ' . $where_calendars;
		}

		if ( ! empty( $args['search'] ) ) {
			$where_query .= $wpdb->prepare(
				' AND ' . $wpdb->prefix . 'sc_events.title LIKE %s',
				'%' . $wpdb->esc_like( $args['search'] ) . '%'
			);
		}

		// Visitor-ticked tags win; otherwise keep the author's restriction, as AbstractBlock::get_tags() does.
		$tags = ! empty( $attributes['tags'] ) ? $attributes['tags'] : ( $attributes['tagsFilter'] ?? [] );

		// Add tags filter.
		if ( ! empty( $tags ) ) {

			$tag_ids = array_filter( array_map( 'absint', (array) $tags ) );

			if ( ! empty( $tag_ids ) ) {
				/**
				 * Filters the tag IDs for tag filters in upcoming events query.
				 *
				 * @since 3.12.0
				 *
				 * @param array $tag_ids     Array of tag IDs.
				 * @param array $args        The arguments to get the events.
				 * @param array $attributes  The block attributes.
				 */
				$tag_ids = apply_filters(
					'sugar_calendar_helpers_upcoming_events_tag_ids',
					$tag_ids,
					$args,
					$attributes
				);
			}

			if ( ! empty( $tag_ids ) ) {
				// Add tag JOIN - using standard WordPress term relationships table.
				$tag_taxonomy_id = TagsHelpers::get_tags_taxonomy_id();

				$select_query .= ' INNER JOIN ' . $wpdb->term_relationships . ' AS tag_terms ON ' . $wpdb->prefix . 'sc_events.object_id = tag_terms.object_id';
				$select_query .= ' INNER JOIN ' . $wpdb->term_taxonomy . ' AS tag_taxonomy ON tag_terms.term_taxonomy_id = tag_taxonomy.term_taxonomy_id';

				// Add tag WHERE clause - filter by taxonomy and tag IDs.
				$placeholders = implode( ',', array_fill( 0, count( $tag_ids ), '%d' ) );
				$where_query .= $wpdb->prepare(
					' AND tag_taxonomy.taxonomy = %s AND tag_taxonomy.term_id IN (' . $placeholders . ')', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Placeholders are a generated %d list; values bound below.
					array_merge( [ $tag_taxonomy_id ], $tag_ids )
				);
			}
		}

		/**
		 * Filters the WHERE clause of the upcoming events query.
		 *
		 * @since 3.17.0
		 *
		 * @param string $where_query The WHERE clause.
		 * @param array  $args        The arguments to get the events.
		 * @param array  $attributes  The block attributes.
		 */
		$where_query = (string) apply_filters(
			'sugar_calendar_helpers_upcoming_events_where',
			$where_query,
			$args,
			$attributes
		);

		if ( ! empty( $args['show_past_only'] ) ) {
			$order_column    = $wpdb->prefix . 'sc_events.`end`';
		} else {
			$order_column    = $wpdb->prefix . 'sc_events.start';
		}

		$order_by = $wpdb->prepare(
			'ORDER BY ' . $order_column . ' ' . $args['event_order'] . ', ' . $wpdb->prefix . 'sc_events.id ' . $args['event_order'] . ' LIMIT %d OFFSET %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Column name and asc/desc order are whitelisted above.
			$args['number'],
			$args['offset']
		);

		$final_query = $select_query . ' ' . $where_query . ' ' . $order_by;

		// The query below is prepared/sanitized individually: identifiers are code-controlled and all user values are bound via $wpdb->prepare() above.
		$event_ids = $wpdb->get_results( $final_query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query against a custom Sugar Calendar table.

		if ( empty( $event_ids ) ) {
			return [];
		}

		$sugar_calendar_events_args = [
			'id__in'  => wp_list_pluck( $event_ids, 'id' ),
			// Without this the query defaults to 30 and drops rows already selected.
			'number'  => count( $event_ids ),
			// This is the order the caller renders and trims, so it needs the id
			// tiebreak: events sharing a start would otherwise come back in a
			// different order per page and the one on the boundary is dropped.
			'orderby' => ! empty( $args['show_past_only'] ) ? [ 'end', 'id' ] : [ 'start', 'id' ],
			'order'   => $args['event_order'],
		];

		return sugar_calendar_get_events( $sugar_calendar_events_args );
	}

	/**
	 * Sanitizes the start MySQL datetime, so that
	 * if all-day, time is set to midnight.
	 *
	 * @since 2.0.5
	 * @since 3.3.0 Moved to Helpers class.
	 *
	 * @param string $start   The start time, in MySQL format.
	 * @param string $end     The end time, in MySQL format.
	 * @param bool   $all_day True|False, whether the event is all-day.
	 *
	 * @return string
	 */
	public static function sanitize_start( $start = '', $end = '', $all_day = false ) {

		// Bail early if start or end are empty or malformed.
		if ( empty( $start ) || empty( $end ) || ! is_string( $start ) || ! is_string( $end ) ) {
			return $start;
		}

		// Check if the user attempted to set an end date and/or time.
		$start_int = strtotime( $start );

		// All day events end at the final second.
		if ( $all_day === true ) {
			$start_int = gmmktime(
				0,
				0,
				0,
				gmdate( 'n', $start_int ),
				gmdate( 'j', $start_int ),
				gmdate( 'Y', $start_int )
			);
		}

		// Format.
		$retval = gmdate( 'Y-m-d H:i:s', $start_int );

		// Return the new start.
		return $retval;
	}

	/**
	 * Original function - \Sugar_Calendar\Admin\Editor\Meta.
	 * overridden due to has_end() function.
	 *
	 * Sanitizes the end MySQL datetime, so that:
	 *
	 * - It does not end before it starts.
	 * - It is at least as long as the minimum event duration (if exists).
	 * - If the date is empty, the time can still be used.
	 * - If both the date and the time are empty, it will equal the start.
	 *
	 * @since 3.0.0
	 *
	 * @param string $end     The end time, in MySQL format.
	 * @param string $start   The start time, in MySQL format.
	 * @param bool   $all_day True|False, whether the event is all-day.
	 *
	 * @return string
	 */
	public static function sanitize_end( $end = '', $start = '', $all_day = false ) { // phpcs:ignore Generic.Metrics.CyclomaticComplexity.TooHigh

		// Bail early if start or end are empty or malformed.
		if ( empty( $start ) || empty( $end ) || ! is_string( $start ) || ! is_string( $end ) ) {
			return $end;
		}

		// See if there a minimum duration to enforce.
		$minimum = sugar_calendar_get_minimum_event_duration();

		// Convert to integers for faster comparisons.
		$start_int = strtotime( $start );
		$end_int   = strtotime( $end );

		// Calculate the end, based on a minimum duration (if set).
		$end_compare = ! empty( $minimum )
			? strtotime( '+' . $minimum, $end_int )
			: $end_int;

		// Check if the user attempted to set an end date and/or time.
		$has_end = true;

		// Bail if event duration exceeds the minimum (great!).
		if ( $end_compare > $start_int ) {
			return $end;
		}

		// ...or the user attempted an end date and this isn't an all-day event.
		if ( $all_day === false ) {
			// If there is a minimum, the new end is the start + the minimum.
			if ( ! empty( $minimum ) ) {
				$end_int = strtotime( '+' . $minimum, $start_int );

				// If there isn't a minimum, then the end needs to be rejected.
			} else {
				$has_end = false;
			}
		}

		// The above logic deterimned that the end needs to equal the start.
		// This is how events are allowed to have a start without a known end.
		if ( $has_end === false ) {
			$end_int = $start_int;
		}

		// All day events end at the final second.
		if ( $all_day === true ) {
			$end_int = mktime(
				23,
				59,
				59,
				gmdate( 'n', $end_int ),
				gmdate( 'j', $end_int ),
				gmdate( 'Y', $end_int )
			);
		}

		// Return the new end.
		return gmdate( 'Y-m-d H:i:s', $end_int );
	}

	/**
	 * Sanitizes the all-day value.
	 *
	 * - If times align, all-day is made true
	 *
	 * @since 2.0.5
	 * @since 3.3.0 Moved to Helpers class.
	 *
	 * @param bool   $all_day True|False, whether the event is all-day.
	 * @param string $start   The start time, in MySQL format.
	 * @param string $end     The end time, in MySQL format.
	 *
	 * @return string
	 */
	public static function sanitize_all_day( $all_day = false, $start = '', $end = '' ) {

		// Bail early if start or end are empty or malformed.
		if ( empty( $start ) || empty( $end ) || ! is_string( $start ) || ! is_string( $end ) ) {
			return $start;
		}

		// Check if the user attempted to set an end date and/or time.
		$start_int = strtotime( $start );
		$end_int   = strtotime( $end );

		// Starts at midnight and ends 1 second before.
		if (
			( '00:00:00' === gmdate( 'H:i:s', $start_int ) )
			&&
			( '23:59:59' === gmdate( 'H:i:s', $end_int ) )
		) {
			$all_day = true;
		}

		// Return the new start.
		return (bool) $all_day;
	}

	/**
	 * Sanitize a timezone value.
	 *
	 * - it can be empty                     (Floating)
	 * - it can be valid PHP/Olson time zone (America/Chicago)
	 * - it can be UTC offset                (UTC-13)
	 *
	 * @since 2.1.0
	 * @since 3.3.0 Moved to Helpers class.
	 *
	 * @param string $timezone1 First timezone.
	 * @param string $timezone2 Second timezone.
	 * @param string $all_day   Whether the event spans a full day.
	 *
	 * @return string
	 */
	public static function sanitize_timezone( $timezone1 = '', $timezone2 = '', $all_day = false ) {

		// Default return value.
		$retval = $timezone1;

		// All-day events have no time zones.
		if ( ! empty( $all_day ) ) {
			$retval = '';

			// Not all-day, so check time zones.
		} else {

			// Maybe fallback to whatever time zone is not empty.
			$retval = ! empty( $timezone1 )
				? $timezone1
				: $timezone2;
		}

		// Sanitize & return.
		return sugar_calendar_sanitize_timezone( $retval );
	}

	/**
	 * Wrapper for set_time_limit to see if it is enabled.
	 *
	 * @since 3.3.0
	 *
	 * @param int $limit Time limit.
	 */
	public static function set_time_limit( $limit = 0 ) {

		if ( function_exists( 'set_time_limit' ) && false === strpos( ini_get( 'disable_functions' ), 'set_time_limit' ) && ! ini_get( 'safe_mode' ) ) { // phpcs:ignore PHPCompatibility.IniDirectives.RemovedIniDirectives.safe_modeDeprecatedRemoved
			@set_time_limit( $limit ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
	}

	/**
	 * Remove UTF-8 BOM signature if it presents.
	 *
	 * @since 3.3.0
	 *
	 * @param string $str String to process.
	 *
	 * @return string
	 */
	public static function remove_utf8_bom( $str ): string {

		if ( strpos( bin2hex( $str ), 'efbbbf' ) === 0 ) {
			$str = substr( $str, 3 );
		}

		return $str;
	}

	/**
	 * Get the English weekday name by number.
	 *
	 * @since 3.3.0
	 *
	 * @param int $num The number of the weekday.
	 *
	 * @return false|string Returns the English weekday name or `false` if not found.
	 */
	public static function get_english_weekday_by_number( $num ) {

		$weekdays = [
			'Sunday',
			'Monday',
			'Tuesday',
			'Wednesday',
			'Thursday',
			'Friday',
			'Saturday',
		];

		if ( ! empty( $weekdays[ $num ] ) ) {
			return $weekdays[ $num ];
		}

		return false;
	}

	/**
	 * Get the no events message for the legacy event list.
	 *
	 * @since 3.4.0
	 *
	 * @param string $display The display type. This can be 'all', 'upcoming', or 'past'. Default 'all'.
	 *
	 * @return string
	 */
	public static function get_no_events_message_for_legacy_event_list( $display = 'all' ) {

		$no_events_message = __( 'There are no events to display.', 'sugar-calendar-lite' );

		switch ( $display ) {
			case 'upcoming':
				$no_events_message = __( 'There are no upcoming events to display.', 'sugar-calendar-lite' );
				break;

			case 'past':
				$no_events_message = __( 'There are no past events to display.', 'sugar-calendar-lite' );
				break;
		}

		return $no_events_message;
	}

	/**
	 * Get coordinates from an address using Google Maps API.
	 *
	 * @since 3.5.0
	 *
	 * @param string $address       Address to geocode.
	 * @param bool   $force_refresh Whether to force a refresh of the coordinates.
	 *
	 * @return array|false
	 */
	public static function get_coordinates_from_address( $address, $force_refresh = false ) {

		$features            = Plugin::instance()->get_common_features();
		$feature_google_maps = $features->get_feature( 'GoogleMaps' );

		return $feature_google_maps->get_coordinates( $address, $force_refresh );
	}

	/**
	 * Return the Google Maps API Key from options.
	 *
	 * @since 3.5.0
	 *
	 * @return string
	 */
	public static function get_google_maps_api_key() {

		return Options::get( 'maps_google_api_key', '' );
	}

	/**
	 * Load compatibility hooks.
	 *
	 * @since 3.5.1
	 *
	 * @return void
	 */
	public static function load_compatibility_hooks() {

		// Detect if ACF is active.
		if ( function_exists( 'acf' ) ) {

			// Load compatibility script.
			add_action( 'admin_enqueue_scripts', [ self::class, 'load_compatibility_script_acf' ], 999 );
		}
	}

	/**
	 * Load compatibility script.
	 *
	 * @since 3.5.1
	 *
	 * @return void
	 */
	public static function load_compatibility_script_acf() {

		wp_register_script(
			'sugar-calendar-admin-compatibility-acf',
			SC_PLUGIN_ASSETS_URL . 'js/compatibility/sc-compatibility-acf' . WP::asset_min() . '.js',
			[ 'jquery' ],
			self::get_asset_version(),
			true
		);

		wp_enqueue_script( 'sugar-calendar-admin-compatibility-acf' );
	}

	/**
	 * Get the version used in our assets.
	 *
	 * @since 3.6.0
	 *
	 * @return int|string
	 */
	public static function get_asset_version() {

		if ( defined( 'SC_SCRIPT_DEBUG' ) && SC_SCRIPT_DEBUG ) {
			return time();
		}

		return SC_PLUGIN_VERSION;
	}

	/**
	 * Get the weekday abbreviation.
	 *
	 * @since 3.6.0
	 *
	 * @param \DateTime $day Datetime object.
	 *
	 * return string
	 */
	public static function get_weekday_abbrev( $day ) {

		global $wp_locale;

		$weekday_abbrev = $day->format( 'D' );

		if (
			isset( $wp_locale->weekday[ $day->format( 'w' ) ] ) &&
			isset( $wp_locale->weekday_abbrev[ $wp_locale->weekday[ $day->format( 'w' ) ] ] )
		) {
			$weekday_abbrev = $wp_locale->weekday_abbrev[ $wp_locale->weekday[ $day->format( 'w' ) ] ];
		}

		/**
		 * Filters the weekday abbreviation.
		 *
		 * @since 3.6.0
		 *
		 * @param string    $weekday_abbrev The weekday abbreviation.
		 * @param \DateTime $day            Datetime object.
		 */
		return apply_filters(
			'sugar_calendar_helpers_get_weekday_abbrev',
			$weekday_abbrev,
			$day
		);
	}

	/**
	 * Get the event slug.
	 *
	 * @since 3.6.1
	 *
	 * @return string
	 */
	public static function get_event_slug() {

		if (
			defined( 'SC_EVENTS_SLUG' ) &&
			! empty( SC_EVENTS_SLUG )
		) {
			$slug = SC_EVENTS_SLUG;
		} else {
			$slug = 'events';
		}

		return $slug;
	}

	/**
	 * Check if an event exists.
	 *
	 * @param int $event_id Event ID.
	 *
	 * @return bool
	 */
	public static function event_exists( $event_id ) {

		global $wpdb;

		$cache_key = 'sc_event_exists_' . $event_id;
		$exists    = wp_cache_get( $cache_key, 'sugar_calendar' );

		if ( $exists !== false ) {
			return (bool) $exists;
		}

		$exists = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query against a custom Sugar Calendar table.
			$wpdb->prepare(
				'SELECT COUNT(id) FROM ' . $wpdb->prefix . 'sc_events WHERE id = %d',
				absint( $event_id )
			)
		);

		wp_cache_set( $cache_key, $exists, 'sugar_calendar' );

		return (bool) $exists;
	}

	/**
	 * Get the event excerpt.
	 *
	 * This returns the user-defined excerpt, if it exists.
	 * If not, the WP generated one from the content.
	 *
	 * @since 3.10.0
	 * @since 3.11.0 Added the filter `sugar_calendar_helpers_get_event_excerpt`.
	 *
	 * @param int $event_object_id The Event Object ID / Post ID.
	 *
	 * @return string
	 */
	public static function get_event_excerpt( $event_object_id ) {

		$excerpt = get_post_field( 'post_excerpt', $event_object_id );

		if ( empty( $excerpt ) ) {
			$excerpt = wp_trim_excerpt( '', $event_object_id );
		}

		/**
		 * Filters the event excerpt.
		 *
		 * @since 3.11.0
		 *
		 * @param string $excerpt         The event excerpt.
		 * @param int    $event_object_id The Event Object ID / Post ID.
		 */
		$excerpt = apply_filters(
			'sugar_calendar_helpers_get_event_excerpt',
			$excerpt,
			$event_object_id
		);

		return $excerpt;
	}

	/**
	 * The event's full content, un-truncated.
	 *
	 * The sibling of `get_event_excerpt()`, and here for the same reason: Lite
	 * publishes the filter, Pro merely consumes it. Applied from Pro instead, the
	 * WPBakery content filter would be unreachable in a Lite build.
	 *
	 * @since 3.14.0
	 *
	 * @param int    $event_object_id The Event Object ID / Post ID.
	 * @param string $content         The content to filter.
	 *
	 * @return string
	 */
	public static function get_event_content( $event_object_id, $content ) {

		/**
		 * Filters the event content — the whole description, un-truncated.
		 *
		 * @since 3.14.0
		 *
		 * @param string $content         The event content.
		 * @param int    $event_object_id The Event Object ID / Post ID.
		 */
		return (string) apply_filters(
			'sugar_calendar_helpers_get_event_content',
			$content,
			$event_object_id
		);
	}

	/**
	 * Allowed HTML for outputting a responsive event featured image.
	 *
	 * `wp_kses_post()` sanitizes `<img>` markup but omits the `srcset`,
	 * `sizes`, `decoding` and `fetchpriority` attributes from its allow-list
	 * (a legacy gap that predates responsive images), which would strip the
	 * responsive/perf markup that `get_the_post_thumbnail()` generates. This
	 * reuses the standard post-context allow-list — keeping its `class`,
	 * `data-*`, etc. so third-party image plugins keep working — and only
	 * adds the missing attributes. The result is constant per request, so it
	 * is built once and cached.
	 *
	 * @since 3.12.0
	 *
	 * @return array
	 */
	public static function get_event_image_allowed_html() {

		static $cache = null;

		if ( $cache !== null ) {
			return $cache;
		}

		$allowed = wp_kses_allowed_html( 'post' );

		if ( isset( $allowed['img'] ) ) {
			$allowed['img']['srcset']        = true;
			$allowed['img']['sizes']         = true;
			$allowed['img']['decoding']      = true;
			$allowed['img']['fetchpriority'] = true;
		}

		$cache = $allowed;

		return $cache;
	}

	/**
	 * Get the license key from the PHP constant.
	 *
	 * @since 3.10.0
	 *
	 * @return string|false
	 */
	public static function get_license_key_from_constant() {

		if ( defined( 'SC_LICENSE_KEY' ) && ! empty( SC_LICENSE_KEY ) ) {
			return SC_LICENSE_KEY;
		}

		return false;
	}

	/**
	 * Get the upgrade bonus content.
	 *
	 * @since 3.11.0
	 *
	 * @return string
	 */
	public static function get_education_upgrade_modal_content() {

		return [
			'upgrade_bonus'     => wp_kses(
				sprintf(
					/* translators: %1$s - Bonus label, %2$s - discount percentage. */
					__( '%1$s Sugar Calendar Lite users get <span>%2$s off</span> regular price, automatically applied at checkout.', 'sugar-calendar-lite' ),
					__( '<strong>Bonus:</strong>', 'sugar-calendar-lite' ),
					'50%'
				),
				[
					'strong' => [],
					'span'   => [],
				]
			),
			'upgrade_title'     => esc_html__( 'is a Pro Feature', 'sugar-calendar-lite' ),
			'upgrade_content'   => esc_html__( "We're sorry, the [feat-name] is not available on your plan. Please upgrade to the Pro plan to unlock all these awesome features.", 'sugar-calendar-lite' ),
			'upgrade_button'    => esc_html__( 'Upgrade to Pro', 'sugar-calendar-lite' ),
			'already_purchased' => esc_html__( 'Already purchased?', 'sugar-calendar-lite' ),
			'utm_locale'        => esc_attr( strtolower( get_user_locale() ) ),
		];
	}

	/**
	 * Get the upgrade thank you modal content.
	 *
	 * @since 3.11.0
	 *
	 * @return []
	 */
	public static function get_education_upgrade_thank_you_modal_content() {

		$contact_url = CommonHelpers::get_utm_url(
			'https://sugarcalendar.com/contact/',
			[
				'content' => 'let us know',
				'medium'  => 'upgrade-thank-you-modal',
			]
		);

		$content = '<p>' . sprintf(
			/* translators: %1$s - contact URL. */
			__( 'If you have any questions or issues just <a class="sce-upgrade-thank-you-modal-contact-link" href="%1$s" target="_blank" rel="noopener noreferrer">let us know</a>.', 'sugar-calendar-lite' ),
			esc_url( $contact_url )
		) . '</p>';

		$content .= '<p>' . __( "After purchasing a license, just <strong>enter your license key on the Sugar Calendar Settings page</strong>. This will let your site automatically upgrade to Sugar Calendar Pro! (Don't worry, all your events and settings will be preserved.)", 'sugar-calendar-lite' ) . '</p>';

		$docs_url = CommonHelpers::get_utm_url(
			'https://sugarcalendar.com/docs/events/upgrading-from-sugar-calendar-lite-to-a-paid-license/',
			[
				'content' => 'our documentation',
				'medium'  => 'upgrade-thank-you-modal',
			]
		);

		$documentation = sprintf(
			/* translators: %1$s - documentation URL. */
			__( 'Check out <a class="sce-upgrade-thank-you-modal-documentation-link" href="%1$s" target="_blank" rel="noopener noreferrer">our documentation</a> for step-by-step instructions.', 'sugar-calendar-lite' ),
			esc_url( $docs_url )
		);

		$content .= '<p>' . $documentation . '</p>';

		$content = wp_kses(
			$content,
			[
				'p' => [],
				'a' => [
					'href'   => [],
					'target' => [],
					'rel'    => [],
					'class'  => [],
				],
				'strong' => [],
			]
		);

		return [
			'title'   => wp_kses(
				__( 'Thank you for your interest in <br/>Sugar Calendar Pro!', 'sugar-calendar-lite' ),
				[
					'br' => [],
				]
			),
			'content' => $content,
			'ok'      => esc_html__( 'Ok', 'sugar-calendar-lite' ),
		];
	}

	/**
	 * Delete orphaned events: sc_events rows whose WordPress post no longer exists.
	 *
	 * These "ghost events" are left behind when an event's post is permanently
	 * deleted without Sugar Calendar's deleted_post cleanup running. Deletion goes
	 * through sugar_calendar_delete_event() so the proper hooks and caches fire.
	 *
	 * @since 3.12.0
	 *
	 * @param int $limit Maximum number of orphaned events to delete in one pass.
	 *
	 * @return int Number of orphaned events deleted.
	 */
	public static function cleanup_orphaned_events( $limit ) {

		global $wpdb;

		$limit = max( 0, (int) $limit );

		if ( $limit === 0 ) {
			return 0;
		}

		$event_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->prepare(
				"SELECT e.id
				 FROM {$wpdb->prefix}sc_events e
				 LEFT JOIN {$wpdb->posts} p ON e.object_id = p.ID
				 WHERE e.object_type = 'post'
				   AND p.ID IS NULL
				 LIMIT %d",
				$limit
			)
		);

		if ( empty( $event_ids ) ) {
			return 0;
		}

		$deleted = 0;

		foreach ( $event_ids as $event_id ) {
			if ( sugar_calendar_delete_event( (int) $event_id ) ) {
				++$deleted;
			}
		}

		return $deleted;
	}
}
