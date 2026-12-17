/**
 * What's New modal.
 *
 * Ported from WPForms' admin/splash/modal.js. The template is read with
 * .html() rather than wp.template(), which would evaluate {{ }} in feed text.
 *
 * @since 3.20.0
 *
 * @param {jQuery} $ jQuery.
 */
( function( $ ) {
	'use strict';

	// wp_localize_script() casts scalars to strings: autoOpen is "1" or "".
	const settings = window.sugar_calendar_admin_whats_new || {};

	const WhatsNew = {

		/**
		 * The open jquery-confirm instance, or null.
		 *
		 * @since 3.20.0
		 *
		 * @type {Object|null}
		 */
		instance: null,

		/**
		 * Bind the button and auto-open when asked to.
		 *
		 * @since 3.20.0
		 */
		init() {
			$( document ).on( 'click', '.sugar-calendar-whats-new-open', function( e ) {
				e.preventDefault();
				WhatsNew.open( this );
			} );

			if ( settings.autoOpen ) {
				WhatsNew.open();
			}
		},

		/**
		 * Open the modal, unless it is already open (a double-click would stack two).
		 *
		 * @since 3.20.0
		 *
		 * @param {HTMLElement} [trigger] Element that opened the modal; none on auto-open.
		 */
		open( trigger ) {
			if ( WhatsNew.instance ) {
				return;
			}

			let releaseFocus;
			let stopReveal;

			// An auto-open has no trigger: focus goes back to what the screen focused on load (an autofocus field), if anything.
			const returnFocusTo = trigger || $( 'body' ).prop( 'ownerDocument' ).activeElement;

			WhatsNew.instance = $.alert( {
				title: false,
				content: $( '#sugar-calendar-whats-new-template' ).html(),
				icon: false,
				closeIcon: true,
				boxWidth: '1000px',
				// The second theme becomes a class on this modal's root, so its styles reach no other dialog.
				theme: 'modern,sugar-calendar-whats-new',
				useBootstrap: false,
				scrollToPreviousElement: false,
				buttons: false,
				// Esc works through backgroundDismiss: jquery-confirm turns the key into a backdrop click.
				backgroundDismiss: true,
				escapeKey: true,
				offsetTop: 48,
				offsetBottom: 48,
				animation: 'opacity',
				closeAnimation: 'opacity',
				animateFromElement: false,
				onOpenBefore() {
					const scrollbarWidth = window.innerWidth - document.body.clientWidth;

					this.$jconfirmBox
						.addClass( 'sugar-calendar-whats-new-box' )
						.attr( {
							'aria-labelledby': 'sugar-calendar-whats-new-title',
							'aria-modal': 'true',
						} );

					WhatsNew.makeCloseIconAccessible( this );

					// Trapped here, not in onOpen: jquery-confirm fires onOpen from a timer without checking for
					// an earlier close, so a trap installed there could outlive the modal and eat every Tab.
					releaseFocus = window.SugarCalendar.Admin.DialogFocusTrap.trap( this.$jconfirmBox );

					// Here for the same reason, and before the box starts to fade in, so no section flashes.
					stopReveal = WhatsNew.revealSections( this );

					$( 'body' )
						.addClass( 'sugar-calendar-whats-new-is-open' )
						.css( '--sugar-calendar-body-scrollbar-width', scrollbarWidth + 'px' );
				},
				onOpen() {
					this.$jconfirmBox.trigger( 'focus' );
				},
				onDestroy() {
					WhatsNew.instance = null;
					releaseFocus();
					stopReveal();

					$( 'body' )
						.removeClass( 'sugar-calendar-whats-new-is-open' )
						.css( '--sugar-calendar-body-scrollbar-width', '' );

					if ( returnFocusTo ) {
						returnFocusTo.focus();
					}
				},
			} );
		},

		/**
		 * Fade each block and the footer in as it scrolls into the modal's view, once.
		 *
		 * The hidden starting state applies only under the class added here, so without
		 * IntersectionObserver nothing is hidden. The stylesheet leaves out the motion for
		 * reduced-motion users. The header arrives with the box's own fade.
		 *
		 * @since 3.20.0
		 *
		 * @param {Object} modal jquery-confirm instance.
		 *
		 * @return {Function} Stops watching.
		 */
		revealSections( modal ) {
			if ( ! ( 'IntersectionObserver' in window ) ) {
				return () => {};
			}

			// Sections that come into view together start this far apart.
			const stagger = 80;

			// The sections visible on open wait for the box's fade to get going, so the header leads.
			let delay = 150;

			// A section shows once it fills a quarter of the pane, or half of itself when shorter: a sliver
			// at the bottom edge would play the motion out of sight, and the footer must still show at the end.
			const isWellInView = ( entry ) => entry.isIntersecting &&
				entry.intersectionRect.height >= Math.min( entry.rootBounds.height / 4, entry.boundingClientRect.height / 2 );

			const $root = modal.$content.find( '.sugar-calendar-whats-new' ).addClass( 'sugar-calendar-whats-new--animate' );

			const observer = new window.IntersectionObserver(
				( entries ) => {
					entries
						.filter( isWellInView )
						.forEach( ( entry, index ) => {
							entry.target.style.transitionDelay = ( delay + ( index * stagger ) ) + 'ms';
							entry.target.classList.add( 'is-visible' );
							observer.unobserve( entry.target );
						} );

					delay = 0;
				},
				{
					root: modal.$contentPane[ 0 ],
					// A check every tenth of a section, up to the half that always qualifies.
					threshold: [ 0, 0.1, 0.2, 0.3, 0.4, 0.5 ],
				}
			);

			$root.find( '.sugar-calendar-whats-new__block, .sugar-calendar-whats-new__footer' ).each( function() {
				observer.observe( this );
			} );

			return () => observer.disconnect();
		},

		/**
		 * Give jquery-confirm's close icon (a plain div) a name and keyboard access.
		 *
		 * @since 3.20.0
		 *
		 * @param {Object} modal jquery-confirm instance.
		 */
		makeCloseIconAccessible( modal ) {
			modal.$closeIcon
				.attr( {
					role: 'button',
					tabindex: 0,
					'aria-label': settings.closeLabel,
				} )
				.on( 'keydown', function( e ) {
					if ( e.key === 'Enter' || e.key === ' ' ) {
						e.preventDefault();
						modal.close();
					}
				} );
		},
	};

	$( WhatsNew.init );
}( jQuery ) );
