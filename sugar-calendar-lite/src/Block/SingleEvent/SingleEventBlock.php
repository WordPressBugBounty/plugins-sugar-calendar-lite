<?php

namespace Sugar_Calendar\Block\SingleEvent;

/**
 * Single Event block: the column holding the event's blocks, shipped only by the Single Event template.
 *
 * @since 3.20.0
 */
class SingleEventBlock {

	/**
	 * Block name, as in its block.json.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const NAME = 'sugar-calendar/single-event';

	/**
	 * Build folder.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const FOLDER = 'single-event';

	/**
	 * Render the column around its inner blocks.
	 *
	 * @since 3.20.0
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $content    Rendered inner blocks.
	 *
	 * @return string
	 */
	public function render( $attributes, $content ) {

		return sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), $content );
	}
}
