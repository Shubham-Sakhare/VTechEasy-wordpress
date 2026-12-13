<?php
/**
 * Database: creates custom tables for orders and licenses.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function vtprod_create_tables() {
	global $wpdb;
	$charset = $wpdb->get_charset_collate();

	// Orders table
	$sql_orders = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}vtprod_orders (
		id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		product_id      BIGINT UNSIGNED NOT NULL,
		user_id         BIGINT UNSIGNED NOT NULL DEFAULT 0,
		customer_name   VARCHAR(200)    NOT NULL DEFAULT '',
		customer_email  VARCHAR(200)    NOT NULL DEFAULT '',
		customer_phone  VARCHAR(50)     NOT NULL DEFAULT '',
		amount          DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
		currency        VARCHAR(10)     NOT NULL DEFAULT 'INR',
		razorpay_order_id   VARCHAR(100) NOT NULL DEFAULT '',
		razorpay_payment_id VARCHAR(100) NOT NULL DEFAULT '',
		razorpay_signature  VARCHAR(500) NOT NULL DEFAULT '',
		status          VARCHAR(20)     NOT NULL DEFAULT 'pending',
		created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
		updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY product_id (product_id),
		KEY user_id (user_id),
		KEY razorpay_order_id (razorpay_order_id),
		KEY status (status)
	) $charset;";

	// Licenses table
	$sql_licenses = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}vtprod_licenses (
		id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		order_id        BIGINT UNSIGNED NOT NULL,
		product_id      BIGINT UNSIGNED NOT NULL,
		user_id         BIGINT UNSIGNED NOT NULL DEFAULT 0,
		license_key     VARCHAR(60)     NOT NULL,
		status          VARCHAR(20)     NOT NULL DEFAULT 'inactive',
		activated_device_id VARCHAR(255) NOT NULL DEFAULT '',
		activated_at    DATETIME        DEFAULT NULL,
		expires_at      DATETIME        DEFAULT NULL,
		created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY license_key (license_key),
		KEY order_id (order_id),
		KEY user_id (user_id),
		KEY product_id (product_id)
	) $charset;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql_orders );
	dbDelta( $sql_licenses );
}
