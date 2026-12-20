<?php
/**
 * Declares persistence and admin identifiers for a Post Type Kit post type.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Implement on a constants class per custom post type.
 *
 * Implementing classes should also define POST_TYPE and SCHEMA_VERSION class constants.
 * Extend {@see \CodeSoup\PostTypeKit\Abstract_Entity_Constants} or use
 * {@see \CodeSoup\PostTypeKit\Traits\Default_Admin_List_Constants} and
 * {@see \CodeSoup\PostTypeKit\Traits\Default_Entity_Constants} for defaults.
 */
interface Entity_Constants_Interface {

	/**
	 * Capability required to edit posts of this type.
	 */
	public const CAPABILITY_EDIT = 'edit_posts';

	/**
	 * Capability required to view the admin list screen.
	 */
	public const CAPABILITY_LIST = 'edit_posts';

	/**
	 * Admin list UI mode: {@see \CodeSoup\PostTypeKit\Admin\Admin_List_Mode::WORDPRESS} or ::CUSTOM.
	 */
	public static function admin_list_mode(): string;

	/**
	 * Custom list page slug (admin.php?page=…). Required when mode is CUSTOM.
	 */
	public static function admin_list_page_slug(): string;

	/**
	 * Parent slug for a submenu entry, or null for a top-level admin page.
	 */
	public static function admin_list_menu_parent_slug(): ?string;

	/**
	 * Menu label for the custom list page; empty string uses post_type_plural.
	 */
	public static function admin_list_menu_title(): string;

	/**
	 * When true (default), hide the core CPT list menu while custom list is enabled.
	 */
	public static function admin_list_hide_wordpress_menu(): bool;

	/**
	 * Map of post meta keys to document field keys used for WP_Query filters.
	 *
	 * @return array<string, string> Meta key => field key in entity data.
	 */
	public static function searchable_meta_map(): array;

	/**
	 * Document keys stored in post_excerpt JSON for list tables.
	 *
	 * @return list<string>
	 */
	public static function list_snapshot_keys(): array;

	/**
	 * Admin labels for the post type.
	 *
	 * @return array<string, string> Must include post_type_singular and post_type_plural.
	 */
	public static function get_labels(): array;

	/**
	 * Translatable strings for the custom admin list UI (return values already translated).
	 *
	 * Keys include back_to_dashboard, add_new, pagination_page_of, search_placeholder,
	 * no_results, and access_denied.
	 *
	 * @return array<string, string>
	 */
	public static function admin_list_strings(): array;

	/**
	 * Admin list table columns as column id => header label (already translated).
	 *
	 * @return array<string, string>
	 */
	public static function admin_list_columns(): array;

	/**
	 * Map list column ids to excerpt snapshot keys for primitive cell rendering.
	 *
	 * Omit a column id when {@see list_column_cell()} handles it instead.
	 *
	 * @return array<string, string> Column id => snapshot document key.
	 */
	public static function admin_list_column_snapshot_map(): array;

	/**
	 * Render one list table cell. Snapshot is decoded post_excerpt JSON (may be empty).
	 */
	public static function list_column_cell( string $column_id, \WP_Post $post, array $snapshot ): string;
}