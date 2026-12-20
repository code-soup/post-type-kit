<?php
/**
 * Registers custom post types from entity constants classes.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit;

use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;

defined( 'ABSPATH' ) || exit;

/**
 * Builds {@see register_post_type()} arguments from constants and schedules registration on {@see init}.
 */
final class Post_Type {

	/**
	 * @var array<class-string<Entity_Constants_Interface>, array<string, mixed>>
	 */
	private static array $scheduled = array();

	/**
	 * Schedule CPT registration on init (at most once per constants class).
	 *
	 * @param class-string<Entity_Constants_Interface> $constants_class
	 * @param array<string, mixed>                     $overrides Partial register_post_type() args.
	 */
	public static function register( string $constants_class, array $overrides = array() ): void {
		if ( isset( self::$scheduled[ $constants_class ] ) ) {
			return;
		}

		self::$scheduled[ $constants_class ] = $overrides;

		add_action(
			'init',
			static function () use ( $constants_class, $overrides ): void {
				self::register_now( $constants_class, $overrides );
			}
		);
	}

	/**
	 * Register immediately (used on init and in tests).
	 *
	 * @param class-string<Entity_Constants_Interface> $constants_class
	 * @param array<string, mixed>                     $overrides Partial register_post_type() args.
	 */
	public static function register_now( string $constants_class, array $overrides = array() ): void {
		register_post_type(
			$constants_class::POST_TYPE,
			self::build_args( $constants_class, $overrides )
		);
	}

	/**
	 * Merge package defaults, constants partials, and caller overrides for register_post_type().
	 *
	 * @param class-string<Entity_Constants_Interface> $constants_class
	 * @param array<string, mixed>                     $overrides Partial register_post_type() args.
	 *
	 * @return array<string, mixed>
	 */
	public static function build_args( string $constants_class, array $overrides = array() ): array {
		$entity_labels = $constants_class::get_labels();
		$call_args     = $overrides;
		$label_partial = array();
		if ( isset( $call_args['labels'] ) && is_array( $call_args['labels'] ) ) {
			$label_partial = $call_args['labels'];
		}
		unset( $call_args['labels'] );

		$extra_capabilities = $constants_class::post_type_extra_capabilities();
		$constant_args      = $constants_class::post_type_args();
		if ( isset( $constant_args['capabilities'] ) && is_array( $constant_args['capabilities'] ) ) {
			$extra_capabilities = wp_parse_args( $constant_args['capabilities'], $extra_capabilities );
			unset( $constant_args['capabilities'] );
		}
		if ( isset( $call_args['capabilities'] ) && is_array( $call_args['capabilities'] ) ) {
			$extra_capabilities = wp_parse_args( $call_args['capabilities'], $extra_capabilities );
			unset( $call_args['capabilities'] );
		}

		$args = wp_parse_args(
			$call_args,
			wp_parse_args(
				$constant_args,
				self::default_post_type_args()
			)
		);

		if ( ! array_key_exists( 'capability_type', $args ) ) {
			$args['capability_type'] = $constants_class::post_type_capability_type();
		}

		$args['map_meta_cap'] = true;

		unset( $args['capabilities'] );
		if ( array() !== $extra_capabilities ) {
			$args['capabilities'] = $extra_capabilities;
		}

		$labels = self::build_labels( $entity_labels );
		$labels = wp_parse_args( $constants_class::post_type_labels(), $labels );
		if ( array() !== $label_partial ) {
			$labels = wp_parse_args( $label_partial, $labels );
		}

		$args['labels'] = $labels;

		if ( ! array_key_exists( 'label', $args ) ) {
			$args['label'] = $entity_labels['post_type_plural'];
		}

		return $args;
	}

	/**
	 * Build WordPress labels from Post Type Kit entity label keys.
	 *
	 * @param array<string, string> $entity_labels Must include post_type_singular and post_type_plural.
	 *
	 * @return array<string, string>
	 */
	public static function build_labels( array $entity_labels ): array {
		$singular = $entity_labels['post_type_singular'];
		$plural   = $entity_labels['post_type_plural'];

		return array(
			'name'               => $plural,
			'singular_name'      => $singular,
			'menu_name'          => $plural,
			'name_admin_bar'     => $singular,
			'add_new'            => __( 'Add New', 'codesoup-post-type-kit' ),
			'add_new_item'       => sprintf(
				/* translators: %s: post type singular label. */
				__( 'Add New %s', 'codesoup-post-type-kit' ),
				$singular
			),
			'edit_item'          => sprintf(
				/* translators: %s: post type singular label. */
				__( 'Edit %s', 'codesoup-post-type-kit' ),
				$singular
			),
			'new_item'           => sprintf(
				/* translators: %s: post type singular label. */
				__( 'New %s', 'codesoup-post-type-kit' ),
				$singular
			),
			'view_item'          => sprintf(
				/* translators: %s: post type singular label. */
				__( 'View %s', 'codesoup-post-type-kit' ),
				$singular
			),
			'view_items'         => sprintf(
				/* translators: %s: post type plural label. */
				__( 'View %s', 'codesoup-post-type-kit' ),
				$plural
			),
			'search_items'       => sprintf(
				/* translators: %s: post type plural label. */
				__( 'Search %s', 'codesoup-post-type-kit' ),
				$plural
			),
			'not_found'          => sprintf(
				/* translators: %s: post type plural label (lowercase). */
				__( 'No %s found.', 'codesoup-post-type-kit' ),
				strtolower( $plural )
			),
			'not_found_in_trash' => sprintf(
				/* translators: %s: post type plural label (lowercase). */
				__( 'No %s found in Trash.', 'codesoup-post-type-kit' ),
				strtolower( $plural )
			),
			'all_items'          => sprintf(
				/* translators: %s: post type plural label. */
				__( 'All %s', 'codesoup-post-type-kit' ),
				$plural
			),
			'parent_item_colon'  => sprintf(
				/* translators: %s: post type singular label. */
				__( 'Parent %s:', 'codesoup-post-type-kit' ),
				$singular
			),
		);
	}

	/**
	 * Reset scheduled registrations (tests only).
	 */
	public static function reset_scheduled_for_tests(): void {
		self::$scheduled = array();
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function default_post_type_args(): array {
		return array(
			'description'        => __( 'Custom post type managed by codesoup-post-type-kit.', 'codesoup-post-type-kit' ),
			'public'              => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_nav_menus'  => false,
			'show_in_admin_bar'  => false,
			'show_in_rest'       => false,
			'map_meta_cap'       => true,
			'hierarchical'       => false,
			'supports'           => array( 'title' ),
			'has_archive'        => false,
			'rewrite'            => false,
			'query_var'          => false,
			'can_export'         => true,
			'delete_with_user'   => false,
		);
	}
}