<?php
/**
 * Custom admin list page header.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$strings = is_array( $strings ?? null ) ? $strings : array();
?>
<div class="post-type-kit-admin-list-header">
	<h1><?php echo esc_html( (string) $page_title ); ?></h1>
	<p class="post-type-kit-admin-list-actions">
		<a class="button" href="<?php echo esc_url( (string) $back_url ); ?>">
			<?php echo esc_html( (string) ( $strings['back_to_dashboard'] ?? '' ) ); ?>
		</a>
		<a class="button button-primary" href="<?php echo esc_url( (string) $add_new_url ); ?>">
			<?php echo esc_html( (string) ( $strings['add_new'] ?? '' ) ); ?>
		</a>
	</p>
</div>
<div class="post-type-kit-admin-list-content">