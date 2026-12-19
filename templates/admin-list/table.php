<?php
/**
 * List table shell.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/** @var \WP_Query $query */
/** @var \CodeSoup\PostTypeKit\Admin\Abstract_Entity_Admin_List_Table $list_table */
?>
<table class="widefat fixed striped post-type-kit-admin-list-table">
	<thead>
		<tr>
			<?php $list_table->render_table_headers(); ?>
		</tr>
	</thead>
	<tbody>
		<?php
		while ( $query->have_posts() ) {
			$query->the_post();
			$list_table->render_table_row( get_post() );
		}
		?>
	</tbody>
</table>