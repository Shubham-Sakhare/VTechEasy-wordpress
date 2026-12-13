<?php
/**
 * Shared helpers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Return plugin settings stored in wp_options. */
function vtprod_settings() {
	return wp_parse_args(
		(array) get_option( 'vtprod_settings', array() ),
		array(
			'razorpay_key_id'     => '',
			'razorpay_key_secret' => '',
			'razorpay_mode'       => 'test',  // 'test' | 'live'
			'currency'            => 'INR',
			'from_email'          => get_option( 'admin_email' ),
			'from_name'           => get_option( 'blogname' ),
		)
	);
}

/** Format an amount with currency symbol. */
function vtprod_format_price( $amount, $currency = 'INR' ) {
	$symbols = array( 'INR' => '₹', 'USD' => '$', 'EUR' => '€' );
	$symbol  = isset( $symbols[ $currency ] ) ? $symbols[ $currency ] : $currency . ' ';
	return $symbol . number_format( (float) $amount, 2 );
}

/** Convert rupees to paise (Razorpay uses smallest currency unit). */
function vtprod_to_paise( $amount ) {
	return (int) round( (float) $amount * 100 );
}

/** Sanitise and get product data array from a post ID. */
function vtprod_get_product( $post_id ) {
	$post = get_post( (int) $post_id );
	if ( ! $post || 'vt_product' !== $post->post_type ) {
		return null;
	}

	$meta = get_post_meta( $post_id );

	return array(
		'id'            => $post_id,
		'title'         => $post->post_title,
		'slug'          => $post->post_name,
		'description'   => $post->post_content,
		'excerpt'       => $post->post_excerpt,
		'status'        => $post->post_status,
		'price'         => (float) ( $meta['_vtprod_price'][0] ?? 0 ),
		'sale_price'    => '' !== ( $meta['_vtprod_sale_price'][0] ?? '' )
							? (float) $meta['_vtprod_sale_price'][0]
							: null,
		'category'      => sanitize_text_field( $meta['_vtprod_category'][0] ?? '' ),
		'version'       => sanitize_text_field( $meta['_vtprod_version'][0] ?? '' ),
		'platform'      => sanitize_text_field( $meta['_vtprod_platform'][0] ?? '' ),
		'features'      => vtprod_unserialize( $meta['_vtprod_features'][0] ?? '' ),
		'screenshots'   => vtprod_unserialize( $meta['_vtprod_screenshots'][0] ?? '' ),
		'download_url'  => esc_url_raw( $meta['_vtprod_download_url'][0] ?? '' ),
		'thumbnail'     => vtprod_get_thumbnail( $post_id ),
		'gallery'       => vtprod_unserialize( $meta['_vtprod_gallery'][0] ?? '' ),
		'badge'         => sanitize_text_field( $meta['_vtprod_badge'][0] ?? '' ),
		'requirements'  => sanitize_textarea_field( $meta['_vtprod_requirements'][0] ?? '' ),
		'license_type'  => sanitize_text_field( $meta['_vtprod_license_type'][0] ?? 'single' ),
	);
}

/** Get all published products. */
function vtprod_get_products( $args = array() ) {
	$defaults = array(
		'post_type'      => 'vt_product',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'menu_order',
		'order'          => 'ASC',
	);
	$query = new WP_Query( wp_parse_args( $args, $defaults ) );

	$products = array();
	foreach ( $query->posts as $post ) {
		$p = vtprod_get_product( $post->ID );
		if ( $p ) {
			$products[] = $p;
		}
	}
	return $products;
}

/** Safe unserialize that also handles plain strings. */
function vtprod_unserialize( $value ) {
	if ( is_array( $value ) ) {
		return $value;
	}
	if ( is_string( $value ) && '' !== $value ) {
		$decoded = maybe_unserialize( $value );
		return is_array( $decoded ) ? $decoded : array();
	}
	return array();
}

/** Get featured image URL or placeholder. */
function vtprod_get_thumbnail( $post_id, $size = 'large' ) {
	$id = get_post_thumbnail_id( $post_id );
	if ( $id ) {
		$src = wp_get_attachment_image_src( $id, $size );
		if ( $src ) {
			return $src[0];
		}
	}
	return '';
}

/** Create Razorpay order via API. */
function vtprod_create_razorpay_order( $amount_paise, $currency, $receipt ) {
	$settings = vtprod_settings();
	$key_id   = $settings['razorpay_key_id'];
	$secret   = $settings['razorpay_key_secret'];

	if ( empty( $key_id ) || empty( $secret ) ) {
		return new WP_Error( 'vtprod_config', 'Razorpay credentials are not configured.' );
	}

	$body = wp_json_encode(
		array(
			'amount'   => $amount_paise,
			'currency' => $currency,
			'receipt'  => $receipt,
			'notes'    => array( 'source' => 'vtecheasy' ),
		)
	);

	$response = wp_remote_post(
		'https://api.razorpay.com/v1/orders',
		array(
			'headers' => array(
				'Content-Type'  => 'application/json',
				'Authorization' => 'Basic ' . base64_encode( $key_id . ':' . $secret ),
			),
			'body'    => $body,
			'timeout' => 15,
		)
	);

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( empty( $data['id'] ) ) {
		$msg = $data['error']['description'] ?? 'Unknown Razorpay error.';
		return new WP_Error( 'vtprod_razorpay', $msg );
	}

	return $data;
}

/** Verify Razorpay payment signature. */
function vtprod_verify_razorpay_signature( $order_id, $payment_id, $signature ) {
	$settings = vtprod_settings();
	$secret   = $settings['razorpay_key_secret'];

	$expected = hash_hmac( 'sha256', $order_id . '|' . $payment_id, $secret );
	return hash_equals( $expected, $signature );
}

/** Get a user's purchases (orders + license keys). */
function vtprod_get_user_purchases( $user_id ) {
	global $wpdb;

	$orders = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT o.*, l.license_key, l.status AS license_status, l.activated_at, l.expires_at, l.id AS license_id
			 FROM {$wpdb->prefix}vtprod_orders o
			 LEFT JOIN {$wpdb->prefix}vtprod_licenses l ON l.order_id = o.id
			 WHERE o.user_id = %d AND o.status = 'paid'
			 ORDER BY o.created_at DESC",
			(int) $user_id
		),
		ARRAY_A
	);

	$purchases = array();
	foreach ( $orders as $row ) {
		$product = vtprod_get_product( (int) $row['product_id'] );
		$purchases[] = array(
			'order_id'       => (int) $row['id'],
			'product'        => $product,
			'amount'         => (float) $row['amount'],
			'currency'       => $row['currency'],
			'purchased_at'   => $row['created_at'],
			'license_id'     => $row['license_id'] ? (int) $row['license_id'] : null,
			'license_key'    => $row['license_key'] ?? '',
			'license_status' => $row['license_status'] ?? 'inactive',
			'activated_at'   => $row['activated_at'] ?? null,
			'expires_at'     => $row['expires_at'] ?? null,
		);
	}

	return $purchases;
}
