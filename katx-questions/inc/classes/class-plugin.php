<?php
/**
 * Plugin manifest class.
 *
 * @package katx-questions
 */

namespace KATX_QUESTIONS\Katx_Questions\Inc;

use \KATX_QUESTIONS\Katx_Questions\Inc\Traits\Singleton;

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
		Katx_Questions::get_instance();
	}
}
