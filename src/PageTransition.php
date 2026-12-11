<?php
/**
 * Page transitions: an animated change from one page of the site to the next,
 * like slides in a presentation. Uses the browser's own cross-document View
 * Transitions (no page is loaded differently, nothing else on the site is
 * touched); browsers without them simply change pages as before.
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion;

use Qaiyo\Motion\Bricks\Environment;

defined( 'ABSPATH' ) || exit;

/**
 * Page transitions.
 */
final class PageTransition {

	public const PAGE_GROUP   = 'qaimoPageTransition';
	public const PAGE_SETTING = 'qaimoPt';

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
	 * Hook the style block into <head>.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_style' ) );
		add_filter( 'builder/settings/page/controls_data', array( $this, 'page_controls' ) );
	}

	/**
	 * The "Page transition" group in the Bricks page settings: this page (or
	 * this template, for every page it shows) can switch the transition off.
	 * Add-ons add their own choices through `qaimo_page_transition_page_controls`.
	 *
	 * @param mixed $data Bricks page settings: controls and control groups.
	 * @return mixed
	 */
	public function page_controls( $data ) {
		if ( ! is_array( $data ) || ! is_array( $data['controls'] ?? null ) || ! is_array( $data['controlGroups'] ?? null ) ) {
			return $data;
		}
		$data['controlGroups'][ self::PAGE_GROUP ] = array(
			'title'      => esc_html__( 'Page transition', 'qaiyo-motion' ),
			'fullAccess' => true,
		);

		$controls = array(
			self::PAGE_SETTING => array(
				'label'       => esc_html__( 'Page transition on this page', 'qaiyo-motion' ),
				'type'        => 'select',
				'options'     => array( 'off' => esc_html__( 'Off on this page', 'qaiyo-motion' ) ),
				'placeholder' => esc_html__( 'The site default', 'qaiyo-motion' ),
				'description' => esc_html__( 'Off: changing to or from this page happens at once, for example on a checkout or a form. On a template it applies to every page the template shows. The site default is set under Qaiyo Motion → Page transitions.', 'qaiyo-motion' ),
			),
		);

		/**
		 * Filters the page transition controls of the Bricks page settings.
		 *
		 * @param array<string,array<string,mixed>> $controls Controls.
		 */
		$filtered = apply_filters( 'qaimo_page_transition_page_controls', $controls );
		$controls = is_array( $filtered ) ? $filtered : $controls;

		foreach ( $controls as $key => $control ) {
			if ( is_string( $key ) && is_array( $control ) ) {
				$data['controls'][ $key ] = array_merge( $control, array( 'group' => self::PAGE_GROUP ) );
			}
		}
		return $data;
	}

	/**
	 * A setting of the page being shown (Bricks' page settings; on a page
	 * shown through a template, the template's), '' when not set.
	 *
	 * @param string $key Setting key.
	 */
	public static function page_value( string $key ): string {
		if ( ! class_exists( 'Bricks\Database' ) || ! property_exists( 'Bricks\Database', 'page_data' ) ) {
			return '';
		}
		$data     = \Bricks\Database::$page_data;
		$settings = is_array( $data ) ? ( $data['settings'] ?? null ) : null;
		$value    = is_array( $settings ) ? ( $settings[ $key ] ?? '' ) : '';
		return is_string( $value ) || is_int( $value ) || is_float( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * Transition styles usable on this site: slug => label. Add-ons add
	 * theirs (with their CSS through `qaimo_page_transition_css`).
	 *
	 * @return array<string,string>
	 */
	public static function styles(): array {
		$styles = array(
			'fade'  => __( 'Fade', 'qaiyo-motion' ),
			'slide' => __( 'Slide', 'qaiyo-motion' ),
		);

		/**
		 * Filters the page transition styles.
		 *
		 * @param array<string,string> $styles Slug => label.
		 */
		$filtered = apply_filters( 'qaimo_page_transition_styles', $styles );
		if ( ! is_array( $filtered ) ) {
			return $styles;
		}
		$clean = array();
		foreach ( $filtered as $slug => $label ) {
			if ( is_string( $slug ) && preg_match( '/^[a-z][a-z0-9-]*$/', $slug ) && is_string( $label ) ) {
				$clean[ $slug ] = $label;
			}
		}
		return $clean;
	}

	/**
	 * Add the transition's rules to <head> on the front end, as an inline
	 * style of its own (no file).
	 *
	 * @return void
	 */
	public function enqueue_style() {
		if ( 'frontend' !== $this->environment->context() ) {
			return;
		}
		$css = $this->css();
		if ( '' !== $css ) {
			wp_register_style( 'qaimo-page-transition', false, array(), QAIMO_VERSION );
			wp_enqueue_style( 'qaimo-page-transition' );
			wp_add_inline_style( 'qaimo-page-transition', $css );
		}
	}

	/**
	 * The CSS for the chosen style, or '' when page transitions are off.
	 * Everything sits behind "no reduced motion": with it, pages simply change.
	 */
	public function css(): string {
		$current = $this->settings->get();
		$style   = (string) $current['pt_style'];
		// This page's own choice: off, or (with an add-on) a style of its own.
		$own = self::page_value( self::PAGE_SETTING );
		if ( 'off' === $own ) {
			return '';
		}
		if ( isset( self::styles()[ $own ] ) ) {
			$style = $own;
		}
		if ( 'none' === $style || ! isset( self::styles()[ $style ] ) ) {
			return '';
		}

		$rules = array(
			'@view-transition{navigation:auto}',
			'::view-transition-group(*){animation-duration:var(--qaimo-pt-duration,.5s);animation-timing-function:var(--qaimo-ease-soft,cubic-bezier(.16,1,.3,1))}',
			// The admin bar never moves.
			'#wpadminbar{view-transition-name:qaimo-adminbar}',
			'::view-transition-group(qaimo-adminbar),::view-transition-old(qaimo-adminbar),::view-transition-new(qaimo-adminbar){animation:none}',
		);
		if ( '1' === $current['pt_header'] ) {
			// The site header stays in place while the page changes under it.
			$rules[] = '#brx-header{view-transition-name:qaimo-header}';
			$rules[] = '::view-transition-group(qaimo-header),::view-transition-old(qaimo-header),::view-transition-new(qaimo-header){animation:none}';
			$rules[] = '::view-transition-old(qaimo-header){display:none}';
		}

		$own     = array(
			'fade'  => '::view-transition-old(root){animation:var(--qaimo-pt-duration,.5s) ease both qaimo-pt-fade-out}'
				. '::view-transition-new(root){animation:var(--qaimo-pt-duration,.5s) ease both qaimo-pt-fade-in}'
				. '@keyframes qaimo-pt-fade-out{to{opacity:0}}@keyframes qaimo-pt-fade-in{from{opacity:0}}',
			'slide' => '::view-transition-old(root){animation:var(--qaimo-pt-duration,.5s) var(--qaimo-ease-soft,cubic-bezier(.16,1,.3,1)) both qaimo-pt-slide-out}'
				. '::view-transition-new(root){animation:var(--qaimo-pt-duration,.5s) var(--qaimo-ease-soft,cubic-bezier(.16,1,.3,1)) both qaimo-pt-slide-in}'
				. '@keyframes qaimo-pt-slide-out{to{transform:translateX(-100%)}}@keyframes qaimo-pt-slide-in{from{transform:translateX(100%)}}',
		);
		$rules[] = $own[ $style ] ?? '';

		/**
		 * Filters the page transition CSS, so an add-on adds the rules of its
		 * own styles (and anything else, such as the way back).
		 *
		 * @param string $css   CSS so far (inside the "no reduced motion" query).
		 * @param string $style Chosen style slug.
		 */
		$filtered = apply_filters( 'qaimo_page_transition_css', implode( '', $rules ), $style );
		$css      = is_string( $filtered ) ? $filtered : implode( '', $rules );

		// A style block must never be closed early by a filter's string.
		$css = str_ireplace( '</style', '', $css );
		return '@media (prefers-reduced-motion:no-preference){' . $css . '}';
	}
}
