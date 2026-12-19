<?php
/**
 * Base renderer for a custom Post Type Kit admin list page.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Admin;

use CodeSoup\PostTypeKit\Contracts\Admin_List_Template_Renderer_Interface;
use CodeSoup\PostTypeKit\Contracts\Plugin_Context_Interface;

defined( 'ABSPATH' ) || exit;

/**
 * Pico-style list table for Post Type Kit CPT collections (extend per post type).
 */
abstract class Abstract_Entity_Admin_List_Table {

	public function __construct(
		protected Plugin_Context_Interface $plugin,
		protected ?Admin_List_Template_Renderer_Interface $template_renderer = null,
	) {
		if ( null === $this->template_renderer ) {
			$this->template_renderer = new Default_Admin_List_Template_Renderer( $this->plugin );
		}
	}

	abstract protected function get_post_type(): string;

	abstract protected function get_page_title(): string;

	abstract protected function get_page_slug(): string;

	abstract protected function get_search_placeholder(): string;

	abstract protected function get_no_results_message(): string;

	/**
	 * @return array<string, string> Column id => header label.
	 */
	abstract protected function get_table_columns(): array;

	/**
	 * @return array<string, mixed>
	 */
	abstract protected function get_query_args( int $paged, int $per_page ): array;

	/**
	 * @return array<string, string> Column id => cell HTML.
	 */
	abstract protected function get_row_data( \WP_Post $post ): array;

	public function render(): void {
		$per_page = $this->get_posts_per_page();
		$paged    = $this->get_current_page();
		$args     = $this->get_query_args( $paged, $per_page );
		$query    = $this->create_query( $args );
		$total    = (int) $query->max_num_pages;

		$this->load_template(
			'page-header',
			array(
				'page_title'  => $this->get_page_title(),
				'add_new_url' => admin_url( 'post-new.php?post_type=' . $this->get_post_type() ),
				'back_url'    => admin_url(),
				'text_domain' => $this->plugin->get_text_domain(),
			)
		);

		$this->load_template(
			'search',
			array(
				'placeholder' => $this->get_search_placeholder(),
			)
		);

		echo '<div class="post-type-kit-admin-list-table-container">';
		if ( $query->have_posts() ) {
			$this->load_template(
				'table',
				array(
					'query'      => $query,
					'list_table' => $this,
				)
			);
			$this->load_template(
				'pagination',
				array(
					'current_page' => $paged,
					'total_pages'  => $total,
					'base_url'     => admin_url( 'admin.php?page=' . $this->get_page_slug() ),
					'text_domain'  => $this->plugin->get_text_domain(),
				)
			);
		} else {
			printf( '<p>%s</p>', esc_html( $this->get_no_results_message() ) );
		}
		echo '</div>';

		$this->load_template( 'page-footer', array() );

		wp_reset_postdata();
	}

	public function render_table_headers(): void {
		$this->load_template(
			'table-headers',
			array(
				'columns' => $this->get_table_columns(),
			)
		);
	}

	public function render_table_row( \WP_Post $post ): void {
		$this->load_template(
			'table-row',
			array(
				'post'    => $post,
				'columns' => $this->get_table_columns(),
				'data'    => $this->get_row_data( $post ),
			)
		);
	}

	/**
	 * @param array<string, mixed> $args
	 */
	protected function load_template( string $template, array $args = array() ): void {
		$this->template_renderer->render( $template, $args );
	}

	protected function get_posts_per_page(): int {
		$per_page = (int) apply_filters( 'post_type_kit_admin_list_posts_per_page', 20, $this->get_post_type() );
		return max( 1, $per_page );
	}

	/**
	 * @param array<string, mixed> $args
	 */
	protected function create_query( array $args ): \WP_Query {
		return new \WP_Query( $args );
	}

	protected function get_current_page(): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Pagination display only.
		return isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	}
}