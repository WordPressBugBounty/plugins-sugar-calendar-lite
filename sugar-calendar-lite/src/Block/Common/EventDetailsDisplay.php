<?php

namespace Sugar_Calendar\Block\Common;

use Sugar_Calendar\EventDetails\EventDetailLine;
use Sugar_Calendar\Features\FeaturedEvents\Common\Featured;
use Sugar_Calendar\Features\FeaturedEvents\Common\Markup;
use Sugar_Calendar\Features\Tags\Common\Helpers as TagHelpers;

/**
 * Turns one event's detail lines into the pieces a block screen prints: rows, price line, tags and icons.
 *
 * @since 3.20.0
 */
class EventDetailsDisplay {

	/**
	 * Line keys in the design's row order; any other line follows in engine order.
	 *
	 * @since 3.20.0
	 *
	 * @var string[]
	 */
	const ROW_ORDER = [ 'recurrence', 'place', 'speakers', 'organizers' ];

	/**
	 * The line key of the price line, printed apart from the rows.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const PRICE_KEY = 'tickets';

	/**
	 * Icon name to the design's Iconify class, written out so Tailwind generates it.
	 *
	 * @since 3.20.0
	 *
	 * @var string[]
	 */
	const ICONS = [
		'location'   => 'scf:icon-[fa6-solid--location-dot]',
		'recurrence' => 'scf:icon-[fa6-solid--repeat]',
		'speakers'   => 'scf:icon-[fa6-solid--microphone]',
		'organizers' => 'scf:icon-[fa6-solid--user-tie]',
		'calendar'   => 'scf:icon-[fa6-solid--calendar]',
	];

	/**
	 * The rows to print, in design order, without the price line.
	 *
	 * @since 3.20.0
	 *
	 * @param EventDetailLine[] $lines           One event's lines, keyed by line key.
	 * @param bool              $show_speakers   Whether the speakers row is shown.
	 * @param bool              $show_organizers Whether the organizers row is shown.
	 *
	 * @return EventDetailLine[]
	 */
	public static function rows( array $lines, bool $show_speakers, bool $show_organizers ): array {

		$lines = self::without_hidden( $lines, $show_speakers, $show_organizers );

		$rows = [];

		foreach ( self::ROW_ORDER as $key ) {
			if ( ! isset( $lines[ $key ] ) ) {
				continue;
			}

			$rows[ $key ] = $lines[ $key ];

			unset( $lines[ $key ] );
		}

		return array_filter(
			$rows + $lines,
			static function ( $line ) {

				return ! empty( $line->parts() );
			}
		);
	}

	/**
	 * The lines without the price line and the rows whose toggle is off.
	 *
	 * @since 3.20.0
	 *
	 * @param EventDetailLine[] $lines           One event's lines, keyed by line key.
	 * @param bool              $show_speakers   Whether the speakers row is shown.
	 * @param bool              $show_organizers Whether the organizers row is shown.
	 *
	 * @return EventDetailLine[]
	 */
	private static function without_hidden( array $lines, bool $show_speakers, bool $show_organizers ): array {

		$hidden = [
			self::PRICE_KEY => true,
			'speakers'      => ! $show_speakers,
			'organizers'    => ! $show_organizers,
		];

		return array_diff_key( $lines, array_filter( $hidden ) );
	}

	/**
	 * The price line, or null when the event has none to print.
	 *
	 * @since 3.20.0
	 *
	 * @param EventDetailLine[] $lines One event's lines, keyed by line key.
	 *
	 * @return EventDetailLine|null
	 */
	public static function price_line( array $lines ) {

		$line = $lines[ self::PRICE_KEY ] ?? null;

		return $line && ! empty( $line->parts() ) ? $line : null;
	}

	/**
	 * The pills to print: Featured first, then the event's tags.
	 *
	 * @since 3.20.0
	 *
	 * @param object $event     Event.
	 * @param int[]  $limit_ids Tag IDs the block is limited to, empty for all.
	 * @param bool   $show      Whether tags are shown.
	 *
	 * @return array[] Each `[ 'text' => string, 'color' => 'blue'|'grey', 'title' => string, 'id' => int, 'featured' => bool ]`.
	 */
	public static function tags( $event, array $limit_ids, bool $show ): array {

		if ( ! $show ) {
			return [];
		}

		$pills = [];

		if ( Featured::is_featured( $event ) ) {
			$pills[] = [
				'text'  => Markup::get_label(),
				'color' => 'blue',
				'title' => '',
				'id'       => 0,
				'featured' => true,
			];
		}

		$tag_ids = array_map( 'absint', $limit_ids );

		return array_merge( $pills, self::tag_pills( $event, $tag_ids ) );
	}

	/**
	 * Grey pills for the event's tags, limited to the given IDs when there are any.
	 *
	 * @since 3.20.0
	 *
	 * @param object $event     Event.
	 * @param int[]  $limit_ids Tag IDs to keep, empty for all.
	 *
	 * @return array[]
	 */
	private static function tag_pills( $event, array $limit_ids ): array {

		$terms = empty( $event->object_id ) ? [] : get_the_terms( $event->object_id, TagHelpers::get_tags_taxonomy_id() );
		$pills = [];

		if ( ! is_array( $terms ) ) {
			return $pills;
		}

		foreach ( $terms as $term ) {
			if ( ! empty( $limit_ids ) && ! in_array( (int) $term->term_id, $limit_ids, true ) ) {
				continue;
			}

			$pills[] = [
				'text'  => $term->name,
				'color' => 'grey',
				'title' => $term->description,
				'id'       => (int) $term->term_id,
				'featured' => false,
			];
		}

		return $pills;
	}

	/**
	 * The Iconify class for an icon name, or an empty string for a name the design has no icon for.
	 *
	 * @since 3.20.0
	 *
	 * @param string $icon Icon name, such as `location`.
	 *
	 * @return string
	 */
	public static function icon_class( string $icon ): string {

		return self::ICONS[ $icon ] ?? '';
	}
}
