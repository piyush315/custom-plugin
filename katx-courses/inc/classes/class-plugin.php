<?php
/**
 * Plugin manifest class.
 *
 * @package katx-courses
 */

namespace KATX_COURSES\Katx_Courses\Inc;

use \KATX_COURSES\Katx_Courses\Inc\Traits\Singleton;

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
		Katx_Courses::get_instance();
	}
}
