<?php
/**
 * Plugin Name: Katx Disclaimers
 * Description: This Plugin is used for Adding Disclaimers.
 * Version:     1.0
 * Text Domain: katx-disclaimers
 *
 * @package katx-disclaimers
 */

define( 'KATX_DISCLAIMERS_PATH', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
define( 'KATX_DISCLAIMERS_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
define( 'KATX_DISCLAIMERS_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// phpcs:disable WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant
require_once KATX_DISCLAIMERS_PATH . '/inc/helpers/autoloader.php';

/**
 * To load plugin manifest class.
 *
 * @return void
 */
function katx_disclaimers_plugin_loader() {
	\KATX_DISCLAIMERS\Katx_Disclaimers\Inc\Plugin::get_instance();
}

katx_disclaimers_plugin_loader();
