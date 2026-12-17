<?php

namespace Sugar_Calendar\Block\Calendar;

use SplObjectStorage;
use Sugar_Calendar\Block\Common\EventDetailsDisplay;
use Sugar_Calendar\Block\Common\FilterIds;
use Sugar_Calendar\Block\Common\Template;
use Sugar_Calendar\EventDetails\EventDetailBatch;
use Sugar_Calendar\EventDetails\EventDetailResolver;
use Sugar_Calendar\EventDetails\EventDetailScreen;

/**
 * The phone card details of the Week and Day views, from one batch per block render.
 *
 * Week and Day load their events in classes over the size limit, so they hand them
 * over here by block, and each event cell reads its card from that one batch.
 *
 * @since 3.20.0
 */
class CardDetails {

	/**
	 * One card resolver per rendered block.
	 *
	 * @since 3.20.0
	 *
	 * @var SplObjectStorage|null
	 */
	private static $resolvers;

	/**
	 * Keep the events a block's view shows, for one batch.
	 *
	 * @since 3.20.0
	 *
	 * @param object $block  Calendar block.
	 * @param array  $events Events the view shows, flat or grouped by day.
	 */
	public static function remember( $block, array $events ) {

		$resolvers = self::resolvers();

		$resolvers[ $block ] = new EventDetailResolver( EventDetailBatch::from_events( $events ), EventDetailScreen::CARD );
	}

	/**
	 * Print one event's card details, following the block's popup detail toggles.
	 *
	 * @since 3.20.0
	 *
	 * @param object|null $block       Calendar block.
	 * @param object      $event       Event.
	 * @param string      $description The cell's description excerpt.
	 */
	public static function render( $block, $event, string $description ) {

		$resolvers = self::resolvers();

		if ( ! is_object( $block ) || ! isset( $resolvers[ $block ] ) ) {
			return;
		}

		$attributes = (array) $block->get_settings_attributes();
		$lines      = $resolvers[ $block ]->lines( $event );

		Template::load(
			'parts.event-details',
			[
				'rows'        => EventDetailsDisplay::rows( $lines, self::is_on( $attributes, 'showSpeakers' ), self::is_on( $attributes, 'showOrganizers' ) ),
				'price'       => EventDetailsDisplay::price_line( $lines ),
				'tags'        => EventDetailsDisplay::tags( $event, (array) FilterIds::tags( $attributes ), self::is_on( $attributes, 'showTags' ) ),
				'description' => self::is_on( $attributes, 'showDescriptions' ) ? $description : '',
				'wide'        => false,
				'tag_buttons' => self::is_on( $attributes, 'showFilters' ) && self::is_on( $attributes, 'showBlockHeader' ),
			],
			'common'
		);
	}

	/**
	 * Whether a detail toggle is on; a missing one counts as on, like the popup.
	 *
	 * @since 3.20.0
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $name       Toggle name.
	 *
	 * @return bool
	 */
	private static function is_on( array $attributes, string $name ): bool {

		return ! isset( $attributes[ $name ] ) || filter_var( $attributes[ $name ], FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * The per-request resolver store.
	 *
	 * @since 3.20.0
	 *
	 * @return SplObjectStorage
	 */
	private static function resolvers(): SplObjectStorage {

		if ( self::$resolvers === null ) {
			self::$resolvers = new SplObjectStorage();
		}

		return self::$resolvers;
	}
}
