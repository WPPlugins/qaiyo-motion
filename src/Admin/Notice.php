<?php
/**
 * Admin notice when Bricks is missing or too old.
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion\Admin;

use Qaiyo\Motion\Bricks\Environment;

defined( 'ABSPATH' ) || exit;

/**
 * Requirement notice.
 */
final class Notice {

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
	 * Hook the notice.
	 */
	public function register(): void {
		add_action( 'admin_notices', array( $this, 'render' ) );
	}

	/**
	 * Print the notice for users who can act on it.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'switch_themes' ) && ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$message = $this->message();
		if ( '' === $message ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p></div>',
			esc_html__( 'Qaiyo Motion:', 'qaiyo-motion' ),
			esc_html( $message )
		);
	}

	/**
	 * The notice text for the current status, or '' when nothing is wrong.
	 */
	public function message(): string {
		switch ( $this->environment->status() ) {
			case Environment::STATUS_MISSING:
				return sprintf(
					/* translators: %s: minimum Bricks Builder version. */
					__( 'The motion effects work with the Bricks Builder theme (version %s or newer). Activate Bricks to use them; until then the plugin does nothing.', 'qaiyo-motion' ),
					QAIMO_MIN_BRICKS
				);
			case Environment::STATUS_OUTDATED:
				return sprintf(
					/* translators: 1: installed Bricks version, 2: minimum Bricks version. */
					__( 'Bricks Builder %1$s is installed, but the motion effects need version %2$s or newer. Update Bricks to use them; until then the plugin does nothing.', 'qaiyo-motion' ),
					$this->environment->version(),
					QAIMO_MIN_BRICKS
				);
			default:
				return '';
		}
	}
}
