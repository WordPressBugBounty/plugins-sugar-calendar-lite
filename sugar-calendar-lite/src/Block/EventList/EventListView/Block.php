<?php

namespace Sugar_Calendar\Block\EventList\EventListView;

use DateTimeImmutable;
use DateInterval;
use DatePeriod;
use DateTime;
use Sugar_Calendar\Block\Common\AbstractBlock;
use Sugar_Calendar\Block\Common\FilterIds;
use Sugar_Calendar\Block\Common\Template;
use Sugar_Calendar\Helper;
use Sugar_Calendar\Helpers;
use function sugar_calendar_get_contrast_color;

class Block extends AbstractBlock {

	/**
	 * The Block key.
	 *
	 * @since 3.1.0
	 *
	 * @var string
	 */
	const KEY = 'event_list';

	/**
	 * Array containing the events.
	 *
	 * @since 3.1.0
	 *
	 * @var \Sugar_Calendar\Event[]
	 */
	private $events = null;

	/**
	 * Contains the event IDs that were already displayed.
	 *
	 * @since 3.1.0
	 *
	 * @var string[]
	 */
	private $displayed_events = [];

	/**
	 * The upcoming period.
	 *
	 * @since 3.4.0
	 * @since 3.6.0 Convert to array containing only the DateTime objects with events.
	 *
	 * @var DateTime[]
	 */
	private $upcoming_period;

	/**
	 * Whether the block has upcoming events.
	 *
	 * @since 3.4.0
	 *
	 * @var bool
	 */
	private $has_upcoming_events;

	/**
	 * Whether the block has previous events.
	 *
	 * @since 3.4.0
	 *
	 * @var bool
	 */
	private $has_previous_events;

	/**
	 * Whether the block is showing past events only.
	 *
	 * @since 3.11.0
	 *
	 * @var bool
	 */
	private $show_past_only = false;

	/**
	 * The start date of the upcoming period.
	 *
	 * @since 3.4.0
	 *
	 * @var string
	 */
	public $upcoming_start_period;

	/**
	 * The end date of the upcoming period.
	 *
	 * @since 3.4.0
	 *
	 * @var string
	 */
	public $upcoming_end_period;

	/**
	 * Returns whether the block is showing past events only.
	 *
	 * @since 3.11.0
	 *
	 * @return bool Whether the block is showing past events only.
	 */
	public function is_showing_past_events() {

		return $this->show_past_only;
	}

	/**
	 * Resolve the show_past_only flag by applying the filter.
	 *
	 * Called early in get_events() so the flag is available for pagination labels
	 * even when events are loaded via AJAX (timezone conversion enabled).
	 *
	 * @since 3.11.0
	 *
	 * @access private
	 */
	private function resolve_show_past_only() {

		/** This filter is documented in Sugar_Calendar\Block\EventList\EventListView\Block::get_upcoming_events() */
		$args = apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sugar_calendar_event_list_block_upcoming_events_args',
			[
				'show_past_only' => false,
				'event_order'    => 'oldest_first',
			],
			$this->get_attributes()
		);

