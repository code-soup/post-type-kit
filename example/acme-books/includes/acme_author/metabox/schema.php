<?php
/**
 * Field definitions for acme_author (Metabox Schema).
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\AcmeAuthor
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

return array(
	'name'    => array(
		'type'       => 'input',
		'label'      => __( 'Name', 'acme-books' ),
		'validation' => array( 'required' => true ),
	),
	'country' => array(
		'type'  => 'input',
		'label' => __( 'Country', 'acme-books' ),
	),
	'bio'     => array(
		'type'  => 'textarea',
		'label' => __( 'Biography', 'acme-books' ),
	),
);