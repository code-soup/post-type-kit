<?php
/**
 * Custom admin list page header.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$text_domain = $text_domain ?? 'post-type-kit';
?>
<div class="post-type-kit-admin-list-header">
	<h1><?php echo esc_html( (string) $page_title ); ?></h1>
	<p class="post-type-kit-admin-list-actions">
		<a class="button" href="<?php echo esc_url( (string) $back_url ); ?>">
			<?php esc_html_e( '← Dashboard', $text_domain ); ?>
		</a>
		<a class="button button-primary" href="<?php echo esc_url( (string) $add_new_url ); ?>">
			<?php esc_html_e( 'Add New', $text_domain ); ?>
		</a>
	</p>
</div>
<div class="post-type-kit-admin-list-content">