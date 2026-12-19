<?php
/**
 * PHPUnit bootstrap.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/vendor/autoload.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/wordpress/' );
}

require __DIR__ . '/Support/minimal-wp.php';