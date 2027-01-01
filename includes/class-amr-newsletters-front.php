<?php
/**
 * Public-facing newsletter logic: shortcode, subscription, confirmation.
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/includes
 */

/**
 * Front-end controller.
 */
class Amr_Newsletters_Front {

	/**
	 * Shortcode tag.
	 */
	const SHORTCODE = 'amr_newsletters';

	/**
	 * Register the shortcode output.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'placeholder' => __( 'Enter your email address', 'amr-newsletters' ),
				'button'      => __( 'Subscribe', 'amr-newsletters' ),
				'name'        => '0',
				'title'       => '',
			),
			$atts,
			self::SHORTCODE
		);

		$show_name = in_array( (string) $atts['name'], array( '1', 'true', 'yes', 'on' ), true );
		$nonce     = wp_create_nonce( 'amr_newsletters_subscribe' );
		$action    = admin_url( 'admin-post.php' );

		ob_start();
		?>
		<div class="amr-nl" id="amr-newsletters">
			<form class="amr-nl-form" method="post" action="<?php echo esc_url( $action ); ?>">
				<input type="hidden" name="action" value="amr_newsletters_subscribe" />
				<input type="hidden" name="amr_nl_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
				<input type="hidden" name="amr_nl_redirect" value="<?php echo esc_url( $this->current_url() ); ?>" />

				<?php if ( '' !== (string) $atts['title'] ) : ?>
					<p class="amr-nl-title"><?php echo esc_html( $atts['title'] ); ?></p>
				<?php endif; ?>

				<div class="amr-nl-fields">
					<?php if ( $show_name ) : ?>
						<label class="amr-nl-label">
							<span class="screen-reader-text"><?php esc_html_e( 'Your name', 'amr-newsletters' ); ?></span>
							<input type="text" class="amr-nl-input amr-nl-name" name="amr_nl_name" placeholder="<?php esc_attr_e( 'Your name (optional)', 'amr-newsletters' ); ?>" autocomplete="name" />
						</label>
					<?php endif; ?>

					<label class="amr-nl-label">
						<span class="screen-reader-text"><?php esc_html_e( 'Email address', 'amr-newsletters' ); ?></span>
						<input type="email" class="amr-nl-input amr-nl-email" name="amr_nl_email" placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>" required autocomplete="email" />
					</label>

					<button type="submit" class="amr-nl-button"><?php echo esc_html( $atts['button'] ); ?></button>
				</div>

				<p class="amr-nl-message" role="status" aria-live="polite"></p>
			</form>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * AJAX subscription handler.
	 */
	public function ajax_subscribe() {
		check_ajax_referer( 'amr_newsletters_subscribe', 'nonce' );

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';

		$result = $this->process_subscription( $email, $name );

		if ( in_array( $result['status'], array( 'pending', 'resent', 'exists' ), true ) ) {
			wp_send_json_success( array( 'message' => $result['message'], 'status' => $result['status'] ) );
		}

		wp_send_json_error( array( 'message' => $result['message'], 'status' => $result['status'] ), 400 );
	}

