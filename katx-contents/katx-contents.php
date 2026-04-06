<?php
/**
 * Plugin Name: Katx Contents
 * Description: This Plugin is used for Adding Articles, Photos, Audios, Videos.
 * Version:     1.0
 * Text Domain: katx-contents
 *
 * @package katx-contents
 */

define( 'KATX_CONTENTS_PATH', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
define( 'KATX_CONTENTS_URL', untrailingslashit( plugin_dir_url( __FILE__ ) ) );
define( 'KATX_CONTENTS_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// phpcs:disable WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant
require_once KATX_CONTENTS_PATH . '/inc/helpers/autoloader.php';

/**
 * To load plugin manifest class.
 *
 * @return void
 */
function katx_contents_plugin_loader() {
	\KATX_CONTENTS\Katx_Contents\Inc\Plugin::get_instance();
}

katx_contents_plugin_loader();
