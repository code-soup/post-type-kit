<?php
/**
 * Admin list screen mode for an Post Type Kit post type.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Whether the post type uses core {@see edit.php} or a custom admin list page.
 */
final class Admin_List_Mode {

	public const WORDPRESS = 'wordpress';

	public const CUSTOM = 'custom';

	/**
	 * @return list<string>
	 */
	public static function all(): array {
		return array(
			self::WORDPRESS,
			self::CUSTOM,
		);
	}

	public static function is_valid( string $mode ): bool {
		return in_array( $mode, self::all(), true );
	}
}