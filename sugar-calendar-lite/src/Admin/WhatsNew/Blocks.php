<?php

namespace Sugar_Calendar\Admin\WhatsNew;

use Sugar_Calendar\Helpers\WP;

/**
 * Turns the raw What's New feed into the blocks one user sees.
 *
 * Ported from WPForms' SplashTrait and SplashCache::prepare_blocks().
 *
 * @since 3.20.0
 */
class Blocks {

	/**
	 * Maximum number of blocks the modal shows.
	 *
	 * @since 3.20.0
	 *
	 * @var int
	 */
	private const LIMIT = 20;

	/**
	 * Raw feed.
	 *
	 * @since 3.20.0
	 *
	 * @var array
	 */
	private $feed;

	/**
	 * License type of the site.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	private $license;

	/**
	 * Installed X.Y.Z version.
	 *
	 * @since 3.20.0
	 *
	 * @var string
	 */
	private $installed;

	/**
	 * Prepared blocks, built on first use.
	 *
	 * @since 3.20.0
	 *
	 * @var array|null
	 */
	private $blocks;

	/**
	 * Constructor.
	 *
	 * @since 3.20.0
	 *
	 * @param array  $feed      Raw feed from Cache::get().
	 * @param string $license   License type of the running edition, as Plugin::get_effective_license_type() returns it.
	 * @param string $installed Installed plugin version.
	 */
	public function __construct( array $feed, string $license, string $installed ) {

		$this->feed      = $feed;
		$this->license   = $license;
		$this->installed = self::normalize_version( $installed );
	}

	/**
	 * Blocks for this license, in feed order, prepared for rendering.
	 *
	 * @since 3.20.0
	 *
	 * @return array
	 */
	public function get(): array {

		if ( $this->blocks !== null ) {
			return $this->blocks;
		}

		$blocks = array_filter(
			$this->feed,
			function ( $block ) {
				return in_array( $this->license, $block['type'], true );
			}
		);

		$blocks = array_slice( array_values( $blocks ), 0, self::LIMIT );

		$this->blocks = array_map( [ $this, 'prepare_block' ], $blocks );

		return $this->blocks;
	}

	/**
	 * Whether a block exists that this user has not been shown yet.
	 *
	 * Counts releases after the last one shown, up to the installed one, so a
	 * skipped release still opens the modal once.
	 *
	 * @since 3.20.0
	 *
	 * @param string $last_shown Last X.Y.Z the modal auto-opened for this user, or '0'.
	 *
	 * @return bool
	 */
	public function has_unseen( string $last_shown ): bool {

		$last_shown = self::normalize_version( $last_shown );

		foreach ( $this->get() as $block ) {
			if (
				version_compare( $block['version'], $last_shown, '>' ) &&
				version_compare( $block['version'], $this->installed, '<=' )
			) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Reduce a version to exactly three numeric parts.
	 *
	 * Padding matters: version_compare() ranks "3.15" below "3.15.0".
	 *
	 * @since 3.20.0
	 *
	 * @param string $version Version, possibly with a "v" prefix or a suffix such as "-beta1".
	 *
	 * @return string X.Y.Z, or "0.0.0" when the string holds no number.
	 */
	public static function normalize_version( string $version ): string {

		if ( ! preg_match( '/\d+(?:\.\d+)*/', $version, $matches ) ) {
			return '0.0.0';
		}

		$parts = explode( '.', $matches[0] );

		$major = $parts[0];
		$minor = $parts[1] ?? '0';
		$patch = $parts[2] ?? '0';

		return "$major.$minor.$patch";
	}

	/**
	 * Prepare one block.
	 *
	 * @since 3.20.0
	 *
	 * @param array $block Raw block.
	 *
	 * @return array
	 */
	private function prepare_block( array $block ): array {

		$img_type = $block['img']['type'] ?? '';

		$block['version'] = self::normalize_version( $block['version'] );
		$block['buttons'] = $this->prepare_buttons( (array) ( $block['btns'] ?? [] ) );
		$block['layout']  = $img_type === 'hero' ? 'hero' : 'feature';
		$block['icon']    = $img_type === 'icon';
		$block['new']     = ! empty( $block['new'] );

		if ( version_compare( $block['version'], $this->installed, '>' ) ) {
			$block['buttons'] = $this->apply_update_button( $block['buttons'] );
		}

		if ( version_compare( $block['version'], $this->installed, '<' ) ) {
			$block['new'] = false;
		}

		unset( $block['btns'] );

		return $block;
	}

	/**
	 * Resolve placeholders and link targets for the main and alt buttons.
	 *
	 * @since 3.20.0
	 *
	 * @param array $buttons Raw `btns` value.
	 *
	 * @return array
	 */
	private function prepare_buttons( array $buttons ): array {

		$prepared = [];

		foreach ( [ 'main', 'alt' ] as $key ) {
			$url  = $buttons[ $key ]['url'] ?? null;
			$text = $buttons[ $key ]['text'] ?? null;

			// Cache::validate() does not check buttons; a non-string would render as "Array".
			if ( ! is_string( $url ) || ! is_string( $text ) || empty( $url ) || empty( $text ) ) {
				continue;
			}

			$url = str_replace( '{admin_url}', admin_url(), $url );

			$prepared[ $key ] = [
				'url'      => $url,
				'text'     => $text,
				'external' => strpos( $url, admin_url() ) !== 0,
			];
		}

		return $prepared;
	}

	/**
	 * Replace the main button of a newer-release block with Update Now, or drop it when this user cannot update.
	 *
	 * As in WPForms, the link does not wait for core to list the update: update.php re-checks on load.
	 *
	 * @since 3.20.0
	 *
	 * @param array $buttons Prepared buttons.
	 *
	 * @return array
	 */
	private function apply_update_button( array $buttons ): array {

		unset( $buttons['main'] );

		$url = WP::get_plugin_update_url( SC_PLUGIN_BASE );

		if ( $url !== '' ) {
			$buttons['main'] = [
				'url'      => $url,
				'text'     => __( 'Update Now', 'sugar-calendar-lite' ),
				'external' => false,
			];
		}

		return $buttons;
	}
}
