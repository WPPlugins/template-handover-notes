/**
 * Dashboard composition: counts, filters, table, pagination and states.
 */
import { Button, Notice, Spinner } from '@wordpress/components';
import { useDebounce } from '@wordpress/compose';
import { useCallback, useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

import { fetchNotes, fetchSummary, updateNote } from './api';
import Filters from './Filters';
import NotesTable from './NotesTable';

const INITIAL_FILTERS = { status: '', target_type: '', search: '', page: 1 };

export default function AdminNotesApp( { isBlockTheme } ) {
	const [ filters, setFilters ] = useState( INITIAL_FILTERS );
	const [ query, setQuery ] = useState( INITIAL_FILTERS );
	const [ result, setResult ] = useState( {
		notes: [],
		total: 0,
		totalPages: 0,
	} );
	const [ summary, setSummary ] = useState( null );
	const [ status, setStatus ] = useState( 'loading' );
	const [ error, setError ] = useState( null );
	const [ actionError, setActionError ] = useState( null );

	const applyQuery = useDebounce( setQuery, 300 );

	const updateFilters = ( changes ) => {
		const next = { ...filters, ...changes, page: changes.page ?? 1 };
		setFilters( next );
		if ( 'search' in changes ) {
			applyQuery( next );
		} else {
			setQuery( next );
		}
	};

	const loadSummary = useCallback( () => {
		fetchSummary()
			.then( setSummary )
			.catch( () => setSummary( null ) );
	}, [] );

	const load = useCallback( ( currentQuery, signal ) => {
		setStatus( 'loading' );
		setError( null );
		fetchNotes( currentQuery, signal )
			.then( ( page ) => {
				setResult( page );
				setStatus( 'ready' );
			} )
			.catch( ( requestError ) => {
				if ( requestError?.name !== 'AbortError' ) {
					setError( requestError );
					setStatus( 'error' );
				}
			} );
	}, [] );

	useEffect( () => {
		const controller = new window.AbortController();
		load( query, controller.signal );
		return () => controller.abort();
	}, [ query, load ] );

	useEffect( loadSummary, [ loadSummary ] );

	const toggleStatus = async ( note ) => {
		setActionError( null );
		try {
			const updated = await updateNote( note.id, {
				status: note.status === 'resolved' ? 'open' : 'resolved',
			} );
			setResult( ( prev ) => ( {
				...prev,
				notes: prev.notes.map( ( item ) =>
					item.id === updated.id ? updated : item
				),
			} ) );
			loadSummary();
		} catch ( requestError ) {
			setActionError(
				requestError?.message ||
					__(
						'The status could not be changed.',
						'template-handover-notes'
					)
			);
		}
	};

	const isFiltered = query.status || query.target_type || query.search;

	return (
		<div className="tehano-admin">
			{ ! isBlockTheme && (
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'The active theme is not a block theme, so the Site Editor is unavailable. Existing notes are still listed here.',
						'template-handover-notes'
					) }
				</Notice>
			) }

			<ul
				className="tehano-summary"
				aria-label={ __( 'Note totals', 'template-handover-notes' ) }
			>
				<li>
					<span
						className="tehano-summary__count"
						data-testid="tehano-summary-open"
					>
						{ summary ? summary.open : '–' }
					</span>{ ' ' }
					{ __( 'Open', 'template-handover-notes' ) }
				</li>
				<li>
					<span
						className="tehano-summary__count"
						data-testid="tehano-summary-resolved"
					>
						{ summary ? summary.resolved : '–' }
					</span>{ ' ' }
					{ __( 'Resolved', 'template-handover-notes' ) }
				</li>
			</ul>

			<Filters filters={ filters } onChange={ updateFilters } />

			{ actionError && (
				<Notice
					status="error"
					onRemove={ () => setActionError( null ) }
				>
					{ actionError }
				</Notice>
			) }

			<div aria-live="polite" aria-busy={ status === 'loading' }>
				{ status === 'loading' && (
					<p className="tehano-loading">
						<Spinner />{ ' ' }
						{ __( 'Loading notes…', 'template-handover-notes' ) }
					</p>
				) }

				{ status === 'error' && (
					<Notice status="error" isDismissible={ false }>
						<p>
							{ error?.message ||
								__(
									'Notes could not be loaded.',
									'template-handover-notes'
								) }
						</p>
						<Button variant="link" onClick={ () => load( query ) }>
							{ __( 'Try again', 'template-handover-notes' ) }
						</Button>
					</Notice>
				) }

				{ status === 'ready' && result.notes.length === 0 && (
					<p className="tehano-empty" data-testid="tehano-empty">
						{ isFiltered
							? __(
									'No notes match these filters.',
									'template-handover-notes'
								)
							: __(
									'No handover notes yet. Add one from the Site Editor sidebar while editing a template or template part.',
									'template-handover-notes'
								) }
					</p>
				) }

				{ status === 'ready' && result.notes.length > 0 && (
					<>
						<p className="tehano-muted">
							{ sprintf(
								/* translators: %d: number of notes. */
								_n(
									'%d note',
									'%d notes',
									result.total,
									'template-handover-notes'
								),
								result.total
							) }
						</p>
						<NotesTable
							notes={ result.notes }
							onToggleStatus={ toggleStatus }
						/>
					</>
				) }
			</div>

			{ result.totalPages > 1 && (
				<nav
					className="tehano-pagination"
					aria-label={ __(
						'Notes pages',
						'template-handover-notes'
					) }
				>
					<Button
						variant="secondary"
						disabled={ query.page <= 1 }
						accessibleWhenDisabled
						onClick={ () =>
							updateFilters( { page: query.page - 1 } )
						}
					>
						{ __( 'Previous page', 'template-handover-notes' ) }
					</Button>
					<span>
						{ sprintf(
							/* translators: 1: current page, 2: total pages. */
							__(
								'Page %1$d of %2$d',
								'template-handover-notes'
							),
							query.page,
							result.totalPages
						) }
					</span>
					<Button
						variant="secondary"
						disabled={ query.page >= result.totalPages }
						accessibleWhenDisabled
						onClick={ () =>
							updateFilters( { page: query.page + 1 } )
						}
					>
						{ __( 'Next page', 'template-handover-notes' ) }
					</Button>
				</nav>
			) }
		</div>
	);
}
