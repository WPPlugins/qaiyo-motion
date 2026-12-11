<?php
/**
 * The "Glass" control group: a frosted-glass surface on any Bricks element.
 *
 * The look itself (tint, blur, highlight) is written by Bricks from the
 * controls' CSS definitions, so it updates live on the builder canvas and is
 * inherited through global classes like any Bricks style. Only the behaviour
 * (condense on scroll, glass after scrolling, lift on hover) needs runtime
 * attributes.
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion\Bricks;

use Qaiyo\Motion\Effects;
use Qaiyo\Motion\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Glass controls and attribute specs.
 */
final class Glass {

	public const GROUP   = 'qaimoGlass';
	public const CONTROL = 'qaimoGlass';
	public const ATTR    = 'data-qaimo-glass';

	/**
	 * Effect registry (number limits).
	 *
	 * @var Effects
	 */
	private Effects $effects;

	/**
	 * Site defaults (shown as placeholders).
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Constructor.
	 *
	 * @param Effects  $effects  Effect registry.
	 * @param Settings $settings Site defaults.
	 */
	public function __construct( Effects $effects, Settings $settings ) {
		$this->effects  = $effects;
		$this->settings = $settings;
	}

	/**
	 * Glass presets: slug => label. The surface colour of each is a CSS token
	 * (--qaimo-glass-light, --qaimo-glass-dark).
	 *
	 * @return array<string,string>
	 */
	public function presets(): array {
		return array(
			'light' => __( 'Light glass', 'qaiyo-motion' ),
			'dark'  => __( 'Dark glass', 'qaiyo-motion' ),
		);
	}

	/**
	 * When the glass shows: slug => label. The first one is the default.
	 *
	 * @return array<string,string>
	 */
	public function appearances(): array {
		return array(
			'always'   => __( 'Always', 'qaiyo-motion' ),
			'condense' => __( 'Condenses when it scrolls into view', 'qaiyo-motion' ),
			'scroll'   => __( 'Once the page is scrolled (sticky header)', 'qaiyo-motion' ),
		);
	}

	/**
	 * The condition "glass is switched on".
	 *
	 * @return array{string,string,list<string>}
	 */
	public function is_on(): array {
		return array( self::CONTROL, '=', array_keys( $this->presets() ) );
	}

