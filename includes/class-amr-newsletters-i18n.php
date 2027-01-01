<?php
/**
 * Define the internationalization functionality.
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/includes
 */

/**
 * Load the plugin text domain for translation.
 */
class Amr_Newsletters_i18n {

	/**
	 * Load the plugin text domain for translation.
	 */
	public function load_plugin_textdomain() {
		load_plugin_textdomain(
			'amr-newsletters',
			false,
			dirname( AMR_NEWSLETTERS_BASENAME ) . '/languages/'
		);
	}
}
