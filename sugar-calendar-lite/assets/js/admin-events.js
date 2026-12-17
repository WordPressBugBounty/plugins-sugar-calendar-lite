/* globals jQuery, tippy, sugar_calendar_admin_events */
( function ( $, tippy, settings ) {

	'use strict';

	let SugarCalendar = window.SugarCalendar || {};
	SugarCalendar.Admin = SugarCalendar.Admin || {};

	SugarCalendar.Admin.Events = {

		/**
		 * Initialize.
		 *
		 * @since 3.0.0
		 * @since 3.7.0 Add tags functionality.
		 */
		init: function ( settings ) {

			this.settings = settings;
			this.$calendarDropdown = $( '#sc_event_category' );
			this.$screenOptionsToggle = $( '#sugar-calendar-screen-options-toggle' );
			this.$screenOptionsMenu = $( '.sugar-calendar-screen-options-menu' );
			this.$columnFields = $( '[name="sugar-calendar[columns][]"]', this.$screenOptionsMenu );
			this.$gridColumnLayout = $( '#sugar-calendar-table-grid-column-layout' );
			this.$tableEventsList = $( '.sugar-calendar-table-events--list' );
			this.$listTableRows = $( '.sugar-calendar-table-events--list #the-list' );
			this.$tagsFilterSelect = $( '#sugar-calendar-tags-filter' );
			this.$bulkEditTagsRow = $( '.sugar-calendar-bulk-edit-tags-row' );
			this.$bulkActionSelector = $( '#bulk-action-selector-top' );
			this.$tableNavActionButton1 = $( '.sugar-calendar-tablenav #doaction' );
			this.$tableNavActionButton2 = $( '.sugar-calendar-tablenav #doaction2' );
			this.$bulkEditTagsEventsWrapper = $( '.sugar-calendar-bulk-edit-tags-field-wrapper--events' );
			this.$bulkEditTagsEvents = $( '#sugar-calendar-bulk-edit-tags-events' );
			this.$bulkEditTagsTerms = $( '#sugar-calendar-bulk-edit-tags-terms' );
			this.$bulkEditTagsSave = $( '.sugar-calendar-bulk-edit-tags-save' );
			this.$bulkEditTagsCancel = $( '.sugar-calendar-bulk-edit-tags-cancel' );
			this.$bulkEditTagsMessage = $( '.sugar-calendar-bulk-edit-tags-message' );

			// Variables for tags functionality.
			this.currentTagsBackup = null;
			this.currentTagsChoicesObj = null;
			this.bulkEditIsOpen = false;

			this.bindEvents();
			this.initializeTooltips();
			this.initializeMorePopups();
			this.initializeTagsTool();

			// Initialize listeners for choices when items are added or removed.
			this.initializeChoicesEventHandlers();
		},

		bindEvents: function () {

			this.$calendarDropdown.on( 'change', ( e ) => $( e.target ).parents( 'form' ).submit() );
			this.$screenOptionsToggle.on( 'click', this.onScreenOptionsToggleClick.bind( this ) );
			this.$columnFields.on( 'click', this.onColumnsChange.bind( this ) );
			this.$bulkEditTagsCancel.on( 'click', this.cancelBulkEditTagsClick.bind( this ) );

			// The popup is portalled to the body, so listen on the document.
			$( document ).on( 'click', '.sugar_calendar_event_tooltip__footer a[data-action]', this.onPointerActionClick.bind( this ) );
		},

		/**
		 * Ask before a popup footer action that has a confirm dialog set up.
		 *
		 * @since 3.20.0
		 *
		 * @param {Event} e Click event.
		 */
		onPointerActionClick( e ) {
			const confirm = this.settings.confirm || {};
			const dialog = ( confirm.actions || {} )[ e.currentTarget.dataset.action ];

			// A recurring occurrence's Trash opens Pro's own this/following/all dialog.
			if ( ! dialog || e.currentTarget.dataset.occurrenceId ) {
				return;
			}

			e.preventDefault();

			this.confirmPointerAction( dialog, confirm, e.currentTarget.href );
		},

		/**
		 * Open the confirm dialog for a popup footer action, following the link on confirm.
		 *
		 * @since 3.20.0
		 *
		 * @param {Object} dialog  The action's title, message, button and danger flag.
		 * @param {Object} confirm Shared dialog settings: icon URL and Cancel label.
		 * @param {string} href    The action link.
		 */
		confirmPointerAction( dialog, confirm, href ) {
			$.confirm( {
				typeAnimated: false,
				draggable: false,
				animateFromElement: false,
				boxWidth: '400px',
				useBootstrap: false,
				type: dialog.danger ? 'red' : 'orange',
				// This jQuery-Confirm has no `boxClass`; scope the centred buttons here.
				onOpenBefore() {
					this.$jconfirmBox.addClass( 'sugar-calendar-pointer-confirm' );
				},
				icon: '"></i><img src="' + ( dialog.icon_url || confirm.icon_url ) + '" alt="" width="36" height="36"><i class="',
				title: dialog.title,
				content: dialog.message,
				buttons: {
					confirm: {
						text: dialog.button,
						btnClass: 'sugar-calendar-btn sugar-calendar-btn-lg ' + ( dialog.danger ? 'sugar-calendar-btn-red' : 'sugar-calendar-btn-primary' ),
						action: () => {
							window.location.href = href;
						},
					},
					cancel: {
						text: confirm.cancel,
						btnClass: 'sugar-calendar-btn sugar-calendar-btn-lg sugar-calendar-btn-tertiary',
					},
				},
			} );
		},

		onScreenOptionsToggleClick: function ( e ) {
			this.$screenOptionsToggle.toggleClass( 'open' );
			this.$screenOptionsMenu.fadeToggle( 200 );
		},

		/**
		 * Update columns when the screen options are changed.
		 *
		 * @since 3.7.0
		 */
		onColumnsChange: function ( e ) {

			this.updateColumnsChange(
				this.getAllColumns()
			);
		},

		/**
		 * Get all columns.
		 *
		 * @since 3.7.0
		 *
		 * @returns {Array} Columns.
		 */
		getAllColumns: function () {

			const app = this;

			const columns = this.$columnFields.map( function () {

				const $this = $( this );

				let isVisible = $this.is( ':checked' );

				// Title column is always visible.
				if ( $this.val() === 'title' ) {

					isVisible = true;

				} else if ( $this.val() === 'tags' && app.bulkEditIsOpen ) {

					// Tags column is visible when bulk edit is open.
					isVisible = true;
				}

				return {
					id: $this.val(),
					visible: isVisible,
				};
			} ).toArray();

			return columns;
		},

		/**
		 * Update columns when the screen options are changed.
		 *
		 * @since 3.7.0
		 */
		updateColumnsChange: function ( columns ) {

			this.hideColumns( columns );
			this.hideEventSpans( columns );
			this.updateGridColumnLayout( columns );
			this.updateHiddenColumns( columns );

			// Adjust the width of the Bulk Edit Tags wrapper events.
			this.adjustBulkEditTagsColspans( columns );
		},

		hideColumns: function ( columns ) {

			const hiddenColumns = columns
				.filter( column => ! column.visible )
				.map( column => `.column-${column.id}` ).join( ',' );

			// Handle both grid and table modes.
			$( '.column, th, td', '.sugar-calendar-table' ).removeClass( 'hidden' );
			$( hiddenColumns, '.sugar-calendar-table' ).addClass( 'hidden' );
		},

		hideEventSpans: function ( columns ) {

			const hiddenColumns = columns
				.filter( column => ! column.visible )
				.map( column => column.id );

			$( '.event-span', '.sugar-calendar-table-events' ).removeClass( 'hidden' );

			$( '.event-span', '.sugar-calendar-table-events' ).each( function () {
				const $this = $( this );
				const days = $this.attr( 'data-days' )
					.split( ',' )
					.filter( day => ! hiddenColumns.includes( day ) );

				if ( days.length === 0 ) {
					$this.addClass( 'hidden' );
				}
			} );
		},

		updateGridColumnLayout: function ( columns ) {

			let template = columns.map( ( column ) => {
				const max = column.id === columns[0].id ? '120px' : '1fr';
				const size = column.visible ? `minmax(0, ${max})` : '0fr';

				return `[${column.id}] ${size}`;
			} ).join( ' ' );

			const style = `
				.sugar-calendar-table-events {
					--grid-template-columns: ${template};
				}
			`;

			this.$gridColumnLayout.html( style );
		},

		updateHiddenColumns: function ( columns ) {

			const columnValues = columns
				.filter( column => ! column.visible )
				.map( column => column.id );

			$.post( this.settings.ajax_url, {
				'columns': columnValues,
				'mode': $( '[name=mode]', this.$screenOptionsMenu ).val(),
				'cd': $( '[name=cd]', this.$screenOptionsMenu ).val(),
				'cm': $( '[name=cm]', this.$screenOptionsMenu ).val(),
				'cy': $( '[name=cy]', this.$screenOptionsMenu ).val(),
				'task': 'update_hidden_columns',
			} );
		},

		/**
		 * Initialize the event detail popovers for calendar entries.
		 *
		 * Most entries trigger the popover from their title link. Multi-hour
		 * week-view events render as a larger card, so we trigger from the whole
		 * card instead: clicking anywhere on the block — not just the title —
		 * opens the popover, which is the behavior users expect from a sizeable
		 * event block.
		 *
		 * @since 3.12.0
		 */
		initializeTooltips: function () {

			const $links = $( '.sugar-calendar-event-entry' );
			const $targets = $( '.sugar-calendar-event-entry span' );

			$links.on( 'click', e => e.preventDefault() );

			$targets.each( function () {
				const $target = $( this );

				// Prefer the multi-hour card wrapper, then the title anchor, then
				// the target itself so tippy always receives a defined element.
				const triggerTarget = $target.closest( '.sugar-calendar-event-entry-wrap--multi-hour' ).get( 0 )
					|| $target.parent( 'a' ).get( 0 )
					|| $target.get( 0 );

				tippy( $target.get( 0 ), {
					trigger: 'click',
					allowHTML: true,
					interactive: true,
					appendTo: document.body,
					triggerTarget,
					offset: [0, 12],

					content( el ) {
						const id = el.parentElement.getAttribute( 'data-id' );

						return $( `#sugar-calendar-tooltip-${id}` ).html();
					},
				} );
			} );
		},

		/**
		 * Open the day's hidden events in a popup from "+N More" (Month and Week).
		 *
		 * @since 3.20.0
		 */
		initializeMorePopups() {
			$( '.sce__admin__events-table__event-entry--more[data-more]' ).each( function() {
				const template = document.getElementById( this.getAttribute( 'data-more' ) );

				if ( ! template ) {
					return;
				}

				let openDayView = false;

				// Ctrl/Cmd/Shift-click follows the link to the Day view, as before the popup.
				$( this ).on( 'click', ( e ) => {
					openDayView = e.metaKey || e.ctrlKey || e.shiftKey;

					if ( ! openDayView ) {
						e.preventDefault();
					}
				} );

				tippy( this, {
					trigger: 'click',
					allowHTML: true,
					interactive: true,
					appendTo: document.body,
					arrow: false,
					placement: 'bottom-start',
					offset: [ 0, 4 ],
					content: template.innerHTML,
					onCreate( instance ) {
						instance.popper.classList.add( 'sce-more-tippy' );
					},
					onShow() {
						return ! openDayView;
					},
					onMount( instance ) {
						SugarCalendar.Admin.Events.bindMorePopup( instance );
					},
				} );
			} );
		},

		/**
		 * Wire a "+N More" popup's close button, Escape and event pop-outs, once.
		 *
		 * @since 3.20.0
		 *
		 * @param {Object} instance The popup's tippy instance.
		 */
		bindMorePopup( instance ) {
			const box = instance.popper;

			if ( box.dataset.bound ) {
				return;
			}

			box.dataset.bound = '1';

			box.querySelector( '.sce-more-popup__close' ).addEventListener( 'click', () => instance.hide() );

			document.addEventListener( 'keydown', ( e ) => {
				if ( e.key === 'Escape' && instance.state.isShown ) {
					instance.hide();
				}
			} );

			// The event pop-out opens inside the popup, so clicking it does not close the popup.
			box.querySelectorAll( '.sugar-calendar-event-entry' ).forEach( ( link ) => {
				link.addEventListener( 'click', ( e ) => e.preventDefault() );

				tippy( link.querySelector( 'span' ), {
					trigger: 'click',
					allowHTML: true,
					interactive: true,
					appendTo: () => box,
					triggerTarget: link,
					offset: [ 0, 12 ],
					content: () => $( `#sugar-calendar-tooltip-${ link.getAttribute( 'data-id' ) }` ).html(),
				} );
			} );
		},

		/**
		 * Initialize tags tool.
		 *
		 * Live edit tags in the events table.
		 *
		 * @since 3.7.0
		 */
		initializeTagsTool: function () {

			// Bind events for tags editing
			$( this.$tableEventsList )
				.on( 'click', '.sugar-calendar-column-tags-edit-link', this.editTagsClick.bind(this) )
				.on( 'click', '.sugar-calendar-column-tags-edit-cancel', this.cancelEditTagsClick.bind(this) )
				.on( 'click', '.sugar-calendar-column-tags-edit-save', this.saveTagsClick.bind(this) )
				.on( 'click', '.sugar-calendar-column-tags-form .choices .choices__arrow', this.closeChoices.bind( this ) );

			// Bind events for bulk edit tags.
			$( this.$tableNavActionButton1 )
				.on( 'click', this.confirmBulkAction.bind(this) );
			$( this.$tableNavActionButton2 )
				.on( 'click', this.confirmBulkAction.bind(this) );
			$( this.$bulkEditTagsEvents )
				.on( 'removeItem', this.bulkEditTagsFormRemoveItem.bind(this) );
			$( this.$bulkEditTagsSave )
				.on( 'click', this.saveBulkEditTagsClick.bind(this) );
		},

		/**
		 * Confirm forms bulk action.
		 *
		 * @since 3.7.0
		 */
		confirmBulkAction: function( event ) {

			if ( this.$bulkActionSelector.val() === 'edit_tags' ) {

				event.preventDefault();

				this.openBulkEditTags();

				return;
			}
		},

		/**
		 * Open bulk edit tags UI.
		 *
		 * @since 3.7.0
		 */
		openBulkEditTags: function() {

			let events = [],
				eventsValue = [],
				tagsValue = [];

			this.$listTableRows.find( 'input:checked' ).each( function() {

				let
					$input = $( this ),
					$tr = $input.closest( 'tr' ),
					$name = $tr.find( '.column-title > strong a:first-child span' ),
					$tags = $tr.find( '.sugar-calendar-column-tags-links' ),
					formTags = $tags.data( 'tags' ).toString() || '';

				events.push( {
					value: $input.val(),
					label: $name.text(),
				} );

				eventsValue.push( $input.val() );
				formTags = formTags.length ? formTags.split( ',' ) : [];
				tagsValue = _.union( tagsValue, formTags );
			} );

			// If no events are selected, return.
			if ( events.length === 0 ) {
				return;
			}

			// Get all columns and ensure tags is visible.
			let columns = this.getAllColumns();

			columns.forEach( column => {
				if ( column.id === 'tags' ) {
					column.visible = true;
				}
			} );

			this.updateColumnsChange( columns );

			// Show the bulk edit tags row.
			this.$bulkEditTagsRow.removeClass( 'sugar-calendar-hidden' );

			// Disable column options for tag.
			this.bulkEditIsOpen = true;

			// Initialize Choices.js for events.
			this.initChoicesJS( this.$bulkEditTagsEvents )
				.clearStore()
				.setChoices(
					events,
					'value',
					'label',
					true
				)
				.setChoiceByValue( eventsValue );

			// Initialize Choices.js for tags.
			this.initTagsPicker( this.$bulkEditTagsTerms )
				.removeActiveItems()
				.setChoiceByValue( tagsValue );

			// Update message.
			this.updateBulkEditTagsFormMessage( eventsValue );
		},

		/**
		 * Adjust the width of the Bulk Edit Tags td colspans.
		 *
		 * @since 3.7.0
		 *
		 * @param {Array} columns Columns.
		 */
		adjustBulkEditTagsColspans: function( columns ) {

			const
				$eventsTd = this.$bulkEditTagsEvents.parents( 'td' ),
				$tagsTd = this.$bulkEditTagsTerms.parents( 'td' ),
				$saveTd = this.$bulkEditTagsSave.parents( 'td' ),
				$messageTd = this.$bulkEditTagsMessage.parents( 'td' );

			// Events cell: the checkbox and every visible column before Tags. Tags cell: Tags and every visible column after it.
			const visibleIds = columns.filter( ( column ) => column.visible ).map( ( column ) => column.id );
			const tagsIndex = visibleIds.indexOf( 'tags' ) < 0 ? visibleIds.length : visibleIds.indexOf( 'tags' );
			const eventsTdColspan = 1 + tagsIndex;
			const tagsTdColspan = Math.max( 1, visibleIds.length - tagsIndex );

			$eventsTd.attr( 'colspan', eventsTdColspan );
			$tagsTd.attr( 'colspan', tagsTdColspan );
			$saveTd.attr( 'colspan', eventsTdColspan + tagsTdColspan );
			$messageTd.attr( 'colspan', eventsTdColspan + tagsTdColspan );
		},

		/**
		 * Update the message below the Bulk Edit Tags form.
		 *
		 * @since 3.7.0
		 *
		 * @param {Array} eventsValue Events value.
		 */
		updateBulkEditTagsFormMessage: function( eventsValue ) {

			var msg = this.settings.strings.bulk_edit_n_events;

			if ( eventsValue.length === 1 ) {
				msg = this.settings.strings.bulk_edit_one_event;
			}

			this.$bulkEditTagsMessage.html(
				msg.replace( '%d', eventsValue.length )
			);
		},

		/**
		 * Remove item from the Bulk Edit Tags form.
		 *
		 * @since 3.7.0
		 *
		 * @param {object} event Event object.
		 */
		bulkEditTagsFormRemoveItem: function( event ) {

			const formsValue = $( event.target ).data( 'choicesjs' ).getValue( true );

			if ( formsValue.length === 0 ) {
				this.cancelBulkEditTagsClick( event );
			}

			this.updateBulkEditTagsFormMessage( formsValue );
		},

		/**
		 * Cancel bulk edit tags.
		 *
		 * @since 3.7.0
		 */
		cancelBulkEditTagsClick: function( event ) {

			event.preventDefault();

			this.bulkEditIsOpen = false;

			this.$bulkEditTagsRow.addClass( 'sugar-calendar-hidden' );
		},

		/**
		 * Initialize Choices.js
		 *
		 * @since 3.7.0
		 *
		 * @param {jQuery} $select Select input element
		 *
		 * @return {Choices|boolean} Choices.js instance or false
		 */
		initChoicesJS: function( $select ) {

			// Skip in certain cases.
			if (
				! this.settings.choicesjs_config
				||
				! $select.length
				||
				typeof window.Choices !== 'function'
			) {
				return false;
			}

			// Create configuration.
			const config = this.settings.choicesjs_config;

			// Set noResultsText to indicate users can add new tags.
			config.noResultsText = this.settings.strings.add_new_tag;

			// Configure callback for initialization.
			config.callbackOnInit = function () {

				$select.closest( '.choices__inner' ).append( '<div class="choices__arrow"></div>' );

				SugarCalendar.Admin.Events.showMoreButtonForChoices( this.containerOuter.element );
			};

			// Long chip names are cut short, so each chip carries its full name as a hover title. The events picker keeps Choices.js' button label.
			const removeLabel = $select.is( this.$tagsFilterSelect ) ? this.settings.strings.remove_tag : '';

			config.callbackOnCreateTemplates = () => SugarCalendar.Admin.TagsBox.chipTemplates( removeLabel );

			// Initialize or get existing Choices.js instance.
			let choicesObj;

			if ( $select.data( 'choice' ) === 'active' ) {
				choicesObj = $select.data( 'choicesjs' );
			} else {
				choicesObj = new Choices( $select[0], config );
			}

			// Backup current value.
			const currentValue = choicesObj.getValue( true );

			// Update all tags choices.
			choicesObj
				.clearStore()
				.setChoices(
					this.settings.all_tags_choices || [],
					'value',
					'label',
					true
				)
				.setChoiceByValue( currentValue );

			// Store the Choices.js instance with the select.
			$select.data( 'choicesjs', choicesObj );

			return choicesObj;
		},

		/**
		 * Start or refresh a Tags picker of the inline or bulk editor through the shared Tags box.
		 *
		 * @since 3.19.0
		 *
		 * @param {jQuery} $select Tags select.
		 *
		 * @return {Object|null} Choices.js instance.
		 */
		initTagsPicker( $select ) {
			return SugarCalendar.Admin.TagsBox.init( $select[ 0 ], this.settings, {
				callbackOnInit() {
					$select.closest( '.choices__inner' ).append( '<div class="choices__arrow"></div>' );
				},
			} );
		},

		/**
		 * Close Choices.js instance.
		 *
		 * @since 3.7.0
		 *
		 * @param {object} event Event object.
		 */
		closeChoices: function ( event ) {

			event.preventDefault();

			// If the dropdown is active, close it.
			if ( this.currentTagsChoicesObj && this.currentTagsChoicesObj.dropdown.isActive ) {
				this.currentTagsChoicesObj.hideDropdown();
			}
		},

		/**
		 * Click on the Edit link in the Tags column.
		 *
		 * @since 3.7.0
		 *
		 * @param {object} event Event object.
		 */
		editTagsClick: function( event ) {

			event.preventDefault();

			const
				$link = $( event.target ),
				$td = $link.closest( 'td' ),
				$tbody = $td.closest( 'tbody' ),
				$tagsLinks = $td.find( '.sugar-calendar-column-tags-links' ),
				$tagsForm = $td.find( '.sugar-calendar-column-tags-form' ),
				$select = $tagsForm.find( 'select' );

			// Hide all other opened tags edit form, but exclude those in bulk edit row.
			$tbody.find( '.sugar-calendar-column-tags-links.sugar-calendar-hidden' )
				.not( '.sugar-calendar-bulk-edit-tags-row *' )
				.removeClass( 'sugar-calendar-hidden' );

			$tbody.find( '.sugar-calendar-column-tags-form:not(.sugar-calendar-hidden)' )
				.not( '.sugar-calendar-bulk-edit-tags-row *' )
				.addClass( 'sugar-calendar-hidden' );

			// Show current tags edit form, hide links.
			$tagsLinks.addClass( 'sugar-calendar-hidden' );
			$tagsForm.removeClass( 'sugar-calendar-hidden' );

			// Store current opened Choice.js object and its value.
			this.currentTagsChoicesObj = this.initTagsPicker( $select );
			this.currentTagsBackup = this.currentTagsChoicesObj.getValue( true );
		},

		/**
		 * Click on the Cancel button in the Tags edit form.
		 *
		 * @since 3.7.0
		 *
		 * @param {object} event Event object.
		 */
		cancelEditTagsClick: function( event ) {

			event.preventDefault();

			const
				$btn = $( event.target ),
				$td = $btn.closest( 'td' ),
				$tagsLinks = $td.find( '.sugar-calendar-column-tags-links' ),
				$tagsForm = $td.find( '.sugar-calendar-column-tags-form' );

			// Restore saved value from the backup.
			this.currentTagsChoicesObj
				.removeActiveItems()
				.setChoiceByValue( this.currentTagsBackup );

			// Hide form, show links.
			$tagsLinks.removeClass( 'sugar-calendar-hidden' );
			$tagsForm.addClass( 'sugar-calendar-hidden' );
		},

		/**
		 * Get tags value from Choices.js
		 *
		 * @since 3.7.0
		 *
		 * @param {Choices} choicesObj Choices.js instance
		 * @return {Array} Array of tag objects
		 */
		getTagsValue: function( choicesObj ) {

			if ( ! choicesObj || typeof choicesObj.getValue !== 'function' ) {
				return [];
			}

			const tagsValue = choicesObj.getValue();
			const tags = [];

			for ( let i = 0; i < tagsValue.length; i++ ) {
				tags.push( {
					value: tagsValue[i].value,
					label: tagsValue[i].label,
				} );
			}

			return tags;
		},

		/**
		 * Click on the Save button in the Tags edit form.
		 *
		 * @since 3.7.0
		 *
		 * @param {object} event Event object.
		 */
		saveTagsClick: function( event ) {

			event.preventDefault();

			const
				$btn = $( event.target ),
				$td = $btn.closest( 'td' ),
				$tagsLinks = $td.find( '.sugar-calendar-column-tags-links' ),
				$tagsForm = $td.find( '.sugar-calendar-column-tags-form' ),
				$spinner = $tagsForm.find( '.sugar-calendar-spinner' ),
				eventId = $tagsLinks.data( 'event-id' );

			// Show spinner, hide save button.
			$btn.addClass( 'sugar-calendar-hidden' );
			$spinner.removeClass( 'sugar-calendar-hidden' );

			this.saveTagsAjax(
				{
					events: [ eventId ],
					tags: this.getTagsValue( this.currentTagsChoicesObj ),
				},
				( response ) => {

					if ( ! response.success ) {

						// Show error message.
						alert( response.data || this.settings.strings.error );

						return;
					}

					// Update tags links in the column.
					$tagsLinks.find( '.sugar-calendar-column-tags-links-list' ).html( response.data.tags_links );

					// Update tags ids data attribute.
					$tagsLinks.data( 'tags', response.data.tags_ids );

					// Update choices data.
					if ( response.data.all_tags_choices ) {
						this.settings.all_tags_choices = response.data.all_tags_choices;
					}

					// Update the select options.
					const $select = $tagsForm.find( 'select' );
					$select.html( response.data.tags_options );

					// Update Choices.js instance if it exists.
					const choicesObj = $select.data( 'choicesjs' );

					if ( choicesObj ) {
						choicesObj
							.clearStore()
							.setChoices(
								this.settings.all_tags_choices || [],
								'value',
								'label',
								true
							);

						if ( response.data.tags_ids ) {
							choicesObj.setChoiceByValue( response.data.tags_ids.split( ',' ) );
						}
					}
				},
				() => {

					// Hide spinner, show save button.
					$btn.removeClass( 'sugar-calendar-hidden' );
					$spinner.addClass( 'sugar-calendar-hidden' );

					// Hide form, show tags links.
					$tagsLinks.removeClass( 'sugar-calendar-hidden' );
					$tagsForm.addClass( 'sugar-calendar-hidden' );
				}
			);
		},

		/**
		 * Click on the Save button in the Bulk Edit Tags form.
		 *
		 * @since 3.7.0
		 *
		 * @param {object} event Event object.
		 */
		saveBulkEditTagsClick: function( event ) {

			event.preventDefault();

			const
				app = this,
				$btn = $( event.target ),
				$spinner = $btn.find( '.sugar-calendar-spinner' ),
				data = {
					events: this.$bulkEditTagsEvents.data( 'choicesjs' ).getValue( true ),
					tags: this.getTagsValue( this.$bulkEditTagsTerms.data( 'choicesjs' ) ),
				};

			// Show spinner.
			$spinner.removeClass( 'sugar-calendar-hidden' );

			this.saveTagsAjax(
				data,
				( res ) => {

					// Update tags links and options in selected rows.
					$( '#the-list .tags.column-tags' ).each( function() {

						var $td = $( this ),
							$columnLinks = $td.find( '.sugar-calendar-column-tags-links' ),
							eventId = $columnLinks.data( 'event-id' ) + '',
							$select = $td.find( '.sugar-calendar-column-tags-form select' ),
							choicesObj = $select.data( 'choicesjs' );

						if ( data.events.indexOf( eventId ) < 0 ) {
							return;
						}

						// Update tags links in the column.
						$columnLinks.data( 'tags', res.data.tags_ids );

						// Update tags links in the column.
						$columnLinks.find( '.sugar-calendar-column-tags-links-list' ).html( res.data.tags_links );

						// Update tags options in still not converted selects.
						$select.html( res.data.tags_options );

						if ( choicesObj ) {
							choicesObj
								.clearStore()
								.setChoices(
									app.settings.all_tags_choices || [],
									'value',
									'label',
									true
								)
								.setChoiceByValue( res.data.tags_ids.split( ',' ) );
						}
					} );
				},
				() => {

					// Hide spinner.
					$spinner.addClass( 'sugar-calendar-hidden' );

					// Hide form.
					this.$bulkEditTagsRow.addClass( 'sugar-calendar-hidden' );
				}
			);
		},

		/**
		 * Save tags AJAX call routine.
		 *
		 * @since 3.7.0
		 *
		 * @param {object}   data   Post data.
		 * @param {Function} done   Callback on success.
		 * @param {Function} always Always callback.
		 */
		saveTagsAjax: function( data, done, always ) {

			const app = this;

			$.post(
				app.settings.ajax_url,
				$.extend(
					{
						action: 'sugar_calendar_save_event_tags',
						nonce: app.settings.strings.nonce,
					},
					data
				)
			).done( function( res ) {

				if ( ! res.success || ! res.data ) {

					alert( res.data || app.settings.strings.error );

					return;
				}

				app.updateAllTagsChoices( res.data.all_tags_choices );

				if ( typeof done === 'function' ) {
					done( res );
				}

			} ).fail( function( jqXHR, textStatus, errorThrown ) {

				// Show generic error message.
				alert( app.settings.strings.error );

			} ).always( function() {

				if ( typeof always === 'function' ) {
					always();
				}
			} );
		},

		/**
		 * Update all tags choices storage.
		 *
		 * @since 3.7.0
		 *
		 * @param {Array} allTagsChoices New all tags choices.
		 */
		updateAllTagsChoices: function( allTagsChoices ) {

			if ( ! allTagsChoices ) {
				return;
			}

			this.settings.all_tags_choices = allTagsChoices;

			// Update Tags Filter items.
			this.initChoicesJS( this.$tagsFilterSelect );
		},

		/**
		 * Display/hide show more icon inside multiselect dropdown.
		 *
		 * @since 3.7.0
		 *
		 * @param {string} container Container element.
		*/
		showMoreButtonForChoices( container ) {
			SugarCalendar.Admin.TagsBox.toggleShowMore( container );
		},

		/**
		 * Initialize event handlers for choices.
		 *
		 * @since 3.7.0
		 */
		initializeChoicesEventHandlers() {

			// Show more button for choices.
			$( document ).on( 'addItem removeItem', '.choices:not(.is-disabled)', function() {
				SugarCalendar.Admin.Events.showMoreButtonForChoices( this );
			} );

			// Remove focus from input when dropdown is hidden.
			$( document ).on( 'hideDropdown', '.choices:not(.is-disabled)', function() {
				$( this ).find( '.choices__inner input.choices__input' ).trigger( 'blur' );
			} );
		},

		/**
		 * Add query argument to URL.
		 *
		 * @since 3.7.0
		 *
		 * @param {string} key   Query key.
		 * @param {string} value Query value.
		 * @param {string} url   URL to modify.
		 *
		 * @return {string} Modified URL.
		 */
		addQueryArg: function( key, value, url ) {
			const re = new RegExp( '([?&])' + key + '=.*?(&|$)', 'i' );
			const separator = -1 !== url.indexOf( '?' ) ? '&' : '?';

			if ( url.match( re ) ) {
				return url.replace( re, '$1' + key + '=' + value + '$2' );
			}

			return url + separator + key + '=' + value;
		},

		/**
		 * Remove query argument from URL.
		 *
		 * @since 3.7.0
		 *
		 * @param {string} key Query key.
		 * @param {string} url URL to modify.
		 *
		 * @return {string} Modified URL.
		 */
		removeQueryArg: function( key, url ) {
			const urlParts = url.split( '?' );

			if ( urlParts.length >= 2 ) {
				const prefix = encodeURIComponent( key ) + '=';
				const parts = urlParts[1].split( /[&;]/g );

				// Reverse iteration to remove from the end.
				for ( let i = parts.length; i-- > 0; ) {
					if ( -1 !== parts[i].lastIndexOf( prefix, 0 ) ) {
						parts.splice( i, 1 );
					}
				}

				url = urlParts[0] + ( parts.length > 0 ? '?' + parts.join( '&' ) : '' );
			}

			return url;
		},
	};

	SugarCalendar.Admin.Events.init( settings );

	window.SugarCalendar = SugarCalendar;

} )( jQuery, tippy, sugar_calendar_admin_events );
