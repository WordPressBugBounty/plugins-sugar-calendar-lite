import { useSelect } from '@wordpress/data';

// Default query for organizers.
const defaultOrganizerQuery = { per_page: -1, status: 'publish' };

/**
 * Common function to get the arguments for `getEntityRecords`.
 *
 * @since 3.19.0
 * @param {Object} query Query parameters for fetching organizers.
 * @return {Array} Arguments for `getEntityRecords`.
 */
const getOrganizerQueryArgs = ( query = defaultOrganizerQuery ) => {
	return [ 'postType', 'sc_organizers', query ];
};

/**
 * Fetch organizers using the WordPress REST API.
 *
 * @since 3.19.0
 * @param {Object} query Query parameters for fetching organizers.
 * @return {Array|null} The list of organizers or null if not loaded.
 */
export const useOrganizers = ( query = defaultOrganizerQuery ) => {
	return useSelect( ( select ) => {
		return select( 'core' ).getEntityRecords( ...getOrganizerQueryArgs( query ) );
	} );
};

/**
 * Check if the request to get organizers is resolved.
 *
 * @since 3.19.0
 * @param {Object} query Query parameters for fetching organizers.
 * @return {boolean} True if the resolution is finished, false otherwise.
 */
export const useHasFinishedGettingOrganizers = ( query = defaultOrganizerQuery ) => {
	return useSelect( ( select ) => {
		return select( 'core/data' ).hasFinishedResolution( 'core', 'getEntityRecords', getOrganizerQueryArgs( query ) );
	} );
};

/**
 * Handle organizer selection changes.
 *
 * @since 3.19.0
 * @param {Array|null} selectedOptions The selected organizer options.
 * @param {Function}   setAttributes   The block's `setAttributes` function.
 */
export const onChangeOrganizers = ( selectedOptions, setAttributes ) => {
	const selectedOrganizerIds = selectedOptions ? selectedOptions.map( ( option ) => option.value ) : [];
	setAttributes( { organizers: selectedOrganizerIds } );
};
