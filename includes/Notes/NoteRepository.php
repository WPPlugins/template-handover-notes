<?php
/**
 * Persistence for note records.
 *
 * @package TemplateHandoverNotes
 */

namespace TemplateHandoverNotes\Notes;

use TemplateHandoverNotes\Content\NotePostType as Type;
use WP_Error;
use WP_Post;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes `tehano_note` posts and their meta through WordPress APIs.
 *
 * No authorisation and no business rules here: NoteService decides what may
 * happen, this class only stores it.
 *
 * A note is returned as an array:
 * id, title, body, author_id, created_at (UTC, Y-m-d H:i:s), target_type,
 * target_id, target_label, theme, status, resolved_by (int|null),
 * resolved_at (UTC string|null), status_changed_at (UTC string).
 */
final class NoteRepository {

	/**
	 * Insert a note.
	 *
	 * @param array{title: string, body: string, author_id: int, target_type: string, target_id: string, target_label: string, theme: string, status: string, status_changed_at: string} $data Validated note data.
	 * @return int|WP_Error New note ID.
	 */
	public function create( array $data ): int|WP_Error {
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => Type::POST_TYPE,
					'post_status'  => 'private',
					'post_title'   => $data['title'],
					'post_content' => $data['body'],
					'post_author'  => $data['author_id'],
					'meta_input'   => array(
						Type::META_TARGET_TYPE  => $data['target_type'],
						Type::META_TARGET_ID    => $data['target_id'],
						Type::META_TARGET_LABEL => $data['target_label'],
						Type::META_THEME        => $data['theme'],
						Type::META_STATUS       => $data['status'],
						Type::META_CHANGED_AT   => $data['status_changed_at'],
					),
				)
			),
			true
		);

		return $id;
	}

	/**
	 * Fetch one note.
	 *
	 * @param int $id Note ID.
	 * @return array<string, mixed>|null Null when the ID is not a THN note.
	 */
	public function find( int $id ): ?array {
		$post = get_post( $id );

		if ( ! $post instanceof WP_Post || Type::POST_TYPE !== $post->post_type ) {
			return null;
		}

		return $this->hydrate( $post );
	}

	/**
	 * List notes, newest first.
	 *
	 * @param array{target_type?: string, target_id?: string, status?: string, search?: string, page?: int, per_page?: int} $filters Validated filters.
	 * @return array{items: array<int, array<string, mixed>>, total: int, pages: int}
	 */
	public function list( array $filters ): array {
		$meta_query = array();

		$meta_filters = array(
			'target_type' => Type::META_TARGET_TYPE,
			'target_id'   => Type::META_TARGET_ID,
			'status'      => Type::META_STATUS,
		);
		foreach ( $meta_filters as $filter => $key ) {
			if ( isset( $filters[ $filter ] ) && '' !== $filters[ $filter ] ) {
				$meta_query[] = array(
					'key'   => $key,
					'value' => $filters[ $filter ],
				);
			}
		}

		$args = array(
			'post_type'              => Type::POST_TYPE,
			'post_status'            => 'private',
			'orderby'                => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'paged'                  => max( 1, (int) ( $filters['page'] ?? 1 ) ),
			'posts_per_page'         => max( 1, (int) ( $filters['per_page'] ?? 20 ) ),
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
		);

		if ( $meta_query ) {
			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Indexed meta keys; bounded by pagination.
		}
		if ( isset( $filters['search'] ) && '' !== $filters['search'] ) {
			$args['s'] = $filters['search'];
		}

		$query = new WP_Query( $args );

		return array(
			'items' => array_map( array( $this, 'hydrate' ), $query->posts ),
			'total' => (int) $query->found_posts,
			'pages' => (int) $query->max_num_pages,
		);
	}

	/**
	 * Replace a note's title and body.
	 *
	 * @param int    $id    Note ID.
	 * @param string $title Validated title.
	 * @param string $body  Validated body.
	 * @return true|WP_Error
	 */
	public function update_text( int $id, string $title, string $body ): bool|WP_Error {
		$result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $id,
					'post_title'   => $title,
					'post_content' => $body,
				)
			),
			true
		);

		return is_wp_error( $result ) ? $result : true;
	}

	/**
	 * Store the THN workflow status.
	 *
	 * @param int         $id          Note ID.
	 * @param string      $status      `open` or `resolved`.
	 * @param int|null    $resolved_by Resolving user, or null to clear.
	 * @param string|null $resolved_at UTC `Y-m-d H:i:s`, or null to clear.
	 * @param string      $changed_at  UTC `Y-m-d H:i:s` of this status change.
	 */
	public function update_status( int $id, string $status, ?int $resolved_by, ?string $resolved_at, string $changed_at ): void {
		update_post_meta( $id, Type::META_STATUS, $status );
		update_post_meta( $id, Type::META_CHANGED_AT, $changed_at );

		if ( null === $resolved_by ) {
			delete_post_meta( $id, Type::META_RESOLVED_BY );
		} else {
			update_post_meta( $id, Type::META_RESOLVED_BY, $resolved_by );
		}

		if ( null === $resolved_at ) {
			delete_post_meta( $id, Type::META_RESOLVED_AT );
		} else {
			update_post_meta( $id, Type::META_RESOLVED_AT, $resolved_at );
		}
	}

	/**
	 * Note counts per THN status.
	 *
	 * @return array{open: int, resolved: int}
	 */
	public function count_by_status(): array {
		$counts = array();

		foreach ( array( 'open', 'resolved' ) as $status ) {
			$query = new WP_Query(
				array(
					'post_type'              => Type::POST_TYPE,
					'post_status'            => 'private',
					'fields'                 => 'ids',
					'posts_per_page'         => 1,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'meta_key'               => Type::META_STATUS, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Single indexed key.
					'meta_value'             => $status, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Two possible values.
				)
			);

			$counts[ $status ] = (int) $query->found_posts;
		}

		return $counts;
	}

	/**
	 * Convert a post into the note array shape.
	 *
	 * @param WP_Post $post Note post.
	 * @return array<string, mixed>
	 */
	private function hydrate( WP_Post $post ): array {
		$resolved_by = get_post_meta( $post->ID, Type::META_RESOLVED_BY, true );
		$resolved_at = get_post_meta( $post->ID, Type::META_RESOLVED_AT, true );

		return array(
			'id'                => (int) $post->ID,
			'title'             => $post->post_title,
			'body'              => $post->post_content,
			'author_id'         => (int) $post->post_author,
			'created_at'        => $post->post_date_gmt,
			'target_type'       => (string) get_post_meta( $post->ID, Type::META_TARGET_TYPE, true ),
			'target_id'         => (string) get_post_meta( $post->ID, Type::META_TARGET_ID, true ),
			'target_label'      => (string) get_post_meta( $post->ID, Type::META_TARGET_LABEL, true ),
			'theme'             => (string) get_post_meta( $post->ID, Type::META_THEME, true ),
			'status'            => (string) get_post_meta( $post->ID, Type::META_STATUS, true ),
			'resolved_by'       => '' === $resolved_by ? null : (int) $resolved_by,
			'resolved_at'       => '' === $resolved_at ? null : (string) $resolved_at,
			'status_changed_at' => (string) get_post_meta( $post->ID, Type::META_CHANGED_AT, true ),
		);
	}
}
