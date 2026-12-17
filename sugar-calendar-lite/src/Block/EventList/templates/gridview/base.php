<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial: these are file-local view variables, not real globals; prefixing them (e.g. sugar_calendar_*) would hurt readability with no benefit.
use Sugar_Calendar\Helper;
use Sugar_Calendar\Helpers;
use Sugar_Calendar\Block\EventList\EventListView\EventView;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * @var \Sugar_Calendar\Block\EventList\EventListView\GridView $context
 */

$view_class = 'sugar-calendar-event-list-block__gridview sugar-calendar-block__events-display-container';

// If block header is not to be displayed.
if ( ! $context->get_block()->should_render_block_header() ) {
	$view_class .= ' sugar-calendar-block__events-display-container__no-header';
}
?>
<div class="<?php echo esc_attr( $view_class ); ?>">
	<?php
	$events = $context->get_block()->get_events();

	if ( $context->get_block()->should_group_events_by_week() ) {
		$period = $context->get_block()->get_week_period();
	} else {
		$period = $context->get_block()->get_upcoming_period();
	}

	foreach ( $period as $day ) {

		if ( ! isset( $events[ $day->format( 'Y-m-d' ) ] ) ) {
			continue;
		}

		foreach ( $events[ $day->format( 'Y-m-d' ) ] as $event ) {

			// We should only display an event once when grouping by week.
			// Composite key (ID + occurrence start) keeps multi-day events
			// deduped while letting each recurring occurrence render.
			$dedup_key = $event->id . '|' . $event->start;

			if (
				$context->get_block()->should_group_events_by_week()
				&&
				in_array( $dedup_key, $context->get_block()->get_displayed_events(), true )
			) {
				continue;
			}

			$context->get_block()->add_displayed_event( $dedup_key );

			$event_view = new EventView( $event, $context->get_block() );
			?>
			<div
				data-eventdays="<?php echo esc_attr( wp_json_encode( $event_view->get_event_days() ) ); ?>"
				data-daydiv="<?php echo esc_attr( wp_json_encode( Helper::get_time_day_division_of_event( $event ) ) ); ?>"
				class="sugar-calendar-event-list-block__gridview__event">
				<div class="sugar-calendar-event-list-block__gridview__event__body">
					<?php
					$event_image_html = '';

					if ( $event_view->should_display_featured_image() ) {
						$event_image_html = get_the_post_thumbnail(
							$event->object_id,
							/**
							 * Filter the size of the event image in the Event List block (grid view).
							 *
							 * @since 3.5.0
							 * @since 3.12.0 The size is now used to render a responsive `<img>` tag (with srcset), instead of a CSS background image.
							 *
							 * @param string $size Image size. Accepts any registered image size name, or an array of width and height values in pixels (in that order).
							 */
							apply_filters( 'sugar_calendar_block_list_gridview_image_size', 'medium' ),
							[
								'sizes' => '(max-width: 768px) 100vw, 33vw',
							]
						);
					}

					if ( $event_image_html ) {
						?>
						<div class="sugar-calendar-event-list-block__gridview__event__body__image">
							<div class="sugar-calendar-event-list-block__gridview__event__body__image__container">
								<?php echo wp_kses( $event_image_html, Helpers::get_event_image_allowed_html() ); ?>
							</div>
						</div>
						<?php
					} elseif ( $event_view->should_display_featured_image() ) {
						?>
						<div class="sugar-calendar-event-list-block__gridview__event__body__image">
							<div class="sc-event-image sugar-calendar-scope">
								<i class="sc-event-image__placeholder-icon scf:icon-[fa6-solid--image]" aria-hidden="true"></i>
							</div>
						</div>
						<?php
					}
					?>
					<div class="sugar-calendar-event-list-block__gridview__event__body__content">
						<h4 class="sugar-calendar-event-list-block__event__title">
							<?php $event_view->render_title(); ?>
						</h4>
						<div class="sugar-calendar-event-list-block__gridview__event__body__content__time sugar-calendar-event-list-block__event__datetime">
							<?php $event_view->render_date_time_with_icons(); ?>
						</div>
						<?php $event_view->render_details( $context->get_detail_resolver(), false ); ?>
					</div>
				</div>
			</div>
			<?php
		}
	}
	?>
</div>
