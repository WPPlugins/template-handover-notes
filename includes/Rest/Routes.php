<?php
/**
 * Route registration for the tehano/v1 namespace.
 *
 * @package TemplateHandoverNotes
 */

namespace TemplateHandoverNotes\Rest;

use TemplateHandoverNotes\Notes\NoteService;
use TemplateHandoverNotes\Target\TargetResolver;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the five MVP routes (CLAUDE.md §8). There is no DELETE route.
 */
final class Routes {

	public const ROUTE_NAMESPACE = 'tehano/v1';

	/**
	 * Constructor.
	 *
	 * @param NotesController $controller Route handlers.
	 */
	public function __construct( private NotesController $controller ) {}

	/**
	 * Hook registration.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register routes and argument schemas.
	 */
	public function register_routes(): void {
		$permission = array( $this->controller, 'check_permission' );

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/notes',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this->controller, 'list_notes' ),
					'permission_callback' => $permission,
					'args'                => self::list_args(),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this->controller, 'create_note' ),
					'permission_callback' => $permission,
					'args'                => self::create_args(),
				),
			)
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/notes/(?P<id>\d+)',
			array(
				'args' => array(
					'id' => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this->controller, 'get_note' ),
					'permission_callback' => $permission,
				),
				array(
					'methods'             => 'PATCH',
					'callback'            => array( $this->controller, 'update_note' ),
					'permission_callback' => $permission,
					'args'                => self::update_args(),
				),
			)
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/summary',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this->controller, 'get_summary' ),
				'permission_callback' => $permission,
			)
		);
	}

	/**
	 * GET /notes arguments.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function list_args(): array {
		return array(
			'target_type' => self::target_type_arg( false ),
			'target_id'   => self::target_id_arg( false ),
			'status'      => array(
				'type' => 'string',
				'enum' => NoteService::STATUSES,
			),
			'search'      => array(
				'type'              => 'string',
				'maxLength'         => 200,
				'sanitize_callback' => 'sanitize_text_field',
			),
			'page'        => array(
				'type'    => 'integer',
				'minimum' => 1,
				'default' => 1,
			),
			'per_page'    => array(
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => 100,
				'default' => 20,
			),
		);
	}

	/**
	 * POST /notes arguments. Author, statuses and timestamps are not
	 * accepted: the server derives them.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function create_args(): array {
		return array(
			'target_type' => self::target_type_arg( true ),
			'target_id'   => self::target_id_arg( true ),
			'title'       => self::title_arg( true ),
			'body'        => self::body_arg( true ),
		);
	}

	/**
	 * PATCH /notes/{id} arguments.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function update_args(): array {
		return array(
			'title'  => self::title_arg( false ),
			'body'   => self::body_arg( false ),
			'status' => array(
				'type' => 'string',
				'enum' => NoteService::STATUSES,
			),
		);
	}

	/**
	 * Target type argument.
	 *
	 * @param bool $required Whether required.
	 * @return array<string, mixed>
	 */
	private static function target_type_arg( bool $required ): array {
		return array(
			'type'     => 'string',
			'enum'     => TargetResolver::TYPES,
			'required' => $required,
		);
	}

	/**
	 * Target ID argument.
	 *
	 * @param bool $required Whether required.
	 * @return array<string, mixed>
	 */
	private static function target_id_arg( bool $required ): array {
		return array(
			'type'              => 'string',
			'required'          => $required,
			'validate_callback' => static function ( $value ) {
				return is_string( $value ) && TargetResolver::is_valid_id( $value )
					? true
					: new \WP_Error( 'tehano_invalid_target_id', __( 'The target ID must look like theme-slug//template-slug.', 'template-handover-notes' ), array( 'status' => 400 ) );
			},
		);
	}

	/**
	 * Title argument; length is checked by NoteService after trimming.
	 *
	 * @param bool $required Whether required.
	 * @return array<string, mixed>
	 */
	private static function title_arg( bool $required ): array {
		return array(
			'type'              => 'string',
			'required'          => $required,
			'sanitize_callback' => static fn( $value ) => sanitize_text_field( (string) $value ),
		);
	}

	/**
	 * Body argument: plain text, newlines kept.
	 *
	 * @param bool $required Whether required.
	 * @return array<string, mixed>
	 */
	private static function body_arg( bool $required ): array {
		return array(
			'type'              => 'string',
			'required'          => $required,
			'sanitize_callback' => static fn( $value ) => sanitize_textarea_field( (string) $value ),
		);
	}
}
