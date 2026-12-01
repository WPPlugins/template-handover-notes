<?php
/**
 * Central THN permission policy.
 *
 * @package TemplateHandoverNotes
 */

namespace TemplateHandoverNotes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every THN screen and REST route asks this class, never a role name.
 */
final class Capabilities {

	/**
	 * The v1 gate: the same capability that manages Site Editor templates.
	 */
	public const MANAGE_NOTES = 'edit_theme_options';

	/**
	 * Whether the current user may read and manage THN notes.
	 */
	public static function current_user_can_manage_notes(): bool {
		return current_user_can( self::MANAGE_NOTES );
	}
}
