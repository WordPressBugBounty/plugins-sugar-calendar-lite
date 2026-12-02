<?php

namespace Sugar_Calendar\Admin\Pages\Terms;

use WP_Taxonomy;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Runs inside edit-tags.php, after WordPress checked the add/update nonce.

/**
 * Sends a tag-like taxonomy's edit links and saves to its own Edit page.
 *
 * @since 3.19.0
 */
class TermListRouting {

	/**
	 * Taxonomy name.
	 *
	 * @since 3.19.0
	 *
	 * @var string
	 */
	private $taxonomy;

	/**
	 * URL of the Edit page, without the term ID.
	 *
	 * @since 3.19.0
	 *
	 * @var string
	 */
	private $edit_url;

	/**
	 * Constructor.
	 *
	 * @since 3.19.0
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param string $edit_url URL of the Edit page, without the term ID.
	 */
	public function __construct( $taxonomy, $edit_url ) {

		$this->taxonomy = $taxonomy;
		$this->edit_url = $edit_url;
	}

	/**
	 * Register hooks.
	 *
	 * @since 3.19.0
	 */
	public function hooks() {

		add_filter( 'get_edit_term_link', [ $this, 'get_edit_term_link' ], 10, 3 );
		add_filter( 'redirect_term_location', [ $this, 'redirect_after_save' ], 10, 2 );
	}

	/**
	 * Point the taxonomy's edit links to its Edit page.
	 *
	 * @since 3.19.0
	 *
	 * @param string $location Current link location.
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy name.
	 *
	 * @return string
	 */
	public function get_edit_term_link( $location, $term_id, $taxonomy ) {

		return $taxonomy === $this->taxonomy ? add_query_arg( 'tag_id', $term_id, $this->edit_url ) : $location;
	}

	/**
	 * After a create, go to the new term's Edit page; after a failed save, carry the error code.
	 *
	 * @since 3.19.0
	 *
	 * @param string      $location Redirect location.
	 * @param WP_Taxonomy $taxonomy Taxonomy of the saved term.
	 *
	 * @return string
	 */
	public function redirect_after_save( $location, $taxonomy ) {

		if ( $taxonomy->name !== $this->taxonomy || ! $this->is_valid_request_action() ) {
			return $location;
		}

		// Defined in edit-tags.php.
		global $ret;

		$location = TermMessages::prepare_redirect( $location, $ret );

		if ( $this->is_successful_creation( $ret ) ) {
			return $this->get_after_success_redirect_url( $ret['term_id'] );
		}

		return $location;
	}

	/**
	 * Check if the request action is valid.
	 *
	 * @since 3.19.0
	 *
	 * @return bool
	 */
	private function is_valid_request_action() {

		if ( ! isset( $_REQUEST['action'] ) ) {
			return false;
		}

		return in_array( $_REQUEST['action'], [ 'add-tag', 'editedtag' ], true );
	}

	/**
	 * Check if the creation was successful and not an update.
	 *
	 * @since 3.19.0
	 *
	 * @param mixed $ret Value returned from wp_insert_term/wp_update_term.
	 *
	 * @return bool
	 */
	private function is_successful_creation( $ret ) {

		return is_array( $ret )
			&& isset( $_REQUEST['action'], $ret['term_id'] )
			&& $_REQUEST['action'] === 'add-tag';
	}

	/**
	 * The new term's Edit page URL, with the "added" message and the post type kept.
	 *
	 * @since 3.19.0
	 *
	 * @param int $term_id Term ID.
	 *
	 * @return string
	 */
	private function get_after_success_redirect_url( $term_id ) {

		$edit_url   = add_query_arg( 'message', 1, add_query_arg( 'tag_id', $term_id, $this->edit_url ) );
		$post_types = get_taxonomy( $this->taxonomy )->object_type;
		$post_type  = isset( $_REQUEST['post_type'] ) ? sanitize_key( $_REQUEST['post_type'] ) : '';

		if ( $post_types && $post_type !== '' && in_array( $post_type, $post_types, true ) ) {
			$edit_url = add_query_arg( 'post_type', $post_type, $edit_url );
		}

		return $edit_url;
	}
}
