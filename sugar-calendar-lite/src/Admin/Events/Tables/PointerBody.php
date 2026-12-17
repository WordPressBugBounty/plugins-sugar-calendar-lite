<?php

namespace Sugar_Calendar\Admin\Events\Tables;

use Sugar_Calendar\EventDetails\EventDetailBatch;
use Sugar_Calendar\EventDetails\EventDetailLine;
use Sugar_Calendar\EventDetails\EventDetailResolver;
use Sugar_Calendar\EventDetails\EventDetailScreen;
use Sugar_Calendar\Features\Tags\Common\Helpers as TagsHelpers;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Builds the body rows of the admin calendar popup for one event.
 *
 * Rows come from the event's admin detail lines and the primed post and terms.
 *
 * @since 3.20.0
 */
class PointerBody {

	/**
	 * Row icons by name, written out in full for the Tailwind scan.
	 *
	 * @since 3.20.0
	 *
	 * @var string[]
	 */
	const ICONS = [
		'time'        => 'sc:icon-[fa6-solid--clock]',
		'recurrence'  => 'sc:icon-[fa6-solid--repeat]',
		'ticket'      => 'sc:icon-[fa6-solid--ticket]',
		'rsvp'        => 'sc:icon-[fa6-solid--users]',
		'speakers'    => 'sc:icon-[fa6-solid--microphone]',
		'organizers'  => 'sc:icon-[fa6-solid--user-tie]',
		'location'    => 'sc:icon-[fa6-solid--location-dot]',
		'tags'        => 'sc:icon-[fa6-solid--tags]',
		'calendar'    => 'sc:icon-[fa6-solid--calendar]',
		'description' => 'sc:icon-[fa6-solid--bars]',
	];

	/**
	 * Icon for a line no icon name matches.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const DEFAULT_ICON = 'sc:icon-[fa6-solid--circle-info]';

	/**
	 * Keys of the popup filter arrays that core fills; any other key belongs to a third party.
	 *
	 * @since 3.20.0
	 *
	 * @var string[]
	 */
	const CORE_KEYS = [
		'start_title',
		'start',
		'end_title',
		'end',
		'all_day_title',
		'all_day',
		'details_title',
		'details',
		'location_title',
		'location',
	];

	/**
	 * The admin detail resolver for the events a table shows, so each detail loads its data once for all of them.
	 *
	 * @since 3.20.0
	 *
	 * @param array $events Every event the table can render a popup for.
	 *
	 * @return EventDetailResolver
	 */
	public static function resolver( array $events ): EventDetailResolver {

		return new EventDetailResolver( EventDetailBatch::from_events( $events ), EventDetailScreen::ADMIN );
	}

	/**
	 * The popup body rows of one event, then any row a third party added through the popup filters.
	 *
	 * @since 3.20.0
	 *
	 * @param object              $event    Event object.
	 * @param array               $filtered Filtered `dates`, `details`, `tickets` and `meta` values.
	 * @param EventDetailResolver $resolver Admin detail resolver built once for every event the table shows.
	 *
	 * @return string[]
	 */
	public static function rows( $event, array $filtered, EventDetailResolver $resolver ): array {

		$filtered = self::arrays( $filtered );
		$rows     = [];

		foreach ( self::values( $event, $filtered, $resolver ) as [ $icon, $value ] ) {
			if ( $value !== '' ) {
				$rows[] = self::row( $icon, $value );
			}
		}

		$extra = self::extra( $filtered );

		if ( $extra !== '' ) {
			$rows[] = '<div class="sugar-calendar-event-tooltip__extra">' . $extra . '</div>';
		}

		return $rows;
	}

	/**
	 * The filtered values with any string from a subclass written for the old payload wrapped, so it renders as an extra row.
	 *
	 * @since 3.20.0
	 *
	 * @param array $filtered Filtered `dates`, `details`, `tickets` and `meta` values.
	 *
	 * @return array
	 */
	private static function arrays( array $filtered ): array {

		foreach ( [ 'dates', 'details', 'meta' ] as $source ) {
			if ( ! is_array( $filtered[ $source ] ) ) {
				$filtered[ $source ] = [ 'legacy' => (string) $filtered[ $source ] ];
			}
		}

		return $filtered;
	}

	/**
	 * Every row as an icon name and escaped value: the time first, the event's detail lines, then tags, calendar and description.
	 *
	 * @since 3.20.0
	 *
	 * @param object              $event    Event object.
	 * @param array               $filtered Filtered `dates`, `details`, `tickets` and `meta` values.
	 * @param EventDetailResolver $resolver Admin detail resolver.
	 *
	 * @return array[]
	 */
	private static function values( $event, array $filtered, EventDetailResolver $resolver ): array {

		$lines = self::lines( $event, $resolver, (string) ( $filtered['meta']['location'] ?? '' ) );

		// A value from the tickets filter replaces the tickets line, as it did before this popup.
		if ( ! empty( $filtered['tickets'] ) ) {
			$lines['tickets'] = [ $lines['tickets'][0] ?? 'ticket', '<div class="sugar-calendar-event-tooltip__extra">' . (string) $filtered['tickets'] . '</div>' ];
		}

		$values = array_merge( [ [ 'time', PointerTime::html( $event, $filtered['dates'] ) ] ], array_values( $lines ) );

		$values[] = [ 'tags', self::terms( $event, TagsHelpers::get_tags_taxonomy_id() ) ];
		$values[] = [ 'calendar', self::terms( $event, sugar_calendar_get_calendar_taxonomy_id() ) ];
		$values[] = [ 'description', (string) ( $filtered['details']['details'] ?? '' ) ];

		return $values;
	}

