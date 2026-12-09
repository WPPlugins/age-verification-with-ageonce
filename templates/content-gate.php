<?php
/**
 * Inline content gate (replaces the_content on restricted posts/pages).
 *
 * Override in your theme: yourtheme/ageonce/content-gate.php
 *
 * Variables: $age (int), $verification_url (string), $heading (string), $message (string).
 *
 * @package age-verification-with-ageonce
 */

defined( 'ABSPATH' ) || exit;

$age              = isset( $age ) ? absint( $age ) : 18;
$verification_url = isset( $verification_url ) ? (string) $verification_url : '';
$heading          = isset( $heading ) ? trim( (string) $heading ) : '';
$message          = isset( $message ) ? trim( (string) $message ) : '';

if ( $heading === '' ) {
	$heading = __( 'Restricted Content', 'age-verification-with-ageonce' );
}

if ( $message === '' ) {
	/* translators: %s: minimum age */
	$message = sprintf( __( 'You must be %s years or older to view this content. Please verify your age.', 'age-verification-with-ageonce' ), (string) $age );
} elseif ( false !== strpos( $message, '%d' ) || false !== strpos( $message, '%s' ) ) {
	$message = sprintf( $message, $age );
}
?>
<div class="ageonce-content-gate">
	<div class="ageonce-content-gate-sign" aria-hidden="true">
		<?php echo esc_html( $age ); ?>+
	</div>

	<h3 class="ageonce-content-gate-title">
		<?php echo esc_html( $heading ); ?>
	</h3>

	<p class="ageonce-content-gate-lead">
		<?php echo esc_html( $message ); ?>
	</p>

	<a href="<?php echo esc_url( $verification_url ); ?>" class="button button-primary ageonce-gate-btn" rel="nofollow">
		<?php esc_html_e( 'Verify Age', 'age-verification-with-ageonce' ); ?>
	</a>

	<?php AgeOnce_Templates::render( 'secured-with' ); ?>
</div>
