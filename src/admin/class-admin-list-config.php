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

require_once __DIR__ . '/class-admin-list-menu-config.php';

/**
 * Immutable settings derived from an entity constants class.
 */
final class Admin_List_Config {

	public function __construct(
		public readonly string $mode,
		public readonly string $post_type,
		public readonly string $list_capability,
		public readonly Admin_List_Menu_Config $menu,
	) {}

	/**
	 * @param class-string<Entity_Constants_Interface> $constants_class
	 */
	public static function from_constants_class( string $constants_class ): self {
		$mode = $constants_class::admin_list_mode();
		if ( ! Admin_List_Mode::is_valid( $mode ) ) {
			$mode = Admin_List_Mode::WORDPRESS;
		}

		return new self(
			$mode,
			$constants_class::POST_TYPE,
			$constants_class::capability_list_posts(),
			Admin_List_Menu_Config::from_constants_class( $constants_class ),
		);
	}

	public function uses_custom_page(): bool {
		return Admin_List_Mode::CUSTOM === $this->mode;
	}

	public function get_core_list_screen_id(): string {
		return 'edit-' . $this->post_type;
	}

	public function get_core_list_menu_slug(): string {
		return 'edit.php?post_type=' . $this->post_type;
	}

	public function get_list_page_url(): string {
		return (string) admin_url( 'admin.php?page=' . $this->menu->page_slug );
	}

	public function is_top_level_menu(): bool {
		return $this->menu->is_top_level_menu();
	}

	public function should_register_parent_menu(): bool {
		return $this->menu->should_register_parent_shell();
	}
}