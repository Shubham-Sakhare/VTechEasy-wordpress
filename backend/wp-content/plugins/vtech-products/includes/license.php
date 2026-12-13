<?php
/**
 * License key generation and activation logic.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Generate a unique license key in XXXX-XXXX-XXXX-XXXX format. */
function vtprod_generate_license_key() {
	do {
		$segments = array();
		for ( $i = 0; $i < 4; $i++ ) {
			$segments[] = strtoupper( substr( bin2hex( random_bytes( 2 ) ), 0, 4 ) );
		}
		$key = implode( '-', $segments );
	} while ( vtprod_license_key_exists( $key ) );

	return $key;
}

/** Check if a license key already exists in the DB. */
function vtprod_license_key_exists( $key ) {
	global $wpdb;
	return (bool) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT id FROM {$wpdb->prefix}vtprod_licenses WHERE license_key = %s",
			$key
		)
	);
}

/** Create a license record after a successful payment. */
function vtprod_create_license( $order_id, $product_id, $user_id ) {
	global $wpdb;

	$key = vtprod_generate_license_key();

	$wpdb->insert(
		$wpdb->prefix . 'vtprod_licenses',
		array(
			'order_id'   => (int) $order_id,
			'product_id' => (int) $product_id,
			'user_id'    => (int) $user_id,
			'license_key'=> $key,
			'status'     => 'inactive',
		),
		array( '%d', '%d', '%d', '%s', '%s' )
	);

	return array(
		'id'          => $wpdb->insert_id,
		'license_key' => $key,
	);
}

/**
 * Activate a license on a device.
 *
 * Rules:
 *  - Single license: exactly one device_id allowed.
 *  - If the license is already activated on this device_id → return success (idempotent).
 *  - If the license is activated on a DIFFERENT device → return error.
 */
function vtprod_activate_license( $license_key, $device_id, $user_id ) {
	global $wpdb;

	$license = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}vtprod_licenses WHERE license_key = %s",
			sanitize_text_field( $license_key )
		),
		ARRAY_A
	);

	if ( ! $license ) {
		return new WP_Error( 'vtprod_invalid_key', 'License key not found.' );
	}

	if ( (int) $license['user_id'] !== (int) $user_id ) {
		return new WP_Error( 'vtprod_unauthorized', 'This license does not belong to your account.' );
	}

	$product     = vtprod_get_product( (int) $license['product_id'] );
	$license_type = $product['license_type'] ?? 'single';

	if ( 'inactive' === $license['status'] ) {
		// First activation
		$wpdb->update(
			$wpdb->prefix . 'vtprod_licenses',
			array(
				'status'              => 'active',
				'activated_device_id' => sanitize_text_field( $device_id ),
				'activated_at'        => current_time( 'mysql' ),
			),
			array( 'id' => (int) $license['id'] ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);

		return array( 'success' => true, 'message' => 'License activated successfully.' );
	}

	if ( 'active' === $license['status'] ) {
		if ( 'unlimited' === $license_type ) {
			return array( 'success' => true, 'message' => 'License is active.' );
		}
		if ( $license['activated_device_id'] === sanitize_text_field( $device_id ) ) {
			return array( 'success' => true, 'message' => 'License already active on this device.' );
		}
		return new WP_Error( 'vtprod_device_locked', 'This license is already active on another device. Contact support to transfer it.' );
	}

	if ( 'revoked' === $license['status'] ) {
		return new WP_Error( 'vtprod_revoked', 'This license has been revoked.' );
	}

	return new WP_Error( 'vtprod_unknown', 'Unknown license status.' );
}

/** Verify (check) a license is active on the given device. */
function vtprod_verify_license( $license_key, $device_id ) {
	global $wpdb;

	$license = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}vtprod_licenses WHERE license_key = %s",
			sanitize_text_field( $license_key )
		),
		ARRAY_A
	);

	if ( ! $license ) {
		return array( 'valid' => false, 'reason' => 'invalid_key' );
	}
	if ( 'active' !== $license['status'] ) {
		return array( 'valid' => false, 'reason' => $license['status'] );
	}

	$product      = vtprod_get_product( (int) $license['product_id'] );
	$license_type = $product['license_type'] ?? 'single';

	if ( 'unlimited' !== $license_type && $license['activated_device_id'] !== sanitize_text_field( $device_id ) ) {
		return array( 'valid' => false, 'reason' => 'device_mismatch' );
	}

	return array(
		'valid'      => true,
		'product_id' => (int) $license['product_id'],
		'product'    => $product ? $product['title'] : '',
	);
}
