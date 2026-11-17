<?php
/**
 * Small “Secured with AgeOnce” trust mark for inline banners.
 *
 * Override in your theme: yourtheme/ageonce/secured-with.php
 *
 * @package age-verification-with-ageonce
 */

defined( 'ABSPATH' ) || exit;

$ageonce_provider_logo = '';
if ( defined( 'AGEONCE_VERIFICATION_PLUGIN_FILE' ) ) {
	$ageonce_provider_logo = plugins_url( 'assets/images/logo.svg', AGEONCE_VERIFICATION_PLUGIN_FILE );
}
?>
<p class="ageonce-gate-footnote ageonce-secured-with">
	<a class="ageonce-secured-with__link" href="https://www.ageonce.com" target="_blank" rel="noopener noreferrer">
		<span><?php esc_html_e( 'Secured with', 'age-verification-with-ageonce' ); ?></span>
		<span class="ageonce-secured-with__brand">
			<?php if ( $ageonce_provider_logo !== '' ) : ?>
				<img class="ageonce-secured-with__logo" src="<?php echo esc_url( $ageonce_provider_logo ); ?>" alt="" width="17" height="9" style="height:9px;width:auto;max-height:9px;max-width:42px;">
			<?php endif; ?>
			<span>AgeOnce</span>
		</span>
	</a>
</p>
