<?php
/**
 * Theme-overridable templates for AgeOnce gates.
 *
 * Default templates live in the plugin's templates/ folder. A theme (or child
 * theme) can override any of them by copying the file to:
 *
 *   yourtheme/ageonce/{template-name}.php
 *
 * Example: yourtheme/ageonce/entrance-gate.php
 *
 * @package age-verification-with-ageonce
 */

defined( 'ABSPATH' ) || exit;

class AgeOnce_Templates {

	/** Subfolder inside a theme that holds overrides. */
	const THEME_SUBDIR = 'ageonce';

	/**
	 * Locate a template file (theme override first, then plugin default).
	 *
	 * @param string $name Template basename without .php (e.g. entrance-gate).
	 * @return string Absolute path, or empty string if missing.
	 */
	public static function locate( $name ) {
		$name = sanitize_file_name( (string) $name );
		$name = preg_replace( '/\.php$/', '', $name );
		if ( $name === '' ) {
			return '';
		}

		$relative = self::THEME_SUBDIR . '/' . $name . '.php';

		/**
		 * Filter candidate relative paths checked inside the theme.
		 *
		 * @param string[] $paths Relative paths under the theme directory.
		 * @param string   $name  Template name.
		 */
		$theme_paths = apply_filters(
			'ageonce_template_theme_paths',
			array( $relative ),
			$name
		);

		foreach ( (array) $theme_paths as $theme_path ) {
			$theme_path = ltrim( str_replace( '\\', '/', (string) $theme_path ), '/' );
			if ( $theme_path === '' ) {
				continue;
			}
			$located = locate_template( array( $theme_path ), false, false );
			if ( is_string( $located ) && $located !== '' && file_exists( $located ) ) {
				/**
				 * Filter the resolved template path.
				 *
				 * @param string $located Absolute path.
				 * @param string $name    Template name.
				 */
				return (string) apply_filters( 'ageonce_locate_template', $located, $name );
			}
		}

		$plugin_file = plugin_dir_path( AGEONCE_VERIFICATION_PLUGIN_FILE ) . 'templates/' . $name . '.php';
		if ( file_exists( $plugin_file ) ) {
			return (string) apply_filters( 'ageonce_locate_template', $plugin_file, $name );
		}

		return '';
	}

	/**
	 * Render a template to a string. Variables are extracted from $args.
	 *
	 * @param string               $name Template name.
	 * @param array<string,mixed>  $args Variables available inside the template.
	 * @return string
	 */
	public static function get( $name, array $args = array() ) {
		$path = self::locate( $name );
		if ( $path === '' ) {
			return '';
		}

		/**
		 * Filter args passed into a template before rendering.
		 *
		 * @param array  $args Template variables.
		 * @param string $name Template name.
		 */
		$args = apply_filters( 'ageonce_template_args', $args, $name );
		if ( ! is_array( $args ) ) {
			$args = array();
		}

		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Scoped extract for template vars; keys are plugin-controlled.
		extract( $args, EXTR_SKIP );

		ob_start();
		include $path;
		return (string) ob_get_clean();
	}

	/**
	 * Echo a template.
	 *
	 * @param string              $name Template name.
	 * @param array<string,mixed> $args Variables.
	 */
	public static function render( $name, array $args = array() ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Templates escape their own output.
		echo self::get( $name, $args );
	}
}
