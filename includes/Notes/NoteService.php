<?php
/**
 * Note business rules.
 *
 * @package TemplateHandoverNotes
 */

namespace TemplateHandoverNotes\Notes;

use TemplateHandoverNotes\Target\TargetResolver;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Create, edit, resolve and reopen notes (CLAUDE.md §6.3, TSD §7.4, §8.4).
 *
 * Callers pass sanitised input; this class enforces the rules. Authorisation
 * is the REST layer's job (permission callbacks via Capabilities).
 */
final class NoteService {

	public const STATUS_OPEN     = 'open';
	public const STATUS_RESOLVED = 'resolved';
	public const STATUSES        = array( self::STATUS_OPEN, self::STATUS_RESOLVED );

	public const TITLE_MAX = 120;
	public const BODY_MAX  = 5000;

	/**
	 * Constructor.
	 *
	 * @param NoteRepository $repository Storage.
	 * @param TargetResolver $targets    Target resolution.
	 */
	public function __construct(
		private NoteRepository $repository,
		private TargetResolver $targets
	) {}

	/**
	 * Create an Open note for a resolved target.
	 *
	 * @param array{target_type: string, target_id: string, title: string, body: string} $input   Sanitised input.
	 * @param int                                                                        $user_id Creating user.
	 * @return array<string, mixed>|WP_Error The stored note.
	 */
	public function create( array $input, int $user_id ): array|WP_Error {
		$text = $this->validate_text( $input['title'], $input['body'] );
		if ( is_wp_error( $text ) ) {
			return $text;
		}

		$target = $this->targets->resolve_for_create( $input['target_type'], $input['target_id'] );
		if ( is_wp_error( $target ) ) {
			return $target;
		}

		$id = $this->repository->create(
			array(
				'title'             => $text['title'],
				'body'              => $text['body'],
				'author_id'         => $user_id,
				'target_type'       => $target['type'],
				'target_id'         => $target['id'],
				'target_label'      => $target['label'],
				'theme'             => $target['theme'],
				'status'            => self::STATUS_OPEN,
				'status_changed_at' => current_time( 'mysql', true ),
			)
		);

		if ( is_wp_error( $id ) ) {
			return self::save_failed();
		}

		return $this->get( $id );
	}

	/**
	 * Fetch one note.
	 *
	 * @param int $id Note ID.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get( int $id ): array|WP_Error {
		$note = $this->repository->find( $id );

		return null === $note ? self::not_found() : $note;
	}

	/**
	 * List notes.
	 *
	 * @param array<string, mixed> $filters Sanitised filters (see NoteRepository::list()).
	 * @return array{items: array<int, array<string, mixed>>, total: int, pages: int}
	 */
	public function list( array $filters ): array {
		return $this->repository->list( $filters );
	}

	/**
	 * Open and Resolved totals for the dashboard.
	 *
	 * @return array{open: int, resolved: int}
	 */
	public function summary(): array {
		return $this->repository->count_by_status();
	}

	/**
	 * Edit title/body and/or change status. Absent keys are left unchanged.
	 *
	 * @param int                                                   $id      Note ID.
	 * @param array{title?: string, body?: string, status?: string} $changes Sanitised changes.
	 * @param int                                                   $user_id Acting user.
	 * @return array<string, mixed>|WP_Error The updated note.
	 */
	public function update( int $id, array $changes, int $user_id ): array|WP_Error {
		$note = $this->repository->find( $id );
		if ( null === $note ) {
			return self::not_found();
		}

		if ( ! isset( $changes['title'] ) && ! isset( $changes['body'] ) && ! isset( $changes['status'] ) ) {
			return new WP_Error( 'tehano_no_changes', __( 'Provide a title, body or status to update.', 'template-handover-notes' ), array( 'status' => 400 ) );
		}

		if ( isset( $changes['status'] ) && ! in_array( $changes['status'], self::STATUSES, true ) ) {
			return new WP_Error( 'tehano_invalid_status', __( 'Status must be open or resolved.', 'template-handover-notes' ), array( 'status' => 400 ) );
		}

		if ( isset( $changes['title'] ) || isset( $changes['body'] ) ) {
			$text = $this->validate_text( $changes['title'] ?? $note['title'], $changes['body'] ?? $note['body'] );
			if ( is_wp_error( $text ) ) {
				return $text;
			}

			if ( is_wp_error( $this->repository->update_text( $id, $text['title'], $text['body'] ) ) ) {
				return self::save_failed();
			}
		}

		if ( isset( $changes['status'] ) && $changes['status'] !== $note['status'] ) {
			$now = current_time( 'mysql', true );
			if ( self::STATUS_RESOLVED === $changes['status'] ) {
				$this->repository->update_status( $id, self::STATUS_RESOLVED, $user_id, $now, $now );
			} else {
				// Reopen clears the resolution (D10).
				$this->repository->update_status( $id, self::STATUS_OPEN, null, null, $now );
			}
		}

		return $this->get( $id );
	}

	/**
	 * Whether the note's target still resolves in the active theme.
	 *
	 * @param array<string, mixed> $note Note array.
	 */
	public function is_target_available( array $note ): bool {
		return $this->targets->is_available( $note['target_type'], $note['target_id'] );
	}

	/**
	 * Trim and check title/body (D5).
	 *
	 * @param string $title Sanitised title.
	 * @param string $body  Sanitised body.
	 * @return array{title: string, body: string}|WP_Error
	 */
	private function validate_text( string $title, string $body ): array|WP_Error {
		$title = trim( $title );
		$body  = trim( $body );

		if ( '' === $title ) {
			return new WP_Error( 'tehano_empty_title', __( 'Enter a title for the note.', 'template-handover-notes' ), array( 'status' => 400 ) );
		}
		if ( mb_strlen( $title ) > self::TITLE_MAX ) {
			/* translators: %d: maximum number of characters. */
			return new WP_Error( 'tehano_title_too_long', sprintf( __( 'The title can be at most %d characters.', 'template-handover-notes' ), self::TITLE_MAX ), array( 'status' => 400 ) );
		}
		if ( '' === $body ) {
			return new WP_Error( 'tehano_empty_body', __( 'Enter the note text.', 'template-handover-notes' ), array( 'status' => 400 ) );
		}
		if ( mb_strlen( $body ) > self::BODY_MAX ) {
			/* translators: %d: maximum number of characters. */
			return new WP_Error( 'tehano_body_too_long', sprintf( __( 'The note can be at most %d characters.', 'template-handover-notes' ), self::BODY_MAX ), array( 'status' => 400 ) );
		}

		return array(
			'title' => $title,
			'body'  => $body,
		);
	}

	/**
	 * 404 for a missing or non-THN post ID.
	 */
	private static function not_found(): WP_Error {
		return new WP_Error( 'tehano_note_not_found', __( 'Note not found.', 'template-handover-notes' ), array( 'status' => 404 ) );
	}

	/**
	 * Safe 500; the underlying WP_Error is not exposed.
	 */
	private static function save_failed(): WP_Error {
		return new WP_Error( 'tehano_save_failed', __( 'The note could not be saved. Please try again.', 'template-handover-notes' ), array( 'status' => 500 ) );
	}
}
