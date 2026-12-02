/* globals jQuery, Choices, _ */
( function( $ ) {
	'use strict';

	const SugarCalendar = window.SugarCalendar || {};
	SugarCalendar.Admin = SugarCalendar.Admin || {};

	/**
	 * The Tags picker shared by the Tags boxes (Event and Organizer screens) and the Events list inline and bulk editors.
	 *
	 * Each `.sugar-calendar-tags-box` carries its settings in `data-settings`, in the shape `init()` takes.
	 *
	 * @since 3.19.0
	 */
	SugarCalendar.Admin.TagsBox = {

		/**
		 * Turn every Tags box on the page into a picker.
		 *
		 * @since 3.19.0
		 */
		ready() {
			$( '.sugar-calendar-tags-box' ).each( ( i, box ) => {
				this.init( $( box ).find( 'select' )[ 0 ], $( box ).data( 'settings' ) || {} );
			} );
		},

		/**
		 * Start Choices.js on a Tags select, or refresh the running one, with every tag as a choice.
		 *
		 * @since 3.19.0
		 *
		 * @param {HTMLElement} select   The multiple select.
		 * @param {Object}      settings Screen settings: `choicesjs_config`, `all_tags_choices`, `strings.add_new_tag`.
		 * @param {Object}      config   Extra Choices.js settings of the calling screen.
		 *
		 * @return {Object|null} The Choices.js instance.
		 */
		init( select, settings, config = {} ) {
			if ( ! select || typeof window.Choices !== 'function' ) {
				return null;
			}

			const tagsSelect = $( select ).data( 'choicesjs' ) || this.create( select, settings, config );
			const currentValue = tagsSelect.getValue( true );

			tagsSelect
				.clearStore()
				.setChoices( settings.all_tags_choices || [], 'value', 'label', true )
				.setChoiceByValue( currentValue );

			// Checked once the chips carry their names, since only then can they wrap.
			this.toggleShowMore( tagsSelect.containerOuter.element );

			return tagsSelect;
		},

		/**
		 * Start Choices.js on a Tags select and bind typing and the "..." check, once per select.
		 *
		 * @since 3.19.0
		 *
		 * @param {HTMLElement} select   The multiple select.
		 * @param {Object}      settings Screen settings, as in `init()`.
		 * @param {Object}      config   Extra Choices.js settings of the calling screen.
		 *
		 * @return {Object} The Choices.js instance.
		 */
		create( select, settings, config ) {
			// The hint tells users that typing a new name adds it.
			const tagsSelect = new Choices(
				select,
				$.extend(
					{},
					settings.choicesjs_config,
					{
						noResultsText: settings.strings.add_new_tag,
						callbackOnCreateTemplates: () => this.chipTemplates( settings.strings.remove_tag ),
					},
					config
				)
			);

			$( select ).data( 'choicesjs', tagsSelect );

			const input = tagsSelect.input.element;

			// A suggestion reached with the arrow keys is the user's pick, until they type again.
			let picked = false;

			input.addEventListener( 'input', () => {
				picked = false;
			} );

			// Choices.js takes Enter on its container in the capture phase and selects its highlighted near match,
			// so the parent listens in the capture phase to see the key first.
			tagsSelect.containerOuter.element.parentElement.addEventListener( 'keydown', ( event ) => {
				if ( event.target !== input ) {
					return;
				}

				if ( [ 'ArrowUp', 'ArrowDown', 'PageUp', 'PageDown' ].indexOf( event.key ) >= 0 ) {
					picked = true;

					return;
				}

				if ( event.key === 'Enter' && ( picked || input.value.trim() === '' ) ) {
					return;
				}

				this.addCustomTag( event, settings );
			}, true );

			// Choices.js fires these before it draws the chip, so check once it has.
			$( tagsSelect.containerOuter.element ).on( 'addItem removeItem', ( event ) => {
				setTimeout( () => this.toggleShowMore( event.currentTarget ) );
			} );

			return tagsSelect;
		},

		/**
		 * Choices.js templates whose chips carry their full name as a hover title, since a long name is cut short.
		 *
		 * @since 3.19.0
		 *
		 * @param {string} removeLabel Label of the remove button, with `%s` for the tag name. Empty keeps Choices.js' own.
		 *
		 * @return {Object} Templates for the `callbackOnCreateTemplates` setting.
		 */
		chipTemplates( removeLabel = '' ) {
			return {
				item( ...args ) {
					const chip = Choices.defaults.templates.item.apply( this, args );

					chip.title = Array.from( chip.childNodes )
						.filter( ( node ) => node.nodeName !== 'BUTTON' )
						.map( ( node ) => node.textContent )
						.join( '' )
						.trim();

					const button = chip.querySelector( 'button' );

					// Choices.js names the button after the escaped value, which for a saved tag is its ID.
					if ( button && removeLabel ) {
						button.setAttribute( 'aria-label', removeLabel.replace( '%s', chip.title ) );
					}

					return chip;
				},
			};
		},

		/**
		 * Mark a multiple picker whose chips wrap onto a second line, which shows the "..." icon.
		 *
		 * @since 3.19.0
		 *
		 * @param {Element} container Choices.js outer container.
		 */
		toggleShowMore( container ) {
			if ( $( container ).data( 'type' ) === 'select-one' ) {
				return;
			}

			const $items = $( container ).find( '.choices__list--multiple .choices__item' );

			$( container ).toggleClass(
				'choices__show-more',
				$items.length > 1 && $items.first().position().top !== $items.last().position().top
			);
		},

		/**
		 * Add the typed tag on Enter or comma: an existing tag by name, otherwise a new one.
		 *
		 * @since 3.19.0
		 *
		 * @param {Object} event    Keydown event.
		 * @param {Object} settings Screen settings: `all_tags_choices`, `new_tag_prefix`.
		 */
		addCustomTag( event, settings ) {
			if ( [ 'Enter', ',' ].indexOf( event.key ) < 0 ) {
				return;
			}

			event.preventDefault();
			event.stopPropagation();

			const choicesObj = $( event.target ).closest( '.choices' ).find( 'select' ).data( 'choicesjs' );

			if ( ! choicesObj || event.target.value.length === 0 ) {
				return;
			}

			// Plain text: Choices.js escapes it for display, and pre-escaping stored the name with entities.
			const tagLabel = event.target.value.trim();
			const tagKey = tagLabel.toLowerCase();

			const existingLabels = _.map( choicesObj.getValue(), 'label' ).map( ( label ) => label.toLowerCase().trim() );

			// Clear first: setChoices() ends the search without showing the hidden tags again.
			choicesObj.clearInput();

			if ( tagLabel === '' || existingLabels.indexOf( tagKey ) >= 0 ) {
				return;
			}

			// WordPress matches tag names without regard to case.
			const existingTag = _.find( settings.all_tags_choices || [], ( choice ) => choice.label.toLowerCase() === tagKey );

			if ( existingTag ) {
				choicesObj.setChoiceByValue( existingTag.value );
			} else {
				// The prefix keeps a name made of digits from being read as a tag ID, here and on save.
				choicesObj.setChoices( [ { value: settings.new_tag_prefix + tagLabel, label: tagLabel, selected: true } ], 'value', 'label', false );
			}
		},
	};

	window.SugarCalendar = SugarCalendar;

	$( () => SugarCalendar.Admin.TagsBox.ready() );
}( jQuery ) );
