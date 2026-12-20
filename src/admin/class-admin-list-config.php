<?php
/**
 * Resolved custom admin list settings for a post type.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Admin;

use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable settings derived from an entity constants class.
 */
final class Admin_List_Config {

	public function __construct(
		public readonly string $mode,
		public readonly string $post_type,
		public readonly string $list_capability,
		public readonly string $page_slug,
		public readonly ?string $menu_parent_slug,
		public readonly string $menu_title,
		public readonly bool $hide_wordpress_list_menu,
	) {}

	/**
	 * @param class-string<Entity_Constants_Interface> $constants_class
	 */
	public static function from_constants_class( string $constants_class ): self {
		$labels = $constants_class::get_labels();
		$mode   = $constants_class::admin_list_mode();
		if ( ! Admin_List_Mode::is_valid( $mode ) ) {
			$mode = Admin_List_Mode::WORDPRESS;
		}

		$menu_title = $constants_class::admin_list_menu_title();
		if ( '' === $menu_title ) {
			$menu_title = $labels['post_type_plural'];
		}

		return new self(
			$mode,
			$constants_class::POST_TYPE,
			$constants_class::capability_list_posts(),
			$constants_class::admin_list_page_slug(),
			$constants_class::admin_list_menu_parent_slug(),
			$menu_title,
			$constants_class::admin_list_hide_wordpress_menu(),
		);
	}

	public function uses_custom_page(): bool {
		return Admin_List_Mode::CUSTOM === $this->mode;
	}

	public function is_top_level_menu(): bool {
		return null === $this->menu_parent_slug || '' === $this->menu_parent_slug;
	}

	public function get_core_list_screen_id(): string {
		return 'edit-' . $this->post_type;
	}

	public function get_core_list_menu_slug(): string {
		return 'edit.php?post_type=' . $this->post_type;
	}

	public function get_list_page_url(): string {
		return (string) admin_url( 'admin.php?page=' . $this->page_slug );
	}
}