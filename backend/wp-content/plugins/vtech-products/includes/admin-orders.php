<?php
/**
 * Admin orders list page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function vtprod_orders_page() {
	global $wpdb;

	$orders = $wpdb->get_results(
		"SELECT o.*, l.license_key, l.status AS license_status
		 FROM {$wpdb->prefix}vtprod_orders o
		 LEFT JOIN {$wpdb->prefix}vtprod_licenses l ON l.order_id = o.id
		 ORDER BY o.created_at DESC
		 LIMIT 200",
		ARRAY_A
	);
	?>
	<div class="wrap">
		<h1>VTech Products — Orders (<?php echo count( $orders ); ?>)</h1>
		<table class="widefat striped">
			<thead>
				<tr>
					<th>#ID</th>
					<th>Customer</th>
					<th>Product</th>
					<th>Amount</th>
					<th>Status</th>
					<th>License Key</th>
					<th>License Status</th>
					<th>Date</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $orders ) ) : ?>
					<tr><td colspan="8" style="text-align:center;color:#888">No orders yet.</td></tr>
				<?php else : ?>
					<?php foreach ( $orders as $o ) :
						$product = get_the_title( (int) $o['product_id'] );
						$status_color = 'paid' === $o['status'] ? '#16a34a' : '#dc2626';
					?>
					<tr>
						<td><?php echo (int) $o['id']; ?></td>
						<td>
							<?php echo esc_html( $o['customer_name'] ); ?><br>
							<small style="color:#888"><?php echo esc_html( $o['customer_email'] ); ?></small>
						</td>
						<td><?php echo esc_html( $product ); ?></td>
						<td><?php echo esc_html( vtprod_format_price( $o['amount'], $o['currency'] ) ); ?></td>
						<td><span style="color:<?php echo esc_attr( $status_color ); ?>;font-weight:bold"><?php echo esc_html( strtoupper( $o['status'] ) ); ?></span></td>
						<td style="font-family:monospace"><?php echo esc_html( $o['license_key'] ?? '—' ); ?></td>
						<td><?php echo esc_html( $o['license_status'] ?? '—' ); ?></td>
						<td><?php echo esc_html( date_i18n( 'd M Y, g:i A', strtotime( $o['created_at'] ) ) ); ?></td>
					</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}
