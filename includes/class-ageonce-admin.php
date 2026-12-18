<?php
defined( 'ABSPATH' ) || exit;

class AgeOnce_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'current_screen', array( $this, 'clean_admin_notices' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		add_action( 'wp_ajax_ageonce_test_connection', array( $this, 'ajax_test_connection' ) );
		add_action( 'wp_ajax_ageonce_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_ageonce_reset_appearance', array( $this, 'ajax_reset_appearance' ) );
	}

	public function enqueue_admin_scripts( $hook ) {
		if ( $hook !== 'toplevel_page_ageonce-settings' ) {
			return;
		}

		$version = defined( 'AGEONCE_VERIFICATION_VERSION' ) ? AGEONCE_VERIFICATION_VERSION : '1.0.0';
		$base    = defined( 'AGEONCE_VERIFICATION_PLUGIN_FILE' ) ? AGEONCE_VERIFICATION_PLUGIN_FILE : dirname( __DIR__ ) . '/ageonce-verification.php';
		$deps    = array( 'jquery' );

		if ( function_exists( 'wc_enqueue_js' ) ) {
			wp_enqueue_style( 'woocommerce_admin_styles' );
			wp_enqueue_script( 'wc-enhanced-select' );
			$deps[] = 'wc-enhanced-select';
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		$deps[] = 'wp-color-picker';

		wp_enqueue_script(
			'ageonce-admin-settings',
			plugins_url( 'assets/js/admin-settings.js', $base ),
			$deps,
			$version,
			true
		);

		$entrance_pages_map = array();
		$pages_for_map      = get_pages( array( 'sort_column' => 'post_title', 'number' => 500 ) );
		if ( is_array( $pages_for_map ) ) {
			foreach ( $pages_for_map as $page_for_map ) {
				$page_id  = (int) $page_for_map->ID;
				$page_url = get_permalink( $page_id );
				if ( ! is_string( $page_url ) || $page_url === '' ) {
					continue;
				}
				$entrance_pages_map[ (string) $page_id ] = array(
					'title' => (string) $page_for_map->post_title,
					'url'   => $page_url,
				);
			}
		}

		wp_localize_script(
			'ageonce-admin-settings',
			'ageonceAdmin',
			array(
				'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
				'testNonce'         => wp_create_nonce( 'ageonce_test_connection' ),
				'testingText'       => __( 'Testing connection...', 'age-verification-with-ageonce' ),
				'missingFieldsText' => __( 'Enter Client ID and Client Secret first.', 'age-verification-with-ageonce' ),
				'genericErrorText'  => __( 'Connection test failed. Please try again.', 'age-verification-with-ageonce' ),
				'successTitleText'  => __( 'Connection verified', 'age-verification-with-ageonce' ),
				'successHintText'   => __( 'Next: configure rules and run your first checkout/content test below.', 'age-verification-with-ageonce' ),
				'errorTitleText'    => __( 'Connection failed', 'age-verification-with-ageonce' ),
				'saveNonce'         => wp_create_nonce( 'ageonce_save_settings' ),
				'saveTitleText'     => __( 'Settings saved', 'age-verification-with-ageonce' ),
				'saveHintText'      => __( 'Changes were saved without page reload.', 'age-verification-with-ageonce' ),
				'savingText'        => __( 'Saving...', 'age-verification-with-ageonce' ),
				'selectedCountText' => __( '%d selected', 'age-verification-with-ageonce' ),
				'settingsUpdated'   => isset( $_GET['settings-updated'] ) && sanitize_text_field( wp_unslash( $_GET['settings-updated'] ) ) === 'true',
				'mediaTitle'        => __( 'Select gate logo', 'age-verification-with-ageonce' ),
				'mediaButton'       => __( 'Use this logo', 'age-verification-with-ageonce' ),
				'resetAppearanceNonce' => wp_create_nonce( 'ageonce_reset_appearance' ),
				'resetAppearanceConfirm' => __( 'Reset entrance appearance to defaults? This clears the logo, background image, and entrance colours. This cannot be undone.', 'age-verification-with-ageonce' ),
				'resetAppearanceTitle' => __( 'Entrance appearance reset', 'age-verification-with-ageonce' ),
				'resetAppearanceHint'  => __( 'Logo, background image, and entrance colours are back to defaults.', 'age-verification-with-ageonce' ),
				'resetInlineConfirm'   => __( 'Reset inline banner colours and text to defaults? This cannot be undone.', 'age-verification-with-ageonce' ),
				'resetInlineTitle'     => __( 'Inline appearance reset', 'age-verification-with-ageonce' ),
				'resetInlineHint'      => __( 'Inline colours, heading, and message are back to defaults.', 'age-verification-with-ageonce' ),
				'resettingAppearanceText' => __( 'Resetting...', 'age-verification-with-ageonce' ),
				'bgMediaTitle'  => __( 'Select entrance background image', 'age-verification-with-ageonce' ),
				'bgMediaButton' => __( 'Use this image', 'age-verification-with-ageonce' ),
				'linkLabelPlaceholder' => __( 'Label (e.g. Privacy Policy)', 'age-verification-with-ageonce' ),
				'linkTargetPlaceholder' => __( 'Select a page or type a URL', 'age-verification-with-ageonce' ),
				'linkRemoveLabel'      => __( 'Remove link', 'age-verification-with-ageonce' ),
				'entrancePages'        => $entrance_pages_map,
			)
		);
	}

	public function clean_admin_notices() {
		$screen = get_current_screen();
		if ( $screen && $screen->id === 'toplevel_page_ageonce-settings' ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
		}
	}

	public function register_menu_page() {
		add_menu_page(
			__( 'AgeOnce Settings', 'age-verification-with-ageonce' ),
			__( 'AgeOnce', 'age-verification-with-ageonce' ),
			'manage_options',
			'ageonce-settings',
			array( $this, 'render_settings_page' ),
			'dashicons-shield',
			56
		);
	}

	public function register_settings() {
		register_setting(
			'ageonce_group',
			'ageonce_enabled',
			array(
				'type'              => 'string',
				'default'           => 'no',
				'sanitize_callback' => function ( $value ) {
					return in_array( $value, array( 'yes', 'no' ), true ) ? $value : 'no';
				},
			)
		);
		register_setting(
			'ageonce_group',
			'ageonce_client_id',
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		register_setting(
			'ageonce_group',
			'ageonce_client_secret',
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		register_setting(
			'ageonce_group',
			'ageonce_rules',
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( $this, 'sanitize_rules' ),
			)
		);
		register_setting(
			'ageonce_group',
			'ageonce_registration_enabled',
			array(
				'type'              => 'string',
				'default'           => 'no',
				'sanitize_callback' => function ( $value ) {
					return in_array( $value, array( 'yes', 'no' ), true ) ? $value : 'no';
				},
			)
		);
		register_setting(
			'ageonce_group',
			'ageonce_registration_age',
			array(
				'type'              => 'string',
				'default'           => '18',
				'sanitize_callback' => function ( $value ) {
					$age = (string) absint( $value );
					return in_array( $age, array( '16', '18', '19', '20', '21' ), true ) ? $age : '18';
				},
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_API::OPTION_CONTENT_DURATION,
			array(
				'type'              => 'string',
				'default'           => AgeOnce_API::DEFAULT_PASS_DURATION,
				'sanitize_callback' => function ( $value ) {
					return $this->sanitize_pass_duration( $value, AgeOnce_API::SURFACE_CONTENT );
				},
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_API::OPTION_CHECKOUT_DURATION,
			array(
				'type'              => 'string',
				'default'           => AgeOnce_API::DEFAULT_PASS_DURATION,
				'sanitize_callback' => function ( $value ) {
					return $this->sanitize_pass_duration( $value, AgeOnce_API::SURFACE_CHECKOUT );
				},
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_Entrance_Gate::OPTION_ENABLED,
			array(
				'type'              => 'string',
				'default'           => 'no',
				'sanitize_callback' => array( $this, 'sanitize_yes_no' ),
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_Entrance_Gate::OPTION_AGE,
			array(
				'type'              => 'string',
				'default'           => '18',
				'sanitize_callback' => array( $this, 'sanitize_entrance_age' ),
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_Entrance_Gate::OPTION_ALLOWED_PAGES,
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( $this, 'sanitize_entrance_pages' ),
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_Entrance_Gate::OPTION_LINKS,
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( $this, 'sanitize_entrance_links' ),
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_Entrance_Gate::OPTION_BYPASS_LOGGED_IN,
			array(
				'type'              => 'string',
				'default'           => 'yes',
				'sanitize_callback' => array( $this, 'sanitize_yes_no' ),
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_Entrance_Gate::OPTION_ALLOW_BOTS,
			array(
				'type'              => 'string',
				'default'           => 'no',
				'sanitize_callback' => array( $this, 'sanitize_yes_no' ),
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_Entrance_Gate::OPTION_HEADING,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_Entrance_Gate::OPTION_MESSAGE,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_textarea_field',
			)
		);

		register_setting(
			'ageonce_group',
			AgeOnce_Appearance::OPTION_LOGO_ID,
			array(
				'type'              => 'integer',
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_Appearance::OPTION_LOGO_WIDTH,
			array(
				'type'              => 'integer',
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_Appearance::OPTION_BG_IMAGE_ID,
			array(
				'type'              => 'integer',
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_Appearance::OPTION_CUSTOM_CSS,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => array( $this, 'sanitize_custom_css' ),
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_Appearance::OPTION_INLINE_HEADING,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		register_setting(
			'ageonce_group',
			AgeOnce_Appearance::OPTION_INLINE_MESSAGE,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_textarea_field',
			)
		);

		foreach ( array( 'entrance', 'inline' ) as $surface ) {
			foreach ( AgeOnce_Appearance::COLOR_KEYS as $color_key ) {
				$defaults = AgeOnce_Appearance::get_default_colors( $surface );
				register_setting(
					'ageonce_group',
					AgeOnce_Appearance::color_option_name( $surface, $color_key ),
					array(
						'type'              => 'string',
						'default'           => isset( $defaults[ $color_key ] ) ? $defaults[ $color_key ] : '',
						'sanitize_callback' => array( $this, 'sanitize_appearance_color' ),
					)
				);
			}
		}
	}

	/**
	 * @param mixed $value Raw colour.
	 * @return string
	 */
	public function sanitize_appearance_color( $value ) {
		$hex = AgeOnce_Appearance::sanitize_hex_color( $value );
		return ( $hex !== '' ) ? $hex : '';
	}

	/**
	 * @param mixed $value Raw CSS.
	 * @return string
	 */
	public function sanitize_custom_css( $value ) {
		return wp_strip_all_tags( (string) $value );
	}

	/**
	 * Sanitize a yes/no switch value.
	 *
	 * @param mixed $value Raw value.
	 * @return string 'yes' or 'no'.
	 */
	public function sanitize_yes_no( $value ) {
		return ( $value === 'yes' ) ? 'yes' : 'no';
	}

	/**
	 * Sanitize the entrance age against the allowed thresholds.
	 *
	 * @param mixed $value Raw value.
	 * @return string One of 16/18/19/20/21.
	 */
	public function sanitize_entrance_age( $value ) {
		$age = (string) absint( $value );
		return in_array( $age, AgeOnce_Entrance_Gate::ALLOWED_AGES, true ) ? $age : '18';
	}

	/**
	 * Sanitize the entrance allowlist: keep only IDs of existing pages.
	 *
	 * @param mixed $value Raw value (array of IDs).
	 * @return int[]
	 */
	public function sanitize_entrance_pages( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$out = array();
		foreach ( $value as $id ) {
			$id = absint( $id );
			if ( $id > 0 && get_post_type( $id ) === 'page' ) {
				$out[] = $id;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Sanitize configurable gate links (array of label/url rows).
	 *
	 * @param mixed $value Raw value.
	 * @return array<int,array{label:string,url:string}>
	 */
	public function sanitize_entrance_links( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$out = array();
		foreach ( $value as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$label   = isset( $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : '';
			$raw_url = isset( $row['url'] ) ? trim( (string) $row['url'] ) : '';
			if ( $raw_url === '' ) {
				continue;
			}
			// Resolve page:ID leftovers from the picker into a real permalink.
			if ( preg_match( '/^page:(\d+)$/', $raw_url, $page_match ) ) {
				$page_id = absint( $page_match[1] );
				$permalink = $page_id > 0 ? get_permalink( $page_id ) : false;
				if ( ! is_string( $permalink ) || $permalink === '' ) {
					continue;
				}
				$raw_url = $permalink;
				if ( $label === '' ) {
					$title = get_the_title( $page_id );
					$label = is_string( $title ) ? sanitize_text_field( $title ) : '';
				}
			}
			if ( strpos( $raw_url, '/' ) === 0 ) {
				$url = esc_url_raw( home_url( $raw_url ) );
			} elseif ( preg_match( '#^https?://#i', $raw_url ) ) {
				$url = esc_url_raw( $raw_url );
			} else {
				$url = esc_url_raw( 'https://' . ltrim( $raw_url, '/' ) );
			}
			if ( $url === '' ) {
				continue;
			}
			if ( $label === '' ) {
				$label = $url;
			}
			$out[] = array(
				'label' => $label,
				'url'   => $url,
			);
			if ( count( $out ) >= AgeOnce_Entrance_Gate::MAX_LINKS ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Accept only the pass durations offered for a surface. Anything else keeps the saved choice.
	 *
	 * @param mixed  $value   Raw submitted value.
	 * @param string $surface AgeOnce_API::SURFACE_CONTENT or AgeOnce_API::SURFACE_CHECKOUT.
	 * @return string Duration key.
	 */
	private function sanitize_pass_duration( $value, $surface ) {
		$key     = is_scalar( $value ) ? sanitize_key( (string) $value ) : '';
		$allowed = AgeOnce_API::get_allowed_pass_durations( $surface );

		return isset( $allowed[ $key ] ) ? $key : AgeOnce_API::get_pass_duration_key( $surface );
	}

	/**
	 * Label for a pass duration choice.
	 *
	 * @param string $key Duration key from AgeOnce_API::get_allowed_pass_durations().
	 * @return string
	 */
	private function get_pass_duration_label( $key ) {
		switch ( $key ) {
			case 'session':
				return __( 'Until the browser is closed (24 hours at most)', 'age-verification-with-ageonce' );
			case '1h':
				return __( '1 hour', 'age-verification-with-ageonce' );
			case '7d':
				return __( '7 days', 'age-verification-with-ageonce' );
			case '30d':
				return __( '30 days', 'age-verification-with-ageonce' );
			case '24h':
			default:
				return __( '24 hours (default)', 'age-verification-with-ageonce' );
		}
	}

	/**
	 * Human labels for appearance colour tokens.
	 *
	 * @return array<string,string>
	 */
	/**
	 * Colour field labels for a surface.
	 *
	 * @param string $surface entrance|inline.
	 * @return array<string,string>
	 */
	private function get_appearance_color_labels( $surface = 'entrance' ) {
		$labels = array(
			'bg'          => __( 'Background colour', 'age-verification-with-ageonce' ),
			'card'        => __( 'Card / panel', 'age-verification-with-ageonce' ),
			'text'        => __( 'Text', 'age-verification-with-ageonce' ),
			'muted'       => __( 'Muted text', 'age-verification-with-ageonce' ),
			'button'      => __( 'Button', 'age-verification-with-ageonce' ),
			'button_text' => __( 'Button text', 'age-verification-with-ageonce' ),
			'accent'      => __( 'Accent (18+ badge)', 'age-verification-with-ageonce' ),
		);

		if ( 'inline' === $surface ) {
			$labels['bg']          = __( 'Banner background', 'age-verification-with-ageonce' );
			$labels['text']        = __( 'Text (optional)', 'age-verification-with-ageonce' );
			$labels['muted']       = __( 'Muted text (optional)', 'age-verification-with-ageonce' );
			$labels['button']      = __( 'Button (optional)', 'age-verification-with-ageonce' );
			$labels['button_text'] = __( 'Button text (optional)', 'age-verification-with-ageonce' );
			$labels['accent']      = __( 'Accent', 'age-verification-with-ageonce' );
		}

		return $labels;
	}

	/**
	 * Render one entrance-screen link row: label + single page/URL picker.
	 *
	 * @param int                  $index          Row index.
	 * @param array<string,string> $row            Keys: label, url.
	 * @param array<int,WP_Post>   $allowed_pages  Pages currently allowed without the gate.
	 * @param string               $field          Option name for links.
	 */
	private function render_entrance_link_row( $index, array $row, array $allowed_pages, $field ) {
		$label           = isset( $row['label'] ) ? (string) $row['label'] : '';
		$url             = isset( $row['url'] ) ? (string) $row['url'] : '';
		$matched_page_id = 0;
		$url_norm        = $url !== '' ? untrailingslashit( $url ) : '';
		if ( $url_norm !== '' ) {
			foreach ( $allowed_pages as $page ) {
				$page_url = untrailingslashit( (string) get_permalink( $page->ID ) );
				if ( $page_url !== '' && $page_url === $url_norm ) {
					$matched_page_id = (int) $page->ID;
					break;
				}
			}
		}
		$target_value = $matched_page_id > 0 ? 'page:' . $matched_page_id : $url;
		?>
		<div class="ageonce-entrance-link-row" data-ageonce-link-row>
			<input type="text"
				name="<?php echo esc_attr( $field ); ?>[<?php echo (int) $index; ?>][label]"
				value="<?php echo esc_attr( $label ); ?>"
				class="ageonce-input ageonce-entrance-link-label"
				placeholder="<?php esc_attr_e( 'Label (e.g. Privacy Policy)', 'age-verification-with-ageonce' ); ?>">
			<select class="ageonce-entrance-link-target" aria-label="<?php esc_attr_e( 'Page or custom URL', 'age-verification-with-ageonce' ); ?>">
				<?php if ( $matched_page_id <= 0 && $url !== '' ) : ?>
					<option value="<?php echo esc_attr( $url ); ?>" selected><?php echo esc_html( $url ); ?></option>
				<?php endif; ?>
				<?php foreach ( $allowed_pages as $page ) : ?>
					<option
						value="<?php echo esc_attr( 'page:' . (int) $page->ID ); ?>"
						data-url="<?php echo esc_url( get_permalink( $page->ID ) ); ?>"
						data-title="<?php echo esc_attr( $page->post_title ); ?>"
						<?php selected( $target_value, 'page:' . (int) $page->ID ); ?>
					><?php echo esc_html( $page->post_title ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="hidden"
				name="<?php echo esc_attr( $field ); ?>[<?php echo (int) $index; ?>][url]"
				value="<?php echo esc_attr( $url ); ?>"
				class="ageonce-entrance-link-url">
			<button type="button" class="button ageonce-entrance-link-remove" aria-label="<?php esc_attr_e( 'Remove link', 'age-verification-with-ageonce' ); ?>">&times;</button>
		</div>
		<?php
	}

	/**
	 * Render colour pickers for one appearance surface.
	 *
	 * @param string               $surface entrance|inline.
	 * @param array<string,string> $colors  Current colours.
	 * @param array<int,string>|null $only_keys Optional subset of COLOR_KEYS.
	 */
	private function render_appearance_color_fields( $surface, array $colors, $only_keys = null ) {
		$surface  = AgeOnce_Appearance::normalize_surface( $surface );
		$labels   = $this->get_appearance_color_labels( $surface );
		$defaults = AgeOnce_Appearance::get_default_colors( $surface );
		$keys     = AgeOnce_Appearance::COLOR_KEYS;
		if ( is_array( $only_keys ) && ! empty( $only_keys ) ) {
			$keys = array_values( array_intersect( $keys, $only_keys ) );
		} elseif ( 'inline' === $surface ) {
			// Inline banners are a single panel — no separate page bg vs card.
			$keys = array( 'bg', 'text', 'muted', 'button', 'button_text', 'accent' );
		}
		echo '<div class="ageonce-grid-2 ageonce-appearance-colors">';
		foreach ( $keys as $key ) {
			$opt         = AgeOnce_Appearance::color_option_name( $surface, $key );
			$value       = isset( $colors[ $key ] ) ? $colors[ $key ] : '';
			$label       = isset( $labels[ $key ] ) ? $labels[ $key ] : $key;
			$default_hex = isset( $defaults[ $key ] ) ? $defaults[ $key ] : $value;
			?>
			<div class="ageonce-form-group">
				<label class="ageonce-label" for="<?php echo esc_attr( $opt ); ?>"><?php echo esc_html( $label ); ?></label>
				<input type="text" class="ageonce-input ageonce-color-field" id="<?php echo esc_attr( $opt ); ?>" name="<?php echo esc_attr( $opt ); ?>" value="<?php echo esc_attr( $value ); ?>" data-default-color="<?php echo esc_attr( $default_hex ); ?>" data-surface="<?php echo esc_attr( $surface ); ?>" data-color-key="<?php echo esc_attr( $key ); ?>">
			</div>
			<?php
		}
		echo '</div>';
	}

	/**
	 * Sanitize content rules option (nested array).
	 *
	 * @param mixed $value Raw option value.
	 * @return array Sanitized rules.
	 */
	public function sanitize_rules( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$allowed_ages = array( '16', '18', '19', '20', '21' );
		$out          = array();

		foreach ( $value as $pt_raw => $data ) {
			$pt = sanitize_key( (string) $pt_raw );
			if ( $pt === '' || ! post_type_exists( $pt ) || ! is_array( $data ) ) {
				continue;
			}

			$out[ $pt ] = array();

			if ( isset( $data['enabled'] ) ) {
				$out[ $pt ]['enabled'] = ( $data['enabled'] === 'yes' ) ? 'yes' : 'no';
			}
			if ( isset( $data['manual_lock_enabled'] ) ) {
				$out[ $pt ]['manual_lock_enabled'] = ( $data['manual_lock_enabled'] === 'yes' ) ? 'yes' : 'no';
			}
			if ( $pt === 'product' ) {
				$out[ $pt ]['gate_product_pages'] = ( isset( $data['gate_product_pages'] ) && $data['gate_product_pages'] === 'yes' ) ? 'yes' : 'no';
			}
			if ( isset( $data['enabled_ages'] ) && is_array( $data['enabled_ages'] ) ) {
				$clean_ages = array();
				foreach ( $data['enabled_ages'] as $a ) {
					$a = (string) absint( $a );
					if ( in_array( $a, $allowed_ages, true ) ) {
						$clean_ages[] = $a;
					}
				}
				$clean_ages = array_values( array_unique( $clean_ages ) );
				if ( ! empty( $clean_ages ) ) {
					$out[ $pt ]['enabled_ages'] = $clean_ages;
				}
			}
			if ( isset( $data['ages'] ) && is_array( $data['ages'] ) ) {
				$tax_for_pt = get_object_taxonomies( $pt, 'names' );
				$out[ $pt ]['ages'] = array();

				foreach ( $data['ages'] as $age_key => $age_block ) {
					$age_str = (string) absint( $age_key );
					if ( ! in_array( $age_str, $allowed_ages, true ) || ! is_array( $age_block ) ) {
						continue;
					}
					if ( empty( $age_block['taxonomies'] ) || ! is_array( $age_block['taxonomies'] ) ) {
						continue;
					}

					$out[ $pt ]['ages'][ $age_str ] = array( 'taxonomies' => array() );

					foreach ( $age_block['taxonomies'] as $tax_raw => $term_ids ) {
						$tax = sanitize_key( (string) $tax_raw );
						if ( $tax === '' || ! in_array( $tax, $tax_for_pt, true ) || ! is_array( $term_ids ) ) {
							continue;
						}

						$valid_ids = array();
						foreach ( $term_ids as $tid ) {
							$tid = absint( $tid );
							if ( $tid <= 0 ) {
								continue;
							}
							$term = get_term( $tid, $tax );
							if ( $term && ! is_wp_error( $term ) ) {
								$valid_ids[] = $tid;
							}
						}
						$valid_ids = array_values( array_unique( $valid_ids ) );
						if ( ! empty( $valid_ids ) ) {
							$out[ $pt ]['ages'][ $age_str ]['taxonomies'][ $tax ] = $valid_ids;
						}
					}
				}
			}
		}

		return $out;
	}

	private function get_formatted_terms( $taxonomy ) {
		$terms = get_terms( array(
			'taxonomy'         => $taxonomy,
			'hide_empty'       => false,
			'suppress_filter'  => true,
		) );

		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return array();
		}

		$term_list = array();
		$id_map    = array();
		foreach ( $terms as $term ) {
			$id_map[ $term->term_id ] = $term;
		}

		foreach ( $terms as $term ) {
			$name_parts      = array( $term->name );
			$current_parent  = $term->parent;
			while ( $current_parent && isset( $id_map[ $current_parent ] ) ) {
				$parent_term   = $id_map[ $current_parent ];
				array_unshift( $name_parts, $parent_term->name );
				$current_parent = $parent_term->parent;
			}
			$term_list[ $term->term_id ] = implode( ' > ', $name_parts );
		}
		asort( $term_list );
		return $term_list;
	}

	private function has_configured_rules( array $rules ) {
		foreach ( $rules as $data ) {
			if ( ! is_array( $data ) || ! isset( $data['enabled'] ) || $data['enabled'] !== 'yes' ) {
				continue;
			}
			if ( ! empty( $data['manual_lock_enabled'] ) && $data['manual_lock_enabled'] === 'yes' ) {
				return true;
			}
			if ( ! empty( $data['ages'] ) && is_array( $data['ages'] ) ) {
				foreach ( $data['ages'] as $age_block ) {
					if ( ! empty( $age_block['taxonomies'] ) && is_array( $age_block['taxonomies'] ) ) {
						foreach ( $age_block['taxonomies'] as $term_ids ) {
							if ( ! empty( $term_ids ) ) {
								return true;
							}
						}
					}
				}
			}
		}
		return false;
	}

	private function get_connection_signature( $client_id, $client_secret ) {
		return hash( 'sha256', (string) $client_id . '|' . (string) $client_secret . '|' . AgeOnce_API::get_redirect_uri() );
	}

	private function is_connection_tested( $client_id, $client_secret ) {
		if ( trim( (string) $client_id ) === '' || trim( (string) $client_secret ) === '' ) {
			return false;
		}
		return get_option( 'ageonce_connection_test_signature', '' ) === $this->get_connection_signature( $client_id, $client_secret );
	}

	private function render_setup_step( $is_done, $label, $description, $link_url = '', $link_label = '', $step_key = '' ) {
		$classes = 'ageonce-setup-step' . ( $is_done ? ' is-done' : '' );
		$icon    = $is_done ? 'dashicons-yes' : 'dashicons-marker';
		$step_attr = $step_key ? ' data-ageonce-setup-step="' . esc_attr( $step_key ) . '"' : '';
		?>
		<li class="<?php echo esc_attr( $classes ); ?>"<?php echo $step_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from esc_attr above. ?>>
			<span class="ageonce-setup-step-icon" aria-hidden="true">
				<span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
			</span>
			<span class="ageonce-setup-step-body">
				<strong><?php echo esc_html( $label ); ?></strong>
				<span><?php echo esc_html( $description ); ?></span>
				<?php if ( $link_url && $link_label ) : ?>
					<a href="<?php echo esc_url( $link_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $link_label ); ?> ↗</a>
				<?php endif; ?>
			</span>
		</li>
		<?php
	}

	private function is_primary_taxonomy( $post_type, $taxonomy ) {
		$primary_map = array(
			'product' => array( 'product_cat', 'product_tag' ),
			'post'    => array( 'category', 'post_tag' ),
		);

		return isset( $primary_map[ $post_type ] ) && in_array( $taxonomy, $primary_map[ $post_type ], true );
	}

	private function render_taxonomy_rule_field( $pt_slug, $age, $tax_slug, $tax_obj, array $terms_list, array $selected_terms ) {
		$selected_count = count( array_unique( array_map( 'absint', $selected_terms ) ) );
		$select_id      = 'ageonce-select-' . sanitize_html_class( $pt_slug . '-' . $age . '-' . $tax_slug );
		?>
		<div class="ageonce-form-group ageonce-taxonomy-rule">
			<div class="ageonce-taxonomy-head">
				<div>
					<label class="ageonce-label" for="<?php echo esc_attr( $select_id ); ?>"><?php echo esc_html( $tax_obj->labels->name ); ?></label>
					<span class="ageonce-selected-count" data-selected-count-for="<?php echo esc_attr( $select_id ); ?>">
						<?php
						printf(
							/* translators: %d: selected terms count. */
							esc_html__( '%d selected', 'age-verification-with-ageonce' ),
							absint( $selected_count )
						);
						?>
					</span>
				</div>
				<div class="ageonce-action-links">
					<a href="#" class="ageonce-action-link select-all" title="<?php esc_attr_e( 'Select every item in this rule group.', 'age-verification-with-ageonce' ); ?>"><?php esc_html_e( 'Select all', 'age-verification-with-ageonce' ); ?></a>
					<span aria-hidden="true">/</span>
					<a href="#" class="ageonce-action-link select-none" title="<?php esc_attr_e( 'Clear every item in this rule group.', 'age-verification-with-ageonce' ); ?>"><?php esc_html_e( 'None', 'age-verification-with-ageonce' ); ?></a>
				</div>
			</div>

			<select id="<?php echo esc_attr( $select_id ); ?>"
					name="ageonce_rules[<?php echo esc_attr( $pt_slug ); ?>][ages][<?php echo esc_attr( $age ); ?>][taxonomies][<?php echo esc_attr( $tax_slug ); ?>][]"
					multiple class="wc-enhanced-select ageonce-select"
					title="<?php esc_attr_e( 'Select the terms that should require age verification.', 'age-verification-with-ageonce' ); ?>"
					aria-label="<?php echo esc_attr( $tax_obj->labels->name ); ?>">
				<?php foreach ( $terms_list as $term_id => $term_name ) : ?>
					<option value="<?php echo esc_attr( $term_id ); ?>"
						<?php echo ( in_array( $term_id, $selected_terms, true ) || in_array( (string) $term_id, $selected_terms, true ) ) ? 'selected' : ''; ?>>
						<?php echo esc_html( $term_name ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	}

	public function ajax_test_connection() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You do not have permission to test this connection.', 'age-verification-with-ageonce' ) ),
				403
			);
		}

		check_ajax_referer( 'ageonce_test_connection', 'nonce' );

		$client_id     = isset( $_POST['client_id'] ) ? sanitize_text_field( wp_unslash( $_POST['client_id'] ) ) : '';
		$client_secret = isset( $_POST['client_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['client_secret'] ) ) : '';

		if ( $client_id === '' || $client_secret === '' ) {
			wp_send_json_error(
				array( 'message' => __( 'Enter Client ID and Client Secret first.', 'age-verification-with-ageonce' ) ),
				400
			);
		}

		$response = wp_remote_post(
			AGEONCE_API_URL . '/oauth/token',
			array(
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( $client_id . ':' . $client_secret ),
					'Content-Type'  => 'application/x-www-form-urlencoded',
				),
				'body'    => array(
					'grant_type'   => 'authorization_code',
					'code'         => 'ageonce_connection_test',
					'redirect_uri' => AgeOnce_API::get_redirect_uri(),
					'state'        => 'ageonce_connection_test',
				),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error(
				array(
					'message' => sprintf(
						/* translators: %s: WordPress HTTP API error message. */
						__( 'Unable to reach AgeOnce API: %s', 'age-verification-with-ageonce' ),
						$response->get_error_message()
					),
				),
				500
			);
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		$body          = wp_remote_retrieve_body( $response );
		$data          = json_decode( $body, true );
		$error_code    = is_array( $data ) && isset( $data['error'] ) ? sanitize_key( (string) $data['error'] ) : '';

		if ( in_array( $error_code, array( 'invalid_grant', 'expired_code', 'code_already_used', 'verification_not_found' ), true ) ) {
			update_option( 'ageonce_client_id', $client_id, false );
			update_option( 'ageonce_client_secret', $client_secret, false );
			update_option( 'ageonce_connection_test_signature', $this->get_connection_signature( $client_id, $client_secret ), false );
			wp_send_json_success(
				array( 'message' => __( 'Connection looks good. Credentials were saved and the Redirect URL was accepted by AgeOnce.', 'age-verification-with-ageonce' ) )
			);
		}

		if ( $error_code === 'invalid_client' ) {
			delete_option( 'ageonce_connection_test_signature' );
			wp_send_json_error(
				array( 'message' => __( 'Invalid Client ID or Client Secret. Copy fresh credentials from the AgeOnce dashboard.', 'age-verification-with-ageonce' ) ),
				401
			);
		}

		if ( $error_code === 'invalid_redirect_uri' ) {
			delete_option( 'ageonce_connection_test_signature' );
			wp_send_json_error(
				array( 'message' => __( 'AgeOnce rejected the Redirect URL. Copy the Redirect URL below into your AgeOnce dashboard and try again.', 'age-verification-with-ageonce' ) ),
				400
			);
		}

		wp_send_json_error(
			array(
				'message' => sprintf(
					/* translators: 1: HTTP status code, 2: API error code. */
					__( 'Unexpected API response (%1$d%2$s). Check credentials and try again.', 'age-verification-with-ageonce' ),
					absint( $response_code ),
					$error_code ? ', ' . $error_code : ''
				),
			),
			$response_code ? $response_code : 500
		);
	}

	/**
	 * AJAX: reset Gate appearance options to plugin defaults.
	 */
	public function ajax_reset_appearance() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to reset appearance.', 'age-verification-with-ageonce' ) ), 403 );
		}

		check_ajax_referer( 'ageonce_reset_appearance', 'nonce' );

		$scope = isset( $_POST['scope'] ) ? sanitize_key( wp_unslash( (string) $_POST['scope'] ) ) : 'all';
		if ( ! in_array( $scope, array( 'entrance', 'inline', 'all' ), true ) ) {
			$scope = 'all';
		}

		$defaults = AgeOnce_Appearance::reset_to_defaults( $scope );

		$message = __( 'Appearance reset to defaults.', 'age-verification-with-ageonce' );
		if ( 'entrance' === $scope ) {
			$message = __( 'Entrance appearance reset to defaults.', 'age-verification-with-ageonce' );
		} elseif ( 'inline' === $scope ) {
			$message = __( 'Inline appearance reset to defaults.', 'age-verification-with-ageonce' );
		}

		wp_send_json_success(
			array(
				'message'  => $message,
				'defaults' => $defaults,
			)
		);
	}

	public function ajax_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to save settings.', 'age-verification-with-ageonce' ) ), 403 );
		}

		check_ajax_referer( 'ageonce_save_settings', 'nonce' );

		$form_data = isset( $_POST['form_data'] ) ? (string) wp_unslash( $_POST['form_data'] ) : '';
		if ( $form_data === '' ) {
			wp_send_json_error( array( 'message' => __( 'No form data received.', 'age-verification-with-ageonce' ) ), 400 );
		}

		$parsed = array();
		parse_str( $form_data, $parsed );

		$enabled = isset( $parsed['ageonce_enabled'] ) && $parsed['ageonce_enabled'] === 'yes' ? 'yes' : 'no';
		$client_id = isset( $parsed['ageonce_client_id'] ) ? sanitize_text_field( (string) $parsed['ageonce_client_id'] ) : '';
		$client_secret = isset( $parsed['ageonce_client_secret'] ) ? sanitize_text_field( (string) $parsed['ageonce_client_secret'] ) : '';
		$rules = isset( $parsed['ageonce_rules'] ) ? $this->sanitize_rules( $parsed['ageonce_rules'] ) : array();
		$registration_enabled = isset( $parsed['ageonce_registration_enabled'] ) && $parsed['ageonce_registration_enabled'] === 'yes' ? 'yes' : 'no';
		$registration_age_raw = isset( $parsed['ageonce_registration_age'] ) ? (string) absint( $parsed['ageonce_registration_age'] ) : '18';
		$registration_age = in_array( $registration_age_raw, array( '16', '18', '19', '20', '21' ), true ) ? $registration_age_raw : '18';

		update_option( 'ageonce_enabled', $enabled, false );
		update_option( 'ageonce_client_id', $client_id, false );
		update_option( 'ageonce_client_secret', $client_secret, false );
		update_option( 'ageonce_rules', $rules, false );
		update_option( 'ageonce_registration_enabled', $registration_enabled, false );
		update_option( 'ageonce_registration_age', $registration_age, false );

		// Only change a duration when its field was submitted. The checkout field is absent without WooCommerce.
		if ( isset( $parsed[ AgeOnce_API::OPTION_CONTENT_DURATION ] ) ) {
			update_option(
				AgeOnce_API::OPTION_CONTENT_DURATION,
				$this->sanitize_pass_duration( $parsed[ AgeOnce_API::OPTION_CONTENT_DURATION ], AgeOnce_API::SURFACE_CONTENT ),
				false
			);
		}
		if ( isset( $parsed[ AgeOnce_API::OPTION_CHECKOUT_DURATION ] ) ) {
			update_option(
				AgeOnce_API::OPTION_CHECKOUT_DURATION,
				$this->sanitize_pass_duration( $parsed[ AgeOnce_API::OPTION_CHECKOUT_DURATION ], AgeOnce_API::SURFACE_CHECKOUT ),
				false
			);
		}

		// Site entrance gate settings.
		update_option(
			AgeOnce_Entrance_Gate::OPTION_ENABLED,
			( isset( $parsed[ AgeOnce_Entrance_Gate::OPTION_ENABLED ] ) && $parsed[ AgeOnce_Entrance_Gate::OPTION_ENABLED ] === 'yes' ) ? 'yes' : 'no',
			false
		);
		update_option(
			AgeOnce_Entrance_Gate::OPTION_AGE,
			$this->sanitize_entrance_age( isset( $parsed[ AgeOnce_Entrance_Gate::OPTION_AGE ] ) ? $parsed[ AgeOnce_Entrance_Gate::OPTION_AGE ] : '18' ),
			false
		);
		update_option(
			AgeOnce_Entrance_Gate::OPTION_ALLOWED_PAGES,
			$this->sanitize_entrance_pages( isset( $parsed[ AgeOnce_Entrance_Gate::OPTION_ALLOWED_PAGES ] ) ? $parsed[ AgeOnce_Entrance_Gate::OPTION_ALLOWED_PAGES ] : array() ),
			false
		);
		update_option(
			AgeOnce_Entrance_Gate::OPTION_LINKS,
			$this->sanitize_entrance_links( isset( $parsed[ AgeOnce_Entrance_Gate::OPTION_LINKS ] ) ? $parsed[ AgeOnce_Entrance_Gate::OPTION_LINKS ] : array() ),
			false
		);
		update_option(
			AgeOnce_Entrance_Gate::OPTION_BYPASS_LOGGED_IN,
			( isset( $parsed[ AgeOnce_Entrance_Gate::OPTION_BYPASS_LOGGED_IN ] ) && $parsed[ AgeOnce_Entrance_Gate::OPTION_BYPASS_LOGGED_IN ] === 'yes' ) ? 'yes' : 'no',
			false
		);
		update_option(
			AgeOnce_Entrance_Gate::OPTION_ALLOW_BOTS,
			( isset( $parsed[ AgeOnce_Entrance_Gate::OPTION_ALLOW_BOTS ] ) && $parsed[ AgeOnce_Entrance_Gate::OPTION_ALLOW_BOTS ] === 'yes' ) ? 'yes' : 'no',
			false
		);
		update_option(
			AgeOnce_Entrance_Gate::OPTION_HEADING,
			isset( $parsed[ AgeOnce_Entrance_Gate::OPTION_HEADING ] ) ? sanitize_text_field( (string) $parsed[ AgeOnce_Entrance_Gate::OPTION_HEADING ] ) : '',
			false
		);
		update_option(
			AgeOnce_Entrance_Gate::OPTION_MESSAGE,
			isset( $parsed[ AgeOnce_Entrance_Gate::OPTION_MESSAGE ] ) ? sanitize_textarea_field( (string) $parsed[ AgeOnce_Entrance_Gate::OPTION_MESSAGE ] ) : '',
			false
		);

		update_option(
			AgeOnce_Appearance::OPTION_LOGO_ID,
			isset( $parsed[ AgeOnce_Appearance::OPTION_LOGO_ID ] ) ? absint( $parsed[ AgeOnce_Appearance::OPTION_LOGO_ID ] ) : 0,
			false
		);
		update_option(
			AgeOnce_Appearance::OPTION_LOGO_WIDTH,
			isset( $parsed[ AgeOnce_Appearance::OPTION_LOGO_WIDTH ] ) ? absint( $parsed[ AgeOnce_Appearance::OPTION_LOGO_WIDTH ] ) : 0,
			false
		);
		update_option(
			AgeOnce_Appearance::OPTION_BG_IMAGE_ID,
			isset( $parsed[ AgeOnce_Appearance::OPTION_BG_IMAGE_ID ] ) ? absint( $parsed[ AgeOnce_Appearance::OPTION_BG_IMAGE_ID ] ) : 0,
			false
		);
		update_option(
			AgeOnce_Appearance::OPTION_CUSTOM_CSS,
			isset( $parsed[ AgeOnce_Appearance::OPTION_CUSTOM_CSS ] ) ? $this->sanitize_custom_css( $parsed[ AgeOnce_Appearance::OPTION_CUSTOM_CSS ] ) : '',
			false
		);
		update_option(
			AgeOnce_Appearance::OPTION_INLINE_HEADING,
			isset( $parsed[ AgeOnce_Appearance::OPTION_INLINE_HEADING ] ) ? sanitize_text_field( (string) $parsed[ AgeOnce_Appearance::OPTION_INLINE_HEADING ] ) : '',
			false
		);
		update_option(
			AgeOnce_Appearance::OPTION_INLINE_MESSAGE,
			isset( $parsed[ AgeOnce_Appearance::OPTION_INLINE_MESSAGE ] ) ? sanitize_textarea_field( (string) $parsed[ AgeOnce_Appearance::OPTION_INLINE_MESSAGE ] ) : '',
			false
		);

		foreach ( array( 'entrance', 'inline' ) as $surface ) {
			$defaults = AgeOnce_Appearance::get_default_colors( $surface );
			foreach ( AgeOnce_Appearance::COLOR_KEYS as $color_key ) {
				$opt     = AgeOnce_Appearance::color_option_name( $surface, $color_key );
				$default = isset( $defaults[ $color_key ] ) ? $defaults[ $color_key ] : '';
				$raw     = isset( $parsed[ $opt ] ) ? $parsed[ $opt ] : $default;
				$hex     = AgeOnce_Appearance::sanitize_hex_color( $raw );
				// Keep empty when the surface default is empty (inline text/button = theme).
				if ( $hex === '' && $default !== '' ) {
					$hex = $default;
				}
				update_option( $opt, $hex, false );
			}
		}

		if ( ! $this->is_connection_tested( $client_id, $client_secret ) ) {
			delete_option( 'ageonce_connection_test_signature' );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Settings saved.', 'age-verification-with-ageonce' ),
			)
		);
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$enabled      = get_option( 'ageonce_enabled', 'yes' );
		$client_id    = get_option( 'ageonce_client_id', '' );
		$client_secret = get_option( 'ageonce_client_secret', '' );
		$saved_rules   = (array) get_option( 'ageonce_rules', array() );
		$registration_enabled = get_option( 'ageonce_registration_enabled', 'no' );
		$registration_age     = (string) absint( get_option( 'ageonce_registration_age', '18' ) );
		if ( ! in_array( $registration_age, array( '16', '18', '19', '20', '21' ), true ) ) {
			$registration_age = '18';
		}
		$missing_credentials = ( trim( (string) $client_id ) === '' || trim( (string) $client_secret ) === '' );
		$has_rules     = $this->has_configured_rules( $saved_rules );
		$connection_tested = $this->is_connection_tested( $client_id, $client_secret );
		$plugin_base = defined( 'AGEONCE_VERIFICATION_PLUGIN_FILE' ) ? AGEONCE_VERIFICATION_PLUGIN_FILE : dirname( __DIR__ ) . '/ageonce-verification.php';
		$onboarding_image_url = plugins_url( 'assets/images/plan.png', $plugin_base );
		$has_woocommerce = class_exists( 'WooCommerce' );

		$content_duration  = AgeOnce_API::get_pass_duration_key( AgeOnce_API::SURFACE_CONTENT );
		$checkout_duration = AgeOnce_API::get_pass_duration_key( AgeOnce_API::SURFACE_CHECKOUT );

		$entrance_enabled   = get_option( AgeOnce_Entrance_Gate::OPTION_ENABLED, 'no' );
		$entrance_age       = AgeOnce_Entrance_Gate::get_entrance_age();
		$entrance_pages     = AgeOnce_Entrance_Gate::get_allowed_pages();
		$entrance_links     = AgeOnce_Entrance_Gate::get_links();
		$entrance_bypass    = get_option( AgeOnce_Entrance_Gate::OPTION_BYPASS_LOGGED_IN, 'yes' );
		$entrance_bots      = get_option( AgeOnce_Entrance_Gate::OPTION_ALLOW_BOTS, 'no' );
		$entrance_heading   = (string) get_option( AgeOnce_Entrance_Gate::OPTION_HEADING, '' );
		$entrance_message   = (string) get_option( AgeOnce_Entrance_Gate::OPTION_MESSAGE, '' );
		$entrance_all_pages = get_pages( array( 'sort_column' => 'post_title', 'number' => 500 ) );
		if ( ! is_array( $entrance_all_pages ) ) {
			$entrance_all_pages = array();
		}
		$entrance_allowed_page_objects = array();
		foreach ( $entrance_all_pages as $entrance_page ) {
			if ( in_array( (int) $entrance_page->ID, $entrance_pages, true ) ) {
				$entrance_allowed_page_objects[] = $entrance_page;
			}
		}
		$entrance_links_rows = ! empty( $entrance_links ) ? $entrance_links : array( array( 'label' => '', 'url' => '' ) );
		$appearance_logo_id    = AgeOnce_Appearance::get_logo_id();
		$appearance_logo_width = AgeOnce_Appearance::get_logo_width();
		$appearance_logo_url   = $appearance_logo_id > 0 ? wp_get_attachment_image_url( $appearance_logo_id, 'medium' ) : '';
		$appearance_bg_id      = AgeOnce_Appearance::get_bg_image_id();
		$appearance_bg_url     = $appearance_bg_id > 0 ? wp_get_attachment_image_url( $appearance_bg_id, 'medium' ) : '';
		$appearance_custom_css = AgeOnce_Appearance::get_custom_css();
		$inline_heading        = AgeOnce_Appearance::get_inline_heading();
		$inline_message        = AgeOnce_Appearance::get_inline_message();
		$entrance_colors       = AgeOnce_Appearance::get_colors( 'entrance' );
		$inline_colors         = AgeOnce_Appearance::get_colors( 'inline' );
		if ( ! is_string( $appearance_logo_url ) ) {
			$appearance_logo_url = '';
		}
		if ( ! is_string( $appearance_bg_url ) ) {
			$appearance_bg_url = '';
		}

		$all_post_types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $all_post_types['attachment'] );
		$ordered_types   = array();
		$priority_slugs  = array( 'product', 'post', 'page' );
		foreach ( $priority_slugs as $slug ) {
			if ( isset( $all_post_types[ $slug ] ) ) {
				$ordered_types[ $slug ] = $all_post_types[ $slug ];
				unset( $all_post_types[ $slug ] );
			}
		}
		ksort( $all_post_types );
		$final_post_types = $ordered_types + $all_post_types;

		$age_groups = array( '16', '18', '19', '20', '21' );
		?>
		<div class="wrap">
			<div class="ageonce-dashboard">
				<div class="ageonce-header">
					<h1 class="ageonce-title"><?php esc_html_e( 'AgeOnce Settings', 'age-verification-with-ageonce' ); ?></h1>
					<a href="https://docs.ageonce.com/" target="_blank" rel="noopener noreferrer" class="ageonce-docs-link"><?php esc_html_e( 'Documentation', 'age-verification-with-ageonce' ); ?> ↗</a>
				</div>

				<form method="post" action="options.php">
					<?php settings_fields( 'ageonce_group' ); ?>

					<div class="ageonce-notice ageonce-notice--hero">
						<div class="ageonce-notice-content">
							<strong><?php esc_html_e( 'Set up AgeOnce verification', 'age-verification-with-ageonce' ); ?></strong>
							<p><?php esc_html_e( 'Start with the free plan, connect OAuth credentials, choose what to protect, then test checkout or restricted content.', 'age-verification-with-ageonce' ); ?></p>
							<div class="ageonce-notice-links">
								<a class="ageonce-notice-link ageonce-notice-link--primary" href="https://www.ageonce.com/pricing" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Start free', 'age-verification-with-ageonce' ); ?> ↗</a>
								<a class="ageonce-notice-link ageonce-notice-link--ghost" href="https://www.ageonce.com/dashboard" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open dashboard', 'age-verification-with-ageonce' ); ?> ↗</a>
								<a class="ageonce-notice-link ageonce-notice-link--ghost" href="https://docs.ageonce.com/wordpress" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WordPress guide', 'age-verification-with-ageonce' ); ?> ↗</a>
							</div>
							<ol class="ageonce-setup-list ageonce-hero-steps">
								<?php
								$this->render_setup_step(
									! $missing_credentials,
									__( 'Create account', 'age-verification-with-ageonce' ),
									__( 'Start free and get OAuth keys.', 'age-verification-with-ageonce' ),
									'',
									'',
									'account'
								);
								$this->render_setup_step(
									! $missing_credentials,
									__( 'Paste credentials', 'age-verification-with-ageonce' ),
									__( 'Add Client ID and Secret below.', 'age-verification-with-ageonce' ),
									'',
									'',
									'credentials'
								);
								$this->render_setup_step(
									$connection_tested,
									__( 'Add Redirect URL', 'age-verification-with-ageonce' ),
									__( 'Copy this callback into AgeOnce.', 'age-verification-with-ageonce' ),
									'',
									'',
									'redirect'
								);
								$this->render_setup_step(
									$has_rules,
									__( 'Protect content', 'age-verification-with-ageonce' ),
									__( 'Choose products, posts, or pages.', 'age-verification-with-ageonce' ),
									'',
									'',
									'rules'
								);
								?>
							</ol>
						</div>
						<img src="<?php echo esc_url( $onboarding_image_url ); ?>" alt="<?php esc_attr_e( 'AgeOnce', 'age-verification-with-ageonce' ); ?>" class="ageonce-notice-image">
					</div>

					<div class="ageonce-settings-layout">
						<nav class="ageonce-settings-nav" aria-label="<?php esc_attr_e( 'Settings sections', 'age-verification-with-ageonce' ); ?>">
							<button type="button" class="ageonce-settings-nav-item is-active" data-ageonce-panel="connection">
								<span class="dashicons dashicons-admin-network" aria-hidden="true"></span>
								<span><?php esc_html_e( 'Connection', 'age-verification-with-ageonce' ); ?></span>
							</button>
							<button type="button" class="ageonce-settings-nav-item" data-ageonce-panel="content-rules">
								<span class="dashicons dashicons-shield" aria-hidden="true"></span>
								<span><?php esc_html_e( 'Content rules', 'age-verification-with-ageonce' ); ?></span>
							</button>
							<button type="button" class="ageonce-settings-nav-item" data-ageonce-panel="entrance">
								<span class="dashicons dashicons-lock" aria-hidden="true"></span>
								<span><?php esc_html_e( 'Entrance gate', 'age-verification-with-ageonce' ); ?></span>
							</button>
							<button type="button" class="ageonce-settings-nav-item" data-ageonce-panel="appearance">
								<span class="dashicons dashicons-art" aria-hidden="true"></span>
								<span><?php esc_html_e( 'Appearance', 'age-verification-with-ageonce' ); ?></span>
							</button>
							<button type="button" class="ageonce-settings-nav-item" data-ageonce-panel="sessions">
								<span class="dashicons dashicons-clock" aria-hidden="true"></span>
								<span><?php esc_html_e( 'Duration & signup', 'age-verification-with-ageonce' ); ?></span>
							</button>
						</nav>

						<div class="ageonce-settings-panels">
					<section class="ageonce-panel is-active" data-ageonce-panel="connection" id="ageonce-panel-connection">
						<header class="ageonce-panel-head">
							<h2 class="ageonce-panel-title"><?php esc_html_e( 'Connection', 'age-verification-with-ageonce' ); ?></h2>
							<p class="ageonce-panel-desc"><?php esc_html_e( 'Enable the plugin, paste OAuth credentials, and test the connection.', 'age-verification-with-ageonce' ); ?></p>
						</header>
					<div class="ageonce-card">
						<div class="ageonce-card-header ageonce-card-header--static">
							<h2 class="ageonce-card-title"><?php esc_html_e( 'API Credentials', 'age-verification-with-ageonce' ); ?></h2>
						</div>
						<div class="ageonce-card-body open">
							<div class="ageonce-form-group ageonce-form-group--lg-bottom">
								<div class="ageonce-row-inline">
									<input type="hidden" name="ageonce_enabled" value="no">
									<label class="ageonce-switch">
										<input type="checkbox" name="ageonce_enabled" value="yes" <?php checked( $enabled, 'yes' ); ?>>
										<span class="ageonce-slider"></span>
									</label>
									<span class="ageonce-label ageonce-label--inline"><?php esc_html_e( 'Status', 'age-verification-with-ageonce' ); ?></span>
								</div>
								<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'Enable or disable age verification for this site.', 'age-verification-with-ageonce' ); ?></p>
							</div>
							<div class="ageonce-grid-2">
								<div class="ageonce-form-group">
									<div class="ageonce-label-row">
										<label class="ageonce-label"><?php esc_html_e( 'Client ID', 'age-verification-with-ageonce' ); ?></label>
										<a href="https://www.ageonce.com/dashboard/settings" target="_blank" rel="noopener noreferrer" class="ageonce-inline-link"><?php esc_html_e( 'Get from dashboard', 'age-verification-with-ageonce' ); ?> ↗</a>
									</div>
									<input type="text" name="ageonce_client_id" value="<?php echo esc_attr( $client_id ); ?>" class="ageonce-input">
								</div>
								<div class="ageonce-form-group">
									<div class="ageonce-label-row">
										<label class="ageonce-label"><?php esc_html_e( 'Client Secret', 'age-verification-with-ageonce' ); ?></label>
										<a href="https://www.ageonce.com/dashboard/settings" target="_blank" rel="noopener noreferrer" class="ageonce-inline-link"><?php esc_html_e( 'Get from dashboard', 'age-verification-with-ageonce' ); ?> ↗</a>
									</div>
									<input type="password" name="ageonce_client_secret" value="<?php echo esc_attr( $client_secret ); ?>" class="ageonce-input">
								</div>
							</div>
							<div class="ageonce-form-group ageonce-redirect-uri-wrap">
								<label class="ageonce-label"><?php esc_html_e( 'Redirect URL for AgeOnce Dashboard', 'age-verification-with-ageonce' ); ?></label>
								<p class="ageonce-desc ageonce-desc--spaced-bottom"><?php esc_html_e( 'Add this URL in your AgeOnce dashboard as the OAuth redirect URI. Copy and paste it there.', 'age-verification-with-ageonce' ); ?></p>
								<div class="ageonce-input-with-copy">
									<input type="text" id="ageonce-redirect-uri" class="ageonce-input" value="<?php echo esc_attr( AgeOnce_API::get_redirect_uri() ); ?>" readonly>
									<button type="button" class="ageonce-copy-icon" data-copy-target="ageonce-redirect-uri" title="<?php esc_attr_e( 'Copy', 'age-verification-with-ageonce' ); ?>" aria-label="<?php esc_attr_e( 'Copy', 'age-verification-with-ageonce' ); ?>">
										<span class="dashicons dashicons-admin-page"></span>
									</button>
								</div>
							</div>
							<div class="ageonce-test-connection">
								<button type="button" class="button ageonce-btn-secondary" id="ageonce-test-connection"><?php esc_html_e( 'Test connection', 'age-verification-with-ageonce' ); ?></button>
								<output class="ageonce-test-result" id="ageonce-test-result" aria-live="polite"></output>
							</div>
							<div class="ageonce-next-test">
								<strong><?php esc_html_e( 'Next: run your first real test', 'age-verification-with-ageonce' ); ?></strong>
								<p><?php esc_html_e( 'After connection is successful, run one live flow so the plugin is fully activated on your site.', 'age-verification-with-ageonce' ); ?></p>
								<div class="ageonce-next-test-grid">
									<div class="ageonce-next-test-item">
										<span class="dashicons dashicons-cart"></span>
										<div>
											<b><?php esc_html_e( 'WooCommerce checkout test', 'age-verification-with-ageonce' ); ?></b>
											<span><?php esc_html_e( 'Enable rules for Products/Categories, add a restricted product to cart, then verify at checkout.', 'age-verification-with-ageonce' ); ?></span>
										</div>
									</div>
									<div class="ageonce-next-test-item">
										<span class="dashicons dashicons-admin-page"></span>
										<div>
											<b><?php esc_html_e( 'Content gate test', 'age-verification-with-ageonce' ); ?></b>
											<span><?php esc_html_e( 'Enable Post/Page rules, open a restricted page in incognito, and confirm the age gate appears.', 'age-verification-with-ageonce' ); ?></span>
										</div>
									</div>
									<div class="ageonce-next-test-item">
										<span class="dashicons dashicons-admin-users"></span>
										<div>
											<b><?php esc_html_e( 'Store signup gate test', 'age-verification-with-ageonce' ); ?></b>
											<span><?php esc_html_e( 'Optional: enable WooCommerce customer signup below, open My Account as a guest, and confirm the create-account button stays locked until age verification.', 'age-verification-with-ageonce' ); ?></span>
										</div>
									</div>
								</div>
								<a href="https://docs.ageonce.com/wordpress/installation#verify-installation" target="_blank" rel="noopener noreferrer" class="ageonce-inline-link"><?php esc_html_e( 'Open full testing guide', 'age-verification-with-ageonce' ); ?> ↗</a>
							</div>
						</div>
					</div>
					</section>

					<section class="ageonce-panel" data-ageonce-panel="sessions" id="ageonce-panel-sessions">
						<header class="ageonce-panel-head">
							<h2 class="ageonce-panel-title"><?php esc_html_e( 'Duration & signup', 'age-verification-with-ageonce' ); ?></h2>
							<p class="ageonce-panel-desc"><?php esc_html_e( 'How long a verification lasts, and optional WooCommerce customer signup gating.', 'age-verification-with-ageonce' ); ?></p>
						</header>
					<?php if ( $has_woocommerce ) : ?>
					<div class="ageonce-card">
						<div class="ageonce-card-header ageonce-card-header--static">
							<h2 class="ageonce-card-title"><?php esc_html_e( 'WooCommerce customer signup', 'age-verification-with-ageonce' ); ?></h2>
						</div>
						<div class="ageonce-card-body open">
							<p class="ageonce-desc ageonce-desc--spaced-bottom"><?php esc_html_e( 'This controls store customer accounts on your WooCommerce My Account page — not your AgeOnce merchant account.', 'age-verification-with-ageonce' ); ?></p>
							<div class="ageonce-form-group ageonce-form-group--lg-bottom">
								<div class="ageonce-row-inline">
									<input type="hidden" name="ageonce_registration_enabled" value="no">
									<label class="ageonce-switch">
										<input type="checkbox" name="ageonce_registration_enabled" value="yes" <?php checked( $registration_enabled, 'yes' ); ?>>
										<span class="ageonce-slider"></span>
									</label>
									<span class="ageonce-label ageonce-label--inline"><?php esc_html_e( 'Require age verification before customers can sign up', 'age-verification-with-ageonce' ); ?></span>
								</div>
								<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'When enabled, guests must complete AgeOnce verification on the WooCommerce registration form before creating a store account. Off by default.', 'age-verification-with-ageonce' ); ?></p>
							</div>
							<div class="ageonce-form-group">
								<label class="ageonce-label" for="ageonce_registration_age"><?php esc_html_e( 'Minimum age to create a store account', 'age-verification-with-ageonce' ); ?></label>
								<select name="ageonce_registration_age" id="ageonce_registration_age" class="ageonce-input">
									<option value="16" <?php selected( $registration_age, '16' ); ?>><?php esc_html_e( '16+', 'age-verification-with-ageonce' ); ?></option>
									<option value="18" <?php selected( $registration_age, '18' ); ?>><?php esc_html_e( '18+', 'age-verification-with-ageonce' ); ?></option>
									<option value="19" <?php selected( $registration_age, '19' ); ?>><?php esc_html_e( '19+', 'age-verification-with-ageonce' ); ?></option>
									<option value="20" <?php selected( $registration_age, '20' ); ?>><?php esc_html_e( '20+', 'age-verification-with-ageonce' ); ?></option>
									<option value="21" <?php selected( $registration_age, '21' ); ?>><?php esc_html_e( '21+', 'age-verification-with-ageonce' ); ?></option>
								</select>
								<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'Applies only when customer signup verification is enabled above.', 'age-verification-with-ageonce' ); ?></p>
							</div>
						</div>
					</div>
					<?php endif; ?>

					<div class="ageonce-card">
						<div class="ageonce-card-header ageonce-card-header--static">
							<h2 class="ageonce-card-title"><?php esc_html_e( 'Verification duration', 'age-verification-with-ageonce' ); ?></h2>
						</div>
						<div class="ageonce-card-body open">
							<p class="ageonce-desc ageonce-desc--spaced-bottom"><?php esc_html_e( 'How long a visitor stays verified before they are asked again. The time counts from the moment of verification.', 'age-verification-with-ageonce' ); ?></p>
							<div class="ageonce-form-group">
								<label class="ageonce-label" for="<?php echo esc_attr( AgeOnce_API::OPTION_CONTENT_DURATION ); ?>"><?php esc_html_e( 'Restricted content', 'age-verification-with-ageonce' ); ?></label>
								<select name="<?php echo esc_attr( AgeOnce_API::OPTION_CONTENT_DURATION ); ?>" id="<?php echo esc_attr( AgeOnce_API::OPTION_CONTENT_DURATION ); ?>" class="ageonce-input">
									<?php foreach ( array_keys( AgeOnce_API::get_allowed_pass_durations( AgeOnce_API::SURFACE_CONTENT ) ) as $duration_key ) : ?>
										<option value="<?php echo esc_attr( $duration_key ); ?>" <?php selected( $content_duration, $duration_key ); ?>><?php echo esc_html( $this->get_pass_duration_label( $duration_key ) ); ?></option>
									<?php endforeach; ?>
								</select>
								<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'Applies to posts, pages, and other content you restrict.', 'age-verification-with-ageonce' ); ?></p>
							</div>
							<?php if ( $has_woocommerce ) : ?>
							<div class="ageonce-form-group">
								<label class="ageonce-label" for="<?php echo esc_attr( AgeOnce_API::OPTION_CHECKOUT_DURATION ); ?>"><?php esc_html_e( 'Checkout and store signup', 'age-verification-with-ageonce' ); ?></label>
								<select name="<?php echo esc_attr( AgeOnce_API::OPTION_CHECKOUT_DURATION ); ?>" id="<?php echo esc_attr( AgeOnce_API::OPTION_CHECKOUT_DURATION ); ?>" class="ageonce-input">
									<?php foreach ( array_keys( AgeOnce_API::get_allowed_pass_durations( AgeOnce_API::SURFACE_CHECKOUT ) ) as $duration_key ) : ?>
										<option value="<?php echo esc_attr( $duration_key ); ?>" <?php selected( $checkout_duration, $duration_key ); ?>><?php echo esc_html( $this->get_pass_duration_label( $duration_key ) ); ?></option>
									<?php endforeach; ?>
								</select>
								<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'Applies to restricted products at checkout and to WooCommerce customer signup.', 'age-verification-with-ageonce' ); ?></p>
							</div>
							<?php endif; ?>
							<p class="ageonce-desc"><?php esc_html_e( 'Visitors who are not logged in are always asked again after 24 hours at most. A longer pass only applies to logged-in accounts. Any pass ends when the visitor logs out. You can reset a customer\'s verification from their user profile.', 'age-verification-with-ageonce' ); ?></p>
							<p class="ageonce-desc"><?php esc_html_e( 'You are responsible for choosing a duration that meets the requirements that apply to your business. AgeOnce does not provide legal advice.', 'age-verification-with-ageonce' ); ?></p>
						</div>
					</div>
					</section>

					<section class="ageonce-panel" data-ageonce-panel="entrance" id="ageonce-panel-entrance">
						<header class="ageonce-panel-head">
							<h2 class="ageonce-panel-title"><?php esc_html_e( 'Entrance gate', 'age-verification-with-ageonce' ); ?></h2>
							<p class="ageonce-panel-desc"><?php esc_html_e( 'Require age verification before any visitor can browse the site.', 'age-verification-with-ageonce' ); ?></p>
						</header>
					<div class="ageonce-card">
						<div class="ageonce-card-header ageonce-card-header--static">
							<h2 class="ageonce-card-title"><?php esc_html_e( 'Site entrance gate', 'age-verification-with-ageonce' ); ?></h2>
						</div>
						<div class="ageonce-card-body open">
							<p class="ageonce-desc ageonce-desc--spaced-bottom"><?php esc_html_e( 'Require age verification before any visitor can browse the site. Unverified visitors see a plain entrance screen instead of your pages, menus, or previews. Use this for adult or other strictly age-restricted sites.', 'age-verification-with-ageonce' ); ?></p>

							<div class="ageonce-form-group ageonce-form-group--lg-bottom">
								<div class="ageonce-row-inline">
									<input type="hidden" name="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_ENABLED ); ?>" value="no">
									<label class="ageonce-switch">
										<input type="checkbox" name="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_ENABLED ); ?>" value="yes" <?php checked( $entrance_enabled, 'yes' ); ?>>
										<span class="ageonce-slider"></span>
									</label>
									<span class="ageonce-label ageonce-label--inline"><?php esc_html_e( 'Gate the whole site at the entrance', 'age-verification-with-ageonce' ); ?></span>
								</div>
								<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'Off by default. Requires your API credentials above. If credentials are missing, the gate stays off so the site is never locked out.', 'age-verification-with-ageonce' ); ?></p>
							</div>

							<div class="ageonce-form-group">
								<label class="ageonce-label" for="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_AGE ); ?>"><?php esc_html_e( 'Minimum age to enter', 'age-verification-with-ageonce' ); ?></label>
								<select name="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_AGE ); ?>" id="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_AGE ); ?>" class="ageonce-input">
									<option value="16" <?php selected( (string) $entrance_age, '16' ); ?>><?php esc_html_e( '16+', 'age-verification-with-ageonce' ); ?></option>
									<option value="18" <?php selected( (string) $entrance_age, '18' ); ?>><?php esc_html_e( '18+', 'age-verification-with-ageonce' ); ?></option>
									<option value="19" <?php selected( (string) $entrance_age, '19' ); ?>><?php esc_html_e( '19+', 'age-verification-with-ageonce' ); ?></option>
									<option value="20" <?php selected( (string) $entrance_age, '20' ); ?>><?php esc_html_e( '20+', 'age-verification-with-ageonce' ); ?></option>
									<option value="21" <?php selected( (string) $entrance_age, '21' ); ?>><?php esc_html_e( '21+', 'age-verification-with-ageonce' ); ?></option>
								</select>
								<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'For adult content the legal access age is usually 18+.', 'age-verification-with-ageonce' ); ?></p>
							</div>

							<div class="ageonce-form-group">
								<label class="ageonce-label" for="ageonce-entrance-allowed-pages"><?php esc_html_e( 'Pages visitors can open without verifying', 'age-verification-with-ageonce' ); ?></label>
								<select id="ageonce-entrance-allowed-pages" name="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_ALLOWED_PAGES ); ?>[]" multiple class="wc-enhanced-select ageonce-select" aria-label="<?php esc_attr_e( 'Allowed pages', 'age-verification-with-ageonce' ); ?>">
									<?php foreach ( $entrance_all_pages as $entrance_page ) : ?>
										<option
											value="<?php echo esc_attr( $entrance_page->ID ); ?>"
											data-url="<?php echo esc_url( get_permalink( $entrance_page->ID ) ); ?>"
											<?php echo in_array( (int) $entrance_page->ID, $entrance_pages, true ) ? 'selected' : ''; ?>
										><?php echo esc_html( $entrance_page->post_title ); ?></option>
									<?php endforeach; ?>
								</select>
								<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'Choose your legal and contact pages (Terms, Privacy, 2257, Contact) and any plain landing page that must stay public. Everything else is gated.', 'age-verification-with-ageonce' ); ?></p>
							</div>

							<div class="ageonce-form-group">
								<label class="ageonce-label"><?php esc_html_e( 'Links shown on the entrance screen', 'age-verification-with-ageonce' ); ?></label>
								<p class="ageonce-desc ageonce-desc--spaced-bottom"><?php esc_html_e( 'Add a label, then pick an allowed page or type a custom URL in the same field.', 'age-verification-with-ageonce' ); ?></p>
								<div id="ageonce-entrance-links">
									<?php
									foreach ( $entrance_links_rows as $row_index => $row ) {
										$this->render_entrance_link_row(
											(int) $row_index,
											is_array( $row ) ? $row : array(),
											$entrance_allowed_page_objects,
											AgeOnce_Entrance_Gate::OPTION_LINKS
										);
									}
									?>
								</div>
								<button type="button" class="button ageonce-btn-secondary" id="ageonce-entrance-add-link" data-next-index="<?php echo (int) count( $entrance_links_rows ); ?>" data-field="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_LINKS ); ?>"><?php esc_html_e( 'Add link', 'age-verification-with-ageonce' ); ?></button>
								<template id="ageonce-entrance-link-row-template">
									<?php
									$this->render_entrance_link_row(
										0,
										array( 'label' => '', 'url' => '' ),
										$entrance_allowed_page_objects,
										'__FIELD__'
									);
									?>
								</template>
							</div>

							<div class="ageonce-form-group ageonce-form-group--lg-bottom">
								<div class="ageonce-row-inline">
									<input type="hidden" name="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_BYPASS_LOGGED_IN ); ?>" value="no">
									<label class="ageonce-switch">
										<input type="checkbox" name="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_BYPASS_LOGGED_IN ); ?>" value="yes" <?php checked( $entrance_bypass, 'yes' ); ?>>
										<span class="ageonce-slider"></span>
									</label>
									<span class="ageonce-label ageonce-label--inline"><?php esc_html_e( 'Let logged-in editors preview the site without the gate', 'age-verification-with-ageonce' ); ?></span>
								</div>
								<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'Applies to users who can edit content. Regular visitors and customers are always gated until verified.', 'age-verification-with-ageonce' ); ?></p>
							</div>

							<div class="ageonce-form-group ageonce-form-group--lg-bottom">
								<div class="ageonce-row-inline">
									<input type="hidden" name="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_ALLOW_BOTS ); ?>" value="no">
									<label class="ageonce-switch">
										<input type="checkbox" name="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_ALLOW_BOTS ); ?>" value="yes" <?php checked( $entrance_bots, 'yes' ); ?>>
										<span class="ageonce-slider"></span>
									</label>
									<span class="ageonce-label ageonce-label--inline"><?php esc_html_e( 'Allow search engine bots through the gate (SEO)', 'age-verification-with-ageonce' ); ?></span>
								</div>
								<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'Off by default. Leave off if no page content should be visible to anyone before verification.', 'age-verification-with-ageonce' ); ?></p>
							</div>

							<div class="ageonce-grid-2">
								<div class="ageonce-form-group">
									<label class="ageonce-label" for="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_HEADING ); ?>"><?php esc_html_e( 'Entrance screen heading (optional)', 'age-verification-with-ageonce' ); ?></label>
									<input type="text" id="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_HEADING ); ?>" name="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_HEADING ); ?>" value="<?php echo esc_attr( $entrance_heading ); ?>" class="ageonce-input" placeholder="<?php esc_attr_e( 'Age verification required', 'age-verification-with-ageonce' ); ?>">
								</div>
								<div class="ageonce-form-group">
									<label class="ageonce-label" for="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_MESSAGE ); ?>"><?php esc_html_e( 'Entrance screen message (optional)', 'age-verification-with-ageonce' ); ?></label>
									<textarea id="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_MESSAGE ); ?>" name="<?php echo esc_attr( AgeOnce_Entrance_Gate::OPTION_MESSAGE ); ?>" class="ageonce-input" rows="2" placeholder="<?php esc_attr_e( 'This website is restricted to adults. You must verify that you are %d or older…', 'age-verification-with-ageonce' ); ?>"><?php echo esc_textarea( $entrance_message ); ?></textarea>
									<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'Leave empty to use the translated default. You can include %d for the required age.', 'age-verification-with-ageonce' ); ?></p>
								</div>
							</div>

							<p class="ageonce-desc"><?php esc_html_e( 'Note: the entrance gate hides your pages and the content inside them. Make sure your allowed pages do not themselves show explicit previews. If your host serves a full-page cache in front of WordPress, test on staging and exclude cached pages for unverified visitors.', 'age-verification-with-ageonce' ); ?></p>
						</div>
					</div>
					</section>

					<section class="ageonce-panel" data-ageonce-panel="appearance" id="ageonce-panel-appearance">
						<header class="ageonce-panel-head">
							<h2 class="ageonce-panel-title"><?php esc_html_e( 'Appearance', 'age-verification-with-ageonce' ); ?></h2>
							<p class="ageonce-panel-desc"><?php esc_html_e( 'Logo, colours, background image, and optional custom CSS for the gates.', 'age-verification-with-ageonce' ); ?></p>
						</header>
					<div class="ageonce-card">
						<div class="ageonce-card-header ageonce-card-header--static">
							<h2 class="ageonce-card-title"><?php esc_html_e( 'Gate appearance', 'age-verification-with-ageonce' ); ?></h2>
						</div>
						<div class="ageonce-card-body open">
							<p class="ageonce-desc ageonce-desc--spaced-bottom"><?php esc_html_e( 'Logo and colours for the full-page entrance gate. Inline banners are configured in the card below. For full layout control, copy a template into your theme under ageonce/.', 'age-verification-with-ageonce' ); ?></p>

							<div class="ageonce-grid-2">
								<div class="ageonce-form-group">
									<label class="ageonce-label"><?php esc_html_e( 'Logo', 'age-verification-with-ageonce' ); ?></label>
									<input type="hidden" id="ageonce_appearance_logo_id" name="<?php echo esc_attr( AgeOnce_Appearance::OPTION_LOGO_ID ); ?>" value="<?php echo esc_attr( (string) $appearance_logo_id ); ?>">
									<div class="ageonce-logo-preview-wrap">
										<img id="ageonce-appearance-logo-preview" src="<?php echo esc_url( $appearance_logo_url ); ?>" alt="" class="ageonce-logo-preview<?php echo $appearance_logo_url === '' ? ' ageonce-logo-preview--empty' : ''; ?>">
									</div>
									<p>
										<button type="button" class="button" id="ageonce-appearance-logo-upload"><?php esc_html_e( 'Select logo', 'age-verification-with-ageonce' ); ?></button>
										<button type="button" class="button" id="ageonce-appearance-logo-remove"><?php esc_html_e( 'Remove', 'age-verification-with-ageonce' ); ?></button>
									</p>
									<p class="ageonce-desc"><?php esc_html_e( 'On the full-page entrance gate the logo sits top-left, like an auth header. If empty, the theme custom logo is used when available.', 'age-verification-with-ageonce' ); ?></p>
								</div>

								<div class="ageonce-form-group">
									<label class="ageonce-label" for="<?php echo esc_attr( AgeOnce_Appearance::OPTION_LOGO_WIDTH ); ?>"><?php esc_html_e( 'Logo width (px)', 'age-verification-with-ageonce' ); ?></label>
									<input type="number" min="0" step="1" class="ageonce-input" id="<?php echo esc_attr( AgeOnce_Appearance::OPTION_LOGO_WIDTH ); ?>" name="<?php echo esc_attr( AgeOnce_Appearance::OPTION_LOGO_WIDTH ); ?>" value="<?php echo esc_attr( (string) $appearance_logo_width ); ?>">
									<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'Leave 0 for the natural image width.', 'age-verification-with-ageonce' ); ?></p>
								</div>
							</div>

							<h3 class="ageonce-subtitle"><?php esc_html_e( 'Full-page entrance', 'age-verification-with-ageonce' ); ?></h3>
							<p class="ageonce-desc ageonce-desc--spaced-bottom"><?php esc_html_e( 'Page backdrop for the site entrance gate. Colour and optional image work together: the colour tints the gradient or overlays the photo.', 'age-verification-with-ageonce' ); ?></p>

							<div class="ageonce-grid-2 ageonce-entrance-backdrop">
								<?php $this->render_appearance_color_fields( 'entrance', $entrance_colors, array( 'bg' ) ); ?>

								<div class="ageonce-form-group">
									<label class="ageonce-label"><?php esc_html_e( 'Background image (optional)', 'age-verification-with-ageonce' ); ?></label>
									<input type="hidden" id="ageonce_entrance_bg_image_id" name="<?php echo esc_attr( AgeOnce_Appearance::OPTION_BG_IMAGE_ID ); ?>" value="<?php echo esc_attr( (string) $appearance_bg_id ); ?>">
									<div class="ageonce-logo-preview-wrap">
										<img id="ageonce-appearance-bg-preview" src="<?php echo esc_url( $appearance_bg_url ); ?>" alt="" class="ageonce-logo-preview ageonce-bg-preview<?php echo $appearance_bg_url === '' ? ' ageonce-logo-preview--empty' : ''; ?>">
									</div>
									<p>
										<button type="button" class="button" id="ageonce-appearance-bg-upload"><?php esc_html_e( 'Select background', 'age-verification-with-ageonce' ); ?></button>
										<button type="button" class="button" id="ageonce-appearance-bg-remove"><?php esc_html_e( 'Remove', 'age-verification-with-ageonce' ); ?></button>
									</p>
									<p class="ageonce-desc"><?php esc_html_e( 'Full-bleed behind the gate. Leave empty for the colour gradient only.', 'age-verification-with-ageonce' ); ?></p>
								</div>
							</div>

							<h3 class="ageonce-subtitle"><?php esc_html_e( 'Entrance card & accents', 'age-verification-with-ageonce' ); ?></h3>
							<p class="ageonce-desc ageonce-desc--spaced-bottom"><?php esc_html_e( 'Colours for the centred panel, text, button, and 18+ badge.', 'age-verification-with-ageonce' ); ?></p>
							<?php
							$this->render_appearance_color_fields(
								'entrance',
								$entrance_colors,
								array( 'card', 'text', 'muted', 'button', 'button_text', 'accent' )
							);
							?>

							<div class="ageonce-notice ageonce-notice--soft">
								<strong><?php esc_html_e( 'Theme template overrides', 'age-verification-with-ageonce' ); ?></strong>
								<p><?php esc_html_e( 'For full layout control, copy any file from the plugin templates/ folder into your theme as ageonce/{name}.php. Available templates: entrance-gate.php, content-gate.php, checkout-gate.php, checkout-verified.php, secured-with.php.', 'age-verification-with-ageonce' ); ?></p>
							</div>

							<p class="ageonce-appearance-reset-row">
								<button type="button" class="button ageonce-appearance-reset" data-scope="entrance" id="ageonce-appearance-reset">
									<?php esc_html_e( 'Reset entrance to defaults', 'age-verification-with-ageonce' ); ?>
								</button>
							</p>
						</div>
					</div>

					<div class="ageonce-card">
						<div class="ageonce-card-header ageonce-card-header--static">
							<h2 class="ageonce-card-title"><?php esc_html_e( 'Inline banner colours', 'age-verification-with-ageonce' ); ?></h2>
						</div>
						<div class="ageonce-card-body open">
							<p class="ageonce-desc ageonce-desc--spaced-bottom"><?php esc_html_e( 'Used by the content gate and the WooCommerce checkout banner. Leave Text, Muted text, Button, and Button text empty to inherit colours from your theme. Banner border is fixed and does not use Muted text.', 'age-verification-with-ageonce' ); ?></p>
							<?php $this->render_appearance_color_fields( 'inline', $inline_colors ); ?>

							<div class="ageonce-grid-2">
								<div class="ageonce-form-group">
									<label class="ageonce-label" for="<?php echo esc_attr( AgeOnce_Appearance::OPTION_INLINE_HEADING ); ?>"><?php esc_html_e( 'Inline heading (optional)', 'age-verification-with-ageonce' ); ?></label>
									<input type="text" class="ageonce-input" id="<?php echo esc_attr( AgeOnce_Appearance::OPTION_INLINE_HEADING ); ?>" name="<?php echo esc_attr( AgeOnce_Appearance::OPTION_INLINE_HEADING ); ?>" value="<?php echo esc_attr( $inline_heading ); ?>" placeholder="<?php esc_attr_e( 'Restricted Content', 'age-verification-with-ageonce' ); ?>">
								</div>
								<div class="ageonce-form-group">
									<label class="ageonce-label" for="<?php echo esc_attr( AgeOnce_Appearance::OPTION_INLINE_MESSAGE ); ?>"><?php esc_html_e( 'Inline message (optional)', 'age-verification-with-ageonce' ); ?></label>
									<textarea class="ageonce-input" id="<?php echo esc_attr( AgeOnce_Appearance::OPTION_INLINE_MESSAGE ); ?>" name="<?php echo esc_attr( AgeOnce_Appearance::OPTION_INLINE_MESSAGE ); ?>" rows="2" placeholder="<?php esc_attr_e( 'You must be %d years or older…', 'age-verification-with-ageonce' ); ?>"><?php echo esc_textarea( $inline_message ); ?></textarea>
									<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'Leave empty to use the translated default. You can include %d for the required age.', 'age-verification-with-ageonce' ); ?></p>
								</div>
							</div>

							<p class="ageonce-appearance-reset-row">
								<button type="button" class="button ageonce-appearance-reset" data-scope="inline" id="ageonce-inline-appearance-reset">
									<?php esc_html_e( 'Reset inline to defaults', 'age-verification-with-ageonce' ); ?>
								</button>
							</p>
						</div>
					</div>

					<div class="ageonce-card">
						<div class="ageonce-card-header ageonce-card-header--static">
							<h2 class="ageonce-card-title"><?php esc_html_e( 'Custom CSS', 'age-verification-with-ageonce' ); ?></h2>
						</div>
						<div class="ageonce-card-body open">
							<p class="ageonce-desc ageonce-desc--spaced-bottom"><?php esc_html_e( 'Optional CSS applied to all AgeOnce gates. Use class selectors such as .ageonce-gate__btn.', 'age-verification-with-ageonce' ); ?></p>
							<div class="ageonce-form-group">
								<label class="ageonce-label" for="<?php echo esc_attr( AgeOnce_Appearance::OPTION_CUSTOM_CSS ); ?>"><?php esc_html_e( 'Custom CSS (optional)', 'age-verification-with-ageonce' ); ?></label>
								<textarea class="ageonce-input ageonce-input--code" id="<?php echo esc_attr( AgeOnce_Appearance::OPTION_CUSTOM_CSS ); ?>" name="<?php echo esc_attr( AgeOnce_Appearance::OPTION_CUSTOM_CSS ); ?>" rows="6" placeholder=".ageonce-gate__btn { letter-spacing: 0.02em; }"><?php echo esc_textarea( $appearance_custom_css ); ?></textarea>
							</div>
						</div>
					</div>
					</section>

					<section class="ageonce-panel" data-ageonce-panel="content-rules" id="ageonce-panel-content-rules">
						<header class="ageonce-panel-head">
							<h2 class="ageonce-panel-title"><?php esc_html_e( 'Content rules', 'age-verification-with-ageonce' ); ?></h2>
							<p class="ageonce-panel-desc"><?php esc_html_e( 'Choose which products, posts, and pages require age verification.', 'age-verification-with-ageonce' ); ?></p>
						</header>
					<div class="ageonce-rules-guide">
						<div>
							<strong><?php esc_html_e( 'Choose what should require age verification', 'age-verification-with-ageonce' ); ?></strong>
							<p><?php esc_html_e( 'Start with categories or tags for the simplest setup. Product rules apply at checkout; posts and pages use the content gate. Use advanced taxonomies only when you need tighter control.', 'age-verification-with-ageonce' ); ?></p>
						</div>
						<ol>
							<li><?php esc_html_e( 'Turn on a content type', 'age-verification-with-ageonce' ); ?></li>
							<li><?php esc_html_e( 'Pick active age groups', 'age-verification-with-ageonce' ); ?></li>
							<li><?php esc_html_e( 'Select categories, tags, posts, or products to protect', 'age-verification-with-ageonce' ); ?></li>
						</ol>
					</div>

					<?php foreach ( $final_post_types as $pt_slug => $pt_obj ) :
						$taxonomies    = get_object_taxonomies( $pt_slug, 'objects' );
						$is_enabled    = isset( $saved_rules[ $pt_slug ]['enabled'] ) && $saved_rules[ $pt_slug ]['enabled'] === 'yes';
						$enabled_ages  = isset( $saved_rules[ $pt_slug ]['enabled_ages'] ) ? (array) $saved_rules[ $pt_slug ]['enabled_ages'] : array( '18' );
						?>

						<div class="ageonce-card" id="card-<?php echo esc_attr( $pt_slug ); ?>">
							<div class="ageonce-card-header" onclick="document.getElementById('toggle-<?php echo esc_attr( $pt_slug ); ?>').click()" title="<?php esc_attr_e( 'Click to open or close rules for this content type.', 'age-verification-with-ageonce' ); ?>">
								<div>
									<h2 class="ageonce-card-title ageonce-card-title--sm">
										<?php echo esc_html( $pt_obj->labels->name ); ?>
									</h2>
									<span class="ageonce-desc">
										<?php
										printf(
											/* translators: %s: post type slug. */
											esc_html__( 'Rules for %s', 'age-verification-with-ageonce' ),
											esc_html( $pt_slug )
										);
										?>
									</span>
								</div>
								<label class="ageonce-switch" onclick="event.stopPropagation()">
									<input type="checkbox" id="toggle-<?php echo esc_attr( $pt_slug ); ?>"
										   name="ageonce_rules[<?php echo esc_attr( $pt_slug ); ?>][enabled]" value="yes"
										   <?php checked( $is_enabled ); ?>
										   onchange="toggleAccordion('<?php echo esc_js( $pt_slug ); ?>')"
										   title="<?php esc_attr_e( 'Enable age verification rules for this content type.', 'age-verification-with-ageonce' ); ?>">
									<span class="ageonce-slider"></span>
								</label>
							</div>

							<div class="ageonce-card-body <?php echo $is_enabled ? 'open' : ''; ?>" id="body-<?php echo esc_attr( $pt_slug ); ?>">

								<?php if ( $pt_slug === 'product' ) : ?>
								<div class="ageonce-form-group ageonce-form-group--mb">
									<p class="ageonce-desc"><?php esc_html_e( 'Product rules choose which items require Verify Age at checkout. Product pages stay visible unless you turn on the option below.', 'age-verification-with-ageonce' ); ?></p>
									<input type="hidden" name="ageonce_rules[<?php echo esc_attr( $pt_slug ); ?>][gate_product_pages]" value="no">
									<label class="ageonce-toggle-label" title="<?php esc_attr_e( 'Replace the product description with the age gate until the visitor is verified.', 'age-verification-with-ageonce' ); ?>">
										<input type="checkbox" name="ageonce_rules[<?php echo esc_attr( $pt_slug ); ?>][gate_product_pages]" value="yes"
											class="ageonce-checkbox-inline"
											<?php checked( isset( $saved_rules[ $pt_slug ]['gate_product_pages'] ) ? $saved_rules[ $pt_slug ]['gate_product_pages'] : '', 'yes' ); ?>>
										<?php esc_html_e( 'Also hide product descriptions until verified', 'age-verification-with-ageonce' ); ?>
									</label>
									<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'Off by default. Use this only when the product page itself should be blocked, not just checkout.', 'age-verification-with-ageonce' ); ?></p>
								</div>
								<?php endif; ?>

								<div class="ageonce-form-group ageonce-form-group--mb">
									<label class="ageonce-toggle-label" title="<?php esc_attr_e( 'Adds a per-item metabox so editors can manually lock individual posts, pages, or products.', 'age-verification-with-ageonce' ); ?>">
										<input type="checkbox" name="ageonce_rules[<?php echo esc_attr( $pt_slug ); ?>][manual_lock_enabled]" value="yes"
											class="ageonce-checkbox-inline"
											<?php checked( isset( $saved_rules[ $pt_slug ]['manual_lock_enabled'] ) ? $saved_rules[ $pt_slug ]['manual_lock_enabled'] : '', 'yes' ); ?>>
										<?php esc_html_e( 'Allow Manual Locking via Metabox', 'age-verification-with-ageonce' ); ?>
									</label>
									<p class="ageonce-desc ageonce-desc--tight-top"><?php esc_html_e( 'Optional: lets editors lock individual items without selecting a category or tag.', 'age-verification-with-ageonce' ); ?></p>
								</div>

								<div class="ageonce-age-selector">
									<span class="ageonce-age-selector-label"><?php esc_html_e( 'Active Age Groups:', 'age-verification-with-ageonce' ); ?></span>
									<?php foreach ( $age_groups as $age ) : ?>
										<label class="ageonce-age-option" title="<?php echo esc_attr( sprintf(
											/* translators: %s: age group, e.g. 18. */
											__( 'Show a %s+ rules tab for this content type.', 'age-verification-with-ageonce' ),
											$age
										) ); ?>">
											<input type="checkbox" name="ageonce_rules[<?php echo esc_attr( $pt_slug ); ?>][enabled_ages][]" value="<?php echo esc_attr( $age ); ?>"
												<?php checked( in_array( $age, $enabled_ages ) ); ?>
												onchange="toggleTabs('<?php echo esc_js( $pt_slug ); ?>')">
											<?php echo esc_html( $age ); ?>+
										</label>
									<?php endforeach; ?>
								</div>

								<?php if ( ! empty( $taxonomies ) ) : ?>

									<div class="ageonce-tabs-nav" id="tabs-nav-<?php echo esc_attr( $pt_slug ); ?>">
										<?php
										$first_active = true;
										foreach ( $age_groups as $age ) :
											$is_age_enabled = in_array( $age, $enabled_ages );
											$active_class   = ( $is_age_enabled && $first_active ) ? 'active' : '';
											if ( $is_age_enabled ) {
												$first_active = false;
											}
											$tab_link_classes = array( 'ageonce-tab-link' );
											if ( $active_class ) {
												$tab_link_classes[] = $active_class;
											}
											if ( ! $is_age_enabled ) {
												$tab_link_classes[] = 'ageonce-tab-link-hidden';
											}
											?>
											<div class="<?php echo esc_attr( implode( ' ', $tab_link_classes ) ); ?>"
												 id="tab-link-<?php echo esc_attr( $pt_slug . '-' . $age ); ?>"
												 onclick="switchTab('<?php echo esc_js( $pt_slug ); ?>', '<?php echo esc_js( $age ); ?>')">
												<?php
												/* translators: %s: age group, e.g. 18 */
												printf( esc_html__( '%s+ Rules', 'age-verification-with-ageonce' ), esc_html( $age ) );
											?>
											</div>
										<?php endforeach; ?>
									</div>

									<?php
									$first_active = true;
									foreach ( $age_groups as $age ) :
										$is_age_enabled = in_array( $age, $enabled_ages );
										$active_class   = ( $is_age_enabled && $first_active ) ? 'active' : '';
										if ( $is_age_enabled ) {
											$first_active = false;
										}
										?>
										<div class="ageonce-tab-content <?php echo esc_attr( $active_class ); ?>" id="tab-content-<?php echo esc_attr( $pt_slug . '-' . $age ); ?>">
											<p class="ageonce-desc ageonce-desc--tab-intro">
												<?php
												/* translators: %s: age number, e.g. 18 */
												printf( esc_html__( 'Select items requiring users to be %s or older.', 'age-verification-with-ageonce' ), '<strong>' . esc_html( $age ) . '</strong>' );
												?>
											</p>

											<?php
											$taxonomy_fields     = array();
											$primary_taxonomies  = array();
											$advanced_taxonomies = array();
											foreach ( $taxonomies as $tax_slug => $tax_obj ) :
												$terms_list = $this->get_formatted_terms( $tax_slug );
												if ( empty( $terms_list ) ) {
													continue;
												}

												$selected_terms = isset( $saved_rules[ $pt_slug ]['ages'][ $age ]['taxonomies'][ $tax_slug ] )
													? $saved_rules[ $pt_slug ]['ages'][ $age ]['taxonomies'][ $tax_slug ]
													: array();
												$field = array(
													'slug'     => $tax_slug,
													'object'   => $tax_obj,
													'terms'    => $terms_list,
													'selected' => (array) $selected_terms,
												);
												$taxonomy_fields[] = $field;
											endforeach;

											foreach ( $taxonomy_fields as $field ) {
												if ( $this->is_primary_taxonomy( $pt_slug, $field['slug'] ) ) {
													$primary_taxonomies[] = $field;
												} else {
													$advanced_taxonomies[] = $field;
												}
											}

											if ( empty( $primary_taxonomies ) && ! empty( $advanced_taxonomies ) ) {
												$primary_taxonomies = array_splice( $advanced_taxonomies, 0, 1 );
											}
											?>

											<?php if ( ! empty( $primary_taxonomies ) ) : ?>
												<div class="ageonce-rule-section">
													<div class="ageonce-rule-section-heading">
														<strong><?php esc_html_e( 'Recommended rules', 'age-verification-with-ageonce' ); ?></strong>
														<span><?php esc_html_e( 'Best for most stores and sites.', 'age-verification-with-ageonce' ); ?></span>
													</div>
													<div class="ageonce-grid-2">
														<?php
														foreach ( $primary_taxonomies as $field ) {
															$this->render_taxonomy_rule_field( $pt_slug, $age, $field['slug'], $field['object'], $field['terms'], $field['selected'] );
														}
														?>
													</div>
												</div>
											<?php endif; ?>

											<?php if ( ! empty( $advanced_taxonomies ) ) : ?>
												<details class="ageonce-advanced-rules">
													<summary><?php esc_html_e( 'Advanced taxonomies', 'age-verification-with-ageonce' ); ?></summary>
													<p class="ageonce-desc"><?php esc_html_e( 'Use these only if you want to trigger age verification from product attributes, visibility, or custom taxonomies.', 'age-verification-with-ageonce' ); ?></p>
													<div class="ageonce-grid-2">
														<?php
														foreach ( $advanced_taxonomies as $field ) {
															$this->render_taxonomy_rule_field( $pt_slug, $age, $field['slug'], $field['object'], $field['terms'], $field['selected'] );
														}
														?>
													</div>
												</details>
											<?php endif; ?>
										</div>
									<?php endforeach; ?>

								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
					</section>

						<div class="ageonce-actions">
							<button type="submit" class="ageonce-btn-primary button button-primary"><?php esc_html_e( 'Save Changes', 'age-verification-with-ageonce' ); ?></button>
						</div>
						</div><!-- .ageonce-settings-panels -->
					</div><!-- .ageonce-settings-layout -->
				</form>
			</div>
		</div>
		<div class="ageonce-toast ageonce-toast--hidden" id="ageonce-live-status" aria-live="polite">
			<span class="dashicons" aria-hidden="true"></span>
			<div>
				<strong></strong>
				<p></p>
			</div>
		</div>
		<?php
	}
}
