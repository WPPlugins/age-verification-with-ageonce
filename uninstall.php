<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package AgeOnce_Verification
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	return;
}

delete_option( 'ageonce_enabled' );
delete_option( 'ageonce_client_id' );
delete_option( 'ageonce_client_secret' );
delete_option( 'ageonce_rules' );
delete_option( 'ageonce_registration_enabled' );
delete_option( 'ageonce_registration_age' );
delete_option( 'ageonce_content_pass_duration' );
delete_option( 'ageonce_checkout_pass_duration' );
delete_option( 'ageonce_entrance_enabled' );
delete_option( 'ageonce_entrance_age' );
delete_option( 'ageonce_entrance_allowed_pages' );
delete_option( 'ageonce_entrance_links' );
delete_option( 'ageonce_entrance_bypass_logged_in' );
delete_option( 'ageonce_entrance_allow_bots' );
delete_option( 'ageonce_entrance_heading' );
delete_option( 'ageonce_entrance_message' );
delete_option( 'ageonce_appearance_logo_id' );
delete_option( 'ageonce_appearance_logo_width' );
delete_option( 'ageonce_entrance_bg_image_id' );
delete_option( 'ageonce_appearance_custom_css' );
delete_option( 'ageonce_inline_heading' );
delete_option( 'ageonce_inline_message' );
$ageonce_color_surfaces = array( 'entrance', 'inline' );
$ageonce_color_keys     = array( 'bg', 'card', 'text', 'muted', 'button', 'button_text', 'accent' );
foreach ( $ageonce_color_surfaces as $ageonce_surface ) {
	foreach ( $ageonce_color_keys as $ageonce_key ) {
		delete_option( 'ageonce_' . $ageonce_surface . '_color_' . $ageonce_key );
	}
}
