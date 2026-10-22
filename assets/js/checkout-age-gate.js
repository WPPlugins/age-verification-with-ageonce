/**
 * Keep checkout submit disabled until age verification (styles loaded via checkout-age-gate.css).
 * Classic checkout: #place_order. Checkout Block: validation store + markup fallback after React hydrate.
 */
( function ( $ ) {
	'use strict';

	var GATE_SELECTORS = '.ageonce-gate-container, .ageonce-checkout-verified';
	var ACTIONS_SELECTORS =
		'.wp-block-woocommerce-checkout-actions-block, .wc-block-checkout__actions';

	function config() {
		return typeof ageonceCheckout !== 'undefined' ? ageonceCheckout : {};
	}

	function requiresVerification() {
		var settings = config();
		if ( settings.requiresVerification ) {
			return true;
		}
		return document.body.classList.contains( 'ageonce-checkout-requires-verification' );
	}

	function lockClassicButton( title ) {
		var btn = $( '#place_order' );
		if ( ! btn.length || btn.hasClass( 'ageonce-disabled' ) ) {
			return;
		}
		btn.addClass( 'ageonce-disabled disabled' );
		btn.prop( 'disabled', true );
		if ( title ) {
			btn.attr( 'title', title );
		}
	}

	function isBlocksCheckout() {
		return !! document.querySelector( '.wc-block-checkout, .wp-block-woocommerce-checkout' );
	}

	function lockBlocksCheckout( title ) {
		if ( ! isBlocksCheckout() || ! window.wp || ! wp.data || typeof wp.data.dispatch !== 'function' ) {
			return;
		}

		try {
			var validation = wp.data.dispatch( 'wc/store/validation' );
			if ( ! validation || typeof validation.setValidationErrors !== 'function' ) {
				return;
			}

			var select = wp.data.select( 'wc/store/validation' );
			var existing =
				select && typeof select.getValidationError === 'function'
					? select.getValidationError( 'ageonce-unverified' )
					: null;
			if ( existing && existing.message ) {
				return;
			}

			validation.setValidationErrors( {
				'ageonce-unverified': {
					message: title || '',
					hidden: false,
				},
			} );
		} catch ( e ) {
			// Checkout data store is not available on classic checkout.
		}
	}

	function ensureGateMarkup() {
		if ( document.querySelector( GATE_SELECTORS ) ) {
			return;
		}

		var html = config().gateHtml;
		if ( ! html ) {
			return;
		}

		var actions = document.querySelector( ACTIONS_SELECTORS );
		if ( ! actions ) {
			return;
		}

		actions.insertAdjacentHTML( 'beforebegin', html );
	}

	$( function () {
		var settings = config();
		var title = settings.disableButtonTitle || '';

		ensureGateMarkup();
		if ( requiresVerification() ) {
			lockClassicButton( title );
			lockBlocksCheckout( title );
		}

		setInterval( function () {
			ensureGateMarkup();
			if ( requiresVerification() ) {
				lockClassicButton( title );
				lockBlocksCheckout( title );
			}
		}, 500 );
	} );
} )( jQuery );
