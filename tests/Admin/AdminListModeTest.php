<?php
/**
 * Admin_List_Mode tests.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests\Admin;

use CodeSoup\PostTypeKit\Admin\Admin_List_Mode;
use PHPUnit\Framework\TestCase;

final class AdminListModeTest extends TestCase {

	public function test_all_modes_are_valid(): void {
		foreach ( Admin_List_Mode::all() as $mode ) {
			$this->assertTrue( Admin_List_Mode::is_valid( $mode ) );
		}
	}

	public function test_unknown_mode_is_invalid(): void {
		$this->assertFalse( Admin_List_Mode::is_valid( 'invalid' ) );
	}
}