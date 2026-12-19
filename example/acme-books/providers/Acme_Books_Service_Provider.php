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
use CodeSoup\PostTypeKit\Contracts\Hook_Registrar_Interface;
use CodeSoup\PostTypeKit\Contracts\Plugin_Context_Interface;

defined( 'ABSPATH' ) || exit;

final class Acme_Books_Service_Provider {

	public function __construct(
		private Hook_Registrar_Interface $hooks,
		private Plugin_Context_Interface $plugin,
		private Book_Admin $book_admin,
		private Author_Admin $author_admin,
		private Review_Admin $review_admin
	) {}

	public function register(): void {
		$this->hooks->add_action( 'init', array( $this, 'register_post_types' ) );
		$this->book_admin->register_hooks();
		$this->author_admin->register_hooks();
		$this->review_admin->register_hooks();
	}

	public function register_post_types(): void {
		$book_menu = 'edit.php?post_type=' . Book_Constants::POST_TYPE;

		$this->register_one_post_type( Book_Constants::class, true );
		$this->register_one_post_type( Author_Constants::class, $book_menu );
		$this->register_one_post_type( Review_Constants::class, $book_menu );
	}

	/**
	 * @param class-string<\CodeSoup\PostTypeKit\Contracts\Entity_Constants_Interface> $constants_class
	 * @param bool|string $show_in_menu Top-level menu or parent slug.
	 */
	private function register_one_post_type( string $constants_class, bool|string $show_in_menu ): void {
		$labels = $constants_class::get_labels();
		register_post_type(
			$constants_class::POST_TYPE,
			array(
				'label'        => $labels['post_type_plural'],
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => $show_in_menu,
				'supports'     => array( 'title' ),
			)
		);
	}
}