<?php
/**
 * Subscribers list screen.
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/admin
 *
 * @var array      $subscribers List of subscriber rows.
 * @var array|null $notice      Optional notice array (type, message).
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$amr_nl_add_url = admin_url( 'admin.php?page=' . Amr_Newsletters_Admin::PAGE . '&action=add' );
$amr_nl_total   = is_array( $subscribers ) ? count( $subscribers ) : 0;
?>
<div class="wrap amr-nl-admin">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Subscribers', 'amr-newsletters' ); ?></h1>
	<a href="<?php echo esc_url( $amr_nl_add_url ); ?>" class="page-title-action"><?php esc_html_e( 'Add new', 'amr-newsletters' ); ?></a>
	<hr class="wp-header-end" />

	<?php if ( ! empty( $notice ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( 'success' === $notice['type'] ? 'success' : 'error' ); ?> is-dismissible">
			<p><?php echo esc_html( $notice['message'] ); ?></p>
		</div>
	<?php endif; ?>

	<p class="description">
		<?php
		printf(
			/* translators: %d: number of subscribers */
			esc_html( _n( '%d subscriber in total.', '%d subscribers in total.', $amr_nl_total, 'amr-newsletters' ) ),
			(int) $amr_nl_total
		);
		?>
	</p>

	<table class="wp-list-table widefat fixed striped amr-nl-table">
		<thead>
			<tr>
				<th scope="col" class="amr-nl-col-id"><?php esc_html_e( 'ID', 'amr-newsletters' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Email', 'amr-newsletters' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Name', 'amr-newsletters' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Created', 'amr-newsletters' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Confirmed', 'amr-newsletters' ); ?></th>
				<th scope="col" class="amr-nl-col-actions"><?php esc_html_e( 'Actions', 'amr-newsletters' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $subscribers ) ) : ?>
				<tr>
					<td colspan="6" class="amr-nl-empty"><?php esc_html_e( 'No subscribers yet.', 'amr-newsletters' ); ?></td>
				</tr>
			<?php else : ?>
				<?php foreach ( $subscribers as $amr_nl_row ) : ?>
					<?php
					$amr_nl_edit_url = admin_url( 'admin.php?page=' . Amr_Newsletters_Admin::PAGE . '&action=edit&id=' . (int) $amr_nl_row['id'] );
					?>
					<tr>
						<td class="amr-nl-col-id"><?php echo (int) $amr_nl_row['id']; ?></td>
						<td><strong><?php echo esc_html( $amr_nl_row['email'] ); ?></strong></td>
						<td><?php echo esc_html( $amr_nl_row['name'] ); ?></td>
						<td><?php echo esc_html( $amr_nl_row['created_at'] ); ?></td>
						<td><?php echo esc_html( $amr_nl_row['confirmed_at'] ); ?></td>
						<td class="amr-nl-col-actions">
							<a href="<?php echo esc_url( $amr_nl_edit_url ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'amr-newsletters' ); ?></a>

							<form method="post" class="amr-nl-delete-form" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this subscriber?', 'amr-newsletters' ) ); ?>');">
								<?php wp_nonce_field( 'amr_nl_delete_' . (int) $amr_nl_row['id'] ); ?>
								<input type="hidden" name="amr_nl_action" value="delete" />
								<input type="hidden" name="amr_nl_id" value="<?php echo (int) $amr_nl_row['id']; ?>" />
								<button type="submit" class="button button-small button-link-delete"><?php esc_html_e( 'Delete', 'amr-newsletters' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>
</div>
