<?php
/**
 * Test fixture constants.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests\Fixtures;

use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;
use CodeSoup\PostTypeKit\Traits\Default_Admin_List_Constants;
use CodeSoup\PostTypeKit\Traits\Default_Entity_Constants;

class Book_Constants implements Entity_Constants_Interface {

	use Default_Admin_List_Constants;
	use Default_Entity_Constants;

	public const POST_TYPE      = 'acme_book';
	public const SCHEMA_VERSION = 1;
	public const TEXT_DOMAIN      = 'post-type-kit-test';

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
			'post_type_singular' => 'Book',
			'post_type_plural'   => 'Books',
		);
	}

	public static function admin_list_strings(): array {
		$strings = array(
			'back_to_dashboard'  => '← Dashboard',
			'add_new'            => 'Add New',
			'pagination_page_of' => 'Page %1$s of %2$s',
			'search_placeholder' => 'Search books',
			'no_results'         => 'No books found.',
			'access_denied'      => 'You do not have permission to access this page.',
		);

		return $strings;
	}
}