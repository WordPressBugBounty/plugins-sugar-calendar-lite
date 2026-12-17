<?php

namespace Sugar_Calendar\Admin\WhatsNew;

use Sugar_Calendar\Admin\RemoteFeedCache;

/**
 * Caches the remote What's New feed in an option.
 *
 * Stores the feed as fetched. License and version filtering happen in Blocks
 * at render time, so a license change needs no refetch. Reads never request:
 * WhatsNewCacheUpdateTask refreshes the store in the background.
 *
 * @since 3.20.0
 */
class Cache extends RemoteFeedCache {

	/**
	 * Get the stored feed.
	 *
	 * @since 3.20.0
	 *
	 * @return array
	 */
	public function get(): array {

		$feed = json_decode( (string) get_option( $this->get_option_name(), '' ), true );

		return is_array( $feed ) ? $feed : [];
	}

	/**
	 * Interval between background refreshes: a feed change with no plugin update reaches a site within a day.
	 *
	 * @since 3.20.0
	 *
	 * @return int Seconds.
	 */
	public function get_ttl(): int {

		return DAY_IN_SECONDS;
	}

	/**
	 * Option holding the feed as JSON.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	protected function get_option_name(): string {

		return 'sugar_calendar_whats_new_feed';
	}

	/**
	 * Transient holding the time of the last fetch attempt.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	protected function get_timestamp_transient(): string {

		return 'sugar_calendar_whats_new_feed_timestamp';
	}

	/**
	 * Remote feed URL, overridable for local development.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	protected function get_remote_source(): string {

		return defined( 'SUGAR_CALENDAR_WHATS_NEW_REMOTE_SOURCE' )
			? (string) constant( 'SUGAR_CALENDAR_WHATS_NEW_REMOTE_SOURCE' )
			: 'https://events.sugarcalendarapi.com/feeds/v1/whats-new';
	}

	/**
	 * Store only the blocks validate() keeps.
	 *
	 * @since 3.20.0
	 *
	 * @param array $feed Decoded feed.
	 *
	 * @return array
	 */
	protected function prepare( array $feed ): array {

		return $this->validate( $feed );
	}

	/**
	 * Drop blocks missing a field the modal needs, or whose image is not an https URL.
	 *
	 * @since 3.20.0
	 *
	 * @param array $feed Decoded feed.
	 *
	 * @return array
	 */
	private function validate( array $feed ): array {

		return array_values( array_filter( $feed, [ $this, 'is_valid_block' ] ) );
	}

	/**
	 * Whether a feed item has every field the modal needs and an https image URL.
	 *
	 * @since 3.20.0
	 *
	 * @param mixed $block Feed item.
	 *
	 * @return bool
	 */
	private function is_valid_block( $block ): bool {

		if ( ! is_array( $block ) ) {
			return false;
		}

		return $this->has_required_strings( $block )
			// A relative image URL would make every admin's browser request their own wp-admin on open.
			&& wp_parse_url( $block['img']['url'], PHP_URL_SCHEME ) === 'https'
			&& is_string( $block['content'] ?? '' )
			&& is_array( $block['type'] ?? null );
	}

	/**
	 * Whether the title, version and image URL are all non-empty strings.
	 *
	 * @since 3.20.0
	 *
	 * @param array $block Feed item.
	 *
	 * @return bool
	 */
	private function has_required_strings( array $block ): bool {

		return $this->is_filled_string( $block['title'] ?? null )
			&& $this->is_filled_string( $block['version'] ?? null )
			&& $this->is_filled_string( $block['img']['url'] ?? null );
	}

	/**
	 * Whether a value is a non-empty string.
	 *
	 * @since 3.20.0
	 *
	 * @param mixed $value Value to check.
	 *
	 * @return bool
	 */
	private function is_filled_string( $value ): bool {

		return is_string( $value ) && $value !== '';
	}
}
