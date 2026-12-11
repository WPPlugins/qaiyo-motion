<?php
/**
 * The effect catalogue of the settings screen: every effect, free and Pro,
 * with its group, a short description, where it is in Bricks and the kind of
 * animated sample it shows.
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Effect catalogue.
 */
final class Showcase {

	/**
	 * Groups: slug => label, in display order.
	 *
	 * @return array<string,string>
	 */
	public static function groups(): array {
		return array(
			'appear'  => __( 'Appear', 'qaiyo-motion' ),
			'scroll'  => __( 'Scroll', 'qaiyo-motion' ),
			'pointer' => __( 'Mouse', 'qaiyo-motion' ),
			'glass'   => __( 'Glass and colour', 'qaiyo-motion' ),
			'page'    => __( 'Pages', 'qaiyo-motion' ),
		);
	}

	/**
	 * The catalogue: the free effects, then, while the Pro add-on is active,
	 * what it adds. Without it Pro is only described, in one separate card.
	 *
	 * @return list<array{id:string,group:string,tier:string,title:string,text:string,where:string,demo:string,browsers:string}>
	 */
	public static function items(): array {
		// Where a browser cannot do something, the element simply shows as
		// designed; these notes say which browsers (and from which version).
		$transitions = __( 'Chrome and Edge 126+, Safari 18.2+ (on iPhone and iPad every browser from iOS 18.2). Firefox: pages change at once, without the animation.', 'qaiyo-motion' );
		$blur        = __( 'Chrome 111+, Safari 16.2+, Firefox 113+. Older browsers show a plainer, more solid colour instead.', 'qaiyo-motion' );
		$notes       = array(
			'frost'           => $blur,
			'glass'           => __( 'Blur: Chrome 76+, Safari 9+, Firefox 103+. Without it the glass turns almost solid, so the text stays readable.', 'qaiyo-motion' ),
			'shift'           => __( 'The smooth fade: Chrome 85+, Safari 16.4+, Firefox 128+. Older browsers change the colour at once.', 'qaiyo-motion' ),
			'pointer'         => __( 'With a mouse only: on phones and tablets the picture rests where you designed it.', 'qaiyo-motion' ),
			'transitions'     => $transitions,
			'pro-transitions' => $transitions,
			'pro-frost'       => $blur,
			'pro-pointer'     => __( 'With a mouse only: on phones and tablets the picture rests where you designed it.', 'qaiyo-motion' ),
			'pro-liquid'      => __( 'The liquid edge: Chrome, Edge and other Chromium browsers only. Elsewhere the glass stays frosted.', 'qaiyo-motion' ),
			'pro-shift'       => __( 'Gradients and the smooth fade: Chrome 111+, Safari 16.4+, Firefox 128+. Older browsers change the colour at once.', 'qaiyo-motion' ),
			'pro-lit'         => __( 'Highlight colour: Chrome 111+, Safari 16.2+, Firefox 113+. Holding the section: Chrome 105+, Safari 15.4+, Firefox 121+.', 'qaiyo-motion' ),
			'pro-fog'         => __( 'Blur: Chrome 76+, Safari 9+, Firefox 103+; the colour fade: Chrome 111+, Safari 16.2+, Firefox 113+. Older browsers show the page without the fog.', 'qaiyo-motion' ),
			'pro-window'      => __( 'Holding the section: Chrome 105+, Safari 15.4+, Firefox 121+. Older browsers let the section move on.', 'qaiyo-motion' ),
		);
		$style       = __( 'Style', 'qaiyo-motion' );
		$motion      = implode( ' → ', array( $style, __( 'Motion', 'qaiyo-motion' ), __( 'Effect', 'qaiyo-motion' ) ) );
		$at          = static function ( string $effect ) use ( $motion ): string {
			return $motion . ': ' . $effect;
		};
		$glass       = implode( ' → ', array( $style, __( 'Glass', 'qaiyo-motion' ) ) );
		$colour      = implode( ' → ', array( $style, __( 'Colour on scroll', 'qaiyo-motion' ) ) );
		$pages       = implode( ' → ', array( 'Qaiyo Motion', __( 'Page transitions', 'qaiyo-motion' ) ) );

		$free = array(
			array( 'reveal', 'appear', __( 'Reveal', 'qaiyo-motion' ), __( 'Elements rise and fade into place as they scroll into view.', 'qaiyo-motion' ), $at( __( 'Reveal', 'qaiyo-motion' ) ) ),
			array( 'lines', 'appear', __( 'Text lines', 'qaiyo-motion' ), __( 'Headings and text rise line by line from behind an invisible mask.', 'qaiyo-motion' ), $at( __( 'Text lines', 'qaiyo-motion' ) ) ),
			array( 'stagger', 'appear', __( 'Stagger children', 'qaiyo-motion' ), __( 'The items of a list or a grid arrive one after the other.', 'qaiyo-motion' ), $at( __( 'Stagger children', 'qaiyo-motion' ) ) ),
			array( 'expand', 'scroll', __( 'Expand on scroll', 'qaiyo-motion' ), __( 'A section’s colour opens from a rounded card to full width as the page scrolls.', 'qaiyo-motion' ), $at( __( 'Expand on scroll', 'qaiyo-motion' ) ) ),
			array( 'frost', 'scroll', __( 'Glass background', 'qaiyo-motion' ), __( 'A sheet of glass comes over a background picture as the page scrolls, so the text on top reads well.', 'qaiyo-motion' ), $at( __( 'Glass background', 'qaiyo-motion' ) ) ),
			array( 'lit', 'scroll', __( 'Text lights up', 'qaiyo-motion' ), __( 'Dimmed text lights up word by word with the scroll, never below the WCAG AA contrast.', 'qaiyo-motion' ), $at( __( 'Text lights up', 'qaiyo-motion' ) ) ),
			array( 'pointer', 'pointer', __( 'Follows the pointer', 'qaiyo-motion' ), __( 'A background picture moves gently inside its frame with the mouse.', 'qaiyo-motion' ), $at( __( 'Follows the pointer', 'qaiyo-motion' ) ) ),
			array( 'glass', 'glass', __( 'Glass', 'qaiyo-motion' ), __( 'A frosted-glass surface on any element: always, as it scrolls into view, or once the page is scrolled.', 'qaiyo-motion' ), $glass ),
			array( 'shift', 'glass', __( 'Colour on scroll', 'qaiyo-motion' ), __( 'The whole page takes the colour of the section on screen and flows into the next one.', 'qaiyo-motion' ), $colour ),
			array( 'transitions', 'page', __( 'Page transitions', 'qaiyo-motion' ), __( 'An animated change from one page of the site to the next, like slides in a presentation.', 'qaiyo-motion' ), $pages ),
		);

		// Where each Pro feature lives, and its group.
		$pro_at = array(
			'clip'        => array( 'appear', $at( __( 'Clip reveal', 'qaiyo-motion' ) ) ),
			'split'       => array( 'appear', $at( __( 'Text lines', 'qaiyo-motion' ) ) ),
			'sequence'    => array( 'appear', implode( ' → ', array( $style, __( 'Motion', 'qaiyo-motion' ) ) ) ),
			'parallax'    => array( 'scroll', $at( __( 'Parallax in frame', 'qaiyo-motion' ) ) ),
			'expand'      => array( 'scroll', $at( __( 'Expand on scroll', 'qaiyo-motion' ) ) ),
			'window'      => array( 'scroll', $at( __( 'Image or video window', 'qaiyo-motion' ) ) ),
			'frost'       => array( 'scroll', $at( __( 'Glass background', 'qaiyo-motion' ) ) ),
			'lit'         => array( 'scroll', $at( __( 'Text lights up', 'qaiyo-motion' ) ) ),
			'pointer'     => array( 'pointer', $at( __( 'Follows the pointer', 'qaiyo-motion' ) ) ),
			'liquid'      => array( 'glass', $glass ),
			'backdrop'    => array( 'glass', $glass ),
			'shift'       => array( 'glass', $colour ),
			'transitions' => array( 'page', $pages ),
			'fog'         => array( 'glass', implode( ' → ', array( 'Qaiyo Motion', __( 'Defaults', 'qaiyo-motion' ), __( 'Edge fog', 'qaiyo-motion' ) ) ) ),
		);

		$items = array();
		foreach ( $free as $row ) {
			$items[] = array(
				'id'       => $row[0],
				'group'    => $row[1],
				'tier'     => 'free',
				'title'    => $row[2],
				'text'     => $row[3],
				'where'    => $row[4],
				'demo'     => $row[0],
				'browsers' => $notes[ $row[0] ] ?? '',
			);
		}
		if ( ! ProAddOn::is_active() ) {
			return $items;
		}
		foreach ( ProAddOn::features() as $feature ) {
			$place   = $pro_at[ $feature['id'] ] ?? array( 'appear', $motion );
			$items[] = array(
				'id'       => 'pro-' . $feature['id'],
				'group'    => $place[0],
				'tier'     => 'pro',
				'title'    => $feature['title'],
				'text'     => $feature['text'],
				'where'    => $place[1],
				'demo'     => 'pro-' . $feature['id'],
				'browsers' => $notes[ 'pro-' . $feature['id'] ] ?? '',
			);
		}
		return $items;
	}
}
