<?php

namespace Sugar_Calendar\EventDetails;

/**
 * One event as a place shows it: the event, the series it belongs to, and which date it is.
 *
 * @since 3.20.0
 */
final class EventDetailItem {

	/**
	 * Event object as the place shows it.
	 *
	 * @since 3.20.0
	 *
	 * @var object
	 */
	private $event;

	/**
	 * Id of the series event (the event itself when it does not repeat).
	 *
	 * @since 3.20.0
	 *
	 * @var int
	 */
	private $series_id;

	/**
	 * Id of the repeat date, 0 for a plain event.
	 *
	 * @since 3.20.0
	 *
	 * @var int
	 */
	private $date_id;

	/**
	 * Constructor.
	 *
	 * @since 3.20.0
	 *
	 * @param object $event     Event object.
	 * @param int    $series_id Series event id.
	 * @param int    $date_id   Repeat date id, 0 for a plain event.
	 */
	public function __construct( $event, int $series_id, int $date_id ) {

		$this->event     = $event;
		$this->series_id = $series_id;
		$this->date_id   = $date_id;
	}

	/**
	 * Event object as the place shows it.
	 *
	 * @since 3.20.0
	 *
	 * @return object
	 */
	public function event() {

		return $this->event;
	}

	/**
	 * Series event id: use it for anything the whole series shares (venue, speakers, location).
	 *
	 * @since 3.20.0
	 *
	 * @return int
	 */
	public function series_id(): int {

		return $this->series_id;
	}

	/**
	 * Repeat date id: use it for anything counted per date (tickets sold, RSVP going).
	 *
	 * @since 3.20.0
	 *
	 * @return int
	 */
	public function date_id(): int {

		return $this->date_id;
	}
}
