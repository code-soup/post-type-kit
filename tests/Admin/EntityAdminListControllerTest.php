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
use CodeSoup\PostTypeKit\Admin\Admin_List_Mode;
use CodeSoup\PostTypeKit\Admin\Entity_Admin_List_Controller;
use CodeSoup\PostTypeKit\Support\Simple_Hook_Registrar;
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
		$hooks  = new Simple_Hook_Registrar();

		return new Entity_Admin_List_Controller( $hooks, $plugin, $constants_class, $table );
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

		$constants = new class() extends Custom_List_Book_Constants {
			public static function admin_list_menu_parent_slug(): ?string {
				return null;
			}
		};

		$plugin     = new Test_Plugin_Context( $this->plugin_root );
		$table      = new Book_Admin_List_Table( $plugin );
		$hooks      = new Simple_Hook_Registrar();
		$config     = Admin_List_Config::from_constants_class( $constants::class );
		$controller = new Entity_Admin_List_Controller( $hooks, $plugin, $constants::class, $table, $config );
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

	public function test_redirect_core_list_when_screen_matches(): void {
		$screen            = new WP_Screen();
		$screen->id        = 'edit-acme_book';
		Functions\when( 'get_current_screen' )->justReturn( $screen );
		Functions\when( 'current_user_can' )->justReturn( true );

		$redirected = false;
		Functions\when( 'wp_safe_redirect' )->alias(
			static function ( $url ) use ( &$redirected ) {
				$redirected = $url;
				throw new \RuntimeException( 'redirect' );
			}
		);

		$controller = $this->make_controller();
		try {
			$controller->redirect_core_list_screen();
		} catch ( \RuntimeException $e ) {
			$this->assertSame( 'redirect', $e->getMessage() );
		}

		$this->assertNotFalse( $redirected );
	}

	public function test_redirect_skips_when_user_lacks_list_capability(): void {
		$screen            = new WP_Screen();
		$screen->id        = 'edit-acme_book';
		Functions\when( 'get_current_screen' )->justReturn( $screen );
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'wp_safe_redirect' )->never();

		$this->make_controller()->redirect_core_list_screen();
		$this->addToAssertionCount( 1 );
	}

	public function test_redirect_ignored_for_other_screens(): void {
		Functions\when( 'get_current_screen' )->justReturn( null );
		Functions\expect( 'wp_safe_redirect' )->never();

		$controller = $this->make_controller();
		$controller->redirect_core_list_screen();
		$this->addToAssertionCount( 1 );
	}

	public function test_filter_menus_leave_defaults_when_not_on_post_screen(): void {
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
			public static function admin_list_page_slug(): string {
				return '';
			}
		};

		$hooks  = new Simple_Hook_Registrar();
		$plugin = new Test_Plugin_Context( $this->plugin_root );
		$table  = new Book_Admin_List_Table( $plugin );
		$ctrl   = new Entity_Admin_List_Controller( $hooks, $plugin, $constants::class, $table );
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
			new Simple_Hook_Registrar(),
			$plugin,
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
			public static function admin_list_hide_wordpress_menu(): bool {
				return false;
			}
		};

		$hooks  = new Simple_Hook_Registrar();
		$plugin = new Test_Plugin_Context( $this->plugin_root );
		$table  = new Book_Admin_List_Table( $plugin );
		$ctrl   = new Entity_Admin_List_Controller( $hooks, $plugin, $constants::class, $table );
		$ctrl->register_hooks();

		$queue = $this->get_hook_queue( $hooks );
		$hide = array_filter(
			$queue,
			static fn( array $item ): bool => is_array( $item['callback'] )
				&& 'hide_core_list_menu' === ( $item['callback'][1] ?? '' )
		);
		$this->assertSame( array(), array_values( $hide ) );
	}

	public function test_register_hooks_top_level_skips_submenu_highlight_filters(): void {
		$constants = new class() extends Custom_List_Book_Constants {
			public static function admin_list_menu_parent_slug(): ?string {
				return null;
			}
		};

		$hooks  = new Simple_Hook_Registrar();
		$plugin = new Test_Plugin_Context( $this->plugin_root );
		$table  = new Book_Admin_List_Table( $plugin );
		$ctrl   = new Entity_Admin_List_Controller( $hooks, $plugin, $constants::class, $table );
		$ctrl->register_hooks();

		$queue   = $this->get_hook_queue( $hooks );
		$filters = array_column( $queue, 'hook' );
		$this->assertNotContains( 'parent_file', $filters );
		$this->assertNotContains( 'submenu_file', $filters );
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	private function get_hook_queue( Simple_Hook_Registrar $hooks ): array {
		$prop = new \ReflectionProperty( Simple_Hook_Registrar::class, 'queue' );
		$prop->setAccessible( true );

		/** @var list<array<string, mixed>> */
		return $prop->getValue( $hooks );
	}

	public function test_hooks_queue_on_custom_mode(): void {
		$plugin     = new Test_Plugin_Context( $this->plugin_root );
		$table      = new Book_Admin_List_Table( $plugin );
		$hooks      = new Simple_Hook_Registrar();
		$controller = new Entity_Admin_List_Controller(
			$hooks,
			$plugin,
			Custom_List_Book_Constants::class,
			$table
		);
		$controller->register_hooks();
		$hooks->register();
		$this->assertTrue( true );
	}
}