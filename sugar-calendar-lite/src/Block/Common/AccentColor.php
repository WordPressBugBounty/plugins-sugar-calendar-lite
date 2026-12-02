<?php

namespace Sugar_Calendar\Block\Common;

/**
 * The accent colour a block writes into its inline style.
 *
 * @since 3.19.0
 */
class AccentColor {

	/**
	 * Return the colour when it is one, the fallback otherwise.
	 *
	 * Limits characters and functions, not formats: palettes hold any CSS colour (Twenty Twenty-Five ships a `color-mix()`).
	 *
	 * @since 3.19.0
	 *
	 * @param mixed  $color    Saved attribute value.
	 * @param string $fallback Colour to use instead.
	 *
	 * @return string
	 */
	public static function sanitize( $color, string $fallback ): string {

		if ( ! is_string( $color ) ) {
			return $fallback;
		}

		$color = trim( $color );

		if (
			! preg_match( '/^[a-z0-9#%.,()\s\/+-]+$/i', $color ) ||
			preg_match( '/(?:url|image|image-set|cross-fade|element|expression|attr|src|env)\s*\(/i', $color ) ||
			! self::has_balanced_parentheses( $color )
		) {
			return $fallback;
		}

		return $color;
	}

	/**
	 * Whether every opening parenthesis is closed, in order.
	 *
	 * @since 3.19.0
	 *
	 * @param string $value CSS value.
	 *
	 * @return bool
	 */
	private static function has_balanced_parentheses( string $value ): bool {

		$depth = 0;

		foreach ( str_split( $value ) as $char ) {
			if ( $char === '(' ) {
				++$depth;
			} elseif ( $char === ')' && --$depth < 0 ) {
				return false;
			}
		}

		return $depth === 0;
	}
}
