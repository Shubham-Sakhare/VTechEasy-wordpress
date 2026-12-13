<?php
/**
 * REST API endpoints for VTech Products.
 *
 * Public endpoints:
 *   GET  /vtech/v1/products              — list all published products
 *   GET  /vtech/v1/products/{id}         — single product detail
 *
 * Auth endpoints (require WP nonce or JWT):
 *   POST /vtech/v1/products/register     — register/login (creates WP user if needed)
 *   POST /vtech/v1/products/login        — login → returns token + user info
 *   GET  /vtech/v1/products/me           — current user info
 *   GET  /vtech/v1/products/dashboard    — purchases + licenses for logged-in user
 *   GET  /vtech/v1/products/download/{id}— signed download redirect for owned license
 *
 * Payment endpoints:
 *   POST /vtech/v1/products/create-order — create a Razorpay order
 *   POST /vtech/v1/products/verify-payment — verify signature + create license
 *
 * License endpoints (can be called from the user's software):
 *   POST /vtech/v1/products/license/activate — activate on this device
 *   POST /vtech/v1/products/license/verify   — verify license is valid
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'rest_api_init', 'vtprod_register_rest_routes' );

function vtprod_register_rest_routes() {

	/* ── Products ───────────────────────────────────── */

	register_rest_route( 'vtech/v1', '/products', array(
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => 'vtprod_rest_products',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'vtech/v1', '/products/(?P<id>\d+)', array(
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => 'vtprod_rest_product_single',
		'permission_callback' => '__return_true',
		'args'                => array(
			'id' => array( 'validate_callback' => fn( $v ) => is_numeric( $v ) ),
		),
	) );

	/* ── Auth ───────────────────────────────────────── */

	register_rest_route( 'vtech/v1', '/products/register', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'vtprod_rest_register',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'vtech/v1', '/products/login', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'vtprod_rest_login',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'vtech/v1', '/products/me', array(
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => 'vtprod_rest_me',
		'permission_callback' => 'vtprod_auth_check',
	) );

	register_rest_route( 'vtech/v1', '/products/dashboard', array(
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => 'vtprod_rest_dashboard',
		'permission_callback' => 'vtprod_auth_check',
	) );

	/* ── Payment ────────────────────────────────────── */

	register_rest_route( 'vtech/v1', '/products/create-order', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'vtprod_rest_create_order',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'vtech/v1', '/products/verify-payment', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'vtprod_rest_verify_payment',
		'permission_callback' => '__return_true',
	) );

	/* ── Download ───────────────────────────────────── */

	register_rest_route( 'vtech/v1', '/products/download/(?P<license_id>\d+)', array(
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => 'vtprod_rest_download',
		'permission_callback' => 'vtprod_auth_check',
	) );

	/* ── License ────────────────────────────────────── */

	register_rest_route( 'vtech/v1', '/products/license/activate', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'vtprod_rest_license_activate',
		'permission_callback' => '__return_true',
	) );

	register_rest_route( 'vtech/v1', '/products/license/verify', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'vtprod_rest_license_verify',
		'permission_callback' => '__return_true',
	) );
}

/* ══════════════════════════════════════════════════════════
   Auth helper: validates Bearer token stored as user meta.
══════════════════════════════════════════════════════════ */

function vtprod_auth_check( WP_REST_Request $request ) {
	$token   = vtprod_get_bearer_token( $request );
	$user_id = vtprod_get_user_by_token( $token );
	if ( ! $user_id ) {
		return new WP_Error( 'vtprod_unauthorized', 'Authentication required.', array( 'status' => 401 ) );
	}
	return true;
}

function vtprod_get_bearer_token( WP_REST_Request $request ) {
	$auth = $request->get_header( 'Authorization' );
	if ( $auth && preg_match( '/^Bearer\s+(.+)$/i', $auth, $m ) ) {
		return $m[1];
	}
	return $request->get_param( 'token' ) ?? '';
}

function vtprod_get_user_by_token( $token ) {
	if ( empty( $token ) ) {
		return 0;
	}
	global $wpdb;
	$user_id = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = '_vtprod_auth_token' AND meta_value = %s LIMIT 1",
			sanitize_text_field( $token )
		)
	);
	return $user_id ? (int) $user_id : 0;
}

