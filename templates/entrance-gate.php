<?php
/**
 * Full-page site entrance gate.
 *
 * Override in your theme: yourtheme/ageonce/entrance-gate.php
 *
 * Expected variables (via AgeOnce_Templates::get args / $ageonce_gate array):
 * - age (int), verify_url (string), links (array), heading, message,
 *   site_name, logo_url, logo_width, bg_image_url, error_code, appearance_css (string)
 *
 * @package age-verification-with-ageonce
 */

defined( 'ABSPATH' ) || exit;

if ( ! isset( $ageonce_gate ) || ! is_array( $ageonce_gate ) ) {
	$ageonce_gate = array();
}

$ageonce_age          = isset( $ageonce_gate['age'] ) ? absint( $ageonce_gate['age'] ) : 18;
$ageonce_verify_url   = isset( $ageonce_gate['verify_url'] ) ? (string) $ageonce_gate['verify_url'] : home_url( '/' );
$ageonce_links        = isset( $ageonce_gate['links'] ) && is_array( $ageonce_gate['links'] ) ? $ageonce_gate['links'] : array();
$ageonce_site_name    = isset( $ageonce_gate['site_name'] ) ? (string) $ageonce_gate['site_name'] : '';
$ageonce_logo_url     = isset( $ageonce_gate['logo_url'] ) ? (string) $ageonce_gate['logo_url'] : '';
$ageonce_logo_width   = isset( $ageonce_gate['logo_width'] ) ? absint( $ageonce_gate['logo_width'] ) : 0;
$ageonce_bg_image_url = isset( $ageonce_gate['bg_image_url'] ) ? (string) $ageonce_gate['bg_image_url'] : '';
$ageonce_error_code   = isset( $ageonce_gate['error_code'] ) ? (string) $ageonce_gate['error_code'] : '';
$ageonce_css          = isset( $ageonce_gate['appearance_css'] ) ? (string) $ageonce_gate['appearance_css'] : '';

$ageonce_heading = isset( $ageonce_gate['heading'] ) ? trim( (string) $ageonce_gate['heading'] ) : '';
if ( $ageonce_heading === '' ) {
	$ageonce_heading = __( 'Age verification required', 'age-verification-with-ageonce' );
}

$ageonce_message = isset( $ageonce_gate['message'] ) ? trim( (string) $ageonce_gate['message'] ) : '';
if ( $ageonce_message === '' ) {
	/* translators: %d: minimum age, e.g. 18. */
	$ageonce_message = sprintf( __( 'This website is restricted to adults. You must verify that you are %d or older before you can enter.', 'age-verification-with-ageonce' ), $ageonce_age );
} elseif ( false !== strpos( $ageonce_message, '%d' ) || false !== strpos( $ageonce_message, '%s' ) ) {
	$ageonce_message = sprintf( $ageonce_message, $ageonce_age );
}

$ageonce_error_messages = array(
	'denied'  => __( 'Verification was cancelled. Please try again to enter.', 'age-verification-with-ageonce' ),
	'csrf'    => __( 'Your session expired. Please start verification again.', 'age-verification-with-ageonce' ),
	'connect' => __( 'We could not reach the verification service. Please try again in a moment.', 'age-verification-with-ageonce' ),
	'session' => __( 'Your session expired. Please start verification again.', 'age-verification-with-ageonce' ),
	'config'  => __( 'Verification is not configured correctly. Please contact the site owner.', 'age-verification-with-ageonce' ),
	'api'     => __( 'Verification failed. Please try again.', 'age-verification-with-ageonce' ),
	'unknown' => __( 'Something went wrong. Please try again.', 'age-verification-with-ageonce' ),
	'cookie'  => __( 'Verification succeeded, but your browser did not keep it. Allow cookies for this site (and turn off private or Fire mode), then verify again.', 'age-verification-with-ageonce' ),
);
$ageonce_error_text = ( $ageonce_error_code !== '' && isset( $ageonce_error_messages[ $ageonce_error_code ] ) )
	? $ageonce_error_messages[ $ageonce_error_code ]
	: '';

$ageonce_logo_style = '';
if ( $ageonce_logo_width > 0 ) {
	$ageonce_logo_style = 'width:' . $ageonce_logo_width . 'px;max-width:100%;height:auto;';
}

$ageonce_body_class = 'ageonce-gate-page';
if ( $ageonce_bg_image_url !== '' ) {
	$ageonce_body_class .= ' ageonce-gate-page--has-bg';
}

