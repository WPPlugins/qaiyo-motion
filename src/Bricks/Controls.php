<?php
/**
 * The "Motion" control group on every Bricks element.
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion\Bricks;

use Qaiyo\Motion\Effects;
use Qaiyo\Motion\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Bricks controls.
 */
final class Controls {

	public const GROUP          = 'qaimo';
	public const CONTROL_EFFECT = 'qaimoEffect';
	public const CONTROL_PLAY   = 'qaimoPlay';

	/**
	 * Effect registry.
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
	 * @param Effects    $effects  Effect registry.
	 * @param Settings   $settings Site defaults.
	 * @param Glass|null $glass    The Glass group (built from the other two when null).
	 * @param Shift|null $shift    The Colour on scroll group (a default one when null).
	 */
	public function __construct( Effects $effects, Settings $settings, ?Glass $glass = null, ?Shift $shift = null ) {
		$this->effects  = $effects;
		$this->settings = $settings;
		$this->glass    = $glass ?? new Glass( $effects, $settings );
		$this->shift    = $shift ?? new Shift();
	}

	/**
	 * Bricks registers its own elements on init (10) and third parties on init
	 * (11 and later), so we subscribe after all of them.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'subscribe' ), 9999 );
	}

	/**
	 * Bricks fires the control filters per element name with no wildcard, so
	 * subscribe once for every registered element.
	 *
	 * @return void
	 */
	public function subscribe() {
		foreach ( $this->element_names() as $name ) {
			add_filter( "bricks/elements/{$name}/control_groups", array( $this, 'control_groups' ) );
			add_filter( "bricks/elements/{$name}/controls", array( $this, 'controls' ) );
		}
		foreach ( array_intersect( $this->element_names(), $this->shift->elements() ) as $name ) {
			add_filter( "bricks/elements/{$name}/control_groups", array( $this, 'shift_groups' ) );
			add_filter( "bricks/elements/{$name}/controls", array( $this, 'shift_controls' ) );
		}
	}

	/**
	 * Add the "Colour on scroll" group (layout elements only).
	 *
	 * @param mixed $groups Control groups.
	 * @return mixed
	 */
	public function shift_groups( $groups ) {
		if ( ! is_array( $groups ) ) {
			return $groups;
		}
		$groups[ Shift::GROUP ] = array(
			'title' => esc_html__( 'Colour on scroll', 'qaiyo-motion' ),
			'tab'   => 'style',
		);
		return $groups;
	}

	/**
	 * Add the Colour on scroll controls (layout elements only).
	 *
	 * @param mixed $controls Controls.
	 * @return mixed
	 */
	public function shift_controls( $controls ) {
		return is_array( $controls ) ? array_merge( $controls, $this->shift->definitions() ) : $controls;
	}

	/**
	 * Names of the registered Bricks elements.
	 *
	 * @return list<string>
	 */
	public function element_names(): array {
		if ( ! class_exists( '\Bricks\Elements' ) || ! is_array( \Bricks\Elements::$elements ) ) {
			return array();
		}
		return array_values( array_filter( array_keys( \Bricks\Elements::$elements ), 'is_string' ) );
	}

	/**
	 * Add the "Motion" and "Glass" groups to the Style tab.
	 *
	 * @param mixed $groups Control groups.
	 * @return mixed
	 */
	public function control_groups( $groups ) {
		if ( ! is_array( $groups ) ) {
			return $groups;
		}

		$groups[ self::GROUP ]  = array(
			'title' => esc_html__( 'Motion', 'qaiyo-motion' ),
			'tab'   => 'style',
		);
		$groups[ Glass::GROUP ] = array(
			'title' => esc_html__( 'Glass', 'qaiyo-motion' ),
			'tab'   => 'style',
		);

		return $groups;
	}

	/**
	 * Add the Motion and Glass controls.
	 *
	 * @param mixed $controls Controls.
	 * @return mixed
	 */
	public function controls( $controls ) {
		if ( ! is_array( $controls ) ) {
			return $controls;
		}

		return array_merge( $controls, $this->definitions(), $this->glass->definitions() );
	}

	/**
	 * The condition "the effect is one of these".
	 *
	 * Bricks reads a single condition as a flat triple and several as a list
	 * of triples; a list holding just one triple is not evaluated.
	 *
	 * @param array<int,string> $slugs Effect slugs.
	 * @return array{string,string,string|array<int,string>}
	 */
	private function effect_in( array $slugs ): array {
		return array( self::CONTROL_EFFECT, '=', 1 === count( $slugs ) ? $slugs[0] : $slugs );
	}

