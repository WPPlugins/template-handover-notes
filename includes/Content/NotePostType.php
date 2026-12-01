<?php
/**
 * Hidden private post type that stores notes.
 *
 * @package TemplateHandoverNotes
 */

namespace TemplateHandoverNotes\Content;

use TemplateHandoverNotes\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers `tehano_note` and its `_tehano_*` meta (CLAUDE.md §6.1, TSD §7.1).
 */
final class NotePostType {

	public const POST_TYPE = 'tehano_note';

	public const META_TARGET_TYPE  = '_tehano_target_type';
	public const META_TARGET_ID    = '_tehano_target_id';
	public const META_TARGET_LABEL = '_tehano_target_label';
	public const META_THEME        = '_tehano_theme';
	public const META_STATUS       = '_tehano_status';
	public const META_RESOLVED_BY  = '_tehano_resolved_by';
	public const META_RESOLVED_AT  = '_tehano_resolved_at';
	public const META_CHANGED_AT   = '_tehano_status_changed_at';

	/**
	 * Hook registration.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_meta' ) );
		add_filter( 'wp_insert_post_data', array( $this, 'enforce_private' ), 10, 2 );
	}

	/**
	 * Register the post type. Not public, not queryable, not in REST: notes
	 * are reachable only through the tehano/v1 routes.
	 */
	public function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'label'               => __( 'Handover notes', 'template-handover-notes' ),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				// Notes are private handover data; WXR export is gated by `export`,
				// not by the THN capability, so keep them out of it.
				'can_export'          => false,
				'delete_with_user'    => false,
				'supports'            => array( 'title', 'editor', 'author' ),
				'map_meta_cap'        => true,
				'capabilities'        => self::capabilities(),
			)
		);
	}

	/**
	 * Register the `_tehano_*` meta keys. Protected (leading underscore), hidden
	 * from REST, and not writable through capability-checked APIs (XML-RPC
	 * custom fields, the meta box): only NoteRepository writes them.
	 */
	public function register_meta(): void {
		$auth = '__return_false';

		$string_keys = array(
			self::META_TARGET_TYPE,
			self::META_TARGET_ID,
			self::META_TARGET_LABEL,
			self::META_THEME,
			self::META_STATUS,
			self::META_RESOLVED_AT,
			self::META_CHANGED_AT,
		);

		foreach ( $string_keys as $key ) {
			register_post_meta(
				self::POST_TYPE,
				$key,
				array(
					'type'          => 'string',
					'single'        => true,
					'show_in_rest'  => false,
					'auth_callback' => $auth,
				)
			);
		}

		register_post_meta(
			self::POST_TYPE,
			self::META_RESOLVED_BY,
			array(
				'type'          => 'integer',
				'single'        => true,
				'show_in_rest'  => false,
				'auth_callback' => $auth,
			)
		);
	}

	/**
	 * Keep every note private with comments closed, whatever path saved it
	 * (a public status would also hide it from every THN list).
	 *
	 * @param array<string, mixed> $data    Slashed post data about to be saved.
	 * @param array<string, mixed> $postarr Raw post array.
	 * @return array<string, mixed>
	 */
	public function enforce_private( array $data, array $postarr ): array {
		unset( $postarr );

		if ( self::POST_TYPE === ( $data['post_type'] ?? '' ) ) {
			$data['post_status']    = 'private';
			$data['comment_status'] = 'closed';
			$data['ping_status']    = 'closed';
		}

		return $data;
	}

	/**
	 * Primitive capabilities for the post type.
	 *
	 * Reading maps to the THN gate. Creating, editing and deleting through
	 * core paths (XML-RPC, admin-ajax, the classic editor) are never allowed:
	 * authorised maintainers manage each other's notes (AC-07) only through
	 * the tehano/v1 routes, where NoteService enforces the rules (D16). v1 has
	 * no delete action (CLAUDE.md §6.3).
	 *
	 * @return array<string, string>
	 */
	private static function capabilities(): array {
		$gate = Capabilities::MANAGE_NOTES;

		return array(
			'read'                   => $gate,
			'read_private_posts'     => $gate,
			'create_posts'           => 'do_not_allow',
			'edit_posts'             => 'do_not_allow',
			'edit_others_posts'      => 'do_not_allow',
			'edit_private_posts'     => 'do_not_allow',
			'edit_published_posts'   => 'do_not_allow',
			'publish_posts'          => 'do_not_allow',
			'delete_posts'           => 'do_not_allow',
			'delete_others_posts'    => 'do_not_allow',
			'delete_private_posts'   => 'do_not_allow',
			'delete_published_posts' => 'do_not_allow',
		);
	}
}
