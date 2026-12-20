<?php
/**
 * Registers menu, redirect, and render hooks for a custom admin list page.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Wires WordPress admin hooks when {@see Admin_List_Mode::CUSTOM} is configured.
 */
final class Entity_Admin_List_Controller {

	private Admin_List_Config $config;

	/**
	 * @var class-string<\CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface>
	 */
	private string $constants_class;

	public function __construct(
		string $constants_class,
		private Abstract_Entity_Admin_List_Table $list_table,
		?Admin_List_Config $config = null,
	) {
		$this->constants_class = $constants_class;
		$this->config          = $config ?? Admin_List_Config::from_constants_class( $constants_class );
	}

	public function register_hooks(): void {
		if ( ! $this->config->uses_custom_page() ) {
			return;
		}

		if ( '' === $this->config->menu->page_slug ) {
			return;
		}

		add_action( 'admin_menu', array( $this, 'register_parent_menu' ), 19 );

		$list_menu_priority = $this->config->is_top_level_menu() ? 9 : 20;
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ), $list_menu_priority );

		if ( $this->config->is_top_level_menu() && ! $this->config->menu->collapse_top_level_submenu ) {
			add_action( 'admin_menu', array( $this, 'normalize_top_level_list_submenus' ), 100 );
		}

		add_action( 'load-edit.php', array( $this, 'redirect_core_list_screen' ) );
		$this->register_shell_menu_redirect_hook();

		if ( $this->config->menu->hide_core_menu ) {
			add_action( 'admin_menu', array( $this, 'hide_core_list_menu' ), 999 );
		}

		if ( $this->config->is_top_level_menu() ) {
			add_action( 'admin_menu', array( $this, 'collapse_top_level_list_menu' ), 999 );
		}

		add_filter( 'parent_file', array( $this, 'filter_parent_file' ) );
		add_filter( 'submenu_file', array( $this, 'filter_submenu_file' ), 10, 2 );
	}

	public function register_parent_menu(): void {
		$menu = $this->config->menu;

		if ( ! $this->config->should_register_parent_menu() ) {
			return;
		}

		if ( ! current_user_can( $this->config->list_capability ) ) {
			return;
		}

		$shell  = $menu->parent_shell;
		$parent = (string) $menu->parent_slug;
		if ( ! is_array( $shell ) ) {
			return;
		}

		$page_title = (string) ( $shell['page_title'] ?? $shell['menu_title'] ?? '' );
		$menu_title = (string) ( $shell['menu_title'] ?? '' );
		if ( '' === $menu_title ) {
			return;
		}

		add_menu_page(
			$page_title,
			$menu_title,
			$this->config->list_capability,
			$parent,
			'__return_null',
			(string) ( $shell['icon'] ?? 'dashicons-admin-generic' ),
			$shell['position'] ?? null
		);

		remove_submenu_page( $parent, $parent );
	}

	public function register_admin_menu(): void {
		if ( ! current_user_can( $this->config->list_capability ) ) {
			return;
		}

		$menu     = $this->config->menu;
		$callback = array( $this, 'render_list_page' );
		$slug     = $menu->page_slug;

		if ( $this->config->is_top_level_menu() ) {
			$position = $menu->menu_position ?? 26;

			add_menu_page(
				$menu->page_title,
				$menu->menu_title,
				$this->config->list_capability,
				$slug,
				$callback,
				$menu->menu_icon,
				$position
			);

			if ( $menu->collapse_top_level_submenu ) {
				remove_submenu_page( $slug, $slug );
			}

			return;
		}

		add_submenu_page(
			(string) $menu->parent_slug,
			$menu->page_title,
			$menu->menu_title,
			$this->config->list_capability,
			$slug,
			$callback
		);

		remove_submenu_page(
			(string) $menu->parent_slug,
			$this->config->get_core_list_menu_slug()
		);
	}

	public function hide_core_list_menu(): void {
		if ( ! current_user_can( $this->config->list_capability ) ) {
			return;
		}

		remove_menu_page( $this->config->get_core_list_menu_slug() );
	}

	/**
	 * Top-level custom list: drop auto submenus so only one menu row remains.
	 */
	/**
	 * When child CPTs register on admin_menu @10, ensure the custom list is submenu #1.
	 */
	public function normalize_top_level_list_submenus(): void {
		if ( ! $this->config->is_top_level_menu() || $this->config->menu->collapse_top_level_submenu ) {
			return;
		}

		if ( ! current_user_can( $this->config->list_capability ) ) {
			return;
		}

		$menu     = $this->config->menu;
		$slug     = $menu->page_slug;
		$callback = array( $this, 'render_list_page' );

		add_submenu_page(
			$slug,
			$menu->page_title,
			$menu->menu_title,
			$this->config->list_capability,
			$slug,
			$callback
		);

		global $submenu;

		if ( ! isset( $submenu[ $slug ] ) || ! is_array( $submenu[ $slug ] ) ) {
			return;
		}

		$list_entry = null;
		$rest       = array();

		foreach ( $submenu[ $slug ] as $index => $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$item_slug = isset( $item[2] ) ? (string) $item[2] : '';
			if ( $item_slug === $slug ) {
				$list_entry = $item;
				unset( $submenu[ $slug ][ $index ] );
				continue;
			}

			$rest[] = $item;
		}

		if ( null === $list_entry ) {
			return;
		}

		$submenu[ $slug ] = array_merge( array( $list_entry ), $rest );
	}

	public function collapse_top_level_list_menu(): void {
		if ( ! $this->config->is_top_level_menu() || ! $this->config->uses_custom_page() ) {
			return;
		}

		if ( ! current_user_can( $this->config->list_capability ) ) {
			return;
		}

		$slug = $this->config->menu->page_slug;

		if ( $this->config->menu->collapse_top_level_submenu ) {
			remove_submenu_page( $slug, $slug );
		}

		remove_submenu_page( $slug, $this->config->get_core_list_menu_slug() );
	}

	public function render_list_page(): void {
		if ( ! current_user_can( $this->config->list_capability ) ) {
			$strings = $this->constants_class::admin_list_strings();
			wp_die( esc_html( $strings['access_denied'] ?? '' ) );
		}

		$this->list_table->render();
	}

	public function redirect_core_list_screen(): void {
		$screen = get_current_screen();
		if ( ! $screen || $this->config->get_core_list_screen_id() !== $screen->id ) {
			return;
		}

		if ( ! current_user_can( $this->config->list_capability ) ) {
			return;
		}

		$this->redirect_to_custom_list_page();
	}

	/**
	 * Redirect a top-level shell menu page to the custom list (early, before admin output).
	 */
	public function redirect_shell_menu_page(): void {
		if ( ! current_user_can( $this->config->list_capability ) ) {
			$strings = $this->constants_class::admin_list_strings();
			wp_die( esc_html( $strings['access_denied'] ?? '' ) );
		}

		$this->redirect_shell_landing_page();
	}

	private function register_shell_menu_redirect_hook(): void {
		$from_slug = $this->config->menu->redirect_from;
		if ( null === $from_slug || '' === $from_slug ) {
			return;
		}

		if ( $from_slug === $this->config->menu->page_slug ) {
			return;
		}

		add_action(
			Admin_List_Mode::top_level_page_load_hook( $from_slug ),
			array( $this, 'redirect_shell_menu_page' )
		);
	}

	private function redirect_shell_landing_page(): void {
		$page = $this->config->menu->shell_redirect_page;
		if ( is_string( $page ) && '' !== $page ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . $page ) );
			exit; // @codeCoverageIgnore
		}

		$this->redirect_to_custom_list_page();
	}

	private function redirect_to_custom_list_page(): void {
		wp_safe_redirect( $this->config->get_list_page_url() );
		exit; // @codeCoverageIgnore
	}

	/**
	 * @param string|null $parent_file Parent menu file.
	 */
	public function filter_parent_file( ?string $parent_file ): ?string {
		$screen = get_current_screen();
		if ( ! $screen || ! $this->is_list_family_screen( $screen ) ) {
			return $parent_file;
		}

		if ( $this->config->is_top_level_menu() ) {
			return $this->config->menu->page_slug;
		}

		return (string) $this->config->menu->parent_slug;
	}

	/**
	 * @param string|null $submenu_file Submenu file.
	 */
	public function filter_submenu_file( ?string $submenu_file, string $parent_file ): ?string {
		unset( $parent_file );

		$screen = get_current_screen();
		if ( ! $screen || ! $this->is_list_family_screen( $screen ) ) {
			return $submenu_file;
		}

		if ( $this->config->post_type === $screen->post_type ) {
			return $this->config->menu->page_slug;
		}

		return $submenu_file;
	}

	private function is_list_family_screen( \WP_Screen $screen ): bool {
		if ( $this->config->post_type === $screen->post_type ) {
			return true;
		}

		if ( ! $this->config->is_top_level_menu() || $this->config->menu->collapse_top_level_submenu ) {
			return false;
		}

		$page_slug = $this->config->menu->page_slug;
		if ( '' === $page_slug ) {
			return false;
		}

		global $submenu;

		if ( ! isset( $submenu[ $page_slug ] ) || ! is_array( $submenu[ $page_slug ] ) ) {
			return false;
		}

		$core_slug = 'edit.php?post_type=' . $screen->post_type;

		foreach ( $submenu[ $page_slug ] as $item ) {
			if ( ! is_array( $item ) || ! isset( $item[2] ) ) {
				continue;
			}

			if ( (string) $item[2] === $core_slug ) {
				return true;
			}
		}

		return false;
	}
}