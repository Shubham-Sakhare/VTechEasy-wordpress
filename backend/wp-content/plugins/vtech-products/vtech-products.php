<?php
/**
 * Plugin Name: VTech Products
 * Description: Sells digital software/plugins/apps with Razorpay payments, license key generation, and a user dashboard — all managed from the WordPress admin.
 * Version:     1.0.0
 * Author:      VTechEasy
 * Text Domain: vtech-products
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VTPROD_VERSION', '1.0.0' );
define( 'VTPROD_FILE',    __FILE__ );
define( 'VTPROD_DIR',     plugin_dir_path( __FILE__ ) );
define( 'VTPROD_URL',     plugin_dir_url( __FILE__ ) );

require_once VTPROD_DIR . 'includes/db.php';
require_once VTPROD_DIR . 'includes/helpers.php';
require_once VTPROD_DIR . 'includes/post-type.php';
require_once VTPROD_DIR . 'includes/meta-boxes.php';
require_once VTPROD_DIR . 'includes/admin-orders.php';
require_once VTPROD_DIR . 'includes/license.php';
require_once VTPROD_DIR . 'includes/email.php';
require_once VTPROD_DIR . 'includes/rest-api.php';

register_activation_hook( __FILE__, 'vtprod_activate' );

function vtprod_activate() {
	vtprod_create_tables();
	flush_rewrite_rules();
}

/**
 * Register product-related frontend pages so vtech-core knows about them
 * (sitemap, page-picker dropdowns, etc.).
 */
add_filter( 'vtech_pages', function ( $pages ) {
	$pages['products']  = array( 'label' => 'Products',  'path' => '/products',  'has_hero' => false );
	$pages['auth']      = array( 'label' => 'Auth',      'path' => '/auth',      'has_hero' => false );
	$pages['dashboard'] = array( 'label' => 'Dashboard', 'path' => '/dashboard', 'has_hero' => false );
	return $pages;
} );
