<?php
/**
 * Identifiers and projections for the acme_review post type.
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\AcmeReview
 */

declare( strict_types=1 );

namespace AcmeBooks\AcmeReview;

use CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface;
use CodeSoup\PostTypeKit\Traits\Default_Entity_Constants;

defined( 'ABSPATH' ) || exit;

final class Constants implements Entity_Constants_Interface {

	use Default_Entity_Constants;

	public const TEXT_DOMAIN    = 'acme-books';
	public const POST_TYPE      = 'acme_review';
	public const SCHEMA_VERSION = 1;

	public static function searchable_meta_map(): array {
		return array(
			'_acme_review_book_id' => 'book_post_id',
			'_acme_review_rating'  => 'rating',
		);
	}

	public static function list_snapshot_keys(): array {
		return array( 'headline', 'rating', 'book_post_id' );
	}

	public static function get_labels(): array {
		return array(
			'post_type_singular' => __( 'Review', 'acme-books' ),
			'post_type_plural'   => __( 'Reviews', 'acme-books' ),
		);
	}
}