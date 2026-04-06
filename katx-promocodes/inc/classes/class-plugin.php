<?php
/**
 * Plugin manifest class.
 *
 * @package katx-promocodes
 */

namespace KATX_PROMOCODES\Katx_Promocodes\Inc;

use \KATX_PROMOCODES\Katx_Promocodes\Inc\Traits\Singleton;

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
		Katx_Promocodes::get_instance();
	}
}
