/**
 * AgeOnce settings page: copy URI, enhanced selects, accordions, tabs.
 */
( function ( $ ) {
	'use strict';

	function activateSettingsPanel( panelId ) {
		if ( ! panelId ) {
			return;
		}
		var $navItems = $( '.ageonce-settings-nav-item' );
		var $panels = $( '.ageonce-panel' );
		if ( ! $panels.filter( '[data-ageonce-panel="' + panelId + '"]' ).length ) {
			panelId = 'connection';
		}

		$navItems.removeClass( 'is-active' );
		$navItems.filter( '[data-ageonce-panel="' + panelId + '"]' ).addClass( 'is-active' );
		$panels.removeClass( 'is-active' );
		var $active = $panels.filter( '[data-ageonce-panel="' + panelId + '"]' ).addClass( 'is-active' );

		if ( window.history && window.history.replaceState ) {
			window.history.replaceState( null, '', '#' + panelId );
		} else {
			window.location.hash = panelId;
		}

		if ( typeof window.initSelects === 'function' && $active.length ) {
			window.initSelects( $active.get( 0 ) );
		}
		if ( panelId === 'entrance' && typeof window.syncEntranceLinkPageOptions === 'function' ) {
			window.syncEntranceLinkPageOptions();
		}
	}

	$( document ).ready( function () {
		if ( window.ageonceAdmin.settingsUpdated ) {
			window.showLiveStatus( 'success', window.ageonceAdmin.saveTitleText, window.ageonceAdmin.saveHintText );
		}

		if ( $.fn.wpColorPicker ) {
			$( '.ageonce-color-field' ).wpColorPicker();
		}

		var initialPanel = ( window.location.hash || '' ).replace( /^#/, '' );
		if ( ! initialPanel ) {
			initialPanel = 'connection';
		}
		activateSettingsPanel( initialPanel );

		$( document ).on( 'click', '.ageonce-settings-nav-item', function ( e ) {
			e.preventDefault();
			activateSettingsPanel( $( this ).data( 'ageonce-panel' ) );
		} );

		$( document ).on( 'click', '[data-ageonce-setup-step]', function () {
			var step = $( this ).data( 'ageonce-setup-step' );
			var map = {
				account: 'connection',
				credentials: 'connection',
				redirect: 'connection',
				rules: 'content-rules',
			};
			if ( map[ step ] ) {
				activateSettingsPanel( map[ step ] );
			}
		} );

		var mediaFrame = null;
		var bgMediaFrame = null;
		$( document ).on( 'click', '#ageonce-appearance-logo-upload', function ( e ) {
			e.preventDefault();
			if ( mediaFrame ) {
				mediaFrame.open();
				return;
			}
			mediaFrame = wp.media( {
				title: window.ageonceAdmin.mediaTitle || 'Select logo',
				button: { text: window.ageonceAdmin.mediaButton || 'Use this logo' },
				multiple: false,
			} );
			mediaFrame.on( 'select', function () {
				var attachment = mediaFrame.state().get( 'selection' ).first().toJSON();
				$( '#ageonce_appearance_logo_id' ).val( attachment.id );
				var $preview = $( '#ageonce-appearance-logo-preview' );
				$preview.attr( 'src', attachment.url ).removeClass( 'ageonce-logo-preview--empty' );
			} );
			mediaFrame.open();
		} );

		$( document ).on( 'click', '#ageonce-appearance-logo-remove', function ( e ) {
			e.preventDefault();
			$( '#ageonce_appearance_logo_id' ).val( '0' );
			$( '#ageonce-appearance-logo-preview' ).attr( 'src', '' ).addClass( 'ageonce-logo-preview--empty' );
		} );

		$( document ).on( 'click', '#ageonce-appearance-bg-upload', function ( e ) {
			e.preventDefault();
			if ( bgMediaFrame ) {
				bgMediaFrame.open();
				return;
			}
			bgMediaFrame = wp.media( {
				title: window.ageonceAdmin.bgMediaTitle || 'Select entrance background image',
				button: { text: window.ageonceAdmin.bgMediaButton || 'Use this image' },
				multiple: false,
			} );
			bgMediaFrame.on( 'select', function () {
				var attachment = bgMediaFrame.state().get( 'selection' ).first().toJSON();
				$( '#ageonce_entrance_bg_image_id' ).val( attachment.id );
				var $preview = $( '#ageonce-appearance-bg-preview' );
				$preview.attr( 'src', attachment.url ).removeClass( 'ageonce-logo-preview--empty' );
			} );
			bgMediaFrame.open();
		} );

		$( document ).on( 'click', '#ageonce-appearance-bg-remove', function ( e ) {
			e.preventDefault();
			$( '#ageonce_entrance_bg_image_id' ).val( '0' );
			$( '#ageonce-appearance-bg-preview' ).attr( 'src', '' ).addClass( 'ageonce-logo-preview--empty' );
		} );

		$( document ).on( 'click', '.ageonce-appearance-reset', function ( e ) {
			e.preventDefault();
			var $btn = $( this );
			var scope = $btn.attr( 'data-scope' ) || 'all';
			var confirmText = window.ageonceAdmin.resetAppearanceConfirm ||
				'Reset gate appearance to defaults? This cannot be undone.';
			var successTitle = window.ageonceAdmin.resetAppearanceTitle || 'Appearance reset';
			var successHint = window.ageonceAdmin.resetAppearanceHint || '';

			if ( scope === 'inline' ) {
				confirmText = window.ageonceAdmin.resetInlineConfirm ||
					'Reset inline banner colours and text to defaults? This cannot be undone.';
				successTitle = window.ageonceAdmin.resetInlineTitle || 'Inline appearance reset';
				successHint = window.ageonceAdmin.resetInlineHint || '';
			}

			if ( ! window.confirm( confirmText ) ) {
				return;
			}

			var originalText = $btn.text();
			$btn.prop( 'disabled', true ).text( window.ageonceAdmin.resettingAppearanceText || 'Resetting...' );

			$.post( window.ageonceAdmin.ajaxUrl, {
				action: 'ageonce_reset_appearance',
				nonce: window.ageonceAdmin.resetAppearanceNonce,
				scope: scope,
			} )
				.done( function ( response ) {
					if ( ! response || ! response.success || ! response.data || ! response.data.defaults ) {
						window.showLiveStatus(
							'error',
							window.ageonceAdmin.errorTitleText,
							window.ageonceAdmin.genericErrorText
						);
						return;
					}

					var defaults = response.data.defaults;

					if ( scope === 'entrance' || scope === 'all' ) {
						$( '#ageonce_appearance_logo_id' ).val( String( defaults.logo_id || 0 ) );
						$( '#ageonce-appearance-logo-preview' ).attr( 'src', '' ).addClass( 'ageonce-logo-preview--empty' );
						$( '#ageonce_appearance_logo_width' ).val( String( defaults.logo_width || 0 ) );
						$( '#ageonce_entrance_bg_image_id' ).val( String( defaults.bg_image_id || 0 ) );
						$( '#ageonce-appearance-bg-preview' ).attr( 'src', '' ).addClass( 'ageonce-logo-preview--empty' );
					}

					if ( scope === 'inline' || scope === 'all' ) {
						$( '#ageonce_inline_heading' ).val( defaults.inline_heading || '' );
						$( '#ageonce_inline_message' ).val( defaults.inline_message || '' );
					}

					if ( scope === 'all' && typeof defaults.custom_css === 'string' ) {
						$( '#ageonce_appearance_custom_css' ).val( defaults.custom_css );
					}

					$( '.ageonce-color-field' ).each( function () {
						var $input = $( this );
						var surface = $input.attr( 'data-surface' );
						var key = $input.attr( 'data-color-key' );

						if ( scope !== 'all' && surface !== scope ) {
							return;
						}

						var hex = '';
						if ( surface && key && defaults[ surface ] && Object.prototype.hasOwnProperty.call( defaults[ surface ], key ) ) {
							hex = defaults[ surface ][ key ] || '';
						} else {
							hex = $input.attr( 'data-default-color' ) || '';
						}

						$input.val( hex );
						if ( typeof $input.wpColorPicker === 'function' ) {
							try {
								$input.wpColorPicker( 'color', hex || false );
							} catch ( err ) {
								$input.trigger( 'change' );
							}
						} else {
							$input.trigger( 'change' );
						}
					} );

					window.showLiveStatus( 'success', successTitle, successHint );
				} )
				.fail( function ( xhr ) {
					var message = window.ageonceAdmin.genericErrorText;
					if ( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) {
						message = xhr.responseJSON.data.message;
					}
					window.showLiveStatus( 'error', window.ageonceAdmin.errorTitleText, message );
				} )
				.always( function () {
					$btn.prop( 'disabled', false ).text( originalText );
				} );
		} );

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

			if ( typeof window.prepareEntranceLinksForSave === 'function' ) {
				window.prepareEntranceLinksForSave();
			}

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

		window.getEntrancePageMeta = function ( pageId ) {
			var pages = ( window.ageonceAdmin && window.ageonceAdmin.entrancePages ) || {};
			return pages[ String( pageId ) ] || null;
		};

		window.buildEntranceLinkTargetOptionsHtml = function ( keepValue, keepLabel ) {
			var html = '';
			if ( keepValue && String( keepValue ).indexOf( 'page:' ) !== 0 ) {
				html +=
					'<option value="' +
					String( keepValue ).replace( /"/g, '&quot;' ) +
					'" selected>' +
					$( '<div>' ).text( keepLabel || keepValue ).html() +
					'</option>';
			}
			$( '#ageonce-entrance-allowed-pages option:selected' ).each( function () {
				var pageId = String( $( this ).val() );
				var meta = window.getEntrancePageMeta( pageId );
				var title = ( meta && meta.title ) || $( this ).text();
				var url = ( meta && meta.url ) || $( this ).attr( 'data-url' ) || '';
				var ref = 'page:' + pageId;
				html +=
					'<option value="' +
					ref.replace( /"/g, '&quot;' ) +
					'" data-url="' +
					String( url ).replace( /"/g, '&quot;' ) +
					'" data-title="' +
					$( '<div>' ).text( title ).html().replace( /"/g, '&quot;' ) +
					'">' +
					$( '<div>' ).text( title ).html() +
					'</option>';
			} );
			return html;
		};

		window.applyEntranceLinkTargetValue = function ( $row ) {
			var $select = $row.find( '.ageonce-entrance-link-target' );
			var $url = $row.find( '.ageonce-entrance-link-url' );
			var $label = $row.find( '.ageonce-entrance-link-label' );
			var value = String( $select.val() || '' );

			if ( ! value ) {
				$url.val( '' );
				return;
			}

			if ( value.indexOf( 'page:' ) === 0 ) {
				var pageId = value.replace( /^page:/, '' );
				var meta = window.getEntrancePageMeta( pageId );
				var $option = $select.find( 'option' ).filter( function () {
					return String( $( this ).val() ) === value;
				} ).first();
				var pageUrl = ( meta && meta.url ) || $option.attr( 'data-url' ) || '';
				var pageTitle = ( meta && meta.title ) || $option.attr( 'data-title' ) || '';
				$url.val( pageUrl );
				if ( pageTitle && ! $.trim( $label.val() ) ) {
					$label.val( pageTitle );
				}
				return;
			}

			$url.val( value );
		};

		window.prepareEntranceLinksForSave = function () {
			$( '#ageonce-entrance-links [data-ageonce-link-row]' ).each( function () {
				var $row = $( this );
				window.applyEntranceLinkTargetValue( $row );
				var $label = $row.find( '.ageonce-entrance-link-label' );
				var $url = $row.find( '.ageonce-entrance-link-url' );
				var $select = $row.find( '.ageonce-entrance-link-target' );
				var value = String( $select.val() || '' );
				if ( value.indexOf( 'page:' ) === 0 && ! $.trim( $label.val() ) ) {
					var meta = window.getEntrancePageMeta( value.replace( /^page:/, '' ) );
					if ( meta && meta.title ) {
						$label.val( meta.title );
					}
				}
				if ( ! $.trim( $url.val() ) && value && value.indexOf( 'page:' ) !== 0 ) {
					$url.val( value );
				}
			} );
		};

		window.initEntranceLinkTarget = function ( $select ) {
			if ( ! $select || ! $select.length || typeof $select.select2 !== 'function' ) {
				return;
			}
			if ( $select.data( 'select2' ) ) {
				$select.select2( 'destroy' );
			}
			$select.select2( {
				width: '100%',
				tags: true,
				placeholder: window.ageonceAdmin.linkTargetPlaceholder || 'Select a page or type a URL',
				allowClear: true,
				createTag: function ( params ) {
					var term = $.trim( params.term || '' );
					if ( ! term ) {
						return null;
					}
					var looksLikeUrl =
						/^https?:\/\//i.test( term ) ||
						term.indexOf( '/' ) === 0 ||
						/^[a-z0-9.-]+\.[a-z]{2,}(\/.*)?$/i.test( term );
					if ( ! looksLikeUrl ) {
						return null;
					}
					return {
						id: term,
						text: term,
						newTag: true,
					};
				},
			} );
		};

		window.syncEntranceLinkPageOptions = function () {
			$( '.ageonce-entrance-link-target' ).each( function () {
				var $select = $( this );
				var $row = $select.closest( '[data-ageonce-link-row]' );
				var previous = String( $select.val() || '' );
				var previousLabel = $select.find( 'option:selected' ).text() || previous;
				var keepCustom = previous && previous.indexOf( 'page:' ) !== 0 ? previous : '';
				var optionsHtml = window.buildEntranceLinkTargetOptionsHtml( keepCustom, previousLabel );

				if ( $select.data( 'select2' ) ) {
					$select.select2( 'destroy' );
				}
				$select.html( optionsHtml );
				if ( previous && $select.find( 'option' ).filter( function () { return String( $( this ).val() ) === previous; } ).length ) {
					$select.val( previous );
				} else if ( keepCustom ) {
					$select.val( keepCustom );
				} else {
					$select.val( null );
				}
				window.initEntranceLinkTarget( $select );
				window.applyEntranceLinkTargetValue( $row );
			} );
		};

		$( '.ageonce-entrance-link-target' ).each( function () {
			window.initEntranceLinkTarget( $( this ) );
		} );

		$( document ).on( 'change', '#ageonce-entrance-allowed-pages', function () {
			window.syncEntranceLinkPageOptions();
		} );

		$( document ).on( 'change', '.ageonce-entrance-link-target', function () {
			window.applyEntranceLinkTargetValue( $( this ).closest( '[data-ageonce-link-row]' ) );
		} );

		$( document ).on( 'click', '#ageonce-entrance-add-link', function () {
			var $btn = $( this );
			var field = $btn.data( 'field' );
			var index = parseInt( $btn.data( 'next-index' ), 10 ) || 0;
			var template = document.getElementById( 'ageonce-entrance-link-row-template' );
			if ( ! template || ! template.content ) {
				return;
			}
			var source = template.content.querySelector( '[data-ageonce-link-row]' );
			if ( ! source ) {
				return;
			}
			var $row = $( source.cloneNode( true ) );
			$row.find( '.ageonce-entrance-link-label' ).attr( 'name', field + '[' + index + '][label]' ).val( '' );
			$row.find( '.ageonce-entrance-link-url' ).attr( 'name', field + '[' + index + '][url]' ).val( '' );
			$row.find( '.ageonce-entrance-link-target' ).html( window.buildEntranceLinkTargetOptionsHtml() ).val( null );
			$( '#ageonce-entrance-links' ).append( $row );
			window.initEntranceLinkTarget( $row.find( '.ageonce-entrance-link-target' ) );
			$btn.data( 'next-index', index + 1 );
		} );

		$( document ).on( 'click', '.ageonce-entrance-link-remove', function () {
			var $rows = $( '#ageonce-entrance-links .ageonce-entrance-link-row' );
			var $row = $( this ).closest( '.ageonce-entrance-link-row' );
			if ( $rows.length <= 1 ) {
				$row.find( '.ageonce-entrance-link-label' ).val( '' );
				$row.find( '.ageonce-entrance-link-url' ).val( '' );
				var $select = $row.find( '.ageonce-entrance-link-target' );
				if ( $select.data( 'select2' ) ) {
					$select.val( null ).trigger( 'change' );
				} else {
					$select.val( null );
				}
				return;
			}
			var $select = $row.find( '.ageonce-entrance-link-target' );
			if ( $select.data( 'select2' ) ) {
				$select.select2( 'destroy' );
			}
			$row.remove();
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
