<?php
/**
 * Plugin Name:       Template Handover Notes
 * Description:       Private handover notes for block-theme templates and template parts.
 * Version:           0.1.0
 * Requires at least: 6.9
 * Requires PHP:      8.0
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       template-handover-notes
 * Domain Path:       /languages
 *
 * @package TemplateHandoverNotes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TEHANO_VERSION', '0.1.0' );
define( 'TEHANO_FILE', __FILE__ );
define( 'TEHANO_DIR', plugin_dir_path( __FILE__ ) );

// Keep this file and the autoloader parseable by old PHP so an unsupported
// runtime gets an admin notice instead of a fatal error (TSD §6.1).
require_once TEHANO_DIR . 'includes/autoload.php';

add_action( 'plugins_loaded', array( 'TemplateHandoverNotes\Plugin', 'boot' ) );
