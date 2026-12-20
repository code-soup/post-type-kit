<?php
/**
 * Review domain entity (JSON document on acme_review posts).
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\AcmeReview
 */

declare( strict_types=1 );

namespace AcmeBooks\AcmeReview;

use CodeSoup\PostTypeKit\Abstract_Entity;

defined( 'ABSPATH' ) || exit;

final class Acme_Review extends Abstract_Entity {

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
		$rating = (int) ( $input['rating'] ?? 0 );
		if ( $rating < 1 ) {
			$rating = 1;
		}
		if ( $rating > 5 ) {
			$rating = 5;
		}

		$this->data = array(
			'headline'      => sanitize_text_field( (string) ( $input['headline'] ?? '' ) ),
			'book_post_id'  => absint( (int) ( $input['book_post_id'] ?? 0 ) ),
			'rating'        => $rating,
			'body'          => sanitize_textarea_field( (string) ( $input['body'] ?? '' ) ),
		);
	}

	public function generate_title(): string {
		$headline = (string) ( $this->data['headline'] ?? '' );
		return '' !== $headline ? $headline : __( 'Untitled review', 'acme-books' );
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
		if ( '' === ( $this->data['headline'] ?? '' ) ) {
			$this->add_domain_error( 'headline', __( 'Headline is required.', 'acme-books' ) );
		}
		if ( 0 === (int) ( $this->data['book_post_id'] ?? 0 ) ) {
			$this->add_domain_error( 'book_post_id', __( 'Choose a book for this review.', 'acme-books' ) );
		}
	}
}