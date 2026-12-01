<?php
/**
 * Template / template-part target validation and resolution.
 *
 * @package TemplateHandoverNotes
 */

namespace TemplateHandoverNotes\Target;

use WP_Block_Template;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves `theme-slug//template-slug` identifiers with get_block_template()
 * (CLAUDE.md §5.3, TSD §7.3). Read-only: never writes template content.
 */
final class TargetResolver {

	public const TYPES = array( 'wp_template', 'wp_template_part' );

	// Theme directory names and sanitize_title() slugs; no path characters.
	private const ID_PATTERN = '#^[A-Za-z0-9._-]+//[A-Za-z0-9._%-]+$#';
	private const ID_MAX     = 200;

	/**
	 * Per-request cache of resolutions, keyed by "type|id".
	 *
	 * @var array<string, array{type: string, id: string, label: string, theme: string}|null>
	 */
	private array $cache = array();

	/**
	 * Whether a target type is on the allow-list.
	 *
	 * @param string $type Candidate type.
	 */
	public static function is_supported_type( string $type ): bool {
		return in_array( $type, self::TYPES, true );
	}

	/**
	 * Whether an ID has the `theme-slug//template-slug` shape.
	 *
	 * @param string $id Candidate ID.
	 */
	public static function is_valid_id( string $id ): bool {
		return strlen( $id ) <= self::ID_MAX
			&& 1 === preg_match( self::ID_PATTERN, $id )
			&& ! str_contains( $id, '..' );
	}

	/**
	 * Resolve a target for note creation: must be supported, well-formed,
	 * existing and part of the active theme (D6).
	 *
	 * @param string $type Target type.
	 * @param string $id   Target ID.
	 * @return array{type: string, id: string, label: string, theme: string}|WP_Error
	 */
	public function resolve_for_create( string $type, string $id ): array|WP_Error {
		if ( ! self::is_supported_type( $type ) ) {
			return new WP_Error( 'tehano_invalid_target_type', __( 'Notes can only be attached to templates and template parts.', 'template-handover-notes' ), array( 'status' => 400 ) );
		}
		if ( ! self::is_valid_id( $id ) ) {
			return new WP_Error( 'tehano_invalid_target_id', __( 'The target ID must look like theme-slug//template-slug.', 'template-handover-notes' ), array( 'status' => 400 ) );
		}

		$target = $this->resolve( $type, $id );

		if ( null === $target ) {
			return new WP_Error( 'tehano_target_not_found', __( 'The template or template part could not be found. Refresh the editor and try again.', 'template-handover-notes' ), array( 'status' => 404 ) );
		}
		if ( get_stylesheet() !== $target['theme'] ) {
			return new WP_Error( 'tehano_target_inactive_theme', __( 'Notes can only be added to templates of the active theme.', 'template-handover-notes' ), array( 'status' => 409 ) );
		}

		return $target;
	}

	/**
	 * Whether a stored target still resolves in the active theme.
	 *
	 * @param string $type Target type.
	 * @param string $id   Target ID.
	 */
	public function is_available( string $type, string $id ): bool {
		if ( ! self::is_supported_type( $type ) || ! self::is_valid_id( $id ) ) {
			return false;
		}

		$target = $this->resolve( $type, $id );

		return null !== $target && get_stylesheet() === $target['theme'];
	}

	/**
	 * Look up a target through WordPress.
	 *
	 * @param string $type Supported target type.
	 * @param string $id   Well-formed target ID.
	 * @return array{type: string, id: string, label: string, theme: string}|null
	 */
	private function resolve( string $type, string $id ): ?array {
		$key = $type . '|' . $id;

		if ( ! array_key_exists( $key, $this->cache ) ) {
			$template            = get_block_template( $id, $type );
			$this->cache[ $key ] = $template instanceof WP_Block_Template ? self::describe( $template ) : null;
		}

		return $this->cache[ $key ];
	}

	/**
	 * Server-derived target details; never taken from the client.
	 *
	 * @param WP_Block_Template $template Resolved template.
	 * @return array{type: string, id: string, label: string, theme: string}
	 */
	private static function describe( WP_Block_Template $template ): array {
		$label = '' !== (string) $template->title ? (string) $template->title : (string) $template->slug;

		return array(
			'type'  => (string) $template->type,
			'id'    => (string) $template->id,
			'label' => sanitize_text_field( $label ),
			'theme' => (string) $template->theme,
		);
	}
}
