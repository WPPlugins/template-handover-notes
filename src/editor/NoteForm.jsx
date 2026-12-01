/**
 * Create / edit form: short title and plain-text body.
 */
import {
	Button,
	Notice,
	TextControl,
	TextareaControl,
} from '@wordpress/components';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

export const TITLE_MAX = 120;
export const BODY_MAX = 5000;

/**
 * @param {Object}   props
 * @param {Object}   [props.note]     Note being edited; omitted for create.
 * @param {Function} props.onSubmit   Receives { title, body }; returns a promise.
 * @param {Function} [props.onCancel] Cancel handler (edit mode).
 */
export default function NoteForm( { note, onSubmit, onCancel } ) {
	const [ title, setTitle ] = useState( note?.title ?? '' );
	const [ body, setBody ] = useState( note?.body ?? '' );
	const [ isSaving, setIsSaving ] = useState( false );
	const [ error, setError ] = useState( null );

	// Edit mode: move focus into the form. Create mode: back to the title
	// after a save, ready for the next note.
	const titleRef = useRef();
	useEffect( () => {
		if ( note ) {
			titleRef.current?.focus();
		}
	}, [] ); // eslint-disable-line react-hooks/exhaustive-deps -- On mount only.

	const canSubmit = title.trim() !== '' && body.trim() !== '' && ! isSaving;

	const submit = async ( event ) => {
		event.preventDefault();
		if ( ! canSubmit ) {
			return;
		}
		setIsSaving( true );
		setError( null );
		try {
			await onSubmit( { title, body } );
			if ( ! note ) {
				setTitle( '' );
				setBody( '' );
				titleRef.current?.focus();
			}
		} catch ( requestError ) {
			setError(
				requestError?.message ||
					__(
						'The note could not be saved.',
						'template-handover-notes'
					)
			);
		} finally {
			setIsSaving( false );
		}
	};

	return (
		<form className="tehano-note-form" onSubmit={ submit }>
			{ error && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }
			<TextControl
				ref={ titleRef }
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Title', 'template-handover-notes' ) }
				value={ title }
				onChange={ setTitle }
				maxLength={ TITLE_MAX }
				required
			/>
			<TextareaControl
				__nextHasNoMarginBottom
				label={ __( 'Note', 'template-handover-notes' ) }
				value={ body }
				onChange={ setBody }
				maxLength={ BODY_MAX }
				rows={ 4 }
				required
			/>
			<div className="tehano-note-form__actions">
				<Button
					__next40pxDefaultSize
					variant="primary"
					type="submit"
					isBusy={ isSaving }
					disabled={ ! canSubmit }
					accessibleWhenDisabled
				>
					{ note
						? __( 'Save changes', 'template-handover-notes' )
						: __( 'Add note', 'template-handover-notes' ) }
				</Button>
				{ onCancel && (
					<Button
						__next40pxDefaultSize
						variant="tertiary"
						onClick={ onCancel }
						disabled={ isSaving }
					>
						{ __( 'Cancel', 'template-handover-notes' ) }
					</Button>
				) }
			</div>
		</form>
	);
}
