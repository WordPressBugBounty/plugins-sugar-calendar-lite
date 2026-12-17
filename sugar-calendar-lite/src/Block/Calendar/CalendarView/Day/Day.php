<?php

namespace Sugar_Calendar\Block\Calendar\CalendarView\Day;

use Sugar_Calendar\Block\Calendar\CalendarView\Block;
use Sugar_Calendar\Block\Calendar\CardDetails;
use Sugar_Calendar\Block\Common\InterfaceBaseView;
use Sugar_Calendar\Block\Common\FilterIds;
use Sugar_Calendar\Block\Common\Template;
use Sugar_Calendar\Block\Common\TimezoneConversionHelper;
use Sugar_Calendar\Helper;

/**
 * Class Day.
 *
 * Base class of the "Day" view.
 *
 * @since 3.0.0
 */
class Day implements InterfaceBaseView {

	/**
	 * The block object.
	 *
	 * @since 3.0.0
	 *
	 * @var Block
	 */
	private $block;

	/**
	 * Contains the formatted events.
	 *
	 * @since 3.0.0
	 *
	 * @var \Sugar_Calendar\Event[]
	 */
	private $formatted_events = null;

	/**
	 * Contains all-day events.
	 *
	 * @since 3.0.0
	 *
	 * @var \Sugar_Calendar\Event[]
	 */
	private $all_day_events = null;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 *
	 * @param Block $block The block object.
	 */
	public function __construct( $block ) {

		$this->block = $block;
	}

	/**
	 * Get the events for the day.
	 *
	 * @since 3.0.0
	 * @since 3.1.2 Added support for visitor timezone conversion.
	 * @since 3.5.0 Added support for filtering by venues.
	 * @since 3.6.0 Added filter hook `sugar_calendar_block_calendar_view_day_events`.
	 * @since 3.7.0 Added support for filtering by tags.
	 * @since 3.7.0 Filter the number of events to load.
	 * @since 3.9.0 Added support for correct multiday positioning.
	 * @since 3.14.0 Added support for filtering by featured events.
	 *
	 * @return \Sugar_Calendar\Event[]
	 */
	public function get_events() { // phpcs:ignore Generic.Metrics.CyclomaticComplexity.TooHigh

		if ( $this->get_block()->should_not_load_events() ) {
			/*
			 * Do not load events.
			 */
			$this->formatted_events = [];
			$this->all_day_events   = [];

			return [];
		}

		if ( ! is_null( $this->formatted_events ) ) {
			return $this->formatted_events;
		}

		$this->all_day_events = [];
		$normal_events        = [];

		$start_range = $this->get_block()->get_datetime();
		$end_range   = $this->get_block()->get_datetime();

		$converts_times = TimezoneConversionHelper::converts_times( $this->get_block() );

		/*
		 * If times are converted, we get the events the day before and after
		 * today's date. This is to consider timezone differences.
		 */
		if ( $converts_times ) {
			$start_range = $this->get_block()->get_datetime()->modify( '-1 day' );
			$end_range   = $this->get_block()->get_datetime()->modify( '+1 day' );
		}

		$block_categories = ! empty( FilterIds::calendars( $this->block->get_attributes() ) ) ? array_map( 'absint', FilterIds::calendars( $this->block->get_attributes() ) ) : [];
		$search_term      = $this->block->get_search_term();
		$block_venues     = FilterIds::venues( $this->block->get_attributes() );
		$block_tags       = FilterIds::tags( $this->block->get_attributes() );
		$block_speakers   = FilterIds::speakers( $this->block->get_attributes() );
		$block_organizers = FilterIds::organizers( $this->block->get_attributes() );
		$featured_only    = $this->block->is_featured_only();

		$events = sugar_calendar_get_events_within_range(
			[
				'start_range'  => $start_range,
				'end_range'    => $end_range,
				'category'     => $block_categories,
				'search'       => $search_term,
				'number'       => $this->block->get_max_events_count(),
				'venues'       => $block_venues,
				'tags'         => $block_tags,
				'speakers'     => $block_speakers,
				'organizers'   => $block_organizers,
				'has_password' => false,
				'block_query'  => true,
				'featured'     => $featured_only,
			]
		);

		/**
		 * Filter the events for the calendar block - day view.
		 *
		 * @since 3.6.0
		 * @since 3.7.0 Added support for filtering by tags.
		 * @since 3.14.0 Added support for filtering by featured.
		 *
		 * @param \Sugar_Calendar\Event[] $events           The calendar events.
		 * @param \DateTimeImmutable      $start_range      The start period range.
		 * @param \DateTimeImmutable      $end_range        The end period range.
		 * @param int[]                   $block_categories The calendars to filter the occurrences.
		 * @param string                  $search_term      The search term.
		 * @param int[]                   $venues           The venues to filter the occurrences.
		 * @param int[]                   $tags             The tags to filter the occurrences.
		 * @param int[]                   $speakers         The speakers to filter the occurrences.
		 * @param bool                    $featured_only    Whether to only include featured events.
		 * @param int[]                   $organizers       The organizers to filter the occurrences.
		 */
		$events = apply_filters(
			'sugar_calendar_block_calendar_view_day_events',
			$events,
			$start_range,
			$end_range,
			$block_categories,
			$search_term,
			$block_venues,
			$block_tags,
			$block_speakers,
			$featured_only,
			$block_organizers
		);

		if ( ! empty( $events ) && $converts_times ) {
			/*
			 * For the case where times are converted, we get the
			 * events for yesterday and tomorrow to account for timezone difference.
			 * But ultimately, we only want to show the current day's events.
			 */
			$events = Helper::filter_events_by_day(
				$events,
				$this->get_block()->get_datetime()->format( 'd' ),
				$this->get_block()->get_datetime()->format( 'm' ),
				$this->get_block()->get_datetime()->format( 'Y' ),
				$this->get_block()->get_visitor_timezone()
			);
		}

		CardDetails::remember( $this->get_block(), (array) $events );

		$visitor_timezone = $this->get_block()->get_visitor_timezone();

		foreach ( $events as $event ) {

			// Multi-day events span the whole day in the hour grid and would
			// cover the timed events (and each other). Group them with the
			// all-day events so they render in the All-Day row instead of the
			// hour grid. Use timezone-aware detection when a visitor timezone
			// is available.
			$event_is_multi = $visitor_timezone
				? TimezoneConversionHelper::is_multi_day_in_timezone( $event, $visitor_timezone )
				: $event->is_multi();

			if ( $event_is_multi || $event->is_all_day() ) {
				$this->all_day_events[] = $event;

				continue;
			}

			$normal_events[] = $event;
		}

		$this->formatted_events = Helper::get_formatted_events_with_overlap(
			$normal_events,
			$this->get_block()->get_datetime(),
			$this->get_block()->get_visitor_timezone()
		);

		return $this->formatted_events;
	}

