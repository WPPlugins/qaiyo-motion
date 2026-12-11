<?php
/**
 * Element settings -> data-qaimo-* attributes on the element root.
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion\Bricks;

use Qaiyo\Motion\Effects;
use Qaiyo\Motion\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Root attributes.
 */
final class Attributes {

	public const ATTR_EFFECT = 'data-qaimo-effect';

	/**
	 * Effect registry.
	 *
	 * @var Effects
	 */
	private Effects $effects;

	/**
	 * The Glass group.
	 *
	 * @var Glass
	 */
	private Glass $glass;

	/**
	 * The Colour on scroll group.
	 *
	 * @var Shift
	 */
	private Shift $shift;

	/**
	 * Constructor.
	 *
	 * @param Effects    $effects Effect registry.
	 * @param Glass|null $glass   The Glass group (a default one when null).
	 * @param Shift|null $shift   The Colour on scroll group (a default one when null).
	 */
	public function __construct( Effects $effects, ?Glass $glass = null, ?Shift $shift = null ) {
		$this->effects = $effects;
		$this->glass   = $glass ?? new Glass( $effects, new Settings( $effects ) );
		$this->shift   = $shift ?? new Shift();
	}

	/**
	 * The same filter Bricks Interactions uses for its root data attributes.
	 */
	public function register(): void {
		add_filter( 'bricks/element/set_root_attributes', array( $this, 'root_attributes' ), 10, 2 );
	}

	/**
	 * Add the motion attributes to the element root.
	 *
	 * @param mixed $attributes Root attributes.
	 * @param mixed $element    \Bricks\Element instance.
	 * @return mixed
	 */
	public function root_attributes( $attributes, $element ) {
		if ( ! is_array( $attributes ) || ! is_object( $element ) || ! property_exists( $element, 'settings' ) ) {
			return $attributes;
		}

		$settings = is_array( $element->settings ) ? $element->settings : array();

		return array_merge( $attributes, $this->build( $settings, $this->global_classes() ) );
	}

