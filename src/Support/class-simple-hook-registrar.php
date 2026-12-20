<?php
/**
 * Default Hook_Registrar_Interface using add_action and add_filter directly.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Support;

use CodeSoup\PostTypeKit\Contracts\Hook_Registrar_Interface;

defined( 'ABSPATH' ) || exit;

/**
 * Registers hooks on demand; call register() once during plugin bootstrap.
 */
class Simple_Hook_Registrar implements Hook_Registrar_Interface {

	/**
	 * @var list<array{hook:string,callback:callable,priority:int,accepted_args:int,type:string}>
	 */
	private array $queue = array();

	/**
	 * {@inheritDoc}
	 */
	public function add_action( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): void {
		$this->queue[] = array(
			'hook'          => $hook,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
			'type'          => 'action',
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function add_filter( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): void {
		$this->queue[] = array(
			'hook'          => $hook,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
			'type'          => 'filter',
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		foreach ( $this->queue as $item ) {
			if ( 'action' === $item['type'] ) {
				add_action(
					$item['hook'],
					$item['callback'],
					$item['priority'],
					$item['accepted_args']
				);
				continue;
			}

			add_filter(
				$item['hook'],
				$item['callback'],
				$item['priority'],
				$item['accepted_args']
			);
		}
	}
}