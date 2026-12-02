<?php

namespace Sugar_Calendar\Events;

/**
 * Optional End Time: whether the event editor saves an event with only a start time.
 *
 * On by default. An event with no end time is stored with its end equal to its start.
 *
 * @since 3.19.0
 */
class OptionalEndTime {

	/**
	 * Whether events can be saved with no end time.
	 *
	 * @since 3.19.0
	 *
	 * @return bool
	 */
	public static function is_enabled() {

		/**
		 * Filter whether the event editor saves an event with an empty End.
		 *
		 * Return false to require an end date and time on every event.
		 *
		 * @since 3.19.0
		 *
		 * @param bool $enabled Whether the End can be left empty. Default true.
		 */
		return (bool) apply_filters( 'sugar_calendar_optional_end_time_enabled', true ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
	}

	/**
	 * Print the End hints, all hidden until the End is emptied.
	 *
	 * The metabox script shows the one that fits: "empty" finishes clearing an End
	 * date with no time, the others confirm an empty End, timed or all-day.
	 *
	 * @since 3.19.0
	 */
	public static function display_hint() {

		if ( ! self::is_enabled() ) {
			return;
		}

		$button = sprintf(
			'<button type="button" class="sugar-calendar-metabox__clear-end" title="%1$s" aria-label="%1$s">%2$s</button>',
			esc_attr__( 'Empty the end date and time', 'sugar-calendar-lite' ),
			esc_html__( 'empty', 'sugar-calendar-lite' )
		);

		self::print_hint(
			'partial',
			sprintf(
				/* translators: %s - The word "empty", a button that clears the end date and time. */
				esc_html__( 'Leave %s if the event has no end date and time.', 'sugar-calendar-lite' ),
				$button
			)
		);
		self::print_hint( 'none', esc_html__( 'This event has no end date and time. Visitors will see only its start date and time.', 'sugar-calendar-lite' ) );
		self::print_hint( 'allday', esc_html__( 'This all-day event ends on its start date.', 'sugar-calendar-lite' ) );
	}

	/**
	 * Print one hidden End hint.
	 *
	 * @since 3.19.0
	 *
	 * @param string $state The getEndHintState() value that shows it.
	 * @param string $html  The hint, already escaped.
	 */
	private static function print_hint( $state, $html ) {

		printf(
			'<p class="desc sugar-calendar-metabox__end-hint" data-end-hint="%1$s" hidden>%2$s</p>',
			esc_attr( $state ),
			wp_kses_post( $html )
		);
	}
}
