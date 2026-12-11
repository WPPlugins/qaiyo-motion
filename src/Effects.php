<?php
/**
 * Effect catalogue: the effects usable on this site (add-ons register
 * theirs through a filter), and the shared parameters with their limits and
 * labels.
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion;

defined( 'ABSPATH' ) || exit;

/**
 * Effect catalogue.
 */
final class Effects {

	/**
	 * What an effect uses, so the builder shows only the settings that act on
	 * it: entrance (start, timing, easing, repeat, phones), direction,
	 * distance, step (delay between lines or items), play (the builder Play
	 * button without the entrance settings).
	 *
	 * @return array<string,array{label:string,uses:list<string>}>
	 */
	public function catalog(): array {
		$catalog = array(
			'reveal'  => array(
				'label' => __( 'Reveal', 'qaiyo-motion' ),
				'uses'  => array( 'entrance', 'direction', 'distance' ),
			),
			'lines'   => array(
				'label' => __( 'Text lines', 'qaiyo-motion' ),
				'uses'  => array( 'entrance', 'step' ),
			),
			'stagger' => array(
				'label' => __( 'Stagger children', 'qaiyo-motion' ),
				'uses'  => array( 'entrance', 'direction', 'distance', 'step' ),
			),
			// Driven by the mouse; the builder shows it at rest.
			'pointer' => array(
				'label' => __( 'Follows the pointer', 'qaiyo-motion' ),
				'uses'  => array(),
			),
			// Driven by the scroll position; the builder shows the text lit.
			'lit'     => array(
				'label' => __( 'Text lights up', 'qaiyo-motion' ),
				'uses'  => array(),
			),
			// Driven by the scroll position; the builder shows it arrived.
			'frost'   => array(
				'label' => __( 'Glass background', 'qaiyo-motion' ),
				'uses'  => array(),
			),
			// Driven by the scroll position, but the builder can still play it.
			'expand'  => array(
				'label' => __( 'Expand on scroll', 'qaiyo-motion' ),
				'uses'  => array( 'play' ),
			),
		);

		/**
		 * Filters the effect catalogue (add-ons may add effects).
		 *
		 * @param array<string,array{label:string,uses:list<string>}> $catalog Catalogue.
		 */
		$filtered = apply_filters( 'qaimo_effects_catalog', $catalog );
		return is_array( $filtered ) ? $filtered : $catalog;
	}

	/**
	 * Slug => label for the effect select.
	 *
	 * @return array<string,string>
	 */
	public function options(): array {
		return array_map( static fn( array $effect ): string => $effect['label'], $this->catalog() );
	}

	/**
	 * Whether a stored value is a known effect.
	 *
	 * @param mixed $value Stored value.
	 *
	 * @phpstan-assert-if-true string $value
	 */
	public function is_valid( $value ): bool {
		return is_string( $value ) && isset( $this->catalog()[ $value ] );
	}

	/**
	 * Effects that use a capability.
	 *
	 * @param string $capability entrance | direction | distance | step | play.
	 * @return list<string>
	 */
	public function using( string $capability ): array {
		$slugs = array();
		foreach ( $this->catalog() as $slug => $effect ) {
			if ( in_array( $capability, $effect['uses'], true ) ) {
				$slugs[] = $slug;
			}
		}
		return $slugs;
	}

	/**
	 * Direction slug => label. The first one is the default.
	 *
	 * @return array<string,string>
	 */
	public function directions(): array {
		return array(
			'up'    => __( 'Up (from below)', 'qaiyo-motion' ),
			'down'  => __( 'Down (from above)', 'qaiyo-motion' ),
			'left'  => __( 'Left (from the right)', 'qaiyo-motion' ),
			'right' => __( 'Right (from the left)', 'qaiyo-motion' ),
		);
	}

	/**
	 * Easing preset slug => label. The first one is the default.
	 *
	 * @return array<string,string>
	 */
	public function easings(): array {
		return array(
			'soft'     => __( 'Soft finish', 'qaiyo-motion' ),
			'smooth'   => __( 'Smooth in and out', 'qaiyo-motion' ),
			'standard' => __( 'Standard', 'qaiyo-motion' ),
		);
	}

	/**
	 * Trigger slug => label. The first one is the default.
	 *
	 * @return array<string,string>
	 */
	public function triggers(): array {
		return array(
			'view' => __( 'When it scrolls into view', 'qaiyo-motion' ),
			'load' => __( 'When the page loads', 'qaiyo-motion' ),
		);
	}

	/**
	 * Numeric parameter limits: setting key => [min, max, step, default].
	 *
	 * Duration is in seconds (what people think in), delay and line step in
	 * milliseconds, distance in pixels, offset in percent of the viewport
	 * height. The duration default is per effect (CSS tokens), so its control
	 * shows "Default". Add-ons add their own keys through the filter.
	 *
	 * @return array<string,array{0:float,1:float,2:float,3:float}>
	 */
	public function numbers(): array {
		$numbers = array(
			'qaimoDuration'    => array( 0.1, 5.0, 0.1, 1.2 ),
			'qaimoDelay'       => array( 0.0, 3000.0, 50.0, 0.0 ),
			'qaimoDistance'    => array( 0.0, 200.0, 1.0, 28.0 ),
			'qaimoOffset'      => array( 0.0, 50.0, 1.0, 12.0 ),
			'qaimoStep'        => array( 0.0, 300.0, 10.0, 80.0 ),
			// Percent: how visible an effect that starts on page load begins.
			'qaimoLoadOpacity' => array( 0.0, 100.0, 5.0, 30.0 ),
			// Glass: blur in pixels, "after scrolling" distance in pixels.
			'qaimoGlassBlur'   => array( 0.0, 40.0, 1.0, 18.0 ),
			'qaimoGlassAt'     => array( 0.0, 1000.0, 10.0, 80.0 ),
			// Expand on scroll: card inset and radius in pixels, start and end in
			// percent of the screen height.
			'qaimoInset'       => array( 0.0, 400.0, 4.0, 0.0 ),
			'qaimoRadius'      => array( 0.0, 80.0, 1.0, 32.0 ),
			'qaimoFrom'        => array( 10.0, 100.0, 5.0, 90.0 ),
			'qaimoTo'          => array( 0.0, 90.0, 5.0, 20.0 ),
			// Follows the pointer: extra size of the picture in percent.
			'qaimoPointer'     => array( 2.0, 20.0, 1.0, 6.0 ),
			// Page transition: duration in seconds.
			'qaimoPtDuration'  => array( 0.2, 1.5, 0.05, 0.5 ),
		);

		/**
		 * Filters the numeric limits.
		 *
		 * @param array<string,array{0:float,1:float,2:float,3:float}> $numbers Limits.
		 */
		$filtered = apply_filters( 'qaimo_number_limits', $numbers );
		return is_array( $filtered ) ? $filtered : $numbers;
	}
}
