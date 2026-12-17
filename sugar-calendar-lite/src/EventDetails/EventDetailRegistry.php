<?php

namespace Sugar_Calendar\EventDetails;

/**
 * Every feature's event detail, registered once and read by every batch.
 *
 * Same shape as `EmailRegistry`: built on read, features answer `sugar_calendar_event_details_register`.
 *
 * @since 3.20.0
 */
class EventDetailRegistry {

	/**
	 * Registered details, keyed by line key.
	 *
	 * @since 3.20.0
	 *
	 * @var EventDetailInterface[]
	 */
	private $details = [];

	/**
	 * Registry being built, set while the register action runs.
	 *
	 * @since 3.20.0
	 *
	 * @var EventDetailRegistry|null
	 */
	private static $building = null;

	/**
	 * Only build() creates an instance.
	 *
	 * @since 3.20.0
	 */
	private function __construct() {}

	/**
	 * Register a detail. A second detail with the same line key replaces the first.
	 *
	 * @since 3.20.0
	 *
	 * @param EventDetailInterface $detail Detail to register.
	 */
	public function register( EventDetailInterface $detail ) {

		$this->details[ $detail->key() ] = $detail;
	}

	/**
	 * Swap the registered detail of a class for another, on the same line key.
	 *
	 * For an override that extends the detail it replaces (Pro Venues over Lite Location).
	 *
	 * @since 3.20.0
	 *
	 * @param string               $detail_class Class of the detail to replace.
	 * @param EventDetailInterface $detail       The replacement.
	 *
	 * @return bool Whether a detail of that class was found and replaced.
	 */
	public function replace( string $detail_class, EventDetailInterface $detail ): bool {

		foreach ( $this->details as $key => $registered ) {
			if ( $registered instanceof $detail_class ) {
				$this->details[ $key ] = $detail;

				return true;
			}
		}

		return false;
	}

	/**
	 * Every registered detail, keyed by line key, in registration order.
	 *
	 * @since 3.20.0
	 *
	 * @return EventDetailInterface[]
	 */
	public static function all(): array {

		return self::build()->details;
	}

	/**
	 * Build the registry and let features register their details.
	 *
	 * @since 3.20.0
	 *
	 * @return EventDetailRegistry
	 */
	private static function build(): self {

		if ( self::$building !== null ) {
			_doing_it_wrong( __METHOD__, 'A sugar_calendar_event_details_register callback read the registry while it was being built.', '3.20.0' );

			return self::$building;
		}

		$registry       = new self();
		self::$building = $registry;

		try {
			/**
			 * Register event details.
			 *
			 * @since 3.20.0
			 *
			 * @param EventDetailRegistry $registry The registry being built.
			 */
			do_action( 'sugar_calendar_event_details_register', $registry ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
		} finally {
			self::$building = null;
		}

		return $registry;
	}
}
