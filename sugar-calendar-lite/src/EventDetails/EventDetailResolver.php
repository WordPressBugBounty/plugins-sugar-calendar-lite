<?php

namespace Sugar_Calendar\EventDetails;

/**
 * The detail lines of events for one screen, from a batch's data.
 *
 * @since 3.20.0
 */
class EventDetailResolver {

	/**
	 * Batch holding the data.
	 *
	 * @since 3.20.0
	 *
	 * @var EventDetailBatch
	 */
	private $batch;

	/**
	 * An `EventDetailScreen` constant.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	private $screen;

	/**
	 * Constructor.
	 *
	 * @since 3.20.0
	 *
	 * @param EventDetailBatch $batch  Batch holding the data.
	 * @param string           $screen An `EventDetailScreen` constant.
	 */
	public function __construct( EventDetailBatch $batch, string $screen ) {

		$this->batch  = $batch;
		$this->screen = sanitize_key( $screen );
	}

	/**
	 * One event's lines, keyed by line key and sorted by priority.
	 *
	 * @since 3.20.0
	 *
	 * @param object $event An event the batch was made with.
	 *
	 * @return EventDetailLine[]
	 */
	public function lines( $event ): array {

		$lines = [];

		foreach ( $this->batch->details() as $key => $detail ) {
			$data = $this->batch->data( $key, $event );
			$line = $data === null ? null : $detail->resolve( $data, $this->screen );

			if ( $line instanceof EventDetailLine ) {
				$lines[ $key ] = $line;
			}
		}

		return $this->only_lines( $this->sort( $lines, $event ) );
	}

	/**
	 * Sort lines by priority (ties keep registration order) and let a filter reorder them.
	 *
	 * @since 3.20.0
	 *
	 * @param EventDetailLine[] $lines Lines keyed by line key.
	 * @param object            $event Event.
	 *
	 * @return EventDetailLine[]
	 */
	private function sort( array $lines, $event ): array {

		$order = array_keys( $lines );

		usort(
			$order,
			static function ( $a, $b ) use ( $lines, $order ) {

				return [ $lines[ $a ]->priority(), array_search( $a, $order, true ) ] <=> [ $lines[ $b ]->priority(), array_search( $b, $order, true ) ];
			}
		);

		$sorted = [];

		foreach ( $order as $key ) {
			$sorted[ $key ] = $lines[ $key ];
		}

		/**
		 * Filters one event's detail lines, in display order.
		 *
		 * @since 3.20.0
		 *
		 * @param EventDetailLine[] $sorted Lines keyed by line key.
		 * @param object            $event  Event.
		 * @param string            $screen An `EventDetailScreen` constant.
		 */
		return (array) apply_filters( 'sugar_calendar_event_detail_lines', $sorted, $event, $this->screen ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
	}

	/**
	 * Drop anything a filter callback returned that is not a line, since the screens call each line's methods.
	 *
	 * @since 3.20.0
	 *
	 * @param array $lines Lines after the filter.
	 *
	 * @return EventDetailLine[]
	 */
	private function only_lines( array $lines ): array {

		return array_filter(
			$lines,
			static function ( $line ) {

				return $line instanceof EventDetailLine;
			}
		);
	}
}
