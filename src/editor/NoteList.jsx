/**
 * Notes for the active target, Open first then Resolved.
 */
import { __ } from '@wordpress/i18n';

import NoteItem from './NoteItem';

/**
 * @param {Object}   props
 * @param {Object[]} props.notes    Notes for the target.
 * @param {Function} props.onUpdate Passed to each NoteItem.
 */
export default function NoteList( { notes, onUpdate } ) {
	if ( notes.length === 0 ) {
		return (
			<p className="tehano-empty" data-testid="tehano-empty">
				{ __(
					'No handover notes for this target yet.',
					'template-handover-notes'
				) }
			</p>
		);
	}

	const groups = [
		[ 'open', __( 'Open', 'template-handover-notes' ) ],
		[ 'resolved', __( 'Resolved', 'template-handover-notes' ) ],
	];

	return groups.map( ( [ status, heading ] ) => {
		const items = notes.filter( ( note ) => note.status === status );
		if ( items.length === 0 ) {
			return null;
		}
		return (
			<section
				key={ status }
				className="tehano-note-group"
				aria-label={ heading }
			>
				<h2 className="tehano-note-group__heading">
					{ heading }{ ' ' }
					<span className="tehano-count">({ items.length })</span>
				</h2>
				<ul className="tehano-notes">
					{ items.map( ( note ) => (
						<NoteItem
							key={ note.id }
							note={ note }
							onUpdate={ onUpdate }
						/>
					) ) }
				</ul>
			</section>
		);
	} );
}
