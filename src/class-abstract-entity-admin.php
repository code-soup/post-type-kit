<?php
/**
 * Base admin UI for Post Type Kit custom post types.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit;

use CodeSoup\PostTypeKit\Admin\Abstract_Entity_Admin_List_Table;
use CodeSoup\PostTypeKit\Admin\Admin_List_Mode;
use CodeSoup\PostTypeKit\Admin\Entity_Admin_List_Controller;
use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;
use CodeSoup\PostTypeKit\Contracts\Plugin_Context_Interface;
use CodeSoup\MetaboxSchema\Renderer;
use CodeSoup\MetaboxSchema\Validator;

defined( 'ABSPATH' ) || exit;

/**
 * Optional Metabox Schema integration: metabox rendering, schema validation, and save-cycle hooks.
 *
 * Requires `codesoup/metabox-schema` when this class is used. Core persistence lives on
 * {@see Abstract_Entity} and {@see Abstract_Entity_Repository}; skip this class if you wire your own admin save.
 */
abstract class Abstract_Entity_Admin {

	private const TRANSIENT_TTL = 45;

	private const VALIDATION_QUERY_ARG = 'post_type_kit_validation_failed';

	/**
	 * Override when the constants class is not `{namespace}\Constants`.
	 *
	 * @var class-string<Entity_Constants_Interface>|''
	 */
	protected const ENTITY_CONSTANTS_CLASS = '';

	/**
	 * Override when the entity class is not `{namespace}\{NamespaceBasename}`.
	 *
	 * @var class-string<Abstract_Entity>|''
	 */
	protected const ENTITY_CLASS = '';

	/**
	 * Override to load metabox schema from a path other than `{admin}/metabox/schema.php`.
	 */
	protected const METABOX_SCHEMA_PATH = '';

	/** @var array<class-string<static>, array<string, mixed>> */
	private static array $metabox_schema_cache = array();

	protected Plugin_Context_Interface $plugin;

	protected Validator $validator;

	protected Renderer $renderer;

	public function __construct(
		Plugin_Context_Interface $plugin,
		?Validator $validator = null,
		?Renderer $renderer = null
	) {
		$this->plugin    = $plugin;
		$this->validator = $validator ?? new Validator();
		$this->renderer  = $renderer ?? new Renderer();
	}

	/**
	 * Internal slug for metabox ids, nonces, and body classes (defaults to {@see Entity_Constants_Interface::POST_TYPE}).
	 */
	protected function get_entity_name(): string {
		$constants = $this->get_constants_class();

		return $constants::POST_TYPE;
	}

	/**
	 * @return class-string<Entity_Constants_Interface>
	 */
	protected function get_constants_class(): string {
		if ( '' !== static::ENTITY_CONSTANTS_CLASS ) {
			return static::ENTITY_CONSTANTS_CLASS;
		}

		$candidate = Abstract_Entity::resolve_module_namespace( static::class ) . '\\Constants';
		if ( ! class_exists( $candidate ) ) {
			throw new \LogicException(
				sprintf(
					'Define %s::ENTITY_CONSTANTS_CLASS or add class %s.',
					static::class,
					$candidate
				)
			);
		}

		return $candidate;
	}

	/**
	 * @return class-string<Abstract_Entity>
	 */
	protected function get_entity_class(): string {
		if ( '' !== static::ENTITY_CLASS ) {
			return static::ENTITY_CLASS;
		}

		$namespace = Abstract_Entity::resolve_module_namespace( static::class );
		$basename  = substr( $namespace, strrpos( $namespace, '\\' ) + 1 );
		$candidate = $namespace . '\\' . $basename;

		if ( ! is_subclass_of( $candidate, Abstract_Entity::class ) ) {
			throw new \LogicException(
				sprintf(
					'Define %s::ENTITY_CLASS or add entity class %s extending %s.',
					static::class,
					$candidate,
					Abstract_Entity::class
				)
			);
		}

		return $candidate;
	}