		$this->show_past_only = ! empty( $args['show_past_only'] );
	}

	/**
	 * Returns whether the block has upcoming events or not.
	 *
	 * @since 3.4.0
	 *
	 * @return bool Whether the block has upcoming events or not.
	 */
	public function has_upcoming_events() {

		return $this->has_upcoming_events;
	}

	/**
	 * Returns whether the block has previous events or not.
	 *
	 * @since 3.4.0
	 *
	 * @return bool Whether the block has previous events or not.
	 */
	public function has_previous_events() {

		return $this->has_previous_events;
	}

	/**
	 * Constructor.
	 *
	 * @since 3.1.0
	 *
	 * @param array $attributes Block attributes.
	 */
	public function __construct( $attributes ) {

		parent::__construct( $attributes );
	}

	/**
	 * Return the block HTML.
	 *
	 * @since 3.0.0
	 *
	 * @return false|string
	 */
	public function get_html() {

		ob_start();

		Template::load( 'base', $this, self::KEY );

		return ob_get_clean();
	}

	/**
	 * Get the display options.
	 *
	 * @since 3.1.0
	 *
	 * @return array
	 */
	public function get_display_options() {

		return [
			'list'  => esc_html__( 'List', 'sugar-calendar-lite' ),
			'grid'  => esc_html__( 'Grid', 'sugar-calendar-lite' ),
			'plain' => esc_html__( 'Plain', 'sugar-calendar-lite' ),
		];
	}

	/**
	 * Get the classes for the block.
	 *
	 * @since 3.1.0
	 *
	 * @return array
	 */
	public function get_classes() {

		return [
			'sugar-calendar-event-list-block',
			sprintf(
				'sugar-calendar-event-list-block__%s-view',
				$this->get_display_mode()
			),
		];
	}

	/**
	 * Get the data for the list view.
	 *
	 * @since 3.1.0
	 *
	 * @return \Sugar_Calendar\Event[]
	 *
	 * @throws Exception When the date for the calendar was not created.
	 */
	public function get_events() {

		// Resolve show_past_only early so pagination labels are correct in all code paths.
		if ( ! $this->should_group_events_by_week() ) {
			$this->resolve_show_past_only();
		}

		if ( $this->should_not_load_events() ) {
			$this->events = [];

			return [];
		}

		if ( ! is_null( $this->events ) ) {
			return $this->events;
		}

		if ( $this->should_group_events_by_week() ) {

			$this->events = $this->get_week_events();

		} else {

			$this->events = $this->get_upcoming_events();
		}

		return $this->events;
	}

	/**
	 * Get the displayed events.
	 *
	 * @since 3.1.0
	 *
	 * @return string[]
	 */
	public function get_displayed_events() {

		return $this->displayed_events;
	}

	/**
	 * Add a displayed event.
	 *
	 * @since 3.1.0
	 *
	 * @param string $event_id Event ID.
	 *
	 * @return void
	 */
	public function add_displayed_event( $event_id ) {

		$this->displayed_events[] = $event_id;
	}

	/**
	 * Get the current pagination text.
	 *
	 * @since 3.1.0
	 *
	 * @return string
	 */
	public function get_current_pagination_display() {

		return __( 'This Week', 'sugar-calendar-lite' );
	}

	/**
	 * Get the next pagination text.
	 *
	 * @since 3.5.0
	 *
	 * @return string
	 */
	public function get_next_pagination_display() {

		return __( 'Next Week', 'sugar-calendar-lite' );
	}

	/**
	 * Get the previous pagination text.
	 *
	 * @since 3.5.0
	 *
	 * @return string
	 */
	public function get_previous_pagination_display() {

		return __( 'Previous Week', 'sugar-calendar-lite' );
	}

	/**
	 * Get the block styles.
	 *
	 * @since 3.1.0
	 *
	 * @return string
	 */
	public function get_styles() {

		$styles = [
			'--accent-color'   => $this->get_default_accent_color(),
			'--links-color'    => $this->attributes['linksColor'],
			'--popover-accent' => sugar_calendar_get_contrast_color( $this->get_default_accent_color(), '#111111', '#ffffff' ),
		];

		$output = '';

		foreach ( $styles as $key => $val ) {
			$output .= sprintf( '%1$s: %2$s;', $key, $val );
		}

		return $output;
	}

	/**
	 * Get paged attribute if defined.
	 *
	 * @since 3.4.0
	 *
	 * @return int
	 */
	public function get_paged() {

		return empty( $this->get_attributes()['paged'] ) ? 1 : $this->get_attributes()['paged'];
	}

	/**
	 * Check if set to group events by week.
	 *
	 * @since 3.4.0
	 *
	 * @return bool
	 */
	public function should_group_events_by_week() {

		return $this->get_settings_attributes()['groupEventsByWeek'];
	}

	/**
	 * Get events per page attribute setting if defined.
	 *
	 * @since 3.4.0
	 *
	 * @return int
	 */
	public function get_settings_attribute_events_per_page() {

		$attributes = $this->get_settings_attributes();

		// If isset eventsPerPage attribute, return it.
		if ( isset( $attributes['eventsPerPage'] ) ) {
			return $attributes['eventsPerPage'];
		}

		return sc_get_number_of_events();
	}

	/**
	 * Whether or not we should display the block footer.
	 *
	 * @since 3.4.0
	 *
	 * @return bool
	 */
	public function should_render_block_footer() {

		if ( $this->should_group_events_by_week() ) {
			return true;
		}

		// If events are not loaded due to timezone conversion, show footer.
		// Pagination should work when events load via JavaScript.
		if ( $this->should_not_load_events() ) {
			$events_per_page        = $this->get_settings_attribute_events_per_page();
			$maximum_events_to_show = $this->get_settings_attributes()['maximumEventsToShow'];

			return ! ( $events_per_page === $maximum_events_to_show );
		}

		if ( ! $this->has_upcoming_events() ) {
			return false;
		}

		$events_per_page        = $this->get_settings_attribute_events_per_page();
		$maximum_events_to_show = $this->get_settings_attributes()['maximumEventsToShow'];

		return ! ( $events_per_page === $maximum_events_to_show );
	}

	/**
	 * Get the no events message.
	 *
	 * @since 3.1.0
	 * @since 3.4.0 Added the no events message for the upcoming event mode.
	 * @since 3.11.0 Past events label.
	 *
	 * @return string
	 */
	public function get_no_events_msg() {

		$has_active_filter = ! empty( $this->get_search_term() ) || ! empty( FilterIds::calendars( $this->get_attributes() ) );

		// Past events mode messages.
		if ( $this->show_past_only ) {

			if ( $has_active_filter ) {
				return __( 'There are no past events that match your criteria.', 'sugar-calendar-lite' );
			}

			return __( 'There are no past events.', 'sugar-calendar-lite' );
		}

		if (
			$has_active_filter
			||
			! $this->should_group_events_by_week()
		) {
			return __( 'There are no events scheduled that match your criteria.', 'sugar-calendar-lite' );
		}

		return __( 'There are no events scheduled this week.', 'sugar-calendar-lite' );
	}

	/**
	 * Get appearance mode.
	 *
	 * @since 3.3.0
	 *
	 * @return string
	 */
	public function get_appearance_mode() {

		return $this->get_settings_attributes()['appearance'];
	}

	/**
	 * Get upcoming events with pagination inside the loop.
	 *
	 * @since 3.4.0
	 * @since 3.6.0 Optimize the method to get the upcoming events.
	 * @since 3.8.0 Respect the maximum events to show set by the user.
	 * @since 3.11.0 Added support `show_past_only` args.
	 * @since 3.14.0 Added support for filtering by featured events.
	 *
	 * @return Event[]
	 */
	public function get_upcoming_events() { // phpcs:ignore Generic.Metrics.NestingLevel.MaxExceeded, Generic.Metrics.CyclomaticComplexity.MaxExceeded, Generic.Metrics.CyclomaticComplexity.TooHigh

		$settings_attrs = $this->get_settings_attributes();

		// Limits.
		$events_per_page = $settings_attrs['eventsPerPage'];
		$page            = $this->get_paged();

		// Search term if any.
		$search_term = $this->get_search_term();

		$max_number_of_events = 30;

		if ( ! empty( $settings_attrs['maximumEventsToShow'] ) ) {
			$max_number_of_events = $settings_attrs['maximumEventsToShow'];
		}

		// No page size, or one larger than the cap: show up to the cap on one page.
		if ( empty( $events_per_page ) || $events_per_page > $max_number_of_events ) {
			$events_per_page = $max_number_of_events;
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
		$max_number_of_events = apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sugar_calendar_event_list_block_upcoming_events_max_number_of_events',
			$max_number_of_events,
			$settings_attrs
		);

		// Calculate remaining events to respect the maximum events limit.
		$events_displayed_so_far = ( $page - 1 ) * $events_per_page;
		$remaining_events        = max( 0, $max_number_of_events - $events_displayed_so_far );
		$events_to_fetch         = min( $events_per_page, $remaining_events );

		$args = [
			'number'         => $events_to_fetch,
			'calendar_ids'   => FilterIds::calendars( $this->get_attributes() ),
			'search'         => $search_term,
			'offset'         => ( $page - 1 ) * $events_per_page,
			'show_past_only' => false,
			'event_order'    => 'oldest_first',
			'featured'       => $this->is_featured_only(),
			'days_of_week'   => $this->get_days_of_week(),
			'time_of_day'    => $this->get_time_of_day(),
		];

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
			$args,
			$this->get_attributes()
		);

		// Store the resolved show_past_only flag for no-events message.
		$this->show_past_only = ! empty( $args['show_past_only'] );

		// Opt in to hiding password-protected events from visitors who lack
		// edit_posts. See Helpers::should_filter_password_protected_events().
		$args['has_password'] = false;

		// Mark the query as coming from a block.
		$args['block_query'] = true;

		$upcoming_events = Helpers::get_upcoming_events_list_with_recurring(
			$args,
			$this->get_attributes()
		);

		$this->has_previous_events = ( $page > 1 );

		// If we found no events by this point, return an empty array.
		if ( empty( $upcoming_events ) ) {
			return [];
		}

		/*
		 * We set `$upcoming_events` to get an additional 1 entry to check if there are more events
		 */
		if ( count( $upcoming_events ) > $events_to_fetch ) {
			$upcoming_events           = array_slice( $upcoming_events, 0, $events_to_fetch );
			$this->has_upcoming_events = true;
		} elseif ( count( $upcoming_events ) === $events_to_fetch ) {
			// An event in two selected calendars or tags comes back once per match and the
			// copies are merged, so the extra row can go missing. Ask for the next page instead.
			$next_page_args = array_merge(
				$args,
				[
					'number' => 1,
					'offset' => $args['offset'] + $events_per_page,
				]
			);

			$this->has_upcoming_events = ! empty( Helpers::get_upcoming_events_list_with_recurring( $next_page_args, $this->get_attributes() ) );
		}

		$upcoming_events_list = [];

		foreach ( $upcoming_events as $upcoming_event ) {
			$upcoming_events_list[ $upcoming_event->start_date( 'Y-m-d' ) ][] = $upcoming_event;
		}

		// The first event's start on each day, in date order.
		$this->upcoming_period = array_values(
			array_map(
				static function ( $events_on_day ) {

					return $events_on_day[0]->start_dto;
				},
				$upcoming_events_list
			)
		);

		// Check if we've reached the maximum events limit.
		$total_events_displayed = $events_displayed_so_far + count( $upcoming_events );

		if ( $total_events_displayed >= $max_number_of_events ) {
			$this->has_upcoming_events = false;
		}

		return $upcoming_events_list;
	}

	/**
	 * The upcoming period based on the start and end events.
	 *
	 * @since 3.4.0
	 * @since 3.6.0 Convert to array containing only the DateTime objects with events.
	 *
	 * @return DateTime[]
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
	 * Get the display mode string.
	 *
	 * @since 3.7.0
	 *
	 * @return string
	 */
	public function get_display_mode_string() {

		$string          = '';
		$display_options = $this->get_display_options();
		$display_mode    = $this->get_display_mode();

		if ( array_key_exists( $display_mode, $display_options ) ) {
			$string = ucwords( $display_options[ $display_mode ] );
		}

		/**
		 * Filters display mode string.
		 *
		 * @since 3.7.0
		 *
		 * @param string $string       The display mode string.
		 * @param string $display_mode The display mode.
		 */
		return apply_filters(
			'sugar_calendar_block_event_list_event_list_view_block_display_mode_string',
			$string,
			$display_mode
		);
	}
}
