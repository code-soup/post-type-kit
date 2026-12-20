<?php
/**
 * Default_Admin_List_Template_Renderer tests.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests\Admin;

use Brain\Monkey;
use Brain\Monkey\Functions;
use CodeSoup\PostTypeKit\Admin\Default_Admin_List_Template_Renderer;
use CodeSoup\PostTypeKit\Tests\Support\Test_Plugin_Context;
use PHPUnit\Framework\TestCase;

final class AdminListTemplateRendererTest extends TestCase {

	private string $plugin_root;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->plugin_root = dirname( __DIR__, 2 );
		Functions\when( 'trailingslashit' )->alias( static fn( $p ) => rtrim( (string) $p, '/' ) . '/' );
		Functions\when( 'sanitize_file_name' )->returnArg( 1 );
		Functions\when( 'esc_html' )->returnArg( 1 );
		Functions\when( 'esc_html_e' )->returnArg( 1 );
		Functions\when( 'esc_attr' )->returnArg( 1 );
		Functions\when( 'esc_url' )->returnArg( 1 );
		Functions\when( 'apply_filters' )->alias(
			static function ( string $tag, mixed $value, mixed ...$args ): mixed {
				unset( $tag, $args );
				return $value;
			}
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_renders_package_template(): void {
		$renderer = new Default_Admin_List_Template_Renderer(
			new Test_Plugin_Context( $this->plugin_root )
		);

		ob_start();
		$renderer->render(
			'page-header',
			array(
				'page_title'  => 'Books',
				'add_new_url' => 'http://example.com/new',
				'back_url'    => 'http://example.com/',
				'strings'     => array(
					'back_to_dashboard' => '← Dashboard',
					'add_new'           => 'Add New',
				),
			)
		);
		$output = (string) ob_get_clean();

		$this->assertStringContainsString( 'Books', $output );
		$this->assertStringContainsString( 'post-type-kit-admin-list-header', $output );
	}

	public function test_filter_short_circuits_template(): void {
		Functions\when( 'apply_filters' )->alias(
			static function ( $tag, $value ) {
				if ( 'post_type_kit_admin_list_render_template' === $tag ) {
					return '<div id="override">x</div>';
				}
				return $value;
			}
		);

		$renderer = new Default_Admin_List_Template_Renderer(
			new Test_Plugin_Context( $this->plugin_root )
		);

		ob_start();
		$renderer->render( 'page-header', array() );
		$output = (string) ob_get_clean();
		$this->assertStringContainsString( 'override', $output );
	}

	public function test_template_file_filter_can_point_to_readable_path(): void {
		$package_template = dirname( __DIR__, 2 ) . '/templates/admin-list/page-footer.php';
		Functions\when( 'apply_filters' )->alias(
			static function ( string $tag, mixed $value, mixed ...$args ) use ( $package_template ): mixed {
				unset( $args );
				if ( 'post_type_kit_admin_list_template_file' === $tag ) {
					return $package_template;
				}
				return $value;
			}
		);

		$renderer = new Default_Admin_List_Template_Renderer(
			new Test_Plugin_Context( $this->plugin_root )
		);

		ob_start();
		$renderer->render( 'page-footer', array() );
		ob_end_clean();
		$this->assertTrue( true );
	}

	public function test_missing_template_is_safe(): void {
		$empty_root = sys_get_temp_dir() . '/post-type-kit-template-test-' . getmypid();
		$renderer   = new Default_Admin_List_Template_Renderer(
			new Test_Plugin_Context( $empty_root ),
			$empty_root . '/package'
		);

		$this->assertSame( '', $renderer->resolve_template_file( 'does-not-exist' ) );
		$this->expectOutputString( '' );
		$renderer->render( 'does-not-exist', array() );
	}
}