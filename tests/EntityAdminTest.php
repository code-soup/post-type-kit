<?php
/**
 * Abstract_Entity_Admin tests.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use CodeSoup\PostTypeKit\Abstract_Entity;
use CodeSoup\PostTypeKit\Abstract_Entity_Admin;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Constants;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Entity;
use CodeSoup\PostTypeKit\Tests\Support\Test_Plugin_Context;
use CodeSoup\MetaboxSchema\Validator;
use PHPUnit\Framework\TestCase;
use WP_Post;
use WP_Screen;

final class EntityAdminTest extends TestCase {

	private Abstract_Entity_Admin $admin;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'sanitize_key' )->returnArg();
		Functions\when( 'sanitize_html_class' )->returnArg();
		Functions\when( 'sanitize_title' )->returnArg();
		Functions\when( '__' )->returnArg();
		Functions\when( 'esc_html__' )->returnArg();
		Functions\when( 'esc_html' )->returnArg();
		Functions\when( 'wp_kses_post' )->returnArg();
		Functions\when( 'wp_json_encode' )->alias( static fn( $d ) => json_encode( $d ) );
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'wp_verify_nonce' )->justReturn( true );
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'add_query_arg' )->returnArg( 1 );
		Functions\when( 'remove_query_arg' )->returnArg( 1 );
		Functions\when( 'add_filter' )->returnArg();

		$this->admin = new class( new Test_Plugin_Context( dirname( __DIR__ ) ) ) extends Abstract_Entity_Admin {
			protected function get_entity_name(): string {
				return 'book';
			}

			protected function get_constants_class(): string {
				return Book_Constants::class;
			}

			protected function get_entity_class(): string {
				return Book_Entity::class;
			}

			protected function get_metabox_schema(): array {
				return array(
					'title' => array(
						'type'       => 'text',
						'label'      => 'Title',
						'validation' => array(
							'required' => true,
						),
					),
				);
			}

			protected function build_entity_from_validated( array $validated, array $postarr ): Abstract_Entity {
				unset( $postarr );
				return Book_Entity::from_array( $validated );
			}
		};
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_register_meta_box_strips_slug_and_adds_main_box(): void {
		Functions\expect( 'remove_meta_box' )->once();
		Functions\expect( 'add_meta_box' )->once();

		$this->admin->register_meta_boxes();
		$this->addToAssertionCount( 1 );
	}

	public function test_validate_before_save_skips_without_nonce(): void {
		Functions\when( 'wp_verify_nonce' )->justReturn( false );
		$data = array(
			'post_type' => Book_Constants::POST_TYPE,
		);
		$result = $this->admin->validate_before_save( $data, $data );
		$this->assertSame( $data, $result );
	}

	public function test_validate_before_save_writes_json_on_success(): void {
		$_POST['post_type_kit_book_meta_nonce'] = 'n';
		$_POST['post_type_kit_book']            = array( 'title' => 'Valid title', 'isbn' => '1', 'status' => 'draft' );

		$data = array(
			'post_type'   => Book_Constants::POST_TYPE,
			'post_title'  => '',
			'post_status' => 'publish',
		);

		$result = $this->admin->validate_before_save( $data, array( 'ID' => 0 ) );
		$this->assertStringContainsString( 'Valid title', $result['post_content'] );
		$this->assertNotEmpty( $result['post_excerpt'] );

		unset( $_POST['post_type_kit_book_meta_nonce'], $_POST['post_type_kit_book'] );
	}

	public function test_validation_failure_sets_draft_and_transient(): void {
		$_POST['post_type_kit_book_meta_nonce'] = 'n';
		$_POST['post_type_kit_book']            = array( 'title' => '', 'isbn' => '', 'status' => 'draft' );

		Functions\when( 'set_transient' )->justReturn( true );

		$data   = array(
			'post_type'  => Book_Constants::POST_TYPE,
			'post_title' => 'Auto Draft',
		);
		$result = $this->admin->validate_before_save( $data, array( 'ID' => 12 ) );
		$this->assertSame( 'draft', $result['post_status'] );

		unset( $_POST['post_type_kit_book_meta_nonce'], $_POST['post_type_kit_book'] );
	}

	public function test_admin_notices_and_body_class(): void {
		$screen            = new WP_Screen();
		$screen->post_type = Book_Constants::POST_TYPE;
		$screen->id        = Book_Constants::POST_TYPE;
		Functions\when( 'get_current_screen' )->justReturn( $screen );
		Functions\when( 'get_transient' )->justReturn( array( 'title' => 'bad' ) );
		Functions\when( 'delete_transient' )->justReturn( true );

		$_GET['post_type_kit_validation_failed'] = '1';
		$_GET['post']                       = '5';

		ob_start();
		$this->admin->display_admin_notices();
		$notice = (string) ob_get_clean();
		$this->assertStringContainsString( 'Validation failed', $notice );

		$classes = $this->admin->add_body_class( 'foo' );
		$this->assertStringContainsString( 'post-type-kit-book', $classes );

		unset( $_GET['post_type_kit_validation_failed'], $_GET['post'] );
	}

	public function test_sync_searchable_meta_skips_autosave(): void {
		if ( ! defined( 'DOING_AUTOSAVE' ) ) {
			define( 'DOING_AUTOSAVE', true );
		}

		$post            = new WP_Post();
		$post->post_type = Book_Constants::POST_TYPE;
		$post->post_content = '{"schema_version":1,"title":"T","isbn":"9","status":"draft"}';

		$this->admin->sync_searchable_meta_on_save( 1, $post, false );
		$this->assertTrue( true );
	}
}