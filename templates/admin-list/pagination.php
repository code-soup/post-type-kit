<?php
/**
 * Numeric pagination links.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

if ( $total_pages < 2 ) {
	return;
}

$text_domain = $text_domain ?? 'post-type-kit';
?>
<div class="post-type-kit-admin-list-pagination tablenav">
	<div class="tablenav-pages">
		<span class="displaying-num">
			<?php
			printf(
				/* translators: 1: current page, 2: total pages */
				esc_html__( 'Page %1$s of %2$s', $text_domain ),
				(int) $current_page,
				(int) $total_pages
			);
			?>
		</span>
		<span class="pagination-links">
			<?php
			echo wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%', $base_url ),
						'format'  => '',
						'current' => (int) $current_page,
						'total'   => (int) $total_pages,
					)
				) ?? ''
			);
			?>
		</span>
	</div>
</div>