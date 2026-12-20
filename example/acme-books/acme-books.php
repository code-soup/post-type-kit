<?php
/**
 * Plugin Name: Acme Books
 * Description: Example host plugin demonstrating three Post Type Kit custom post types.
 * Version: 1.0.0
 * Author: Vlado Bosnjak
 * Text Domain: acme-books
 *
 * @package AcmeBooks
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$plugin = new \AcmeBooks\Core\Plugin_Context( __DIR__ );

$book_admin   = new \AcmeBooks\AcmeBook\Admin( $plugin );
$author_admin = new \AcmeBooks\AcmeAuthor\Admin( $plugin );
$review_admin = new \AcmeBooks\AcmeReview\Admin( $plugin );

( new \AcmeBooks\Providers\Acme_Books_Service_Provider(
	$book_admin,
	$author_admin,
	$review_admin
) )->register();