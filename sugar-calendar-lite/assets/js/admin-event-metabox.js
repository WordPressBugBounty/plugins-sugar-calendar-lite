/* globals jQuery, wp, sugar_calendar_admin_event_meta_box */
( function ( $, settings ) {

	'use strict';

	let SugarCalendar = window.SugarCalendar || {};
	SugarCalendar.Admin = SugarCalendar.Admin || {};

	SugarCalendar.Admin.EventMetabox = {

		/**
		 * Initialize.
		 *
		 * @since 3.0.0
		 * @since 3.8.0 Added Help URL context.
		 */
		init: function ( settings ) {

			this.settings = settings;
			this.$el = $( '.sugar-calendar-event-details-metabox' );
			this.$sectionButtons = $( '.sugar-calendar-metabox__navigation__button', this.$el );
			this.$sections = $( '.sugar-calendar-metabox__section', this.$el );
			this.$startDate = $( '#start_date', this.$el );
			this.$startTimeHour = $( '#start_time_hour', this.$el );
			this.$startTimeMinute = $( '#start_time_minute', this.$el );
			this.$startTimeAmPm = $( '#start_time_am_pm', this.$el );
			this.$startTz = $( '#sugar-calendar_start_tz', this.$el );
			this.$endDate = $( '#end_date', this.$el );
			this.$endTimeHour = $( '#end_time_hour', this.$el );
			this.$endTimeMinute = $( '#end_time_minute', this.$el );
			this.$endTimeAmPm = $( '#end_time_am_pm', this.$el );
			this.$endTz = $( '#sugar-calendar_end_tz', this.$el );
			this.$allDay = $( '#all_day', this.$el );
			this.$timezones = $( '.sugar-calendar-metabox__field-row--time-zone, .event-time-zone, .event-time', this.$el );
			this.$onlineProvider = $( '#online_provider', this.$el );
			this.$customLinkUrl = $( '#custom_link_url', this.$el );
			this.$createMeetingBtn = $( '.sugar-calendar-metabox__create-meeting', this.$el );
			this.$createMeetingError = $( '.sugar-calendar-metabox__create-meeting-error', this.$el );
			this.$onlineDescription = $( '.sugar-calendar-metabox__online-description', this.$el );
			this.onlineDescriptionDefault = this.$onlineDescription.text();
			this.$onlineCreditsError = $( '.sugar-calendar-metabox__online-credits-error', this.$el );
			this.$helpUrl = $( '#sugar-calendar-header-help' );
			this.helpUrl = false;

			const scHelpHref = this.$helpUrl.attr( 'href' );

			if ( scHelpHref && scHelpHref.length > 0 ) {
				try {
					this.helpUrl = new URL( scHelpHref );
				} catch ( error ) {
					this.helpUrl = false;
				}
			}

			// Bind events.
			this.bindEvents();

			// Initialize ChoiceJS dropdowns.
			this.initChoicesJS();

			// Initialize date pickers.
			this.initDatepickers();

			// After the date pickers: their Start handlers fill the End in first.
			this.initEmptyEnd();

			// Block adjustments.
			this.initBlockAdjustments();

			// Set the initial Online-section UI state (meeting block + Create button).
			this.syncOnlineMeetingUI();

			// Guards claim the focus in the order they register, so register them in
			// tab order: when two fields fail on one save, the user lands on the one
			// they reach first. Duration sits above Location.
			this.guardStartDate();
			this.guardEndDate();
			this.guardCustomLink();

			this.confirmEmptyEnd();
		},

		bindEvents: function () {

			this.$sectionButtons.on( 'click', this.onSectionButtonClick.bind( this ) );
			this.$allDay.on( 'change', this.toggleTimezones.bind( this ) );

			this.$el.on( 'click', '.sugar-calendar-metabox__copy', this.onCopyClick.bind( this ) );
			this.$el.on( 'click', '.sugar-calendar-metabox__clear-end', this.clearEnd.bind( this ) );
			this.$onlineProvider.on( 'change', this.syncOnlineMeetingUI.bind( this ) );
			this.$createMeetingBtn.on( 'click', this.onCreateMeetingClick.bind( this ) );

			// Delegated: the meeting card (with its Remove button) is re-inserted
			// after a create, so bind on the container rather than the element.
			this.$el.on( 'click', '.sugar-calendar-metabox__online-card-remove', this.onRemoveMeetingClick.bind( this ) );
		},

		/**
		 * On section button click.
		 *
		 * @since 3.0.0
		 * @since 3.8.0 Update the Help URL's fragment based on the section.
		 *
		 * @param {Event} e Event object.
		 */
		onSectionButtonClick: function ( e ) {

			const $button = $( e.currentTarget );
			const id = $button.attr( 'data-id' );
			const $section = this.$sections.filter( `[data-id=${id}]` );

			this.$sectionButtons.removeClass( 'selected' );
			this.$sections.removeClass( 'selected' );

			$button.addClass( 'selected' );
			$section.addClass( 'selected' );

			if ( this.helpUrl ) {
				if ( sugar_calendar_admin_event_meta_box.help_url[ id ] ) {
					this.helpUrl.hash = sugar_calendar_admin_event_meta_box.help_url[ id ];
				} else {
					this.helpUrl.hash = '';
				}

				// Update the Help URL.
				this.$helpUrl.attr( 'href', this.helpUrl.toString() );
			}
		},

		/**
		 * Copy a read-only field's value to the clipboard and flash "Copied!".
		 *
		 * @since 3.12.0
		 *
		 * @param {Event} e Click event.
		 */
		onCopyClick: function ( e ) {

			e.preventDefault();

			const $button = $( e.currentTarget );
			const field = document.getElementById( $button.attr( 'data-copy-target' ) );

			if ( ! field ) {
				return;
			}

			const flash = () => {
				if ( ! $button.data( 'copyLabel' ) ) {
					$button.data( 'copyLabel', $button.text() );
				}

				if ( $button.data( 'copyTimer' ) ) {
					clearTimeout( $button.data( 'copyTimer' ) );
				}

				$button.text( wp.i18n.__( 'Copied!', 'sugar-calendar-lite' ) );

				$button.data( 'copyTimer', setTimeout( () => {
					$button.text( $button.data( 'copyLabel' ) );
					$button.removeData( 'copyTimer' );
				}, 1500 ) );
			};

			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( field.value ).then( flash, () => {
					field.select();
					document.execCommand( 'copy' );
					flash();
				} );
			} else {
				field.select();
				document.execCommand( 'copy' );
				flash();
			}
		},

		/**
		 * Read the post id, editor-aware (auto-draft id exists before save).
		 *
		 * @since 3.12.0
		 *
		 * @return {number|string}
		 */
		getEditorPostId: function () {

			if (
				this.settings.editor && this.settings.editor.type === 'block'
				&& window.wp && wp.data && wp.data.select( 'core/editor' )
			) {
				return wp.data.select( 'core/editor' ).getCurrentPostId();
			}

			return $( '#post_ID' ).val();
		},

		/**
		 * Read the post title, editor-aware.
		 *
		 * @since 3.12.0
		 *
		 * @return {string}
		 */
		getEditorTitle: function () {

			if (
				this.settings.editor && this.settings.editor.type === 'block'
				&& window.wp && wp.data && wp.data.select( 'core/editor' )
			) {
				return wp.data.select( 'core/editor' ).getEditedPostAttribute( 'title' ) || '';
			}

			return $( '#title' ).val() || '';
		},

		/**
		 * Sync the Online Platform UI to the selected provider:
		 *  - show the existing meeting block only when its provider matches the
		 *    current selection (hide it for None or any other provider);
		 *  - show the Create-Meeting button only for a creatable provider that has
		 *    no matching meeting block.
		 *
		 * Hiding the block is a non-destructive, pre-save affordance: the block (and
		 * its meeting meta) stay in the DOM, so re-selecting the provider restores
		 * it with no data loss. The save path (EventMeetingManager) still owns the
		 * destructive None-on-save removal.
		 *
		 * @since 3.12.0
		 */
		syncOnlineMeetingUI: function () {

			if ( ! this.$onlineProvider || ! this.$onlineProvider.length ) {
				return;
			}

			const $opt = this.$onlineProvider.find( 'option:selected' );
			const slug = this.$onlineProvider.val();
			const $meeting = this.$el.find( '.sugar-calendar-metabox__online-meeting' );
			const $custom = this.$el.find( '.sugar-calendar-metabox__online-custom' );
			const $visibility = this.$el.find( '.sugar-calendar-metabox__field-row--online-visibility' );

			// The provider block belongs to a specific provider (data-provider).
			// Show it only when that provider is the current selection.
			const matches = $meeting.length > 0 && !! slug && slug === String( $meeting.data( 'provider' ) );
			const isCustom = slug === 'custom';

			$meeting.toggle( matches );

			// Custom Link shows the editable Event Link field instead of a card.
			$custom.toggle( isCustom );

			// Disable it while another provider is selected, not just hide it.
			// Constraint validation ignores CSS, so a stale malformed value in this
			// type=url field blocks the whole form, and the browser cannot focus a
			// hidden control to say why: the save dies with no message and no field
			// marked. Disabled bars it from validation and from submission, which
			// matches the server, where the value is ignored unless the provider is
			// custom. The value stays in the DOM, so switching back restores it.
			this.$customLinkUrl.prop( 'disabled', ! isCustom );

			// "Show to" is shared: visible when a provider meeting is shown OR
			// Custom Link is selected.
			$visibility.toggle( matches || isCustom );

			// The selected provider being out of credits drives the invalid field
			// state (red border + credits message) and hides the Create link. The
			// server flags an option only while its credits read is under five
			// minutes old; track it here so switching the dropdown updates the
			// state without a reload.
			const outOfCredits = $opt.attr( 'data-out-of-credits' ) === '1';

			this.$onlineProvider.toggleClass( 'sugar-calendar-metabox__online-provider--invalid', outOfCredits );

			if ( this.$onlineCreditsError && this.$onlineCreditsError.length ) {
				this.$onlineCreditsError.toggle( outOfCredits );
			}

			if ( ! this.$createMeetingBtn || ! this.$createMeetingBtn.length ) {
				return;
			}

			const creatable = slug && slug !== '' && ! isCustom && ! $opt.prop( 'disabled' ) && ! outOfCredits;

			this.$createMeetingError.hide().text( '' );

			if ( creatable && ! matches ) {
				this.$createMeetingBtn
					.text( wp.i18n.sprintf( wp.i18n.__( 'Create %s Meeting', 'sugar-calendar-lite' ), $opt.text().trim() ) )
					.show();

				if ( this.$onlineDescription && this.$onlineDescription.length ) {
					this.$onlineDescription
						.text( wp.i18n.sprintf( wp.i18n.__( 'Click on create link, to generate the %s meeting for this event.', 'sugar-calendar-lite' ), $opt.text().trim() ) )
						.show();
				}
			} else {
				this.$createMeetingBtn.hide();

				if ( this.$onlineDescription && this.$onlineDescription.length ) {
					if ( outOfCredits ) {
						// Out-of-credits: Figma shows only the red credits message.
						this.$onlineDescription.hide();
					} else {
						this.$onlineDescription.text( this.onlineDescriptionDefault ).show();
					}
				}
			}
		},

		/**
		 * Create the meeting via AJAX, then inject the returned card in place.
		 *
		 * @since 3.12.0
		 * @since 3.16.0 Removes the previous meeting card before inserting the new one.
		 *
		 * @param {Event} e Click event.
		 */
		onCreateMeetingClick: function ( e ) {

			e.preventDefault();

			// Guard against double-submit: pointer-events:none (is-busy) blocks a
			// second mouse click, but a keyboard user can still re-activate the
			// focused link with Enter while the create request is in flight.
			if ( this.$createMeetingBtn.hasClass( 'is-busy' ) ) {
				return;
			}

			const title = this.getEditorTitle();
			const postId = this.getEditorPostId();
			const provider = this.$onlineProvider.val();
			const cfg = this.settings.create_meeting || {};

			if ( ! title || ! this.$startDate.val() ) {
				this.$createMeetingError
					.text( wp.i18n.__( 'Add a title and start date/time before creating the meeting.', 'sugar-calendar-lite' ) )
					.show();
				return;
			}

			const $btn = this.$createMeetingBtn;
			const providerName = this.$onlineProvider.find( 'option:selected' ).text().trim();

			// Hide the link and drop a full-width loading card into the slot the
			// finished meeting card will occupy (right after the Online row).
			$btn.addClass( 'is-busy' ).hide();
			this.$createMeetingError.hide().text( '' );

			const $loadingCard = $(
				'<div class="sugar-calendar-metabox__online-loading" role="status" aria-live="polite">' +
					'<span class="sugar-calendar-metabox__online-loading-spinner" aria-hidden="true">' +
						'<svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">' +
							'<path d="M2 18C2 26.8366 9.16344 34 18 34C26.8366 34 34 26.8366 34 18C34 9.16344 26.8366 2 18 2C9.16345 2 2 9.16344 2 18Z" stroke="#DCDCDE" stroke-width="4"/>' +
							'<path fill-rule="evenodd" clip-rule="evenodd" d="M31.8987 9.71298C32.8889 9.29268 34.0323 9.75465 34.4526 10.7448C36.3434 15.1993 36.536 20.3815 34.579 25.2253C34.176 26.2227 33.0408 26.7045 32.0435 26.3016C31.0461 25.8986 30.5643 24.7634 30.9672 23.7661C32.5217 19.9187 32.3705 15.8092 30.8669 12.2669C30.4466 11.2767 30.9085 10.1333 31.8987 9.71298Z" fill="#C3C4C7"/>' +
						'</svg>' +
					'</span>' +
					'<span class="sugar-calendar-metabox__online-loading-text"></span>' +
				'</div>'
			);

			$loadingCard.find( '.sugar-calendar-metabox__online-loading-text' ).text(
				wp.i18n.sprintf(
					// translators: %s is the online meeting provider name, e.g. "Zoom".
					wp.i18n.__( 'Creating %s Meeting…', 'sugar-calendar-lite' ),
					providerName
				)
			);

			this.$onlineProvider
				.closest( '.sugar-calendar-metabox__field-row' )
				.after( $loadingCard );

			const showError = ( msg, linkUrl, linkText ) => {
				$loadingCard.remove();
				$btn.removeClass( 'is-busy' ).show();

				const $err = this.$createMeetingError.empty();

				// Build with the DOM API so the (server-controlled) URL/text can
				// never inject markup — the anchor is rendered, not the string.
				$err.append(
					document.createTextNode(
						msg || wp.i18n.__( 'Couldn’t create the meeting — try again.', 'sugar-calendar-lite' )
					)
				);

				if ( linkUrl ) {
					$err
						.append( ' ' )
						.append(
							$( '<a>' )
								.attr( 'href', linkUrl )
								.text( linkText || wp.i18n.__( 'Connect', 'sugar-calendar-lite' ) )
						);
				}

				$err.show();
			};

			// All metabox fields by name (start/end/tz/all_day/online_provider…),
			// plus the action/nonce/post id/provider/title.
			const data = this.$el.find( ':input' ).serialize()
				+ '&action=' + encodeURIComponent( cfg.action )
				+ '&nonce=' + encodeURIComponent( cfg.nonce )
				+ '&post_id=' + encodeURIComponent( postId )
				+ '&provider=' + encodeURIComponent( provider )
				+ '&title=' + encodeURIComponent( title );

			$.post( window.ajaxurl, data )
				.done( ( resp ) => {

					if ( ! resp || ! resp.success || ! resp.data ) {
						const data = ( resp && resp.data ) || {};
						showError( data.message, data.settings_url, data.settings_text );
						return;
					}

					// Swap the loading card for the real meeting card in the same
					// slot; the link stays hidden (a meeting now exists).
					$loadingCard.remove();
					$btn.removeClass( 'is-busy' );

					// A provider switch leaves the old card in place; only one meeting card may show.
					this.$el
						.find( '.sugar-calendar-metabox__online-meeting' )
						.remove();

					this.$onlineProvider
						.closest( '.sugar-calendar-metabox__field-row' )
						.after( resp.data.card_html );

					// syncOnlineMeetingUI owns the Online-section UI state; run it now
					// that a meeting block exists so the Create button stays hidden and
					// the description reverts from the "click to generate" prompt.
					this.syncOnlineMeetingUI();

					if ( resp.data.nonce ) {
						this.settings.create_meeting.nonce = resp.data.nonce;
					}

					// Classic: reflect the now-real post in the URL so a manual
					// reload keeps editing the same event.
					const isBlock = this.settings.editor && this.settings.editor.type === 'block';

					if ( ! isBlock && resp.data.post_id ) {
						window.history.replaceState( {}, '', 'post.php?post=' + resp.data.post_id + '&action=edit' );
					}
				} )
				.fail( () => showError() );
		},

		/**
		 * Remove the meeting: confirm, then delete via AJAX and revert the Online
		 * dropdown to None. Editor-agnostic (Classic + Block), no reload.
		 *
		 * @since 3.12.0
		 *
		 * @param {Event} e Click event.
		 */
		onRemoveMeetingClick: function ( e ) {

			e.preventDefault();

			const $btn = $( e.currentTarget );

			// Guard against a double-submit while a request is in flight.
			if ( $btn.hasClass( 'is-busy' ) ) {
				return;
			}

			const providerName = $btn.data( 'providerName' ) || wp.i18n.__( 'online', 'sugar-calendar-lite' );

			const title = wp.i18n.sprintf(
				// translators: %s is the online meeting provider name, e.g. "Zoom".
				wp.i18n.__( 'Remove %s meeting?', 'sugar-calendar-lite' ),
				providerName
			);
			const message = wp.i18n.sprintf(
				// translators: %s is the online meeting provider name, e.g. "Zoom".
				wp.i18n.__( 'This deletes the meeting from %s and switches this event’s online location to None. Existing link will no longer work.', 'sugar-calendar-lite' ),
				providerName
			);

			const doRemove = () => this.removeMeeting( $btn );

			// jQuery-Confirm renders `icon` inside `<i class="…"></i>`; closing that
			// tag, inserting the SVG, and reopening it swaps in the image — the same
			// injection the Zoom disconnect modal uses.
			const iconUrl = ( this.settings.remove_meeting || {} ).icon_url;
			const icon = iconUrl
				? '"></i><img src="' + iconUrl + '" alt="" width="36" height="36"><i class="'
				: '';

			// Styled danger-zone modal (same jQuery-Confirm dialog the Zoom
			// disconnect uses). Fall back to the native confirm if it isn't loaded.
			if ( $.confirm ) {
				$.confirm( {
					typeAnimated:       false,
					draggable:          false,
					animateFromElement: false,
					boxWidth:           '400px',
					useBootstrap:       false,
					type:               'red',
					// This bundled jQuery-Confirm has no `boxClass` option (and
					// `columnClass` needs useBootstrap). Add the scoping class to the
					// dialog box directly so the modal-specific CSS can target it.
					onOpenBefore: function () {
						this.$jconfirmBox.addClass( 'sugar-calendar-online-remove-confirm' );
					},
					icon,
					title,
					content:            message,
					buttons: {
						confirm: {
							text:     wp.i18n.__( 'Remove', 'sugar-calendar-lite' ),
							btnClass: 'sugar-calendar-btn sugar-calendar-btn-lg sugar-calendar-btn-red',
							action:   doRemove,
						},
						cancel: {
							text:     wp.i18n.__( 'Cancel', 'sugar-calendar-lite' ),
							btnClass: 'sugar-calendar-btn sugar-calendar-btn-lg',
						},
					},
				} );
			} else if ( window.confirm( message ) ) { // eslint-disable-line no-alert
				doRemove();
			}
		},

		/**
		 * POST the remove request, then drop the card and reset the dropdown.
		 *
		 * @since 3.12.0
		 *
		 * @param {jQuery} $btn The clicked Remove button.
		 */
		removeMeeting: function ( $btn ) {

			const cfg = this.settings.remove_meeting || {};
			const postId = this.getEditorPostId();

			$btn.addClass( 'is-busy' );

			const data = {
				action:  cfg.action,
				nonce:   cfg.nonce,
				post_id: postId,
			};

			$.post( window.ajaxurl, data )
				.done( ( resp ) => {

					if ( ! resp || ! resp.success ) {
						$btn.removeClass( 'is-busy' );
						window.alert( // eslint-disable-line no-alert
							( resp && resp.data && resp.data.message ) ||
							wp.i18n.__( 'Couldn’t remove the meeting — try again.', 'sugar-calendar-lite' )
						);
						return;
					}

					if ( resp.data && resp.data.nonce ) {
						this.settings.remove_meeting.nonce = resp.data.nonce;
					}

					// Drop the whole meeting block and revert the Online dropdown to
					// None. syncOnlineMeetingUI (bound to change) then restores the
					// default section state.
					$btn.closest( '.sugar-calendar-metabox__online-meeting' ).remove();
					this.$onlineProvider.val( '' ).trigger( 'change' );
				} )
				.fail( () => {
					$btn.removeClass( 'is-busy' );
					window.alert( // eslint-disable-line no-alert
						wp.i18n.__( 'Couldn’t remove the meeting — try again.', 'sugar-calendar-lite' )
					);
				} );
		},

		initChoicesJS: function () {

			const position = this.isBlockEditor() ? 'bottom' : 'auto';

			$( '.choicesjs-select', this.$el ).each( ( i, el ) => {
				new Choices( el, {
					itemSelectText: '',
					allowHTML: true,
					position: position,
				} );
			} );
		},

		/**
		 * Whether the block editor is rendering this screen.
		 *
		 * @since 3.13.0
		 *
		 * @return {boolean} True in the block editor.
		 */
		isBlockEditor: function () {

			return document.body.classList.contains( 'block-editor-page' );
		},

		initDatepickers: function () {

			$( '[data-datepicker]', this.$el ).datepicker( {
				dateFormat: 'yy-mm-dd',
				firstDay: this.settings.start_of_week,
				beforeShow: ( input ) => {

					// FieldError sets this while it focuses a field to report an error.
					// The panel would open directly on top of the message it just wrote.
					if ( $( input ).data( 'scFieldErrorRevealing' ) ) {

						// The field keeps the focus afterwards, and the picker only
						// binds to `focus`, so clicking it fires nothing and the panel
						// stays shut until the user blurs and comes back. Open it on
						// that click instead.
						$( input )
							.off( '.scDatepickerReopen' )
							.one( 'click.scDatepickerReopen', function () {
								$( this ).datepicker( 'show' );
							} );

						return false;
					}

					$( '#ui-datepicker-div' )
						.removeClass( 'ui-datepicker' )
						.addClass( 'sugar-calendar-datepicker' );
				}
			} );

			// Set the end date min date to the start date.
			// Set the end date to the start date if it is empty.
			this.$startDate.on( 'change', () => {

				if ( this.endLeftEmpty ) {
					return;
				}

				const // Get start and end date time for comparison.
					startDateTime = this.getEventDateTime(
						this.$startDate,
						this.$startTimeHour,
						this.$startTimeMinute,
						this.$startTimeAmPm,
						this.$startTz
					),
					endDateTime = this.getEventDateTime(
						this.$endDate,
						this.$endTimeHour,
						this.$endTimeMinute,
						this.$endTimeAmPm,
						this.$endTz
					);

				if (
					this.$endDate.val() === ''
					||
					endDateTime.isBefore( startDateTime )
				) {
					this.$endDate.datepicker( 'setDate', this.$startDate.val() );
				}
			} );

			// Time adjustment for start and end time hour fields.
			this.$startTimeHour.on( 'change', () => {
				if ( this.endLeftEmpty ) {
					return;
				}

				this.adjustTime( this.$startTimeHour, this.$endTimeHour, 1 );
			} );
			this.$endTimeHour.on( 'change', () => this.adjustTime( this.$endTimeHour, this.$startTimeHour, -1 ) );

			// Set end time minute to start time minute if it is empty.
			this.$startTimeMinute.on( 'change', () => {

				if ( this.endLeftEmpty || this.$endTimeMinute.val() !== '' ) {
					return;
				}

				this.$endTimeMinute.val( this.$startTimeMinute.val() );
			} );

			// Set end time am/pm to start time am/pm if it is empty.
			this.$startTimeAmPm.on( 'change', () => {

				if ( this.endLeftEmpty || this.$endTimeAmPm.val() !== '' ) {
					return;
				}

				this.$endTimeAmPm.val( this.$startTimeAmPm.val() );
			} );

			// Set the start date to the end date if it is empty.
			// Set the start date max date to the end date.
			this.$endDate.on( 'change', () => {

				// A cleared end means no end time. getEventDateTime() would read it as today and move the start.
				if ( this.$endDate.val() === '' ) {
					return;
				}

				const // Get start and end date time for comparison.
					startDateTime = this.getEventDateTime(
						this.$startDate,
						this.$startTimeHour,
						this.$startTimeMinute,
						this.$startTimeAmPm,
						this.$startTz
					),
					endDateTime = this.getEventDateTime(
						this.$endDate,
						this.$endTimeHour,
						this.$endTimeMinute,
						this.$endTimeAmPm,
						this.$endTz
					);

				if (
					this.$startDate.val() === ''
					||
					endDateTime.isBefore( startDateTime )
				) {
					this.$startDate.datepicker( 'setDate', this.$endDate.val() );
				}
			} );

			// Set start time minute to end time minute if it is empty.
			this.$endTimeMinute.on( 'change', () => {

				if ( this.$startTimeMinute.val() !== '' ) {
					return;
				}

				this.$startTimeMinute.val( this.$endTimeMinute.val() );
			} );

			// Set start time am/pm to end time am/pm if it is empty.
			this.$endTimeAmPm.on( 'change', () => {

				if ( this.$startTimeAmPm.val() !== '' ) {
					return;
				}

				this.$startTimeAmPm.val( this.$endTimeAmPm.val() );
			} );

		},

		getDate: function ( date ) {
			try {
				date = $.datepicker.parseDate( 'yy-mm-dd', date );
			} catch ( error ) {
				date = null;
			}

			return date;
		},

		toggleTimezones: function () {

			const checked = this.$allDay.prop( 'checked' );

			if ( checked ) {
				this.$timezones.hide();
			} else {
				this.$timezones.show();
			}
		},

		/**
		 * Adjust the target time based on the source time and increment.
		 *
		 * @since 3.3.0
		 *
		 * @param {jQuery} sourceElement
		 * @param {jQuery} targetElement
		 * @param {int} increment
		 *
		 * @return {void}
		 */
		adjustTime( sourceElement, targetElement, increment ) {

			// If the target time hour is already set, exit.
			if ( targetElement.val() !== '' ) {
				return;
			}

			const clockType = parseInt( sugar_calendar_admin_event_meta_box.clock_type, 10 );
			const sourceHour = parseInt( sourceElement.val(), 10 );

			// Calculate the new hour, adjusting by increment and clock type.
			let newHour = ( sourceHour + increment + clockType ) % clockType;

			// Correction for 12-hour format where 0 should be 12.
			if ( clockType === 12 && newHour === 0 ) {
				newHour = 12;
			}

			targetElement.val(
				newHour.toString().padStart( 2, '0' )
			);
		},

		/**
		 * Check if start and end date is valid.
		 *
		 * @since 3.3.0
		 * @since 3.19.0 With Optional End Time on, an end equal to the start is valid.
		 *
		 * @return {boolean}
		 */
		isStartEndInvalid: function () {

			// If settings timezone type is multi but value of start and end timezone is different, return false.
			if (
				this.settings.timezone_type === 'multi'
				&&
				this.$startTz.val() !== this.$endTz.val()
			) {
				return false;
			}

			const // Get start and end date time for comparison.
				startDateTime = this.getEventDateTime(
					this.$startDate,
					this.$startTimeHour,
					this.$startTimeMinute,
					this.$startTimeAmPm,
					this.$startTz
				),
				endDateTime = this.getEventDateTime(
					this.$endDate,
					this.$endTimeHour,
					this.$endTimeMinute,
					this.$endTimeAmPm,
					this.$endTz.length > 0 ? this.$endTz : this.$startTz
				);

			// With Optional End Time on, an end equal to the start is an event with no end time.
			if ( this.settings.optional_end_time ) {
				return endDateTime.isBefore( startDateTime );
			}

			return endDateTime.isBefore( startDateTime ) || endDateTime.isSame( startDateTime );
		},

		/**
		 * Require a usable link when Online is set to Custom Link.
		 *
		 * `native: true` because the field is type=url: the browser rejects a
		 * malformed value before the submit event fires, so the guard needs the
		 * `invalid` hook as well as the submit hook.
		 *
		 * @since 3.14.0
		 *
		 * @return {void}
		 */
		guardCustomLink: function () {

			SugarCalendar.Admin.FieldError.guard( {
				field: this.$customLinkUrl,
				watch: {
					provider: this.$onlineProvider,
				},
				native: true,
				validate: ( $field, watched ) => {

					if ( watched.provider.val() !== 'custom' ) {
						return '';
					}

					if ( $.trim( $field.val() || '' ) === '' ) {
						return 'empty';
					}

					// Reading .validity is side-effect free. checkValidity() would fire
					// the invalid event, re-entering the guard's own handler.
					return $field[0].validity.valid ? '' : 'invalid';
				},
				message: {
					empty: wp.i18n.__( 'Please add an event link', 'sugar-calendar-lite' ),
					invalid: wp.i18n.__( 'Please enter a valid URL, for example https://example.com', 'sugar-calendar-lite' ),
				},
				notice: wp.i18n.__( 'The event link is incomplete. Please review the Location tab before saving.', 'sugar-calendar-lite' ),
			} );
		},

		/**
		 * Require a start date, and a start time unless the event runs all day.
		 *
		 * Its own guard rather than a branch of the end-date one, so an unfilled
		 * start marks the start field instead of reddening a perfectly good end.
		 *
		 * @since 3.14.0
		 *
		 * @return {void}
		 */
		guardStartDate: function () {

			SugarCalendar.Admin.FieldError.guard( {
				field: this.$startDate
					.add( this.$startTimeHour )
					.add( this.$startTimeMinute )
					.add( this.$startTimeAmPm ),
				watch: {
					allDay: this.$allDay,
				},
				validate: ( $field, watched ) => {

					const allDay = watched.allDay.prop( 'checked' );

					if ( ! this.hasIncompleteDate( this.$startDate, this.$startTimeHour, allDay ) ) {
						return '';
					}

					return allDay ? 'incompleteDate' : 'incomplete';
				},
				message: {
					incomplete: wp.i18n.__( 'Please add a start date and time', 'sugar-calendar-lite' ),
					incompleteDate: wp.i18n.__( 'Please add a start date', 'sugar-calendar-lite' ),
				},
				notice: wp.i18n.__( 'The start of this event is incomplete. Please review the Duration tab before saving.', 'sugar-calendar-lite' ),
			} );
		},

		/**
		 * Require a complete end that doesn't come before the start, or no end at all.
		 *
		 * @since 3.14.0
		 * @since 3.19.0 With Optional End Time on, an empty end is valid.
		 *
		 * @return {void}
		 */
		guardEndDate: function () {

			// One banner covers both ways the end can be unfinished; only the
			// out-of-order case needs its own.
			const incompleteNotice = wp.i18n.__( 'The end of this event is incomplete. Please review the Duration tab before saving.', 'sugar-calendar-lite' );

			SugarCalendar.Admin.FieldError.guard( {
				field: this.$endDate
					.add( this.$endTimeHour )
					.add( this.$endTimeMinute )
					.add( this.$endTimeAmPm ),
				watch: {
					startDate: this.$startDate,
					startHour: this.$startTimeHour,
					startMinute: this.$startTimeMinute,
					startAmPm: this.$startTimeAmPm,
					allDay: this.$allDay,
					// isStartEndInvalid() reads both zones, and in multi-timezone mode
					// changing one flips the result on its own.
					startTz: this.$startTz,
					endTz: this.$endTz,
				},
				validate: ( $field, watched ) => {

					const allDay = watched.allDay.prop( 'checked' );

					// With Optional End Time on, the save stores the start as the end.
					if ( this.settings.optional_end_time && this.hasNoEnd() ) {
						return '';
					}

					if ( this.hasIncompleteDate( this.$endDate, this.$endTimeHour, allDay ) ) {
						return allDay ? 'incompleteDate' : 'incomplete';
					}

					// An all-day pair carries no times to order, and getEventDateTime()
					// would default both to 01:00 and read as zero-length.
					if ( allDay ) {
						return '';
					}

					// Comparing against a start that isn't filled in yet says nothing,
					// and the start guard already has that field marked.
					if ( this.hasIncompleteDate( this.$startDate, this.$startTimeHour, allDay ) ) {
						return '';
					}

					return this.isStartEndInvalid() ? 'range' : '';
				},
				message: {
					incomplete: wp.i18n.__( 'Please add an end date and time', 'sugar-calendar-lite' ),
					incompleteDate: wp.i18n.__( 'Please add an end date', 'sugar-calendar-lite' ),
					range: wp.i18n.__( 'End date and time cannot be before the start date and time.', 'sugar-calendar-lite' ),
				},
				notice: {
					incomplete: incompleteNotice,
					incompleteDate: incompleteNotice,
					range: wp.i18n.__( 'End date and time cannot be before the start date and time.', 'sugar-calendar-lite' ),
				},
				// An impossible span is worth flagging as it happens; an unfinished one is not.
				immediate: [ 'range' ],
			} );
		},

		/**
		 * Whether one end of the event is still missing a field the user has to fill.
		 *
		 * getEventDateTime() fills a blank with today at 01:00, so an unfinished pair
		 * compares as a zero-length event. Ask about the fields instead. Minutes and
		 * AM/PM are excluded: the hour handlers fill them in.
		 *
		 * @since 3.14.0
		 *
		 * @param {jQuery}  $date  That end's date input.
		 * @param {jQuery}  $hour  That end's hour dropdown.
		 * @param {boolean} allDay Whether All Day is on, which hides the time fields.
		 *
		 * @return {boolean} True while the date, or an hour the event needs, is blank.
		 */
		hasIncompleteDate: function ( $date, $hour, allDay ) {

			return ! $date.val()
				|| ( ! allDay && ! $hour.val() );
		},

		/**
		 * Whether the End date is blank, so the event has no end date and time.
		 *
		 * An End time left without a date is ignored, as EventDateTimeRequest::has_end() does.
		 *
		 * @since 3.19.0
		 *
		 * @return {boolean} True when the end date is blank.
		 */
		hasNoEnd() {
			return ! this.$endDate.val();
		},

		/**
		 * Empty every End field, so the event saves with no end time.
		 *
		 * The change events let the End guard and the date handlers see the cleared values.
		 *
		 * @since 3.19.0
		 */
		clearEnd() {
			const $fields = this.$endDate
				.add( this.$endTimeHour )
				.add( this.$endTimeMinute )
				.add( this.$endTimeAmPm );

			this.$endDate.datepicker( 'setDate', null );
			$fields.val( '' ).trigger( 'change' );
		},

		/**
		 * Track an End left empty on purpose, and keep the End hint in step.
		 *
		 * Only End changes move `endLeftEmpty`: the Start handlers read it to leave
		 * such an End alone, so the Start change they handle must not flip it first.
		 * An event that opens with no end time counts as already confirmed.
		 *
		 * @since 3.19.0
		 */
		initEmptyEnd() {
			this.endLeftEmpty = this.isEndLeftEmpty();
			this.noEndConfirmed = this.endLeftEmpty;

			this.$endDate
				.add( this.$endTimeHour )
				.add( this.$endTimeMinute )
				.on( 'change', () => {
					this.endLeftEmpty = this.isEndLeftEmpty();

					if ( ! this.hasNoEnd() ) {
						this.noEndConfirmed = false;
					}
				} );

			this.$endHints = $( '.sugar-calendar-metabox__end-hint', this.$el );

			if ( this.$endHints.length === 0 ) {
				return;
			}

			this.$startDate
				.add( this.$startTimeHour )
				.add( this.$startTimeMinute )
				.add( this.$endDate )
				.add( this.$endTimeHour )
				.add( this.$endTimeMinute )
				.add( this.$allDay )
				.on( 'change', this.syncEndHint.bind( this ) );

			this.syncEndHint();
		},

		/**
		 * Show the End hint that fits the End, or none while the End is filled in.
		 *
		 * @since 3.19.0
		 */
		syncEndHint() {
			this.$endHints
				.prop( 'hidden', true )
				.filter( `[data-end-hint="${ this.getEndHintState() }"]` )
				.prop( 'hidden', false );
		},

		/**
		 * Which End hint to show: "none" for an empty End, "allday" for an empty End on an
		 * all-day event, "partial" for an End date with no time.
		 *
		 * No hint before the Start is set, so a new event opens without one.
		 *
		 * @since 3.19.0
		 *
		 * @return {string} "none", "allday", "partial", or an empty string for no hint.
		 */
		getEndHintState() {
			const allDay = this.$allDay.prop( 'checked' );

			if ( this.hasIncompleteDate( this.$startDate, this.$startTimeHour, allDay ) ) {
				return '';
			}

			if ( this.hasNoEnd() ) {
				return allDay ? 'allday' : 'none';
			}

			if ( allDay ) {
				return '';
			}

			return this.hasIncompleteDate( this.$endDate, this.$endTimeHour, false ) ? 'partial' : '';
		},

		/**
		 * Whether the End is empty while the Start is set: an event with no end time.
		 *
		 * @since 3.19.0
		 *
		 * @return {boolean} True when every End field is blank and the Start is complete.
		 */
		isEndLeftEmpty() {
			if ( ! this.settings.optional_end_time || ! this.hasNoEnd() ) {
				return false;
			}

			return ! this.hasIncompleteDate( this.$startDate, this.$startTimeHour, this.$allDay.prop( 'checked' ) );
		},

		/**
		 * Whether a save should stop for the "Save without an end date and time?" dialog.
		 *
		 * Not while a FieldError guard is blocking: that guard's message shows instead.
		 *
		 * @since 3.19.0
		 *
		 * @return {boolean} True for a timed event whose End was emptied on this visit.
		 */
		mustConfirmEmptyEnd() {
			return this.isEndLeftEmpty() &&
				! this.noEndConfirmed &&
				! this.$allDay.prop( 'checked' ) &&
				! SugarCalendar.Admin.FieldError.isBlocking();
		},

		/**
		 * Ask before saving a timed event whose End was emptied on this visit.
		 *
		 * A warning rather than a FieldError guard: the save goes ahead once the user confirms.
		 *
		 * @since 3.19.0
		 */
		confirmEmptyEnd() {
			if ( ! this.settings.optional_end_time ) {
				return;
			}

			// Classic. Preview submits through jQuery with no submitter, and is let through.
			$( '#post' ).on( 'submit', ( e ) => {
				const submitter = e.originalEvent && e.originalEvent.submitter;

				if ( ! submitter || ! this.mustConfirmEmptyEnd() ) {
					return;
				}

				e.preventDefault();
				SugarCalendar.Admin.FieldError.unlockClassicSubmit();
				this.askEmptyEnd( () => submitter.click() );
			} );

			if ( SugarCalendar.Admin.FieldError.canUseEditorStore() ) {
				this.confirmEmptyEndInBlockEditor();
			}
		},

		/**
		 * Block editor: stop the save click or shortcut for the dialog.
		 *
		 * Capture phase on `document`, ahead of the editor's own handler, like the FieldError guards.
		 *
		 * @since 3.19.0
		 */
		confirmEmptyEndInBlockEditor() {
			document.addEventListener( 'click', ( e ) => {
				const control = e.target.closest && e.target.closest( SugarCalendar.Admin.FieldError.saveControls );

				if ( ! control || ! this.mustConfirmEmptyEnd() ) {
					return;
				}

				e.preventDefault();
				e.stopImmediatePropagation();
				this.askEmptyEnd( () => control.click() );
			}, true );

			document.addEventListener( 'keydown', ( e ) => {
				if ( e.key !== 's' || ! ( e.metaKey || e.ctrlKey ) || ! this.mustConfirmEmptyEnd() ) {
					return;
				}

				e.preventDefault();
				e.stopImmediatePropagation();
				this.askEmptyEnd( () => wp.data.dispatch( 'core/editor' ).savePost() );
			}, true );
		},

		/**
		 * The "Save without an end date and time?" dialog.
		 *
		 * @since 3.19.0
		 *
		 * @param {Function} save Repeats the save the dialog interrupted.
		 */
		askEmptyEnd( save ) {
			// Event::enqueue_assets() loads jQuery-Confirm on every event editor screen.
			$.confirm( {
				type: 'orange',
				useBootstrap: false,
				boxWidth: '400px',
				typeAnimated: false,
				draggable: false,
				animateFromElement: false,
				// This jQuery-Confirm has no `boxClass`; scope the left-aligned layout here.
				onOpenBefore() {
					this.$jconfirmBox.addClass( 'sugar-calendar-no-end-confirm' );
				},
				title: wp.i18n.__( 'Save without an end date and time?', 'sugar-calendar-lite' ),
				content: wp.i18n.__( 'Visitors will see only the start date and time.', 'sugar-calendar-lite' ),
				buttons: {
					confirm: {
						text: wp.i18n.__( 'Save', 'sugar-calendar-lite' ),
						btnClass: 'sugar-calendar-btn sugar-calendar-btn-lg sugar-calendar-btn-primary',
						action: () => {
							this.noEndConfirmed = true;
							save();
						},
					},
					cancel: {
						text: wp.i18n.__( 'Cancel', 'sugar-calendar-lite' ),
						btnClass: 'sugar-calendar-btn sugar-calendar-btn-lg',
						action: () => this.revealEnd(),
					},
				},
			} );
		},

		/**
		 * Switch to the Duration tab and put the caret in the End date.
		 *
		 * @since 3.19.0
		 */
		revealEnd() {
			SugarCalendar.Admin.FieldError.revealTab( this.$endDate );
			this.$endDate.trigger( 'focus' );
		},

		/**
		 * Get event date and time currently set based on provided elements, with defaults.
		 *
		 * @since 3.3.0
		 *
		 * @param {jQuery} dateElement - The jQuery element for the date input (optional).
		 * @param {jQuery} hourElement - The jQuery element for the hour input (optional).
		 * @param {jQuery} minuteElement - The jQuery element for the minute input (optional).
		 * @param {jQuery} ampmElement - The jQuery element for the AM/PM input (optional for 24-hour format).
		 * @param {jQuery} tzElement - The jQuery element for the timezone input (optional).
		 *
		 * @return {Date} - A moment.js date object.
		 */
		getEventDateTime: function ( dateElement, hourElement, minuteElement, ampmElement, tzElement ) {

			const clockType = sugar_calendar_admin_event_meta_box.clock_type;
			const defaultDate = moment().format( 'YYYY-MM-DD' );

			// Check if elements are provided and get their values, or set defaults
			const date = ( dateElement && dateElement.val() ) || defaultDate;
			const hour = ( hourElement && hourElement.val() ) || '01';
			const minute = ( minuteElement && minuteElement.val() ) || '00';
			const ampm = ( clockType === '12' && ampmElement ) ? ( ampmElement.val() || 'AM' ) : '';
			const timezone = ( tzElement && tzElement.val() ) || '';

			// Return the moment.js date object.
			return this.createMomentObject( date, hour, minute, ampm, clockType, timezone );
		},

		/**
		 * Create a moment.js date object based on provided date and time values.
		 *
		 * @param {String} date - The date string in YYYY-MM-DD format.
		 * @param {String} hour - The hour string in 00-23 format.
		 * @param {String} minute - The minute string in 00-59 format.
		 * @param {Strimg} ampm  - The AM/PM string in AM/PM format.
		 * @param {String} clockType - The clock type in 12 or 24 value.
		 * @param {String} timezone - The timezone string.
		 *
		 * @return {Date} - A moment.js date object.
		 */
		createMomentObject( date, hour, minute, ampm, clockType, timezone ) {

			let // Convert to integer for calculations.
				hourInt = parseInt( hour, 10 ),
				minuteInt = parseInt( minute, 10 );

			// If clockType is 12-hour and am/pm is provided.
			if ( clockType === '12' && ampm ) {

				const ampmLower = ampm.toLowerCase();

				if ( ampmLower === "pm" && hourInt !== 12 ) {

					// Convert PM to 24-hour format.
					hourInt += 12;

				} else if ( ampmLower === "am" && hourInt === 12 ) {

					// Convert 12 AM to 00.
					hourInt = 0;
				}
			}

			// If clockType is 24-hour, ensure hour is in the valid range.
			if ( clockType === '24' ) {
				hourInt = Math.min( Math.max( hourInt, 0 ), 23 );
			}

			// Ensure minute is in valid range
			minuteInt = Math.min( Math.max( minuteInt, 0 ), 59 );

			// Construct the time string in 24-hour format
			const timeString = `${date} ${hourInt.toString().padStart( 2, '0' )}:${minuteInt.toString().padStart( 2, '0' )}`;

			// Create and return a moment.js object
			return moment.tz( timeString, "YYYY-MM-DD HH:mm", timezone );
		},

		/**
		 * Initialize block adjustments.
		 *
		 * @since 3.8.2
		 *
		 * @return {void}
		 */
		initBlockAdjustments: function () {

			// Only proceed for block editor.
			const editorSettings = this.settings.editor || {};

			if ( editorSettings.type !== 'block' ) {
				return;
			}

			const postTypeSetting = this.settings.post_type || 'sc_event';
			const taxonomiesToHide = Array.isArray( editorSettings.taxonomies_to_hide ) ? editorSettings.taxonomies_to_hide : [];

			wp.domReady( function () {

				const { select, dispatch, subscribe } = wp.data;

				const removePanels = () => {

					const postType = select( 'core/editor' ).getCurrentPostType();

					if ( postType !== postTypeSetting ) {
						return;
					}

					// Remove the sidebar taxonomy panel(s) for the current post type.
					taxonomiesToHide.forEach( ( slug ) => {
						const panelName = 'taxonomy-panel-' + slug;
						dispatch( 'core/edit-post' ).removeEditorPanel( panelName );
					} );
				};

				removePanels();

				subscribe( removePanels );
			} );
		},
	};

	SugarCalendar.Admin.EventMetabox.init( settings );

	window.SugarCalendar = SugarCalendar;

} )( jQuery, sugar_calendar_admin_event_meta_box );
