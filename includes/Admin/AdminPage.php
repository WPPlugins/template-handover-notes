<?php
/**
 * Central "Template Notes" dashboard.
 *
 * @package TemplateHandoverNotes
 */

namespace TemplateHandoverNotes\Admin;

use TemplateHandoverNotes\Capabilities;
use TemplateHandoverNotes\Compatibility;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers Tools → Template Notes (D8) and loads its React app.
 */
final class AdminPage {

	public const SLUG   = 'tehano-notes';
	public const HANDLE = 'tehano-admin';

	/**
	 * Screen hook suffix returned by add_submenu_page().
	 *
	 * @var string|false
	 */
	private $hook_suffix = false;

	/**
	 * Hook registration.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Add the submenu page.
	 */
	public function add_menu(): void {
		$this->hook_suffix = add_submenu_page(
			'tools.php',
			__( 'Template Notes', 'template-handover-notes' ),
			__( 'Template Notes', 'template-handover-notes' ),
			Capabilities::MANAGE_NOTES,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Load the dashboard bundle on this screen only (TSD §10.3).
	 *
	 * @param string $hook_suffix Current admin screen.
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( $hook_suffix !== $this->hook_suffix || ! Capabilities::current_user_can_manage_notes() ) {
			return;
		}

		$asset_file = TEHANO_DIR . 'build/admin.asset.php';
		if ( ! is_readable( $asset_file ) ) {
			return;
		}

		$asset = require $asset_file;

		wp_enqueue_script( self::HANDLE, plugins_url( 'build/admin.js', TEHANO_FILE ), $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( self::HANDLE, 'template-handover-notes', TEHANO_DIR . 'languages' );
		wp_add_inline_script(
			self::HANDLE,
			'window.tehanoAdmin = ' . wp_json_encode( array( 'isBlockTheme' => Compatibility::is_block_theme() ) ) . ';',
			'before'
		);

		if ( is_readable( TEHANO_DIR . 'build/admin.css' ) ) {
			wp_enqueue_style( self::HANDLE, plugins_url( 'build/admin.css', TEHANO_FILE ), array( 'wp-components' ), $asset['version'] );
		}
	}

	/**
	 * Page shell; the table is rendered by the React app.
	 */
	public function render(): void {
		if ( ! Capabilities::current_user_can_manage_notes() ) {
			wp_die( esc_html__( 'You are not allowed to view handover notes.', 'template-handover-notes' ), 403 );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Template Notes', 'template-handover-notes' ); ?></h1>
			<div id="tehano-admin-root">
				<noscript><?php esc_html_e( 'The Template Notes dashboard needs JavaScript.', 'template-handover-notes' ); ?></noscript>
			</div>
		</div>
		<?php
	}
}
