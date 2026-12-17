<?php

namespace Sugar_Calendar\Block\EventList\EventListView;

use Sugar_Calendar\Block\Common\FilterIds;
use Sugar_Calendar\Helpers;

/**
 * Loads the events of an Event List block and tracks the state shared while loading.
 *
 * @since 3.20.0
 */
class EventListEvents {

	/**
	 * The block being loaded.
	 *
	 * @since 3.20.0
	 *
	 * @var Block
	 */
	private $block;

	/**
	 * Array containing the events.
	 *
	 * @since 3.20.0
	 *
	 * @var array|null
	 */
	private $events = null;

	/**
	 * Contains the event IDs that were already displayed.
	 *
	 * @since 3.20.0
	 *
	 * @var string[]
	 */
	private $displayed_events = [];

	/**
	 * The upcoming period, only the dates with events.
	 *
	 * @since 3.20.0
	 *
	 * @var array|null
	 */
	private $upcoming_period;

	/**
	 * Whether the block has upcoming events.
	 *
	 * @since 3.20.0
	 *
	 * @var bool|null
	 */
	private $has_upcoming_events;

	/**
	 * Whether the block has previous events.
	 *
	 * @since 3.20.0
	 *
	 * @var bool|null
	 */
	private $has_previous_events;

	/**
	 * Whether the block is showing past events only.
	 *
	 * @since 3.20.0
	 *
	 * @var bool
	 */
	private $show_past_only = false;

	/**
	 * Constructor.
	 *
	 * @since 3.20.0
	 *
	 * @param Block $block The block being loaded.
	 */
	public function __construct( Block $block ) {

		$this->block = $block;
	}

	/**
	 * Returns whether the block is showing past events only.
	 *
	 * @since 3.20.0
	 *
	 * @return bool
	 */
	public function is_showing_past_events() {

		return $this->show_past_only;
	}

	/**
	 * Returns whether the block has upcoming events or not.
	 *
	 * @since 3.20.0
	 *
	 * @return bool|null
	 */
	public function has_upcoming_events() {

		return $this->has_upcoming_events;
	}

	/**
	 * Returns whether the block has previous events or not.
	 *
	 * @since 3.20.0
	 *
	 * @return bool|null
	 */
	public function has_previous_events() {

		return $this->has_previous_events;
	}

	/**
	 * Get the events of the block.
	 *
	 * @since 3.20.0
	 *
	 * @return array
	 */
	public function get_events() {

		// Resolve show_past_only early so pagination labels are correct in all code paths.
		if ( ! $this->block->should_group_events_by_week() ) {
			$this->resolve_show_past_only();
		}

		if ( $this->block->should_not_load_events() ) {
			$this->events = [];

			return [];
		}

		if ( ! is_null( $this->events ) ) {
			return $this->events;
		}

		$this->events = $this->block->should_group_events_by_week()
			? $this->block->get_week_events()
			: $this->get_upcoming_events();

		return $this->events;
	}

	/**
	 * Get the displayed events.
	 *
	 * @since 3.20.0
	 *
	 * @return string[]
	 */
	public function get_displayed_events() {

		return $this->displayed_events;
	}

	/**
	 * Add a displayed event.
	 *
	 * @since 3.20.0
	 *
	 * @param string $event_id Event ID.
	 *
	 * @return void
	 */
	public function add_displayed_event( $event_id ) {

		$this->displayed_events[] = $event_id;
	}

	/**
	 * The upcoming period based on the start and end events.
	 *
	 * @since 3.20.0
	 *
	 * @return array|null
	 */
	public function get_upcoming_period() {

		if ( ! is_null( $this->upcoming_period ) ) {
			return $this->upcoming_period;
		}

		if ( is_null( $this->events ) ) {
			$this->events = $this->get_upcoming_events();
		}

		return $this->upcoming_period;
	}

	/**
	 * Get upcoming events with pagination inside the loop.
	 *
	 * @since 3.20.0
	 *
	 * @return array
	 */
	public function get_upcoming_events() {

		$page                                       = $this->block->get_paged();
		[ $events_per_page, $max_number_of_events ] = $this->get_limits( $this->block->get_settings_attributes() );

		// Calculate remaining events to respect the maximum events limit.
		$events_displayed_so_far = ( $page - 1 ) * $events_per_page;
		$events_to_fetch         = min( $events_per_page, max( 0, $max_number_of_events - $events_displayed_so_far ) );

		$args            = $this->get_query_args( $events_to_fetch, $events_displayed_so_far );
		$upcoming_events = Helpers::get_upcoming_events_list_with_recurring( $args, $this->block->get_attributes() );

		$this->has_previous_events = ( $page > 1 );

		// If we found no events by this point, return an empty array.
		if ( empty( $upcoming_events ) ) {
			return [];
		}

		$this->has_upcoming_events = $this->has_next_page( $upcoming_events, $events_to_fetch, $args, $events_per_page );
		$upcoming_events           = array_slice( $upcoming_events, 0, $events_to_fetch );

		// No next page once the maximum events are shown.
		if ( $events_displayed_so_far + count( $upcoming_events ) >= $max_number_of_events ) {
			$this->has_upcoming_events = false;
		}

		return $this->group_by_date( $upcoming_events );
	}

