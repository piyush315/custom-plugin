<?php
/**
 * Plugin manifest class.
 *
 * @package katx-subscriptions
 */

namespace KATX_SUBSCRIPTIONS\Katx_Subscriptions\Inc;

use \KATX_SUBSCRIPTIONS\Katx_Subscriptions\Inc\Traits\Singleton;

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
		Katx_Subscriptions::get_instance();
	}
}
