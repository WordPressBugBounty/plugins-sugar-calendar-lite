<?php

namespace Sugar_Calendar\Admin\Addons;

use Sugar_Calendar\Admin\RemoteFeedCache;

/**
 * Addons cache handler.
 *
 * @since 3.7.0
 */
class Cache extends RemoteFeedCache {

	/**
	 * Remote source URL.
	 *
	 * @since 3.7.0
	 *
	 * @var string
	 */
	const REMOTE_SOURCE = 'https://events.sugarcalendarapi.com/feeds/v1/addons/';

	/**
	 * Get data from cache or from API call.
	 *
	 * @since 3.7.0
	 *
	 * @return array
	 */
	public function get() {

		if ( $this->is_expired() ) {
			$this->update();
		}

		$cache = get_option( $this->get_option_name() );

		if ( empty( $cache ) ) {
			$this->update();

			$cache = get_option( $this->get_option_name() );
		}

		return (array) json_decode( $cache, true );
	}

	/**
	 * Determine if the cache is expired.
	 *
	 * @since 3.7.0
	 *
	 * @return bool
	 */
	private function is_expired(): bool {

		return $this->get_timestamp() + $this->get_ttl() < time();
	}

	/**
	 * Get cache time-to-live.
	 *
	 * @since 3.7.0
	 *
	 * @return int
	 */
	public function get_ttl(): int {

		/**
		 * Filter addons cache time-to-live.
		 *
		 * @since 3.7.0
		 *
		 * @param int $ttl Time-to-live, in seconds.
		 */
		return (int) apply_filters( 'sugar_calendar_admin_addons_cache_ttl', WEEK_IN_SECONDS );
	}

	/**
	 * Update cache.
	 *
	 * @since 3.7.0
	 * @since 3.20.0 Returns null when the request lock skipped the fetch, and false when the request failed.
	 * @since 3.20.0 The `$force` parameter is deprecated.
	 *
	 * @param bool $force Deprecated. Call invalidate(), then update().
	 *
	 * @return bool|null True when the list was stored, false when the request failed, null when the lock skipped it.
	 */
	public function update( bool $force = false ): ?bool {

		if ( $force ) {
			_deprecated_argument( esc_html( __METHOD__ ), '3.20.0', esc_html__( 'Call invalidate(), then update().', 'sugar-calendar-lite' ) );

			$this->invalidate();
		}

		$result = parent::update();

		// With nothing stored, get() asks again on every read, and Plugin::get_addons() reads on init of every request.
		// The empty list makes a failed first fetch wait for the TTL instead.
		if ( $result === false && empty( get_option( $this->get_option_name() ) ) ) {
			update_option( $this->get_option_name(), wp_json_encode( [] ), $this->get_autoload() );
		}

		return $result;
	}

	/**
	 * Option name.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	protected function get_option_name(): string {

		return 'sugar_calendar_addons_cache';
	}

	/**
	 * Timestamp transient name.
	 *
	 * @since 3.20.0
	 *
	 * @return string
	 */
	protected function get_timestamp_transient(): string {

		return 'sugar_calendar_addons_cache_timestamp';
	}

	/**
	 * Get remote source URL.
	 *
	 * @since 3.7.0
	 *
	 * @return string
	 */
	protected function get_remote_source(): string {

		return defined( 'SUGAR_CALENDAR_ADDONS_REMOTE_SOURCE' ) ? (string) constant( 'SUGAR_CALENDAR_ADDONS_REMOTE_SOURCE' ) : self::REMOTE_SOURCE;
	}

	/**
	 * Leave autoloading to WordPress, as the option has been stored since 3.7.0.
	 *
	 * @since 3.20.0
	 *
	 * @return bool|null
	 */
	protected function get_autoload(): ?bool {

		return null;
	}

	/**
	 * Fetch with the plain request, as since 3.7.0.
	 *
	 * The check resolves the host in PHP before a proxy is asked, so it refuses
	 * this feed on a server that reaches it only through a proxy.
	 *
	 * @since 3.20.0
	 *
	 * @return bool
	 */
	protected function rejects_unsafe_urls(): bool {

		return false;
	}

	/**
	 * Prepare addons data.
	 *
	 * @since 3.7.0
	 * @since 3.20.0 Renamed from prepare_addons().
	 *
	 * @param array $feed Addons data.
	 *
	 * @return array
	 */
	protected function prepare( array $feed ): array {

		// Exclude core plugin.
		$addons = array_filter( $feed, fn( $addon ) => $addon['slug'] !== 'sugar-calendar' );

		$addons_cache = [];

		foreach ( $addons as $addon ) {
			// Addon icon.
			$addon['icon'] = str_replace( 'sc-', '', $addon['slug'] ) . '.png';

			// Use slug as a key for further usage.
			$addons_cache[ $addon['slug'] ] = $addon;
		}

		return $addons_cache;
	}
}
