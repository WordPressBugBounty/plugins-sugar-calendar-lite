<?php

namespace Sugar_Calendar;

use DateTimeInterface;
use Sugar_Calendar\Block\Calendar\CalendarView\Day\Day;
use DateTimeImmutable;
use Sugar_Calendar\Block\Common\TimezoneConversionHelper;
use Sugar_Calendar\Helpers\HoursTouched;
use Sugar_Calendar\Helpers\OverlapClusters;

class Helper {

	public static function get_month_from_number( $number ) {

		$month = [
			1  => 'January',
			2  => 'February',
			3  => 'March',
			4  => 'April',
			5  => 'May',
			6  => 'June',
			7  => 'July',
			8  => 'August',
			9  => 'September',
			10 => 'October',
			11 => 'November',
			12 => 'December',
		];

		return isset( $month[ $number ] ) ? $month[ $number ] : '';
	}

	/**
	 * Get the month number from the month abbreviation.
	 *
	 * @since 3.0.0
	 *
	 * @param string $abbrev Month abbreviation.
	 *
	 * @return int
	 */
	public static function get_month_number_from_abbrev( $abbrev ) {

		$month = [
			'jan' => 1,
			'feb' => 2,
			'mar' => 3,
			'apr' => 4,
			'may' => 5,
			'jun' => 6,
			'jul' => 7,
			'aug' => 8,
			'sep' => 9,
			'oct' => 10,
			'nov' => 11,
			'dec' => 12,
		];

		$abbrev = strtolower( $abbrev );

		return isset( $month[ $abbrev ] ) ? $month[ $abbrev ] : 0;
	}

