<?php
/**
 * Plugin manifest class.
 *
 * @package katx-contents
 */

namespace KATX_CONTENTS\Katx_Contents\Inc;

use \KATX_CONTENTS\Katx_Contents\Inc\Traits\Singleton;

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
		Katx_Contents::get_instance();
	}
}
