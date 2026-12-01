<?php
/**
 * Uninstall handler.
 *
 * Notes are preserved on uninstall (CLAUDE.md §6.4, TSD §10.2). Deleting
 * them needs a separate, explicit, opt-in product decision; until then this
 * file intentionally removes nothing.
 *
 * @package TemplateHandoverNotes
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
