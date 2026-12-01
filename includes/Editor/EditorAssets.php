<?php
/**
 * Site Editor asset loading.
 *
 * @package TemplateHandoverNotes
 */

namespace TemplateHandoverNotes\Editor;

use TemplateHandoverNotes\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues the THN sidebar bundle in the Site Editor only (CLAUDE.md §5.1).
 */
final class EditorAssets {

	public const HANDLE = 'tehano-editor';

	/**
	 * Hook into the editor asset pipeline.
	 */
	public function register(): void {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue the sidebar script for authorised users in the Site Editor.
	 */
	public function enqueue(): void {
		if ( ! $this->is_site_editor() || ! Capabilities::current_user_can_manage_notes() ) {
			return;
		}

		$asset_file = TEHANO_DIR . 'build/editor.asset.php';
		if ( ! is_readable( $asset_file ) ) {
			return;
		}

		$asset = require $asset_file;

		wp_enqueue_script(
			self::HANDLE,
			plugins_url( 'build/editor.js', TEHANO_FILE ),
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_set_script_translations( self::HANDLE, 'template-handover-notes', TEHANO_DIR . 'languages' );

		if ( is_readable( TEHANO_DIR . 'build/editor.css' ) ) {
			wp_enqueue_style(
				self::HANDLE,
				plugins_url( 'build/editor.css', TEHANO_FILE ),
				array( 'wp-components' ),
				$asset['version']
			);
		}
	}

	/**
	 * Whether the current admin screen is the Site Editor.
	 */
	private function is_site_editor(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen instanceof \WP_Screen && 'site-editor' === $screen->id;
	}
}