	/**
	 * One icon and value row.
	 *
	 * @since 3.20.0
	 *
	 * @param string $icon Icon name.
	 * @param string $html Escaped value.
	 *
	 * @return string
	 */
	private static function row( string $icon, string $html ): string {

		$clamp = $icon === 'description' ? ' sc:line-clamp-3' : '';

		// A typed Location keeps the line breaks the user entered; the text itself stays escaped.
		$clamp .= $icon === 'location' ? ' sc:whitespace-pre-line' : '';

		return '<div class="sc:flex sc:items-start sc:gap-[var(--sc-spacing-10,10px)]">'
			. '<div class="sc:size-4 sc:shrink-0 sc:flex sc:justify-center sc:items-center">'
			. '<i aria-hidden="true" class="sc:text-[var(--sc-text-icon,#a7aaad)] sc:text-sm sc:leading-[14px] ' . ( self::ICONS[ $icon ] ?? self::DEFAULT_ICON ) . '"></i>'
			. '</div>'
			. '<div class="sc:flex-1 sc:min-w-0 sc:text-[var(--sc-text-secondary,#50575e)] sc:text-xs sc:leading-[1.4]' . $clamp . '">' . $html . '</div>'
			. '</div>';
	}

	/**
	 * Each of the event's admin detail lines as an icon name and escaped value, by line key.
	 *
	 * @since 3.20.0
	 *
	 * @param object              $event    Event object.
	 * @param EventDetailResolver $resolver Admin detail resolver.
	 * @param string              $location A location a filter on the meta array set; it replaces the place line.
	 *
	 * @return array[]
	 */
	private static function lines( $event, EventDetailResolver $resolver, string $location ): array {

		$rows = [];

		foreach ( $resolver->lines( $event ) as $key => $line ) {
			$rows[ $key ] = [ $line->icon(), self::line_html( $key, $line ) ];
		}

		if ( $location === '' ) {
			return $rows;
		}

		$icons = array_column( $rows, 0 );

		if ( ! in_array( 'location', $icons, true ) ) {
			return array_merge( $rows, [ [ 'location', $location ] ] );
		}

		foreach ( $rows as $index => $row ) {
			if ( $row[0] === 'location' ) {
				$rows[ $index ][1] = $location;
			}
		}

		return $rows;
	}

	/**
	 * One detail line as escaped HTML.
	 *
	 * @since 3.20.0
	 *
	 * @param string          $key  Line key.
	 * @param EventDetailLine $line Detail line.
	 *
	 * @return string
	 */
	private static function line_html( string $key, EventDetailLine $line ): string {

		$parts = [];

		foreach ( $line->parts() as $part ) {
			$parts[] = self::part( $key, $part );
		}

		return implode( $key === 'tickets' ? ' - ' : ', ', array_filter( $parts, static fn( $part ) => $part !== '' ) );
	}

	/**
	 * One detail part as escaped HTML; only the tickets line's url is a link.
	 *
	 * @since 3.20.0
	 *
	 * @param string $key  Line key.
	 * @param array  $part Part with `text` and, optionally, `url`.
	 *
	 * @return string
	 */
	private static function part( string $key, array $part ): string {

		$text = esc_html( (string) ( $part['text'] ?? '' ) );

		if ( $key !== 'tickets' || empty( $part['url'] ) ) {
			return $text;
		}

		return '<a class="sc:text-[var(--sc-text-link,#2271b1)] sc:no-underline" target="_blank" href="' . esc_url( $part['url'] ) . '">' . $text . '</a>';
	}

	/**
	 * An event's term names in one taxonomy, comma separated, from the primed term cache.
	 *
	 * @since 3.20.0
	 *
	 * @param object $event    Event object.
	 * @param string $taxonomy Taxonomy name.
	 *
	 * @return string
	 */
	private static function terms( $event, string $taxonomy ): string {

		$terms = empty( $event->object_id ) ? false : get_the_terms( (int) $event->object_id, $taxonomy );

		if ( ! is_array( $terms ) ) {
			return '';
		}

		$names = wp_list_pluck( $terms, 'name' );

		return esc_html( implode( ', ', $names ) );
	}

	/**
	 * Values a third party added to the popup filter arrays, in today's label and value markup.
	 *
	 * @since 3.20.0
	 *
	 * @param array $filtered Filtered `dates`, `details`, `tickets` and `meta` values.
	 *
	 * @return string
	 */
	private static function extra( array $filtered ): string {

		$html = '';

		foreach ( [ 'dates', 'details', 'meta' ] as $source ) {
			foreach ( array_diff_key( $filtered[ $source ], array_flip( self::CORE_KEYS ) ) as $value ) {
				$html .= $value;
			}
		}

		return $html;
	}
}
