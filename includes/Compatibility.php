<?php
/**
 * Runtime compatibility checks.
 *
 * This file must stay parseable by PHP versions older than the minimum, so
 * it avoids typed properties, union types and other PHP 8 syntax.
 *
 * @package TemplateHandoverNotes
 */

namespace TemplateHandoverNotes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks the PHP and WordPress versions the plugin needs.
 */
final class Compatibility {

	const MIN_PHP = '8.0';
	const MIN_WP  = '6.9';

	/**
	 * Whether the current runtime meets the minimum versions.
	 *
	 * @return bool
	 */
	public static function is_supported() {
		return version_compare( PHP_VERSION, self::MIN_PHP, '>=' )
			&& version_compare( get_bloginfo( 'version' ), self::MIN_WP, '>=' );
	}

	/**
	 * Whether the active theme supports the Site Editor template workflow.
	 *
	 * @return bool
	 */
	public static function is_block_theme() {
		return wp_is_block_theme();
	}

	/**
	 * Admin notice shown instead of booting on an unsupported runtime.
	 *
	 * @return void
	 */
	public static function render_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: 1: minimum PHP version, 2: minimum WordPress version. */
					__( 'Template Handover Notes requires PHP %1$s and WordPress %2$s or later. The plugin is inactive until the site is upgraded.', 'template-handover-notes' ),
					self::MIN_PHP,
					self::MIN_WP
				)
			)
		);
	}
}
