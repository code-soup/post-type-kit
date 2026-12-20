<?php
/**
 * Renders Post Type Kit admin list partial templates.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Inject a custom renderer to replace package templates or paths.
 */
interface Admin_List_Template_Renderer_Interface {

	/**
	 * @param array<string, mixed> $args Template-local variables.
	 */
	public function render( string $template, array $args = array() ): void;
}