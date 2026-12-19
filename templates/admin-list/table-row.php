<?php
/**
 * Single list table row.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
<tr>
	<?php
	foreach ( array_keys( $columns ) as $column_id ) {
		$cell = $data[ $column_id ] ?? '';
		printf( '<td class="column-%s">%s</td>', esc_attr( (string) $column_id ), wp_kses_post( (string) $cell ) );
	}
	?>
</tr>