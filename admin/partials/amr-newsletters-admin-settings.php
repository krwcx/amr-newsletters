<?php
/**
 * Settings screen.
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/admin
 *
 * @var array  $settings Current settings (merged with defaults).
 * @var string $file     Absolute path to the subscribers CSV.
 * @var int    $count    Number of subscribers.
 * @var string $export   Nonced export URL.
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}
?>
<div class="wrap amr-nl-admin">
	<h1><?php esc_html_e( 'Newsletter settings', 'amr-newsletters' ); ?></h1>

	<div class="amr-nl-storage-box">
		<p>
			<?php
			printf(
				/* translators: %d: number of subscribers */
				esc_html( _n( 'Currently %d subscriber.', 'Currently %d subscribers.', (int) $count, 'amr-newsletters' ) ),
				(int) $count
			);
			?>
		</p>
		<p>
			<code><?php echo esc_html( $file ); ?></code>
		</p>
		<p>
			<a href="<?php echo esc_url( $export ); ?>" class="button"><?php esc_html_e( 'Download CSV', 'amr-newsletters' ); ?></a>
		</p>
	</div>

	<h2><?php esc_html_e( 'Subscription form', 'amr-newsletters' ); ?></h2>
	<p>
		<?php esc_html_e( 'Add this shortcode to a page or post to display the newsletter subscription form:', 'amr-newsletters' ); ?>
		<code>[amr_newsletters]</code>
	</p>

	<form method="post" action="options.php">
		<?php settings_fields( 'amr_newsletters_settings_group' ); ?>

		<h2><?php esc_html_e( 'Sender', 'amr-newsletters' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="amr_nl_from_name"><?php esc_html_e( 'From name', 'amr-newsletters' ); ?></label></th>
				<td>
					<input type="text" id="amr_nl_from_name" name="<?php echo esc_attr( Amr_Newsletters_Settings::OPTION ); ?>[from_name]" class="regular-text" value="<?php echo esc_attr( $settings['from_name'] ); ?>" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="amr_nl_from_email"><?php esc_html_e( 'From email', 'amr-newsletters' ); ?></label></th>
				<td>
					<input type="email" id="amr_nl_from_email" name="<?php echo esc_attr( Amr_Newsletters_Settings::OPTION ); ?>[from_email]" class="regular-text" value="<?php echo esc_attr( $settings['from_email'] ); ?>" />
					<p class="description"><?php esc_html_e( 'Use an address on your own domain to avoid spam filtering.', 'amr-newsletters' ); ?></p>
				</td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Confirmation email', 'amr-newsletters' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="amr_nl_confirm_subject"><?php esc_html_e( 'Subject', 'amr-newsletters' ); ?></label></th>
				<td>
					<input type="text" id="amr_nl_confirm_subject" name="<?php echo esc_attr( Amr_Newsletters_Settings::OPTION ); ?>[confirm_subject]" class="large-text" value="<?php echo esc_attr( $settings['confirm_subject'] ); ?>" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="amr_nl_confirm_body"><?php esc_html_e( 'Body (HTML)', 'amr-newsletters' ); ?></label></th>
				<td>
					<textarea id="amr_nl_confirm_body" name="<?php echo esc_attr( Amr_Newsletters_Settings::OPTION ); ?>[confirm_body]" rows="10" class="large-text code"><?php echo esc_textarea( $settings['confirm_body'] ); ?></textarea>
					<p class="description">
						<?php esc_html_e( 'Available placeholders:', 'amr-newsletters' ); ?>
						<code>{site_name}</code> <code>{email}</code> <code>{name}</code> <code>{confirm_url}</code> <code>{unsubscribe_url}</code>
					</p>
				</td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Messages', 'amr-newsletters' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="amr_nl_success_message"><?php esc_html_e( 'After signup (awaiting confirmation)', 'amr-newsletters' ); ?></label></th>
				<td>
					<input type="text" id="amr_nl_success_message" name="<?php echo esc_attr( Amr_Newsletters_Settings::OPTION ); ?>[success_message]" class="large-text" value="<?php echo esc_attr( $settings['success_message'] ); ?>" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="amr_nl_confirmed_message"><?php esc_html_e( 'After confirmation', 'amr-newsletters' ); ?></label></th>
				<td>
					<input type="text" id="amr_nl_confirmed_message" name="<?php echo esc_attr( Amr_Newsletters_Settings::OPTION ); ?>[confirmed_message]" class="large-text" value="<?php echo esc_attr( $settings['confirmed_message'] ); ?>" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="amr_nl_unsubscribed_message"><?php esc_html_e( 'After unsubscribe', 'amr-newsletters' ); ?></label></th>
				<td>
					<input type="text" id="amr_nl_unsubscribed_message" name="<?php echo esc_attr( Amr_Newsletters_Settings::OPTION ); ?>[unsubscribed_message]" class="large-text" value="<?php echo esc_attr( $settings['unsubscribed_message'] ); ?>" />
				</td>
			</tr>
		</table>

		<?php submit_button(); ?>
	</form>
</div>
