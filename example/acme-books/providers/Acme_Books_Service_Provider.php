<?php
/**
 * Registers Acme Books Post Type Kit post types and admin hooks.
 *
 * @author Vlado Bosnjak
 * @package AcmeBooks\Providers
 */

declare( strict_types=1 );

namespace AcmeBooks\Providers;

use AcmeBooks\AcmeAuthor\Admin as Author_Admin;
use AcmeBooks\AcmeAuthor\Constants as Author_Constants;
use AcmeBooks\AcmeBook\Admin as Book_Admin;
use AcmeBooks\AcmeBook\Constants as Book_Constants;
use AcmeBooks\AcmeReview\Admin as Review_Admin;
use AcmeBooks\AcmeReview\Constants as Review_Constants;
use CodeSoup\PostTypeKit\Post_Type;

defined( 'ABSPATH' ) || exit;

final class Acme_Books_Service_Provider {

	public function __construct(
		private Book_Admin $book_admin,
		private Author_Admin $author_admin,
		private Review_Admin $review_admin
	) {}

	public function register(): void {
		$book_menu = 'edit.php?post_type=' . Book_Constants::POST_TYPE;

		Post_Type::register( Book_Constants::class, array( 'show_in_menu' => true ) );
		Post_Type::register( Author_Constants::class, array( 'show_in_menu' => $book_menu ) );
		Post_Type::register( Review_Constants::class, array( 'show_in_menu' => $book_menu ) );

		$this->book_admin->register_hooks();
		$this->author_admin->register_hooks();
		$this->review_admin->register_hooks();
	}
}