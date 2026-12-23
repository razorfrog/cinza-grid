<?php

/**
 * Plugin Name:       Cinza Grid
 * Plugin URI:        https://razorfrog.com/cinza-grid/
 * Description:       A minimal grid plugin.
 * Version:           2.3.2
 * Requires at least: 5.2
 * Requires PHP:      7.2
 * Author:            Razorfrog Web Design
 * Author URI:        https://razorfrog.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cinza-grid
 */

defined( 'ABSPATH' ) || exit;

define( 'CGRID_VERSION', '2.3.2' );

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
// Register scrips for frontend
/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

add_action( 'wp_enqueue_scripts', 'cgrid_scripts_frontend_init' );
function cgrid_scripts_frontend_init( $hook ) {

    // Register scripts only on frontend
    if ( is_admin() ) return;

    // CSS
    wp_register_style('animate', plugins_url('/assets/css/animate.min.css', __FILE__), array(), '4.1.2', false);
    wp_register_style('cgrid-frontend', plugins_url('/assets/css/frontend-style.css', __FILE__), array(), CGRID_VERSION, false);

    // JS
    wp_register_script('isotope', plugins_url('/assets/js/isotope.pkgd.min.js', __FILE__), array('jquery'), '2.2.2', false);
    // Loaded only on pages with a grid (the shortcode enqueues it), in the footer after the grids.
    wp_register_script('cgrid-frontend', plugins_url('/assets/js/frontend-script.js', __FILE__), array('jquery', 'isotope'), CGRID_VERSION, true);
}

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
// Register scrips for backend
/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

add_action( 'admin_enqueue_scripts', 'cgrid_add_script_to_cpt' );
function cgrid_add_script_to_cpt() {
    global $post_type;

    // Register scripts only on backend
    if ( !is_admin() ) return;

    // Admin
    wp_register_style('cgrid-admin', plugins_url('/assets/css/backend-admin.css', __FILE__), array(), CGRID_VERSION, false);
    wp_enqueue_style('cgrid-admin');

    // Register scripts below only on cgrid CPT pages only
    if( $post_type != 'cinza_grid' ) return;

    // CSS
    wp_register_style('cgrid-backend-css', plugins_url('/assets/css/backend-style.css', __FILE__), array(), CGRID_VERSION, false);
    wp_enqueue_style('cgrid-backend-css');

    // JS
    wp_enqueue_script('cgrid-backend-js', plugins_url('/assets/js/backend-script.js', __FILE__), array('jquery'), CGRID_VERSION, false);
    wp_enqueue_media();
}

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
// Include plugin files
/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

define( 'CGRID_PATH', plugin_dir_path( __FILE__ ) );
include_once( CGRID_PATH . 'includes/backend-cpts.php' );
include_once( CGRID_PATH . 'includes/backend-shortcodes.php' );

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
// Activation hook
/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

register_activation_hook( __FILE__, 'cgrid_activate' );
function cgrid_activate() {

    // Register CPT
    cgrid_register_post_type();

    // Reset permalinks
    flush_rewrite_rules();
}

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
// Deactivation hook
/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

register_deactivation_hook( __FILE__, 'cgrid_deactivate' );
function cgrid_deactivate() {

    // Unregister CPT
    unregister_post_type( 'cinza_grid' );

    // Reset permalinks
    flush_rewrite_rules();
}

?>
