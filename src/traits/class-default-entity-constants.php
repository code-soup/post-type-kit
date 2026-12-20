<?php
/**
 * Default admin list settings, copy, and column rendering for entity constants.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Traits;

use CodeSoup\PostTypeKit\Admin\Admin_List_Mode;
use CodeSoup\PostTypeKit\Post_Type;
use CodeSoup\PostTypeKit\Post_Type_Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * Use on a constants class that implements {@see Entity_Constants_Interface}.
 *
 * Package-default admin list copy uses literal text domain in i18n calls.
 */
trait Default_Entity_Constants {

	public static function capability_edit(): string {
		return Post_Type_Capabilities::edit_posts_capability( static::POST_TYPE );
	}

	public static function capability_list(): string {
		return static::capability_edit();
	}

	/**
	 * @return string|array{0: string, 1?: string}
	 */
	public static function post_type_capability_type(): string|array {
		return \sanitize_key( static::POST_TYPE );
	}

	/**
	 * @return array<string, string>
	 */
	public static function post_type_extra_capabilities(): array {
		return array();
	}

	public static function capability_plural_stem(): string {
		$type = static::post_type_capability_type();
		if ( is_array( $type ) ) {
			if ( isset( $type[1] ) && '' !== $type[1] ) {
				return \sanitize_key( (string) $type[1] );
			}

			return \sanitize_key( (string) $type[0] ) . 's';
		}

		return \sanitize_key( $type ) . 's';
	}

	public static function capability_edit_posts(): string {
		return 'edit_' . static::capability_plural_stem();
	}

	public static function capability_delete_posts(): string {
		return 'delete_' . static::capability_plural_stem();
	}

	public static function capability_list_posts(): string {
		return static::capability_edit_posts();
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function post_type_args(): array {
		$args = array(
			'capability_type' => static::post_type_capability_type(),
			'map_meta_cap'    => true,
		);

		if ( Admin_List_Mode::CUSTOM === static::admin_list_mode() ) {
			$menu      = static::admin_list_menu_config();
			$page_slug = (string) ( $menu['page_slug'] ?? '' );
			$parent    = $menu['parent_slug'] ?? null;

			if ( '' !== $page_slug ) {
				// Top-level custom list: PTK registers the lone menu item; avoid a CPT submenu.
				if ( null === $parent || '' === $parent ) {
					$args['show_in_menu'] = false;
				} else {
					$args['show_in_menu'] = $page_slug;
				}
			}
		}

		return $args;
	}

	/**
	 * @return array<string, string>
	 */
	public static function post_type_labels(): array {
		return array();
	}

	/**
	 * @param array<string, mixed> $overrides Partial register_post_type() args.
	 */
	public static function register_post_type( array $overrides = array() ): void {
		Post_Type::register( static::class, $overrides );
	}

	public static function admin_list_mode(): string {
		return Admin_List_Mode::WORDPRESS;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @return array<string, mixed>
	 */
	public static function admin_list_menu_config(): array {
		return array(
			'page_slug'       => '',
			'parent_slug'     => null,
			'page_title'      => '',
			'menu_title'      => '',
			'icon'            => 'dashicons-admin-post',
			'position'        => null,
			'parent_shell'    => null,
			'redirect_from'   => null,
			'hide_core_menu'      => true,
			'shell_redirect_page' => null,
			'show_search'                 => true,
			'collapse_top_level_submenu'  => true,
		);
	}

	/**
	 * Whether the custom list page renders the search partial.
	 */
	public static function admin_list_show_search(): bool {
		$show = static::admin_list_menu_config()['show_search'] ?? true;

		return is_bool( $show ) ? $show : true;
	}

	/**
	 * Admin URL for the list page header “back” control; empty hides the button.
	 */
	public static function admin_list_back_url(): string {
		return '';
	}

	public static function admin_list_strings(): array {
		return array(
			'back_to_dashboard'  => __( '← Dashboard', 'codesoup-post-type-kit' ),
			'add_new'            => __( 'Add New', 'codesoup-post-type-kit' ),
			'pagination_page_of' => __( 'Page %1$s of %2$s', 'codesoup-post-type-kit' ),
			'search_placeholder' => __( 'Search…', 'codesoup-post-type-kit' ),
			'no_results'         => __( 'No items found.', 'codesoup-post-type-kit' ),
			'access_denied'      => __( 'You do not have permission to access this page.', 'codesoup-post-type-kit' ),
		);
	}

	public static function admin_list_columns(): array {
		return array(
			'title' => __( 'Title', 'codesoup-post-type-kit' ),
		);
	}

	public static function list_column_cell( string $column_id, \WP_Post $post, array $snapshot ): string {
		if ( 'title' === $column_id ) {
			$label = isset( $snapshot['title'] ) && '' !== (string) $snapshot['title']
				? (string) $snapshot['title']
				: $post->post_title;

			$edit_link = \get_edit_post_link( $post );
			if ( is_string( $edit_link ) && '' !== $edit_link ) {
				return sprintf(
					'<a href="%s">%s</a>',
					esc_url( $edit_link ),
					esc_html( $label )
				);
			}

			return esc_html( $label );
		}

		$key = static::admin_list_column_snapshot_key( $column_id );
		if ( array_key_exists( $key, $snapshot ) ) {
			return esc_html( (string) $snapshot[ $key ] );
		}

		return '';
	}

	/**
	 * Excerpt snapshot key for a list column (defaults to column id).
	 */
	protected static function admin_list_column_snapshot_key( string $column_id ): string {
		$overrides = static::admin_list_column_snapshot_key_overrides();
		return $overrides[ $column_id ] ?? $column_id;
	}

	/**
	 * Column id => snapshot key when they differ.
	 *
	 * @return array<string, string>
	 */
	protected static function admin_list_column_snapshot_key_overrides(): array {
		return array();
	}
}