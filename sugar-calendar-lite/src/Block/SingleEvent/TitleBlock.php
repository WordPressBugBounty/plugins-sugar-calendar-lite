<?php

namespace Sugar_Calendar\Block\SingleEvent;

use Sugar_Calendar\Frontend\SingleEvent\TemplateParts;

/**
 * Single Event Title block: the title row.
 *
 * @since 3.20.0
 */
class TitleBlock extends AbstractSingleEventBlock {

	/**
	 * Block name, as in its block.json.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const NAME = 'sugar-calendar/single-event-title';

	/**
	 * Build folder.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const FOLDER = 'title';

	/**
	 * Render the Title block: the title row.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id Event post ID.
	 *
	 * @return string
	 */
	protected function render_post( int $post_id ): string {

		wp_enqueue_style( 'sugar-calendar-frontend-tailwind' );

		$output = TemplateParts::render(
			'single-event/event-title',
			[
				'event'   => $this->get_title_event( $post_id ),
				'post_id' => $post_id,
			]
		);

		return $output === '' ? '' : sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), $output );
	}

	/**
	 * The event the title row is for, looked up as the details are.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return object|null
	 */
	private function get_title_event( $post_id ) {

		/** This filter is documented in src/Frontend/Loader.php */
		$args = apply_filters( 'sugar_calendar_frontend_loader_get_event_by_object_args', [] ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName

		/** This filter is documented in src/Frontend/Loader.php */
		return apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sugar_calendar_frontend_loader_event_object',
			sugar_calendar_get_event_by_object( $post_id, 'post', $args )
		);
	}
}
