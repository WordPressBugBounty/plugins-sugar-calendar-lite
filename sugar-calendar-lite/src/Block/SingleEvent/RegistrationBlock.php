<?php

namespace Sugar_Calendar\Block\SingleEvent;

use Sugar_Calendar\Frontend\SingleEvent\TemplateParts;

/**
 * Event Registration block: what the old content hook printed after the description.
 *
 * @since 3.20.0
 */
class RegistrationBlock extends AbstractSingleEventBlock {

	/**
	 * Block name, as in its block.json.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const NAME = 'sugar-calendar/single-event-registration';

	/**
	 * Build folder.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const FOLDER = 'registration';

	/**
	 * Render the Registration block: the ticket box or RSVP form.
	 *
	 * @since 3.20.0
	 *
	 * @param int $post_id Event post ID.
	 *
	 * @return string
	 */
	protected function render_post( int $post_id ): string {

		$output = TemplateParts::render(
			'single-event/event-registration',
			[
				'post_id' => $post_id,
				'event'   => $this->get_event( $post_id ),
			]
		);

		return $output === '' ? '' : sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), $output );
	}
}
