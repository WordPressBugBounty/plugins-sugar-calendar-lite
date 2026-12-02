<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial: these are file-local view variables, not real globals; prefixing them (e.g. sugar_calendar_*) would hurt readability with no benefit.
use Sugar_Calendar\Helper;
use Sugar_Calendar\Block\Calendar\CalendarView;
use Sugar_Calendar\Block\Common\Template;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * @var CalendarView\Week\Week $context
 */
?>
<div class="sugar-calendar-block__calendar-week">
	<?php
	Template::load( 'week/header', $context );
	Template::load( 'week/multi-and-all-day-events-rows', $context );
	?>
	<div class="sugar-calendar-block__calendar-week__time-grid">
		<div class="sugar-calendar-block__calendar-week__time-grid__hours-col">
			<?php
			foreach ( CalendarView\Day\Day::get_division_by_hour() as $hour_name ) {
				?>
				<div class="sugar-calendar-block__calendar-week__time-label-cell">
					<?php echo esc_html( $hour_name ); ?>
				</div>
			<?php
			}
			?>
		</div>

		<?php
		$week_day_ctr = 0;

		foreach ( $context->get_block()->get_week_period() as $week_day ) {
			$weekday_num = absint( $week_day->format( 'w' ) );

			if ( empty( Helper::get_weekday_abbrev_by_number( $weekday_num ) ) ) {
				continue;
			}

			++$week_day_ctr;

			$weekday_col_classes   = [];
			$weekday_col_classes[] = 'sugar-calendar-block__calendar-week__time-grid__day-col';
			$weekday_col_classes[] = "sugar-calendar-block__calendar-week__time-grid__day-col-{$weekday_num}";

			if (
				( $context->is_current_day_within_the_week() && $week_day->format( 'Y-m-d' ) === gmdate( 'Y-m-d', sugar_calendar_get_request_time( 'timestamp', sugar_calendar_get_timezone() ) ) )
				||
				( ! $context->is_current_day_within_the_week() && $context->get_block()->is_ajax() && $week_day_ctr === 1 )
			) {
				$weekday_col_classes[] = 'sugar-calendar-block__calendar-week__time-grid__day-col--active';
			}
			?>
			<div
				data-weekday="<?php echo esc_attr( $weekday_num ); ?>"
				class="<?php echo esc_attr( implode( ' ', $weekday_col_classes ) ); ?>">
				<?php
				$day = new CalendarView\Week\Day(
					$context->get_events_by_day( $week_day ),
					$week_day,
					[
						'block_attributes' => $context->get_block()->get_attributes(),
						'week_day_ctr'     => $week_day_ctr,
						'is_ajax'          => $context->get_block()->is_ajax(),
						'block'            => $context->get_block(),
					]
				);

				$day->render();
				?>
			</div>
			<?php
		}
		?>
	</div>
</div>
