<?php
/**
 * Simple_Hook_Registrar tests.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use CodeSoup\PostTypeKit\Support\Simple_Hook_Registrar;
use PHPUnit\Framework\TestCase;

final class HookRegistrarTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_register_attaches_queued_hooks(): void {
		Functions\expect( 'add_action' )->once();
		Functions\expect( 'add_filter' )->once();

		$registrar = new Simple_Hook_Registrar();
		$registrar->add_action( 'init', static fn() => null );
		$registrar->add_filter( 'the_title', static fn( $t ) => $t );
		$registrar->register();
		$this->addToAssertionCount( 1 );
	}
}