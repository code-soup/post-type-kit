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
		<?php
		$back_url        = isset( $back_url ) ? (string) $back_url : '';
		$show_back_link  = $show_back_link ?? ( '' !== $back_url );
		$back_label      = (string) ( $strings['back_to_dashboard'] ?? '' );
		if ( $show_back_link && '' !== $back_url && '' !== $back_label ) :
			?>
		<a class="button" href="<?php echo esc_url( $back_url ); ?>">
			<?php echo esc_html( $back_label ); ?>
		</a>
		<?php endif; ?>
		<a class="button button-primary" href="<?php echo esc_url( (string) $add_new_url ); ?>">
			<?php echo esc_html( (string) ( $strings['add_new'] ?? '' ) ); ?>
		</a>
	</p>
</div>
<div class="post-type-kit-admin-list-content">