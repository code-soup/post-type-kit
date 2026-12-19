<?php
/**
 * Minimal entity for admin wiring tests.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests\Fixtures;

use CodeSoup\PostTypeKit\Abstract_Entity;

final class Dummy_Entity extends Abstract_Entity {

	protected function get_constants_class(): string {
		return Custom_List_Book_Constants::class;
	}

	public static function from_array( array $input, array $options = array() ): static {
		unset( $input, $options );
		return new self();
	}

	public function set_data( array $input ): void {
		unset( $input );
	}

	public function generate_title(): string {
		return 't';
	}

	public function generate_slug(): string {
		return 't';
	}

	public function to_list_snapshot(): array {
		return array();
	}

	public function get_searchable_meta(): array {
		return array();
	}

	public function validate_domain(): void {
	}
}