<?php

namespace Sugar_Calendar\Helpers;

/**
 * Class WP provides WordPress shortcuts.
 *
 * @since 3.0.0
 */
class WP {

	/**
	 * The "queue" of notices.
	 *
	 * @since 3.0.0
	 *
	 * @var array
	 */
	protected static $admin_notices = [];

	/**
	 * CSS class for a success notice.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const ADMIN_NOTICE_SUCCESS = 'notice-success';

	/**
	 * CSS class for an error notice.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const ADMIN_NOTICE_ERROR = 'notice-error';

	/**
	 * CSS class for an info notice.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const ADMIN_NOTICE_INFO = 'notice-info';

	/**
	 * CSS class for a warning notice.
	 *
	 * @since 3.0.0
	 *
	 * @var string
	 */
	const ADMIN_NOTICE_WARNING = 'notice-warning';

	/**
	 * Get the postfix for assets files - ".min" or empty.
	 * ".min" if in production mode.
	 *
	 * @since 3.0.0
	 *
	 * @return string
	 */
	public static function asset_min() {

		$min = '.min';

		if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
			$min = '';
		}

		return $min;
	}

	/**
	 * The key of a submenu entry with a slug, in a `$submenu` parent's list.
	 *
	 * @since 3.18.0
	 *
	 * @param array  $items A `$submenu[ parent ]` list.
	 * @param string $slug  The entry's menu slug.
	 *
	 * @return int|string|null Null when the list has no such entry (the user cannot see it).
	 */
	public static function find_submenu_key( array $items, $slug ) {

		foreach ( $items as $key => $item ) {
			if ( isset( $item[2] ) && $item[2] === $slug ) {
				return $key;
			}
		}

		return null;
	}

	/**
	 * True if WP is processing an AJAX call.
	 *
	 * @since 3.0.0
	 *
	 * @return bool
	 */
	public static function is_doing_ajax() {

		if ( function_exists( 'wp_doing_ajax' ) ) {
			return wp_doing_ajax();
		}

		return ( defined( 'DOING_AJAX' ) && DOING_AJAX );
	}

	/**
	 * True if I am in the Admin Panel, not doing AJAX.
	 *
	 * @since 3.0.0
	 *
	 * @return bool
	 */
	public static function in_wp_admin() {

		return ( is_admin() && ! self::is_doing_ajax() );
	}

	/**
	 * Add a notice to the "queue of notices".
	 *
	 * @since 3.0.0
	 *
	 * @param string $message        Message text (HTML is OK).
	 * @param string $class          Display class (severity).
	 * @param bool   $is_dismissible Whether the message should be dismissible.
	 */
	public static function add_admin_notice( $message, $class = self::ADMIN_NOTICE_INFO, $is_dismissible = true ) {

		self::$admin_notices[] = [
			'message'        => $message,
			'class'          => $class,
			'is_dismissible' => (bool) $is_dismissible,
		];
	}

	/**
	 * Display all notices.
	 *
	 * @since 3.0.0
	 */
	public static function display_admin_notices() {

		foreach ( (array) self::$admin_notices as $notice ) :
			$dismissible = $notice['is_dismissible'] ? 'is-dismissible' : '';
			?>

            <div class="notice sugar-calendar-notice <?php echo esc_attr( $notice['class'] ); ?> notice <?php echo esc_attr( $dismissible ); ?>">
                <p>
					<?php echo wp_kses_post( $notice['message'] ); ?>
                </p>
            </div>

		<?php
		endforeach;

		// Shown once: a later call on the same screen would repeat them.
		self::$admin_notices = [];
	}

	/**
	 * Wrapper for the WP `admin_url` method that should be used in the plugin.
	 *
	 * We can filter into it, to maybe call `network_admin_url` for multisite support.
	 *
	 * @since 3.0.0
	 *
	 * @param string $path   Optional path relative to the admin URL.
	 * @param string $scheme The scheme to use. Default is 'admin', which obeys force_ssl_admin() and is_ssl().
	 *                       'http' or 'https' can be passed to force those schemes.
	 *
	 * @return string Admin URL link with optional path appended.
	 */
	public static function admin_url( $path = '', $scheme = 'admin' ) {

		/**
		 * Filter the admin url.
		 *
		 * @since 3.0.0
		 *
		 * @param string $url    Admin url.
		 * @param string $path   Optional path relative to the admin URL.
		 * @param string $scheme The scheme to use. Default is 'admin', which obeys force_ssl_admin() and is_ssl().
		 *                       'http' or 'https' can be passed to force those schemes.
		 */
		return apply_filters( 'sugar_calendar_admin_url', admin_url( $path, $scheme ), $path, $scheme ); // phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
	}

	/**
	 * Core URL that updates a plugin, unescaped: callers escape on output.
	 *
	 * Built with add_query_arg() and wp_create_nonce(), not wp_nonce_url(): its `&amp;`
	 * breaks core's nonce check once a caller escapes the URL again.
	 *
	 * @since 3.20.0
	 *
	 * @param string $basename Plugin basename.
	 *
	 * @return string Empty when the user cannot update plugins.
	 */
	public static function get_plugin_update_url( string $basename ): string {

		// Also false for a subsite admin and under DISALLOW_FILE_MODS, where core offers no update.
		if ( ! current_user_can( 'update_plugins' ) ) {
			return '';
		}

		// Plugin files belong to the network, so its admin runs the update.
		return add_query_arg(
			[
				'action'   => 'upgrade-plugin',
				'plugin'   => rawurlencode( $basename ),
				'_wpnonce' => wp_create_nonce( 'upgrade-plugin_' . $basename ),
			],
			is_multisite() ? network_admin_url( 'update.php' ) : self::admin_url( 'update.php' )
		);
	}

	/**
	 * Whether the site is a local installation.
	 *
	 * @since 3.8.2
	 *
	 * @return bool
	 */
	public static function is_local_environment() {

		$is_local_environment = false;

		// Check environment.
		if ( function_exists( 'wp_get_environment_type' ) ) {

			$is_local_environment = in_array(
				wp_get_environment_type(),
				[
					'local',
					'development',
				],
				true
			);
		}

		// Check domain.
		$home_url = home_url();

		if ( strpos( $home_url, '.local' ) !== false ||
		     strpos( $home_url, '.localhost' ) !== false ||
		     strpos( $home_url, '.test' ) !== false
		) {
			$is_local_environment = true;
		}

		// Check server address.
		$server_address = $_SERVER['SERVER_ADDR'] ?? '';

		if ( ! empty( $server_address ) ) {
			$is_local_environment |= in_array(
				$server_address,
				[
					'127.0.0.1',
					'::1',
					'0.0.0.0',
				],
				true
			);
		}

		/**
		 * Whether the site is a local installation.
		 *
		 * @since 3.8.2
		 *
		 * @param bool $is_local_environment Whether the environment is local.
		 */
		return apply_filters( 'sugar_calendar_is_local_environment', $is_local_environment );
	}
}
