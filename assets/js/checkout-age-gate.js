/**
 * Keep checkout submit disabled until age verification (styles loaded via checkout-age-gate.css).
 */
( function ( $ ) {
	'use strict';

	$( function () {
		if ( ! $( 'body' ).hasClass( 'ageonce-checkout-requires-verification' ) ) {
			return;
		}

		var title =
			typeof ageonceCheckout !== 'undefined' && ageonceCheckout.disableButtonTitle
				? ageonceCheckout.disableButtonTitle
				: '';

		setInterval( function () {
			var btn = $( '#place_order' );
			if ( btn.length && ! btn.hasClass( 'ageonce-disabled' ) ) {
				btn.addClass( 'ageonce-disabled disabled' );
				btn.prop( 'disabled', true );
				if ( title ) {
					btn.attr( 'title', title );
				}
			}
		}, 500 );
	} );
} )( jQuery );