	/**
	 * Get the calendar ID of an event.
	 *
	 * @since 3.0.0
	 * @since 3.13.0 Applies the sugar_calendar_helper_get_calendars_of_event filter.
	 *
	 * @param Event $event Event object.
	 *
	 * @return \WP_Term[] Returns `0` if the calendar ID is not found.
	 */
	public static function get_calendars_of_event( $event ) {

		// Get the Calendar ID of the event.
		$calendars = wp_get_post_terms(
			$event->object_id,
			'sc_event_category'
		);

		if (
			empty( $calendars ) ||
			! is_array( $calendars )
		) {
			$calendars = [];
		}

		/**
		 * Filters the calendars (terms) of an event.
		 *
		 * @since 3.13.0
		 *
		 * @param WP_Term[] $calendars The calendars of the event.
		 * @param Event     $event     The event object.
		 */
		$calendars = apply_filters( 'sugar_calendar_helper_get_calendars_of_event', $calendars, $event ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName

		return is_array( $calendars ) ? $calendars : [];
	}

	/**
	 * Returns an array containing the year, month, day of a given string.
	 *
	 * @since 3.0.0
	 *
	 * @param string $yyyymmdd Date in 'YYYY-mm-dd' format.
	 *
	 * @return string[]
	 */
	public static function get_info_from_yyyymmdd( $yyyymmdd ) {

		$date_arr = explode( '-', $yyyymmdd );

		if ( ! $date_arr ) {
			return [
				'year'  => '',
				'month' => '',
				'day'   => '',
			];
		}

		return [
			'year'  => $date_arr[0],
			'month' => ltrim( $date_arr[1], '0' ),
			'day'   => ltrim( $date_arr[2], '0' ),
		];
	}

	/**
	 * Gets Events for a specific day, month, and year, from an array of Events.
	 *
	 * This return the events in this order:
	 * 1. Multi-day events.
	 * 2. All day events.
	 * 3. Simple events (rest of the events).
	 *
	 * @since 3.0.0
	 * @since 3.1.2 Added the `$timezone` parameter.
	 * @since 3.2.0 Sorted the simple events by start date.
	 * @since 3.9.0 Updated to use the `$timezone` parameter to determine if the event is multi-day.
	 *
	 * @param Event[]             $events   Events for the day.
	 * @param string              $day      Day.
	 * @param string              $month    Month.
	 * @param string              $year     Year.
	 * @param false|\DateTimeZone $timezone Timezone to convert the events' datetime.
	 *
	 * @return Event[]
	 */
	public static function filter_events_by_day( $events, $day = '01', $month = '01', $year = '1970', $timezone = false ) {

		$multi_day = [];
		$all_day   = [];
		$simple    = [];

		foreach ( $events as $event ) {

			if ( ! sc_is_event_for_day( $event, $day, $month, $year, $timezone ) ) {
				continue;
			}

			$event_is_multi = $timezone
				? TimezoneConversionHelper::is_multi_day_in_timezone( $event, $timezone )
				: $event->is_multi();

			if ( $event_is_multi ) {
				$multi_day[] = $event;
			} elseif ( $event->is_all_day() ) {
				$all_day[] = $event;
			} else {
				$simple[] = $event;
			}
		}

		if ( ! empty( $multi_day ) ) {
			// Sort multi-day events by start date so events that started earlier appear first.
			usort(
				$multi_day,
				function ( $a, $b ) {
					return $a->start_dto <=> $b->start_dto;
				}
			);
		}

		if ( ! empty( $simple ) ) {
			// Sort the simple events by start date.
			usort(
				$simple,
				function ( $a, $b ) {
					return $a->start_dto <=> $b->start_dto;
				}
			);
		}

		return array_merge( $multi_day, $all_day, $simple );
	}

	/**
	 * Get the weekday abbreviation by the weekday number.
	 *
	 * @since 3.0.0
	 *
	 * @param int $weekday_num Weekday number.
	 *
	 * @return string
	 */
	public static function get_weekday_abbrev_by_number( $weekday_num ) {

		global $wp_locale;

		return $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $weekday_num ) );
	}

	/**
	 * Get the event offset width.
	 *
	 * This method returns the `width` in terms of days in the
	 * calendar the event should span and if the event overflows
	 * to next week.
	 *
	 * @since 3.0.0
	 * @since 3.9.0 Updated to use DateTimeImmutable for proper timezone handling.
	 *
	 * @param DateTimeInterface $start_date          Start date of the event.
	 * @param DateTimeInterface $end_date            End date of the event.
	 * @param int               $day_of_the_week_num Day of the week the event started.
	 *
	 * @return array
	 */
	public static function get_event_offset_width( $start_date, $end_date, $day_of_the_week_num ) {

		$is_week_overflow = false;

		$start_day = new DateTimeImmutable( $start_date->format( 'Y-m-d' ), $start_date->getTimezone() );
		$end_day   = new DateTimeImmutable( $end_date->format( 'Y-m-d' ), $end_date->getTimezone() );

		$duration_of_the_event = (int) $start_day->diff( $end_day )->format( '%a' );
		$remaining_days        = 7 - $day_of_the_week_num;

		if ( ( $remaining_days - $duration_of_the_event ) < 0 ) {
			/*
			 * If we are here then it means that the multi-event overflows to next week.
			 * We don't want to have it to overflow outside of the week calendar.
			 * So we will only span it to the rest of the week.
			 */
			$duration_of_the_event = $remaining_days;
			$is_week_overflow      = true;
		}

		/*
		 * We add `1` to include the start date.
		 */
		return [
			'width'            => ( $duration_of_the_event > 7 ) ? 7 : $duration_of_the_event + 1,
			'is_week_overflow' => $is_week_overflow,
		];
	}

	/**
	 * Get the information of the calendars associated with an event.
	 *
	 * The returned array contains the name and color of the calendars.
	 *
	 * @since 3.0.0
	 *
	 * @param Event $event Event object.
	 *
	 * @return array
	 */
	public static function get_calendars_info_of_event( $event ) {

		$calendars = self::get_calendars_of_event( $event );

		if ( empty( $calendars ) ) {
			return [];
		}

		$calendars_info = [];

		foreach ( $calendars as $cal ) {
			$calendars_info['calendars'][] = [
				'name'  => esc_html( $cal->name ),
				'color' => sugar_calendar_get_calendar_color( $cal->term_id ),
				'url'   => esc_url_raw( get_term_link( $cal ) ),
			];
		}

		return $calendars_info;
	}

	/**
	 * Returns the morning, afternoon, evening, night, hour division range.
	 *
	 * @since 3.0.0
	 *
	 * @return array
	 */
	public static function get_day_time_division() {

		static $day_time_div;

		if ( $day_time_div ) {
			return $day_time_div;
		}

		$day_time_div = [
			'early_night' => range( 0, 5 ),
			'morning'     => range( 6, 11 ),
			'afternoon'   => range( 12, 17 ),
			'evening'     => range( 18, 23 ),
			'late_night'  => range( 21, 23 ),
		];

		return $day_time_div;
	}

	/**
	 * Get the event's day division.
	 *
	 * An event belongs to every period whose whole hours it touches, end hour included
	 * (GLOSSARY "Time of day"): Night 0-5 and 21-23, Morning 6-11, Afternoon 12-17, Evening 18-23.
	 *
	 * @since 3.0.0
	 *
	 * @param Event $event Event object.
	 *
	 * @return string[]
	 */
	public static function get_time_day_division_of_event( $event ) {

		if ( $event->is_all_day() ) {
			return [
				'all_day',
			];
		}

		/**
		 * Start. The Event docblock names an unimported DateTime; it is a \DateTime.
		 *
		 * @var DateTimeInterface $start
		 */
		$start = $event->start_dto;

		/**
		 * End, likewise.
		 *
		 * @var DateTimeInterface $end
		 */
		$end = $event->end_dto;

		$event_range_in_hours = HoursTouched::between( $start, $end );
		$event_day_division   = [];

		foreach ( self::get_day_time_division() as $div_key => $div_range ) {

			$inter = array_intersect( $event_range_in_hours, $div_range );

			if ( ! empty( $inter ) ) {

				if ( $div_key === 'early_night' || $div_key === 'late_night' ) {
					$div_key = 'night';
				}

				$event_day_division[] = $div_key;
			}
		}

		return $event_day_division;
	}

	/**
	 * Get the event excerpt.
	 *
	 * @since 3.0.0
	 * @since 3.14.0 Delegates to Helpers::get_event_excerpt(), so this shares the manual-excerpt precedence and third-party filters (e.g. WPBakery's) the blocks already apply.
	 *
	 * @param Event  $event        Event object. Must have an `object_id` resolving to an existing post — returns '' otherwise.
	 * @param int    $num_words    Number of words to return.
	 * @param string $excerpt_more More text to append to the excerpt.
	 *
	 * @return string
	 */
	public static function get_event_excerpt( $event, $num_words = 20, $excerpt_more = '...' ) {

		if ( empty( $event->object_id ) || ! get_post( $event->object_id ) ) {
			return '';
		}

		// Helpers::get_event_excerpt() doesn't cap a manual excerpt to a word count, so clamp here regardless of which of its return paths produced $excerpt.
		return wp_trim_words( (string) Helpers::get_event_excerpt( $event->object_id ), $num_words, $excerpt_more );
	}

	/**
	 * Get the event time recurrence class.
	 *
	 * @since 3.0.0
	 *
	 * @param Event $event Event object.
	 *
	 * @return string
	 */
	public static function get_event_time_recur_class( $event ) {

		return ! empty( $event->recurrence ) ? 'sugar-calendar-block__event-cell__time--recur' : '';
	}

	/**
	 * Get the title markup of a block event, for the Calendar and Event List blocks.
	 *
	 * @since 3.14.0
	 *
	 * @param Event  $event Event object.
	 * @param string $color Accent color of the surface, when it has one.
	 *
	 * @return string
	 */
	public static function get_event_title_html( $event, $color = '' ) {

		/**
		 * Filter the title markup of a block event.
		 *
		 * @since 3.14.0
		 *
		 * @param string $html  Escaped title markup.
		 * @param Event  $event Event object.
		 * @param string $color Accent color of the surface, when it has one.
		 */
		return (string) apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sugar_calendar_helper_get_event_title_html',
			esc_html( $event->title ),
			$event,
			$color
		);
	}

	/**
	 * Get the formatted events with overlap.
	 *
	 * This method accepts an array of events for a Day then returns the events
	 * with the overlap count for each of the event.
	 *
	 * @since 3.0.0
	 * @since 3.9.0 Added optional current_day parameter for Day view multi-day event positioning.
	 *
	 * @param Event[]                $events           Events to format.
	 * @param DateTimeImmutable|null $current_day      Current day being viewed (for Day view positioning).
	 * @param \DateTimeZone|null     $visitor_timezone Visitor timezone for timezone-aware positioning.
	 *
	 * @return Event[]
	 */
	public static function get_formatted_events_with_overlap( $events, $current_day = null, $visitor_timezone = null ) { // phpcs:ignore Generic.Metrics.CyclomaticComplexity.TooHigh

		$formatted_events = [];

		// Sort the events by start hour.
		uasort(
			$events,
			function ( $a, $b ) {
				return ( 1 * $a->start_date( 'G' ) ) < ( 1 * $b->start_date( 'G' ) ) ? -1 : 1;
			}
		);

		// Stamp SCB-style cluster layout (column / N / nesting) on each event for
		// the proportional overlap rendering in the calendar block.
		self::stamp_overlap_clusters( $events, $visitor_timezone );

		foreach ( $events as $event ) {

			$start_hour = 1 * $event->start_date_dto( 'G' );
			$start_min  = 1 * $event->start_date_dto( 'i' );

			foreach ( Day::get_division_by_hour() as $hour_int => $hour_name ) {

				// For Day view multi-day events: position continuation events at midnight (00:00).
				$event_is_multi = $visitor_timezone
					? TimezoneConversionHelper::is_multi_day_in_timezone( $event, $visitor_timezone )
					: $event->is_multi();

				if ( ! is_null( $current_day ) && $event_is_multi ) {

					// Use timezone-aware event dates when visitor timezone is available.
					if ( $visitor_timezone ) {

						$event_start_dto  = TimezoneConversionHelper::convert_event_start( $event, $visitor_timezone );
						$event_start_date = $event_start_dto->format( 'Y-m-d' );

						// Also update start hour/min for timezone-aware positioning.
						$start_hour = 1 * $event_start_dto->format( 'G' );
						$start_min  = 1 * $event_start_dto->format( 'i' );
					} else {
						$event_start_date = $event->start_dto->format( 'Y-m-d' );
					}

					$current_day_date = $current_day->format( 'Y-m-d' );

					// If event started before current day, position at midnight (hour 0).
					if ( $event_start_date < $current_day_date && $hour_int === 0 ) {

						$formatted_events[ $hour_int ][0][] = $event;

					} elseif ( $event_start_date === $current_day_date && $hour_int === $start_hour ) {

						// If event starts on current day, use original positioning.
						// :58 and :59 round to 60, past the grid's last slot (:55).
						$nearest_five_mins = min( 55, absint( round( $start_min / 5 ) * 5 ) );

						$formatted_events[ $hour_int ][ $nearest_five_mins ][] = $event;
					}
				} elseif ( $hour_int === $start_hour ) {

					// Original logic for Week view and single-day events.
					// :58 and :59 round to 60, past the grid's last slot (:55).
					$nearest_five_mins = min( 55, absint( round( $start_min / 5 ) * 5 ) );

					$formatted_events[ $hour_int ][ $nearest_five_mins ][] = $event;
				}
			}
		}

		return $formatted_events;
	}

	/**
	 * Stamp SCB-style overlap cluster fields on a day's events.
	 *
	 * Assigns each event a column, a per-cluster column count, and a nesting
	 * depth via Helpers\OverlapClusters, so the calendar block can divide the
	 * time cell proportionally instead of indenting overlaps by a fixed amount.
	 * Resolves each event's times in the visitor timezone when provided (matching
	 * the block's positioning), otherwise uses the event's own datetimes.
	 *
	 * @since 3.12.0
	 *
	 * @param Event[]            $events           Day's events.
	 * @param \DateTimeZone|null $visitor_timezone Visitor timezone, when timezone-aware.
	 *
	 * @return void
	 */
	private static function stamp_overlap_clusters( $events, $visitor_timezone = null ) {

		// A lone event can't overlap anything, so there's nothing to cluster.
		if ( count( (array) $events ) < 2 ) {
			return;
		}

		$items      = [];
		$slot_start = null;
		$slot_end   = null;

		foreach ( $events as $event ) {

			if ( empty( $event->start_dto ) || empty( $event->end_dto ) ) {
				continue;
			}

			$start = $visitor_timezone
				? TimezoneConversionHelper::convert_event_start( $event, $visitor_timezone )
				: $event->start_dto;

			$end = $visitor_timezone
				? TimezoneConversionHelper::convert_event_end( $event, $visitor_timezone )
				: $event->end_dto;

			$start = self::to_immutable( $start );
			$end   = self::to_immutable( $end );

			$items[] = [
				'ref'   => $event,
				'start' => $start,
				'end'   => $end,
			];

			// Widen the slot to span every event, so the grid clamp is a no-op
			// and clustering keys purely off the events' own hour grid.
			if ( $slot_start === null || $start < $slot_start ) {
				$slot_start = $start;
			}

			if ( $slot_end === null || $end > $slot_end ) {
				$slot_end = $end;
			}
		}

		if ( empty( $items ) ) {
			return;
		}

		foreach ( OverlapClusters::build( $items, $slot_start, $slot_end ) as $node ) {
			$event                  = $node['ref'];
			$event->overlap_column  = $node['column'];
			$event->overlap_columns = $node['columns'];
			$event->overlap_nesting = $node['nesting'];
		}
	}

	/**
	 * Normalize a DateTimeInterface to a DateTimeImmutable, preserving timezone.
	 *
	 * @since 3.12.0
	 *
	 * @param DateTimeInterface $dt Datetime.
	 *
	 * @return DateTimeImmutable
	 */
	private static function to_immutable( DateTimeInterface $dt ) {

		if ( $dt instanceof DateTimeImmutable ) {
			return $dt;
		}

		return new DateTimeImmutable( $dt->format( 'Y-m-d H:i:s' ), $dt->getTimezone() );
	}

	/**
	 * Get the event frontend URL.
	 *
	 * @since 3.6.0
	 *
	 * @param Event $event Event object.
	 *
	 * @return string|false Returns the event URL or `false` if the event does not exists.
	 */
	public static function get_event_frontend_url( $event ) {

		if ( empty( $event ) ) {
			return false;
		}

		/**
		 * Filters the frontend URL of a non-standard event.
		 *
		 * @since 3.6.0
		 *
		 * @param string|false $url   URL of the event.
		 * @param Event        $event Event object.
		 */
		$url = apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sugar_calendar_get_non_standard_event_frontend_url',
			false,
			$event
		);

		// Early return if already set by the filter.
		if ( ! empty( $url ) ) {
			return $url;
		}

		return get_permalink( $event->object_id );
	}

	/**
	 * Get the event frontend URL target.
	 * Whether to open the link in a new tab or not.
	 *
	 * @since 3.9.0
	 *
	 * @param Event $event Event object.
	 *
	 * @return bool
	 */
	public static function get_event_frontend_url_open_in_new_tab( $event ) {

		$open_in_new_tab = boolval( get_event_meta( $event->id, 'url_target', true ) );

		/**
		 * Filters the event frontend URL open in new tab.
		 *
		 * @since 3.9.0
		 *
		 * @param bool  $open_in_new_tab Whether to open the link in a new tab.
		 * @param Event $event           Event object.
		 */
		$enabled = apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sugar_calendar_get_non_standard_event_frontend_url_open_in_new_tab',
			$open_in_new_tab,
			$event
		);

		return $enabled;
	}

	/**
	 * Check whether the current request is a taxonomy search
	 * that should display the search-reset bar.
	 *
	 * @since 3.12.0
	 *
	 * @param string $taxonomy_id Expected taxonomy identifier.
	 *
	 * @return bool
	 */
	public static function is_taxonomy_search( $taxonomy_id ) {

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['s'] ) ) {
			return false;
		}

		if ( ! isset( $_GET['taxonomy'] ) ) {
			return false;
		}

		return $taxonomy_id === sanitize_key( wp_unslash( $_GET['taxonomy'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Display search reset functionality for list tables.
	 *
	 * @since 3.8.0
	 *
	 * @param int    $total_count Total count of items.
	 * @param string $single      Single item label.
	 * @param string $plural      Plural item label.
	 * @param string $all         All items label.
	 * @param string $return_url  Return URL.
	 */
	public static function display_search_reset( $total_count, $single, $plural, $all, $return_url = '' ) {

		if ( empty( $_GET['s'] ) ) {
			return;
		}

		$search_term = sanitize_text_field( wp_unslash( $_GET['s'] ) );

		$term = ( 1 === absint( $total_count ) ) ? $single : $plural;
		?>
		<div id="sugar-calendar-list__admin__reset-filter" class="notice">
			<?php
			printf(
				'Found <strong>%1$d %2$s</strong> containing <em>"%3$s"</em>',
				absint( $total_count ),
				esc_html( $term ),
				esc_html( $search_term )
			);

			printf(
				'<a href="%1$s"><i id="sugar-calendar-list__admin__reset-filter__icon" title="%2$s"></i></a>',
				esc_url( $return_url ),
				/* translators: %s: All items label. */
				esc_attr( sprintf( __( 'Clear search and return to All %s', 'sugar-calendar-lite' ), $all ) )
			);
			?>
		</div>
		<?php
	}

	/**
	 * Display placeholder row for list tables with no items.
	 *
	 * @since 3.8.0
	 *
	 * @param int    $column_count Number of columns to span.
	 * @param string $icon_class   Sugar Calendar icon class (e.g., 'sc-icon-user').
	 * @param string $message      Message to display.
	 * @param string $link_url     URL for the action link.
	 * @param string $link_text    Text for the action link.
	 * @param string $table_type   Table type for CSS class modifier.
	 */
	public static function display_placeholder_row( $column_count, $icon_class, $message, $link_url, $link_text, $table_type = '' ) {

		$row_classes = 'sugar-calendar-table-no-items';

		if ( ! empty( $table_type ) ) {
			$row_classes .= ' sugar-calendar-table-no-items--' . sanitize_html_class( $table_type );
		}

		$icon_html = sprintf( '<i class="%s"></i>', esc_attr( $icon_class ) );

		// Build the action link HTML only if link text is provided.
		$action_link_html = '';

		if ( ! empty( $link_text ) ) {
			$action_link_html = sprintf( '<a href="%s">%s</a>', esc_url( $link_url ), esc_html( $link_text ) );
		}

		printf(
			'<tr class="%1$s">'
				. '<td class="colspanchange" colspan="%2$s">'
					. '<div class="sugar-calendar-table-no-items__content">'
						. '<div class="sugar-calendar-table-no-items__content__icon">%3$s</div>'
						. '<span>%4$s</span>'
						. '%5$s'
					. '</div>'
				. '</td>'
			. '</tr>',
			esc_attr( $row_classes ),
			esc_attr( $column_count ),
			$icon_html, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html( $message ),
			$action_link_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		);
	}
}
