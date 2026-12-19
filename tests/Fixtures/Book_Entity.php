<?php
/**
 * Test fixture entity.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

namespace CodeSoup\PostTypeKit\Tests\Fixtures;

use CodeSoup\PostTypeKit\Abstract_Entity;

class Book_Entity extends Abstract_Entity {

	protected function get_constants_class(): string {
		return Book_Constants::class;
	}

	public static function from_array( array $input, array $options = array() ): static {
		$book = new static();
		$book->set_post_id( (int) ( $options['post_id'] ?? 0 ) );
		$book->set_data( $input );
		return $book;
	}

	public function set_data( array $input ): void {
		$this->data = array(
			'title'  => sanitize_text_field( (string) ( $input['title'] ?? '' ) ),
			'isbn'   => sanitize_text_field( (string) ( $input['isbn'] ?? '' ) ),
			'status' => sanitize_key( (string) ( $input['status'] ?? 'draft' ) ),
		);
	}

	public function generate_title(): string {
		$title = (string) ( $this->data['title'] ?? '' );
		return '' !== $title ? $title : __( 'Untitled book', 'example-plugin' );
	}

	public function generate_slug(): string {
		return sanitize_title( $this->generate_title() );
	}

	public function to_list_snapshot(): array {
		return $this->pick_data_keys( Book_Constants::list_snapshot_keys() );
	}

	public function get_searchable_meta(): array {
		$out = array();
		foreach ( Book_Constants::searchable_meta_map() as $meta_key => $field_key ) {
			if ( isset( $this->data[ $field_key ] ) ) {
				$out[ $meta_key ] = $this->data[ $field_key ];
			}
		}
		return $out;
	}

	public function validate_domain(): void {
		if ( '' === ( $this->data['title'] ?? '' ) ) {
			$this->add_domain_error( 'title', 'Title is required.' );
		}
	}
}