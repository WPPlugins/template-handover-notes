/**
 * Notes for the active target, reset on every target change so the sidebar
 * never shows the previous target's notes (CLAUDE.md §9.1).
 */
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';

import { fetchTargetNotes } from './api';

const INITIAL = {
	notes: [],
	page: 0,
	totalPages: 0,
	status: 'idle',
	error: null,
};

/**
 * @param {{type: string, id: string}|null} target Active target.
 * @return {Object} State plus loadMore, replaceNote and prependNote.
 */
export default function useTargetNotes( target ) {
	const [ state, setState ] = useState( INITIAL );
	const key = target ? `${ target.type }|${ target.id }` : null;
	// The committed target. Set only in the effect below, never during render:
	// the editor can start and discard renders with a transient target, and a
	// render-time write would then drop a valid response as stale.
	const activeKeyRef = useRef( null );

	const load = useCallback(
		async ( page, signal ) => {
			const requestKey = key;
			setState( ( prev ) => ( {
				...prev,
				status: 'loading',
				error: null,
			} ) );
			try {
				const result = await fetchTargetNotes( target, page, signal );
				// Drop responses for a target the editor has since left.
				if ( activeKeyRef.current !== requestKey ) {
					return;
				}
				setState( ( prev ) => ( {
					notes:
						page === 1
							? result.notes
							: [ ...prev.notes, ...result.notes ],
					page,
					totalPages: result.totalPages,
					status: 'ready',
					error: null,
				} ) );
			} catch ( error ) {
				if (
					error?.name === 'AbortError' ||
					activeKeyRef.current !== requestKey
				) {
					return;
				}
				setState( ( prev ) => ( { ...prev, status: 'error', error } ) );
			}
		},
		// eslint-disable-next-line react-hooks/exhaustive-deps -- `key` identifies `target`.
		[ key ]
	);

	useEffect( () => {
		activeKeyRef.current = key;
		setState( INITIAL );
		if ( ! key ) {
			return;
		}
		const controller = new window.AbortController();
		load( 1, controller.signal );
		return () => controller.abort();
	}, [ key, load ] );

	const loadMore = useCallback(
		() => load( state.page + 1 ),
		[ load, state.page ]
	);

	const replaceNote = useCallback( ( note ) => {
		setState( ( prev ) => ( {
			...prev,
			notes: prev.notes.map( ( item ) =>
				item.id === note.id ? note : item
			),
		} ) );
	}, [] );

	const prependNote = useCallback( ( note ) => {
		setState( ( prev ) => ( { ...prev, notes: [ note, ...prev.notes ] } ) );
	}, [] );

	return {
		...state,
		hasMore: state.page < state.totalPages,
		retry: () => load( 1 ),
		loadMore,
		replaceNote,
		prependNote,
	};
}
