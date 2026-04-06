<?php
/**
 * Plugin manifest class.
 *
 * @package katx-events
 */

namespace KATX_BULK_EVENTS\Katx_Bulk_Events\Inc;

use \KATX_BULK_EVENTS\Katx_Bulk_Events\Inc\Traits\Singleton;

/**
 * Class Plugin
 */
class Plugin {

	use Singleton;

	/**
	 * Construct method.
	 */
	protected function __construct() {

		// Load plugin classes.
		Katx_Bulk_Events::get_instance();
	}
}
