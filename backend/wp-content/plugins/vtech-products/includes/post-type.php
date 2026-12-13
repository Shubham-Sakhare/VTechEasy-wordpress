<?php
/**
 * Register 'vt_product' custom post type.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'vtprod_register_post_type' );

function vtprod_register_post_type() {
	register_post_type(
		'vt_product',
		array(
			'labels' => array(
				'name'               => 'Products',
				'singular_name'      => 'Product',
				'add_new'            => 'Add Product',
				'add_new_item'       => 'Add New Product',
				'edit_item'          => 'Edit Product',
				'new_item'           => 'New Product',
				'view_item'          => 'View Product',
				'search_items'       => 'Search Products',
				'not_found'          => 'No products found',
				'not_found_in_trash' => 'No products in trash',
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => false,  // We serve via our own REST API
			'menu_position'       => 25,
			'menu_icon'           => 'dashicons-cart',
			'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'page-attributes' ),
			'has_archive'         => false,
			'rewrite'             => false,
			'capability_type'     => 'post',
		)
	);
}

/** Settings page under Products menu */
add_action( 'admin_menu', 'vtprod_admin_menu' );

function vtprod_admin_menu() {
	add_submenu_page(
		'edit.php?post_type=vt_product',
		'VTech Products Settings',
		'Settings',
		'manage_options',
		'vtprod-settings',
		'vtprod_settings_page'
	);

	add_submenu_page(
		'edit.php?post_type=vt_product',
		'Orders',
		'Orders',
		'manage_options',
		'vtprod-orders',
		'vtprod_orders_page'
	);
}

function vtprod_settings_page() {
	if ( isset( $_POST['vtprod_save_settings'] ) && check_admin_referer( 'vtprod_settings_nonce' ) ) {
		$settings = array(
			'razorpay_key_id'     => sanitize_text_field( $_POST['razorpay_key_id'] ?? '' ),
			'razorpay_key_secret' => sanitize_text_field( $_POST['razorpay_key_secret'] ?? '' ),
			'razorpay_mode'       => in_array( $_POST['razorpay_mode'] ?? '', array( 'test', 'live' ), true )
									  ? $_POST['razorpay_mode']
									  : 'test',
			'currency'            => sanitize_text_field( $_POST['currency'] ?? 'INR' ),
			'from_email'          => sanitize_email( $_POST['from_email'] ?? '' ),
			'from_name'           => sanitize_text_field( $_POST['from_name'] ?? '' ),
		);
		update_option( 'vtprod_settings', $settings );
		echo '<div class="notice notice-success"><p>Settings saved.</p></div>';
	}

	$s = vtprod_settings();
	?>
	<div class="wrap">
		<h1>VTech Products — Settings</h1>
		<form method="post">
			<?php wp_nonce_field( 'vtprod_settings_nonce' ); ?>
			<table class="form-table">
				<tr>
					<th>Razorpay Mode</th>
					<td>
						<select name="razorpay_mode">
							<option value="test" <?php selected( $s['razorpay_mode'], 'test' ); ?>>Test</option>
							<option value="live" <?php selected( $s['razorpay_mode'], 'live' ); ?>>Live</option>
						</select>
					</td>
				</tr>
				<tr>
					<th>Razorpay Key ID</th>
					<td><input class="regular-text" type="text" name="razorpay_key_id" value="<?php echo esc_attr( $s['razorpay_key_id'] ); ?>" /></td>
				</tr>
				<tr>
					<th>Razorpay Key Secret</th>
					<td><input class="regular-text" type="password" name="razorpay_key_secret" value="<?php echo esc_attr( $s['razorpay_key_secret'] ); ?>" /></td>
				</tr>
				<tr>
					<th>Currency</th>
					<td>
						<select name="currency">
							<option value="INR" <?php selected( $s['currency'], 'INR' ); ?>>INR (₹)</option>
							<option value="USD" <?php selected( $s['currency'], 'USD' ); ?>>USD ($)</option>
						</select>
					</td>
				</tr>
				<tr>
					<th>From Email</th>
					<td><input class="regular-text" type="email" name="from_email" value="<?php echo esc_attr( $s['from_email'] ); ?>" /></td>
				</tr>
				<tr>
					<th>From Name</th>
					<td><input class="regular-text" type="text" name="from_name" value="<?php echo esc_attr( $s['from_name'] ); ?>" /></td>
				</tr>
			</table>
			<?php submit_button( 'Save Settings', 'primary', 'vtprod_save_settings' ); ?>
		</form>
	</div>
	<?php
}
