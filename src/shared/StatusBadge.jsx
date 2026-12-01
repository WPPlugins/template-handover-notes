/**
 * Open / Resolved status label.
 */
import { __ } from '@wordpress/i18n';

/**
 * Status label shown as text and icon, never colour alone (CLAUDE.md §9.3).
 *
 * @param {Object} props
 * @param {string} props.status `open` or `resolved`.
 */
export default function StatusBadge( { status } ) {
	const resolved = status === 'resolved';

	return (
		<span
			className={ `tehano-status tehano-status--${ resolved ? 'resolved' : 'open' }` }
		>
			<span aria-hidden="true">{ resolved ? '✓' : '○' }</span>{ ' ' }
			{ resolved
				? __( 'Resolved', 'template-handover-notes' )
				: __( 'Open', 'template-handover-notes' ) }
		</span>
	);
}
