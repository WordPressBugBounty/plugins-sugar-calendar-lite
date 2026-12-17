<?php

namespace Sugar_Calendar\AddOn\Ticketing\Frontend;

use DateTime;
use Sugar_Calendar\AddOn\Ticketing\Common\Functions;
use Sugar_Calendar\EventDetails\EventDetailInterface;
use Sugar_Calendar\EventDetails\EventDetailItem;
use Sugar_Calendar\EventDetails\EventDetailLine;
use Sugar_Calendar\EventDetails\EventDetailScreen;

/**
 * The `tickets` detail: the ticket price of events that sell tickets.
 *
 * @since 3.20.0
 */
class TicketDetail implements EventDetailInterface {

	/**
	 * The detail key.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	public function key(): string {

		return 'tickets';
	}

	/**
	 * The ticket data of each shown date whose event sells tickets, read from the series meta.
	 *
	 * @since 3.20.0
	 *
	 * @param EventDetailItem[] $items Shown dates.
	 *
	 * @return array[] `[ 'price' => string, 'multiple' => bool, 'show_capacity' => bool, 'sold' => int, 'capacity' => int|null, 'series_id' => int, 'started' => bool ]` plus `min_price` (float) for several-type events, keyed like `$items`; events without tickets have no entry.
	 */
	public function query( array $items ): array {

		$data = $this->base_data( $items );

		/**
		 * Filters the ticket data of the shown dates, keyed like `$items`.
		 *
		 * @since 3.20.0
		 *
		 * @param array[]           $data  Ticket data per event key; add or change keys such as `multiple`, `sold` and `capacity`.
		 * @param EventDetailItem[] $items Shown dates.
		 */
		$data = (array) apply_filters( 'sugar_calendar_event_detail_tickets_data', $data, $items ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName

		return $this->add_started( $this->add_show_capacity( $data, $items ), $items );
	}

	/**
	 * The ticket data of each shown date, with the sold counts of one grouped query.
	 *
	 * @since 3.20.0
	 *
	 * @param EventDetailItem[] $items Shown dates.
	 *
	 * @return array[]
	 */
	private function base_data( array $items ): array {

		$data = [];

		foreach ( $items as $key => $item ) {
			$row = $this->series_data( $item->series_id() );

			// The same switch that hides the ticket box hides this line.
			if ( $row !== null && Functions\should_display_tickets( $item->event() ) ) {
				$data[ $key ] = $row;
			}
		}

		$sold = $this->sold_counts( array_column( $data, 'series_id' ) );

		foreach ( $data as $key => $row ) {
			$data[ $key ]['sold'] = $sold[ $row['series_id'] ] ?? 0;
		}

		return $data;
	}

	/**
	 * Add `show_capacity`, the result of the `sc_et_show_limit_capacity` filter the ticket form applies.
	 *
	 * @since 3.20.0
	 *
	 * @param array[]           $data  Ticket data per event key.
	 * @param EventDetailItem[] $items Shown dates.
	 *
	 * @return array[]
	 */
	private function add_show_capacity( array $data, array $items ): array {

		foreach ( $data as $key => $row ) {
			if ( ! isset( $items[ $key ] ) ) {
				continue;
			}

			/** This filter is documented in includes/common/Features/EventTicketing/src/Renderer.php */
			$data[ $key ]['show_capacity'] = (bool) apply_filters( 'sc_et_show_limit_capacity', ( $row['capacity'] ?? null ) !== null, $items[ $key ]->event() ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		}

		return $data;
	}

	/**
	 * Add `started`, whether the shown date has started, the moment the ticket form stops selling.
	 *
	 * @since 3.20.0
	 *
	 * @param array[]           $data  Ticket data per event key.
	 * @param EventDetailItem[] $items Shown dates.
	 *
	 * @return array[]
	 */
	private function add_started( array $data, array $items ): array {

		$timezone = wp_timezone();
		$now      = new DateTime( 'now', $timezone );

		foreach ( $data as $key => $row ) {
			if ( isset( $items[ $key ] ) ) {
				$data[ $key ]['started'] = $now > new DateTime( $items[ $key ]->event()->start, $timezone );
			}
		}

		return $data;
	}

	/**
	 * The ticket data of one series, or null when it sells no tickets.
	 *
	 * @since 3.20.0
	 *
	 * @param int $series_id Series event id.
	 *
	 * @return array|null
	 */
	private function series_data( int $series_id ) {

		if ( ! get_event_meta( $series_id, 'tickets', true ) ) {
			return null;
		}

		$price = get_event_meta( $series_id, 'ticket_price', true );

		if ( Functions\is_ticket_price_stale( $price ) ) {
			return null;
		}

		$limited  = absint( get_event_meta( $series_id, 'ticket_limit_capacity', true ) ) === 1;
		$quantity = $limited ? absint( get_event_meta( $series_id, 'ticket_quantity', true ) ) : 0;

		return [
			'price'     => (string) $price,
			'multiple'  => false,
			'sold'      => 0,
			'capacity'  => $quantity > 0 ? $quantity : null,
			'series_id' => $series_id,
		];
	}

	/**
	 * Count the tickets sold of each series, as `count_tickets()` does, in one grouped query.
	 *
	 * @since 3.20.0
	 *
	 * @param int[] $series_ids Series event ids.
	 *
	 * @return int[] Sold count keyed by series id.
	 */
	private function sold_counts( array $series_ids ): array {

		global $wpdb;

		$series_ids = array_map( 'intval', $series_ids );
		$series_ids = array_values( array_unique( $series_ids ) );

		if ( empty( $series_ids ) ) {
			return [];
		}

		$markers      = array_fill( 0, count( $series_ids ), '%d' );
		$placeholders = implode( ',', $markers );

		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql  = $wpdb->prepare( "SELECT event_id, COUNT(*) AS sold FROM {$wpdb->prefix}sc_tickets WHERE event_id IN ({$placeholders}) GROUP BY event_id", $series_ids );
		$rows = $wpdb->get_results( $sql, OBJECT_K ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One grouped count per list render.

		$counts = [];

		foreach ( (array) $rows as $event_id => $row ) {
			$counts[ (int) $event_id ] = (int) $row->sold;
		}

		return $counts;
	}

	/**
	 * The price as one `tickets` line; on the card and popup screens the spots follow it.
	 *
	 * @since 3.20.0
	 *
	 * @param mixed  $data   Ticket data.
	 * @param string $screen An `EventDetailScreen` constant.
	 *
	 * @return EventDetailLine|null
	 */
	public function resolve( $data, string $screen ) {

		if ( ! is_array( $data ) || ! isset( $data['price'] ) ) {
			return null;
		}

		if ( $screen === EventDetailScreen::ADMIN ) {
			return $this->admin_line( $data );
		}

		$listed = in_array( $screen, [ EventDetailScreen::CARD, EventDetailScreen::POPUP ], true );

		if ( $listed && ! empty( $data['started'] ) ) {
			return new EventDetailLine( $this->key(), 'ticket', [ [ 'text' => __( 'Sorry the event has passed', 'sugar-calendar-lite' ) ] ], 60 );
		}

		if ( ! empty( $data['multiple'] ) && ! $listed ) {
			return new EventDetailLine( $this->key(), 'ticket', [], 60 );
		}

		$parts = [ [ 'text' => $this->price_text( $data ) ] ];
		$spots = $listed ? $this->spots_text( $data ) : '';

		if ( $spots !== '' ) {
			$parts[] = [ 'text' => $spots ];
		}

		return new EventDetailLine( $this->key(), 'ticket', $parts, 60 );
	}

	/**
	 * The admin line: sold (and capacity) with a link to the event's ticket list.
	 *
	 * @since 3.20.0
	 *
	 * @param array $data Ticket data.
	 *
	 * @return EventDetailLine
	 */
	private function admin_line( array $data ): EventDetailLine {

		$sold  = number_format_i18n( (int) ( $data['sold'] ?? 0 ) );
		$count = isset( $data['capacity'] ) ? $sold . ' / ' . number_format_i18n( (int) $data['capacity'] ) : $sold;

		return $this->admin_line_from(
			$data,
			[
				'count' => $count,
				'page'  => 'sc-event-ticketing',
				'label' => __( 'View Tickets', 'sugar-calendar-lite' ),
				'icon'  => 'ticket',
			]
		);
	}

	/**
	 * An admin line: a count with a link to the event's list in an admin page.
	 *
	 * @since 3.20.0
	 *
	 * @param array $data Detail data.
	 * @param array $line The `count`, `page` (admin page slug the link opens), `label` (link text) and `icon` of the line.
	 *
	 * @return EventDetailLine
	 */
	protected function admin_line_from( array $data, array $line ): EventDetailLine {

		$url = add_query_arg(
			[
				'page'     => $line['page'],
				'event_id' => (int) ( $data['series_id'] ?? 0 ),
			],
			get_admin_url( null, 'admin.php' )
		);

		return new EventDetailLine(
			$this->key(),
			$line['icon'],
			[
				[ 'text' => $line['count'] ],
				[
					'text' => $line['label'],
					'url'  => $url,
				],
			],
			35
		);
	}

	/**
	 * The price, or "From" the lowest price for an event with several ticket types.
	 *
	 * @since 3.20.0
	 *
	 * @param array $data Ticket data.
	 *
	 * @return string
	 */
	private function price_text( array $data ): string {

		$multiple = ! empty( $data['multiple'] ) && isset( $data['min_price'] );

		// The "From" price shows $0 as an amount, not "Free" (decided on #687).
		$price = $multiple ? Functions\currency_filter( $data['min_price'] ) : Functions\display_price( $data['price'] );
		$price = html_entity_decode( wp_strip_all_tags( $price ), ENT_QUOTES, 'UTF-8' );

		if ( ! $multiple ) {
			return $price;
		}

		/* translators: %s: the lowest ticket price, e.g. $12.00. */
		return sprintf( __( 'From %s', 'sugar-calendar-lite' ), $price );
	}

	/**
	 * The spots left, "Sold Out", or nothing for unlimited tickets or when the spots are hidden.
	 *
	 * @since 3.20.0
	 *
	 * @param array $data Ticket data.
	 *
	 * @return string
	 */
	private function spots_text( array $data ): string {

		if ( ! isset( $data['capacity'] ) ) {
			return '';
		}

		$left = max( (int) $data['capacity'] - (int) ( $data['sold'] ?? 0 ), 0 );

		if ( $left === 0 ) {
			return __( 'Sold Out', 'sugar-calendar-lite' );
		}

		if ( empty( $data['show_capacity'] ) ) {
			return '';
		}

		return sprintf(
			/* translators: %s: number of spots left. */
			_n( '%s spot available', '%s spots available', $left, 'sugar-calendar-lite' ),
			number_format_i18n( $left )
		);
	}
}