	/**
	 * Metabox-schema field definitions for this post type.
	 *
	 * @return array<string, mixed>
	 */
	protected function get_metabox_schema(): array {
		$class = static::class;

		if ( isset( self::$metabox_schema_cache[ $class ] ) ) {
			return self::$metabox_schema_cache[ $class ];
		}

		$path = static::METABOX_SCHEMA_PATH;
		if ( '' === $path ) {
			$ref  = new \ReflectionClass( $class );
			$path = dirname( $ref->getFileName() ) . '/metabox/schema.php';
		}

		if ( ! is_readable( $path ) ) {
			self::$metabox_schema_cache[ $class ] = array();
			return array();
		}

		/** @var mixed $schema */
		$schema = require $path;

		self::$metabox_schema_cache[ $class ] = is_array( $schema ) ? $schema : array();

		return self::$metabox_schema_cache[ $class ];
	}

	/**
	 * Build entity from validated schema input during save.
	 *
	 * @param array<string, mixed> $validated Sanitized schema fields.
	 * @param array<string, mixed> $postarr   Raw post array from WordPress.
	 */
	protected function build_entity_from_validated( array $validated, array $postarr ): Abstract_Entity {
		$class = $this->get_entity_class();

		return $class::from_array(
			$validated,
			array( 'post_id' => (int) ( $postarr['ID'] ?? 0 ) )
		);
	}

	protected function get_post_type(): string {
		$constants = $this->get_constants_class();
		return $constants::POST_TYPE;
	}

	/**
	 * Schedule CPT registration on {@see init} (front, admin, and AJAX).
	 *
	 * Delegates to {@see Entity_Constants_Interface} via {@see Default_Entity_Constants::register_post_type()}.
	 */
	public function register_post_type(): void {
		$constants = $this->get_constants_class();
		$constants::register_post_type();
	}

	/**
	 * Register the CPT and admin UI hooks (call once from the plugin service provider).
	 */
	public function register(): void {
		$this->register_post_type();

		if ( ! is_admin() || wp_doing_ajax() ) {
			return;
		}

		$this->register_hooks();
	}

	public function register_hooks(): void {
		$post_type = $this->get_post_type();

		add_action( 'add_meta_boxes_' . $post_type, array( $this, 'register_meta_boxes' ) );
		add_action( 'admin_notices', array( $this, 'display_admin_notices' ) );
		add_action( 'admin_head', array( $this, 'remove_help_tabs' ) );
		add_action( 'save_post_' . $post_type, array( $this, 'sync_searchable_meta_on_save' ), 10, 3 );

		add_filter( 'post_updated_messages', array( $this, 'customize_updated_messages' ) );
		add_filter( 'redirect_post_location', array( $this, 'redirect_after_validation_error' ), 10, 2 );
		add_filter( 'wp_insert_post_data', array( $this, 'validate_before_save' ), 10, 2 );
		add_filter( 'admin_body_class', array( $this, 'add_body_class' ) );
		add_filter( 'screen_options_show_screen', array( $this, 'hide_screen_options' ), 10, 2 );

		$this->register_metabox_class_filter();
		$this->register_additional_hooks();
		$this->register_custom_admin_list_hooks();
	}

	protected function register_additional_hooks(): void {
	}

	/**
	 * Override to return a list table when {@see Entity_Constants_Interface::admin_list_mode()} is CUSTOM.
	 */
	protected function create_admin_list_table(): ?Abstract_Entity_Admin_List_Table {
		return null;
	}

	protected function register_custom_admin_list_hooks(): void {
		$constants = $this->get_constants_class();
		if ( Admin_List_Mode::CUSTOM !== $constants::admin_list_mode() ) {
			return;
		}

		$table = $this->create_admin_list_table();
		if ( null === $table ) {
			return;
		}

		$controller = new Entity_Admin_List_Controller( $constants, $table );
		$controller->register_hooks();
	}

	protected function register_metabox_class_filter(): void {
		$post_type = $this->get_post_type();
		$box_id    = $this->get_main_metabox_id();
		add_filter(
			'postbox_classes_' . $post_type . '_' . $box_id,
			array( $this, 'add_metabox_class' )
		);
	}

	protected function get_main_metabox_id(): string {
		return sprintf( '%s-box', $this->get_entity_name() );
	}

	protected function get_nonce_name(): string {
		return sprintf( 'post_type_kit_%s_meta_nonce', $this->get_entity_name() );
	}

	protected function get_nonce_action(): string {
		return sprintf( 'post_type_kit_%s_meta_save', $this->get_entity_name() );
	}

	protected function get_form_field_name(): string {
		return sprintf( 'post_type_kit_%s', $this->get_entity_name() );
	}

	protected function get_transient_prefix(): string {
		return sprintf( 'post_type_kit_%s', $this->get_entity_name() );
	}

