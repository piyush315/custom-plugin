<?php
/**
 * Plugin Name: Katx Questions
 * Description: This Plugin is used for Managing Questions and Answers.
 * Version:     1.0
 * Text Domain: katx-questions
 *
 * @package katx-questions
 */

define( 'KATX_QUESTIONS_PATH', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
define( 'KATX_QUESTIONS_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
define( 'KATX_QUESTIONS_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// phpcs:disable WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant
require_once KATX_QUESTIONS_PATH . '/inc/helpers/autoloader.php';

/**
 * To load plugin manifest class.
 *
 * @return void
 */
function katx_questions_plugin_loader() {
	\KATX_QUESTIONS\Katx_Questions\Inc\Plugin::get_instance();
}

katx_questions_plugin_loader();
