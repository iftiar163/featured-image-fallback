<?php

/**
 * Plugin Name:       Featured Image Fallback
 * Plugin URI:        https://yourwebsite.com/my-awesome-plugin
 * Description:       Automatically displays a default featured image when none is set.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Iftiar Hossain
 * Author URI:        https://www.iftiarhossain.com
 * License:           GPL-2.0-or-later
 * Text Domain:       featured-image-fallback
 * Domain Path:       /languages
 */

// Prevent direct access
if (! defined('ABSPATH')) {
    exit;
}

define('FIF_VERSION', '1.0.0');
define('FIF_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('FIF_PLUGIN_URL', plugin_dir_url(__FILE__));

// Load the main class
require_once FIF_PLUGIN_DIR . 'includes/class-featured-image-fallback.php';

// Initialize the plugin
function run_featured_image_fallback()
{
    Featured_Image_Fallback::get_instance()->run();
}
add_action('plugins_loaded', 'run_featured_image_fallback');
