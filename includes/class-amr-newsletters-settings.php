<?php
/**
 * Plugin settings.
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/includes
 */

/**
 * Read / write plugin settings stored in a single option.
 */
class Amr_Newsletters_Settings {

	/**
	 * Option key used for plugin settings.
	 */
	const OPTION = 'amr_newsletters_settings';

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		return array(
			'from_name'            => $site_name,
			'from_email'           => get_option( 'admin_email' ),
			'confirm_subject'      => __( 'Please confirm your subscription to', 'amr-newsletters' ) . ' {site_name}',
			'confirm_body'         => self::default_body(),
			'success_message'      => __( 'Thanks! Please check your inbox to confirm your subscription.', 'amr-newsletters' ),
			'confirmed_message'    => __( 'Your subscription is confirmed. Thank you!', 'amr-newsletters' ),
			'unsubscribed_message' => __( 'You have been unsubscribed.', 'amr-newsletters' ),
		);
	}

	/**
	 * Default confirmation email body.
	 *
	 * @return string
	 */
	public static function default_body() {
		return '<p>' . esc_html__( 'Hi,', 'amr-newsletters' ) . '</p>' .
			'<p>' . esc_html__( 'Please confirm your subscription to {site_name} by clicking the link below:', 'amr-newsletters' ) . '</p>' .
			'<p><a href="{confirm_url}">' . esc_html__( 'Confirm my subscription', 'amr-newsletters' ) . '</a></p>' .
			'<p>' . esc_html__( 'If you did not request this, you can safely ignore this email.', 'amr-newsletters' ) . '</p>' .
			'<p><small><a href="{unsubscribe_url}">' . esc_html__( 'Unsubscribe', 'amr-newsletters' ) . '</a></small></p>';
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, self::defaults() );
	}

	/**
	 * Get a single setting.
	 *
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Fallback value.
	 * @return mixed
	 */
	public static function get( $key, $fallback = '' ) {
		$all = self::all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Sanitize the settings input.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$output = self::defaults();

		$output['from_name']  = isset( $input['from_name'] ) ? sanitize_text_field( $input['from_name'] ) : $output['from_name'];
		$output['from_email'] = isset( $input['from_email'] ) ? sanitize_email( $input['from_email'] ) : $output['from_email'];

		if ( empty( $output['from_email'] ) || ! is_email( $output['from_email'] ) ) {
			$output['from_email'] = get_option( 'admin_email' );
		}

		$output['confirm_subject'] = isset( $input['confirm_subject'] ) ? sanitize_text_field( $input['confirm_subject'] ) : $output['confirm_subject'];
		$output['confirm_body']    = isset( $input['confirm_body'] ) ? wp_kses_post( $input['confirm_body'] ) : $output['confirm_body'];

		foreach ( array( 'success_message', 'confirmed_message', 'unsubscribed_message' ) as $key ) {
			$output[ $key ] = isset( $input[ $key ] ) ? sanitize_text_field( $input[ $key ] ) : $output[ $key ];
		}

		return $output;
	}
}
