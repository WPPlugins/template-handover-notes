<?php
/**
 * Site Editor deep links.
 *
 * @package TemplateHandoverNotes
 */

namespace TemplateHandoverNotes\Editor;

use TemplateHandoverNotes\Target\TargetResolver;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds Site Editor URLs for a target (TSD §4.4, §14.1).
 *
 * Uses the `p=/<post-type>/<id>` route of the Site Editor router (WP 6.8+);
 * the e2e suite verifies it opens the right target on each supported version.
 */
final class EditorLinks {

	/**
	 * Editor URL for a target, or null for an unsupported/malformed target.
	 *
	 * @param string $type Target type.
	 * @param string $id   Target ID.
	 */
	public static function for_target( string $type, string $id ): ?string {
		if ( ! TargetResolver::is_supported_type( $type ) || ! TargetResolver::is_valid_id( $id ) ) {
			return null;
		}

		return add_query_arg(
			array(
				'p'      => rawurlencode( '/' . $type . '/' . $id ),
				'canvas' => 'edit',
			),
			admin_url( 'site-editor.php' )
		);
	}
}