	/**
	 * Get all-day events.
	 *
	 * @since 3.0.0
	 *
	 * @return \Sugar_Calendar\Event[]
	 */
	public function get_all_day_events() {

		if ( ! is_null( $this->all_day_events ) ) {
			return $this->all_day_events;
		}

		$this->get_events();

		return $this->all_day_events;
	}

	/**
	 * Render the initial/base view.
	 *
	 * @since 3.0.0
	 */
	public function render_base() {

		Template::load( 'day.base', $this );
	}

	/**
	 * Render the Day view with events.
	 *
	 * This is also used on rendering updates via AJAX.
	 *
	 * @since 3.0.0
	 */
	public function render() {

		$this->render_base();
	}

	/**
	 * Get the heading of the Day view.
	 *
	 * @since 3.0.0
	 * @since 3.4.0
	 *
	 * @param bool $use_abbreviated_month Whether to use abbreviated month or not.
	 *
	 * @return string
	 */
	public function get_heading( $use_abbreviated_month = false ) {

		global $wp_locale;

		$month = $wp_locale->get_month( $this->get_block()->get_month_num_without_zero() );

		if ( $use_abbreviated_month ) {
			$month = $wp_locale->get_month_abbrev( $month );
		}

		return sprintf(
			'%1$s %2$s, %3$d',
			$month,
			$this->get_block()->get_day_num_without_zero(),
			$this->get_block()->get_year()
		);
	}

	/**
	 * Returns an array with keys as hours and values as the 12-hour format with meridian.
	 *
	 * @since 3.0.0
	 *
	 * @return array
	 */
	public static function get_division_by_hour() {

		// Respect the site's/user's 12/24-hour clock preference.
		$is_twelve_hour = sugar_calendar_get_clock_type() === '12';
		$format         = $is_twelve_hour ? 'g:i A' : 'H:i';

		$labels = [];

		// Generate 24 hourly labels (0..23). First label uses 1-minute offset.
		for ( $h = 0; $h < 24; $h++ ) {
			$labels[ $h ] = gmdate( $format, gmmktime( $h , 0, 0, 1, 1, 1970 ) );
		}

		return $labels;
	}

	/**
	 * Get the block object.
	 *
	 * @since 3.0.0
	 *
	 * @return Block
	 */
	public function get_block() {

		return $this->block;
	}
}
