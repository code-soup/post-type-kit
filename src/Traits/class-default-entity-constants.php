<?php
/**
 * Default admin list copy and column rendering for entity constants.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Traits;

defined( 'ABSPATH' ) || exit;

/**
 * Package-default admin list copy (text domain is always literal in i18n calls).
 */
trait Default_Entity_Constants {

	public static function admin_list_strings(): array {
		return array(
			'back_to_dashboard'  => __( '← Dashboard', 'codesoup-post-type-kit' ),
			'add_new'            => __( 'Add New', 'codesoup-post-type-kit' ),
			'pagination_page_of' => __( 'Page %1$s of %2$s', 'codesoup-post-type-kit' ),
			'search_placeholder' => __( 'Search…', 'codesoup-post-type-kit' ),
			'no_results'         => __( 'No items found.', 'codesoup-post-type-kit' ),
			'access_denied'      => __( 'You do not have permission to access this page.', 'codesoup-post-type-kit' ),
		);
	}

	public static function admin_list_columns(): array {
		return array(
			'title' => __( 'Title', 'codesoup-post-type-kit' ),
		);
	}

	public static function admin_list_column_snapshot_map(): array {
		return array(
			'title' => 'title',
		);
	}

	public static function list_column_cell( string $column_id, \WP_Post $post, array $snapshot ): string {
		if ( 'title' === $column_id ) {
			$label = isset( $snapshot['title'] ) && '' !== (string) $snapshot['title']
				? (string) $snapshot['title']
				: $post->post_title;

			$edit_link = get_edit_post_link( $post );
			if ( is_string( $edit_link ) && '' !== $edit_link ) {
				return sprintf(
					'<a href="%s">%s</a>',
					esc_url( $edit_link ),
					esc_html( $label )
				);
			}

			return esc_html( $label );
		}

		$map = static::admin_list_column_snapshot_map();
		if ( isset( $map[ $column_id ], $snapshot[ $map[ $column_id ] ] ) ) {
			return esc_html( (string) $snapshot[ $map[ $column_id ] ] );
		}

		return '';
	}
}