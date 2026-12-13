<?php
/**
 * Email notifications: purchase confirmation + license key delivery.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Send the purchase confirmation email with the license key.
 *
 * @param array  $order   Order row from DB.
 * @param array  $product Product data array.
 * @param string $license_key
 */
function vtprod_send_purchase_email( $order, $product, $license_key ) {
	$settings    = vtprod_settings();
	$to          = sanitize_email( $order['customer_email'] );
	$from_name   = $settings['from_name'] ?: get_option( 'blogname' );
	$from_email  = $settings['from_email'] ?: get_option( 'admin_email' );
	$site_name   = get_option( 'blogname' );

	$subject = sprintf( '[%s] Purchase Confirmed – Your License Key for %s', $site_name, $product['title'] );

	ob_start();
	?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
  body{font-family:Arial,sans-serif;background:#f4f4f4;margin:0;padding:0}
  .wrap{max-width:600px;margin:30px auto;background:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.12)}
  .header{background:#1a1a2e;padding:28px 32px;text-align:center}
  .header h1{color:#a78bfa;margin:0;font-size:22px}
  .body{padding:32px}
  .body h2{margin-top:0;color:#1a1a2e}
  .key-box{background:#f0ebff;border:2px dashed #7c3aed;border-radius:6px;padding:18px;text-align:center;margin:20px 0}
  .key-box .key{font-family:monospace;font-size:22px;letter-spacing:3px;color:#5b21b6;font-weight:bold}
  .info-table{width:100%;border-collapse:collapse;margin:16px 0}
  .info-table td{padding:8px 12px;border-bottom:1px solid #eee;font-size:14px}
  .info-table td:first-child{font-weight:bold;color:#555;width:160px}
  .notice{background:#fffbeb;border-left:4px solid #f59e0b;padding:12px 16px;font-size:13px;border-radius:4px;margin:16px 0}
  .footer{background:#f4f4f4;padding:16px 32px;font-size:12px;color:#888;text-align:center}
  .btn{display:inline-block;background:#7c3aed;color:#fff!important;padding:12px 28px;border-radius:6px;text-decoration:none;font-weight:bold;margin-top:12px}
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <h1><?php echo esc_html( $site_name ); ?></h1>
  </div>
  <div class="body">
    <h2>🎉 Thank you for your purchase!</h2>
    <p>Hi <?php echo esc_html( $order['customer_name'] ); ?>,</p>
    <p>Your payment was successful. Here is your license key for <strong><?php echo esc_html( $product['title'] ); ?></strong>:</p>

    <div class="key-box">
      <div style="font-size:13px;color:#7c3aed;margin-bottom:6px">YOUR LICENSE KEY</div>
      <div class="key"><?php echo esc_html( $license_key ); ?></div>
    </div>

    <table class="info-table">
      <tr><td>Product</td><td><?php echo esc_html( $product['title'] ); ?></td></tr>
      <tr><td>Version</td><td><?php echo esc_html( $product['version'] ?: 'Latest' ); ?></td></tr>
      <tr><td>Amount Paid</td><td><?php echo esc_html( vtprod_format_price( $order['amount'], $order['currency'] ) ); ?></td></tr>
      <tr><td>Order ID</td><td>#<?php echo esc_html( $order['id'] ); ?></td></tr>
      <tr><td>Date</td><td><?php echo esc_html( date_i18n( 'F j, Y g:i A', strtotime( $order['created_at'] ) ) ); ?></td></tr>
    </table>

    <div class="notice">
      <strong>⚠️ Important:</strong> This license works on <strong>1 device only</strong>. Do not share it. 
      If you need to transfer to a new device, contact our support.
    </div>

    <?php if ( ! empty( $product['download_url'] ) ) : ?>
    <p>Download your software:</p>
    <a href="<?php echo esc_url( $product['download_url'] ); ?>" class="btn">Download <?php echo esc_html( $product['title'] ); ?></a>
    <?php endif; ?>

    <p style="margin-top:24px">You can also view your purchases and license keys in your 
    <a href="<?php echo esc_url( home_url( '/dashboard' ) ); ?>">account dashboard</a>.</p>
  </div>
  <div class="footer">
    <?php echo esc_html( $site_name ); ?> · This is an automated message. Please do not reply to this email.
  </div>
</div>
</body>
</html>
	<?php
	$html = ob_get_clean();

	$headers = array(
		'Content-Type: text/html; charset=UTF-8',
		sprintf( 'From: %s <%s>', $from_name, $from_email ),
	);

	wp_mail( $to, $subject, $html, $headers );
}
