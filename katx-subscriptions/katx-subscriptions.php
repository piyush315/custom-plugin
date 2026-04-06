<?php
/**
 * Plugin Name: Katx Subscriptions
 * Description: This Plugin is used for Managing Subscriptions.
 * Version:     1.0
 * Text Domain: katx-subscriptions
 *
 * @package katx-subscriptions
 */

define( 'KATX_SUBSCRIPTIONS_PATH', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
define( 'KATX_SUBSCRIPTIONS_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
define( 'KATX_SUBSCRIPTIONS_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// phpcs:disable WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant
require_once KATX_SUBSCRIPTIONS_PATH . '/inc/helpers/autoloader.php';

/**
 * To load plugin manifest class.
 *
 * @return void
 */
function katx_subscriptions_plugin_loader() {
	\KATX_SUBSCRIPTIONS\Katx_Subscriptions\Inc\Plugin::get_instance();
}

katx_subscriptions_plugin_loader();