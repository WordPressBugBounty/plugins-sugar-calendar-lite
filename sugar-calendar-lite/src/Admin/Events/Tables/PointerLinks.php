<?php

namespace Sugar_Calendar\Admin\Events\Tables;

use WP_HTML_Tag_Processor;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Orders the footer links of the admin calendar popup and styles each one as a small text button.
 *
 * @since 3.20.0
 */
class PointerLinks {

	/**
	 * Links that lead the footer, in order; links from other plugins follow them.
	 *
	 * @since 3.20.0
	 *
	 * @var string[]
	 */
	const FIRST = [ 'edit', 'view', 'sc_copy', 'sc_notify_attendees' ];

	/**
	 * Links that close the footer, in order.
	 *
	 * @since 3.20.0
	 *
	 * @var string[]
	 */
	const LAST = [ 'restore', 'delete' ];

	/**
	 * The footer HTML for the links of one event, with a divider between them.
	 *
	 * @since 3.20.0
	 *
	 * @param string[] $links   Link HTML keyed by action.
	 * @param bool     $trashed Whether the event is in the Trash, where `delete` deletes it for good.
	 *
	 * @return string
	 */
	public static function render( array $links, bool $trashed = false ): string {

		$divider = '<span class="sc:w-px sc:h-4 sc:bg-[#c3c4c7]"></span>';
		$styled  = [];

		foreach ( self::sort( $links ) as $action => $html ) {

			// The `delete` key is Trash on a live event and Delete Permanently on a trashed one.
			if ( $action === 'delete' ) {
				$action = $trashed ? 'delete' : 'trash';
			}

			$styled[] = self::style( $html, (string) $action );
		}

		return implode( $divider, $styled );
	}

	/**
	 * The links in footer order.
	 *
	 * @since 3.20.0
	 *
	 * @param string[] $links Link HTML keyed by action.
	 *
	 * @return string[]
	 */
	private static function sort( array $links ): array {

		$first  = array_intersect_key( $links, array_flip( self::FIRST ) );
		$last   = array_intersect_key( $links, array_flip( self::LAST ) );
		$middle = array_diff_key( $links, $first, $last );

		return array_merge( self::in_order( self::FIRST, $first ), $middle, self::in_order( self::LAST, $last ) );
	}

	/**
	 * The links in the order a list of actions gives.
	 *
	 * @since 3.20.0
	 *
	 * @param string[] $order Actions in order.
	 * @param string[] $links Link HTML keyed by action, each one in `$order`.
	 *
	 * @return string[]
	 */
	private static function in_order( array $order, array $links ): array {

		$present = array_intersect( $order, array_keys( $links ) );

		return array_replace( array_flip( $present ), $links );
	}

	/**
	 * Adds the small text button recipe and the action name to every link in the HTML.
	 *
	 * @since 3.20.0
	 *
	 * @param string $html   Link HTML.
	 * @param string $action Action name, read by the confirm dialog in admin-events.js.
	 *
	 * @return string
	 */
	private static function style( $html, string $action ): string {

		$processor = new WP_HTML_Tag_Processor( (string) $html );

		while ( $processor->next_tag( [ 'tag_name' => 'a' ] ) ) {
			$processor->add_class( 'sc-button' );
			$processor->add_class( 'sc-button--text' );
			$processor->set_attribute( 'data-size', 'sm' );
			$processor->set_attribute( 'data-action', $action );
		}

		return $processor->get_updated_html();
	}
}
