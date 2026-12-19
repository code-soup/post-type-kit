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

$hooks  = new \CodeSoup\PostTypeKit\Support\Simple_Hook_Registrar();
$plugin = new \AcmeBooks\Core\Plugin_Context( __DIR__ );

$book_admin   = new \AcmeBooks\AcmeBook\Admin( $hooks, $plugin );
$author_admin = new \AcmeBooks\AcmeAuthor\Admin( $hooks, $plugin );
$review_admin = new \AcmeBooks\AcmeReview\Admin( $hooks, $plugin );

( new \AcmeBooks\Providers\Acme_Books_Service_Provider(
	$hooks,
	$plugin,
	$book_admin,
	$author_admin,
	$review_admin
) )->register();

$hooks->register();