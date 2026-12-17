<?php

namespace Sugar_Calendar\AddOn\Ticketing\Admin\Pages;

use Sugar_Calendar\AddOn\Ticketing\Settings;

/**
 * The payment processor behind an order: its name and where its payment can be viewed.
 *
 * Moved out of OrderEdit, which renders it.
 *
 * @since 3.20.0
 */
class OrderProcessor {

	/**
	 * The Sugar Calendar order.
	 *
	 * @since 3.20.0
	 *
	 * @var object
	 */
	private $order;

	/**
	 * Constructor.
	 *
	 * @since 3.20.0
	 *
	 * @param object $order The Sugar Calendar order.
	 */
	public function __construct( $order ) {

		$this->order = $order;
	}

	/**
	 * Where this order's payment can be viewed, or '' when there is nowhere.
	 *
	 * Empty is a real answer: a gateway this build does not know how to link to
	 * gets plain text rather than an anchor aimed at the wrong processor.
	 *
	 * Moved from OrderEdit, where it was added in 3.13.0 and always linked to Stripe.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	public function payment_url() {

		if ( $this->gateway_slug() !== 'stripe' ) {
			/**
			 * Where a non-Stripe gateway's payment for this order can be viewed.
			 *
			 * The URL seam for a third-party gateway, like sc_et_gateway_labels for its name.
			 * Empty shows the processor as plain text, with no link.
			 *
			 * @since 3.20.0
			 *
			 * @param string $url   Payment URL. Default empty.
			 * @param string $slug  The order's gateway slug.
			 * @param object $order The Sugar Calendar order.
			 */
			return (string) apply_filters( 'sc_et_gateway_payment_url', '', $this->gateway_slug(), $this->order ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName -- Matches the ticketing gateway family, sc_et_gateways.
		}

		// A free order has no Stripe payment to open.
		if ( empty( $this->order->transaction_id ) ) {
			return '';
		}

		$payments_url = Settings\get_setting( 'sandbox' )
			? 'https://dashboard.stripe.com/test/payments/'
			: 'https://dashboard.stripe.com/payments/';

		return $payments_url . $this->order->transaction_id;
	}

	/**
	 * This order's gateway slug.
	 *
	 * Falls back to Stripe: the column defaults to 'stripe' and every order
	 * written before gateways were stamped carries it implicitly.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	public function gateway_slug() {

		$slug = strtolower( trim( (string) ( $this->order->gateway ?? '' ) ) );

		return $slug === '' ? 'stripe' : $slug;
	}

	/**
	 * The processor's display name.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	public function gateway_label() {

		$slug = $this->gateway_slug();

		$labels = [
			'stripe' => __( 'Stripe', 'sugar-calendar-lite' ),
		];

		/**
		 * Display name for a payment processor on the order screen.
		 *
		 * The seam a third-party gateway names itself through — the gateway
		 * interface carries no label of its own.
		 *
		 * @since 3.20.0
		 *
		 * @param array  $labels Slug => display name.
		 * @param string $slug   The slug being resolved.
		 */
		$labels = apply_filters( 'sc_et_gateway_labels', $labels, $slug ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName -- Matches the ticketing gateway family, sc_et_gateways.

		return $labels[ $slug ] ?? ucwords( str_replace( [ '-', '_' ], ' ', $slug ) );
	}
}
