<?php
/**
 * Minimal WordPress classes for unit tests (no core functions).
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

if ( ! class_exists( 'WP_Post', false ) ) {
	class WP_Post {
		public int $ID = 0;
		public string $post_type = '';
		public string $post_content = '';
		public string $post_excerpt = '';
		public string $post_title = '';
	}
}

if ( ! class_exists( 'WP_Screen', false ) ) {
	class WP_Screen {
		public string $id = '';
		public string $post_type = '';
		public string $base = '';
	}
}

if ( ! class_exists( 'WP_Error', false ) ) {
	class WP_Error {
		public function __construct(
			private string $code = '',
			private string $message = ''
		) {}
	}
}

if ( ! class_exists( 'WP_Query', false ) ) {
	class WP_Query {
		public int $max_num_pages = 0;

		/**
		 * @param array<string, mixed> $args
		 * @return list<\WP_Post>
		 */
		public function query( array $args ): array {
			unset( $args );
			return array();
		}

		public function have_posts(): bool {
			return false;
		}

		public function the_post(): void {
		}
	}
}