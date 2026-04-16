/**
 * AgeOnce settings page: copy URI, enhanced selects, accordions, tabs.
 */
( function ( $ ) {
	'use strict';

	$( document ).ready( function () {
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
	} );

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
			} );
	};
} )( jQuery );
