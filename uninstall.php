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
