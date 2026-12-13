<?php
/**
 * Meta boxes for the vt_product post type.
 * Fields: price, sale_price, category, version, platform, features,
 *         screenshots, download_url, gallery, badge, requirements, license_type.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes', 'vtprod_add_meta_boxes' );
add_action( 'save_post_vt_product', 'vtprod_save_meta', 10, 2 );

function vtprod_add_meta_boxes() {
	add_meta_box(
		'vtprod_pricing',
		'Pricing & Sale',
		'vtprod_pricing_meta_box',
		'vt_product',
		'side',
		'high'
	);

	add_meta_box(
		'vtprod_details',
		'Product Details',
		'vtprod_details_meta_box',
		'vt_product',
		'normal',
		'high'
	);

	add_meta_box(
		'vtprod_media',
		'Gallery & Screenshots',
		'vtprod_media_meta_box',
		'vt_product',
		'normal',
		'default'
	);

	add_meta_box(
		'vtprod_delivery',
		'Delivery & License',
		'vtprod_delivery_meta_box',
		'vt_product',
		'normal',
		'default'
	);
}

/* ---- Pricing ---- */
function vtprod_pricing_meta_box( $post ) {
	wp_nonce_field( 'vtprod_meta_nonce', 'vtprod_meta_nonce' );
	$price      = get_post_meta( $post->ID, '_vtprod_price', true );
	$sale_price = get_post_meta( $post->ID, '_vtprod_sale_price', true );
	$badge      = get_post_meta( $post->ID, '_vtprod_badge', true );
	?>
	<p>
		<label><strong>Regular Price (₹)</strong></label><br>
		<input type="number" step="0.01" min="0" name="vtprod_price" value="<?php echo esc_attr( $price ); ?>" style="width:100%" />
	</p>
	<p>
		<label><strong>Sale Price (₹) — leave blank for no sale</strong></label><br>
		<input type="number" step="0.01" min="0" name="vtprod_sale_price" value="<?php echo esc_attr( $sale_price ); ?>" style="width:100%" />
	</p>
	<p>
		<label><strong>Badge (e.g. "New", "Popular", "Beta")</strong></label><br>
		<input type="text" name="vtprod_badge" value="<?php echo esc_attr( $badge ); ?>" style="width:100%" />
	</p>
	<?php
}

/* ---- Product Details ---- */
function vtprod_details_meta_box( $post ) {
	$category     = get_post_meta( $post->ID, '_vtprod_category', true );
	$version      = get_post_meta( $post->ID, '_vtprod_version', true );
	$platform     = get_post_meta( $post->ID, '_vtprod_platform', true );
	$requirements = get_post_meta( $post->ID, '_vtprod_requirements', true );
	$features_raw = get_post_meta( $post->ID, '_vtprod_features', true );
	$features     = vtprod_unserialize( $features_raw );
	?>
	<table class="form-table" style="margin:0">
		<tr>
			<th style="width:160px">Category</th>
			<td><input type="text" name="vtprod_category" value="<?php echo esc_attr( $category ); ?>" class="regular-text" placeholder="e.g. AI Assistant, SEO Plugin" /></td>
		</tr>
		<tr>
			<th>Version</th>
			<td><input type="text" name="vtprod_version" value="<?php echo esc_attr( $version ); ?>" style="width:120px" placeholder="1.0.0" /></td>
		</tr>
		<tr>
			<th>Platform</th>
			<td><input type="text" name="vtprod_platform" value="<?php echo esc_attr( $platform ); ?>" class="regular-text" placeholder="Windows, macOS, Web, WordPress" /></td>
		</tr>
		<tr>
			<th>System Requirements</th>
			<td><textarea name="vtprod_requirements" rows="3" class="large-text"><?php echo esc_textarea( $requirements ); ?></textarea></td>
		</tr>
		<tr>
			<th>Key Features</th>
			<td>
				<div id="vtprod_features_list">
					<?php if ( empty( $features ) ) { $features = array( '' ); } ?>
					<?php foreach ( $features as $i => $f ) : ?>
					<div style="margin-bottom:4px;display:flex;gap:6px">
						<input type="text" name="vtprod_features[]" value="<?php echo esc_attr( $f ); ?>" class="large-text" />
						<button type="button" onclick="this.parentElement.remove()" style="color:red">✕</button>
					</div>
					<?php endforeach; ?>
				</div>
				<button type="button" onclick="vtprodAddFeature()" class="button">+ Add Feature</button>
				<script>
				function vtprodAddFeature(){
					var d=document.createElement('div');
					d.style.cssText='margin-bottom:4px;display:flex;gap:6px';
					d.innerHTML='<input type="text" name="vtprod_features[]" class="large-text" /><button type="button" onclick="this.parentElement.remove()" style="color:red">✕</button>';
					document.getElementById('vtprod_features_list').appendChild(d);
				}
				</script>
			</td>
		</tr>
	</table>
	<?php
}

