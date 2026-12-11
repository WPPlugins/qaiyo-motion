<?php
/**
 * Plugin Name:       Qaiyo Motion
 * Plugin URI:        https://qaiyo-plugins.com/plugins/
 * Description:       Subtle, well-tuned motion effects for any Bricks Builder element, set from the builder with a few clicks. No animation library, no layout shift.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            Qaiyo
 * Author URI:        https://qaiyo-plugins.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       qaiyo-motion
 * Domain Path:       /languages
 *
 * @package qaiyo-motion
 */

defined( 'ABSPATH' ) || exit;

define( 'QAIMO_VERSION', '1.0.0' );
define( 'QAIMO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'QAIMO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'QAIMO_BASENAME', plugin_basename( __FILE__ ) );
define( 'QAIMO_MIN_PHP', '8.0' );
define( 'QAIMO_MIN_WP', '6.5' );
define( 'QAIMO_MIN_BRICKS', '2.0' );

/*
 * PSR-4 autoloader for the plugin's own namespace, mapped to src/.
 * The plugin has no third-party dependencies.
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'Qaiyo\\Motion\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$file = QAIMO_PLUGIN_DIR . 'src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

/**
 * Requirement problems, in plain English (runs before translations may load).
 *
 * @return string[]
 */
function qaimo_requirement_errors() {
	$errors = array();
	if ( version_compare( PHP_VERSION, QAIMO_MIN_PHP, '<' ) ) {
		$errors[] = sprintf( 'Qaiyo Motion requires PHP %1$s or higher. This site runs PHP %2$s.', QAIMO_MIN_PHP, PHP_VERSION );
	}
	if ( version_compare( get_bloginfo( 'version' ), QAIMO_MIN_WP, '<' ) ) {
		$errors[] = sprintf( 'Qaiyo Motion requires WordPress %s or higher.', QAIMO_MIN_WP );
	}
	return $errors;
}

/**
 * Load a translation bundled in languages/ (the full package for sites outside
 * WordPress.org), mapping regional locales to their base language. A language
 * pack from translate.wordpress.org always wins; the WordPress.org package
 * ships no catalogues, so there this does nothing.
 *
 * @return void
 */
function qaimo_load_bundled_translation() {
	$locale     = determine_locale();
	$locale_map = array(
		'de_AT'          => 'de_DE',
		'de_CH'          => 'de_DE',
		'de_DE_formal'   => 'de_DE',
		'de_CH_informal' => 'de_DE',
		'fr_BE'          => 'fr_FR',
		'fr_CA'          => 'fr_FR',
		'fr_CH'          => 'fr_FR',
		'es_AR'          => 'es_ES',
		'es_CL'          => 'es_ES',
		'es_CO'          => 'es_ES',
		'es_MX'          => 'es_ES',
		'es_PE'          => 'es_ES',
		'es_VE'          => 'es_ES',
		'pt_AO'          => 'pt_PT',
		'pt_BR'          => 'pt_PT',
		'pt_MZ'          => 'pt_PT',
		'ja_JP'          => 'ja',
		'ru_BY'          => 'ru_RU',
		'ru_UA'          => 'ru_RU',
		'tr_CY'          => 'tr_TR',
	);

	if ( is_readable( WP_LANG_DIR . '/plugins/qaiyo-motion-' . $locale . '.mo' ) ) {
		return;
	}
	$bundled = QAIMO_PLUGIN_DIR . 'languages/qaiyo-motion-' . ( $locale_map[ $locale ] ?? $locale ) . '.mo';
	if ( is_readable( $bundled ) ) {
		load_textdomain( 'qaiyo-motion', $bundled, $locale );
	}
}
add_action( 'init', 'qaimo_load_bundled_translation', 1 );

register_activation_hook(
	__FILE__,
	static function () {
		$errors = qaimo_requirement_errors();
		if ( array() !== $errors ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
			deactivate_plugins( QAIMO_BASENAME );
			wp_die( esc_html( implode( ' ', $errors ) ), 'Qaiyo Motion', array( 'back_link' => true ) );
		}
	}
);

/*
 * Bricks is a theme, so it is only known after the theme's functions.php has
 * loaded. after_setup_theme is the first point where BRICKS_VERSION is reliable.
 */
add_action(
	'after_setup_theme',
	static function () {
		if ( array() !== qaimo_requirement_errors() ) {
			return;
		}
		( new \Qaiyo\Motion\Plugin( new \Qaiyo\Motion\Bricks\Environment() ) )->register();
	},
	20
);
