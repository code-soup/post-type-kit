<?php
/**
 * Abstract_Entity_Admin_List_Table tests.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests\Admin;

use Brain\Monkey;
use Brain\Monkey\Functions;
use CodeSoup\PostTypeKit\Contracts\Admin_List_Template_Renderer_Interface;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Admin_List_Table;
use CodeSoup\PostTypeKit\Tests\Support\Test_Plugin_Context;
use PHPUnit\Framework\TestCase;
use WP_Post;
use WP_Query;

final class AdminListTableTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'trailingslashit' )->alias( static fn( $p ) => rtrim( (string) $p, '/' ) . '/' );
		Functions\when( 'admin_url' )->alias(
			static fn( $path = '' ) => 'http://example.com/wp-admin/' . ltrim( (string) $path, '/' )
		);
		Functions\when( 'sanitize_file_name' )->returnArg( 1 );
		Functions\when( 'get_edit_post_link' )->justReturn( 'http://example.com/wp-admin/post.php?post=1&action=edit' );
		Functions\when( 'esc_html' )->returnArg( 1 );
		Functions\when( 'esc_url' )->returnArg( 1 );
		Functions\when( 'esc_attr' )->returnArg( 1 );
		Functions\when( 'wp_kses_post' )->returnArg( 1 );
		Functions\when( 'wp_reset_postdata' )->justReturn( null );
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'absint' )->alias( static fn( $v ) => (int) $v );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_table_partials_render(): void {
		$table = new Book_Admin_List_Table(
			new Test_Plugin_Context( dirname( __DIR__, 2 ) )
		);

		ob_start();
		$table->render_table_headers();
		$headers = (string) ob_get_clean();
		$this->assertStringContainsString( '<th', $headers );

		$post            = new WP_Post();
		$post->post_title = 'River';
		ob_start();
		$table->render_table_row( $post );
		$row = (string) ob_get_clean();
		$this->assertStringContainsString( 'River', $row );
	}

	public function test_render_no_results_branch(): void {
		$renderer = new class() implements Admin_List_Template_Renderer_Interface {
			public function render( string $template, array $args = array() ): void {
			}
		};

		$table = new Book_Admin_List_Table(
			new Test_Plugin_Context( dirname( __DIR__, 2 ) ),
			$renderer
		);

		ob_start();
		$table->render();
		$html = (string) ob_get_clean();
		$this->assertStringContainsString( 'No books found', $html );
	}

	public function test_create_query_returns_wp_query_instance(): void {
		$table = new Book_Admin_List_Table(
			new Test_Plugin_Context( dirname( __DIR__, 2 ) )
		);

		$method = new \ReflectionMethod( $table, 'create_query' );
		$method->setAccessible( true );
		$query = $method->invoke( $table, array( 'post_type' => 'acme_book' ) );

		$this->assertInstanceOf( WP_Query::class, $query );
	}

	public function test_get_current_page_reads_paged_query_var(): void {
		$_GET['paged'] = '3';
		$table          = new Book_Admin_List_Table(
			new Test_Plugin_Context( dirname( __DIR__, 2 ) )
		);

		$method = new \ReflectionMethod( $table, 'get_current_page' );
		$method->setAccessible( true );
		$this->assertSame( 3, $method->invoke( $table ) );
		unset( $_GET['paged'] );
	}
}