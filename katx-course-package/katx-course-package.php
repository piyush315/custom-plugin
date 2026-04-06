<?php
/**
 * Plugin Name: Katx Course Package
 * Description: This Plugin is used for Adding Courses.
 * Version:     1.0
 * Text Domain: katx-courses
 *
 * @package katx-courses
 */

define( 'KATX_COURSE_PACKAGE_PATH', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
define( 'KATX_COURSE_PACKAGE_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
define( 'KATX_COURSE_PACKAGE_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// phpcs:disable WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant
require_once KATX_COURSE_PACKAGE_PATH . '/inc/helpers/autoloader.php';

/**
 * To load plugin manifest class.
 *
 * @return void
 */
function katx_course_package_loader() {
	\KATX_COURSE_PACKAGE\Katx_Course_Package\Inc\Plugin::get_instance();
}

katx_course_package_loader();
