<?php
/**
 * Plugin manifest class.
 *
 * @package katx-disclaimers
 */

namespace KATX_DISCLAIMERS\Katx_Disclaimers\Inc;

use \KATX_DISCLAIMERS\Katx_Disclaimers\Inc\Traits\Singleton;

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
		Katx_Disclaimers::get_instance();
	}
}
