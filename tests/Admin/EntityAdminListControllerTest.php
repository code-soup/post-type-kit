<?php
/**
 * Entity_Admin_List_Controller tests.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests\Admin;

use Brain\Monkey;
use Brain\Monkey\Functions;
use CodeSoup\PostTypeKit\Admin\Admin_List_Config;
use CodeSoup\PostTypeKit\Admin\Entity_Admin_List_Controller;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Admin_List_Table;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Constants;
use CodeSoup\PostTypeKit\Tests\Fixtures\Custom_List_Book_Constants;
use CodeSoup\PostTypeKit\Tests\Support\Test_Plugin_Context;
use PHPUnit\Framework\TestCase;
use WP_Screen;

final class EntityAdminListControllerTest extends TestCase {

	private string $plugin_root;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->plugin_root = dirname( __DIR__, 2 );
		Functions\when( 'sanitize_key' )->returnArg( 1 );
		Functions\when( 'trailingslashit' )->alias( static fn( $p ) => rtrim( (string) $p, '/' ) . '/' );
		Functions\when( 'admin_url' )->alias( static fn( $path = '' ) => 'http://example.com/wp-admin/' . ltrim( (string) $path, '/' ) );
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'esc_html' )->returnArg( 1 );
		Functions\when( 'sanitize_file_name' )->returnArg( 1 );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	private function make_controller(
		string $constants_class = Custom_List_Book_Constants::class
	): Entity_Admin_List_Controller {
		$plugin = new Test_Plugin_Context( $this->plugin_root );
		$table  = new Book_Admin_List_Table( $plugin );

		return new Entity_Admin_List_Controller( $constants_class, $table );
	}

	public function test_register_skips_for_wordpress_mode(): void {
		$controller = $this->make_controller( Book_Constants::class );
		$controller->register_hooks();
		$this->assertTrue( true );
	}

	public function test_register_admin_menu_submenu_when_capable(): void {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\expect( 'add_submenu_page' )->once();
		Functions\expect( 'remove_submenu_page' )->once();

		$controller = $this->make_controller();
		$controller->register_admin_menu();
		$this->addToAssertionCount( 1 );
	}

	public function test_register_admin_menu_skips_without_capability(): void {
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'add_submenu_page' )->never();

		$controller = $this->make_controller();
		$controller->register_admin_menu();
		$this->addToAssertionCount( 1 );
	}

	public function test_top_level_menu_registration(): void {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\expect( 'add_menu_page' )->once();
		Functions\expect( 'remove_submenu_page' )->once();

		$constants = new class() extends Custom_List_Book_Constants {
			public static function admin_list_menu_config(): array {
				return array_merge(
					parent::admin_list_menu_config(),
					array(
						'parent_slug' => null,
					)
				);
			}
		};

		$plugin     = new Test_Plugin_Context( $this->plugin_root );
		$table      = new Book_Admin_List_Table( $plugin );
		$config     = Admin_List_Config::from_constants_class( $constants::class );
		$controller = new Entity_Admin_List_Controller( $constants::class, $table, $config );
		$controller->register_admin_menu();
		$this->addToAssertionCount( 1 );
	}

	public function test_hide_core_list_menu(): void {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\expect( 'remove_menu_page' )->once();

		$controller = $this->make_controller();
		$controller->hide_core_list_menu();
		$this->addToAssertionCount( 1 );
	}

	public function test_hide_core_list_menu_skips_without_capability(): void {
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'remove_menu_page' )->never();

		$this->make_controller()->hide_core_list_menu();
		$this->addToAssertionCount( 1 );
	}

	public function test_render_list_page_denies_without_cap(): void {
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'wp_die' )->once()->andThrow( new \RuntimeException( 'wp_die' ) );

		$controller = $this->make_controller();

		$this->expectException( \RuntimeException::class );
		$controller->render_list_page();
	}

	public function test_redirect_skips_wrong_screen(): void {
		$screen     = new WP_Screen();
		$screen->id = 'edit-post';
		Functions\when( 'get_current_screen' )->justReturn( $screen );

		$this->make_controller()->redirect_core_list_screen();
		$this->addToAssertionCount( 1 );
	}

	public function test_redirect_skips_without_cap(): void {
		$screen     = new WP_Screen();
		$screen->id = 'edit-acme_book';
		Functions\when( 'get_current_screen' )->justReturn( $screen );
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'wp_safe_redirect' )->never();

		$this->make_controller()->redirect_core_list_screen();
		$this->addToAssertionCount( 1 );
	}

	public function test_redirect_when_capable(): void {
		$screen     = new WP_Screen();
		$screen->id = 'edit-acme_book';
		Functions\when( 'get_current_screen' )->justReturn( $screen );
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\expect( 'wp_safe_redirect' )->once();
		Functions\expect( 'exit' )->once()->andThrow( new \RuntimeException( 'exit' ) );

		$this->expectException( \RuntimeException::class );
		$this->make_controller()->redirect_core_list_screen();
	}

	public function test_shell_menu_redirect_denies_without_cap(): void {
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'wp_die' )->once()->andThrow( new \RuntimeException( 'wp_die' ) );

		$constants = new class() extends Custom_List_Book_Constants {
			public static function admin_list_menu_config(): array {
				return array_merge(
					parent::admin_list_menu_config(),
					array(
						'redirect_from' => 'plugin-dashboard',
					)
				);
			}
		};

		$this->expectException( \RuntimeException::class );
		$this->make_controller( $constants::class )->redirect_shell_menu_page();
	}

	public function test_shell_menu_redirect_when_capable(): void {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\expect( 'wp_safe_redirect' )->once();
		Functions\expect( 'exit' )->once()->andThrow( new \RuntimeException( 'exit' ) );

		$constants = new class() extends Custom_List_Book_Constants {
			public static function admin_list_menu_config(): array {
				return array_merge(
					parent::admin_list_menu_config(),
					array(
						'redirect_from' => 'plugin-dashboard',
					)
				);
			}
		};

		$this->expectException( \RuntimeException::class );
		$this->make_controller( $constants::class )->redirect_shell_menu_page();
	}

	public function test_filter_parent_file_skips_other_post_types(): void {
		$screen            = new WP_Screen();
		$screen->post_type = 'page';
		Functions\when( 'get_current_screen' )->justReturn( $screen );

		$controller = $this->make_controller();
		$this->assertSame( 'index.php', $controller->filter_parent_file( 'index.php' ) );
		$this->assertSame(
			'edit.php',
			$controller->filter_submenu_file( 'edit.php', 'index.php' )
		);
	}

	public function test_register_hooks_no_page_slug_is_noop(): void {
		$constants = new class() extends Custom_List_Book_Constants {
			public static function admin_list_menu_config(): array {
				return array_merge(
					parent::admin_list_menu_config(),
					array(
						'page_slug' => '',
					)
				);
			}
		};

		$plugin = new Test_Plugin_Context( $this->plugin_root );
		$table  = new Book_Admin_List_Table( $plugin );
		$ctrl   = new Entity_Admin_List_Controller( $constants::class, $table );
		$ctrl->register_hooks();
		$this->addToAssertionCount( 1 );
	}

	public function test_menu_highlight_filters(): void {
		$screen            = new WP_Screen();
		$screen->post_type = Custom_List_Book_Constants::POST_TYPE;

		Functions\when( 'get_current_screen' )->justReturn( $screen );

		$controller = $this->make_controller();
		$this->assertSame(
			'options-general.php',
			$controller->filter_parent_file( 'index.php' )
		);
		$this->assertSame(
			'post-type-kit-test-books',
			$controller->filter_submenu_file( null, 'options-general.php' )
		);
	}

	public function test_render_list_page_renders_table_when_allowed(): void {
		Functions\when( 'current_user_can' )->justReturn( true );

		$plugin = new Test_Plugin_Context( $this->plugin_root );
		$table  = new class( $plugin ) extends Book_Admin_List_Table {
			public bool $rendered = false;

			public function render(): void {
				$this->rendered = true;
				echo '<div id="rendered"></div>';
			}
		};

		$controller = new Entity_Admin_List_Controller(
			Custom_List_Book_Constants::class,
			$table
		);

		ob_start();
		$controller->render_list_page();
		$html = (string) ob_get_clean();

		$this->assertTrue( $table->rendered );
		$this->assertStringContainsString( 'rendered', $html );
	}

	public function test_register_hooks_omits_hide_action_when_not_hiding_core_menu(): void {
		$constants = new class() extends Custom_List_Book_Constants {
			public static function admin_list_menu_config(): array {
				return array_merge(
					parent::admin_list_menu_config(),
					array(
						'hide_core_menu' => false,
					)
				);
			}
		};

		$hide_registered = false;
		Functions\when( 'add_action' )->alias(
			static function ( string $hook, $callback, int $priority = 10 ) use ( &$hide_registered ): void {
				if ( 'admin_menu' === $hook && 999 === $priority && is_array( $callback ) && 'hide_core_list_menu' === ( $callback[1] ?? '' ) ) {
					$hide_registered = true;
				}
			}
		);

		$plugin = new Test_Plugin_Context( $this->plugin_root );
		$table  = new Book_Admin_List_Table( $plugin );
		$ctrl   = new Entity_Admin_List_Controller( $constants::class, $table );
		$ctrl->register_hooks();

		$this->assertFalse( $hide_registered );
	}

	public function test_top_level_menu_highlight_on_post_type_screen(): void {
		$constants = new class() extends Custom_List_Book_Constants {
			public static function admin_list_menu_config(): array {
				return array_merge(
					parent::admin_list_menu_config(),
					array(
						'parent_slug' => null,
						'page_slug'   => 'post-type-kit-test-books-top',
					)
				);
			}
		};

		$screen            = new WP_Screen();
		$screen->post_type = Custom_List_Book_Constants::POST_TYPE;

		Functions\when( 'get_current_screen' )->justReturn( $screen );

		$plugin     = new Test_Plugin_Context( $this->plugin_root );
		$table      = new Book_Admin_List_Table( $plugin );
		$config     = Admin_List_Config::from_constants_class( $constants::class );
		$controller = new Entity_Admin_List_Controller( $constants::class, $table, $config );

		$this->assertSame(
			'post-type-kit-test-books-top',
			$controller->filter_parent_file( 'edit.php' )
		);
		$this->assertSame(
			'post-type-kit-test-books-top',
			$controller->filter_submenu_file( null, 'post-type-kit-test-books-top' )
		);
	}

	public function test_register_hooks_attaches_wordpress_hooks_on_custom_mode(): void {
		Functions\expect( 'add_action' )->atLeast()->once();
		Functions\expect( 'add_filter' )->atLeast()->once();

		$this->make_controller()->register_hooks();
		$this->addToAssertionCount( 1 );
	}
}