function vtprod_current_user_id( WP_REST_Request $request ) {
	$token = vtprod_get_bearer_token( $request );
	return vtprod_get_user_by_token( $token );
}

function vtprod_generate_auth_token( $user_id ) {
	$token = bin2hex( random_bytes( 32 ) );
	update_user_meta( (int) $user_id, '_vtprod_auth_token', $token );
	return $token;
}

/* ══════════════════════════════════════════════════════════
   Products
══════════════════════════════════════════════════════════ */

function vtprod_rest_products() {
	$products = vtprod_get_products();
	return rest_ensure_response( $products );
}

function vtprod_rest_product_single( WP_REST_Request $request ) {
	$product = vtprod_get_product( (int) $request['id'] );
	if ( ! $product ) {
		return new WP_Error( 'vtprod_not_found', 'Product not found.', array( 'status' => 404 ) );
	}
	if ( 'publish' !== get_post_status( (int) $request['id'] ) ) {
		return new WP_Error( 'vtprod_not_found', 'Product not found.', array( 'status' => 404 ) );
	}
	return rest_ensure_response( $product );
}

/* ══════════════════════════════════════════════════════════
   Auth: Register & Login
══════════════════════════════════════════════════════════ */

function vtprod_rest_register( WP_REST_Request $request ) {
	$name     = sanitize_text_field( $request->get_param( 'name' ) ?? '' );
	$email    = sanitize_email( $request->get_param( 'email' ) ?? '' );
	$password = $request->get_param( 'password' ) ?? '';
	$phone    = sanitize_text_field( $request->get_param( 'phone' ) ?? '' );

	if ( empty( $name ) || empty( $email ) || empty( $password ) ) {
		return new WP_Error( 'vtprod_missing', 'Name, email, and password are required.', array( 'status' => 400 ) );
	}
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'vtprod_invalid_email', 'Invalid email address.', array( 'status' => 400 ) );
	}
	if ( strlen( $password ) < 8 ) {
		return new WP_Error( 'vtprod_weak_password', 'Password must be at least 8 characters.', array( 'status' => 400 ) );
	}

	if ( email_exists( $email ) ) {
		// Treat as login attempt if the password matches
		$user = get_user_by( 'email', $email );
		if ( ! $user || ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
			return new WP_Error( 'vtprod_email_exists', 'An account with this email already exists.', array( 'status' => 409 ) );
		}
		$token = vtprod_generate_auth_token( $user->ID );
		return rest_ensure_response( vtprod_user_response( $user, $token ) );
	}

	$username = vtprod_unique_username( $name, $email );
	$user_id  = wp_create_user( $username, $password, $email );

	if ( is_wp_error( $user_id ) ) {
		return $user_id;
	}

	wp_update_user( array( 'ID' => $user_id, 'display_name' => $name, 'first_name' => $name ) );
	if ( $phone ) {
		update_user_meta( $user_id, 'phone', $phone );
	}

	$token = vtprod_generate_auth_token( $user_id );
	$user  = get_user_by( 'id', $user_id );

	return rest_ensure_response( vtprod_user_response( $user, $token ) );
}

function vtprod_rest_login( WP_REST_Request $request ) {
	$email    = sanitize_email( $request->get_param( 'email' ) ?? '' );
	$password = $request->get_param( 'password' ) ?? '';

	if ( empty( $email ) || empty( $password ) ) {
		return new WP_Error( 'vtprod_missing', 'Email and password are required.', array( 'status' => 400 ) );
	}

	$user = get_user_by( 'email', $email );
	if ( ! $user || ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
		return new WP_Error( 'vtprod_invalid_creds', 'Invalid email or password.', array( 'status' => 401 ) );
	}

	$token = vtprod_generate_auth_token( $user->ID );
	return rest_ensure_response( vtprod_user_response( $user, $token ) );
}

function vtprod_rest_me( WP_REST_Request $request ) {
	$user_id = vtprod_current_user_id( $request );
	$user    = get_user_by( 'id', $user_id );
	if ( ! $user ) {
		return new WP_Error( 'vtprod_not_found', 'User not found.', array( 'status' => 404 ) );
	}
	return rest_ensure_response( array(
		'id'    => $user->ID,
		'name'  => $user->display_name,
		'email' => $user->user_email,
		'phone' => get_user_meta( $user->ID, 'phone', true ),
	) );
}

