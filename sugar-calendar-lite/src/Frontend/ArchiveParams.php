<?php

namespace Sugar_Calendar\Frontend;

/**
 * The `event-display` and `event-order` URL params the event archive honours.
 *
 * @since 3.19.0
 */
class ArchiveParams {

	/**
	 * Read the params from the archive request, or on AJAX from the archive page that sent it.
	 *
	 * Any other page's query string is ignored: it is not addressed to the block.
	 *
	 * @since 3.19.0
	 *
	 * @return array{display: string, order: string}
	 */
	public static function get() {

		$params = [];

		if ( get_query_var( 'is_sce_archive_page' ) ) {
			$params = wp_unslash( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display params.
		} elseif ( wp_doing_ajax() && ! empty( $_SERVER['HTTP_REFERER'] ) ) {
			$params = self::get_archive_referer_params( esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) );
		}

		return [
			'display' => self::get_param( $params, 'event-display' ),
			'order'   => self::get_param( $params, 'event-order' ),
		];
	}

	/**
	 * The Referer's query params when it is an event or calendar archive, otherwise none.
	 *
	 * @since 3.19.0
	 *
	 * @param string $referer Referer URL.
	 *
	 * @return array
	 */
	private static function get_archive_referer_params( $referer ) {

		$params = [];

		parse_str( (string) wp_parse_url( $referer, PHP_URL_QUERY ), $params );

		// Plain permalinks name the archive in the query string.
		if (
			( $params['post_type'] ?? '' ) === sugar_calendar_get_event_post_type_id()
			|| ! empty( $params[ sugar_calendar_get_calendar_taxonomy_id() ] )
		) {
			return $params;
		}

		return self::is_archive_path( (string) wp_parse_url( $referer, PHP_URL_PATH ) ) ? $params : [];
	}

	/**
	 * Whether a URL path is the event archive or a calendar archive, any page of it.
	 *
	 * A prefix match is not enough: single events live under the archive path.
	 *
	 * @since 3.19.0
	 *
	 * @param string $path URL path.
	 *
	 * @return bool
	 */
	private static function is_archive_path( $path ) {

		if ( ! get_option( 'permalink_structure' ) ) {
			return false;
		}

		$archive  = rawurldecode( (string) wp_parse_url( (string) get_post_type_archive_link( sugar_calendar_get_event_post_type_id() ), PHP_URL_PATH ) );
		$calendar = self::get_calendar_base_path();
		$page     = '(?:page/\d+/)?';

		// Browsers send a non-ASCII path percent-encoded; the archive link holds it raw.
		$path     = rawurldecode( $path );
		$patterns = [];

		// An empty path would become '/' and pass the home page as the archive.
		if ( $archive !== '' ) {
			$patterns[] = preg_quote( trailingslashit( $archive ), '#' ) . $page;
		}

		if ( $calendar !== '' ) {
			$patterns[] = preg_quote( trailingslashit( $calendar ), '#' ) . '[^/]+/' . $page;
		}

		return ! empty( $patterns ) && preg_match( '#^(?:' . implode( '|', $patterns ) . ')$#', trailingslashit( $path ) );
	}

	/**
	 * The URL path calendar archives sit under, or '' without a calendar permastruct.
	 *
	 * The permastruct carries what get_term_link() adds before the slug (`index.php/`, a front).
	 *
	 * @since 3.19.0
	 *
	 * @return string
	 */
	private static function get_calendar_base_path() {

		global $wp_rewrite;

		$taxonomy = sugar_calendar_get_calendar_taxonomy_id();
		$struct   = (string) $wp_rewrite->get_extra_permastruct( $taxonomy );

		if ( $struct === '' ) {
			return '';
		}

		return rawurldecode( (string) wp_parse_url( home_url( str_replace( "%{$taxonomy}%", '', $struct ) ), PHP_URL_PATH ) );
	}

	/**
	 * One param, sanitized as the archive always has.
	 *
	 * @since 3.19.0
	 *
	 * @param array  $params Query params.
	 * @param string $key    Param name.
	 *
	 * @return string
	 */
	private static function get_param( $params, $key ) {

		return empty( $params[ $key ] ) || ! is_string( $params[ $key ] ) ? '' : strtolower( sanitize_title( $params[ $key ] ) );
	}
}
