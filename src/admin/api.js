/**
 * tehano/v1 REST client for the dashboard.
 */
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';

import { fetchWithHeaders } from '../editor/api';

export { updateNote } from '../editor/api';

export const PER_PAGE = 20;

/**
 * One page of notes matching the dashboard filters.
 *
 * @param {Object}      filters  status, target_type, search, page.
 * @param {AbortSignal} [signal] Abort signal.
 * @return {Promise<{notes: Object[], total: number, totalPages: number}>} Page.
 */
export async function fetchNotes( filters, signal ) {
	const query = { per_page: PER_PAGE, page: filters.page };
	for ( const key of [ 'status', 'target_type', 'search' ] ) {
		if ( filters[ key ] ) {
			query[ key ] = filters[ key ];
		}
	}

	const response = await fetchWithHeaders( {
		path: addQueryArgs( '/tehano/v1/notes', query ),
		signal,
	} );

	return {
		notes: await response.json(),
		total: parseInt( response.headers.get( 'X-WP-Total' ), 10 ) || 0,
		totalPages:
			parseInt( response.headers.get( 'X-WP-TotalPages' ), 10 ) || 0,
	};
}

/**
 * Open and Resolved totals.
 *
 * @return {Promise<{open: number, resolved: number}>} Counts.
 */
export function fetchSummary() {
	return apiFetch( { path: '/tehano/v1/summary' } );
}
