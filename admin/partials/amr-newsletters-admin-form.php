<?php
/**
 * Add / edit subscriber form.
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/admin
 *
 * @var string     $action     Either "add" or "edit".
 * @var array|null $subscriber Subscriber row when editing.
 * @var array|null $notice     Optional notice array (type, message).
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$amr_nl_is_edit = ( 'edit' === $action && ! empty( $subscriber ) );
$amr_nl_id      = $amr_nl_is_edit ? (int) $subscriber['id'] : 0;
$amr_nl_email   = $amr_nl_is_edit ? $subscriber['email'] : '';
$amr_nl_name    = $amr_nl_is_edit ? $subscriber['name'] : '';

$amr_nl_list    = admin_url( 'admin.php?page=' . Amr_Newsletters_Admin::PAGE );
?>
<div class="wrap amr-nl-admin">
	<h1 class="wp-heading-inline">
		<?php echo $amr_nl_is_edit ? esc_html__( 'Edit subscriber', 'amr-newsletters' ) : esc_html__( 'Add subscriber', 'amr-newsletters' ); ?>
	</h1>
	<a href="<?php echo esc_url( $amr_nl_list ); ?>" class="page-title-action"><?php esc_html_e( 'Back to subscribers', 'amr-newsletters' ); ?></a>
	<hr class="wp-header-end" />

	<?php if ( ! empty( $notice ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( 'success' === $notice['type'] ? 'success' : 'error' ); ?> is-dismissible">
			<p><?php echo esc_html( $notice['message'] ); ?></p>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( $amr_nl_list ); ?>" class="amr-nl-form-admin">
		<?php wp_nonce_field( 'amr_nl_save' ); ?>
		<input type="hidden" name="amr_nl_action" value="save" />
		<input type="hidden" name="amr_nl_id" value="<?php echo esc_attr( $amr_nl_id ); ?>" />

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="amr_nl_email"><?php esc_html_e( 'Email', 'amr-newsletters' ); ?> <span class="amr-nl-required">*</span></label>
				</th>
				<td>
					<input type="email" name="amr_nl_email" id="amr_nl_email" class="regular-text" value="<?php echo esc_attr( $amr_nl_email ); ?>" required />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="amr_nl_name"><?php esc_html_e( 'Name', 'amr-newsletters' ); ?></label>
				</th>
				<td>
					<input type="text" name="amr_nl_name" id="amr_nl_name" class="regular-text" value="<?php echo esc_attr( $amr_nl_name ); ?>" />
				</td>
			</tr>
			<?php if ( $amr_nl_is_edit ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Created', 'amr-newsletters' ); ?></th>
					<td><?php echo esc_html( $subscriber['created_at'] ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Confirmed at', 'amr-newsletters' ); ?></th>
					<td><?php echo esc_html( $subscriber['confirmed_at'] ); ?></td>
				</tr>
			<?php endif; ?>
		</table>

		<?php submit_button( $amr_nl_is_edit ? __( 'Update subscriber', 'amr-newsletters' ) : __( 'Add subscriber', 'amr-newsletters' ) ); ?>
	</form>
</div>
