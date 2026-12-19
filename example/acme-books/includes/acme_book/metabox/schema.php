<?php
/**
 * Field definitions for acme_book (Metabox Schema).
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\AcmeBook
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

return array(
	'title'  => array(
		'type'       => 'input',
		'label'      => __( 'Title', 'acme-books' ),
		'validation' => array( 'required' => true ),
	),
	'isbn'   => array(
		'type'  => 'input',
		'label' => __( 'ISBN', 'acme-books' ),
	),
	'status' => array(
		'type'    => 'select',
		'label'   => __( 'Status', 'acme-books' ),
		'options' => array(
			'draft'   => __( 'Draft', 'acme-books' ),
			'publish' => __( 'Published', 'acme-books' ),
		),
	),
);