	public function register_meta_boxes(): void {
		$post_type       = $this->get_post_type();
		$constants_class = $this->get_constants_class();
		$labels          = $constants_class::get_labels();

		remove_meta_box( 'slugdiv', $post_type, 'normal' );

		add_meta_box(
			$this->get_main_metabox_id(),
			$labels['post_type_singular'],
			array( $this, 'render_main_metabox' ),
			$post_type,
			'normal',
			'high'
		);

		$this->register_additional_meta_boxes();
	}

	protected function register_additional_meta_boxes(): void {
	}

	public function render_main_metabox( \WP_Post $post ): void {
		$class  = $this->get_entity_class();
		$entity = $class::from_post( $post );

		wp_nonce_field( $this->get_nonce_action(), $this->get_nonce_name() );

		$this->renderer->render_fields(
			array(
				'schema'      => $this->prepare_schema_for_render( $this->get_metabox_schema(), $entity ),
				'entity'      => $entity,
				'form_prefix' => $this->get_form_field_name(),
			)
		);
	}

	/**
	 * Seed field defaults from entity data when schema does not define a value resolver.
	 *
	 * @param array<string, mixed> $schema
	 * @return array<string, mixed>
	 */
	protected function prepare_schema_for_render( array $schema, Abstract_Entity $entity ): array {
		$data = $entity->get_data();

		foreach ( $schema as $field_name => $field_config ) {
			if ( ! is_array( $field_config ) ) {
				continue;
			}
			if ( isset( $field_config['value'] ) ) {
				continue;
			}
			if ( array_key_exists( $field_name, $data ) && ! array_key_exists( 'default', $field_config ) ) {
				$field_config['default']           = $data[ $field_name ];
				$schema[ $field_name ]             = $field_config;
			}
		}

		return $schema;
	}

	public function validate_before_save( array $data, array $postarr ): array {
		$input = $this->extract_save_input( $data, $postarr );
		if ( null === $input ) {
			return $data;
		}

		$post_id   = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
		$validated = $this->validator->validate( $input, $this->get_metabox_schema() );
		$errors    = $this->validator->get_errors();

		$entity = $this->build_entity_from_validated( $validated, $postarr );

		if ( $this->validator->has_errors() ) {
			$data['post_status'] = 'draft';
			$this->store_validation_errors( $errors, $post_id );
			add_filter( 'redirect_post_location', array( $this, 'add_validation_failed_query_arg' ) );
			return $data;
		}

		$data['post_content'] = $entity->to_json();
		$data['post_excerpt'] = $entity->to_list_snapshot_json();

		if ( empty( $data['post_title'] ) || 'Auto Draft' === $data['post_title'] ) {
			$data['post_title'] = $entity->generate_title();
		}

		$data['post_name'] = $entity->generate_slug();

		return $data;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	protected function extract_save_input( array $data, array $postarr ): ?array {
		unset( $postarr );

		if ( $this->get_post_type() !== $data['post_type'] ) {
			return null;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return null;
		}

		$nonce_name   = $this->get_nonce_name();
		$nonce_action = $this->get_nonce_action();

		if ( ! isset( $_POST[ $nonce_name ] ) || ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( (string) $_POST[ $nonce_name ] ) ),
			$nonce_action
		) ) {
			return null;
		}

		$constants = $this->get_constants_class();
		if ( ! current_user_can( $constants::capability_edit_posts() ) ) {
			return null;
		}

		$form_field = $this->get_form_field_name();

		if ( ! isset( $_POST[ $form_field ] ) || ! is_array( $_POST[ $form_field ] ) ) {
			return array();
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Schema validator sanitizes per field.
		return wp_unslash( $_POST[ $form_field ] );
	}

	/**
	 * @param array<string, string> $errors
	 */
	protected function store_validation_errors( array $errors, int $post_id ): void {
		if ( $post_id > 0 ) {
			set_transient(
				$this->get_validation_errors_transient_key( $post_id ),
				$errors,
				self::TRANSIENT_TTL
			);
		}
	}