function vtprod_user_response( $user, $token ) {
	return array(
		'token' => $token,
		'user'  => array(
			'id'    => $user->ID,
			'name'  => $user->display_name,
			'email' => $user->user_email,
			'phone' => get_user_meta( $user->ID, 'phone', true ),
		),
	);
}

function vtprod_unique_username( $name, $email ) {
	$base = sanitize_user( strtolower( preg_replace( '/\s+/', '', $name ) ), true );
	if ( empty( $base ) ) {
		$base = sanitize_user( strstr( $email, '@', true ), true );
	}
	$candidate = $base;
	$i         = 1;
	while ( username_exists( $candidate ) ) {
		$candidate = $base . $i;
		$i++;
	}
	return $candidate;
}

/* ══════════════════════════════════════════════════════════
   Dashboard
══════════════════════════════════════════════════════════ */

function vtprod_rest_dashboard( WP_REST_Request $request ) {
	$user_id   = vtprod_current_user_id( $request );
	$purchases = vtprod_get_user_purchases( $user_id );
	return rest_ensure_response( array( 'purchases' => $purchases ) );
}

/* ══════════════════════════════════════════════════════════
   Payment: Create Razorpay Order
══════════════════════════════════════════════════════════ */

function vtprod_rest_create_order( WP_REST_Request $request ) {
	$product_id = (int) ( $request->get_param( 'product_id' ) ?? 0 );
	$name       = sanitize_text_field( $request->get_param( 'name' ) ?? '' );
	$email      = sanitize_email( $request->get_param( 'email' ) ?? '' );
	$phone      = sanitize_text_field( $request->get_param( 'phone' ) ?? '' );

	if ( ! $product_id || ! $name || ! $email ) {
		return new WP_Error( 'vtprod_missing', 'product_id, name, and email are required.', array( 'status' => 400 ) );
	}

	$product = vtprod_get_product( $product_id );
	if ( ! $product || 'publish' !== get_post_status( $product_id ) ) {
		return new WP_Error( 'vtprod_not_found', 'Product not found.', array( 'status' => 404 ) );
	}

	$settings = vtprod_settings();
	$currency = $settings['currency'] ?: 'INR';
	$amount   = null !== $product['sale_price'] ? $product['sale_price'] : $product['price'];
	$paise    = vtprod_to_paise( $amount );
	$receipt  = 'vtprod_' . time() . '_' . $product_id;

	// Create Razorpay order
	$rz = vtprod_create_razorpay_order( $paise, $currency, $receipt );
	if ( is_wp_error( $rz ) ) {
		return $rz;
	}

	// Store a pending DB order
	global $wpdb;
	$token   = vtprod_get_bearer_token( $request );
	$user_id = vtprod_get_user_by_token( $token );

	$wpdb->insert(
		$wpdb->prefix . 'vtprod_orders',
		array(
			'product_id'          => $product_id,
			'user_id'             => $user_id ?: 0,
			'customer_name'       => $name,
			'customer_email'      => $email,
			'customer_phone'      => $phone,
			'amount'              => $amount,
			'currency'            => $currency,
			'razorpay_order_id'   => $rz['id'],
			'status'              => 'pending',
		),
		array( '%d', '%d', '%s', '%s', '%s', '%f', '%s', '%s', '%s' )
	);
	$db_order_id = $wpdb->insert_id;

	return rest_ensure_response( array(
		'razorpay_order_id' => $rz['id'],
		'razorpay_key_id'   => $settings['razorpay_key_id'],
		'amount'            => $paise,
		'currency'          => $currency,
		'db_order_id'       => $db_order_id,
		'product_name'      => $product['title'],
		'prefill'           => array(
			'name'  => $name,
			'email' => $email,
			'contact' => $phone,
		),
	) );
}

/* ══════════════════════════════════════════════════════════
   Payment: Verify Signature + Issue License
══════════════════════════════════════════════════════════ */

