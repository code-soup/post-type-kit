<?php
/**
 * List table test double.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests\Fixtures;

use CodeSoup\PostTypeKit\Admin\Abstract_Entity_Admin_List_Table;
use CodeSoup\PostTypeKit\Contracts\Admin_List_Template_Renderer_Interface;
use CodeSoup\PostTypeKit\Contracts\Plugin_Context_Interface;

class Book_Admin_List_Table extends Abstract_Entity_Admin_List_Table {

	public function __construct(
		Plugin_Context_Interface $plugin,
		?Admin_List_Template_Renderer_Interface $template_renderer = null,
	) {
		parent::__construct( $plugin, $template_renderer );
	}

	protected function get_post_type(): string {
		return Book_Constants::POST_TYPE;
	}

	protected function get_page_title(): string {
		return Book_Constants::get_labels()['post_type_plural'];
	}

	protected function get_page_slug(): string {
		return Custom_List_Book_Constants::admin_list_page_slug();
	}

	protected function get_search_placeholder(): string {
		return 'Search books';
	}

	protected function get_no_results_message(): string {
		return 'No books found.';
	}

	protected function get_table_columns(): array {
		return array(
			'title' => 'Title',
		);
	}

	protected function get_query_args( int $paged, int $per_page ): array {
		return array(
			'post_type'      => $this->get_post_type(),
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'post_status'    => 'any',
		);
	}

	protected function get_row_data( \WP_Post $post ): array {
		return array(
			'title' => esc_html( $post->post_title ),
		);
	}
}