<?php
/**
 * Metabox Schema admin wiring for acme_review.
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\AcmeReview
 */

declare( strict_types=1 );

namespace AcmeBooks\AcmeReview;

use CodeSoup\PostTypeKit\Abstract_Entity;
use CodeSoup\PostTypeKit\Abstract_Entity_Admin;

defined( 'ABSPATH' ) || exit;

final class Admin extends Abstract_Entity_Admin {

	protected function get_entity_name(): string {
		return 'acme_review';
	}

	protected function get_constants_class(): string {
		return Constants::class;
	}

	protected function get_entity_class(): string {
		return Acme_Review::class;
	}

	protected function get_metabox_schema(): array {
		return require __DIR__ . '/metabox/schema.php';
	}

	protected function build_entity_from_validated( array $validated, array $postarr ): Abstract_Entity {
		return Acme_Review::from_array(
			$validated,
			array( 'post_id' => (int) ( $postarr['ID'] ?? 0 ) )
		);
	}
}