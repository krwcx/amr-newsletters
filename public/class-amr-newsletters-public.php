<?php
/**
 * The public-facing assets of the plugin.
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/public
 */

/**
 * Public hooks.
 */
class Amr_Newsletters_Public {

	/**
	 * Plugin name.
	 *
	 * @var string
	 */
	private $plugin_name;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	private $version;

	/**
	 * Initialize the class.
	 *
	 * @param string $plugin_name Plugin name.
	 * @param string $version     Plugin version.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Enqueue public styles.
	 */
	public function enqueue_styles() {
		wp_enqueue_style(
			$this->plugin_name,
			AMR_NEWSLETTERS_URL . 'public/css/amr-newsletters-public.css',
			array(),
			Amr_Newsletters::asset_version( 'public/css/amr-newsletters-public.css' ),
			'all'
		);
	}

	/**
	 * Enqueue public scripts.
	 */
	public function enqueue_scripts() {
		wp_enqueue_script(
			$this->plugin_name,
			AMR_NEWSLETTERS_URL . 'public/js/amr-newsletters-public.js',
			array(),
			Amr_Newsletters::asset_version( 'public/js/amr-newsletters-public.js' ),
			true
		);

		wp_localize_script(
			$this->plugin_name,
			'amrNewsletters',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'amr_newsletters_subscribe' ),
				'error'   => __( 'Something went wrong. Please try again.', 'amr-newsletters' ),
			)
		);
	}
}
