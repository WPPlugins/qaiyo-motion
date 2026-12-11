<?php
/**
 * Front end and builder-canvas assets, plus the JS marker in <head>.
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion;

use Qaiyo\Motion\Bricks\Environment;

defined( 'ABSPATH' ) || exit;

/**
 * Assets.
 */
final class Assets {

	public const HANDLE_STYLE   = 'qaimo-motion';
	public const HANDLE_SCRIPT  = 'qaimo-motion';
	public const HANDLE_BUILDER = 'qaimo-builder';
	public const HANDLE_PANEL   = 'qaimo-builder-panel';

	/**
	 * How long the head marker waits for motion.js before it gives up and shows
	 * everything (a delayed or blocked script must never leave content hidden).
	 */
	public const FAILSAFE_MS = 3000;

	/**
	 * Bricks detection.
	 *
	 * @var Environment
	 */
	private Environment $environment;

	/**
	 * Site defaults.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Constructor.
	 *
	 * @param Environment $environment Bricks detection.
	 * @param Settings    $settings    Site defaults.
	 */
	public function __construct( Environment $environment, Settings $settings ) {
		$this->environment = $environment;
		$this->settings    = $settings;
	}

	/**
	 * Hook the marker, the enqueue and the optimiser filters.
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'print_marker' ), 1 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'script_loader_tag', array( $this, 'script_tag' ), 10, 2 );
		add_filter( 'rocket_delay_js_exclusions', array( $this, 'rocket_exclusions' ) );
	}

	/**
	 * Inline marker as early as possible in <head>: every hidden start state in
	 * motion.css sits behind html.qaimo-js, so without JS nothing is hidden.
	 * If motion.js has not reported in time, the marker is removed again.
	 *
	 * Front end only: the builder canvas always shows the end state.
	 *
	 * @return void
	 */
	public function print_marker() {
		if ( 'frontend' !== $this->environment->context() ) {
			return;
		}

		wp_print_inline_script_tag(
			$this->marker_script(),
			array(
				'id'           => 'qaimo-js-marker',
				'data-cfasync' => 'false',
			)
		);
	}

	/**
	 * The marker's JavaScript.
	 */
	public function marker_script(): string {
		return '(function(r){r.classList.add("qaimo-js");setTimeout(function(){if(!r.classList.contains("qaimo-ready")){r.classList.remove("qaimo-js");}},' . self::FAILSAFE_MS . ');})(document.documentElement);';
	}

	/**
	 * Front end and builder canvas get the runtime; the builder's outer panel
	 * gets only the Play button wiring; wp-admin gets nothing.
	 *
	 * @return void
	 */
	public function enqueue() {
		$context = $this->environment->context();
		if ( 'builder' === $context ) {
			wp_enqueue_script(
				self::HANDLE_PANEL,
				QAIMO_PLUGIN_URL . 'assets/js/builder-panel.js',
				array(),
				self::version( 'assets/js/builder-panel.js' ),
				array( 'in_footer' => true )
			);
			/** This action is documented in src/Assets.php (the end of enqueue()). */
			do_action( 'qaimo_enqueue', $context );
			return;
		}

		wp_enqueue_style( self::HANDLE_STYLE, QAIMO_PLUGIN_URL . 'assets/css/motion.css', array(), self::version( 'assets/css/motion.css' ) );
		$tokens = $this->settings->css();
		if ( '' !== $tokens ) {
			wp_add_inline_style( self::HANDLE_STYLE, $tokens );
		}
		wp_enqueue_script(
			self::HANDLE_SCRIPT,
			QAIMO_PLUGIN_URL . 'assets/js/motion.js',
			array(),
			self::version( 'assets/js/motion.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		if ( 'canvas' === $context ) {
			wp_enqueue_script(
				self::HANDLE_BUILDER,
				QAIMO_PLUGIN_URL . 'assets/js/builder.js',
				array( self::HANDLE_SCRIPT ),
				self::version( 'assets/js/builder.js' ),
				array( 'in_footer' => true )
			);
		}

		/**
		 * Fires after the plugin's own assets are enqueued, so an add-on can
		 * enqueue its own right behind them.
		 *
		 * @param string $context frontend | canvas | builder (the builder's outer panel).
		 */
		do_action( 'qaimo_enqueue', $context );
	}

	/**
	 * Keep Cloudflare Rocket Loader away from motion.js: it must run as soon as
	 * the page is parsed, or the head marker's failsafe fires first.
	 *
	 * @param mixed $tag    Script tag HTML.
	 * @param mixed $handle Script handle.
	 * @return mixed
	 */
	public function script_tag( $tag, $handle ) {
		if ( self::HANDLE_SCRIPT !== $handle || ! is_string( $tag ) || str_contains( $tag, 'data-cfasync' ) ) {
			return $tag;
		}
		return (string) preg_replace( '/<script\b/', '<script data-cfasync="false"', $tag, 1 );
	}

	/**
	 * WP Rocket "Delay JavaScript execution": never delay the marker or motion.js.
	 *
	 * @param mixed $exclusions Patterns WP Rocket must not delay.
	 * @return mixed
	 */
	public function rocket_exclusions( $exclusions ) {
		if ( ! is_array( $exclusions ) ) {
			return $exclusions;
		}
		$exclusions[] = 'qaimo-js-marker';
		$exclusions[] = '/qaiyo-motion/assets/js/motion';
		return $exclusions;
	}

	/**
	 * The version for an asset URL: the plugin version plus the file's
	 * modification time, so a changed file gets a new URL and no page or
	 * CDN cache keeps serving the old one.
	 *
	 * @param string $file Path relative to the plugin folder.
	 */
	public static function version( string $file ): string {
		$path = QAIMO_PLUGIN_DIR . $file;
		$time = is_file( $path ) ? filemtime( $path ) : false;
		return false === $time ? QAIMO_VERSION : QAIMO_VERSION . '.' . $time;
	}
}
