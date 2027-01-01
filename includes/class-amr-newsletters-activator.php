<?php
/**
 * Fired during plugin activation.
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/includes
 */

/**
 * Runs on activation.
 */
class Amr_Newsletters_Activator {

	/**
	 * Set up default options and the storage directory.
	 */
	public static function activate() {
		require_once AMR_NEWSLETTERS_DIR . 'includes/class-amr-newsletters-settings.php';
		require_once AMR_NEWSLETTERS_DIR . 'includes/class-amr-newsletters-storage.php';

		if ( false === get_option( Amr_Newsletters_Settings::OPTION ) ) {
			add_option( Amr_Newsletters_Settings::OPTION, Amr_Newsletters_Settings::defaults() );
		}

		// Create the uploads directory and subscribers.csv file.
		Amr_Newsletters_Storage::ensure();
	}
}
