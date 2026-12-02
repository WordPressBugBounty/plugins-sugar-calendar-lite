/* global sugarCalendarAdminTags, showNotice */

jQuery(document).ready(function ($) {

	const // Search UI selectors.
		$tagsSearchInput = $( '#tag-search-input' )
		$tagsSubmitButton = $( '#search-submit' );

	// Set search placeholder text.
	if ( $tagsSearchInput.length ) {
		$tagsSearchInput.attr( 'placeholder', sugarCalendarAdminTags.searchTagsPlaceholder );
	}

	// Reset search button text.
	if ( $tagsSubmitButton.length ) {
		$tagsSubmitButton.attr( 'value', sugarCalendarAdminTags.searchTagsSubmit );
	}

	const list = document.getElementById( 'the-list' );
	const dialog = sugarCalendarAdminTags.deleteDialog;

	// Without the dialog library, WordPress's own confirm keeps guarding the delete.
	if ( ! list || ! dialog || ! $.confirm || typeof showNotice === 'undefined' ) {
		return;
	}

	/**
	 * Run WordPress's own row delete (tags.js), answering its confirm with yes.
	 *
	 * @param {Element} link The row's Delete link.
	 */
	function deleteTag( link ) {
		const warn = showNotice.warn;

		showNotice.warn = () => true;

		try {
			// jQuery runs the delegated tags.js handler and never follows the link.
			$( link ).trigger( 'click' );
		} finally {
			showNotice.warn = warn;
		}
	}

	// Capture phase, so the dialog opens before tags.js sees the click.
	list.addEventListener( 'click', function( event ) {
		const link = event.target.closest( '.delete-tag' );

		if ( ! link ) {
			return;
		}

		event.preventDefault();
		event.stopPropagation();

		$.confirm( {
			typeAnimated: false,
			draggable: false,
			animateFromElement: false,
			boxWidth: '400px',
			useBootstrap: false,
			type: 'red',
			icon: '"></i><img src="' + dialog.icon_url + '" alt="" width="36" height="36"><i class="',
			title: dialog.title,
			content: dialog.message,
			buttons: {
				confirm: {
					text: dialog.confirm,
					btnClass: 'sugar-calendar-btn sugar-calendar-btn-lg sugar-calendar-btn-red',
					action: () => deleteTag( link ),
				},
				cancel: {
					text: dialog.cancel,
					btnClass: 'sugar-calendar-btn sugar-calendar-btn-lg sugar-calendar-btn-tertiary',
				},
			},
		} );
	}, true );
});
