<?php
/**
 * Default WordPress core list table settings for entity constants.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Traits;

use CodeSoup\PostTypeKit\Admin\Admin_List_Mode;

defined( 'ABSPATH' ) || exit;

/**
 * Use on a constants class to keep the core {@see edit.php} list screen.
 */
trait Default_Admin_List_Constants {

	public static function admin_list_mode(): string {
		return Admin_List_Mode::WORDPRESS;
	}

	public static function admin_list_page_slug(): string {
		return '';
	}

	public static function admin_list_menu_parent_slug(): ?string {
		return null;
	}

	public static function admin_list_menu_title(): string {
		return '';
	}

	public static function admin_list_hide_wordpress_menu(): bool {
		return true;
	}
}