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
 * Use {@see \CodeSoup\PostTypeKit\Traits\Default_Entity_Constants} for admin list defaults.
 */
interface Entity_Constants_Interface {

	/**
	 * WordPress {@see register_post_type()} capability_type (string or singular/plural pair).
	 *
	 * @return string|array{0: string, 1?: string}
	 */
	public static function post_type_capability_type(): string|array;

	/**
	 * Extra capability map entries merged into register_post_type() capabilities (meta caps only).
	 *
	 * @return array<string, string>
	 */
	public static function post_type_extra_capabilities(): array;

	/**
	 * Capability to edit posts of this type (plural stem, e.g. edit_books).
	 */
	public static function capability_edit_posts(): string;

	/**
	 * Capability to delete posts of this type (e.g. delete_books).
	 */
	public static function capability_delete_posts(): string;

	/**
	 * Capability to view the admin list screen (defaults to {@see capability_edit_posts()}).
	 */
	public static function capability_list_posts(): string;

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
	 * Partial {@see register_post_type()} args merged over package defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function post_type_args(): array;

	/**
	 * Partial WordPress labels array merged over labels built from {@see get_labels()}.
	 *
	 * @return array<string, string>
	 */
	public static function post_type_labels(): array;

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
	 * Render one list table cell. Snapshot is decoded post_excerpt JSON (may be empty).
	 */
	public static function list_column_cell( string $column_id, \WP_Post $post, array $snapshot ): string;
}