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

class Custom_List_Book_Constants implements Entity_Constants_Interface {

	public const POST_TYPE      = 'acme_book';
	public const SCHEMA_VERSION = 1;

	public static function admin_list_mode(): string {
		return Admin_List_Mode::CUSTOM;
	}

	public static function admin_list_page_slug(): string {
		return 'post-type-kit-test-books';
	}

	public static function admin_list_menu_parent_slug(): ?string {
		return 'options-general.php';
	}

	public static function admin_list_menu_title(): string {
		return 'All Books';
	}

	public static function admin_list_hide_wordpress_menu(): bool {
		return true;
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

	public static function post_type_args(): array {
		return array();
	}

	public static function post_type_labels(): array {
		return array();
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
}