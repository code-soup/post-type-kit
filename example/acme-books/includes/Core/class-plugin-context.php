<?php
/**
 * Host plugin paths and text domain for Acme Books example.
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\Core
 */

declare( strict_types=1 );

namespace AcmeBooks\Core;

use CodeSoup\PostTypeKit\Contracts\Plugin_Context_Interface;

defined( 'ABSPATH' ) || exit;

final class Plugin_Context implements Plugin_Context_Interface {

	public function __construct(
		private string $base_path
	) {}

	public function get_plugin_base_path(): string {
		return trailingslashit( $this->base_path );
	}

	public function get_text_domain(): string {
		return 'acme-books';
	}
}