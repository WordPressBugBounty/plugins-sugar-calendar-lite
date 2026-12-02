<?php

namespace Sugar_Calendar\Admin\Pages\Terms;

use Sugar_Calendar\Helpers as BaseHelpers;
use Sugar_Calendar\Helpers\WP;

/**
 * The messages of a tag-like taxonomy's screens: Add/Edit notices and the delete dialog.
 *
 * @since 3.19.0
 */
class TermMessages {

	/**
	 * Request key carrying the error code of a failed save.
	 *
	 * @since 3.19.0
	 */
	const ERROR_ARG = 'term_error';

	/**
	 * Taxonomy name.
	 *
	 * @since 3.19.0
	 *
	 * @var string
	 */
	private $taxonomy;

	/**
	 * Constructor.
	 *
	 * @since 3.19.0
	 *
	 * @param string $taxonomy Taxonomy name.
	 */
	public function __construct( $taxonomy ) {

		$this->taxonomy = $taxonomy;
	}

	/**
	 * Register hooks.
	 *
	 * @since 3.19.0
	 */
	public function hooks() {

		add_filter( 'term_updated_messages', [ $this, 'tag_updated_messages' ] );
		add_action( 'admin_notices', [ $this, 'admin_notices' ] );
		add_filter( 'removable_query_args', [ self::class, 'add_removable_query_arg' ] );
	}

	/**
	 * The messages, keyed by the `message` request number.
	 *
	 * @since 3.19.0
	 *
	 * @return array
	 */
	public static function get_messages() {

		return [
			0 => '',
			1 => __( 'Tag added.', 'sugar-calendar-lite' ),
			2 => __( 'Tag deleted.', 'sugar-calendar-lite' ),
			3 => __( 'Tag updated.', 'sugar-calendar-lite' ),
			4 => __( 'Tag not added.', 'sugar-calendar-lite' ),
			5 => __( 'Tag not updated.', 'sugar-calendar-lite' ),
			6 => __( 'Tags deleted.', 'sugar-calendar-lite' ),
		];
	}

	/**
	 * Drop the previous failure's code and typed values from a save redirect, then add this save's error code.
	 *
	 * Only the code goes in the URL, so a crafted link can show at most one of our own reasons.
	 *
	 * @since 3.19.0
	 *
	 * @param string $location Redirect location.
	 * @param mixed  $ret      Result of wp_insert_term() or wp_update_term().
	 *
	 * @return string
	 */
	public static function prepare_redirect( $location, $ret ) {

		$location = remove_query_arg( [ self::ERROR_ARG, 'preserved' ], $location );

		return is_wp_error( $ret ) ? add_query_arg( self::ERROR_ARG, $ret->get_error_code(), $location ) : $location;
	}

	/**
	 * Add the reason of a failed save to its message.
	 *
	 * @since 3.19.0
	 *
	 * @param string $message Message shown for the request.
	 *
	 * @return string
	 */
	public static function append_error_reason( $message ) {

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of a known code.
		$code    = isset( $_REQUEST['error'], $_REQUEST[ self::ERROR_ARG ] ) ? sanitize_key( wp_unslash( $_REQUEST[ self::ERROR_ARG ] ) ) : '';
		$reasons = self::get_error_reasons();

		return isset( $reasons[ $code ] ) ? $message . ' ' . $reasons[ $code ] : $message;
	}

	/**
	 * Our words for the save errors users run into, keyed by WP_Error code.
	 *
	 * @since 3.19.0
	 *
	 * @return array
	 */
	public static function get_error_reasons() {

		return [
			'term_exists'         => __( 'This name is already in use.', 'sugar-calendar-lite' ),
			'empty_term_name'     => __( 'Enter a name.', 'sugar-calendar-lite' ),
			'duplicate_term_slug' => __( 'This slug is already in use.', 'sugar-calendar-lite' ),
		];
	}

	/**
	 * Let WordPress drop the error code from the address bar, as it does for `error` and `message`.
	 *
	 * @since 3.19.0
	 *
	 * @param array $args Query args WordPress removes after the page loads.
	 *
	 * @return array
	 */
	public static function add_removable_query_arg( $args ) {

		$args[] = self::ERROR_ARG;

		return $args;
	}

	/**
	 * Load the script that saves an Add form in the background, as WordPress's own Add form does.
	 *
	 * A failed save then keeps the typed values on the page instead of carrying them in the URL.
	 *
	 * @since 3.19.0
	 *
	 * @param array  $messages    The page's messages keyed by `message` number; 4 is the failed add.
	 * @param string $success_url Where to go after the add; `__ID__` stands for the new term ID.
	 */
	public static function enqueue_add_script( $messages, $success_url ) {

		wp_enqueue_script(
			'sugar-calendar-admin-term-add',
			SC_PLUGIN_ASSETS_URL . 'js/admin-term-add' . WP::asset_min() . '.js',
			[ 'jquery', 'wp-a11y' ],
			BaseHelpers::get_asset_version(),
			true
		);

		wp_localize_script(
			'sugar-calendar-admin-term-add',
			'sugarCalendarTermAdd',
			[
				'ajax_url'    => admin_url( 'admin-ajax.php' ),
				'failed'      => $messages[4] ?? '',
				'reasons'     => self::get_error_reasons(),
				'success_url' => $success_url,
			]
		);
	}

	/**
	 * Copy and icon of the dialog that confirms deleting a tag from the list.
	 *
	 * @since 3.19.0
	 *
	 * @return array
	 */
	public static function get_delete_dialog() {

		return [
			'icon_url' => SC_PLUGIN_ASSETS_URL . 'images/icons/exclamation-circle.svg',
			'title'    => esc_html__( 'Delete this tag?', 'sugar-calendar-lite' ),
			'message'  => esc_html__( 'You are about to permanently delete these items from your site. This action cannot be undone.', 'sugar-calendar-lite' ),
			'confirm'  => esc_html__( 'Delete', 'sugar-calendar-lite' ),
			'cancel'   => esc_html__( 'Cancel', 'sugar-calendar-lite' ),
		];
	}

	/**
	 * Use these messages for the taxonomy after a create/update request.
	 *
	 * @since 3.19.0
	 *
	 * @param array $messages Map of messages.
	 *
	 * @return array
	 */
	public function tag_updated_messages( $messages ) {

		$messages[ $this->taxonomy ] = self::get_messages();

		return $messages;
	}

	/**
	 * Output the create/update message.
	 *
	 * @since 3.19.0
	 */
	public function admin_notices() {

		// Read by edit-tag-messages.php below.
		$taxonomy = $this->taxonomy; // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable

		require_once ABSPATH . 'wp-admin/includes/edit-tag-messages.php';

		/**
		 * Set by edit-tag-messages.php: the message text, or false.
		 *
		 * @var string|false $message
		 */
		if ( $message !== false ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UndefinedVariable
			$class = isset( $_REQUEST['error'] ) ? WP::ADMIN_NOTICE_ERROR : WP::ADMIN_NOTICE_SUCCESS; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			WP::add_admin_notice( self::append_error_reason( $message ), $class );
		}

		WP::display_admin_notices();
	}
}
