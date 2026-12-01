/**
 * tehano/v1 REST client for the editor. Uses api-fetch, which carries the
 * WordPress REST nonce (CLAUDE.md §7.2).
 */
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';

export const PER_PAGE = 20;

/**
 * GET with headers (for pagination). With `parse: false`, api-fetch rejects
 * with the raw Response on HTTP errors, so unwrap it into the server's
 * `{ code, message }` error like a parsed request would.
 *
 * @param {Object} options api-fetch options.
 * @return {Promise<Response>} Successful response.
 */
export async function fetchWithHeaders( options ) {
	try {
		return await apiFetch( { ...options, parse: false } );
	} catch ( error ) {
		if (
			typeof window.Response === 'function' &&
			error instanceof window.Response
		) {
			let body = null;
			try {
				body = await error.json();
			} catch {}
			throw body?.message
				? body
				: { code: 'tehano_http_error', status: error.status };
		}
		throw error;
	}
}

/**
 * Fetch one page of notes for a target, newest first.
 *
 * @param {{type: string, id: string}} target   Target.
 * @param {number}                     page     Page number.
 * @param {AbortSignal}                [signal] Abort signal.
 * @return {Promise<{notes: Object[], totalPages: number}>} Page of notes.
 */
export async function fetchTargetNotes( target, page, signal ) {
	const response = await fetchWithHeaders( {
		path: addQueryArgs( '/tehano/v1/notes', {
			target_type: target.type,
			target_id: target.id,
			page,
			per_page: PER_PAGE,
		} ),
		signal,
	} );

	return {
		notes: await response.json(),
		totalPages:
			parseInt( response.headers.get( 'X-WP-TotalPages' ), 10 ) || 1,
	};
}

/**
 * Create a note. The server derives author, status, label and theme.
 *
 * @param {{type: string, id: string}}    target Target.
 * @param {{title: string, body: string}} fields Note text.
 * @return {Promise<Object>} Created note.
 */
export function createNote( target, { title, body } ) {
	return apiFetch( {
		path: '/tehano/v1/notes',
		method: 'POST',
		data: { target_type: target.type, target_id: target.id, title, body },
	} );
}

/**
 * Edit a note's text or change its status.
 *
 * @param {number} id      Note ID.
 * @param {Object} changes Any of title, body, status.
 * @return {Promise<Object>} Updated note.
 */
export function updateNote( id, changes ) {
	return apiFetch( {
		path: `/tehano/v1/notes/${ id }`,
		method: 'PATCH',
		data: changes,
	} );
}