	/**
	 * Resolve the show_past_only flag by applying the filter.
	 *
	 * Called early in get_events() so the flag is available for pagination labels
	 * even when events are loaded via AJAX (timezone conversion enabled).
	 *
	 * @since 3.20.0
	 *
	 * @return void
	 */
	private function resolve_show_past_only() {

		/** This filter is documented in Sugar_Calendar\Block\EventList\EventListView\EventListEvents::get_query_args() */
		$args = apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sugar_calendar_event_list_block_upcoming_events_args',
			[
				'show_past_only' => false,
				'event_order'    => 'oldest_first',
			],
			$this->block->get_attributes()
		);

		$this->show_past_only = ! empty( $args['show_past_only'] );
	}

	/**
	 * Get the events per page (capped by the maximum events to show) and the maximum events to show.
	 *
	 * @since 3.20.0
	 *
	 * @param array $settings_attrs The block settings attributes.
	 *
	 * @return int[] Events per page, then the maximum events.
	 */
	private function get_limits( $settings_attrs ) {

		$events_per_page = $settings_attrs['eventsPerPage'];
		$max_events      = empty( $settings_attrs['maximumEventsToShow'] ) ? 30 : $settings_attrs['maximumEventsToShow'];

		// Use the maximum when events per page is missing or greater than it.
		if ( empty( $events_per_page ) || $events_per_page > $max_events ) {
			$events_per_page = $max_events;
		}

		/**
		 * Filter the maximum number of events to show in the upcoming events block.
		 *
		 * @since 3.4.0
		 * @since 3.6.0 Changed the value to use `$settings_attrs['maximumEventsToShow']`.
		 * @since 3.8.0 Allow `$max_number_of_events` to be any int > 0.
		 * @since 3.19.0 The first argument is the resolved cap, 30 when the attribute is 0 or empty.
		 *
		 * @param int   $quantity       The quantity of different events to fetch.
		 * @param array $settings_attrs The block attributes.
		 */
		$max_events = apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sugar_calendar_event_list_block_upcoming_events_max_number_of_events',
			$max_events,
			$settings_attrs
		);

		return [ $events_per_page, $max_events ];
	}

	/**
	 * Whether a page follows this one.
	 *
	 * @since 3.20.0
	 *
	 * @param array $events          Events fetched for this page, one extra when more follow.
	 * @param int   $events_to_fetch Events this page shows.
	 * @param array $args            The query args this page used.
	 * @param int   $events_per_page Events per page.
	 *
	 * @return bool
	 */
	private function has_next_page( $events, $events_to_fetch, $args, $events_per_page ) {

		if ( count( $events ) > $events_to_fetch ) {
			return true;
		}

		if ( count( $events ) < $events_to_fetch ) {
			return false;
		}

		// An event in two selected calendars or tags comes back once per match and the
		// copies are merged, so the extra row can go missing. Ask for the next page instead.
		$next_page_args = array_merge(
			$args,
			[
				'number' => 1,
				'offset' => $args['offset'] + $events_per_page,
			]
		);

		return ! empty( Helpers::get_upcoming_events_list_with_recurring( $next_page_args, $this->block->get_attributes() ) );
	}

	/**
	 * Get the query args for the upcoming events.
	 *
	 * @since 3.20.0
	 *
	 * @param int $number Number of events to fetch.
	 * @param int $offset Number of events to skip.
	 *
	 * @return array
	 */
	private function get_query_args( $number, $offset ) {

		/**
		 * Filters the query args for the upcoming events list block.
		 *
		 * Allows developers to modify the query arguments before events are fetched.
		 * Use `show_past_only` to display past events instead of upcoming ones.
		 * Use `event_order` to control sort order.
		 *
		 * @since 3.11.0
		 *
		 * @param array $args       The query arguments.
		 * @param array $attributes The block attributes.
		 */
		$args = (array) apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sugar_calendar_event_list_block_upcoming_events_args',
			$this->get_default_query_args( $number, $offset ),
			$this->block->get_attributes()
		);

		// Store the resolved show_past_only flag for no-events message.
		$this->show_past_only = ! empty( $args['show_past_only'] );

		// Hide password-protected events from visitors who lack edit_posts, and mark the query as a block query.
		$args['has_password'] = false;
		$args['block_query']  = true;

		return $args;
	}

	/**
	 * Get the query args before the filter.
	 *
	 * @since 3.20.0
	 *
	 * @param int $number Number of events to fetch.
	 * @param int $offset Number of events to skip.
	 *
	 * @return array
	 */
	private function get_default_query_args( $number, $offset ) {

		return [
			'number'         => $number,
			'calendar_ids'   => FilterIds::calendars( $this->block->get_attributes() ),
			'search'         => $this->block->get_search_term(),
			'offset'         => $offset,
			'show_past_only' => false,
			'event_order'    => 'oldest_first',
			'featured'       => $this->block->is_featured_only(),
			'days_of_week'   => $this->block->get_days_of_week(),
			'time_of_day'    => $this->block->get_time_of_day(),
		];
	}

	/**
	 * Group events by start date and store the dates as the upcoming period.
	 *
	 * @since 3.20.0
	 *
	 * @param array $events The events.
	 *
	 * @return array
	 */
	private function group_by_date( $events ) {

		$upcoming_dates = [];
		$events_list    = [];

		foreach ( $events as $event ) {
			$event_date = $event->start_date( 'Y-m-d' );

			if ( ! isset( $events_list[ $event_date ] ) ) {
				$events_list[ $event_date ] = [];
				$upcoming_dates[]           = $event->start_dto;
			}

			$events_list[ $event_date ][] = $event;
		}

		$this->upcoming_period = $upcoming_dates;

		return $events_list;
	}
}
