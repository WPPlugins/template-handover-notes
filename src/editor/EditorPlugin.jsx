/**
 * THN Site Editor sidebar registration.
 */
import { PluginSidebar, PluginSidebarMoreMenuItem } from '@wordpress/editor';
import { __ } from '@wordpress/i18n';

import NoteSidebar from './NoteSidebar';

export const SIDEBAR_NAME = 'tehano-sidebar';

export default function EditorPlugin() {
	const title = __( 'Template Handover Notes', 'template-handover-notes' );

	return (
		<>
			<PluginSidebarMoreMenuItem target={ SIDEBAR_NAME } icon="clipboard">
				{ title }
			</PluginSidebarMoreMenuItem>
			<PluginSidebar
				name={ SIDEBAR_NAME }
				title={ title }
				icon="clipboard"
				className="tehano-sidebar"
			>
				<NoteSidebar />
			</PluginSidebar>
		</>
	);
}
