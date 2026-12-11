<?php
/**
 * Composition root: wires the modules once the environment is known.
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion;

use Qaiyo\Motion\Admin\Notice;
use Qaiyo\Motion\Admin\SettingsPage;
use Qaiyo\Motion\Bricks\Attributes;
use Qaiyo\Motion\Bricks\Controls;
use Qaiyo\Motion\Bricks\Environment;
use Qaiyo\Motion\Bricks\Glass;
use Qaiyo\Motion\Bricks\Shift;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin bootstrap.
 */
final class Plugin {

	/**
	 * Bricks detection.
	 *
	 * @var Environment
	 */
	private Environment $environment;

	/**
	 * Constructor.
	 *
	 * @param Environment $environment Bricks detection.
	 */
	public function __construct( Environment $environment ) {
		$this->environment = $environment;
	}

	/**
	 * Hook the modules. Without a supported Bricks only the admin notice runs,
	 * so the site keeps working exactly as before.
	 */
	public function register(): void {
		$status = $this->environment->status();

		if ( Environment::STATUS_OK !== $status ) {
			( new Notice( $this->environment ) )->register();
			return;
		}

		$effects  = new Effects();
		$settings = new Settings( $effects );
		$glass    = new Glass( $effects, $settings );
		$shift    = new Shift();
		( new Controls( $effects, $settings, $glass, $shift ) )->register();
		( new Attributes( $effects, $glass, $shift ) )->register();
		( new Assets( $this->environment, $settings ) )->register();
		( new PageTransition( $this->environment, $settings ) )->register();
		( new SettingsPage( $effects, $settings ) )->register();

		/**
		 * Fires once the plugin is running with a supported Bricks, so an
		 * add-on can start.
		 */
		do_action( 'qaimo_loaded' );
	}
}
