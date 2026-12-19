<?php
/**
 * Abstract_Entity tests.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests;

use Brain\Monkey;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Entity;
use PHPUnit\Framework\TestCase;

final class EntityTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_to_array_includes_schema_version(): void {
		Monkey\Functions\when( 'wp_json_encode' )->alias( static fn( $data ) => json_encode( $data ) );
		Monkey\Functions\when( 'sanitize_text_field' )->returnArg();
		Monkey\Functions\when( 'sanitize_key' )->returnArg();
		Monkey\Functions\when( '__' )->returnArg();

		$book = Book_Entity::from_array(
			array(
				'title'  => 'River Town',
				'isbn'   => '978-0',
				'status' => 'publish',
			)
		);

		$payload = $book->to_array();

		$this->assertSame( 1, $payload['schema_version'] );
		$this->assertSame( 'River Town', $payload['title'] );
	}

	public function test_list_snapshot_only_includes_configured_keys(): void {
		Monkey\Functions\when( 'sanitize_text_field' )->returnArg();
		Monkey\Functions\when( 'sanitize_key' )->returnArg();

		$book = Book_Entity::from_array(
			array(
				'title'  => 'Harbor',
				'isbn'   => '123',
				'status' => 'draft',
			)
		);

		$snapshot = $book->to_list_snapshot();

		$this->assertArrayHasKey( 'title', $snapshot );
		$this->assertArrayHasKey( 'status', $snapshot );
		$this->assertArrayNotHasKey( 'isbn', $snapshot );
	}

	public function test_from_post_for_list_prefers_excerpt(): void {
		Monkey\Functions\when( 'sanitize_text_field' )->returnArg();
		Monkey\Functions\when( 'sanitize_key' )->returnArg();

		$post                = new \WP_Post();
		$post->ID            = 42;
		$post->post_content  = (string) json_encode(
			array(
				'schema_version' => 1,
				'title'          => 'Full payload',
				'isbn'           => '999',
				'status'         => 'publish',
			)
		);
		$post->post_excerpt  = '{"title":"List only","status":"draft"}';

		$book = Book_Entity::from_post_for_list( $post );

		$this->assertSame( 'List only', $book->get_data()['title'] );
		$this->assertSame( 'draft', $book->get_data()['status'] );
	}

	public function test_from_post_handles_invalid_json(): void {
		Monkey\Functions\when( 'sanitize_text_field' )->returnArg();
		Monkey\Functions\when( 'sanitize_key' )->returnArg();

		$post               = new \WP_Post();
		$post->ID           = 1;
		$post->post_content = 'not-json';
		$book               = Book_Entity::from_post( $post );
		$this->assertSame( '', $book->get_data()['title'] );
	}

	public function test_decode_list_snapshot_returns_null_for_invalid(): void {
		$post              = new \WP_Post();
		$post->post_excerpt = '[]]bad';
		$this->assertNull( Book_Entity::decode_list_snapshot( $post ) );
	}

	public function test_json_encode_exception_on_failure(): void {
		Monkey\Functions\when( 'wp_json_encode' )->justReturn( false );
		Monkey\Functions\when( 'sanitize_text_field' )->returnArg();
		Monkey\Functions\when( 'sanitize_key' )->returnArg();

		$book = Book_Entity::from_array( array( 'title' => 'x', 'isbn' => '', 'status' => 'draft' ) );

		$this->expectException( \CodeSoup\PostTypeKit\Exception\Json_Encode_Exception::class );
		$book->to_json();
	}

	public function test_domain_validation_helpers(): void {
		Monkey\Functions\when( 'sanitize_text_field' )->returnArg();
		Monkey\Functions\when( 'sanitize_key' )->returnArg();
		Monkey\Functions\when( '__' )->returnArg();

		$book = Book_Entity::from_array( array( 'title' => '', 'isbn' => '', 'status' => 'draft' ) );
		$book->validate_domain();
		$this->assertTrue( $book->has_validation_errors() );
		$book->clear_domain_errors();
		$this->assertFalse( $book->has_validation_errors() );
	}
}