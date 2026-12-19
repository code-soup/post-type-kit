<?php
/**
 * Abstract_Entity_Repository tests.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use CodeSoup\PostTypeKit\Abstract_Entity;
use CodeSoup\PostTypeKit\Abstract_Entity_Repository;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Constants;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Entity;
use PHPUnit\Framework\TestCase;
use WP_Error;
use WP_Post;
use WP_Query;

final class RepositoryTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'sanitize_key' )->returnArg();
		Functions\when( 'sanitize_title' )->returnArg();
		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_json_encode' )->alias( static fn( $d ) => json_encode( $d ) );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	private function repository( ?WP_Query $query = null ): Abstract_Entity_Repository {
		return new class( $query ) extends Abstract_Entity_Repository {
			protected function get_entity_class(): string {
				return Book_Entity::class;
			}

			protected function get_constants_class(): string {
				return Book_Constants::class;
			}
		};
	}

	public function test_find_by_id_returns_null_for_missing_post(): void {
		Functions\when( 'get_post' )->justReturn( null );
		$this->assertNull( $this->repository()->find_by_id( 1 ) );
	}

	public function test_find_by_id_returns_null_for_wrong_post_type(): void {
		$post            = new WP_Post();
		$post->post_type = 'page';
		Functions\when( 'get_post' )->justReturn( $post );
		$this->assertNull( $this->repository()->find_by_id( 1 ) );
	}

	public function test_find_by_id_hydrates_entity(): void {
		$post              = new WP_Post();
		$post->ID          = 5;
		$post->post_type   = Book_Constants::POST_TYPE;
		$post->post_content = '{"schema_version":1,"title":"A","isbn":"","status":"draft"}';
		Functions\when( 'get_post' )->justReturn( $post );

		$entity = $this->repository()->find_by_id( 5 );
		$this->assertInstanceOf( Book_Entity::class, $entity );
	}

	public function test_find_for_list_uses_excerpt_first(): void {
		$post              = new WP_Post();
		$post->ID          = 2;
		$post->post_type   = Book_Constants::POST_TYPE;
		$post->post_excerpt = '{"title":"Snap","status":"publish"}';

		$query = \Mockery::mock( WP_Query::class );
		$query->shouldReceive( 'query' )->once()->andReturn( array( $post ) );

		$items = $this->repository( $query )->find_for_list();
		$this->assertCount( 1, $items );
		$this->assertSame( 'Snap', $items[0]->get_data()['title'] );
	}

	public function test_save_updates_existing_post(): void {
		$book = Book_Entity::from_array( array( 'title' => 'Save me', 'isbn' => '1', 'status' => 'draft' ) );
		$book->set_post_id( 9 );

		Functions\expect( 'wp_update_post' )->once()->andReturn( 9 );
		Functions\when( 'update_post_meta' )->justReturn( true );
		Functions\when( 'delete_post_meta' )->justReturn( true );

		$result = $this->repository()->save( $book );
		$this->assertSame( 9, $result );
	}

	public function test_save_inserts_new_post(): void {
		$book = Book_Entity::from_array( array( 'title' => 'New', 'isbn' => '1', 'status' => 'draft' ) );

		Functions\expect( 'wp_insert_post' )->once()->andReturn( 3 );
		Functions\when( 'update_post_meta' )->justReturn( true );

		$result = $this->repository()->save( $book );
		$this->assertSame( 3, $result );
		$this->assertSame( 3, $book->get_post_id() );
	}

	public function test_save_returns_wp_error(): void {
		$book = Book_Entity::from_array( array( 'title' => 'Err', 'isbn' => '', 'status' => 'draft' ) );
		$error = new WP_Error( 'fail', 'nope' );
		Functions\expect( 'wp_insert_post' )->once()->andReturn( $error );

		$result = $this->repository()->save( $book );
		$this->assertInstanceOf( WP_Error::class, $result );
	}

	public function test_remove_requires_matching_post_type(): void {
		Functions\when( 'get_post' )->justReturn( null );
		$this->assertFalse( $this->repository()->remove( 1 ) );
	}

	public function test_remove_deletes_post(): void {
		$post            = new WP_Post();
		$post->post_type = Book_Constants::POST_TYPE;
		Functions\when( 'get_post' )->justReturn( $post );
		Functions\when( 'wp_delete_post' )->justReturn( $post );

		$this->assertTrue( $this->repository()->remove( 4, true ) );
	}
}