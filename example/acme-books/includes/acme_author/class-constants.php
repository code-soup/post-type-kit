<?php
/**
 * Identifiers and projections for the acme_author post type.
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\AcmeAuthor
 */

declare( strict_types=1 );

namespace AcmeBooks\AcmeAuthor;

use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;
use CodeSoup\PostTypeKit\Traits\Default_Entity_Constants;

defined( 'ABSPATH' ) || exit;

final class Constants implements Entity_Constants_Interface {

	use Default_Entity_Constants;

	public const TEXT_DOMAIN    = 'acme-books';
	public const POST_TYPE      = 'acme_author';
	public const SCHEMA_VERSION = 1;

	public static function searchable_meta_map(): array {
		return array(
			'_acme_author_country' => 'country',
		);
	}

	public static function list_snapshot_keys(): array {
		return array( 'name', 'country' );
	}

	public static function get_labels(): array {
		return array(
			'post_type_singular' => __( 'Author', 'acme-books' ),
			'post_type_plural'   => __( 'Authors', 'acme-books' ),
		);
	}
}