<?php
/**
 * Plugin Name: Katx Courses
 * Description: This Plugin is used for Adding Courses.
 * Version:     1.0
 * Text Domain: katx-courses
 *
 * @package katx-courses
 */

define( 'KATX_COURSES_PATH', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
define( 'KATX_COURSES_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
define( 'KATX_COURSES_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// phpcs:disable WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant
require_once KATX_COURSES_PATH . '/inc/helpers/autoloader.php';

/**
 * To load plugin manifest class.
 *
 * @return void
 */
function katx_courses_plugin_loader() {
	\KATX_COURSES\Katx_Courses\Inc\Plugin::get_instance();
}

katx_courses_plugin_loader();
