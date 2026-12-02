/* globals jQuery, wp */
( function( $ ) {
	'use strict';

	const SugarCalendar = window.SugarCalendar || {};
	SugarCalendar.Admin = SugarCalendar.Admin || {};

	/**
	 * Saves a term Add form in the background, as WordPress's own Add form does.
	 *
	 * A failed save keeps the typed values in the form and shows why it failed.
	 *
	 * @since 3.19.0
	 */
	SugarCalendar.Admin.TermAdd = {

		/**
		 * Settings localized as `sugarCalendarTermAdd`.
		 *
		 * @since 3.19.0
		 *
		 * @type {Object}
		 */
		settings: {},

		/**
		 * Take over the submit of the Add form.
		 *
		 * @since 3.19.0
		 */
		ready() {
			this.settings = window.sugarCalendarTermAdd || {};

			const $form = $( 'form.sugar-calendar-calendar-form' ).has( 'input[name="action"][value="add-tag"]' );

			$form.on( 'submit', ( event ) => {
				event.preventDefault();
				this.save( $form );
			} );
		},

		/**
		 * Send the form to WordPress's `add-tag` handler.
		 *
		 * @since 3.19.0
		 *
		 * @param {jQuery} $form The Add form.
		 */
		save( $form ) {
			const $submit = $form.find( '[type="submit"]' ).prop( 'disabled', true );

			$.post( this.settings.ajax_url, $form.serialize() )
				.done( ( response ) => this.handle( response, $form, $submit ) )
				.fail( () => this.showError( '', $form, $submit ) );
		},

		/**
		 * Go to the new term, or show why it was not added.
		 *
		 * @since 3.19.0
		 *
		 * @param {Document|string} response WordPress's XML response, or `-1`/`0` when refused.
		 * @param {jQuery}          $form    The Add form.
		 * @param {jQuery}          $submit  Its submit button.
		 */
		handle( response, $form, $submit ) {
			// A refused request (bad nonce or no permission) answers with a bare number.
			if ( typeof response === 'string' ) {
				this.showError( '', $form, $submit );

				return;
			}

			const $response = $( response );
			const $error = $response.find( 'wp_error' );
			const termId = $response.find( 'term_id' ).first().text();

			if ( ! $error.length && termId ) {
				window.location.href = this.settings.success_url.replace( '__ID__', termId );

				return;
			}

			this.showError( this.settings.reasons[ $error.attr( 'code' ) ] || $error.first().text(), $form, $submit );
		},

		/**
		 * Show the error above the form, like the notice of a reloaded page.
		 *
		 * @since 3.19.0
		 *
		 * @param {string} reason  Why it failed, or empty.
		 * @param {jQuery} $form   The Add form.
		 * @param {jQuery} $submit Its submit button.
		 */
		showError( reason, $form, $submit ) {
			const message = reason ? this.settings.failed + ' ' + reason : this.settings.failed;
			const $notice = $( '<div class="notice sugar-calendar-notice notice-error notice is-dismissible sugar-calendar-term-add-error"><p></p></div>' );

			$notice.find( 'p' ).text( message );
			$( '.sugar-calendar-term-add-error' ).remove();
			$form.closest( '.sugar-calendar-admin-content' ).prepend( $notice );

			// Lets WordPress add the dismiss button.
			$( document ).trigger( 'wp-updates-notice-added' );
			wp.a11y.speak( message );

			$submit.prop( 'disabled', false );
			window.scrollTo( 0, 0 );
		},
	};

	window.SugarCalendar = SugarCalendar;

	$( () => SugarCalendar.Admin.TermAdd.ready() );
}( jQuery ) );
