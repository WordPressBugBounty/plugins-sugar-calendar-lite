<?php

namespace Sugar_Calendar\Admin;

use Sugar_Calendar\Helpers\Helpers;

/**
 * Stores a remote JSON feed in an option, fetched behind a request lock.
 *
 * A subclass names its option, timestamp transient and source, and prepares the
 * decoded feed for storage. Reading the store stays with the subclass: the
 * What's New cache never fetches on a read, the Add-ons cache does.
 *
 * @since 3.20.0
 */
abstract class RemoteFeedCache {

	/**
	 * Minutes between fetch attempts.
	 *
	 * @since 3.20.0
	 *
	 * @var int
	 */
	private const REQUEST_LOCK_MINUTES = 15;

	/**
	 * Option holding the prepared feed as JSON.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	abstract protected function get_option_name(): string;

	/**
	 * Transient holding the time of the last fetch attempt.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	abstract protected function get_timestamp_transient(): string;

	/**
	 * Feed URL to request.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	abstract protected function get_remote_source(): string;

	/**
	 * Turn the decoded feed into what the option stores.
	 *
	 * @since 3.20.0
	 *
	 * @param array $feed Decoded feed.
	 *
	 * @return array
	 */
	abstract protected function prepare( array $feed ): array;

	/**
	 * Fetch the feed and store it.
	 *
	 * @since 3.20.0
	 *
	 * @return bool|null True when the feed was stored, false when the request failed, null when the lock skipped it.
	 */
	public function update(): ?bool {

		if ( time() < $this->get_timestamp() + self::REQUEST_LOCK_MINUTES * MINUTE_IN_SECONDS ) {
			return null;
		}

		// Set before the request, so a failure waits out the lock instead of retrying at once.
		set_transient( $this->get_timestamp_transient(), time(), $this->get_ttl() );

		$feed = $this->fetch();

		// A failed request keeps the last good feed; a 200 with an empty list still clears it.
		if ( $feed === null ) {
			return false;
		}

		update_option( $this->get_option_name(), wp_json_encode( $this->prepare( $feed ) ), $this->get_autoload() );

		return true;
	}

	/**
	 * Clear the request lock so the next update() fetches.
	 *
	 * @since 3.20.0
	 */
	public function invalidate() {

		delete_transient( $this->get_timestamp_transient() );
	}

	/**
	 * Interval between background refreshes. The time of the last attempt is kept this long.
	 *
	 * @since 3.20.0
	 *
	 * @return int Seconds.
	 */
	public function get_ttl(): int {

		return WEEK_IN_SECONDS;
	}

	/**
	 * Time of the last fetch attempt.
	 *
	 * @since 3.20.0
	 *
	 * @return int
	 */
	protected function get_timestamp(): int {

		return (int) get_transient( $this->get_timestamp_transient() );
	}

	/**
	 * Autoload flag passed to update_option(); null leaves the choice to WordPress.
	 *
	 * @since 3.20.0
	 *
	 * @return bool|null
	 */
	protected function get_autoload(): ?bool {

		return false;
	}

	/**
	 * Whether the request goes through core's unsafe-URL check, as wp_safe_remote_get() does.
	 *
	 * @since 3.20.0
	 *
	 * @return bool
	 */
	protected function rejects_unsafe_urls(): bool {

		return true;
	}

	/**
	 * Request the remote feed.
	 *
	 * @since 3.20.0
	 *
	 * @return array|null Decoded feed, or null when the request failed or the body did not decode.
	 */
	private function fetch(): ?array {

		$source = $this->get_remote_source();
		$args   = [
			'timeout'             => 10,
			'user-agent'          => Helpers::get_default_user_agent(),
			// Stops reading an oversized body; the truncated JSON then fails to decode.
			'limit_response_size' => MB_IN_BYTES,
		];

		// Safe unless the subclass opts out: neither the feed nor a redirect may reach a private address, a wp-config override included.
		$response = $this->rejects_unsafe_urls() ? wp_safe_remote_get( $source, $args ) : wp_remote_get( $source, $args );

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( is_wp_error( $response ) || $code < 200 || $code > 299 ) {
			return null;
		}

		$data = json_decode( trim( wp_remote_retrieve_body( $response ) ), true );

		return is_array( $data ) ? $data : null;
	}
}
