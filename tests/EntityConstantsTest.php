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
use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Constants;
use CodeSoup\PostTypeKit\Traits\Default_Entity_Constants;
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

	public function test_package_admin_list_strings_use_literal_text_domain(): void {
		$domains = array();
		Functions\when( '__' )->alias(
			static function ( string $text, string $domain ) use ( &$domains ): string {
				$domains[] = $domain;
				return $text;
			}
		);

		$constants = new class() implements Entity_Constants_Interface {
			use Default_Entity_Constants;

			public const POST_TYPE = 'kit_item';

			public static function searchable_meta_map(): array {
				return array();
			}

			public static function list_snapshot_keys(): array {
				return array();
			}

			public static function get_labels(): array {
				return array(
					'post_type_singular' => 'Item',
					'post_type_plural'   => 'Items',
				);
			}
		};

		$constants::admin_list_strings();
		$constants::admin_list_columns();

		$this->assertNotEmpty( $domains );
		$this->assertContainsOnly( 'string', $domains );
		foreach ( $domains as $domain ) {
			$this->assertSame( 'codesoup-post-type-kit', $domain );
		}
	}

	public function test_list_column_cell_title_uses_edit_link(): void {
		$post             = new WP_Post();
		$post->ID         = 5;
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

	public function test_list_column_cell_uses_column_id_as_snapshot_key(): void {
		$post     = new WP_Post();
		$post->ID = 3;

		$cell = Book_Constants::list_column_cell( 'status', $post, array( 'status' => 'publish' ) );

		$this->assertSame( 'publish', $cell );
	}
}