<?php
/**
 * Optional search field shell for custom list tables.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
<p class="post-type-kit-admin-list-search">
	<label>
		<span class="screen-reader-text"><?php echo esc_html( (string) $placeholder ); ?></span>
		<input type="search" class="post-type-kit-admin-list-search-input" placeholder="<?php echo esc_attr( (string) $placeholder ); ?>" disabled />
	</label>
</p>