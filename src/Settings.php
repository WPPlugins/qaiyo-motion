<?php
/**
 * Site-wide motion defaults: one option, one read/write contract, and the CSS
 * tokens that carry them to the front end.
 *
 * Element settings in Bricks always win; these only fill what an element
 * leaves empty.
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion;

defined( 'ABSPATH' ) || exit;

/**
 * Site defaults.
 */
final class Settings {

	public const OPTION = 'qaimo_settings';

	/**
	 * Effect registry.
	 *
	 * @var Effects
	 */
	private Effects $effects;

	/**
	 * Cache.
	 *
	 * @var array<string,float|string>|null
	 */
	private ?array $cache = null;

	/**
	 * Constructor.
	 *
	 * @param Effects $effects Effect registry.
	 */
	public function __construct( Effects $effects ) {
		$this->effects = $effects;
	}

	/**
	 * The numeric settings: key => [CSS token, unit, Effects::numbers() key,
	 * default]. Add-ons add theirs through the filter (and their limits through
	 * `qaimo_number_limits`).
	 *
	 * @return array<string,array{0:string,1:string,2:string,3:float}>
	 */
	public function specs(): array {
		$specs = array(
			'reveal_duration' => array( '--qaimo-duration', 's', 'qaimoDuration', 1.2 ),
			'lines_duration'  => array( '--qaimo-duration-lines', 's', 'qaimoDuration', 1.3 ),
			'distance'        => array( '--qaimo-distance', 'px', 'qaimoDistance', 28.0 ),
			'step'            => array( '--qaimo-stagger', 'ms', 'qaimoStep', 80.0 ),
			'offset'          => array( '--qaimo-offset', '', 'qaimoOffset', 12.0 ),
			'load_opacity'    => array( '--qaimo-load-opacity', '', 'qaimoLoadOpacity', 30.0 ),
			'glass_blur'      => array( '--qaimo-glass-blur', 'px', 'qaimoGlassBlur', 18.0 ),
			'glass_at'        => array( '--qaimo-glass-at', '', 'qaimoGlassAt', 80.0 ),
			'pt_duration'     => array( '--qaimo-pt-duration', 's', 'qaimoPtDuration', 0.5 ),
		);

		/**
		 * Filters the numeric site settings.
		 *
		 * @param array<string,array{0:string,1:string,2:string,3:float}> $specs Specs.
		 */
		$filtered = apply_filters( 'qaimo_setting_specs', $specs );
		return is_array( $filtered ) ? $filtered : $specs;
	}

	/**
	 * The tuned defaults (also the values the stylesheets ship with).
	 *
	 * @return array<string,float|string>
	 */
	public function defaults(): array {
		$defaults = array();
		foreach ( $this->specs() as $key => $spec ) {
			$defaults[ $key ] = $spec[3];
		}
		$defaults['ease']      = 'soft';
		$defaults['pt_style']  = 'none';
		$defaults['pt_header'] = '1';
		return $defaults;
	}

	/**
	 * Current settings merged over the defaults.
	 *
	 * @return array<string,float|string>
	 */
	public function get(): array {
		if ( null === $this->cache ) {
			$this->cache = $this->sanitize( get_option( self::OPTION, array() ) );
		}
		return $this->cache;
	}

	/**
	 * Forget the cached settings after they change.
	 *
	 * @return void
	 */
	public function flush() {
		$this->cache = null;
	}

	/**
	 * Sanitize callback for register_setting(): every key is clamped to the
	 * same limits as the element controls; anything missing or invalid falls
	 * back to its default.
	 *
	 * @param mixed $input Submitted value.
	 * @return array<string,float|string>
	 */
	public function sanitize( $input ): array {
		$input  = is_array( $input ) ? $input : array();
		$clean  = $this->defaults();
		$limits = $this->effects->numbers();

		foreach ( $this->specs() as $key => $spec ) {
			$value = $input[ $key ] ?? null;
			if ( is_string( $value ) ) {
				$value = trim( $value );
			}
			if ( isset( $limits[ $spec[2] ] ) && ( is_int( $value ) || is_float( $value ) || is_string( $value ) ) && is_numeric( $value ) && is_finite( (float) $value ) ) {
				$limit         = $limits[ $spec[2] ];
				$clean[ $key ] = round( max( $limit[0], min( $limit[1], (float) $value ) ), 2 );
			}
		}

		$ease = $input['ease'] ?? null;
		if ( is_string( $ease ) && isset( $this->effects->easings()[ $ease ] ) ) {
			$clean['ease'] = $ease;
		}

		$style = $input['pt_style'] ?? null;
		if ( is_string( $style ) && ( 'none' === $style || isset( PageTransition::styles()[ $style ] ) ) ) {
			$clean['pt_style'] = $style;
		} elseif ( is_string( $style ) && '' !== $style ) {
			// A style its add-on no longer offers: keep a transition.
			$clean['pt_style'] = 'fade';
		}
		// A form sends the hidden 0 and, when ticked, the 1 after it.
		$header = $input['pt_header'] ?? null;
		if ( '0' === $header || 0 === $header || false === $header ) {
			$clean['pt_header'] = '0';
		}

		return $clean;
	}

	/**
	 * The :root rule that moves the site defaults into the CSS tokens. Only
	 * values that differ from the shipped defaults are written; with nothing
	 * changed the result is '' and no inline style is printed at all.
	 */
	public function css(): string {
		$current  = $this->get();
		$defaults = $this->defaults();
		$decls    = array();

		foreach ( $this->specs() as $key => $spec ) {
			if ( $current[ $key ] !== $defaults[ $key ] ) {
				$decls[] = $spec[0] . ':' . $this->number( (float) $current[ $key ] ) . $spec[1];
			}
		}
		if ( $current['ease'] !== $defaults['ease'] ) {
			$decls[] = '--qaimo-ease:var(--qaimo-ease-' . $current['ease'] . ')';
		}

		return array() === $decls ? '' : ':root{' . implode( ';', $decls ) . '}';
	}

	/**
	 * A number without trailing zeros, with a dot as decimal separator
	 * whatever the locale.
	 *
	 * @param float $value Number.
	 */
	private function number( float $value ): string {
		return rtrim( rtrim( number_format( $value, 2, '.', '' ), '0' ), '.' );
	}
}
