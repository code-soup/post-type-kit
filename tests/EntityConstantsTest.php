<?php
/**
 * Entity constants trait defaults.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Constants;
use PHPUnit\Framework\TestCase;
use WP_Post;

final class EntityConstantsTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'esc_html' )->returnArg( 1 );
		Functions\when( 'esc_url' )->returnArg( 1 );
		Functions\when( 'get_edit_post_link' )->justReturn( 'http://example.com/edit' );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_list_column_cell_title_uses_edit_link(): void {
		$post            = new WP_Post();
		$post->ID        = 5;
		$post->post_title = 'Alpine';

		$html = Book_Constants::list_column_cell( 'title', $post, array( 'title' => 'Alpine' ) );

		$this->assertStringContainsString( 'http://example.com/edit', $html );
		$this->assertStringContainsString( 'Alpine', $html );
	}

	public function test_list_column_cell_reads_snapshot_field(): void {
		$post     = new WP_Post();
		$post->ID = 2;

		$cell = Book_Constants::list_column_cell( 'title', $post, array( 'title' => 'Snapshot title' ) );

		$this->assertStringContainsString( 'Snapshot title', $cell );
	}
}