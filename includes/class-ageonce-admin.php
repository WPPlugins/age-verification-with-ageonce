<?php
defined( 'ABSPATH' ) || exit;

class AgeOnce_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'current_screen', array( $this, 'clean_admin_notices' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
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

		wp_enqueue_script(
			'ageonce-admin-settings',
			plugins_url( 'assets/js/admin-settings.js', $base ),
			$deps,
			$version,
			true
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

		$allowed_ages = array( '16', '18', '21' );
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

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$enabled      = get_option( 'ageonce_enabled', 'yes' );
		$client_id    = get_option( 'ageonce_client_id', '' );
		$client_secret = get_option( 'ageonce_client_secret', '' );
		$saved_rules   = (array) get_option( 'ageonce_rules', array() );
		$missing_credentials = ( trim( (string) $client_id ) === '' || trim( (string) $client_secret ) === '' );
		$plugin_base = defined( 'AGEONCE_VERIFICATION_PLUGIN_FILE' ) ? AGEONCE_VERIFICATION_PLUGIN_FILE : dirname( __DIR__ ) . '/ageonce-verification.php';
		$onboarding_image_url = plugins_url( 'assets/images/plan.png', $plugin_base );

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

		$age_groups = array( '16', '18', '21' );
		?>
		<div class="wrap">
			<div class="ageonce-dashboard">
				<div class="ageonce-header">
					<h1 class="ageonce-title"><?php esc_html_e( 'AgeOnce Settings', 'age-verification-with-ageonce' ); ?></h1>
					<a href="https://docs.ageonce.com/" target="_blank" rel="noopener noreferrer" class="ageonce-docs-link"><?php esc_html_e( 'Documentation', 'age-verification-with-ageonce' ); ?> ↗</a>
				</div>

				<form method="post" action="options.php">
					<?php settings_fields( 'ageonce_group' ); ?>

					<?php if ( $missing_credentials ) : ?>
						<div class="ageonce-notice ageonce-notice--hero">
							<div class="ageonce-notice-content">
								<strong><?php esc_html_e( 'New to AgeOnce?', 'age-verification-with-ageonce' ); ?></strong>
								<p><?php esc_html_e( 'Choose a plan to get started, then generate your OAuth credentials in the AgeOnce dashboard.', 'age-verification-with-ageonce' ); ?></p>
								<div class="ageonce-notice-links">
									<a class="ageonce-notice-link ageonce-notice-link--primary" href="https://www.ageonce.com/pricing" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Choose plan', 'age-verification-with-ageonce' ); ?> ↗</a>
									<a class="ageonce-notice-link ageonce-notice-link--ghost" href="https://www.ageonce.com/dashboard" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open dashboard', 'age-verification-with-ageonce' ); ?> ↗</a>
								</div>
							</div>
							<img src="<?php echo esc_url( $onboarding_image_url ); ?>" alt="<?php esc_attr_e( 'AgeOnce', 'age-verification-with-ageonce' ); ?>" class="ageonce-notice-image">
						</div>
					<?php endif; ?>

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
										<a href="https://app.ageonce.com/dashboard" target="_blank" rel="noopener noreferrer" class="ageonce-inline-link"><?php esc_html_e( 'Get from dashboard', 'age-verification-with-ageonce' ); ?> ↗</a>
									</div>
									<input type="text" name="ageonce_client_id" value="<?php echo esc_attr( $client_id ); ?>" class="ageonce-input">
								</div>
								<div class="ageonce-form-group">
									<div class="ageonce-label-row">
										<label class="ageonce-label"><?php esc_html_e( 'Client Secret', 'age-verification-with-ageonce' ); ?></label>
										<a href="https://app.ageonce.com/dashboard" target="_blank" rel="noopener noreferrer" class="ageonce-inline-link"><?php esc_html_e( 'Get from dashboard', 'age-verification-with-ageonce' ); ?> ↗</a>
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
						</div>
					</div>

					<h2 class="ageonce-title ageonce-title--section"><?php esc_html_e( 'Content Rules', 'age-verification-with-ageonce' ); ?></h2>

					<?php foreach ( $final_post_types as $pt_slug => $pt_obj ) :
						$taxonomies    = get_object_taxonomies( $pt_slug, 'objects' );
						$is_enabled    = isset( $saved_rules[ $pt_slug ]['enabled'] ) && $saved_rules[ $pt_slug ]['enabled'] === 'yes';
						$enabled_ages  = isset( $saved_rules[ $pt_slug ]['enabled_ages'] ) ? (array) $saved_rules[ $pt_slug ]['enabled_ages'] : array( '18' );
						?>

						<div class="ageonce-card" id="card-<?php echo esc_attr( $pt_slug ); ?>">
							<div class="ageonce-card-header" onclick="document.getElementById('toggle-<?php echo esc_attr( $pt_slug ); ?>').click()">
								<div>
									<h2 class="ageonce-card-title ageonce-card-title--sm">
										<?php echo esc_html( $pt_obj->labels->name ); ?>
									</h2>
									<span class="ageonce-desc"><?php echo esc_html( $pt_slug ); ?></span>
								</div>
								<label class="ageonce-switch" onclick="event.stopPropagation()">
									<input type="checkbox" id="toggle-<?php echo esc_attr( $pt_slug ); ?>"
										   name="ageonce_rules[<?php echo esc_attr( $pt_slug ); ?>][enabled]" value="yes"
										   <?php checked( $is_enabled ); ?>
										   onchange="toggleAccordion('<?php echo esc_js( $pt_slug ); ?>')">
									<span class="ageonce-slider"></span>
								</label>
							</div>

							<div class="ageonce-card-body <?php echo $is_enabled ? 'open' : ''; ?>" id="body-<?php echo esc_attr( $pt_slug ); ?>">

								<div class="ageonce-form-group ageonce-form-group--mb">
									<label class="ageonce-toggle-label">
										<input type="checkbox" name="ageonce_rules[<?php echo esc_attr( $pt_slug ); ?>][manual_lock_enabled]" value="yes"
											class="ageonce-checkbox-inline"
											<?php checked( isset( $saved_rules[ $pt_slug ]['manual_lock_enabled'] ) ? $saved_rules[ $pt_slug ]['manual_lock_enabled'] : '', 'yes' ); ?>>
										<?php esc_html_e( 'Allow Manual Locking via Metabox', 'age-verification-with-ageonce' ); ?>
									</label>
								</div>

								<div class="ageonce-age-selector">
									<span class="ageonce-age-selector-label"><?php esc_html_e( 'Active Age Groups:', 'age-verification-with-ageonce' ); ?></span>
									<?php foreach ( $age_groups as $age ) : ?>
										<label class="ageonce-age-option">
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

											<div class="ageonce-grid-2">
												<?php foreach ( $taxonomies as $tax_slug => $tax_obj ) :
													$terms_list = $this->get_formatted_terms( $tax_slug );
													if ( empty( $terms_list ) ) {
														continue;
													}

													$selected_terms = isset( $saved_rules[ $pt_slug ]['ages'][ $age ]['taxonomies'][ $tax_slug ] )
														? $saved_rules[ $pt_slug ]['ages'][ $age ]['taxonomies'][ $tax_slug ]
														: array();
													?>
													<div class="ageonce-form-group">
														<div class="ageonce-taxonomy-head">
															<label class="ageonce-label"><?php echo esc_html( $tax_obj->labels->name ); ?></label>
															<div class="ageonce-action-links">
																<a href="#" class="ageonce-action-link select-all"><?php esc_html_e( 'Select All', 'age-verification-with-ageonce' ); ?></a> /
																<a href="#" class="ageonce-action-link select-none"><?php esc_html_e( 'None', 'age-verification-with-ageonce' ); ?></a>
															</div>
														</div>

														<select name="ageonce_rules[<?php echo esc_attr( $pt_slug ); ?>][ages][<?php echo esc_attr( $age ); ?>][taxonomies][<?php echo esc_attr( $tax_slug ); ?>][]"
																multiple class="wc-enhanced-select ageonce-select">
															<?php foreach ( $terms_list as $term_id => $term_name ) : ?>
																<option value="<?php echo esc_attr( $term_id ); ?>"
																	<?php echo ( in_array( $term_id, $selected_terms ) || in_array( (string) $term_id, $selected_terms ) ) ? 'selected' : ''; ?>>
																	<?php echo esc_html( $term_name ); ?>
																</option>
															<?php endforeach; ?>
														</select>
													</div>
												<?php endforeach; ?>
											</div>
										</div>
									<?php endforeach; ?>

								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>

					<div class="ageonce-actions">
						<button type="submit" class="ageonce-btn-primary button button-primary"><?php esc_html_e( 'Save Changes', 'age-verification-with-ageonce' ); ?></button>
					</div>
				</form>
			</div>
		</div>
		<?php
	}
}