	/**
	 * What each setting writes. Types: choice (one of a list), number (clamped
	 * to Effects::numbers(), times a factor) and flag (a tick box). A spec may
	 * name the `effects` it applies to. Add-ons add specs through the filter.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	private function specs(): array {
		$specs = array(
			'qaimoTrigger'     => array(
				'type'    => 'choice',
				'attr'    => 'data-qaimo-trigger',
				'choices' => array_keys( $this->effects->triggers() ),
			),
			'qaimoDirection'   => array(
				'type'    => 'choice',
				'attr'    => 'data-qaimo-direction',
				'choices' => array_keys( $this->effects->directions() ),
			),
			'qaimoEase'        => array(
				'type'    => 'choice',
				'attr'    => 'data-qaimo-ease',
				'choices' => array_keys( $this->effects->easings() ),
			),
			'qaimoDuration'    => array(
				'type'   => 'number',
				'attr'   => 'data-qaimo-duration',
				'factor' => 1000,
			),
			'qaimoDelay'       => array(
				'type'   => 'number',
				'attr'   => 'data-qaimo-delay',
				'factor' => 1,
			),
			'qaimoDistance'    => array(
				'type'   => 'number',
				'attr'   => 'data-qaimo-distance',
				'factor' => 1,
			),
			'qaimoOffset'      => array(
				'type'   => 'number',
				'attr'   => 'data-qaimo-offset',
				'factor' => 1,
			),
			'qaimoStep'        => array(
				'type'   => 'number',
				'attr'   => 'data-qaimo-step',
				'factor' => 1,
			),
			'qaimoRepeat'      => array(
				'type'  => 'flag',
				'attr'  => 'data-qaimo-repeat',
				'value' => 'true',
			),
			'qaimoMobileOff'   => array(
				'type'  => 'flag',
				'attr'  => 'data-qaimo-mobile',
				'value' => 'off',
			),
			'qaimoExpandMode'  => array(
				'type'    => 'choice',
				'attr'    => 'data-qaimo-mode',
				'choices' => array( 'grow', 'shrink' ),
				'effects' => array( 'expand' ),
			),
			'qaimoInset'       => array(
				'type'    => 'number',
				'attr'    => 'data-qaimo-inset',
				'factor'  => 1,
				'effects' => array( 'expand' ),
			),
			'qaimoRadius'      => array(
				'type'    => 'number',
				'attr'    => 'data-qaimo-radius',
				'factor'  => 1,
				'effects' => array( 'expand' ),
			),
			'qaimoFrom'        => array(
				'type'    => 'number',
				'attr'    => 'data-qaimo-from',
				'factor'  => 1,
				'effects' => array( 'expand' ),
			),
			'qaimoTo'          => array(
				'type'    => 'number',
				'attr'    => 'data-qaimo-to',
				'factor'  => 1,
				'effects' => array( 'expand' ),
			),
			'qaimoExpandSmall' => array(
				'type'    => 'flag',
				'attr'    => 'data-qaimo-small',
				'value'   => 'on',
				'effects' => array( 'expand' ),
			),
			'qaimoPointer'     => array(
				'type'    => 'number',
				'attr'    => 'data-qaimo-pointer',
				'factor'  => 1,
				'effects' => array( 'pointer' ),
			),
			'qaimoFollow'      => array(
				'type'    => 'choice',
				'attr'    => 'data-qaimo-follow',
				'choices' => array( 'quick', 'slow' ),
				'effects' => array( 'pointer' ),
			),
		);

		/**
		 * Filters what each Motion setting writes on the element.
		 *
		 * @param array<string,array<string,mixed>> $specs Specs by setting key.
		 */
		$filtered = apply_filters( 'qaimo_attribute_specs', $specs );
		return is_array( $filtered ) ? $filtered : $specs;
	}

	/**
	 * All motion, glass and colour-on-scroll attributes for an element; empty
	 * when it has none.
	 *
	 * @param array<mixed> $settings       Element settings.
	 * @param array<mixed> $global_classes Bricks global classes.
	 * @return array<string,string>
	 */
	public function build( array $settings, array $global_classes ): array {
		$sources = $this->sources( $settings, $global_classes );
		return array_merge( $this->motion( $sources ), $this->glass( $sources ), $this->shift( $sources ) );
	}

	/**
	 * The motion attributes; empty when the element has no usable effect.
	 *
	 * @param list<array<mixed>> $sources Setting sources.
	 * @return array<string,string>
	 */
	private function motion( array $sources ): array {
		$effect = $this->lookup( $sources, Controls::CONTROL_EFFECT, fn( $value ) => $this->effects->is_valid( $value ) ? $value : null );
		if ( null === $effect ) {
			return array();
		}

		$out    = array( self::ATTR_EFFECT => $effect );
		$limits = $this->effects->numbers();
		$specs  = $this->specs();

		// Choices first, then numbers, then ticks: the output order stays stable.
		foreach ( array( 'choice', 'number', 'flag' ) as $type ) {
			foreach ( $specs as $key => $spec ) {
				if ( ! is_array( $spec ) || ( $spec['type'] ?? '' ) !== $type || ! is_string( $spec['attr'] ?? null ) ) {
					continue;
				}
				$only = $spec['effects'] ?? null;
				if ( is_array( $only ) && ! in_array( $effect, $only, true ) ) {
					continue;
				}
				$written = $this->write( $type, (string) $key, $spec, $sources, $limits );
				if ( null !== $written ) {
					$out[ $spec['attr'] ] = $written;
				}
			}
		}

		return $out;
	}

	/**
	 * The glass attributes: the preset, then what the Glass settings write.
	 * Standalone specs (a backdrop) are written without a preset too.
	 *
	 * @param list<array<mixed>> $sources Setting sources.
	 * @return array<string,string>
	 */
	private function glass( array $sources ): array {
		$presets = array_keys( $this->glass->presets() );
		$preset  = $this->lookup( $sources, Glass::CONTROL, static fn( $v ) => is_string( $v ) && in_array( $v, $presets, true ) ? $v : null );
		$out     = null === $preset ? array() : array( Glass::ATTR => $preset );
		$limits  = $this->effects->numbers();

		foreach ( array( 'choice', 'number', 'flag' ) as $type ) {
			foreach ( $this->glass->specs() as $key => $spec ) {
				if ( ! is_array( $spec ) || ( $spec['type'] ?? '' ) !== $type || ! is_string( $spec['attr'] ?? null ) ) {
					continue;
				}
				if ( null === $preset && true !== ( $spec['standalone'] ?? false ) ) {
					continue;
				}
				$written = $this->write( $type, (string) $key, $spec, $sources, $limits );
				if ( null !== $written ) {
					$out[ $spec['attr'] ] = $written;
				}
			}
		}

		return $out;
	}

	/**
	 * The colour-on-scroll attributes: how the colour changes (the switch),
	 * then what the other settings write. Empty when it is off.
	 *
	 * @param list<array<mixed>> $sources Setting sources.
	 * @return array<string,string>
	 */
	private function shift( array $sources ): array {
		if ( true !== $this->lookup( $sources, Shift::CONTROL, static fn( $v ) => self::flag( $v ) ) ) {
			return array();
		}
		$timings = array_keys( $this->shift->timings() );
		$timing  = $this->lookup( $sources, 'qaimoShiftTiming', static fn( $v ) => is_string( $v ) && in_array( $v, $timings, true ) ? $v : null );
		$out     = array( Shift::ATTR => $timing ?? $timings[0] );
		$limits  = $this->effects->numbers();

		foreach ( array( 'choice', 'number', 'flag' ) as $type ) {
			foreach ( $this->shift->specs() as $key => $spec ) {
				if ( ! is_array( $spec ) || ( $spec['type'] ?? '' ) !== $type || ! is_string( $spec['attr'] ?? null ) ) {
					continue;
				}
				$written = $this->write( $type, (string) $key, $spec, $sources, $limits );
				if ( null !== $written ) {
					$out[ $spec['attr'] ] = $written;
				}
			}
		}

		return $out;
	}

	/**
	 * The attribute value for one setting, or null when it writes nothing.
	 *
	 * @param string                                               $type    choice | number | flag.
	 * @param string                                               $key     Setting key.
	 * @param array<string,mixed>                                  $spec    Its spec.
	 * @param list<array<mixed>>                                   $sources Setting sources.
	 * @param array<string,array{0:float,1:float,2:float,3:float}> $limits  Numeric limits.
	 */
	private function write( string $type, string $key, array $spec, array $sources, array $limits ): ?string {
		if ( 'choice' === $type ) {
			$choices = is_array( $spec['choices'] ?? null ) ? $spec['choices'] : array();
			return $this->lookup( $sources, $key, static fn( $v ) => is_string( $v ) && in_array( $v, $choices, true ) ? $v : null );
		}

		if ( 'number' === $type ) {
			if ( ! isset( $limits[ $key ] ) ) {
				return null;
			}
			$factor = is_numeric( $spec['factor'] ?? null ) ? (float) $spec['factor'] : 1.0;
			$value  = $this->lookup( $sources, $key, static fn( $v ) => self::number( $v, $limits[ $key ][0], $limits[ $key ][1] ) );
			return null === $value ? null : (string) (int) round( $value * $factor );
		}

		if ( true === $this->lookup( $sources, $key, static fn( $v ) => self::flag( $v ) ) ) {
			return is_string( $spec['value'] ?? null ) ? $spec['value'] : 'true';
		}
		return null;
	}

	/**
	 * Setting sources in priority order: the element itself, then its global
	 * classes in the element's class order (Bricks' own inheritance).
	 *
	 * @param array<mixed> $settings       Element settings.
	 * @param array<mixed> $global_classes Bricks global classes.
	 * @return list<array<mixed>>
	 */
	private function sources( array $settings, array $global_classes ): array {
		$sources   = array( $settings );
		$class_ids = $settings['_cssGlobalClasses'] ?? null;
		if ( ! is_array( $class_ids ) ) {
			return $sources;
		}

		$by_id = array();
		foreach ( $global_classes as $global_class ) {
			if ( is_array( $global_class ) && isset( $global_class['id'] ) && is_string( $global_class['id'] ) && isset( $global_class['settings'] ) && is_array( $global_class['settings'] ) ) {
				$by_id[ $global_class['id'] ] = $global_class['settings'];
			}
		}

		foreach ( $class_ids as $class_id ) {
			if ( is_string( $class_id ) && isset( $by_id[ $class_id ] ) ) {
				$sources[] = $by_id[ $class_id ];
			}
		}

		return $sources;
	}

	/**
	 * The first valid value of a setting across the sources.
	 *
	 * @template T
	 * @param list<array<mixed>>        $sources  Setting sources, highest priority first.
	 * @param string                    $key      Setting key.
	 * @param callable(mixed): (T|null) $validate Returns the clean value or null.
	 * @return T|null
	 */
	private function lookup( array $sources, string $key, callable $validate ) {
		foreach ( $sources as $source ) {
			if ( ! array_key_exists( $key, $source ) ) {
				continue;
			}
			$value = $validate( $source[ $key ] );
			if ( null !== $value ) {
				return $value;
			}
		}
		return null;
	}

	/**
	 * A numeric setting clamped to its limits; null when empty or not numeric.
	 *
	 * @param mixed $value Stored value.
	 * @param float $min   Minimum.
	 * @param float $max   Maximum.
	 */
	private static function number( $value, float $min, float $max ): ?float {
		if ( is_string( $value ) ) {
			$value = trim( $value );
		}
		if ( ( ! is_int( $value ) && ! is_float( $value ) && ! is_string( $value ) ) || ! is_numeric( $value ) ) {
			return null;
		}
		$number = (float) $value;
		if ( ! is_finite( $number ) ) {
			return null;
		}
		return max( $min, min( $max, $number ) );
	}

	/**
	 * A checkbox setting: true when ticked, null otherwise.
	 *
	 * @param mixed $value Stored value.
	 */
	private static function flag( $value ): ?bool {
		return ( true === $value || 1 === $value || '1' === $value || 'true' === $value ) ? true : null;
	}

	/**
	 * Bricks global classes, as Bricks itself loaded them for this request.
	 *
	 * @return array<mixed>
	 */
	private function global_classes(): array {
		if ( ! class_exists( '\Bricks\Database' ) || ! is_array( \Bricks\Database::$global_data ) ) {
			return array();
		}
		$classes = \Bricks\Database::$global_data['globalClasses'] ?? array();
		return is_array( $classes ) ? $classes : array();
	}
}
