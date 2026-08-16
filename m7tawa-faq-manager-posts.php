<?php
/**
 * Plugin Name:       M7tawa FAQ Manager for Posts
 * Description:       Add an accessible FAQ accordion and FAQPage schema to posts and other selected content types.
 * Version:           2.0.4
 * Author:            Ayman Abdullah
 * Author URI:        https://m7tawa.com
 * Text Domain:       m7tawa-faq-manager-posts
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package M7tawa_FAQ_Manager_Posts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'M7TAWAFAQ_VERSION', '2.0.4' );
define( 'M7TAWAFAQ_FILE', __FILE__ );
define( 'M7TAWAFAQ_DIR', plugin_dir_path( __FILE__ ) );
define( 'M7TAWAFAQ_URL', plugin_dir_url( __FILE__ ) );

require_once M7TAWAFAQ_DIR . 'includes/class-m7tawafaq-plugin.php';

/**
 * Returns the main plugin instance.
 *
 * @return M7tawaFAQ_Plugin
 */
function m7tawafaq() {
	return M7tawaFAQ_Plugin::instance();
}

m7tawafaq();
