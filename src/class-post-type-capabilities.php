<?php
/**
 * Capability names for Post Type Kit custom post types.
 *
 * Mirrors WordPress {@see register_post_type()} mapping for string capability_type.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit;

defined( 'ABSPATH' ) || exit;

/**
 * Derive primitive caps from a singular capability slug (usually the post type slug).
 */
final class Post_Type_Capabilities {

	/**
	 * Plural capability slug (e.g. ziploy → ziploys).
	 */
	public static function plural_slug( string $singular ): string {
		return $singular . 's';
	}

	/**
	 * Primitive edit_posts-style cap for list / save checks.
	 */
	public static function edit_posts_capability( string $singular ): string {
		return 'edit_' . self::plural_slug( $singular );
	}

	/**
	 * Primitive delete_posts-style cap.
	 */
	public static function delete_posts_capability( string $singular ): string {
		return 'delete_' . self::plural_slug( $singular );
	}

	/**
	 * {@see register_post_type()} capabilities array for map_meta_cap.
	 *
	 * @return array<string, string>
	 */
	public static function capabilities_map( string $singular ): array {
		$plural = self::plural_slug( $singular );

		return array(
			'edit_post'              => 'edit_' . $singular,
			'read_post'              => 'read_' . $singular,
			'delete_post'            => 'delete_' . $singular,
			'edit_posts'             => 'edit_' . $plural,
			'edit_others_posts'      => 'edit_others_' . $plural,
			'delete_posts'           => 'delete_' . $plural,
			'publish_posts'          => 'publish_' . $plural,
			'read_private_posts'     => 'read_private_' . $plural,
			'edit_published_posts'   => 'edit_published_' . $plural,
			'delete_published_posts' => 'delete_published_' . $plural,
		);
	}

	/**
	 * All primitive caps => true for role activation grants.
	 *
	 * @return array<string, bool>
	 */
	public static function role_grant_caps( string $singular ): array {
		$caps = array();
		foreach ( self::capabilities_map( $singular ) as $cap ) {
			$caps[ $cap ] = true;
		}

		return $caps;
	}

	/**
	 * Partial register_post_type() args for capability_type + map_meta_cap.
	 *
	 * @return array<string, mixed>
	 */
	public static function registration_args( string $singular ): array {
		return array(
			'capability_type' => $singular,
			'map_meta_cap'    => true,
			'capabilities'    => self::capabilities_map( $singular ),
		);
	}

	private function __construct() {
	}
}