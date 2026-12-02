<?php

namespace Sugar_Calendar\Features\Tags\Admin\Pages;

use WP_Taxonomy;
use WP_Term;

use Sugar_Calendar\Admin\PageAbstract;
use Sugar_Calendar\Admin\Pages\Terms\TermListRouting;
use Sugar_Calendar\Admin\Pages\Terms\TermMessages;
use Sugar_Calendar\Admin\Pages\Terms\TermPageAbstract;
use Sugar_Calendar\Helpers\UI;
use Sugar_Calendar\Helpers\WP;
use Sugar_Calendar\Helper;
use Sugar_Calendar\Features\Tags\Common\Helpers;
use Sugar_Calendar\Features\Tags\Admin\Pages\TagNew;
use Sugar_Calendar\Helpers as BaseHelpers;

/**
 * Tags page.
 *
 * @since 3.7.0
 */
class Tags extends PageAbstract {

	/**
	 * Page slug.
	 *
	 * @since 3.7.0
	 *
	 * @return string
	 */
	public static function get_slug() {

		$taxonomy = Helpers::get_tags_taxonomy_id();

		return "edit-tags.php?taxonomy={$taxonomy}";
	}

	/**
	 * Page label.
	 *
	 * @since 3.7.0
	 *
	 * @return string
	 */
	public static function get_label() {

		return Helpers::get_tags_taxonomy_labels( 'name' );
	}

	/**
	 * Which menu item to highlight
	 * if the page doesn't appear in dashboard menu.
	 *
	 * @since 3.7.0
	 *
	 * @return null|string;
	 */
	public static function highlight_menu_item() {

		return static::get_slug();
	}

	/**
	 * Page capability.
	 *
	 * @since 3.7.0
	 *
	 * @return string
	 */
	public static function get_capability() {

		/**
		 * Filters the capability required to view the tags page.
		 *
		 * @since 3.7.0
		 *
		 * @param string $capability Capability required to view the tags page.
		 */
		return apply_filters( 'sugar_calendar_admin_pages_tags_get_capability', 'edit_events' );
	}

	/**
	 * Register page hooks.
	 *
	 * @since 3.7.0
	 */
	public function hooks() {

		// Enqueue assets.
		add_action( 'sugar_calendar_admin_area_enqueue_assets', [ $this, 'enqueue_assets' ] );

		// Remove default wp screen options.
		add_filter( 'screen_options_show_screen', '__return_false' );

		// Display the Sugar Calendar subheader.
		add_action( 'in_admin_header', [ $this, 'display_admin_subheader' ] );
		add_action( 'all_admin_notices', [ $this, 'display_search_reset' ] );

		// Filter the edit link for tag entries.
		add_filter( 'get_edit_term_link', [ $this, 'get_edit_term_link' ], 10, 3 );

		// Redirect to newly created tag.
		add_filter( 'redirect_term_location', [ $this, 'redirect_after_save' ], 10, 2 );

		// Replace the default count column with an "Events" column that links to
		// the Sugar Calendar events list, mirroring the Calendars page.
		$taxonomy = Helpers::get_tags_taxonomy_id();

		add_filter( "manage_edit-{$taxonomy}_columns", [ $this, 'change_count_column_label' ] );
		add_filter( "manage_edit-{$taxonomy}_columns", [ $this, 'add_event_column' ] );
		add_filter( "manage_{$taxonomy}_custom_column", [ $this, 'render_event_column' ], 10, 3 );
	}

	/**
	 * Enqueue assets.
	 *
	 * @since 3.7.0
	 * @since 3.8.2 Enqueue styles and scripts for search reset.
	 *
	 * @return void
	 */
	public function enqueue_assets() {

		wp_enqueue_style(
			'sugar-calendar-admin-calendars',
			SC_PLUGIN_ASSETS_URL . 'css/admin-calendars' . WP::asset_min() . '.css',
			[],
			BaseHelpers::get_asset_version()
		);

		wp_enqueue_style( 'sugar-calendar-admin-confirm' );

		wp_enqueue_script(
			'sugar-calendar-admin-tags',
			SC_PLUGIN_ASSETS_URL . 'js/admin-tags' . WP::asset_min() . '.js',
			[ 'jquery', 'sugar-calendar-vendor-jquery-confirm' ],
			BaseHelpers::get_asset_version(),
			true
		);

		wp_localize_script(
			'sugar-calendar-admin-tags',
			'sugarCalendarAdminTags',
			[
				'searchTagsPlaceholder' => Helpers::get_tags_taxonomy_labels( 'search_items' ),
				'searchTagsSubmit'      => Helpers::get_tags_taxonomy_labels( 'search_submit' ),
				'deleteDialog'          => TermMessages::get_delete_dialog(),
			]
		);
	}

	/**
	 * Display the subheader.
	 *
	 * @since 3.7.0
	 * @since 3.8.2 Enqueue helper for search reset.
	 *
	 * @return void
	 */
	public function display_admin_subheader() {

		?>
		<div class="sugar-calendar-admin-subheader">
			<h4><?php echo esc_html( Helpers::get_tags_taxonomy_labels( 'name' ) ); ?></h4>

			<?php
			UI::button(
				[
					'text'  => Helpers::get_tags_taxonomy_labels( 'add_new_item' ),
					'size'  => 'sm',
					'class' => 'sugar-calendar-btn-new-item',
					'link'  => TagNew::get_url(),
				]
			);
			?>
		</div>

		<?php
		/**
		 * Runs before the page content is displayed.
		 *
		 * @since 3.7.0
		 */
		do_action( 'sugar_calendar_admin_page_before' ); //phpcs:ignore WPForms.PHP.ValidateHooks.InvalidHookName
	}

