<?php

namespace Sugar_Calendar\Features\Tags\Admin;

use Sugar_Calendar\Helpers as BaseHelpers;
use Sugar_Calendar\Helpers\WP;

/**
 * The multi-select tag filter above an admin list, read from `?<taxonomy>=1,2`.
 *
 * @since 3.19.0
 */
class TagsFilter {

	/**
	 * Taxonomy name, also the request key.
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
	 * IDs of the existing terms the list is filtered by.
	 *
	 * @since 3.19.0
	 *
	 * @param string $taxonomy Taxonomy name.
	 *
	 * @return int[]
	 */
	public static function get_selected_ids( $taxonomy ) {

		// List filters are read-only GET args, so there is no nonce to check.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$value = isset( $_GET[ $taxonomy ] ) && is_string( $_GET[ $taxonomy ] ) ? sanitize_text_field( wp_unslash( $_GET[ $taxonomy ] ) ) : '';
		$ids   = array_filter( array_map( 'absint', explode( ',', $value ) ) );

		if ( empty( $ids ) ) {
			return [];
		}

		$terms = get_terms(
			[
				'taxonomy'   => $taxonomy,
				'include'    => $ids,
				'hide_empty' => false,
				'fields'     => 'ids',
			]
		);

		return is_array( $terms ) ? array_map( 'intval', $terms ) : [];
	}

	/**
	 * Print the filter and load its script.
	 *
	 * @since 3.19.0
	 */
	public function display() {

		self::enqueue_assets();

		$settings = [
			'choicesjs_config' => TagsBox::get_choicesjs_config( __( 'All Tags', 'sugar-calendar-lite' ) ),
			'all_tags_choices' => TagsBox::get_choices( $this->taxonomy ),
			'request_key'      => $this->taxonomy,
		];
		$selected = self::get_selected_ids( $this->taxonomy );
		?>
		<div class="choicesjs-select-wrap sugar-calendar-tags-filter" data-settings="<?php echo esc_attr( wp_json_encode( $settings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) ); ?>">
			<select id="sugar-calendar-tags-filter" multiple>
				<?php foreach ( $selected as $term_id ) : ?>
					<option value="<?php echo esc_attr( (string) $term_id ); ?>" selected></option>
				<?php endforeach; ?>
			</select>

			<button type="button" id="sugar-calendar-tags-filter-button" class="button button-secondary sugar-calendar-tags-filter-button">
				<?php esc_html_e( 'Filter', 'sugar-calendar-lite' ); ?>
			</button>
		</div>
		<?php
	}

	/**
	 * Load the filter script.
	 *
	 * @since 3.19.0
	 */
	private static function enqueue_assets() {

		wp_enqueue_script(
			'sugar-calendar-admin-tags-filter',
			SC_PLUGIN_ASSETS_URL . 'js/admin-tags-filter' . WP::asset_min() . '.js',
			[ 'jquery', 'sugar-calendar-vendor-choices' ],
			BaseHelpers::get_asset_version(),
			true
		);
	}
}
