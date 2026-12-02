/* globals jQuery, Choices */
( function( $ ) {
	'use strict';

	const SugarCalendar = window.SugarCalendar || {};
	SugarCalendar.Admin = SugarCalendar.Admin || {};

	/**
	 * The multi-select tag filter above an admin list (Events, Organizers).
	 *
	 * The wrapper carries `choicesjs_config`, `all_tags_choices` and `request_key` in `data-settings`.
	 *
	 * @since 3.19.0
	 */
	SugarCalendar.Admin.TagsFilter = {

		/**
		 * Start the picker and the Filter button.
		 *
		 * @since 3.19.0
		 */
		ready() {
			const $wrap = $( '.sugar-calendar-tags-filter' );
			const select = $wrap.find( 'select' )[ 0 ];

			if ( ! select || typeof Choices !== 'function' ) {
				return;
			}

			const settings = $wrap.data( 'settings' ) || {};
			const filter = this;

			const config = $.extend( {}, settings.choicesjs_config, {
				callbackOnInit() {
					$( this.containerInner.element ).append( '<div class="choices__arrow"></div>' );
				},
			} );

			const choices = new Choices( select, config );
			const currentValue = choices.getValue( true );

			choices
				.clearStore()
				.setChoices( settings.all_tags_choices || [], 'value', 'label', true )
				.setChoiceByValue( currentValue );

			$( select ).data( 'choicesjs', choices );

			// Checked once the chips carry their names, since only then can they wrap.
			filter.toggleShowMore( choices.containerOuter.element );

			// Choices.js fires these before it draws the chip, so check once it has.
			$( choices.containerOuter.element ).on( 'addItem removeItem', ( event ) => {
				setTimeout( () => this.toggleShowMore( event.currentTarget ) );
			} );

			$wrap.find( 'button' ).on( 'click', () => this.apply( settings.request_key, $( select ).val() ) );
		},

		/**
		 * Reload the list filtered by the picked tags, or unfiltered when none are picked.
		 *
		 * @since 3.19.0
		 *
		 * @param {string} key Request key.
		 * @param {Array}  ids Picked term IDs.
		 */
		apply( key, ids ) {
			const url = new URL( window.location.href );

			if ( ids && ids.length ) {
				url.searchParams.set( key, ids.join( ',' ) );
			} else {
				url.searchParams.delete( key );
			}

			window.location.href = url.toString();
		},

		/**
		 * Mark the picker when its chips wrap onto a second line.
		 *
		 * @since 3.19.0
		 *
		 * @param {Element} container Choices.js outer container.
		 */
		toggleShowMore( container ) {
			const $items = $( container ).find( '.choices__list--multiple .choices__item' );

			$( container ).toggleClass(
				'choices__show-more',
				$items.length > 1 && $items.first().position().top !== $items.last().position().top
			);
		},
	};

	window.SugarCalendar = SugarCalendar;

	$( () => SugarCalendar.Admin.TagsFilter.ready() );
}( jQuery ) );
