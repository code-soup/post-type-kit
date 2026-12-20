<?php
/**
 * Constants fixture with a custom admin list page.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests\Fixtures;

use CodeSoup\PostTypeKit\Admin\Admin_List_Mode;
use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;
use CodeSoup\PostTypeKit\Traits\Default_Entity_Constants;

class Custom_List_Book_Constants implements Entity_Constants_Interface {

	use Default_Entity_Constants;

	public const POST_TYPE      = 'acme_book';
	public const SCHEMA_VERSION = 1;

	public static function admin_list_mode(): string {
		return Admin_List_Mode::CUSTOM;
	}

	public static function admin_list_back_url(): string {
		return '';
	}

	public static function admin_list_show_search(): bool {
		$show = self::admin_list_menu_config()['show_search'] ?? true;

		return is_bool( $show ) ? $show : true;
	}

	public static function admin_list_menu_config(): array {
		return array(
			'page_slug'    => 'post-type-kit-test-books',
			'parent_slug'  => 'options-general.php',
			'menu_title'   => 'All Books',
			'hide_core_menu' => true,
		);
	}

	public static function capability_edit_posts(): string {
		return Book_Constants::capability_edit_posts();
	}

	public static function capability_delete_posts(): string {
		return Book_Constants::capability_delete_posts();
	}

	public static function capability_list_posts(): string {
		return Book_Constants::capability_list_posts();
	}

	public static function post_type_capability_type(): string|array {
		return Book_Constants::post_type_capability_type();
	}

	public static function post_type_extra_capabilities(): array {
		return Book_Constants::post_type_extra_capabilities();
	}

	public static function searchable_meta_map(): array {
		return Book_Constants::searchable_meta_map();
	}

	public static function list_snapshot_keys(): array {
		return Book_Constants::list_snapshot_keys();
	}

	public static function get_labels(): array {
		return Book_Constants::get_labels();
	}

	public static function admin_list_strings(): array {
		return Book_Constants::admin_list_strings();
	}

	public static function admin_list_columns(): array {
		return Book_Constants::admin_list_columns();
	}

	public static function list_column_cell( string $column_id, \WP_Post $post, array $snapshot ): string {
		return Book_Constants::list_column_cell( $column_id, $post, $snapshot );
	}

	public static function register_post_type(): void {
		Book_Constants::register_post_type();
	}
}