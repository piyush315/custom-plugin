<?php
/**
 * Plugin Name: Katx Facilitation
 * Description: This Plugin is used for Adding Disclaimers.
 * Version:     1.0
 * Text Domain: katx-disclaimers
 *
 * @package katx-disclaimers
 */

define( 'KATX_FACILITATION_PATH', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
define( 'KATX_FACILITATION_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
define( 'KATX_FACILITATION_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// phpcs:disable WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant
require_once KATX_FACILITATION_PATH . '/inc/helpers/autoloader.php';
include_once(plugin_dir_path(__FILE__) . '/inc/katx-services-meta-box.php');



/**
 * To load plugin manifest class.
 *
 * @return void
 */
function katx_facilitation_plugin_loader() {
	\KATX_FACILITATION\Katx_Facilitation\Inc\Plugin::get_instance();
}

katx_facilitation_plugin_loader();
