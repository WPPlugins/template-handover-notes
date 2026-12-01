<?php
/**
 * Request handlers for the tehano/v1 namespace.
 *
 * @package TemplateHandoverNotes
 */

namespace TemplateHandoverNotes\Rest;

use TemplateHandoverNotes\Capabilities;
use TemplateHandoverNotes\Editor\EditorLinks;
use TemplateHandoverNotes\Notes\NoteService;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin handlers: read validated arguments, delegate to NoteService, shape
 * the response. No business rules here.
 */
final class NotesController {

	/**
	 * Constructor.
	 *
	 * @param NoteService $notes Note business rules.
	 */
	public function __construct( private NoteService $notes ) {}

	/**
	 * Permission callback for every route (CLAUDE.md §7.2): 401 when logged
	 * out, 403 without the THN capability.
	 */
	public function check_permission(): bool|WP_Error {
		if ( Capabilities::current_user_can_manage_notes() ) {
			return true;
		}

		return new WP_Error(
			'tehano_forbidden',
			__( 'You are not allowed to access handover notes.', 'template-handover-notes' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * GET /notes.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function list_notes( WP_REST_Request $request ): WP_REST_Response {
		$result = $this->notes->list(
			array(
				'target_type' => (string) $request['target_type'],
				'target_id'   => (string) $request['target_id'],
				'status'      => (string) $request['status'],
				'search'      => (string) $request['search'],
				'page'        => (int) $request['page'],
				'per_page'    => (int) $request['per_page'],
			)
		);

		$response = new WP_REST_Response( array_map( array( $this, 'prepare_note' ), $result['items'] ) );
		$response->header( 'X-WP-Total', (string) $result['total'] );
		$response->header( 'X-WP-TotalPages', (string) $result['pages'] );

		return $response;
	}

	/**
	 * POST /notes.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function create_note( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$note = $this->notes->create(
			array(
				'target_type' => (string) $request['target_type'],
				'target_id'   => (string) $request['target_id'],
				'title'       => (string) $request['title'],
				'body'        => (string) $request['body'],
			),
			get_current_user_id()
		);

		if ( is_wp_error( $note ) ) {
			return $note;
		}

		return new WP_REST_Response( $this->prepare_note( $note ), 201 );
	}

	/**
	 * GET /notes/{id}.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function get_note( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$note = $this->notes->get( (int) $request['id'] );

		return is_wp_error( $note ) ? $note : new WP_REST_Response( $this->prepare_note( $note ) );
	}

	/**
	 * PATCH /notes/{id}.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function update_note( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$changes = array();
		foreach ( array( 'title', 'body', 'status' ) as $key ) {
			if ( $request->has_param( $key ) ) {
				$changes[ $key ] = (string) $request[ $key ];
			}
		}

		$note = $this->notes->update( (int) $request['id'], $changes, get_current_user_id() );

		return is_wp_error( $note ) ? $note : new WP_REST_Response( $this->prepare_note( $note ) );
	}

	/**
	 * GET /summary.
	 */
	public function get_summary(): WP_REST_Response {
		return new WP_REST_Response( $this->notes->summary() );
	}

	/**
	 * Public response shape for one note (CLAUDE.md §8).
	 *
	 * @param array<string, mixed> $note Note array from NoteService.
	 * @return array<string, mixed>
	 */
	private function prepare_note( array $note ): array {
		$available = $this->notes->is_target_available( $note );

		return array(
			'id'                => $note['id'],
			'title'             => $note['title'],
			'body'              => $note['body'],
			'status'            => $note['status'],
			'target_type'       => $note['target_type'],
			'target_id'         => $note['target_id'],
			'target_label'      => $note['target_label'],
			'target_available'  => $available,
			'created_by'        => self::user_summary( $note['author_id'] ),
			'created_at'        => self::iso8601( $note['created_at'] ),
			'resolved_by'       => null === $note['resolved_by'] ? null : self::user_summary( $note['resolved_by'] ),
			'resolved_at'       => self::iso8601( $note['resolved_at'] ),
			'status_changed_at' => self::iso8601( $note['status_changed_at'] ),
			'edit_url'          => $available ? EditorLinks::for_target( $note['target_type'], $note['target_id'] ) : null,
		);
	}

	/**
	 * ID and display name only; no email or login (privacy).
	 *
	 * @param int $user_id User ID.
	 * @return array{id: int, name: string}
	 */
	private static function user_summary( int $user_id ): array {
		$user = get_userdata( $user_id );

		return array(
			'id'   => $user_id,
			'name' => $user ? $user->display_name : __( 'Unknown user', 'template-handover-notes' ),
		);
	}

	/**
	 * UTC MySQL datetime to ISO 8601 with Z (D7).
	 *
	 * @param string|null $gmt UTC `Y-m-d H:i:s`.
	 */
	private static function iso8601( ?string $gmt ): ?string {
		if ( null === $gmt || '' === $gmt || '0000-00-00 00:00:00' === $gmt ) {
			return null;
		}

		return mysql2date( 'Y-m-d\TH:i:s\Z', $gmt, false );
	}
}
