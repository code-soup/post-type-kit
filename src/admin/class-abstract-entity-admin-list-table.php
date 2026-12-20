<?php
/**
 * Base renderer for a custom Post Type Kit admin list page.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Admin;

use CodeSoup\PostTypeKit\Contracts\Admin_List_Template_Renderer_Interface;
use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;
use CodeSoup\PostTypeKit\Contracts\Plugin_Context_Interface;

defined( 'ABSPATH' ) || exit;

/**
 * Pico-style list table for Post Type Kit CPT collections (extend per post type).
 */
abstract class Abstract_Entity_Admin_List_Table {

	/**
	 * @param class-string<Entity_Constants_Interface> $constants_class
	 */
	public function __construct(
		protected Plugin_Context_Interface $plugin,
		protected string $constants_class,
		protected ?Admin_List_Template_Renderer_Interface $template_renderer = null,
	) {
		if ( null === $this->template_renderer ) {
			$this->template_renderer = new Default_Admin_List_Template_Renderer( $this->plugin );
		}
	}

	/**
	 * @return array<string, mixed>
	 */
	abstract protected function get_query_args( int $paged, int $per_page ): array;

	public function render(): void {
		$per_page = $this->get_posts_per_page();
		$paged    = $this->get_current_page();
		$args     = $this->get_query_args( $paged, $per_page );
		$query    = $this->create_query( $args );
		$total    = (int) $query->max_num_pages;
		$strings  = $this->constants_class::admin_list_strings();
		$labels   = $this->constants_class::get_labels();

		$this->load_template(
			'page-header',
			array(
				'page_title'  => $labels['post_type_plural'],
				'add_new_url' => admin_url( 'post-new.php?post_type=' . $this->get_post_type() ),
				'back_url'    => admin_url(),
				'strings'     => $strings,
			)
		);

		$this->load_template(
			'search',
			array(
				'placeholder' => $strings['search_placeholder'] ?? '',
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
					'strings'      => $strings,
				)
			);
		} else {
			printf( '<p>%s</p>', esc_html( $strings['no_results'] ?? '' ) );
		}
		echo '</div>';

		$this->load_template( 'page-footer', array() );

		wp_reset_postdata();
	}

	public function render_table_headers(): void {
		$this->load_template(
			'table-headers',
			array(
				'columns' => $this->constants_class::admin_list_columns(),
			)
		);
	}

	public function render_table_row( \WP_Post $post ): void {
		$snapshot = $this->decode_list_snapshot( $post );
		$columns  = $this->constants_class::admin_list_columns();
		$data     = array();

		foreach ( array_keys( $columns ) as $column_id ) {
			$data[ $column_id ] = $this->constants_class::list_column_cell( $column_id, $post, $snapshot );
		}

		$this->load_template(
			'table-row',
			array(
				'post'    => $post,
				'columns' => $columns,
				'data'    => $data,
			)
		);
	}

	/**
	 * @param array<string, mixed> $args
	 */
	protected function load_template( string $template, array $args = array() ): void {
		$this->template_renderer->render( $template, $args );
	}

	protected function get_post_type(): string {
		return $this->constants_class::POST_TYPE;
	}

	protected function get_page_slug(): string {
		return $this->constants_class::admin_list_page_slug();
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

	/**
	 * @return array<string, mixed>
	 */
	protected function decode_list_snapshot( \WP_Post $post ): array {
		$raw = (string) $post->post_excerpt;
		if ( '' === $raw ) {
			return array();
		}

		$decoded = json_decode( $raw, true );
		return is_array( $decoded ) ? $decoded : array();
	}
}