<?php
/**
 * Field definitions for acme_review (Metabox Schema).
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\AcmeReview
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

return array(
	'headline'     => array(
		'type'       => 'input',
		'label'      => __( 'Headline', 'acme-books' ),
		'validation' => array( 'required' => true ),
	),
	'book_post_id' => array(
		'type'        => 'input',
		'label'       => __( 'Book post ID', 'acme-books' ),
		'description' => __( 'WordPress post ID of the acme_book being reviewed.', 'acme-books' ),
		'validation'  => array( 'required' => true ),
	),
	'rating'       => array(
		'type'    => 'select',
		'label'   => __( 'Rating', 'acme-books' ),
		'options' => array(
			'1' => __( '1 star', 'acme-books' ),
			'2' => __( '2 stars', 'acme-books' ),
			'3' => __( '3 stars', 'acme-books' ),
			'4' => __( '4 stars', 'acme-books' ),
			'5' => __( '5 stars', 'acme-books' ),
		),
	),
	'body'         => array(
		'type'  => 'textarea',
		'label' => __( 'Review text', 'acme-books' ),
	),
);