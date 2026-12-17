import { __ } from '@wordpress/i18n';
import { PanelBody, ToggleControl } from '@wordpress/components';

/**
 * Shared "details" settings panel for the blocks.
 *
 * @since 3.20.0
 * @param {Object}   props                    Component props.
 * @param {string}   props.title              Panel title.
 * @param {Object}   props.attributes         Block attributes.
 * @param {Function} props.setAttributes      Block `setAttributes` function.
 * @param {boolean}  props.showFeaturedImages Whether to offer the Featured Images toggle.
 * @param {boolean}  props.showProSettings    Whether to offer Pro-only toggles.
 * @return {Object} The panel.
 */
export const DetailsPanel = ( { title, attributes, setAttributes, showFeaturedImages = true, showProSettings = false } ) => (
	<PanelBody title={ title } initialOpen={ true }>
		{ showFeaturedImages && (
			<ToggleControl
				label={ __( 'Show Featured Images', 'sugar-calendar-lite' ) }
				checked={ !! attributes.showFeaturedImages }
				onChange={ ( value ) => setAttributes( { showFeaturedImages: value } ) }
			/>
		) }
		<ToggleControl
			label={ __( 'Show Descriptions', 'sugar-calendar-lite' ) }
			checked={ !! attributes.showDescriptions }
			onChange={ ( value ) => setAttributes( { showDescriptions: value } ) }
		/>
		<ToggleControl
			label={ __( 'Show Tags', 'sugar-calendar-lite' ) }
			checked={ !! attributes.showTags }
			onChange={ ( value ) => setAttributes( { showTags: value } ) }
		/>
		{ showProSettings && (
			<ToggleControl
				label={ __( 'Show Speakers', 'sugar-calendar-lite' ) }
				checked={ !! attributes.showSpeakers }
				onChange={ ( value ) => setAttributes( { showSpeakers: value } ) }
			/>
		) }
		{ showProSettings && (
			<ToggleControl
				label={ __( 'Show Organizers', 'sugar-calendar-lite' ) }
				checked={ !! attributes.showOrganizers }
				onChange={ ( value ) => setAttributes( { showOrganizers: value } ) }
			/>
		) }
	</PanelBody>
);
