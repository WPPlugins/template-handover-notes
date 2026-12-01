/**
 * Editor context adapter.
 *
 * The only module that knows which editor data selectors identify the open
 * template or template part (CLAUDE.md §5.2). Everything else consumes the
 * `{ type, id }` target it returns.
 */
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { useMemo } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';

export const SUPPORTED_TARGET_TYPES = [ 'wp_template', 'wp_template_part' ];

/**
 * Whether a value has the `theme-slug//template-slug` shape.
 *
 * @param {*} id Candidate target ID.
 * @return {boolean} True when the ID has exactly one `//` with text on both sides.
 */
export function isValidTargetId( id ) {
	if ( typeof id !== 'string' ) {
		return false;
	}
	const parts = id.split( '//' );
	return parts.length === 2 && parts[ 0 ] !== '' && parts[ 1 ] !== '';
}

/**
 * Read the current target from the editor stores.
 *
 * @param {Function} select Registry `select`.
 * @return {{type: string, id: string}|null} The target, or null when the
 *         edited entity is not a supported template or template part.
 */
export function getEditorTarget( select ) {
	const editor = select( editorStore );
	const type = editor.getCurrentPostType();
	const id = editor.getCurrentPostId();

	if (
		! SUPPORTED_TARGET_TYPES.includes( type ) ||
		! isValidTargetId( id )
	) {
		return null;
	}

	return { type, id };
}

/**
 * Display label for a target, from the core-data record the editor loaded.
 * For display only: the server derives the stored label itself.
 *
 * @param {Function}                   select Registry `select`.
 * @param {{type: string, id: string}} target Target.
 * @return {string} Title, falling back to the slug part of the ID.
 */
export function getTargetLabel( select, target ) {
	const record = select( coreStore ).getEditedEntityRecord(
		'postType',
		target.type,
		target.id
	);
	const title =
		typeof record?.title === 'string' ? record.title : record?.title?.raw;

	return decodeEntities( title || target.id.split( '//' )[ 1 ] );
}

/**
 * React hook returning the current target with its label (or null),
 * re-rendering when the editor switches to another entity.
 *
 * @return {{type: string, id: string, label: string}|null} Current target.
 */
export function useEditorTarget() {
	// Primitives only, so consumers get a stable object per target.
	const { type, id, label } = useSelect( ( select ) => {
		const target = getEditorTarget( select );
		return target
			? { ...target, label: getTargetLabel( select, target ) }
			: { type: null, id: null, label: '' };
	}, [] );

	return useMemo(
		() => ( type ? { type, id, label } : null ),
		[ type, id, label ]
	);
}
