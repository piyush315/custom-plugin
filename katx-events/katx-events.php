<?php
/**
 * Plugin Name: Katx Events
 * Description: This Plugin is used for Adding Events.
 * Version:     1.0
 * Text Domain: katx-events
 *
 * @package katx-events
 */

define( 'KATX_EVENTS_PATH', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
define( 'KATX_EVENTS_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
define( 'KATX_EVENTS_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// phpcs:disable WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant
require_once KATX_EVENTS_PATH . '/inc/helpers/autoloader.php';

/**
 * To load plugin manifest class.
 *
 * @return void
 */
function katx_events_plugin_loader() {
	\KATX_EVENTS\Katx_Events\Inc\Plugin::get_instance();
}

katx_events_plugin_loader();
