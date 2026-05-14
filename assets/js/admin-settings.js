/**
 * AgeOnce settings page: copy URI, enhanced selects, accordions, tabs.
 */
( function ( $ ) {
	'use strict';

	$( document ).ready( function () {
		if ( window.ageonceAdmin.settingsUpdated ) {
			window.showLiveStatus( 'success', window.ageonceAdmin.saveTitleText, window.ageonceAdmin.saveHintText );
		}

		window.updateSelectedCounts();

		$( document ).on( 'change', '.ageonce-select', function () {
			window.updateSelectedCount( this );
		} );

		$( '.ageonce-dashboard form' ).on( 'submit', function ( e ) {
			e.preventDefault();
			var $form = $( this );
			var $submit = $form.find( '.ageonce-btn-primary' );
			var originalText = $submit.text();
			$submit.prop( 'disabled', true ).text( window.ageonceAdmin.savingText );

			$.post( window.ageonceAdmin.ajaxUrl, {
				action: 'ageonce_save_settings',
				nonce: window.ageonceAdmin.saveNonce,
				form_data: $form.serialize(),
			} )
				.done( function ( response ) {
					if ( response && response.success ) {
						window.showLiveStatus( 'success', window.ageonceAdmin.saveTitleText, window.ageonceAdmin.saveHintText );
						return;
					}
					window.showLiveStatus( 'error', window.ageonceAdmin.errorTitleText, window.ageonceAdmin.genericErrorText );
				} )
				.fail( function ( xhr ) {
					var message = window.ageonceAdmin.genericErrorText;
					if ( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) {
						message = xhr.responseJSON.data.message;
					}
					window.showLiveStatus( 'error', window.ageonceAdmin.errorTitleText, message );
				} )
				.always( function () {
					$submit.prop( 'disabled', false ).text( originalText );
				} );
		} );

		$( document ).on( 'click', '.ageonce-copy-icon', function () {
			var id = $( this ).data( 'copy-target' );
			var el = document.getElementById( id );
			if ( el ) {
				el.select();
				el.setSelectionRange( 0, 99999 );
				try {
					document.execCommand( 'copy' );
				} catch ( e ) {
					// Ignore copy failures (e.g. disabled clipboard API).
				}
				var $btn = $( this );
				var $icon = $btn.find( '.dashicons' );
				$icon.removeClass( 'dashicons-admin-page' ).addClass( 'dashicons-yes' );
				setTimeout( function () {
					$icon.removeClass( 'dashicons-yes' ).addClass( 'dashicons-admin-page' );
				}, 2000 );
			}
		} );

		$( document ).on( 'click', '.ageonce-action-link.select-all', function ( e ) {
			e.preventDefault();
			var $select = $( this ).closest( '.ageonce-form-group' ).find( 'select' );
			$select.find( 'option' ).prop( 'selected', true );
			$select.trigger( 'change' );
		} );

		$( document ).on( 'click', '.ageonce-action-link.select-none', function ( e ) {
			e.preventDefault();
			var $select = $( this ).closest( '.ageonce-form-group' ).find( 'select' );
			$select.find( 'option' ).prop( 'selected', false );
			$select.trigger( 'change' );
		} );

		$( document ).on( 'click', '#ageonce-test-connection', function () {
			var $btn = $( this );
			var $result = $( '#ageonce-test-result' );
			var clientId = $( 'input[name="ageonce_client_id"]' ).val();
			var clientSecret = $( 'input[name="ageonce_client_secret"]' ).val();

			$result.removeClass( 'is-success is-error' ).text( '' );

			if ( ! clientId || ! clientSecret ) {
				$result.addClass( 'is-error' ).text( window.ageonceAdmin.missingFieldsText );
				return;
			}

			$btn.prop( 'disabled', true );
			$result.text( window.ageonceAdmin.testingText );

			$.post( window.ageonceAdmin.ajaxUrl, {
				action: 'ageonce_test_connection',
				nonce: window.ageonceAdmin.testNonce,
				client_id: clientId,
				client_secret: clientSecret,
			} )
				.done( function ( response ) {
					if ( response && response.success && response.data && response.data.message ) {
						$result.addClass( 'is-success' ).text( response.data.message );
						window.markSetupStepDone( 'account' );
						window.markSetupStepDone( 'credentials' );
						window.markSetupStepDone( 'redirect' );
						window.showLiveStatus( 'success', window.ageonceAdmin.successTitleText, window.ageonceAdmin.successHintText );
						return;
					}
					$result.addClass( 'is-error' ).text( window.ageonceAdmin.genericErrorText );
					window.showLiveStatus( 'error', window.ageonceAdmin.errorTitleText, window.ageonceAdmin.genericErrorText );
				} )
				.fail( function ( xhr ) {
					var message = window.ageonceAdmin.genericErrorText;
					if ( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) {
						message = xhr.responseJSON.data.message;
					}
					$result.addClass( 'is-error' ).text( message );
					window.showLiveStatus( 'error', window.ageonceAdmin.errorTitleText, message );
				} )
				.always( function () {
					$btn.prop( 'disabled', false );
				} );
		} );
	} );

	window.markSetupStepDone = function ( stepKey ) {
		var step = document.querySelector( '[data-ageonce-setup-step="' + stepKey + '"]' );
		if ( ! step ) {
			return;
		}
		step.classList.add( 'is-done' );
		var icon = step.querySelector( '.dashicons' );
		if ( icon ) {
			icon.classList.remove( 'dashicons-marker' );
			icon.classList.add( 'dashicons-yes' );
		}
	};

	window.showLiveStatus = function ( type, title, message ) {
		var banner = document.getElementById( 'ageonce-live-status' );
		if ( ! banner ) {
			return;
		}
		banner.classList.remove( 'ageonce-toast--hidden', 'ageonce-toast--success', 'ageonce-toast--error' );
		banner.classList.add( type === 'error' ? 'ageonce-toast--error' : 'ageonce-toast--success' );

		var icon = banner.querySelector( '.dashicons' );
		if ( icon ) {
			icon.classList.remove( 'dashicons-yes-alt', 'dashicons-warning' );
			icon.classList.add( type === 'error' ? 'dashicons-warning' : 'dashicons-yes-alt' );
		}

		var titleEl = banner.querySelector( 'strong' );
		if ( titleEl ) {
			titleEl.textContent = title;
		}
		var bodyEl = banner.querySelector( 'p' );
		if ( bodyEl ) {
			bodyEl.textContent = message;
		}

		if ( window.ageonceToastTimer ) {
			clearTimeout( window.ageonceToastTimer );
		}
		window.ageonceToastTimer = setTimeout( function () {
			banner.classList.add( 'ageonce-toast--hidden' );
		}, 4500 );
	};

	window.updateSelectedCount = function ( select ) {
		if ( ! select || ! select.id ) {
			return;
		}
		var counter = document.querySelector( '[data-selected-count-for="' + select.id + '"]' );
		if ( ! counter ) {
			return;
		}
		var selectedCount = $( select ).val();
		selectedCount = Array.isArray( selectedCount ) ? selectedCount.length : 0;
		counter.textContent = window.ageonceAdmin.selectedCountText
			? window.ageonceAdmin.selectedCountText.replace( '%d', selectedCount )
			: selectedCount + ' selected';
	};

	window.updateSelectedCounts = function () {
		document.querySelectorAll( '.ageonce-select' ).forEach( function ( select ) {
			window.updateSelectedCount( select );
		} );
	};

	window.toggleAccordion = function ( slug ) {
		var body = document.getElementById( 'body-' + slug );
		var toggle = document.getElementById( 'toggle-' + slug );
		if ( ! body || ! toggle ) {
			return;
		}
		if ( toggle.checked ) {
			body.classList.add( 'open' );
			window.initSelects( body );
		} else {
			body.classList.remove( 'open' );
		}
	};

	window.switchTab = function ( ptSlug, age ) {
		var container = document.getElementById( 'body-' + ptSlug );
		if ( ! container ) {
			return;
		}
		var links = container.querySelectorAll( '.ageonce-tab-link' );
		var contents = container.querySelectorAll( '.ageonce-tab-content' );

		links.forEach( function ( el ) {
			el.classList.remove( 'active' );
		} );
		contents.forEach( function ( el ) {
			el.classList.remove( 'active' );
		} );

		var linkEl = document.getElementById( 'tab-link-' + ptSlug + '-' + age );
		var contentEl = document.getElementById( 'tab-content-' + ptSlug + '-' + age );
		if ( linkEl ) {
			linkEl.classList.add( 'active' );
		}
		if ( contentEl ) {
			contentEl.classList.add( 'active' );
			window.initSelects( contentEl );
		}
	};

	window.toggleTabs = function ( ptSlug ) {
		var container = document.getElementById( 'body-' + ptSlug );
		if ( ! container ) {
			return;
		}
		var checkboxes = container.querySelectorAll( '.ageonce-age-option input' );
		var hiddenClass = 'ageonce-tab-link-hidden';

		checkboxes.forEach( function ( chk ) {
			var age = chk.value;
			var link = document.getElementById( 'tab-link-' + ptSlug + '-' + age );
			if ( link ) {
				if ( chk.checked ) {
					link.classList.remove( hiddenClass );
				} else {
					link.classList.add( hiddenClass );
				}
			}
		} );

		var activeLink = container.querySelector( '.ageonce-tab-link.active' );
		if ( activeLink && activeLink.classList.contains( hiddenClass ) ) {
			var firstVisible = container.querySelector( '.ageonce-tab-link:not(.' + hiddenClass + ')' );
			if ( firstVisible ) {
				firstVisible.click();
			}
		}
	};

	window.initSelects = function ( container ) {
		$( container )
			.find( '.wc-enhanced-select' )
			.each( function () {
				if ( $( this ).data( 'select2' ) ) {
					$( this ).select2( 'destroy' ).select2();
				}
				window.updateSelectedCount( this );
			} );
	};
} )( jQuery );
