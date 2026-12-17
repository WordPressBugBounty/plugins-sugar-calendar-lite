<?php

namespace Sugar_Calendar\Features\Location;

use Sugar_Calendar\Common\Features\FeatureAbstract;
use Sugar_Calendar\EventDetails\EventDetailRegistry;

/**
 * Location: the place typed into an event, shown as its `place` detail line.
 *
 * @since 3.20.0
 */
class Feature extends FeatureAbstract {

	/**
	 * Feature name.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	public $name = 'sugar-calendar-location';

	/**
	 * Setup.
	 *
	 * @since 3.20.0
	 */
	protected function setup() {}

	/**
	 * Hooks.
	 *
	 * @since 3.20.0
	 */
	protected function hooks() {

		add_action( 'sugar_calendar_event_details_register', [ $this, 'register_event_details' ] ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
	}

	/**
	 * Register the `place` detail line.
	 *
	 * @since 3.20.0
	 *
	 * @param EventDetailRegistry $registry The registry being built.
	 */
	public function register_event_details( EventDetailRegistry $registry ) {

		$registry->register( new LocationDetail() );
	}

	/**
	 * Requirements.
	 *
	 * @since 3.20.0
	 *
	 * @return array
	 */
	public function get_requirements() {

		return [
			'php' => [
				'minimum' => '7.4',
				'name'    => 'PHP',
				'current' => false,
			],
			'wp'  => [
				'minimum' => '6.2',
				'name'    => 'WordPress',
				'current' => false,
			],
		];
	}
}
