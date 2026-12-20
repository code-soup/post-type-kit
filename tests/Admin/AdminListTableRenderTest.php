<?php
/**
 * Full render path for admin list tables.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests\Admin;

use Brain\Monkey;
use Brain\Monkey\Functions;
use CodeSoup\PostTypeKit\Admin\Abstract_Entity_Admin_List_Table;
use CodeSoup\PostTypeKit\Contracts\Plugin_Context_Interface;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Admin_List_Table;
use CodeSoup\PostTypeKit\Tests\Support\Test_Plugin_Context;
use PHPUnit\Framework\TestCase;
use WP_Post;
use WP_Query;

final class AdminListTableRenderTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'trailingslashit' )->alias( static fn( $p ) => rtrim( (string) $p, '/' ) . '/' );
		Functions\when( 'admin_url' )->alias(
			static fn( $path = '' ) => 'http://example.com/wp-admin/' . ltrim( (string) $path, '/' )
		);
		Functions\when( 'esc_html' )->returnArg( 1 );
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'esc_html_e' )->returnArg( 1 );
		Functions\when( 'esc_url' )->returnArg( 1 );
		Functions\when( 'esc_attr' )->returnArg( 1 );
		Functions\when( 'wp_kses_post' )->returnArg( 1 );
		Functions\when( 'wp_reset_postdata' )->justReturn( null );
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'sanitize_file_name' )->returnArg( 1 );
		Functions\when( 'add_query_arg' )->returnArg( 1 );
		Functions\when( 'paginate_links' )->justReturn( '<span class="page-numbers">1</span>' );
		Functions\when( 'absint' )->alias( static fn( $v ) => (int) $v );
		Functions\when( 'get_edit_post_link' )->justReturn( 'http://example.com/wp-admin/post.php?post=1&action=edit' );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_render_with_posts_and_pagination(): void {
		$post            = new WP_Post();
		$post->ID        = 1;
		$post->post_title = 'Book One';

		$query_mock = \Mockery::mock( WP_Query::class );
		$query_mock->shouldReceive( 'have_posts' )->andReturn( true, true, false );
		$query_mock->shouldReceive( 'the_post' )->once();
		$query_mock->max_num_pages = 2;

		Functions\when( 'get_post' )->justReturn( $post );

		$table = new class( new Test_Plugin_Context( dirname( __DIR__, 2 ) ) ) extends Book_Admin_List_Table {
			private WP_Query $injected;

			public function inject_query( WP_Query $query ): void {
				$this->injected = $query;
			}

			protected function create_query( array $args ): WP_Query {
				unset( $args );
				return $this->injected;
			}
		};

		$table->inject_query( $query_mock );

		ob_start();
		$table->render();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Book One', $html );
		$this->assertStringContainsString( 'post-type-kit-admin-list-pagination', $html );
	}
}