	/**
	 * The Motion controls, in panel order. Each setting shows only for the
	 * effects that use it (see Effects::catalog()). Add-ons add their
	 * controls through the `qaimo_controls` filter.
	 *
	 * Every control re-renders the element: PHP-rendered elements then get
	 * fresh attributes; Vue-rendered ones keep their DOM, which is why the
	 * builder script reads the settings, not the attributes.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function definitions(): array {
		$entrance  = $this->effect_in( $this->effects->using( 'entrance' ) );
		$on_scroll = array( $entrance, array( 'qaimoTrigger', '!=', 'load' ) );
		$numbers   = $this->effects->numbers();
		$site      = $this->settings->get();
		$easings   = $this->effects->easings();

		// Placeholders show what an empty field falls back to: the site default.
		$fallback = array(
			'qaimoDistance' => (float) $site['distance'],
			'qaimoStep'     => (float) $site['step'],
			'qaimoOffset'   => (float) $site['offset'],
		);

		$defs = array(
			self::CONTROL_EFFECT => array(
				'label'       => esc_html__( 'Effect', 'qaiyo-motion' ),
				'type'        => 'select',
				'options'     => $this->labels( $this->effects->options() ),
				'placeholder' => esc_html__( 'None', 'qaiyo-motion' ),
			),
		);

		$defs += array(
			self::CONTROL_PLAY => array(
				'label'    => esc_html__( 'Play', 'qaiyo-motion' ),
				'type'     => 'apply',
				'reload'   => false,
				'required' => $this->effect_in( array_values( array_unique( array_merge( $this->effects->using( 'entrance' ), $this->effects->using( 'play' ) ) ) ) ),
			),
			'qaimoTrigger'     => array(
				'label'       => esc_html__( 'Start', 'qaiyo-motion' ),
				'type'        => 'select',
				'options'     => $this->labels( $this->effects->triggers() ),
				'placeholder' => esc_html( $this->first( $this->effects->triggers() ) ),
				'required'    => $entrance,
			),
			'qaimoDirection'   => array(
				'label'       => esc_html__( 'Direction', 'qaiyo-motion' ),
				'type'        => 'select',
				'options'     => $this->labels( $this->effects->directions() ),
				'placeholder' => esc_html( $this->first( $this->effects->directions() ) ),
				'required'    => $this->effect_in( $this->effects->using( 'direction' ) ),
			),
			'qaimoDuration'    => array_merge(
				$this->number( esc_html__( 'Duration (s)', 'qaiyo-motion' ), $numbers['qaimoDuration'], $entrance ),
				array( 'placeholder' => esc_html__( 'Default', 'qaiyo-motion' ) )
			),
			'qaimoDelay'       => $this->number( esc_html__( 'Delay (ms)', 'qaiyo-motion' ), $numbers['qaimoDelay'], $entrance ),
			'qaimoStep'        => $this->number( esc_html__( 'Delay between lines (ms)', 'qaiyo-motion' ), $numbers['qaimoStep'], $this->effect_in( $this->effects->using( 'step' ) ), $fallback['qaimoStep'] ),
			'qaimoDistance'    => $this->number( esc_html__( 'Distance (px)', 'qaiyo-motion' ), $numbers['qaimoDistance'], $this->effect_in( $this->effects->using( 'distance' ) ), $fallback['qaimoDistance'] ),
			'qaimoEase'        => array(
				'label'       => esc_html__( 'Easing', 'qaiyo-motion' ),
				'type'        => 'select',
				'options'     => $this->labels( $easings ),
				'placeholder' => esc_html( $easings[ (string) $site['ease'] ] ?? $this->first( $easings ) ),
				'required'    => $entrance,
			),
			'qaimoOffset'      => $this->number(
				esc_html__( 'Start point (% from the bottom)', 'qaiyo-motion' ),
				$numbers['qaimoOffset'],
				$on_scroll,
				$fallback['qaimoOffset']
			),
			'qaimoRepeat'      => array(
				'label'    => esc_html__( 'Play every time it scrolls into view', 'qaiyo-motion' ),
				'type'     => 'checkbox',
				'required' => $on_scroll,
			),
			'qaimoMobileOff'   => array(
				'label'       => esc_html__( 'Turn off on phones', 'qaiyo-motion' ),
				'type'        => 'checkbox',
				'description' => esc_html__( 'Below 768 px wide the element simply shows, without motion.', 'qaiyo-motion' ),
				'required'    => $entrance,
			),
		);

		$expand = array( 'qaimoEffect', '=', 'expand' );
		$defs  += array(
			'qaimoExpandMode'  => array(
				'label'       => esc_html__( 'Direction', 'qaiyo-motion' ),
				'type'        => 'select',
				'options'     => array(
					'grow'   => esc_html__( 'Grows to full width', 'qaiyo-motion' ),
					'shrink' => esc_html__( 'Shrinks into a card', 'qaiyo-motion' ),
				),
				'placeholder' => esc_html__( 'Grows to full width', 'qaiyo-motion' ),
				'required'    => $expand,
			),
			'qaimoInset'       => array(
				'label'       => esc_html__( 'Card inset at each side (px)', 'qaiyo-motion' ),
				'type'        => 'number',
				'units'       => false,
				'min'         => 0,
				'max'         => 400,
				'step'        => 4,
				'placeholder' => esc_html__( 'Content width', 'qaiyo-motion' ),
				'description' => esc_html__( 'Empty: the card is as wide as the content inside (its first child, such as the container) plus the side padding of this element, with at least 16 px at each side.', 'qaiyo-motion' ),
				'required'    => $expand,
			),
			'qaimoRadius'      => array(
				'label'       => esc_html__( 'Card corner radius (px)', 'qaiyo-motion' ),
				'type'        => 'number',
				'units'       => false,
				'min'         => 0,
				'max'         => 80,
				'step'        => 1,
				'placeholder' => '32',
				'required'    => $expand,
			),
			'qaimoFrom'        => array(
				'label'       => esc_html__( 'Starts when the top reaches (% of the screen)', 'qaiyo-motion' ),
				'type'        => 'number',
				'units'       => false,
				'min'         => 10,
				'max'         => 100,
				'step'        => 5,
				'placeholder' => '90',
				'required'    => $expand,
			),
			'qaimoTo'          => array(
				'label'       => esc_html__( 'Finished when the top reaches (% of the screen)', 'qaiyo-motion' ),
				'type'        => 'number',
				'units'       => false,
				'min'         => 0,
				'max'         => 90,
				'step'        => 5,
				'placeholder' => '20',
				'description' => esc_html__( 'Measured from the top of the screen: 90 is near the bottom, 0 the very top.', 'qaiyo-motion' ),
				'required'    => $expand,
			),
			'qaimoExpandSmall' => array(
				'label'       => esc_html__( 'Also on screens under 1024 px', 'qaiyo-motion' ),
				'type'        => 'checkbox',
				'description' => esc_html__( 'Off by default: on tablets and phones the section simply shows at full width.', 'qaiyo-motion' ),
				'required'    => $expand,
			),
			'qaimoExpandInfo'  => array(
				'type'     => 'info',
				'content'  => esc_html__( 'Put it on a section with a background colour: the colour opens from a rounded card to full width as the page scrolls, and scrolling back plays it backwards. The layout never shifts. Picture and video backgrounds stay as they are.', 'qaiyo-motion' ),
				'required' => $expand,
			),
		);

		$pointer = array( 'qaimoEffect', '=', 'pointer' );
		$defs   += array(
			'qaimoPointer'     => array(
				'label'       => esc_html__( 'Strength (%)', 'qaiyo-motion' ),
				'type'        => 'number',
				'units'       => false,
				'min'         => 2,
				'max'         => 20,
				'step'        => 1,
				'placeholder' => '6',
				'description' => esc_html__( 'How much bigger the picture is than its frame: that is how far it can move.', 'qaiyo-motion' ),
				'required'    => $pointer,
			),
			'qaimoFollow'      => array(
				'label'       => esc_html__( 'Follows the mouse', 'qaiyo-motion' ),
				'type'        => 'select',
				'options'     => array(
					'quick' => esc_html__( 'Quickly', 'qaiyo-motion' ),
					'slow'  => esc_html__( 'Very softly', 'qaiyo-motion' ),
				),
				'placeholder' => esc_html__( 'Softly', 'qaiyo-motion' ),
				'required'    => $pointer,
			),
			'qaimoPointerInfo' => array(
				'type'     => 'info',
				'content'  => esc_html__( 'The picture moves inside its own frame as the mouse moves, a little the other way, so it seems to have depth; the layout never shifts. On a section or container with a background image only the background moves; on any other element, such as an image, the whole element moves in its frame. On touch screens and with reduced motion it rests where you designed it, as it does in the builder.', 'qaiyo-motion' ),
				'required' => $pointer,
			),
		);
		$lit     = array( 'qaimoEffect', '=', 'lit' );
		$defs   += array(
			'qaimoLitInfo' => array(
				'type'     => 'info',
				'content'  => esc_html__( 'Put it on a heading or a text. The text is there from the start, dimmed; as the page scrolls it lights up word by word to its full colour, and scrolling back dims it again. The layout never shifts, and it works on phones too. The dimmed text is never fainter than the WCAG AA contrast allows (4.5:1, or 3:1 for large text), measured against the background behind it. With reduced motion, and in the builder, the text is simply fully lit.', 'qaiyo-motion' ),
				'required' => $lit,
			),
		);
		$frost   = array( 'qaimoEffect', '=', 'frost' );
		$defs   += array(
			'qaimoFrostColor' => array(
				'label'       => esc_html__( 'Glass colour', 'qaiyo-motion' ),
				'type'        => 'color',
				'description' => esc_html__( 'Empty: black, for light text. Pick white for dark text.', 'qaiyo-motion' ),
				'css'         => array(
					array( 'property' => '--qaimo-frost-color' ),
				),
				'required'    => $frost,
			),
			'qaimoFrost'      => array(
				'label'       => esc_html__( 'Strength (%)', 'qaiyo-motion' ),
				'type'        => 'number',
				'units'       => false,
				'min'         => 0,
				'max'         => 100,
				'step'        => 5,
				'placeholder' => '55',
				'description' => esc_html__( 'How much of the glass colour covers the picture. 55 % black keeps white text readable on any picture.', 'qaiyo-motion' ),
				'css'         => array(
					array( 'property' => '--qaimo-frost-strength' ),
				),
				'required'    => $frost,
			),
			'qaimoFrostBlur'  => array(
				'label'       => esc_html__( 'Blur (px)', 'qaiyo-motion' ),
				'type'        => 'number',
				'units'       => false,
				'min'         => 0,
				'max'         => 40,
				'step'        => 1,
				'placeholder' => '18',
				'css'         => array(
					array(
						'property' => '--qaimo-frost-blur',
						'value'    => '%spx',
					),
				),
				'required'    => $frost,
			),
			'qaimoFrostInfo'  => array(
				'type'     => 'info',
				'content'  => esc_html__( 'Put it on a section or container with a background image or video. The picture arrives sharp; as the page scrolls a sheet of glass comes over it, blurring and tinting it so the text on top is easy to read. Scrolling back clears it again, and the layout never shifts. With reduced motion, and in the builder, the glass is simply there.', 'qaiyo-motion' ),
				'required' => $frost,
			),
		);
		/**
		 * Filters the Motion controls (add-ons add theirs here). Each control
		 * is a Bricks control definition; tab, group and re-render are filled in.
		 *
		 * @param array<string,array<string,mixed>> $defs    Controls.
		 * @param Effects                           $effects Effect catalogue.
		 */
		$filtered = apply_filters( 'qaimo_controls', $defs, $this->effects );
		$defs     = is_array( $filtered ) ? $filtered : $defs;

