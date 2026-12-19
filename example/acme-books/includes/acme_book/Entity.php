<?php
/**
 * Book domain entity (JSON document on acme_book posts).
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\AcmeBook
 */

declare( strict_types=1 );

namespace AcmeBooks\AcmeBook;

use CodeSoup\PostTypeKit\Abstract_Entity;

defined( 'ABSPATH' ) || exit;

final class Acme_Book extends Abstract_Entity {

	protected function get_constants_class(): string {
		return Constants::class;
	}

	public static function from_array( array $input, array $options = array() ): static {
		$entity = new self();
		$entity->set_post_id( (int) ( $options['post_id'] ?? 0 ) );
		$entity->set_data( $input );
		return $entity;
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
		return '' !== $title ? $title : __( 'Untitled book', 'acme-books' );
	}

	public function generate_slug(): string {
		return sanitize_title( $this->generate_title() );
	}

	public function to_list_snapshot(): array {
		return $this->pick_data_keys( Constants::list_snapshot_keys() );
	}

	public function get_searchable_meta(): array {
		$values = array();
		foreach ( Constants::searchable_meta_map() as $meta_key => $field_key ) {
			if ( isset( $this->data[ $field_key ] ) ) {
				$values[ $meta_key ] = $this->data[ $field_key ];
			}
		}
		return $values;
	}

	public function validate_domain(): void {
		if ( '' === ( $this->data['title'] ?? '' ) ) {
			$this->add_domain_error( 'title', __( 'Title is required.', 'acme-books' ) );
		}
	}
}