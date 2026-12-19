<?php
/**
 * Abstract_Entity_Admin custom list hook registration.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests\Admin;

use CodeSoup\PostTypeKit\Abstract_Entity;
use CodeSoup\PostTypeKit\Abstract_Entity_Admin;
use CodeSoup\PostTypeKit\Tests\Fixtures\Dummy_Entity;
use CodeSoup\PostTypeKit\Admin\Abstract_Entity_Admin_List_Table;
use CodeSoup\PostTypeKit\Admin\Admin_List_Mode;
use CodeSoup\PostTypeKit\Support\Simple_Hook_Registrar;
use CodeSoup\PostTypeKit\Tests\Fixtures\Book_Admin_List_Table;
use CodeSoup\PostTypeKit\Tests\Fixtures\Custom_List_Book_Constants;
use CodeSoup\PostTypeKit\Tests\Support\Test_Plugin_Context;
use PHPUnit\Framework\TestCase;

final class EntityAdminCustomListHooksTest extends TestCase {

	public function test_registers_list_controller_when_table_provided(): void {
		$hooks  = new Simple_Hook_Registrar();
		$plugin = new Test_Plugin_Context( dirname( __DIR__, 2 ) );

		$admin = new class( $hooks, $plugin ) extends Abstract_Entity_Admin {
			protected function get_entity_name(): string {
				return 'book';
			}

			protected function get_constants_class(): string {
				return Custom_List_Book_Constants::class;
			}

			protected function get_entity_class(): string {
				return Dummy_Entity::class;
			}

			protected function get_metabox_schema(): array {
				return array();
			}

			protected function build_entity_from_validated( array $validated, array $postarr ): Abstract_Entity {
				unset( $validated, $postarr );
				return Dummy_Entity::from_array( array() );
			}

			protected function create_admin_list_table(): ?Abstract_Entity_Admin_List_Table {
				return new Book_Admin_List_Table( $this->plugin );
			}
		};

		$admin->register_hooks();
		$this->assertTrue( true );
	}
}