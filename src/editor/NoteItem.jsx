/**
 * One note: text, creator, dates, status and actions.
 */
import { Button, Notice } from '@wordpress/components';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import formatDate from '../shared/formatDate';
import StatusBadge from '../shared/StatusBadge';
import NoteForm from './NoteForm';

/**
 * @param {Object}   props
 * @param {Object}   props.note     Note from the API.
 * @param {Function} props.onUpdate Receives (id, changes); returns a promise.
 */
export default function NoteItem( { note, onUpdate } ) {
	const [ isEditing, setIsEditing ] = useState( false );
	const [ isBusy, setIsBusy ] = useState( false );
	const [ error, setError ] = useState( null );
	const resolved = note.status === 'resolved';

	// Return keyboard focus to the Edit button when the edit form closes,
	// instead of losing it with the unmounted form.
	const editButtonRef = useRef();
	const restoreFocus = useRef( false );
	useEffect( () => {
		if ( ! isEditing && restoreFocus.current ) {
			restoreFocus.current = false;
			editButtonRef.current?.focus();
		}
	}, [ isEditing ] );
	const closeEditor = () => {
		restoreFocus.current = true;
		setIsEditing( false );
	};

	const toggleStatus = async () => {
		setIsBusy( true );
		setError( null );
		try {
			await onUpdate( note.id, {
				status: resolved ? 'open' : 'resolved',
			} );
		} catch ( requestError ) {
			setError(
				requestError?.message ||
					__(
						'The status could not be changed.',
						'template-handover-notes'
					)
			);
		} finally {
			setIsBusy( false );
		}
	};

	if ( isEditing ) {
		return (
			<li className="tehano-note">
				<NoteForm
					note={ note }
					onSubmit={ async ( fields ) => {
						await onUpdate( note.id, fields );
						closeEditor();
					} }
					onCancel={ closeEditor }
				/>
			</li>
		);
	}

	return (
		<li className={ `tehano-note${ resolved ? ' is-resolved' : '' }` }>
			<div className="tehano-note__header">
				<h3 className="tehano-note__title">{ note.title }</h3>
				<StatusBadge status={ note.status } />
			</div>
			{ /* Rendered as text: React escapes it; never dangerouslySetInnerHTML. */ }
			<p className="tehano-note__body">{ note.body }</p>
			<p className="tehano-note__meta">
				{ sprintf(
					/* translators: 1: user display name, 2: date and time. */
					__( 'By %1$s · %2$s', 'template-handover-notes' ),
					note.created_by.name,
					formatDate( note.created_at )
				) }
			</p>
			{ resolved && note.resolved_by && (
				<p className="tehano-note__meta">
					{ sprintf(
						/* translators: 1: user display name, 2: date and time. */
						__(
							'Resolved by %1$s · %2$s',
							'template-handover-notes'
						),
						note.resolved_by.name,
						formatDate( note.resolved_at )
					) }
				</p>
			) }
			{ error && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }
			<div className="tehano-note__actions">
				<Button
					size="compact"
					variant="secondary"
					onClick={ toggleStatus }
					isBusy={ isBusy }
					disabled={ isBusy }
					accessibleWhenDisabled
				>
					{ resolved
						? __( 'Reopen', 'template-handover-notes' )
						: __( 'Mark resolved', 'template-handover-notes' ) }
				</Button>
				<Button
					ref={ editButtonRef }
					size="compact"
					variant="tertiary"
					onClick={ () => setIsEditing( true ) }
					disabled={ isBusy }
					label={ sprintf(
						/* translators: %s: note title. */
						__( 'Edit note: %s', 'template-handover-notes' ),
						note.title
					) }
					showTooltip={ false }
				>
					{ __( 'Edit', 'template-handover-notes' ) }
				</Button>
			</div>
		</li>
	);
}
