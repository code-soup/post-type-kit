<?php
/**
 * Post type registration helper tests.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;
use CodeSoup\PostTypeKit\Post_Type;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Constants;
use CodeSoup\PostTypeKit\Traits\Default_Entity_Constants;
use PHPUnit\Framework\TestCase;

final class PostTypeTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( '__' )->returnArg( 1 );
		Functions\when( 'sanitize_key' )->returnArg( 1 );
		Post_Type::reset_scheduled_for_tests();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		Post_Type::reset_scheduled_for_tests();
		parent::tearDown();
	}

	public function test_build_args_applies_private_cpt_defaults(): void {
		$args = Post_Type::build_args( Book_Constants::class );

		$this->assertFalse( $args['public'] );
		$this->assertTrue( $args['show_ui'] );
		$this->assertFalse( $args['show_in_rest'] );
		$this->assertSame( array( 'title' ), $args['supports'] );
		$this->assertSame( 'Books', $args['label'] );
		$this->assertStringContainsString( 'codesoup-post-type-kit', (string) $args['description'] );
		$this->assertSame( 'acme_book', $args['capability_type'] );
		$this->assertTrue( $args['map_meta_cap'] );
		$this->assertArrayNotHasKey( 'capabilities', $args );
	}

	public function test_build_args_sets_capability_type_from_constants_and_merges_extra_capabilities(): void {
		$constants = new class() implements Entity_Constants_Interface {
			use Default_Entity_Constants;

			public const POST_TYPE = 'kit_widget';

			public static function searchable_meta_map(): array {
				return array();
			}

			public static function list_snapshot_keys(): array {
				return array();
			}

			public static function get_labels(): array {
				return array(
					'post_type_singular' => 'Widget',
					'post_type_plural'   => 'Widgets',
				);
			}

			public static function post_type_capability_type(): string|array {
				return array( 'kit_widget', 'kit_widgets' );
			}

			public static function post_type_extra_capabilities(): array {
				return array(
					'publish_kit_widgets' => 'publish_kit_widgets',
				);
			}
		};

		$args = Post_Type::build_args(
			$constants::class,
			array(
				'capabilities' => array(
					'delete_kit_widgets' => 'delete_kit_widgets',
				),
			)
		);

		$this->assertSame( array( 'kit_widget', 'kit_widgets' ), $args['capability_type'] );
		$this->assertEquals(
			array(
				'delete_kit_widgets'  => 'delete_kit_widgets',
				'publish_kit_widgets' => 'publish_kit_widgets',
			),
			$args['capabilities']
		);
	}

	public function test_trait_derives_list_and_edit_capabilities_from_post_type_slug(): void {
		$this->assertSame( 'edit_acme_books', Book_Constants::capability_edit_posts() );
		$this->assertSame( 'delete_acme_books', Book_Constants::capability_delete_posts() );
		$this->assertSame( Book_Constants::capability_edit_posts(), Book_Constants::capability_list_posts() );
	}

	public function test_build_args_merges_constants_post_type_args_and_overrides(): void {
		$constants = new class() implements Entity_Constants_Interface {
			use Default_Entity_Constants;

			public const POST_TYPE = 'kit_test_cpt';

			public static function searchable_meta_map(): array {
				return array();
			}

			public static function list_snapshot_keys(): array {
				return array();
			}

			public static function get_labels(): array {
				return array(
					'post_type_singular' => 'Widget',
					'post_type_plural'   => 'Widgets',
				);
			}

			public static function post_type_args(): array {
				return array(
					'menu_position' => 42,
					'supports'      => array( 'title', 'editor' ),
				);
			}
		};

		$args = Post_Type::build_args(
			$constants::class,
			array(
				'show_in_menu' => 'tools.php',
				'menu_icon'    => 'dashicons-admin-generic',
			)
		);

		$this->assertSame( 42, $args['menu_position'] );
		$this->assertSame( 'tools.php', $args['show_in_menu'] );
		$this->assertSame( 'dashicons-admin-generic', $args['menu_icon'] );
		$this->assertSame( array( 'title', 'editor' ), $args['supports'] );
	}

	public function test_build_labels_from_get_labels_and_constants_partial(): void {
		$labels = Post_Type::build_labels(
			array(
				'post_type_singular' => 'Book',
				'post_type_plural'   => 'Books',
			)
		);

		$this->assertSame( 'Books', $labels['name'] );
		$this->assertSame( 'Book', $labels['singular_name'] );
		$this->assertStringContainsString( 'Book', $labels['add_new_item'] );

		$args = Post_Type::build_args(
			Book_Constants::class,
			array(
				'labels' => array(
					'menu_name' => 'Library',
				),
			)
		);

		$this->assertSame( 'Library', $args['labels']['menu_name'] );
		$this->assertSame( 'Books', $args['labels']['name'] );
	}

	public function test_register_now_calls_register_post_type(): void {
		$captured = array();
		Functions\when( 'register_post_type' )->alias(
			static function ( string $post_type, array $args ) use ( &$captured ): void {
				$captured = array(
					'post_type' => $post_type,
					'args'      => $args,
				);
			}
		);

		Post_Type::register_now( Book_Constants::class, array( 'show_in_menu' => false ) );

		$this->assertSame( 'acme_book', $captured['post_type'] );
		$this->assertFalse( $captured['args']['show_in_menu'] );
	}
}