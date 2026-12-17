<?php

namespace Sugar_Calendar\Block\SingleEvent;

/**
 * Event Details block: the badges and detail rows.
 *
 * @since 3.20.0
 */
class DetailsBlock extends AbstractSingleEventBlock {

	/**
	 * Block name, as in its block.json.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const NAME = 'sugar-calendar/single-event-details';

	/**
	 * Build folder.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const FOLDER = 'details';

	/**
	 * Render the Details block: the badges and detail rows.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id Event post ID.
	 *
	 * @return string
	 */
	protected function render_post( int $post_id ): string {

		ob_start();

		sc_add_event_details( $post_id );

		$details = trim( ob_get_clean() );

		if ( $details === '' ) {
			return '';
		}

		return sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), $details );
	}
}
