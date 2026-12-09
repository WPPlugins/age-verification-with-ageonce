<?php
/**
 * WooCommerce checkout age gate (unverified).
 *
 * Override in your theme: yourtheme/ageonce/checkout-gate.php
 *
 * Variables: $required_age (int), $oauth_url (string), $heading (string), $message (string).
 *
 * @package age-verification-with-ageonce
 */

defined( 'ABSPATH' ) || exit;

$required_age = isset( $required_age ) ? absint( $required_age ) : 18;
$oauth_url    = isset( $oauth_url ) ? (string) $oauth_url : '';
$heading      = isset( $heading ) ? trim( (string) $heading ) : '';
$message      = isset( $message ) ? trim( (string) $message ) : '';

if ( $heading === '' ) {
	$heading = __( 'Age Verification Required', 'age-verification-with-ageonce' );
}

if ( $message === '' ) {
	/* translators: %d: minimum age required */
	$message = sprintf( __( 'Your cart contains items rated %d+. Please verify your age to enable checkout.', 'age-verification-with-ageonce' ), $required_age );
} elseif ( false !== strpos( $message, '%d' ) || false !== strpos( $message, '%s' ) ) {
	$message = sprintf( $message, $required_age );
}
?>
<div class="ageonce-gate-container">
	<h4 class="ageonce-gate-title"><?php echo esc_html( $heading ); ?></h4>

	<p class="ageonce-gate-lead"><?php echo esc_html( $message ); ?></p>

	<a href="<?php echo esc_url( $oauth_url ); ?>" class="button alt ageonce-verify-btn ageonce-verify-btn--full" rel="nofollow">
		<?php
		printf(
			/* translators: %d: minimum age required */
			esc_html__( 'Verify Age (%d+)', 'age-verification-with-ageonce' ),
			absint( $required_age )
		);
		?>
	</a>

	<?php AgeOnce_Templates::render( 'secured-with' ); ?>
</div>
