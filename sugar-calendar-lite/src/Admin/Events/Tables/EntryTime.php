<?php

namespace Sugar_Calendar\Admin\Events\Tables;

/**
 * The short start time before an event's title in Month cells and the "+N More" popup.
 *
 * @since 3.20.0
 */
class EntryTime {

	/**
	 * The table whose event links get the time.
	 *
	 * @since 3.20.0
	 *
	 * @var object
	 */
	private $table;

	/**
	 * The time zone the table shows events in.
	 *
	 * @since 3.20.0
	 *
	 * @var object|string
	 */
	private $timezone;

	/**
	 * Constructor.
	 *
	 * @since 3.20.0
	 *
	 * @param object        $table    The table whose event links get the time.
	 * @param object|string $timezone The time zone the table shows events in.
	 */
	public function __construct( $table, $timezone ) {

		$this->table    = $table;
		$this->timezone = $timezone;
	}

	/**
	 * Register hooks.
	 *
	 * @since 3.20.0
	 */
	public function hooks() {

		// After the featured star (10), as the design orders them.
		add_filter( 'sugar_calendar_admin_events_tables_base_event_link_before_title', [ $this, 'add_time' ], 20, 3 );
	}

	/**
	 * Add the start time for a timed, single-day event.
	 *
	 * @since 3.20.0
	 *
	 * @param string $before_title Markup before the title.
	 * @param object $event        The event.
	 * @param object $table        The table rendering the link.
	 *
	 * @return string
	 */
	public function add_time( $before_title, $event, $table ) {

		if ( $table !== $this->table || $event->is_all_day() || $event->is_multi( 'j' ) ) {
			return $before_title;
		}

		$time = esc_html( $this->format( $event ) );

		return $before_title . sprintf(
			'<time class="sce-event-entry-time">%s</time>',
			$time
		);
	}

	/**
	 * Format the start as 7PM or 7:30PM, or 19:00 for a 24-hour time format.
	 *
	 * @since 3.20.0
	 *
	 * @param object $event The event.
	 *
	 * @return string
	 */
	private function format( $event ): string {

		$user_format = (string) sugar_calendar_get_user_preference( 'time_format', 'g:i a' );
		$minutes     = sugar_calendar_format_date_i18n( 'i', $event->start, $event->start_tz, $this->timezone );

		if ( ! preg_match( '/[aA]/', $user_format ) ) {
			$format = 'G:i';
		} else {
			$format = $minutes === '00' ? 'gA' : 'g:iA';
		}

		return (string) sugar_calendar_format_date_i18n( $format, $event->start, $event->start_tz, $this->timezone );
	}
}
