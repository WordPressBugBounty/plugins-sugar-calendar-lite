<?php

use Sugar_Calendar\Block\Calendar\CalendarView\EventCellKey;
use Sugar_Calendar\Helper;
use Sugar_Calendar\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * @var \Sugar_Calendar\Block\Calendar\CalendarView\Month\EventCell $context
 */
?>
<div
	data-eventurl="<?php echo esc_url( Helper::get_event_frontend_url( $context->get_event() ) ); ?>"
	data-eventid="<?php echo esc_attr( $context->get_event()->id ); ?>"
	data-cellkey="<?php echo esc_attr( EventCellKey::of( $context->get_event() ) ); ?>"
	data-eventobjid="<?php echo esc_attr( $context->get_event()->object_id ); ?>"
	data-occurrenceid="<?php echo esc_attr( $context->get_event()->occurrence_id ? (string) $context->get_event()->occurrence_id : '' ); ?>"
	data-allday="<?php echo esc_attr( $context->get_event()->is_all_day() ? '1' : '0' ); ?>"
	data-calendarsinfo="<?php echo esc_attr( wp_json_encode( $context->get_calendars_category_info() ) ); ?>"
	data-daydate="<?php echo esc_attr( $context->get_event_day_duration() ); ?>"
	data-daydiv="<?php echo esc_attr( wp_json_encode( Helper::get_time_day_division_of_event( $context->get_event() ) ) ); ?>"
	data-openinnewtab="<?php echo esc_attr( Helper::get_event_frontend_url_open_in_new_tab( $context->get_event() ) ? '1' : '0' ); ?>"
	title="<?php echo esc_attr( $context->get_event_title() ); ?>"
	class="<?php echo esc_attr( implode( ' ', $context->get_event_classes() ) ); ?>"
	style="<?php echo esc_attr( $context->get_event_style() ); ?>"
>
	<div
		class="sugar-calendar-block__event-cell__mobile"
		style="background: <?php echo esc_attr( $context->get_calendars_category_info()['primary_event_color'] ); ?>;"
	></div>

	<div class="sugar-calendar-block__event-cell__time <?php echo esc_attr( Helper::get_event_time_recur_class( $context->get_event() ) ); ?>">
		<?php
		$sugar_calendar_cell_event = $context->get_event();

		echo wp_kses(
			$sugar_calendar_cell_event->is_all_day() ? Helpers::get_event_datetime( $sugar_calendar_cell_event, 'time' ) : $sugar_calendar_cell_event->get_event_time(),
			[
				'time' => [
					'datetime'               => true,
					'title'                  => true,
					'data-timezone'          => true,
					'data-conversion-format' => true,
				],
			]
		);
		?>
	</div>

	<div class="sugar-calendar-block__event-cell__title">
		<?php
		echo wp_kses_post(
			Helper::get_event_title_html(
				$context->get_event(),
				$context->get_calendars_category_info()['primary_event_color']
			)
		);
		?>
	</div>
</div>
