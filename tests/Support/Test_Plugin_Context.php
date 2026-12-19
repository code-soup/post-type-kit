<?php
/**
 * Plugin context test double.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests\Support;

use CodeSoup\PostTypeKit\Contracts\Plugin_Context_Interface;

final class Test_Plugin_Context implements Plugin_Context_Interface {

	public function __construct(
		private string $base_path,
		private string $text_domain = 'post-type-kit-test',
	) {}

	public function get_plugin_base_path(): string {
		return trailingslashit( $this->base_path );
	}

	public function get_text_domain(): string {
		return $this->text_domain;
	}
}