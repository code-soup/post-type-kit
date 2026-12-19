<?php
/**
 * Host plugin paths and i18n context for Post Type Kit admin templates.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Contracts;

/**
 * Minimal plugin surface required by Abstract_Entity_Admin.
 */
interface Plugin_Context_Interface {

	/**
	 * Absolute filesystem path to the host plugin root (trailing slash optional).
	 */
	public function get_plugin_base_path(): string;

	/**
	 * Text domain for admin strings.
	 */
	public function get_text_domain(): string;
}