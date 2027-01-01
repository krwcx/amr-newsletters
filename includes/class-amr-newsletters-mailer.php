<?php
/**
 * Confirmation / notification emails.
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/includes
 */

/**
 * Build and send plugin emails through wp_mail().
 */
class Amr_Newsletters_Mailer {

	/**
	 * Build the confirmation (and unsubscribe) URL for a token.
	 *
	 * @param string $action admin-post action name.
	 * @param string $token  Subscriber token.
	 * @return string
	 */
	public static function url( $action, $token ) {
		return add_query_arg(
			array(
				'action' => $action,
				'token'  => $token,
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Send the double opt-in confirmation email.
	 *
	 * @param string $email Recipient email.
	 * @param string $token Subscriber token.
	 * @param string $name  Optional recipient name.
	 * @return bool True when wp_mail accepted the message.
	 */
	public static function send_confirmation( $email, $token, $name = '' ) {
		$settings = Amr_Newsletters_Settings::all();

		$confirm_url     = self::url( 'amr_newsletters_confirm', $token );
		$unsubscribe_url = self::url( 'amr_newsletters_unsubscribe', $token );

		$replacements = array(
			'{site_name}'       => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'{email}'           => $email,
			'{name}'            => $name,
			'{confirm_url}'     => esc_url( $confirm_url ),
			'{unsubscribe_url}' => esc_url( $unsubscribe_url ),
		);

		$subject = strtr( (string) $settings['confirm_subject'], $replacements );
		$body    = strtr( (string) $settings['confirm_body'], $replacements );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		$from_email = sanitize_email( $settings['from_email'] );
		if ( is_email( $from_email ) ) {
			$from_name = trim( (string) $settings['from_name'] );
			$headers[] = sprintf(
				'From: %s<%s>',
				'' !== $from_name ? $from_name . ' ' : '',
				$from_email
			);
		}

		/**
		 * Filter the confirmation message before it is sent.
		 *
		 * @param array  $message subject/body/headers.
		 * @param string $email   Recipient email.
		 */
		$message = apply_filters(
			'amr_newsletters_confirmation_mail',
			array(
				'subject' => $subject,
				'body'    => $body,
				'headers' => $headers,
			),
			$email
		);

		return wp_mail( $email, $message['subject'], $message['body'], $message['headers'] );
	}
}
