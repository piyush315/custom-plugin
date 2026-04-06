<?php
/**
 * Plugin Name: Katx Promocodes
 * Description: This Plugin is used for Managing Subscriptions.
 * Version:     1.0
 * Text Domain: katx-promocodes
 *
 * @package katx-promocodes
 */

define( 'KATX_PROMOCODES_PATH', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
define( 'KATX_PROMOCODES_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
define( 'KATX_PROMOCODES_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// phpcs:disable WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant
require_once KATX_PROMOCODES_PATH . '/inc/helpers/autoloader.php';

/**
 * To load plugin manifest class.
 *
 * @return void
 */
function katx_promocodes_plugin_loader() {
	\KATX_PROMOCODES\Katx_Promocodes\Inc\Plugin::get_instance();
}

katx_promocodes_plugin_loader();