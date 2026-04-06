<?php
/**
 * Plugin manifest class.
 *
 * @package katx-profiles
 */

namespace KATX_PROFILES\Katx_Profiles\Inc;

use \KATX_PROFILES\Katx_Profiles\Inc\Traits\Singleton;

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
		Katx_Profiles::get_instance();
	}
}