	/**
	 * Non-JS subscription handler (admin-post.php).
	 */
	public function handle_subscribe_post() {
		$nonce = isset( $_POST['amr_nl_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['amr_nl_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'amr_newsletters_subscribe' ) ) {
			$this->redirect_with_notice( 'error' );
		}

		$email = isset( $_POST['amr_nl_email'] ) ? sanitize_email( wp_unslash( $_POST['amr_nl_email'] ) ) : '';
		$name  = isset( $_POST['amr_nl_name'] ) ? sanitize_text_field( wp_unslash( $_POST['amr_nl_name'] ) ) : '';

		$redirect = isset( $_POST['amr_nl_redirect'] ) ? wp_unslash( $_POST['amr_nl_redirect'] ) : home_url( '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$redirect = wp_validate_redirect( $redirect, home_url( '/' ) );

		$result = $this->process_subscription( $email, $name );

		$this->redirect_with_notice( $result['status'], $redirect );
	}

	/**
	 * Confirmation handler (double opt-in).
	 */
	public function handle_confirm() {
		$token = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$pending = Amr_Newsletters_Storage::find_pending_by_token( $token );

		if ( $pending ) {
			// Move the pending subscription into the (confirmed-only) CSV.
			Amr_Newsletters_Storage::insert(
				array(
					'email'        => $pending['email'],
					'name'         => isset( $pending['name'] ) ? $pending['name'] : '',
					'status'       => 'confirmed',
					'token'        => $token,
					'created_at'   => isset( $pending['created_at'] ) ? $pending['created_at'] : current_time( 'mysql' ),
					'confirmed_at' => current_time( 'mysql' ),
					'ip'           => isset( $pending['ip'] ) ? $pending['ip'] : '',
				)
			);
			Amr_Newsletters_Storage::remove_pending( $pending['email'] );

			$this->redirect_with_notice( 'confirmed' );
		}

		// Already confirmed (e.g. the link was clicked twice).
		$row = Amr_Newsletters_Storage::find_by_token( $token );
		if ( $row && 'confirmed' === $row['status'] ) {
			$this->redirect_with_notice( 'confirmed' );
		}

		$this->redirect_with_notice( 'error' );
	}

	/**
	 * Unsubscribe handler.
	 */
	public function handle_unsubscribe() {
		$token = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Confirmed subscriber -> remove from the CSV (CSV holds confirmed only).
		$row = Amr_Newsletters_Storage::find_by_token( $token );
		if ( $row ) {
			Amr_Newsletters_Storage::delete( $row['id'] );
			$this->redirect_with_notice( 'unsubscribed' );
		}

		// Not-yet-confirmed subscriber -> drop the pending entry.
		$pending = Amr_Newsletters_Storage::find_pending_by_token( $token );
		if ( $pending ) {
			Amr_Newsletters_Storage::remove_pending( $pending['email'] );
			$this->redirect_with_notice( 'unsubscribed' );
		}

		$this->redirect_with_notice( 'error' );
	}

	/**
	 * Core subscription logic shared by AJAX and non-JS handlers.
	 *
	 * @param string $email Raw (already sanitized) email.
	 * @param string $name  Optional name.
	 * @return array{status:string,message:string}
	 */
	private function process_subscription( $email, $name = '' ) {
		$email = sanitize_email( $email );

		if ( empty( $email ) || ! is_email( $email ) ) {
			return array(
				'status'  => 'invalid',
				'message' => __( 'Please enter a valid email address.', 'amr-newsletters' ),
			);
		}

		// Already confirmed -> the CSV holds confirmed subscribers only.
		if ( Amr_Newsletters_Storage::find_by_email( $email ) ) {
			return array(
				'status'  => 'exists',
				'message' => __( 'You are already subscribed.', 'amr-newsletters' ),
			);
		}

		$pending = Amr_Newsletters_Storage::find_pending_by_email( $email );
		$token   = $this->generate_token();
		$ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$name    = ( '' !== $name ) ? $name : ( $pending && ! empty( $pending['name'] ) ? $pending['name'] : '' );

		// Unconfirmed subscribers are held in an option, not in the CSV.
		Amr_Newsletters_Storage::add_pending(
			$email,
			array(
				'name'       => $name,
				'token'      => $token,
				'created_at' => current_time( 'mysql' ),
				'ip'         => $ip,
			)
		);

		$sent = Amr_Newsletters_Mailer::send_confirmation( $email, $token, $name );

		if ( ! $sent ) {
			return array(
				'status'  => 'error',
				'message' => __( 'We could not send the confirmation email. Please try again later.', 'amr-newsletters' ),
			);
		}

		if ( $pending ) {
			return array(
				'status'  => 'resent',
				'message' => __( 'We sent you a confirmation email. Please check your inbox.', 'amr-newsletters' ),
			);
		}

		return array(
			'status'  => 'pending',
			'message' => Amr_Newsletters_Settings::get( 'success_message' ),
		);
	}

	/**
	 * Output a floating notice when redirected back with a result.
	 */
	public function render_notice() {
		$key = isset( $_GET['amr_newsletters'] ) ? sanitize_key( wp_unslash( $_GET['amr_newsletters'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' === $key ) {
			return;
		}

		$type = in_array( $key, array( 'pending', 'resent', 'confirmed', 'unsubscribed' ), true ) ? 'success' : 'error';

		printf(
			'<div class="amr-nl-notice amr-nl-notice--%1$s" role="status"><span>%2$s</span><button type="button" class="amr-nl-notice-close" aria-label="%3$s">&times;</button></div>',
			esc_attr( $type ),
			esc_html( $this->message_for_key( $key ) ),
			esc_attr__( 'Dismiss', 'amr-newsletters' )
		);
	}

	/**
	 * Resolve a notice key to a message.
	 *
	 * @param string $key Notice key.
	 * @return string
	 */
	private function message_for_key( $key ) {
		switch ( $key ) {
			case 'pending':
				return Amr_Newsletters_Settings::get( 'success_message' );
			case 'resent':
				return __( 'We sent you a confirmation email. Please check your inbox.', 'amr-newsletters' );
			case 'confirmed':
				return Amr_Newsletters_Settings::get( 'confirmed_message' );
			case 'unsubscribed':
				return Amr_Newsletters_Settings::get( 'unsubscribed_message' );
			case 'exists':
				return __( 'You are already subscribed.', 'amr-newsletters' );
			case 'invalid':
				return __( 'Please enter a valid email address.', 'amr-newsletters' );
			default:
				return __( 'Something went wrong. Please try again.', 'amr-newsletters' );
		}
	}

	/**
	 * Redirect back with a notice query arg.
	 *
	 * @param string $key      Notice key.
	 * @param string $redirect Redirect target (default: home).
	 */
	private function redirect_with_notice( $key, $redirect = '' ) {
		if ( '' === $redirect ) {
			$redirect = home_url( '/' );
		}

		$redirect = add_query_arg( 'amr_newsletters', $key, $redirect );

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Generate an opaque token.
	 *
	 * @return string
	 */
	private function generate_token() {
		return bin2hex( random_bytes( 20 ) );
	}

	/**
	 * Current front-end URL.
	 *
	 * @return string
	 */
	private function current_url() {
		$scheme = is_ssl() ? 'https' : 'http';
		$host   = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		return $scheme . '://' . $host . $uri;
	}
}
