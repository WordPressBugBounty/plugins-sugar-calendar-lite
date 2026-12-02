<?php

namespace Sugar_Calendar\Admin\Tools\Migrate\Sources\Tec;

/**
 * The SQL pieces `TecReader` builds its ticket, order and RSVP queries from.
 *
 * @since 3.19.0
 */
class TecTicketSql {

	/**
	 * Join a TEC attendee post to its ticket's `_type`, which is `tc-rsvp` for an RSVP.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	public static function get_ticket_type_join() {

		global $wpdb;

		return " LEFT JOIN {$wpdb->postmeta} AS sc_attendee_ticket ON sc_attendee_ticket.post_id = {$wpdb->posts}.ID AND sc_attendee_ticket.meta_key = '_tec_tickets_commerce_ticket'"
			. " LEFT JOIN {$wpdb->postmeta} AS sc_ticket_type ON sc_ticket_type.post_id = sc_attendee_ticket.meta_value AND sc_ticket_type.meta_key = '_type'";
	}

	/**
	 * Keep RSVP responses only, or leave them out; a ticket without `_type` is a regular ticket, as Event Tickets reads it.
	 *
	 * @since 3.19.0
	 *
	 * @param bool $rsvp True for RSVP responses only, false to leave them out.
	 *
	 * @return string
	 */
	public static function get_rsvp_condition( $rsvp ) {

		return $rsvp
			? " AND sc_ticket_type.meta_value = 'tc-rsvp'"
			: " AND ( sc_ticket_type.meta_value IS NULL OR sc_ticket_type.meta_value <> 'tc-rsvp' )";
	}

	/**
	 * Leave out TEC orders that hold only RSVPs: nothing was paid, and their responses migrate as RSVPs.
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	public static function get_paid_order_condition() {

		global $wpdb;

		$in_order = "SELECT 1 FROM {$wpdb->postmeta} AS sc_in_order";
		$is_order = "sc_in_order.post_id = {$wpdb->posts}.ID AND sc_in_order.meta_key = '_tec_tc_order_tickets_in_order'";

		return " AND ( NOT EXISTS ( {$in_order} WHERE {$is_order} )"
			. " OR EXISTS ( {$in_order} LEFT JOIN {$wpdb->postmeta} AS sc_order_type ON sc_order_type.post_id = sc_in_order.meta_value AND sc_order_type.meta_key = '_type'"
			. " WHERE {$is_order} AND ( sc_order_type.meta_value IS NULL OR sc_order_type.meta_value <> 'tc-rsvp' ) ) )";
	}
}
