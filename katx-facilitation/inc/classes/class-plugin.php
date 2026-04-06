<?php
/**
 * Plugin manifest class.
 *
 * @package katx-disclaimers
 */

namespace KATX_FACILITATION\Katx_Facilitation\Inc;

use \KATX_FACILITATION\Katx_Facilitation\Inc\Traits\Singleton;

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
		Katx_Facilitation::get_instance();
	}
}
