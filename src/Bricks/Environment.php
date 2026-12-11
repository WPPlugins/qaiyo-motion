<?php
/**
 * Bricks detection: is the active theme Bricks, and is it new enough.
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion\Bricks;

defined( 'ABSPATH' ) || exit;

/**
 * Bricks environment.
 */
class Environment {

	public const STATUS_OK       = 'ok';
	public const STATUS_MISSING  = 'missing';
	public const STATUS_OUTDATED = 'outdated';

	/**
	 * Installed Bricks version, or '' when Bricks is not the active theme.
	 */
	public function version(): string {
		if ( ! defined( 'BRICKS_VERSION' ) ) {
			return '';
		}
		$version = constant( 'BRICKS_VERSION' );
		return is_string( $version ) ? $version : '';
	}

	/**
	 * One of the STATUS_* constants.
	 */
	public function status(): string {
		$version = $this->version();
		if ( '' === $version ) {
			return self::STATUS_MISSING;
		}
		return version_compare( $version, QAIMO_MIN_BRICKS, '<' ) ? self::STATUS_OUTDATED : self::STATUS_OK;
	}

	/**
	 * Which Bricks screen this request renders.
	 *
	 * @return string 'builder' (the builder's outer panel window), 'canvas' (the
	 *                builder's preview iframe) or 'frontend'.
	 */
	public function context(): string {
		if ( function_exists( 'bricks_is_builder_iframe' ) && bricks_is_builder_iframe() ) {
			return 'canvas';
		}
		if ( function_exists( 'bricks_is_builder_main' ) && bricks_is_builder_main() ) {
			return 'builder';
		}
		return 'frontend';
	}
}