	/**
	 * Display search reset bar when searching tags.
	 *
	 * Hooked to `all_admin_notices` so it renders inside #wpbody-content
	 * rather than outside #wpbody (where `in_admin_header` outputs).
	 * Rendering outside #wpbody caused a layout flash on fractional
	 * display scaling and throttled rendering.
	 *
	 * @since 3.12.0
	 *
	 * @return void
	 */
	public function display_search_reset() {

		if ( ! Helper::is_taxonomy_search( Helpers::get_tags_taxonomy_id() ) ) {
			return;
		}

		global $wp_list_table;

		$total_count = (int) $wp_list_table->get_pagination_arg( 'total_items' );

		Helper::display_search_reset(
			$total_count,
			'tag',
			'tags',
			__( 'Tags', 'sugar-calendar-lite' ),
			admin_url( 'edit-tags.php?taxonomy=' . Helpers::get_tags_taxonomy_id() )
		);
	}

	/**
	 * Get list of tag update messages.
	 *
	 * @since 3.7.0
	 *
	 * @param array $messages Map of messages.
	 *
	 * @return array
	 */
	public function get_tag_updated_messages( $messages ) {

		$taxonomy = Helpers::get_tags_taxonomy_id();

		$messages[ $taxonomy ] = TermPageAbstract::get_tag_updated_messages();

		return $messages;
	}

	/**
	 * Filter the edit link for tag entries.
	 *
	 * @since 3.7.0
	 *
	 * @param string $location Current link location.
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy name.
	 *
	 * @return mixed|string
	 */
	public function get_edit_term_link( $location, $term_id, $taxonomy ) {

		return $this->get_routing()->get_edit_term_link( $location, $term_id, $taxonomy );
	}

	/**
	 * Remove the default term-count column.
	 *
	 * Its link points at the WordPress posts list; the "Events" column replaces it.
	 *
	 * @since 3.12.0
	 *
	 * @param array $columns Table columns.
	 *
	 * @return array
	 */
	public function change_count_column_label( $columns ) {

		if ( isset( $columns['posts'] ) ) {
			unset( $columns['posts'] );
		}

		return $columns;
	}

	/**
	 * Add the custom "Events" column (slug: event) after the Slug column.
	 *
	 * @since 3.12.0
	 *
	 * @param array $columns Table columns.
	 *
	 * @return array
	 */
	public function add_event_column( $columns ) {

		$insertion = [ 'event' => esc_html__( 'Events', 'sugar-calendar-lite' ) ];

		// Insert after the Slug column when possible.
		if ( isset( $columns['slug'] ) ) {
			$new = [];

			foreach ( $columns as $key => $label ) {
				$new[ $key ] = $label;

				if ( $key === 'slug' ) {
					$new = array_merge( $new, $insertion );
				}
			}

			return $new;
		}

		// Fallback: append at the end.
		return array_merge( $columns, $insertion );
	}

	/**
	 * Render the "Events" column: the term's event count linked to the filtered
	 * Sugar Calendar events list.
	 *
	 * @since 3.12.0
	 *
	 * @param string $content The custom column output. Default empty.
	 * @param string $column  Name of the column being displayed.
	 * @param int    $term_id Term ID.
	 *
	 * @return string
	 */
	public function render_event_column( $content, $column, $term_id ) { // phpcs:ignore WPForms.NamingConventions.ValidFunctionName.MethodNameInvalid

		if ( $column === 'event' ) {
			$term     = get_term( $term_id );
			$is_valid = $term && ! is_wp_error( $term );
			$count    = $is_valid ? (int) $term->count : 0;

			// The events list filters tags by term ID (validated in
			// Admin\Events\Tables\Base::get_tags()), unlike calendars which filter by slug.
			$url = sugar_calendar_get_admin_url(
				[
					Helpers::get_tags_taxonomy_id() => $is_valid ? $term->term_id : '',
				]
			);

			$content = sprintf(
				'<a href="%s">%s</a>',
				esc_url( $url ),
				number_format_i18n( $count )
			);
		}

		return $content;
	}

	/**
	 * Filter the redirect location after a tag create/update request.
	 *
	 * @since 3.7.0
	 *
	 * @param string      $location Redirect location.
	 * @param WP_Taxonomy $taxonomy Taxonomy of the saved term.
	 *
	 * @return string
	 */
	public function redirect_after_save( $location, $taxonomy ) {

		return $this->get_routing()->redirect_after_save( $location, $taxonomy );
	}

	/**
	 * Edit-link and after-save routing shared with other tag-like taxonomies.
	 *
	 * @since 3.19.0
	 *
	 * @return TermListRouting
	 */
	private function get_routing() {

		return new TermListRouting( Helpers::get_tags_taxonomy_id(), TagEdit::get_url() );
	}
}