	public function sync_searchable_meta_on_save( int $post_id, \WP_Post $post, bool $update ): void {
		unset( $update );

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( $this->get_post_type() !== $post->post_type ) {
			return;
		}

		$constants = $this->get_constants_class();
		if ( ! current_user_can( $constants::capability_edit_posts() ) ) {
			return;
		}

		$class  = $this->get_entity_class();
		$entity = $class::from_post( $post );

		$values = $entity->get_searchable_meta();
		foreach ( array_keys( $constants::searchable_meta_map() ) as $meta_key ) {
			if ( array_key_exists( $meta_key, $values ) ) {
				update_post_meta( $post_id, $meta_key, $values[ $meta_key ] );
			} else {
				delete_post_meta( $post_id, $meta_key );
			}
		}
	}

	public function add_validation_failed_query_arg( string $location ): string {
		return add_query_arg( self::VALIDATION_QUERY_ARG, '1', $location );
	}

	public function redirect_after_validation_error( string $location, int $post_id ): string {
		unset( $post_id );

		if ( false !== strpos( $location, self::VALIDATION_QUERY_ARG . '=1' ) ) {
			$location = remove_query_arg( 'message', $location );
		}

		return $location;
	}

	public function display_admin_notices(): void {
		$screen = get_current_screen();
		if ( ! $screen || $this->get_post_type() !== $screen->post_type ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only flag.
		$validation_failed = isset( $_GET[ self::VALIDATION_QUERY_ARG ] ) && '1' === $_GET[ self::VALIDATION_QUERY_ARG ];

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin post ID from URL.
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;

		if ( ! $post_id || ! $validation_failed ) {
			return;
		}

		$errors = get_transient( $this->get_validation_errors_transient_key( $post_id ) );
		if ( ! is_array( $errors ) || empty( $errors ) ) {
			return;
		}

		$message = '<strong>' . esc_html__( 'Validation failed. Please fix the following errors:', 'codesoup-post-type-kit' ) . '</strong><ul>';
		foreach ( $errors as $error ) {
			$message .= '<li>' . esc_html( (string) $error ) . '</li>';
		}
		$message .= '</ul>';

		printf(
			'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
			wp_kses_post( $message )
		);

		delete_transient( $this->get_validation_errors_transient_key( $post_id ) );
	}

	public function customize_updated_messages( array $messages ): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only flag.
		if ( ! empty( $_GET[ self::VALIDATION_QUERY_ARG ] ) ) {
			return $messages;
		}

		$constants       = $this->get_constants_class();
		$labels          = $constants::get_labels();
		$post_type_label = $labels['post_type_singular'];
		$post_type       = $this->get_post_type();

		$messages[ $post_type ] = array(
			1  => sprintf(
				/* translators: %s: post type singular label */
				__( '%s updated.', 'codesoup-post-type-kit' ),
				$post_type_label
			),
			6  => sprintf(
				/* translators: %s: post type singular label */
				__( '%s saved.', 'codesoup-post-type-kit' ),
				$post_type_label
			),
			8  => sprintf(
				/* translators: %s: post type singular label */
				__( '%s submitted.', 'codesoup-post-type-kit' ),
				$post_type_label
			),
			10 => sprintf(
				/* translators: %s: post type singular label */
				__( '%s draft updated.', 'codesoup-post-type-kit' ),
				$post_type_label
			),
		);

		return $messages;
	}

	public function remove_help_tabs(): void {
		$screen = get_current_screen();
		if ( ! $screen || $this->get_post_type() !== $screen->post_type ) {
			return;
		}

		$screen->remove_help_tabs();
		$screen->set_help_sidebar( '' );
	}

	public function hide_screen_options( bool $show_screen, \WP_Screen $screen ): bool {
		if ( $this->get_post_type() === $screen->post_type ) {
			return false;
		}
		return $show_screen;
	}

	/**
	 * @param list<string> $classes
	 * @return list<string>
	 */
	public function add_metabox_class( array $classes ): array {
		$classes[] = 'post-type-kit-metabox';
		return $classes;
	}

	public function add_body_class( string $classes ): string {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return $classes;
		}

		$post_type = $this->get_post_type();
		$edit_page = 'edit-' . $post_type;

		if ( $screen->id === $post_type || $screen->id === $edit_page ) {
			$classes .= sprintf(
				' post-type-kit-post-type post-type-kit-%s',
				sanitize_html_class( $this->get_entity_name() )
			);
		}

		return $classes;
	}

	private function get_validation_errors_transient_key( int $post_id ): string {
		return sprintf( '%s_validation_errors_%d', $this->get_transient_prefix(), $post_id );
	}
}