/* ---- Gallery & Screenshots ---- */
function vtprod_media_meta_box( $post ) {
	$screenshots_raw = get_post_meta( $post->ID, '_vtprod_screenshots', true );
	$screenshots     = vtprod_unserialize( $screenshots_raw );
	$gallery_raw     = get_post_meta( $post->ID, '_vtprod_gallery', true );
	$gallery         = vtprod_unserialize( $gallery_raw );
	?>
	<p><strong>Screenshot URLs</strong> (one per line — use WordPress Media Library URLs)</p>
	<textarea name="vtprod_screenshots" rows="4" class="large-text" placeholder="https://example.com/screenshot1.png"><?php echo esc_textarea( implode( "\n", $screenshots ) ); ?></textarea>
	<p style="margin-top:12px"><strong>Gallery Image URLs</strong></p>
	<textarea name="vtprod_gallery" rows="4" class="large-text" placeholder="https://example.com/gallery1.png"><?php echo esc_textarea( implode( "\n", $gallery ) ); ?></textarea>
	<?php
}

/* ---- Delivery & License ---- */
function vtprod_delivery_meta_box( $post ) {
	$download_url  = get_post_meta( $post->ID, '_vtprod_download_url', true );
	$license_type  = get_post_meta( $post->ID, '_vtprod_license_type', true ) ?: 'single';
	?>
	<table class="form-table" style="margin:0">
		<tr>
			<th style="width:180px">Download URL</th>
			<td>
				<input type="url" name="vtprod_download_url" value="<?php echo esc_attr( $download_url ); ?>" class="large-text" placeholder="https://..." />
				<p class="description">Secure URL sent to customer after purchase. Use a protected link.</p>
			</td>
		</tr>
		<tr>
			<th>License Type</th>
			<td>
				<select name="vtprod_license_type">
					<option value="single" <?php selected( $license_type, 'single' ); ?>>Single Device (1 device)</option>
					<option value="multi" <?php selected( $license_type, 'multi' ); ?>>Multi Device (up to 3 devices)</option>
					<option value="unlimited" <?php selected( $license_type, 'unlimited' ); ?>>Unlimited Devices</option>
				</select>
				<p class="description">Single: license works on exactly one device at a time.</p>
			</td>
		</tr>
	</table>
	<?php
}

/* ---- Save ---- */
function vtprod_save_meta( $post_id, $post ) {
	if ( ! isset( $_POST['vtprod_meta_nonce'] ) || ! wp_verify_nonce( $_POST['vtprod_meta_nonce'], 'vtprod_meta_nonce' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Pricing
	update_post_meta( $post_id, '_vtprod_price',      sanitize_text_field( $_POST['vtprod_price'] ?? '' ) );
	$sale = sanitize_text_field( $_POST['vtprod_sale_price'] ?? '' );
	if ( '' === $sale ) {
		delete_post_meta( $post_id, '_vtprod_sale_price' );
	} else {
		update_post_meta( $post_id, '_vtprod_sale_price', $sale );
	}
	update_post_meta( $post_id, '_vtprod_badge', sanitize_text_field( $_POST['vtprod_badge'] ?? '' ) );

	// Details
	update_post_meta( $post_id, '_vtprod_category',     sanitize_text_field( $_POST['vtprod_category'] ?? '' ) );
	update_post_meta( $post_id, '_vtprod_version',      sanitize_text_field( $_POST['vtprod_version'] ?? '' ) );
	update_post_meta( $post_id, '_vtprod_platform',     sanitize_text_field( $_POST['vtprod_platform'] ?? '' ) );
	update_post_meta( $post_id, '_vtprod_requirements', sanitize_textarea_field( $_POST['vtprod_requirements'] ?? '' ) );

	$features = array_filter( array_map( 'sanitize_text_field', (array) ( $_POST['vtprod_features'] ?? array() ) ) );
	update_post_meta( $post_id, '_vtprod_features', $features );

	// Media
	$screenshots = array_filter( array_map( 'esc_url_raw', array_map( 'trim', explode( "\n", $_POST['vtprod_screenshots'] ?? '' ) ) ) );
	update_post_meta( $post_id, '_vtprod_screenshots', array_values( $screenshots ) );

	$gallery = array_filter( array_map( 'esc_url_raw', array_map( 'trim', explode( "\n", $_POST['vtprod_gallery'] ?? '' ) ) ) );
	update_post_meta( $post_id, '_vtprod_gallery', array_values( $gallery ) );

	// Delivery
	update_post_meta( $post_id, '_vtprod_download_url', esc_url_raw( $_POST['vtprod_download_url'] ?? '' ) );
	update_post_meta( $post_id, '_vtprod_license_type', sanitize_text_field( $_POST['vtprod_license_type'] ?? 'single' ) );
}