function vtprod_rest_verify_payment( WP_REST_Request $request ) {
	global $wpdb;

	$razorpay_order_id   = sanitize_text_field( $request->get_param( 'razorpay_order_id' ) ?? '' );
	$razorpay_payment_id = sanitize_text_field( $request->get_param( 'razorpay_payment_id' ) ?? '' );
	$razorpay_signature  = sanitize_text_field( $request->get_param( 'razorpay_signature' ) ?? '' );
	$db_order_id         = (int) ( $request->get_param( 'db_order_id' ) ?? 0 );

	if ( ! $razorpay_order_id || ! $razorpay_payment_id || ! $razorpay_signature || ! $db_order_id ) {
		return new WP_Error( 'vtprod_missing', 'All payment fields are required.', array( 'status' => 400 ) );
	}

	// Verify signature
	if ( ! vtprod_verify_razorpay_signature( $razorpay_order_id, $razorpay_payment_id, $razorpay_signature ) ) {
		return new WP_Error( 'vtprod_invalid_sig', 'Payment signature verification failed.', array( 'status' => 400 ) );
	}

	// Get DB order
	$order = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}vtprod_orders WHERE id = %d AND razorpay_order_id = %s",
			$db_order_id,
			$razorpay_order_id
		),
		ARRAY_A
	);

	if ( ! $order ) {
		return new WP_Error( 'vtprod_not_found', 'Order not found.', array( 'status' => 404 ) );
	}
	if ( 'paid' === $order['status'] ) {
		// Already processed (double-submit guard)
		$license = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}vtprod_licenses WHERE order_id = %d", $db_order_id ),
			ARRAY_A
		);
		return rest_ensure_response( array(
			'success'     => true,
			'license_key' => $license['license_key'] ?? '',
		) );
	}

	// Mark order paid
	$wpdb->update(
		$wpdb->prefix . 'vtprod_orders',
		array(
			'razorpay_payment_id' => $razorpay_payment_id,
			'razorpay_signature'  => $razorpay_signature,
			'status'              => 'paid',
		),
		array( 'id' => $db_order_id ),
		array( '%s', '%s', '%s' ),
		array( '%d' )
	);

	// Resolve user — create one if guest
	$user_id = (int) $order['user_id'];
	if ( ! $user_id ) {
		$existing = get_user_by( 'email', $order['customer_email'] );
		if ( $existing ) {
			$user_id = $existing->ID;
		} else {
			$password = wp_generate_password( 12, false );
			$username = vtprod_unique_username( $order['customer_name'], $order['customer_email'] );
			$user_id  = wp_create_user( $username, $password, $order['customer_email'] );
			if ( ! is_wp_error( $user_id ) ) {
				wp_update_user( array( 'ID' => $user_id, 'display_name' => $order['customer_name'], 'first_name' => $order['customer_name'] ) );
				// Send WP password-reset email so guest can access dashboard
				wp_send_new_user_notifications( $user_id, 'user' );
			} else {
				$user_id = 0;
			}
		}
		// Back-fill user_id on order
		if ( $user_id ) {
			$wpdb->update(
				$wpdb->prefix . 'vtprod_orders',
				array( 'user_id' => $user_id ),
				array( 'id' => $db_order_id ),
				array( '%d' ),
				array( '%d' )
			);
		}
	}

	// Generate license
	$license = vtprod_create_license( $db_order_id, (int) $order['product_id'], $user_id );

	// Update license user_id
	if ( $user_id ) {
		$wpdb->update(
			$wpdb->prefix . 'vtprod_licenses',
			array( 'user_id' => $user_id ),
			array( 'id' => $license['id'] ),
			array( '%d' ),
			array( '%d' )
		);
	}

	// Send email
	$updated_order           = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}vtprod_orders WHERE id = %d", $db_order_id ), ARRAY_A );
	$product                 = vtprod_get_product( (int) $order['product_id'] );
	vtprod_send_purchase_email( $updated_order, $product, $license['license_key'] );

	// Generate token for newly created users
	$token = $user_id ? vtprod_generate_auth_token( $user_id ) : '';

	return rest_ensure_response( array(
		'success'     => true,
		'license_key' => $license['license_key'],
		'token'       => $token,
		'user_id'     => $user_id,
	) );
}

