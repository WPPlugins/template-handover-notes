/**
 * Paginated notes table.
 */
import { Button } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import formatDate from '../shared/formatDate';
import StatusBadge from '../shared/StatusBadge';

const TYPE_LABELS = {
	wp_template: __( 'Template', 'template-handover-notes' ),
	wp_template_part: __( 'Template part', 'template-handover-notes' ),
};

function TargetCell( { note } ) {
	return (
		<>
			<strong>{ note.target_label }</strong>
			<br />
			<span className="tehano-muted">
				{ TYPE_LABELS[ note.target_type ] }
			</span>
			<br />
			<code className="tehano-target-id">{ note.target_id }</code>
			{ ! note.target_available && (
				<>
					<br />
					<span
						className="tehano-unavailable"
						data-testid="tehano-unavailable"
					>
						<span aria-hidden="true">⚠ </span>
						{ __(
							'Target unavailable in the active theme. The note is kept.',
							'template-handover-notes'
						) }
					</span>
				</>
			) }
		</>
	);
}

function Actions( { note, onToggleStatus } ) {
	const [ isBusy, setIsBusy ] = useState( false );
	const resolved = note.status === 'resolved';

	const toggle = async () => {
		setIsBusy( true );
		try {
			await onToggleStatus( note );
		} finally {
			setIsBusy( false );
		}
	};

	return (
		<div className="tehano-row-actions">
			<Button
				size="compact"
				variant="secondary"
				onClick={ toggle }
				isBusy={ isBusy }
				disabled={ isBusy }
				accessibleWhenDisabled
				label={
					resolved
						? sprintf(
								/* translators: %s: note title. */
								__( 'Reopen: %s', 'template-handover-notes' ),
								note.title
							)
						: sprintf(
								/* translators: %s: note title. */
								__(
									'Mark resolved: %s',
									'template-handover-notes'
								),
								note.title
							)
				}
				showTooltip={ false }
			>
				{ resolved
					? __( 'Reopen', 'template-handover-notes' )
					: __( 'Mark resolved', 'template-handover-notes' ) }
			</Button>
			{ note.edit_url && (
				<Button size="compact" variant="link" href={ note.edit_url }>
					{ __( 'Open in Site Editor', 'template-handover-notes' ) }
					<span className="screen-reader-text">
						{ ' ' }
						{ sprintf(
							/* translators: %s: template or template part name. */
							__( '(%s)', 'template-handover-notes' ),
							note.target_label
						) }
					</span>
				</Button>
			) }
		</div>
	);
}

/**
 * @param {Object}   props
 * @param {Object[]} props.notes          Notes on this page.
 * @param {Function} props.onToggleStatus Receives a note; returns a promise.
 */
export default function NotesTable( { notes, onToggleStatus } ) {
	return (
		<table className="wp-list-table widefat fixed tehano-table">
			<caption className="screen-reader-text">
				{ __( 'Handover notes', 'template-handover-notes' ) }
			</caption>
			<thead>
				<tr>
					<th scope="col">
						{ __( 'Note', 'template-handover-notes' ) }
					</th>
					<th scope="col">
						{ __( 'Target', 'template-handover-notes' ) }
					</th>
					<th scope="col">
						{ __( 'Status', 'template-handover-notes' ) }
					</th>
					<th scope="col">
						{ __( 'Created', 'template-handover-notes' ) }
					</th>
					<th scope="col">
						{ __(
							'Last status change',
							'template-handover-notes'
						) }
					</th>
					<th scope="col">
						{ __( 'Actions', 'template-handover-notes' ) }
					</th>
				</tr>
			</thead>
			<tbody>
				{ notes.map( ( note ) => (
					<tr key={ note.id } data-testid="tehano-row">
						<td>
							<strong>{ note.title }</strong>
							<p className="tehano-body">{ note.body }</p>
						</td>
						<td>
							<TargetCell note={ note } />
						</td>
						<td>
							<StatusBadge status={ note.status } />
						</td>
						<td>
							{ note.created_by.name }
							<br />
							<span className="tehano-muted">
								{ formatDate( note.created_at ) }
							</span>
						</td>
						<td>
							{ formatDate( note.status_changed_at ) }
							{ note.resolved_by && (
								<>
									<br />
									<span className="tehano-muted">
										{ sprintf(
											/* translators: %s: user display name. */
											__(
												'Resolved by %s',
												'template-handover-notes'
											),
											note.resolved_by.name
										) }
									</span>
								</>
							) }
						</td>
						<td>
							<Actions
								note={ note }
								onToggleStatus={ onToggleStatus }
							/>
						</td>
					</tr>
				) ) }
			</tbody>
		</table>
	);
}
