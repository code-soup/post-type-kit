<?php
/**
 * Loads bundled Post Type Kit admin list templates from disk.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Admin;

use CodeSoup\PostTypeKit\Contracts\Admin_List_Template_Renderer_Interface;
use CodeSoup\PostTypeKit\Contracts\Plugin_Context_Interface;

defined( 'ABSPATH' ) || exit;

/**
 * Default template renderer using package templates plus optional plugin overrides.
 */
final class Default_Admin_List_Template_Renderer implements Admin_List_Template_Renderer_Interface {

	public function __construct(
		private Plugin_Context_Interface $plugin,
		private ?string $package_template_dir = null,
	) {
		if ( null === $this->package_template_dir ) {
			$this->package_template_dir = dirname( __DIR__, 2 ) . '/templates/admin-list';
		}
	}

	/**
	 * @param array<string, mixed> $args
	 */
	public function render( string $template, array $args = array() ): void {
		$file = $this->resolve_template_file( $template );

		/**
		 * Short-circuit admin list template rendering.
		 *
		 * Return non-null HTML/output string to replace the template include.
		 *
		 * @param string|null          $override  Replace output when non-null.
		 * @param string               $template  Template basename without .php.
		 * @param array<string, mixed> $args      Template locals.
		 * @param string               $file      Resolved file path, may be empty.
		 */
		$override = apply_filters( 'post_type_kit_admin_list_render_template', null, $template, $args, $file );
		if ( is_string( $override ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Caller/filter owns markup.
			echo $override;
			return;
		}

		if ( '' === $file || ! is_readable( $file ) ) {
			return;
		}

		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Template locals.
		extract( $args, EXTR_SKIP );
		include $file;
	}

	public function resolve_template_file( string $template ): string {
		$basename = sanitize_file_name( $template ) . '.php';
		$paths    = $this->get_template_directories();

		/**
		 * Ordered template directories for Post Type Kit admin list partials.
		 *
		 * @param list<string> $paths    Directory paths, first match wins.
		 * @param string       $template Template basename without .php.
		 */
		$paths = apply_filters( 'post_type_kit_admin_list_template_paths', $paths, $template );

		foreach ( $paths as $dir ) {
			$candidate = trailingslashit( $dir ) . $basename;
			/**
			 * Filter the resolved admin list template file path.
			 *
			 * @param string $candidate Full path candidate.
			 * @param string $template  Template basename without .php.
			 */
			$candidate = (string) apply_filters( 'post_type_kit_admin_list_template_file', $candidate, $template );
			if ( is_readable( $candidate ) ) {
				return $candidate;
			}
		}

		return '';
	}

	/**
	 * @return list<string>
	 */
	private function get_template_directories(): array {
		$plugin_dir = trailingslashit( $this->plugin->get_plugin_base_path() ) . 'templates/admin-list';

		return array(
			$plugin_dir,
			$this->package_template_dir,
		);
	}
}