		foreach ( $defs as $key => $def ) {
			$defs[ $key ] = array_merge(
				array(
					'tab'      => 'style',
					'group'    => self::GROUP,
					'rerender' => true,
				),
				is_array( $def ) ? $def : array()
			);
		}

		return $defs;
	}

	/**
	 * A number control.
	 *
	 * @param string                                 $label    Escaped label.
	 * @param array{0:float,1:float,2:float,3:float} $limits   Min, max, step, default.
	 * @param array<mixed>                           $required Bricks visibility condition(s).
	 * @param float|null                             $fallback Placeholder value; the limit default when null.
	 * @return array<string,mixed>
	 */
	private function number( string $label, array $limits, array $required, ?float $fallback = null ): array {
		return array(
			'label'       => $label,
			'type'        => 'number',
			'units'       => false,
			'min'         => $limits[0],
			'max'         => $limits[1],
			'step'        => $limits[2],
			'placeholder' => rtrim( rtrim( number_format( $fallback ?? $limits[3], 2, '.', '' ), '0' ), '.' ),
			'required'    => $required,
		);
	}

	/**
	 * Escape option labels.
	 *
	 * @param array<string,string> $options Slug => label.
	 * @return array<string,string>
	 */
	private function labels( array $options ): array {
		return array_map( 'esc_html', $options );
	}

	/**
	 * The first (default) label of an option list.
	 *
	 * @param array<string,string> $options Slug => label.
	 */
	private function first( array $options ): string {
		$first = reset( $options );
		return false === $first ? '' : $first;
	}
}
