/**
 * Dashboard entry point. Only enqueued on Tools → Template Notes
 * (see includes/Admin/AdminPage.php).
 */
import { createRoot } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';

import AdminNotesApp from './AdminNotesApp';
import '../styles/admin.scss';

domReady( () => {
	const root = document.getElementById( 'tehano-admin-root' );
	if ( root ) {
		createRoot( root ).render(
			<AdminNotesApp
				isBlockTheme={ !! window.tehanoAdmin?.isBlockTheme }
			/>
		);
	}
} );
