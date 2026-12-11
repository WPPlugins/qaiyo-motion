<?php
/**
 * The "Colour on scroll" control group on layout elements: the page colour
 * flows from one section's background into the next one's as the page
 * scrolls, instead of a hard edge between them.
 *
 * The section's own colours are written by Bricks from the controls' CSS, so
 * the builder and a page without JavaScript simply show each section in its
 * colour. The runtime reads them back and takes the page colour over.
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion\Bricks;

defined( 'ABSPATH' ) || exit;

/**
 * Colour-on-scroll controls and attribute specs.
 */
final class Shift {

	public const GROUP   = 'qaimoShift';
	public const CONTROL = 'qaimoShift';
	public const ATTR    = 'data-qaimo-shift';

	/**
	 * The Bricks elements that get the group (layout elements).
	 *
	 * @return list<string>
	 */
	public function elements(): array {
		return array( 'section', 'container', 'block', 'div' );
	}

	/**
	 * How the colour changes: slug => label. The first one is the default.
	 *
	 * @return array<string,string>
	 */
	public function timings(): array {
		return array(
			'time'   => __( 'Fades when the section reaches the middle of the screen', 'qaiyo-motion' ),
			'scroll' => __( 'Follows the scroll', 'qaiyo-motion' ),
		);
	}

	/**
	 * The controls, in panel order. Add-ons add theirs through the
	 * `qaimo_shift_controls` filter; tab, group and re-render are filled in.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function definitions(): array {
		$on      = array( self::CONTROL, '=', true );
		$timings = $this->timings();

		$defs = array(
			self::CONTROL       => array(
				'label'       => esc_html__( 'Page colour on scroll', 'qaiyo-motion' ),
				'type'        => 'checkbox',
				'description' => esc_html__( 'Tick it on every section that takes part: the page colour then flows from one section into the next while scrolling, instead of a hard edge.', 'qaiyo-motion' ),
			),
			'qaimoShiftBg'      => array(
				'label'       => esc_html__( 'Background colour', 'qaiyo-motion' ),
				'type'        => 'color',
				'description' => esc_html__( "Empty: the section's own background colour.", 'qaiyo-motion' ),
				// The colour goes into a variable for the runtime; the
				// second rule shows it in the builder (and without JavaScript),
				// so on the live page the section keeps its own background until
				// the colour arrives.
				'css'         => array(
					array( 'property' => '--qaimo-shift-bg' ),
					array(
						'selector' => '&:not(html.qaimo-shift-active *)',
						'property' => 'background-color',
						'value'    => 'var(--qaimo-shift-bg)',
					),
				),
				'required'    => $on,
			),
			'qaimoShiftText'    => array(
				'label'       => esc_html__( 'Text colour', 'qaiyo-motion' ),
				'type'        => 'color',
				'description' => esc_html__( 'Changes together with the background. Text with a colour of its own, such as buttons, keeps it; headings have their own setting below.', 'qaiyo-motion' ),
				'css'         => array(
					array( 'property' => '--qaimo-shift-text' ),
					array(
						'selector' => '&:not(html.qaimo-shift-active *)',
						'property' => 'color',
						'value'    => 'var(--qaimo-shift-text)',
					),
				),
				'required'    => $on,
			),
			'qaimoShiftHeading' => array(
				'label'       => esc_html__( 'Heading colour', 'qaiyo-motion' ),
				'type'        => 'color',
				'description' => esc_html__( 'Optional. The headings (H1–H6) in this section take this colour, changing together with the background.', 'qaiyo-motion' ),
				// Bricks writes the colour into the first rule only; the
				// second one is constant and colours the headings in the builder (and
				// without JavaScript); on the live page the runtime takes over.
				'css'         => array(
					array( 'property' => '--qaimo-shift-heading' ),
					array(
						'selector' => ':is(h1, h2, h3, h4, h5, h6):not(html.qaimo-shift-active *)',
						'property' => 'color',
						'value'    => 'var(--qaimo-shift-heading)',
					),
				),
				'required'    => $on,
			),
			'qaimoShiftTiming'  => array(
				'label'       => esc_html__( 'Change', 'qaiyo-motion' ),
				'type'        => 'select',
				'options'     => array_map( 'esc_html', $timings ),
				'placeholder' => esc_html( (string) reset( $timings ) ),
				'description' => esc_html__( 'How the colour arrives when this section comes in.', 'qaiyo-motion' ),
				'required'    => $on,
			),
		);

		/**
		 * Filters the Colour on scroll controls (add-ons add theirs here).
		 *
		 * @param array<string,array<string,mixed>> $defs  Controls.
		 * @param Shift                             $shift This catalogue.
		 */
		$filtered = apply_filters( 'qaimo_shift_controls', $defs, $this );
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
	 * What the settings write besides the switch itself (same spec format as
	 * the Motion settings). Add-ons add theirs through the
	 * `qaimo_shift_attribute_specs` filter.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function specs(): array {
		$specs = array();

		/**
		 * Filters what each Colour on scroll setting writes on the element.
		 *
		 * @param array<string,array<string,mixed>> $specs Specs by setting key.
		 */
		$filtered = apply_filters( 'qaimo_shift_attribute_specs', $specs );
		return is_array( $filtered ) ? $filtered : $specs;
	}
}
