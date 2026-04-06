<?php
/**
 * Plugin Name: Katx Profiles
 * Description: This Plugin is used for Managing Profile.
 * Version:     1.0
 * Text Domain: katx-profiles
 *
 * @package katx-profiles
 */

define( 'KATX_PROFILES_PATH', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
define( 'KATX_PROFILES_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
define( 'KATX_PROFILES_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// phpcs:disable WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant
require_once KATX_PROFILES_PATH . '/inc/helpers/autoloader.php';

/**
 * To load plugin manifest class.
 *
 * @return void
 */
function katx_profiles_plugin_loader() {
	\KATX_PROFILES\Katx_Profiles\Inc\Plugin::get_instance();
}

katx_profiles_plugin_loader();
