<?php
/**
 * Autoloader for the THN namespace (D2).
 *
 * Maps TemplateHandoverNotes\Foo\Bar to includes/Foo/Bar.php. Composer is used for development
 * tooling only, so nothing under vendor/ is loaded at runtime.
 *
 * @package TemplateHandoverNotes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'TemplateHandoverNotes\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = __DIR__ . '/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);
