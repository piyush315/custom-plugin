<?php
/**
 * Plugin manifest class.
 *
 * @package katx-courses
 */

namespace KATX_COURSE_PACKAGE\Katx_Course_Package\Inc;

use \KATX_COURSE_PACKAGE\Katx_Course_Package\Inc\Traits\Singleton;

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
		Katx_Course_Package::get_instance();
	}
}
