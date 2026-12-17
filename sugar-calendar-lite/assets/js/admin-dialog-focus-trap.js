/**
 * Keeps Tab inside a jquery-confirm dialog, which has no focus trap of its own.
 *
 * @since 3.20.0
 */
( function() {
	'use strict';

	const SugarCalendar = window.SugarCalendar || {};

	SugarCalendar.Admin = SugarCalendar.Admin || {};

	const FOCUSABLE = 'button:not(:disabled), [href], input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"]):not(:disabled)';

	/**
	 * Whether no other dialog sits on top of this one. jquery-confirm appends each dialog to the
	 * end of its container, so the last one in the document is the one the user sees.
	 *
	 * @since 3.20.0
	 *
	 * @param {HTMLElement} box Dialog box element.
	 *
	 * @return {boolean} True when this dialog is the topmost.
	 */
	function isTopmost( box ) {
		const dialogs = box.ownerDocument.querySelectorAll( '.jconfirm' );

		return dialogs.length > 0 && dialogs[ dialogs.length - 1 ].contains( box );
	}

	/**
	 * Move focus to the other end of the dialog when Tab would leave it.
	 *
	 * @since 3.20.0
	 *
	 * @param {KeyboardEvent} event Keydown event.
	 * @param {jQuery}        $box  Dialog box element.
	 */
	function keepTabInside( event, $box ) {
		const box = $box.get( 0 );

		// A dialog opened on top of this one owns Tab until it closes.
		if ( event.key !== 'Tab' || ! box || ! isTopmost( box ) ) {
			return;
		}

		const focusable = $box.find( FOCUSABLE ).filter( ':visible' ).filter( function() {
			return this.getAttribute( 'aria-disabled' ) !== 'true';
		} );
		const first = focusable.get( 0 );
		const last = focusable.get( focusable.length - 1 );
		const active = box.ownerDocument.activeElement;
		let target = null;

		// The box itself holds focus after opening and after a click on plain text; from there,
		// as from anywhere outside the dialog, Tab enters at the first or the last control.
		if ( ! focusable.length ) {
			target = box;
		} else if ( focusable.index( active ) === -1 ) {
			target = event.shiftKey ? last : first;
		} else if ( event.shiftKey && active === first ) {
			target = last;
		} else if ( ! event.shiftKey && active === last ) {
			target = first;
		}

		if ( target ) {
			event.preventDefault();
			target.focus();
		}
	}

	SugarCalendar.Admin.DialogFocusTrap = {

		/**
		 * Trap Tab in a dialog box until the returned function is called.
		 *
		 * Call it from the dialog's onOpenBefore, not onOpen: jquery-confirm fires onOpen from a timer
		 * without checking for an earlier close, so a trap installed there can outlive the dialog.
		 *
		 * @since 3.20.0
		 *
		 * @param {jQuery} $box Dialog box element.
		 *
		 * @return {Function} Releases the trap; call it when the dialog closes.
		 */
		trap( $box ) {
			$box.attr( 'tabindex', '-1' );

			const handler = ( event ) => keepTabInside( event, $box );

			document.addEventListener( 'keydown', handler, true );

			return () => document.removeEventListener( 'keydown', handler, true );
		},
	};

	window.SugarCalendar = SugarCalendar;
}() );
