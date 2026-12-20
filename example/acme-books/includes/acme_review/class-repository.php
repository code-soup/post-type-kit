<?php
/**
 * Persistence for acme_review entities.
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\AcmeReview
 */

declare( strict_types=1 );

namespace AcmeBooks\AcmeReview;

use CodeSoup\PostTypeKit\Abstract_Entity_Repository;

defined( 'ABSPATH' ) || exit;

final class Repository extends Abstract_Entity_Repository {

	protected function get_entity_class(): string {
		return Acme_Review::class;
	}

	protected function get_constants_class(): string {
		return Constants::class;
	}
}