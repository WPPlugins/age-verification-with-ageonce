/**
 * Keep WooCommerce registration submit disabled until age verification.
 */
( function ( $ ) {
	'use strict';

	function lockRegisterButtons( title ) {
		var selectors = [
			'button.woocommerce-form-register__submit',
			'button[name="register"]',
			'input[type="submit"][name="register"]',
			'.woocommerce-form-register button[type="submit"]',
			'form.tgwcfb-register button[type="submit"]',
		];

		$( selectors.join( ', ' ) ).each( function () {
			var $btn = $( this );
			if ( $btn.hasClass( 'ageonce-disabled' ) ) {
				return;
			}
			$btn.addClass( 'ageonce-disabled disabled' );
			$btn.prop( 'disabled', true );
			if ( title ) {
				$btn.attr( 'title', title );
			}
		} );
	}

	$( function () {
		if ( ! $( 'body' ).hasClass( 'ageonce-registration-requires-verification' ) ) {
			return;
		}

		var title =
			typeof ageonceRegistration !== 'undefined' && ageonceRegistration.disableButtonTitle
				? ageonceRegistration.disableButtonTitle
				: '';

		lockRegisterButtons( title );
		setInterval( function () {
			lockRegisterButtons( title );
		}, 500 );
	} );
} )( jQuery );
