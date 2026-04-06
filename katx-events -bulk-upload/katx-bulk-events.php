<?php
/**
 * Plugin Name: Katx Events Bulk Upload
 * Description: This Plugin is used for Adding Events.
 * Version:     1.0
 * Text Domain: katx-events
 *
 * @package katx-events
 */

define( 'KATX_EVENTS_BULK_PATH', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
define( 'KATX_EVENTS_BULK_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
define( 'KATX_EVENTS_PLUGIN_BULK_PATH', plugin_dir_path( __FILE__ ) );

// phpcs:disable WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant
require_once KATX_EVENTS_BULK_PATH . '/inc/helpers/autoloader.php';

/**
 * To load plugin manifest class.
 *
 * @return void
 */
function katx_bulk_events_plugin_loader() {
	\KATX_BULK_EVENTS\Katx_Bulk_Events\Inc\Plugin::get_instance();
}

katx_bulk_events_plugin_loader();
