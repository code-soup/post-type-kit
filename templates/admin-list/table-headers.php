<?php
/**
 * Table column headers.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

foreach ( $columns as $label ) {
	printf( '<th scope="col">%s</th>', esc_html( (string) $label ) );
}