/**
 * Site Editor entry point. Only enqueued on the Site Editor screen
 * (see includes/Editor/EditorAssets.php).
 */
import { registerPlugin } from '@wordpress/plugins';

import EditorPlugin from './EditorPlugin';
import '../styles/editor.scss';

registerPlugin( 'template-handover-notes', { render: EditorPlugin } );