$ageonce_provider_logo = '';
if ( defined( 'AGEONCE_VERIFICATION_PLUGIN_FILE' ) ) {
	$ageonce_provider_logo = plugins_url( 'assets/images/logo.svg', AGEONCE_VERIFICATION_PLUGIN_FILE );
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( $ageonce_heading ); ?><?php echo $ageonce_site_name !== '' ? ' — ' . esc_html( $ageonce_site_name ) : ''; ?></title>
	<style>
		:root { color-scheme: light dark; }
		* { box-sizing: border-box; }
		html, body { margin: 0; padding: 0; }
		body.ageonce-gate-page {
			min-height: 100vh;
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 88px 24px 40px;
			position: relative;
			color: var(--ageonce-entrance-text, #e9eaee);
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
			line-height: 1.5;
			background-color: var(--ageonce-entrance-bg, #0f1115);
			background-image: linear-gradient(
				180deg,
				color-mix(in srgb, var(--ageonce-entrance-bg, #0f1115) 78%, #ffffff 12%) 0%,
				var(--ageonce-entrance-bg, #0f1115) 48%,
				color-mix(in srgb, var(--ageonce-entrance-bg, #0f1115) 86%, var(--ageonce-entrance-button, #21d1a7) 14%) 100%
			);
			background-size: cover;
			background-position: center;
			background-repeat: no-repeat;
		}
		body.ageonce-gate-page--has-bg {
			background-image:
				linear-gradient(
					180deg,
					color-mix(in srgb, var(--ageonce-entrance-bg, #0f1115) 72%, transparent) 0%,
					color-mix(in srgb, var(--ageonce-entrance-bg, #0f1115) 88%, transparent) 100%
				),
				var(--ageonce-entrance-bg-image);
		}
		.ageonce-gate__brand {
			position: absolute;
			top: 20px;
			left: 20px;
			z-index: 2;
			max-width: min(200px, 46vw);
		}
		@media (min-width: 900px) {
			.ageonce-gate__brand { top: 40px; left: 40px; }
			body.ageonce-gate-page { padding-top: 96px; }
		}
		.ageonce-gate__brand img {
			display: block;
			max-height: 44px;
			width: auto;
			max-width: 100%;
			height: auto;
		}
		.ageonce-gate__brand-text {
			display: block;
			font-size: 15px;
			font-weight: 700;
			letter-spacing: -0.02em;
			color: var(--ageonce-entrance-text, #e9eaee);
			text-decoration: none;
		}
		.ageonce-gate {
			width: 100%;
			max-width: 440px;
			text-align: center;
			background: color-mix(in srgb, var(--ageonce-entrance-card, #171a21) 92%, transparent);
			border: 1px solid color-mix(in srgb, var(--ageonce-entrance-muted, #aab0bd) 22%, transparent);
			border-radius: 16px;
			padding: 36px 28px 32px;
			box-shadow: 0 0 2px rgba(0, 0, 0, 0.18), 0 16px 32px -6px rgba(0, 0, 0, 0.35);
			backdrop-filter: blur(10px);
			-webkit-backdrop-filter: blur(10px);
		}
		.ageonce-gate__sign {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			width: 76px;
			height: 76px;
			margin: 0 0 20px;
			border: 4px solid var(--ageonce-entrance-accent, #d63638);
			border-radius: 50%;
			color: var(--ageonce-entrance-accent, #d63638);
			font-size: 22px;
			font-weight: 800;
			line-height: 1;
		}
		.ageonce-gate__title {
			margin: 0 0 10px;
			font-size: 24px;
			font-weight: 700;
			letter-spacing: -0.02em;
			color: var(--ageonce-entrance-text, #e9eaee);
		}
		.ageonce-gate__lead {
			margin: 0 0 28px;
			font-size: 15px;
			color: var(--ageonce-entrance-muted, #aab0bd);
		}
		.ageonce-gate__btn {
			display: inline-block;
			width: 100%;
			padding: 14px 20px;
			background: var(--ageonce-entrance-button, #21d1a7);
			color: var(--ageonce-entrance-button-text, #04231c);
			font-size: 16px;
			font-weight: 700;
			text-decoration: none;
			border-radius: 10px;
			transition: opacity .15s ease;
		}
		.ageonce-gate__btn:hover { opacity: .9; }
		.ageonce-gate__links {
			display: flex;
			flex-wrap: wrap;
			justify-content: center;
			gap: 8px 16px;
			margin-top: 22px;
			font-size: 13px;
		}
		.ageonce-gate__links a {
			color: var(--ageonce-entrance-muted, #8b93a3);
			text-decoration: none;
		}
		.ageonce-gate__links a:hover { text-decoration: underline; }
		.ageonce-gate__secure {
			display: flex;
			align-items: center;
			justify-content: center;
			margin: 22px 0 0;
			font-size: 11px;
			line-height: 1.4;
			color: color-mix(in srgb, var(--ageonce-entrance-muted, #8b93a3) 88%, transparent);
		}
		.ageonce-gate__secure-link {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			color: inherit;
			text-decoration: none;
		}
		.ageonce-gate__secure-link:hover {
			color: var(--ageonce-entrance-muted, #aab0bd);
		}
		.ageonce-gate__secure-brand {
			display: inline-flex;
			align-items: center;
			gap: 3px;
			font-weight: 600;
		}
		.ageonce-gate__secure-logo {
			display: block;
			height: 9px;
			width: auto;
			opacity: 0.9;
		}
		.ageonce-gate__secure-link:hover .ageonce-gate__secure-logo {
			opacity: 1;
		}
		.ageonce-gate__error {
			margin: 0 0 18px;
			padding: 10px 14px;
			border-radius: 8px;
			background: color-mix(in srgb, var(--ageonce-entrance-accent, #d63638) 18%, var(--ageonce-entrance-card, #171a21));
			border: 1px solid var(--ageonce-entrance-accent, #d63638);
			color: var(--ageonce-entrance-text, #ffb4b5);
			font-size: 14px;
		}
		<?php
		if ( $ageonce_bg_image_url !== '' ) {
			echo ':root{--ageonce-entrance-bg-image:url("' . esc_url( $ageonce_bg_image_url ) . '");}'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped via esc_url.
		}
		// Appearance tokens + optional custom CSS (sanitized upstream).
		echo $ageonce_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS built/sanitized in AgeOnce_Appearance.
		?>
	</style>
</head>
<body class="<?php echo esc_attr( $ageonce_body_class ); ?>">
	<?php if ( $ageonce_logo_url !== '' || $ageonce_site_name !== '' ) : ?>
		<header class="ageonce-gate__brand">
			<?php if ( $ageonce_logo_url !== '' ) : ?>
				<img src="<?php echo esc_url( $ageonce_logo_url ); ?>" alt="<?php echo esc_attr( $ageonce_site_name ); ?>"<?php echo $ageonce_logo_style !== '' ? ' style="' . esc_attr( $ageonce_logo_style ) . '"' : ''; ?>>
			<?php else : ?>
				<span class="ageonce-gate__brand-text"><?php echo esc_html( $ageonce_site_name ); ?></span>
			<?php endif; ?>
		</header>
	<?php endif; ?>

	<main class="ageonce-gate" role="main">
		<div class="ageonce-gate__sign" aria-hidden="true"><?php echo esc_html( (string) $ageonce_age ); ?>+</div>

		<?php if ( $ageonce_error_text !== '' ) : ?>
			<p class="ageonce-gate__error" role="alert"><?php echo esc_html( $ageonce_error_text ); ?></p>
		<?php endif; ?>

		<h1 class="ageonce-gate__title"><?php echo esc_html( $ageonce_heading ); ?></h1>
		<p class="ageonce-gate__lead"><?php echo esc_html( $ageonce_message ); ?></p>

		<a class="ageonce-gate__btn" href="<?php echo esc_url( $ageonce_verify_url ); ?>" rel="nofollow">
			<?php esc_html_e( 'Verify my age to enter', 'age-verification-with-ageonce' ); ?>
		</a>

		<?php if ( ! empty( $ageonce_links ) ) : ?>
			<nav class="ageonce-gate__links" aria-label="<?php esc_attr_e( 'Legal and contact links', 'age-verification-with-ageonce' ); ?>">
				<?php foreach ( $ageonce_links as $ageonce_link ) : ?>
					<a href="<?php echo esc_url( $ageonce_link['url'] ); ?>"><?php echo esc_html( $ageonce_link['label'] ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<p class="ageonce-gate__secure">
			<a class="ageonce-gate__secure-link" href="https://www.ageonce.com" target="_blank" rel="noopener noreferrer">
				<span><?php esc_html_e( 'Secured with', 'age-verification-with-ageonce' ); ?></span>
				<span class="ageonce-gate__secure-brand">
					<?php if ( $ageonce_provider_logo !== '' ) : ?>
						<img class="ageonce-gate__secure-logo" src="<?php echo esc_url( $ageonce_provider_logo ); ?>" alt="" width="42" height="9">
					<?php endif; ?>
					<span>AgeOnce</span>
				</span>
			</a>
		</p>
	</main>
</body>
</html>
