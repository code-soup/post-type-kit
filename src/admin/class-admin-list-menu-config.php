<?php
/**
 * Normalized custom admin list menu settings from a constants class.
 *
 * @package CodeSoup\PostTypeKit\Admin
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Admin;

use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;

defined( 'ABSPATH' ) || exit;

/**
 * Resolved {@see Entity_Constants_Interface::admin_list_menu_config()} values.
 */
final class Admin_List_Menu_Config {

	/**
	 * @param array{menu_title: string, page_title?: string, icon?: string, position?: int}|null $parent_shell
	 */
	public function __construct(
		public readonly string $page_slug,
		public readonly ?string $parent_slug,
		public readonly string $page_title,
		public readonly string $menu_title,
		public readonly string $menu_icon,
		public readonly ?int $menu_position,
		public readonly ?array $parent_shell,
		public readonly bool $hide_core_menu,
		public readonly ?string $redirect_from,
		public readonly ?string $shell_redirect_page,
		public readonly bool $show_search,
		public readonly bool $collapse_top_level_submenu,
	) {}

	/**
	 * @param class-string<Entity_Constants_Interface> $constants_class
	 */
	public static function from_constants_class( string $constants_class ): self {
		$labels = $constants_class::get_labels();
		$raw    = $constants_class::admin_list_menu_config();

		$page_slug = self::string( $raw, 'page_slug' );

		$menu_title = self::string( $raw, 'menu_title' );
		if ( '' === $menu_title ) {
			$menu_title = $labels['post_type_plural'];
		}

		$page_title = self::string( $raw, 'page_title' );
		if ( '' === $page_title ) {
			$page_title = $labels['post_type_plural'];
		}

		$parent_slug = self::nullable_string( $raw, 'parent_slug' );

		$redirect = self::redirect_from( $raw );
		$shell    = self::parent_shell( $raw );

		if ( null === $redirect && is_array( $shell ) && is_string( $parent_slug ) && '' !== $parent_slug ) {
			$redirect = $parent_slug;
		}

		$shell_target = self::nullable_string( $raw, 'shell_redirect_page' );

		$position = $raw['position'] ?? null;
		$position = is_int( $position ) ? $position : null;

		$hide = $raw['hide_core_menu'] ?? true;
		$hide = is_bool( $hide ) ? $hide : true;

		$show_search = $raw['show_search'] ?? true;
		$show_search = is_bool( $show_search ) ? $show_search : true;

		$collapse = $raw['collapse_top_level_submenu'] ?? true;
		$collapse = is_bool( $collapse ) ? $collapse : true;

		return new self(
			$page_slug,
			$parent_slug,
			$page_title,
			$menu_title,
			self::string( $raw, 'icon', 'dashicons-admin-post' ),
			$position,
			$shell,
			$hide,
			$redirect,
			$shell_target,
			$show_search,
			$collapse,
		);
	}

	public function is_top_level_menu(): bool {
		return null === $this->parent_slug || '' === $this->parent_slug;
	}

	public function should_register_parent_shell(): bool {
		if ( $this->is_top_level_menu() ) {
			return false;
		}

		return is_array( $this->parent_shell ) && '' !== ( $this->parent_shell['menu_title'] ?? '' );
	}

	/**
	 * @param array<string, mixed> $raw
	 */
	private static function string( array $raw, string $key, string $default = '' ): string {
		if ( ! isset( $raw[ $key ] ) || ! is_string( $raw[ $key ] ) ) {
			return $default;
		}

		return $raw[ $key ];
	}

	/**
	 * @param array<string, mixed> $raw
	 */
	/**
	 * @param array<string, mixed> $raw
	 */
	private static function redirect_from( array $raw ): ?string {
		if ( ! array_key_exists( 'redirect_from', $raw ) ) {
			return null;
		}

		if ( false === $raw['redirect_from'] ) {
			return '';
		}

		return self::nullable_string( $raw, 'redirect_from' );
	}

	/**
	 * @param array<string, mixed> $raw
	 */
	private static function nullable_string( array $raw, string $key ): ?string {
		if ( ! array_key_exists( $key, $raw ) ) {
			return null;
		}

		$value = $raw[ $key ];
		if ( null === $value ) {
			return null;
		}

		return is_string( $value ) ? $value : null;
	}

	/**
	 * @param array<string, mixed> $raw
	 *
	 * @return array{menu_title: string, page_title?: string, icon?: string, position?: int}|null
	 */
	private static function parent_shell( array $raw ): ?array {
		$shell = $raw['parent_shell'] ?? $raw['parent_menu'] ?? null;
		if ( ! is_array( $shell ) ) {
			return null;
		}

		$menu_title = isset( $shell['menu_title'] ) && is_string( $shell['menu_title'] ) ? $shell['menu_title'] : '';
		if ( '' === $menu_title ) {
			return null;
		}

		return $shell;
	}
}