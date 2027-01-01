<?php
/**
 * Fired during plugin deactivation.
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/includes
 */

/**
 * Runs on deactivation.
 */
class Amr_Newsletters_Deactivator {

	/**
	 * Clean up temporary state.
	 */
	public static function deactivate() {
		// Nothing persistent to clean up on deactivation (data is kept).
	}
}
