<?php

namespace Sugar_Calendar\AddOn\Ticketing\Frontend;

/**
 * The ticket modal's gateway seams: the payment section, submit label and gateway slug.
 *
 * Each default is the Stripe markup, so a modal no gateway filters renders as before.
 *
 * @since 3.20.0
 */
class ModalSeams {

	/**
	 * The payment section markup, or an empty string when a gateway removes it.
	 *
	 * @since 3.20.0
	 *
	 * @param object $event The event being purchased.
	 *
	 * @return string
	 */
	public static function payment_section( $event ) {

		/**
		 * Filters the modal's payment section.
		 *
		 * An empty string removes the payment fieldset entirely.
		 *
		 * @since 3.20.0
		 *
		 * @param string $html  Default payment section markup.
		 * @param object $event The event being purchased.
		 */
		$html = apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sc_et_modal_payment_section',
			'<div id="sc-event-ticketing-card-element" class="sc-et-form-control"></div>',
			$event
		);

		// A filter may return a non-string.
		return trim( (string) $html );
	}

	/**
	 * The submit button label.
	 *
	 * @since 3.20.0
	 *
	 * @param object $event The event being purchased.
	 *
	 * @return string
	 */
	public static function submit_label( $event ) {

		/**
		 * Filters the modal's submit button label.
		 *
		 * @since 3.20.0
		 *
		 * @param string $label Default submit button label.
		 * @param object $event The event being purchased.
		 */
		return (string) apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sc_et_modal_submit_label',
			__( 'Purchase', 'sugar-calendar-lite' ),
			$event
		);
	}

	/**
	 * The gateway slug the modal submits.
	 *
	 * @since 3.20.0
	 *
	 * @param object $event The event being purchased.
	 *
	 * @return string
	 */
	public static function gateway( $event ) {

		/**
		 * Filters the modal's gateway slug, the value Checkout::validate_gateway() dispatches on.
		 *
		 * @since 3.20.0
		 *
		 * @param string $gateway Default gateway slug.
		 * @param object $event   The event being purchased.
		 */
		return (string) apply_filters( // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
			'sc_et_modal_gateway',
			'stripe',
			$event
		);
	}
}
