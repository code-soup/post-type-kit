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
 * Requires a TEXT_DOMAIN class constant on the using class.
 */
trait Default_Entity_Constants {

	public static function admin_list_strings(): array {
		$domain = static::TEXT_DOMAIN;

		return array(
			'back_to_dashboard'   => __( '← Dashboard', $domain ),
			'add_new'             => __( 'Add New', $domain ),
			'pagination_page_of'  => __( 'Page %1$s of %2$s', $domain ),
			'search_placeholder'  => __( 'Search…', $domain ),
			'no_results'          => __( 'No items found.', $domain ),
			'access_denied'       => __( 'You do not have permission to access this page.', $domain ),
		);
	}

	public static function admin_list_columns(): array {
		$domain = static::TEXT_DOMAIN;

		return array(
			'title' => __( 'Title', $domain ),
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