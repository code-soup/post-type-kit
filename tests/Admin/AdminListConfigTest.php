<?php
/**
 * Admin_List_Config tests.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests\Admin;

use CodeSoup\PostTypeKit\Admin\Admin_List_Config;
use CodeSoup\PostTypeKit\Admin\Admin_List_Mode;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Constants;
use CodeSoup\PostTypeKit\Tests\Fixtures\Custom_List_Book_Constants;
use Brain\Monkey;
use PHPUnit\Framework\TestCase;

final class AdminListConfigTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Monkey\Functions\when( 'sanitize_key' )->returnArg( 1 );
		Monkey\Functions\when( 'admin_url' )->alias(
			static fn( $path = '' ) => 'http://example.com/wp-admin/' . ltrim( (string) $path, '/' )
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_from_constants_wordpress_defaults(): void {
		$config = Admin_List_Config::from_constants_class( Book_Constants::class );

		$this->assertSame( Admin_List_Mode::WORDPRESS, $config->mode );
		$this->assertFalse( $config->uses_custom_page() );
		$this->assertSame( 'edit-acme_book', $config->get_core_list_screen_id() );
	}

	public function test_custom_config_urls_and_menu(): void {
		$config = Admin_List_Config::from_constants_class( Custom_List_Book_Constants::class );

		$this->assertTrue( $config->uses_custom_page() );
		$this->assertFalse( $config->is_top_level_menu() );
		$this->assertSame( 'All Books', $config->menu->menu_title );
		$this->assertTrue( $config->menu->show_search );
		$this->assertStringContainsString( 'post-type-kit-test-books', $config->get_list_page_url() );
	}

	public function test_invalid_mode_falls_back_to_wordpress(): void {
		$constants = new class() extends Book_Constants {
			public static function admin_list_mode(): string {
				return 'not-a-mode';
			}
		};

		$config = Admin_List_Config::from_constants_class( $constants::class );
		$this->assertSame( Admin_List_Mode::WORDPRESS, $config->mode );
	}
}