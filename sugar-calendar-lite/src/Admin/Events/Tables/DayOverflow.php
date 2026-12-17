<?php

namespace Sugar_Calendar\Admin\Events\Tables;

use DateTimeZone;

/**
 * The events each day's limit hid, listed in the "+N More" popup.
 *
 * @since 3.20.0
 */
class DayOverflow {

	/**
	 * Whether this view lists hidden events in a popup (Month and Week; Day links to itself instead).
	 *
	 * @since 3.20.0
	 *
	 * @var bool
	 */
	private $enabled;

	/**
	 * Hidden event links, keyed by day bucket (`Y-m-d|normal` or `Y-m-d|all_day`).
	 *
	 * @since 3.20.0
	 *
	 * @var array
	 */
	private $links = [];

	/**
	 * Constructor.
	 *
	 * @since 3.20.0
	 *
	 * @param bool $enabled Whether this view lists hidden events in a popup.
	 */
	public function __construct( bool $enabled ) {

		$this->enabled = $enabled;
	}

	/**
	 * Add a day's hidden events.
	 *
	 * @since 3.20.0
	 *
	 * @param string   $bucket The day bucket.
	 * @param array    $events The hidden events.
	 * @param callable $link   Builds an event's link markup.
	 */
	public function add( string $bucket, array $events, callable $link ) {

		if ( ! $this->enabled ) {
			return;
		}

		foreach ( $events as $event ) {
			$this->links[ $bucket ][] = $link( $event );
		}
	}

	/**
	 * Get the attribute that points a "+N More" link at its popup, or an empty string.
	 *
	 * @since 3.20.0
	 *
	 * @param DayOverflow|null $overflow The view's hidden events, if any.
	 * @param string           $bucket   The day bucket.
	 *
	 * @return string
	 */
	public static function get_attribute( $overflow, string $bucket ): string {

		if ( ! $overflow instanceof self || empty( $overflow->links[ $bucket ] ) ) {
			return '';
		}

		return ' data-more="' . esc_attr( self::get_id( $bucket ) ) . '"';
	}

	/**
	 * Print one popup template per day that hid events.
	 *
	 * @since 3.20.0
	 */
	public function output() {

		foreach ( $this->links as $bucket => $links ) {
			$day        = substr( $bucket, 0, 10 );
			$title_date = wp_date( 'l, j', strtotime( $day . ' 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) );
			?>
			<template id="<?php echo esc_attr( self::get_id( $bucket ) ); ?>">
				<div class="sce-more-popup">
					<div class="sce-more-popup__header">
						<span class="sce-more-popup__title"><?php echo esc_html( $title_date ); ?></span>
						<button type="button" class="sce-more-popup__close">
							<i class="sc:icon-[fa6-solid--xmark]" aria-hidden="true"></i>
							<span class="screen-reader-text"><?php esc_html_e( 'Close', 'sugar-calendar-lite' ); ?></span>
						</button>
					</div>
					<div class="sce-more-popup__events">
						<?php echo implode( '', $links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Event links, escaped by Base::get_event_link(). ?>
					</div>
				</div>
			</template>
			<?php
		}
	}

	/**
	 * Get the popup template id for a day bucket.
	 *
	 * @since 3.20.0
	 *
	 * @param string $bucket The day bucket.
	 *
	 * @return string
	 */
	private static function get_id( string $bucket ): string {

		return 'sugar-calendar-more-' . str_replace( '|', '-', $bucket );
	}
}