	/**
	 * The Glass controls, in panel order. Add-ons add theirs through the
	 * `qaimo_glass_controls` filter; tab, group and re-render are filled in.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function definitions(): array {
		$on      = $this->is_on();
		$numbers = $this->effects->numbers();
		$site    = $this->settings->get();
		$filter  = 'blur(calc(var(--qaimo-glass-blur, 18px) * var(--qaimo-glass-on, 1))) saturate(var(--qaimo-glass-saturate, 170%))';
		$shown   = $this->appearances();

		$defs = array(
			self::CONTROL    => array(
				'label'       => esc_html__( 'Glass', 'qaiyo-motion' ),
				'type'        => 'select',
				'options'     => array_map( 'esc_html', $this->presets() ),
				'placeholder' => esc_html__( 'None', 'qaiyo-motion' ),
				'description' => esc_html__( 'Frosted glass needs something colourful behind it: a picture, a gradient or moving content. On a plain white page it is barely visible.', 'qaiyo-motion' ),
				// Bricks substitutes the setting value into the first rule only
				// (it overwrites the value it compares with), so exactly one
				// rule depends on the preset and every other one is constant.
				'css'         => array(
					array(
						'property' => 'background-color',
						'value'    => 'var(--qaimo-glass-tint, var(--qaimo-glass-%s))',
					),
					array(
						'property' => '-webkit-backdrop-filter',
						'value'    => $filter,
					),
					array(
						'property' => 'backdrop-filter',
						'value'    => $filter,
					),
					array(
						'property' => 'box-shadow',
						'value'    => 'var(--qaimo-glass-shadow)',
					),
				),
			),
			'qaimoGlassTint' => array(
				'label'       => esc_html__( 'Tint', 'qaiyo-motion' ),
				'type'        => 'color',
				'description' => esc_html__( 'Optional. Pick a see-through colour: lower its opacity in the colour picker so the glass stays clear.', 'qaiyo-motion' ),
				'css'         => array(
					array( 'property' => '--qaimo-glass-tint' ),
				),
				'required'    => $on,
			),
			'qaimoGlassBlur' => array(
				'label'       => esc_html__( 'Blur (px)', 'qaiyo-motion' ),
				'type'        => 'number',
				'units'       => false,
				'min'         => $numbers['qaimoGlassBlur'][0],
				'max'         => $numbers['qaimoGlassBlur'][1],
				'step'        => $numbers['qaimoGlassBlur'][2],
				'placeholder' => $this->format( (float) $site['glass_blur'] ),
				'css'         => array(
					array(
						'property' => '--qaimo-glass-blur',
						'value'    => '%spx',
					),
				),
				'required'    => $on,
			),
			'qaimoGlassShow' => array(
				'label'       => esc_html__( 'Shows', 'qaiyo-motion' ),
				'type'        => 'select',
				'options'     => array_map( 'esc_html', $shown ),
				'placeholder' => esc_html( (string) reset( $shown ) ),
				'required'    => $on,
			),
			'qaimoGlassAt'   => array(
				'label'       => esc_html__( 'After scrolling (px)', 'qaiyo-motion' ),
				'type'        => 'number',
				'units'       => false,
				'min'         => $numbers['qaimoGlassAt'][0],
				'max'         => $numbers['qaimoGlassAt'][1],
				'step'        => $numbers['qaimoGlassAt'][2],
				'placeholder' => $this->format( (float) $site['glass_at'] ),
				'description' => esc_html__( 'Clear at the top of the page, glass once the page has scrolled this far. Make the element sticky in Bricks.', 'qaiyo-motion' ),
				'required'    => array( $on, array( 'qaimoGlassShow', '=', 'scroll' ) ),
			),
			'qaimoGlassLift' => array(
				'label'    => esc_html__( 'Lift on hover', 'qaiyo-motion' ),
				'type'     => 'checkbox',
				'required' => $on,
			),
		);

		/**
		 * Filters the Glass controls (add-ons add theirs here).
		 *
		 * @param array<string,array<string,mixed>> $defs Controls.
		 * @param Glass                             $glass This catalogue.
		 */
		$filtered = apply_filters( 'qaimo_glass_controls', $defs, $this );
		$defs     = is_array( $filtered ) ? $filtered : $defs;

		$out = array();
		foreach ( $defs as $key => $def ) {
			if ( ! is_string( $key ) ) {
				continue;
			}
			$out[ $key ] = array_merge(
				array(
					'tab'      => 'style',
					'group'    => self::GROUP,
					'rerender' => true,
				),
				is_array( $def ) ? $def : array()
			);
		}
		return $out;
	}

	/**
	 * What each Glass setting writes on the element (same spec format as the
	 * Motion settings). Specs marked `standalone` are written even without a
	 * glass surface (a backdrop, for example). Add-ons add theirs through the
	 * `qaimo_glass_attribute_specs` filter.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function specs(): array {
		$specs = array(
			'qaimoGlassShow' => array(
				'type'    => 'choice',
				'attr'    => 'data-qaimo-glass-show',
				'choices' => array( 'condense', 'scroll' ),
			),
			'qaimoGlassAt'   => array(
				'type'   => 'number',
				'attr'   => 'data-qaimo-glass-at',
				'factor' => 1,
			),
			'qaimoGlassLift' => array(
				'type'  => 'flag',
				'attr'  => 'data-qaimo-glass-lift',
				'value' => 'true',
			),
		);

		/**
		 * Filters what each Glass setting writes on the element.
		 *
		 * @param array<string,array<string,mixed>> $specs Specs by setting key.
		 */
		$filtered = apply_filters( 'qaimo_glass_attribute_specs', $specs );
		return is_array( $filtered ) ? $filtered : $specs;
	}

	/**
	 * A number without trailing zeros.
	 *
	 * @param float $value Number.
	 */
	private function format( float $value ): string {
		return rtrim( rtrim( number_format( $value, 2, '.', '' ), '0' ), '.' );
	}
}
