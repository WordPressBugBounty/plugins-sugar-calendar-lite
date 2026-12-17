<?php

namespace Sugar_Calendar\PartnerPlugins;

use Plugin_Upgrader;

/**
 * Credits Sugar Calendar with a partner plugin that WordPress core installed from one of our links.
 *
 * Only a link carrying the marker is credited; the same install from core's own screens writes nothing.
 *
 * @since 3.20.0
 */
class CoreInstallSource {

	/**
	 * Value of core's `from` query argument that marks an install as started from Sugar Calendar.
	 *
	 * Core drops unknown arguments when it rebuilds the install URL for the FTP/SSH credentials step, but keeps `from`.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	const MARKER = 'sugar-calendar';

	/**
	 * Add the marker to a core install URL.
	 *
	 * @since 3.20.0
	 *
	 * @param string $url Core `update.php` install URL.
	 *
	 * @return string URL carrying the marker.
	 */
	public static function mark_url( $url ) {

		return add_query_arg( 'from', self::MARKER, $url );
	}

	/**
	 * Listen for core's install on a marked `update.php` request.
	 *
	 * @since 3.20.0
	 */
	public function hooks() {

		global $pagenow;

		// Core checks the capability and the install nonce before it installs; the marker only selects the request.
		$from = isset( $_GET['from'] ) ? sanitize_key( wp_unslash( $_GET['from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $pagenow !== 'update.php' || $from !== self::MARKER ) {
			return;
		}

		add_action( 'upgrader_process_complete', [ $this, 'record' ], 10, 2 );
	}

	/**
	 * Record the install source of the plugin core just installed.
	 *
	 * @since 3.20.0
	 *
	 * @param mixed $upgrader   Upgrader instance.
	 * @param array $hook_extra Install details: `type` and `action`.
	 */
	public function record( $upgrader, $hook_extra ) {

		$is_install = ( $hook_extra['type'] ?? '' ) === 'plugin' && ( $hook_extra['action'] ?? '' ) === 'install';
		$basename   = $is_install && $upgrader instanceof Plugin_Upgrader ? $upgrader->plugin_info() : false;

		if ( ! is_string( $basename ) ) {
			return;
		}

		$target = ( new Catalog() )->get_target_by_basename( $basename );

		if ( $target !== null ) {
			$target->record_install_source();
		}
	}
}
