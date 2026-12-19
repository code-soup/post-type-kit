<?php
/**
 * Registers menu, redirect, and render hooks for a custom admin list page.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Admin;

use CodeSoup\PostTypeKit\Contracts\Hook_Registrar_Interface;
use CodeSoup\PostTypeKit\Contracts\Plugin_Context_Interface;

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
		private Hook_Registrar_Interface $hooks,
		private Plugin_Context_Interface $plugin,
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

		if ( '' === $this->config->page_slug ) {
			return;
		}

		$this->hooks->add_action( 'admin_menu', array( $this, 'register_admin_menu' ), 20 );
		$this->hooks->add_action( 'load-edit.php', array( $this, 'redirect_core_list_screen' ) );

		if ( $this->config->hide_wordpress_list_menu ) {
			$this->hooks->add_action( 'admin_menu', array( $this, 'hide_core_list_menu' ), 999 );
		}

		if ( ! $this->config->is_top_level_menu() ) {
			$this->hooks->add_filter( 'parent_file', array( $this, 'filter_parent_file' ) );
			$this->hooks->add_filter( 'submenu_file', array( $this, 'filter_submenu_file' ), 10, 2 );
		}
	}

	public function register_admin_menu(): void {
		if ( ! current_user_can( $this->config->list_capability ) ) {
			return;
		}

		$callback = array( $this, 'render_list_page' );
		$slug     = $this->config->page_slug;
		$labels   = $this->constants_class::get_labels();

		if ( $this->config->is_top_level_menu() ) {
			add_menu_page(
				$labels['post_type_plural'],
				$this->config->menu_title,
				$this->config->list_capability,
				$slug,
				$callback,
				'dashicons-admin-post',
				26
			);
			return;
		}

		add_submenu_page(
			(string) $this->config->menu_parent_slug,
			$labels['post_type_plural'],
			$this->config->menu_title,
			$this->config->list_capability,
			$slug,
			$callback
		);

		remove_submenu_page(
			(string) $this->config->menu_parent_slug,
			$this->config->get_core_list_menu_slug()
		);
	}

	public function hide_core_list_menu(): void {
		if ( ! current_user_can( $this->config->list_capability ) ) {
			return;
		}

		remove_menu_page( $this->config->get_core_list_menu_slug() );
	}

	public function render_list_page(): void {
		if ( ! current_user_can( $this->config->list_capability ) ) {
			$text_domain = $this->plugin->get_text_domain();
			wp_die(
				esc_html__(
					'You do not have permission to access this page.',
					$text_domain // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain
				)
			);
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

		wp_safe_redirect( $this->config->get_list_page_url() );
		exit; // @codeCoverageIgnore
	}

	/**
	 * @param string|null $parent_file Parent menu file.
	 */
	public function filter_parent_file( ?string $parent_file ): ?string {
		$screen = get_current_screen();
		if ( ! $screen || $this->config->post_type !== $screen->post_type ) {
			return $parent_file;
		}

		return (string) $this->config->menu_parent_slug;
	}

	/**
	 * @param string|null $submenu_file Submenu file.
	 */
	public function filter_submenu_file( ?string $submenu_file, string $parent_file ): ?string {
		unset( $parent_file );

		$screen = get_current_screen();
		if ( ! $screen || $this->config->post_type !== $screen->post_type ) {
			return $submenu_file;
		}

		return $this->config->page_slug;
	}
}