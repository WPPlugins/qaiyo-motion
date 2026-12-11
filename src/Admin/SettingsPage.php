<?php
/**
 * Qaiyo Motion → site defaults (Settings API, posts to options.php).
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion\Admin;

use Qaiyo\Motion\Assets;
use Qaiyo\Motion\Effects;
use Qaiyo\Motion\PageTransition;
use Qaiyo\Motion\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The settings screen.
 */
final class SettingsPage {

	public const SLUG  = 'qaiyo-motion';
	public const GROUP = 'qaimo_settings_group';
	public const CAP   = 'manage_options';

	/**
	 * The Qaiyo plugins' shared menu slot. Whichever Qaiyo plugin draws the
	 * "Qaiyo plugins" group gathers its members from the
	 * `qaiyo_brand_menu_slugs` filter; this plugin only joins it (it styles
	 * nothing in the admin menu itself).
	 */
	private const MENU_POSITION = 25.99;

	/**
	 * Effect registry.
	 *
	 * @var Effects
	 */
	private Effects $effects;

	/**
	 * Site defaults.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Admin page hook suffix.
	 *
	 * @var string
	 */
	private string $hook = '';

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
	 * Hook the screen.
	 */
	public function register(): void {
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'update_option_' . Settings::OPTION, array( $this->settings, 'flush' ) );
		add_filter( 'plugin_action_links_' . QAIMO_BASENAME, array( $this, 'action_links' ) );
		add_filter( 'qaiyo_brand_menu_slugs', array( $this, 'brand_slugs' ) );
	}

	/**
	 * Register the option with the Settings API (capability and nonce are
	 * checked by options.php).
	 *
	 * @return void
	 */
	public function register_setting() {
		register_setting(
			self::GROUP,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => $this->settings->defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize callback: "Reset to defaults" wins over the submitted fields.
	 *
	 * @param mixed $input Submitted value.
	 * @return array<string,float|string>
	 */
	public function sanitize( $input ): array {
		if ( is_array( $input ) && ! empty( $input['reset'] ) ) {
			return $this->settings->defaults();
		}
		return $this->settings->sanitize( $input );
	}

	/**
	 * Add the top-level menu.
	 *
	 * @return void
	 */
	public function menu() {
		$hook       = add_menu_page(
			__( 'Qaiyo Motion', 'qaiyo-motion' ),
			__( 'Qaiyo Motion', 'qaiyo-motion' ),
			self::CAP,
			self::SLUG,
			array( $this, 'render' ),
			'dashicons-controls-play',
			self::MENU_POSITION
		);
		$this->hook = $hook;
	}

	/**
	 * Join the shared "Qaiyo plugins" menu group.
	 *
	 * @param mixed $slugs Menu slugs of the Qaiyo plugins.
	 * @return mixed
	 */
	public function brand_slugs( $slugs ) {
		if ( ! is_array( $slugs ) ) {
			return $slugs;
		}
		$slugs[] = self::SLUG;
		return array_values( array_unique( array_filter( $slugs, 'is_string' ) ) );
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param mixed $links Action links.
	 * @return mixed
	 */
	public function action_links( $links ) {
		if ( ! is_array( $links ) ) {
			return $links;
		}
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ), esc_html__( 'Settings', 'qaiyo-motion' ) )
		);
		return $links;
	}

	/**
	 * Settings screen assets, including the motion runtime for the preview.
	 *
	 * @param mixed $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue( $hook_suffix ) {
		if ( '' === $this->hook || $hook_suffix !== $this->hook ) {
			return;
		}
		wp_enqueue_style( 'qaimo-admin', QAIMO_PLUGIN_URL . 'assets/css/admin.css', array( 'dashicons' ), Assets::version( 'assets/css/admin.css' ) );
		wp_enqueue_style( 'qaimo-motion', QAIMO_PLUGIN_URL . 'assets/css/motion.css', array(), Assets::version( 'assets/css/motion.css' ) );
		wp_enqueue_script( 'qaimo-motion', QAIMO_PLUGIN_URL . 'assets/js/motion.js', array(), Assets::version( 'assets/js/motion.js' ), array( 'in_footer' => true ) );
		wp_enqueue_script( 'qaimo-admin', QAIMO_PLUGIN_URL . 'assets/js/admin.js', array(), Assets::version( 'assets/js/admin.js' ), array( 'in_footer' => true ) );
		wp_enqueue_script( 'qaimo-admin-preview', QAIMO_PLUGIN_URL . 'assets/js/admin-preview.js', array( 'qaimo-motion' ), Assets::version( 'assets/js/admin-preview.js' ), array( 'in_footer' => true ) );

		/** This action is documented in src/Assets.php. */
		do_action( 'qaimo_enqueue', 'settings' );
	}

	/**
	 * Render the screen.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'qaiyo-motion' ) );
		}

		View::output(
			'settings',
			array(
				'qaimo_cards'         => $this->cards(),
				'qaimo_samples'       => $this->samples(),
				'qaimo_pro_active'    => ProAddOn::is_active(),
				'qaimo_pro_features'  => ProAddOn::features(),
				'qaimo_upgrade_url'   => ProAddOn::upgrade_url(),
				'qaimo_settings'      => $this->settings->get(),
				'qaimo_defaults'      => $this->settings->defaults(),
				'qaimo_limits'        => $this->effects->numbers(),
				'qaimo_easings'       => $this->effects->easings(),
				'qaimo_option'        => Settings::OPTION,
				'qaimo_group'         => self::GROUP,
				'qaimo_greeting_name' => View::greeting_name(),
				'qaimo_showcase'      => Showcase::items(),
				'qaimo_groups'        => Showcase::groups(),
				'qaimo_pt_styles'     => PageTransition::styles(),
			)
		);
	}

	/**
	 * The settings cards: title, icon and numeric fields (key => label, limit
	 * key, unit, help). Add-ons add cards and fields through the filter.
	 *
	 * @return list<array{title:string,icon:string,fields:array<string,array{0:string,1:string,2:string,3:string}>}>
	 */
	private function cards(): array {
		$cards = array(
			array(
				'title'  => __( 'Reveal', 'qaiyo-motion' ),
				'icon'   => 'dashicons-visibility',
				'fields' => array(
					'reveal_duration' => array( __( 'Duration', 'qaiyo-motion' ), 'qaimoDuration', __( 'seconds', 'qaiyo-motion' ), '' ),
					'distance'        => array( __( 'Distance', 'qaiyo-motion' ), 'qaimoDistance', __( 'pixels', 'qaiyo-motion' ), __( 'How far the element travels into place.', 'qaiyo-motion' ) ),
				),
			),
			array(
				'title'  => __( 'Text lines', 'qaiyo-motion' ),
				'icon'   => 'dashicons-editor-alignleft',
				'fields' => array(
					'lines_duration' => array( __( 'Duration', 'qaiyo-motion' ), 'qaimoDuration', __( 'seconds', 'qaiyo-motion' ), '' ),
				),
			),
			array(
				'title'  => __( 'Glass', 'qaiyo-motion' ),
				'icon'   => 'dashicons-format-gallery',
				'fields' => array(
					'glass_blur' => array( __( 'Blur', 'qaiyo-motion' ), 'qaimoGlassBlur', __( 'pixels', 'qaiyo-motion' ), __( 'How strongly the glass blurs what is behind it. Subtle: 12–24.', 'qaiyo-motion' ) ),
					'glass_at'   => array( __( 'Glass after scrolling', 'qaiyo-motion' ), 'qaimoGlassAt', __( 'pixels', 'qaiyo-motion' ), __( 'For glass set to show once the page is scrolled, such as a sticky header.', 'qaiyo-motion' ) ),
				),
			),
			array(
				'title'  => __( 'All effects', 'qaiyo-motion' ),
				'icon'   => 'dashicons-admin-settings',
				'fields' => array(
					'step'         => array( __( 'Delay between lines and items', 'qaiyo-motion' ), 'qaimoStep', __( 'milliseconds', 'qaiyo-motion' ), __( 'For Text lines and Stagger children. The whole cascade is capped at 0.8 seconds, so long paragraphs and lists never drag.', 'qaiyo-motion' ) ),
					'offset'       => array( __( 'Start point', 'qaiyo-motion' ), 'qaimoOffset', __( '% from the bottom of the screen', 'qaiyo-motion' ), __( 'The effect starts once the element is this far above the bottom edge.', 'qaiyo-motion' ) ),
					'load_opacity' => array( __( 'Visibility at the start of page-load effects', 'qaiyo-motion' ), 'qaimoLoadOpacity', __( '% visible', 'qaiyo-motion' ), __( 'For Reveal and Stagger children set to start when the page loads. A little visibility from the first moment makes search engines count a hero as loaded straight away (Largest Contentful Paint); 0 starts fully transparent.', 'qaiyo-motion' ) ),
				),
			),
		);

		/**
		 * Filters the settings cards.
		 *
		 * @param array<int,array<string,mixed>> $cards Cards.
		 */
		$filtered = apply_filters( 'qaimo_settings_cards', $cards );
		if ( ! is_array( $filtered ) ) {
			return $cards;
		}

		// A filter may return anything: keep only well-formed cards and fields.
		$clean = array();
		foreach ( $filtered as $card ) {
			if ( ! is_array( $card ) || ! is_string( $card['title'] ?? null ) || ! is_string( $card['icon'] ?? null ) || ! is_array( $card['fields'] ?? null ) ) {
				continue;
			}
			$fields = array();
			foreach ( $card['fields'] as $key => $field ) {
				if ( is_string( $key ) && is_array( $field ) && is_string( $field[0] ?? null ) && is_string( $field[1] ?? null ) && is_string( $field[2] ?? null ) && is_string( $field[3] ?? null ) ) {
					$fields[ $key ] = array( $field[0], $field[1], $field[2], $field[3] );
				}
			}
			$clean[] = array(
				'title'  => $card['title'],
				'icon'   => $card['icon'],
				'fields' => $fields,
			);
		}
		return $clean;
	}

	/**
	 * The preview samples: effect slug, label and the kind of sample markup
	 * (box, text, list, image). Add-ons add theirs through the filter.
	 *
	 * @return list<array{effect:string,label:string,kind:string}>
	 */
	private function samples(): array {
		$samples = array(
			array(
				'effect' => 'reveal',
				'label'  => __( 'Reveal', 'qaiyo-motion' ),
				'kind'   => 'box',
			),
			array(
				'effect' => 'stagger',
				'label'  => __( 'Stagger children', 'qaiyo-motion' ),
				'kind'   => 'list',
			),
			array(
				'effect' => 'lines',
				'label'  => __( 'Text lines', 'qaiyo-motion' ),
				'kind'   => 'text',
			),
		);

		/**
		 * Filters the preview samples.
		 *
		 * @param list<array{effect:string,label:string,kind:string}> $samples Samples.
		 */
		$filtered = apply_filters( 'qaimo_preview_samples', $samples );
		if ( ! is_array( $filtered ) ) {
			return $samples;
		}

		$clean = array();
		foreach ( $filtered as $sample ) {
			if ( is_array( $sample ) && is_string( $sample['effect'] ?? null ) && is_string( $sample['label'] ?? null ) && is_string( $sample['kind'] ?? null ) ) {
				$clean[] = array(
					'effect' => $sample['effect'],
					'label'  => $sample['label'],
					'kind'   => $sample['kind'],
				);
			}
		}
		return $clean;
	}
}
