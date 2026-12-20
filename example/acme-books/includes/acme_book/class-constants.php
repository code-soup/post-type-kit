<?php
/**
 * Identifiers and projections for the acme_book post type.
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\AcmeBook
 */

declare( strict_types=1 );

namespace AcmeBooks\AcmeBook;

use CodeSoup\PostTypeKit\Abstract_Entity_Constants;

defined( 'ABSPATH' ) || exit;

final class Constants extends Abstract_Entity_Constants {

	public const TEXT_DOMAIN    = 'acme-books';
	public const POST_TYPE      = 'acme_book';
	public const SCHEMA_VERSION = 1;

	public static function searchable_meta_map(): array {
		return array(
			'_acme_book_isbn' => 'isbn',
		);
	}

	public static function list_snapshot_keys(): array {
		return array( 'title', 'status' );
	}

	public static function get_labels(): array {
		return array(
			'post_type_singular' => __( 'Book', 'acme-books' ),
			'post_type_plural'   => __( 'Books', 'acme-books' ),
		);
	}

	public static function admin_list_columns(): array {
		$columns = parent::admin_list_columns();
		$columns['status'] = __( 'Status', 'acme-books' );

		return $columns;
	}

	public static function admin_list_column_snapshot_map(): array {
		return array(
			'title'  => 'title',
			'status' => 'status',
		);
	}
}