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
	 * Custom list menu registration when mode is CUSTOM.
	 *
	 * Keys: page_slug (required), parent_slug (null = top-level), page_title, menu_title, icon,
	 * position, parent_shell ({ menu_title, page_title?, icon?, position? }), redirect_from (false
	 * disables shell redirect), shell_redirect_page (admin.php?page= slug; default redirects to the
	 * custom list), hide_core_menu (default true), show_search (default true),
	 * collapse_top_level_submenu (default true; set false when other CPTs use this page slug as
	 * show_in_menu parent). Empty strings fall
	 * back to labels from {@see get_labels()}.
	 *
	 * @return array<string, mixed>
	 */
	public static function admin_list_menu_config(): array;

	/**
	 * Whether the bundled custom list UI includes the search partial.
	 */
	public static function admin_list_show_search(): bool;

	/**
	 * URL for the custom list header back link; empty string hides the control.
	 */
	public static function admin_list_back_url(): string;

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

	/**
	 * Register the custom post type (hook on {@see init}).
	 */
	public static function register_post_type(): void;
}