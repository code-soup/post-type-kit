<?php
/**
 * Persistence for acme_book entities.
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\AcmeBook
 */

declare( strict_types=1 );

namespace AcmeBooks\AcmeBook;

use CodeSoup\PostTypeKit\Abstract_Entity_Repository;

defined( 'ABSPATH' ) || exit;

final class Repository extends Abstract_Entity_Repository {

	protected function get_entity_class(): string {
		return Acme_Book::class;
	}

	protected function get_constants_class(): string {
		return Constants::class;
	}
}