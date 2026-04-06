<?php
/**
 * Plugin manifest class.
 *
 * @package katx-events
 */

namespace KATX_EVENTS\Katx_Events\Inc;

use \KATX_EVENTS\Katx_Events\Inc\Traits\Singleton;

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
		Katx_Events::get_instance();
	}
}
