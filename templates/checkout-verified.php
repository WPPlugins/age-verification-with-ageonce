<?php
/**
 * WooCommerce checkout age gate (already verified).
 *
 * Override in your theme: yourtheme/ageonce/checkout-verified.php
 *
 * @package age-verification-with-ageonce
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="woocommerce-message ageonce-checkout-verified">
	<span class="dashicons dashicons-yes ageonce-checkout-verified-icon" aria-hidden="true"></span>
	<span class="ageonce-checkout-verified-text">
		<?php esc_html_e( 'Age Verified. You can proceed.', 'age-verification-with-ageonce' ); ?>
	</span>
</div>
