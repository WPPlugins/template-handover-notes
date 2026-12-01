/**
 * Sidebar body: target identity, create form, note list and states.
 */
import { Button, Notice, PanelBody, Spinner } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { useEffect, useRef } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';

import { createNote, updateNote } from './api';
import { useEditorTarget } from './EditorContext';
import NoteForm from './NoteForm';
import NoteList from './NoteList';
import useTargetNotes from './useTargetNotes';

const TYPE_LABELS = {
	wp_template: __( 'Template', 'template-handover-notes' ),
	wp_template_part: __( 'Template part', 'template-handover-notes' ),
};

export default function NoteSidebar() {
	const target = useEditorTarget();
	const notes = useTargetNotes( target );
	const { createSuccessNotice } = useDispatch( noticesStore );

	// The target a request was started for; results for a target the editor
	// has since left are not shown.
	const targetKey = target ? `${ target.type }|${ target.id }` : null;
	const keyRef = useRef( targetKey );
	// Commit phase only; see useTargetNotes.
	useEffect( () => {
		keyRef.current = targetKey;
	}, [ targetKey ] );

	if ( ! target ) {
		return (
			<PanelBody>
				<p data-testid="tehano-no-target">
					{ __(
						'Handover notes are available for templates and template parts. Open one to see its notes.',
						'template-handover-notes'
					) }
				</p>
			</PanelBody>
		);
	}

	const handleCreate = async ( fields ) => {
		const startedFor = targetKey;
		const note = await createNote( target, fields );
		if ( keyRef.current === startedFor ) {
			notes.prependNote( note );
		}
		createSuccessNotice( __( 'Note added.', 'template-handover-notes' ), {
			type: 'snackbar',
		} );
	};

	const handleUpdate = async ( id, changes ) => {
		const note = await updateNote( id, changes );
		notes.replaceNote( note );
		let message = __( 'Note updated.', 'template-handover-notes' );
		if ( changes.status === 'resolved' ) {
			message = __( 'Note marked resolved.', 'template-handover-notes' );
		} else if ( changes.status === 'open' ) {
			message = __( 'Note reopened.', 'template-handover-notes' );
		}
		createSuccessNotice( message, { type: 'snackbar' } );
	};

	return (
		<>
			<PanelBody>
				<dl
					className="tehano-target"
					data-testid="tehano-target"
					data-target-type={ target.type }
					data-target-id={ target.id }
				>
					<dt>{ TYPE_LABELS[ target.type ] }</dt>
					<dd
						className="tehano-target__label"
						data-testid="tehano-target-label"
					>
						{ target.label }
					</dd>
					<dt className="screen-reader-text">
						{ __( 'Identifier', 'template-handover-notes' ) }
					</dt>
					<dd
						className="tehano-target__id"
						data-testid="tehano-target-id"
					>
						<code>{ target.id }</code>
					</dd>
				</dl>
			</PanelBody>
			<PanelBody
				title={ __( 'Add a note', 'template-handover-notes' ) }
				initialOpen={ false }
			>
				{ /* Remount per target so a half-typed note never moves to another target. */ }
				<NoteForm key={ targetKey } onSubmit={ handleCreate } />
			</PanelBody>
			<PanelBody title={ __( 'Notes', 'template-handover-notes' ) }>
				<div
					aria-live="polite"
					aria-busy={ notes.status === 'loading' }
				>
					{ notes.status === 'error' && (
						<Notice status="error" isDismissible={ false }>
							<p>
								{ notes.error?.message ||
									__(
										'Notes could not be loaded.',
										'template-handover-notes'
									) }
							</p>
							<Button variant="link" onClick={ notes.retry }>
								{ __( 'Try again', 'template-handover-notes' ) }
							</Button>
						</Notice>
					) }
					{ ( notes.status === 'ready' ||
						notes.notes.length > 0 ) && (
						<NoteList
							notes={ notes.notes }
							onUpdate={ handleUpdate }
						/>
					) }
					{ notes.status === 'loading' && (
						<p className="tehano-loading">
							<Spinner />{ ' ' }
							{ __(
								'Loading notes…',
								'template-handover-notes'
							) }
						</p>
					) }
					{ notes.hasMore && notes.status === 'ready' && (
						<Button variant="secondary" onClick={ notes.loadMore }>
							{ __(
								'Load more notes',
								'template-handover-notes'
							) }
						</Button>
					) }
				</div>
			</PanelBody>
		</>
	);
}
