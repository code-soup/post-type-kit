<?php
/**
 * Metabox Schema admin wiring for acme_author.
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\AcmeAuthor
 */

declare( strict_types=1 );

namespace AcmeBooks\AcmeAuthor;

use CodeSoup\PostTypeKit\Abstract_Entity;
use CodeSoup\PostTypeKit\Abstract_Entity_Admin;

defined( 'ABSPATH' ) || exit;

final class Admin extends Abstract_Entity_Admin {

	protected function get_entity_name(): string {
		return 'acme_author';
	}

	protected function get_constants_class(): string {
		return Constants::class;
	}

	protected function get_entity_class(): string {
		return Acme_Author::class;
	}

	protected function get_metabox_schema(): array {
		return require __DIR__ . '/metabox/schema.php';
	}

	protected function build_entity_from_validated( array $validated, array $postarr ): Abstract_Entity {
		return Acme_Author::from_array(
			$validated,
			array( 'post_id' => (int) ( $postarr['ID'] ?? 0 ) )
		);
	}
}