<?php
/**
 * Plugin bootstrap.
 *
 * @package TemplateHandoverNotes
 */

namespace TemplateHandoverNotes;

use TemplateHandoverNotes\Admin\AdminPage;
use TemplateHandoverNotes\Content\NotePostType;
use TemplateHandoverNotes\Editor\EditorAssets;
use TemplateHandoverNotes\Notes\NoteRepository;
use TemplateHandoverNotes\Notes\NoteService;
use TemplateHandoverNotes\Rest\NotesController;
use TemplateHandoverNotes\Rest\Routes;
use TemplateHandoverNotes\Target\TargetResolver;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires services to WordPress hooks. Holds no business logic.
 */
final class Plugin {

	/**
	 * Entry point, hooked to plugins_loaded.
	 */
	public static function boot(): void {
		if ( ! Compatibility::is_supported() ) {
			add_action( 'admin_notices', array( Compatibility::class, 'render_notice' ) );
			return;
		}

		( new self() )->register_hooks();
	}

	/**
	 * Register the hooks of each service.
	 */
	private function register_hooks(): void {
		$notes = new NoteService( new NoteRepository(), new TargetResolver() );

		( new NotePostType() )->register();
		( new Routes( new NotesController( $notes ) ) )->register();
		( new EditorAssets() )->register();

		if ( is_admin() ) {
			( new AdminPage() )->register();
		}
	}
}
