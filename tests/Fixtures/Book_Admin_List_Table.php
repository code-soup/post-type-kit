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
		parent::__construct( $plugin, Custom_List_Book_Constants::class, $template_renderer );
	}

	protected function get_query_args( int $paged, int $per_page ): array {
		return array(
			'post_type'      => $this->get_post_type(),
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'post_status'    => 'any',
		);
	}
}