/* ══════════════════════════════════════════════════════════
   Download
══════════════════════════════════════════════════════════ */

function vtprod_rest_download( WP_REST_Request $request ) {
	global $wpdb;

	$user_id    = vtprod_current_user_id( $request );
	$license_id = (int) $request['license_id'];

	$license = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}vtprod_licenses WHERE id = %d AND user_id = %d",
			$license_id,
			$user_id
		),
		ARRAY_A
	);

	if ( ! $license ) {
		return new WP_Error( 'vtprod_forbidden', 'License not found or not owned by you.', array( 'status' => 403 ) );
	}

	$product = vtprod_get_product( (int) $license['product_id'] );
	if ( ! $product || empty( $product['download_url'] ) ) {
		return new WP_Error( 'vtprod_no_download', 'No download URL available for this product.', array( 'status' => 404 ) );
	}

	return rest_ensure_response( array(
		'download_url' => $product['download_url'],
		'product'      => $product['title'],
	) );
}

/* ══════════════════════════════════════════════════════════
   License activation / verification (called from software)
══════════════════════════════════════════════════════════ */

function vtprod_rest_license_activate( WP_REST_Request $request ) {
	$license_key = sanitize_text_field( $request->get_param( 'license_key' ) ?? '' );
	$device_id   = sanitize_text_field( $request->get_param( 'device_id' ) ?? '' );
	$email       = sanitize_email( $request->get_param( 'email' ) ?? '' );

	if ( ! $license_key || ! $device_id || ! $email ) {
		return new WP_Error( 'vtprod_missing', 'license_key, device_id, and email are required.', array( 'status' => 400 ) );
	}

	$user = get_user_by( 'email', $email );
	if ( ! $user ) {
		return new WP_Error( 'vtprod_not_found', 'No account found with this email.', array( 'status' => 404 ) );
	}

	$result = vtprod_activate_license( $license_key, $device_id, $user->ID );

	if ( is_wp_error( $result ) ) {
		return new WP_REST_Response(
			array( 'success' => false, 'message' => $result->get_error_message(), 'code' => $result->get_error_code() ),
			200
		);
	}

	return rest_ensure_response( array( 'success' => true, 'message' => $result['message'] ) );
}

function vtprod_rest_license_verify( WP_REST_Request $request ) {
	$license_key = sanitize_text_field( $request->get_param( 'license_key' ) ?? '' );
	$device_id   = sanitize_text_field( $request->get_param( 'device_id' ) ?? '' );

	if ( ! $license_key || ! $device_id ) {
		return new WP_Error( 'vtprod_missing', 'license_key and device_id are required.', array( 'status' => 400 ) );
	}

	$result = vtprod_verify_license( $license_key, $device_id );
	return rest_ensure_response( $result );
}

/* ══════════════════════════════════════════════════════════
   CORS — allow same origins as vtech-core
══════════════════════════════════════════════════════════ */

add_action( 'rest_api_init', function () {
	add_filter( 'rest_pre_serve_request', function ( $value, $result, $request, $server ) {
		if ( ! ( $request instanceof WP_REST_Request ) ) {
			return $value;
		}
		if ( 0 !== strpos( $request->get_route(), '/vtech/v1/products' ) ) {
			return $value;
		}

		$origin  = get_http_origin();
		$allowed = array(
			'http://localhost:5173', 'http://127.0.0.1:5173',
			'http://localhost:5174', 'http://127.0.0.1:5174',
			'http://localhost:5175', 'http://127.0.0.1:5175',
			'http://localhost:3000', 'http://localhost',
		);

		$settings = function_exists( 'vtech_core_settings' ) ? vtech_core_settings() : array();
		if ( ! empty( $settings['frontend_origin'] ) ) {
			$allowed[] = $settings['frontend_origin'];
		}

		if ( $origin && in_array( $origin, $allowed, true ) ) {
			header( 'Access-Control-Allow-Origin: ' . $origin );
			header( 'Access-Control-Allow-Methods: GET, POST, OPTIONS' );
			header( 'Access-Control-Allow-Headers: Authorization, Content-Type' );
			header( 'Vary: Origin' );
		}

		return $value;
	}, 15, 4 );
}, 15 );
