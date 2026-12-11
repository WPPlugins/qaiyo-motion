<?php
/**
 * What the separate Qaiyo Motion Pro add-on offers, for the one card on the
 * settings screen that describes it. This plugin contains none of its code;
 * the add-on, once active, says so through the `qaimo_pro_active` filter and
 * the card makes way for its effects.
 *
 * @package qaiyo-motion
 */

namespace Qaiyo\Motion\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * The Pro add-on's description.
 */
final class ProAddOn {

	/**
	 * Whether the Pro add-on is active.
	 */
	public static function is_active(): bool {
		return true === apply_filters( 'qaimo_pro_active', false );
	}

	/**
	 * One product page per plugin, without a "-pro" suffix.
	 */
	public static function upgrade_url(): string {
		return 'https://qaiyo-plugins.com/qaiyo-motion/';
	}

	/**
	 * What Pro adds, in display order.
	 *
	 * @return list<array{id:string,title:string,text:string}>
	 */
	public static function features(): array {
		return array(
			array(
				'id'    => 'clip',
				'title' => __( 'Clip reveal', 'qaiyo-motion' ),
				'text'  => __( 'The frame of an image opens from any side – or as a circle, a diamond or a diagonal wipe – while the picture settles from a slight zoom. No layout shift.', 'qaiyo-motion' ),
			),
			array(
				'id'    => 'parallax',
				'title' => __( 'Parallax in frame', 'qaiyo-motion' ),
				'text'  => __( 'Pictures drift gently inside their own frame while the page scrolls: smooth, gap-free, and resting exactly as designed at the centre of the screen.', 'qaiyo-motion' ),
			),
			array(
				'id'    => 'split',
				'title' => __( 'Words and letters', 'qaiyo-motion' ),
				'text'  => __( 'Headlines rise word by word or letter by letter instead of line by line, with links, formatting and accessibility intact.', 'qaiyo-motion' ),
			),
			array(
				'id'    => 'sequence',
				'title' => __( 'Sequence', 'qaiyo-motion' ),
				'text'  => __( 'Give separate elements an order number and they enter one after the other – headline, subline, button – with no delays to work out by hand.', 'qaiyo-motion' ),
			),
			array(
				'id'    => 'expand',
				'title' => __( 'Expand with picture and video', 'qaiyo-motion' ),
				'text'  => __( 'Expand on scroll for the whole section, picture and video backgrounds included – and a section that holds still on screen while it opens.', 'qaiyo-motion' ),
			),
			array(
				'id'    => 'window',
				'title' => __( 'Image or video window', 'qaiyo-motion' ),
				'text'  => __( 'An image or a video beside the text turns out to be a window: as you scroll it opens to the whole section and shows the rest of the picture, while the section holds still.', 'qaiyo-motion' ),
			),
			array(
				'id'    => 'liquid',
				'title' => __( 'Liquid glass', 'qaiyo-motion' ),
				'text'  => __( 'Light that follows the pointer or glints while scrolling, a gentle tilt, and an edge that bends the background like a thick lens.', 'qaiyo-motion' ),
			),
			array(
				'id'    => 'backdrop',
				'title' => __( 'Living backdrop', 'qaiyo-motion' ),
				'text'  => __( 'Soft colours drift slowly behind a section, so the glass on top of it stays alive even when nobody scrolls.', 'qaiyo-motion' ),
			),
			array(
				'id'    => 'shift',
				'title' => __( 'Colour on scroll with gradients', 'qaiyo-motion' ),
				'text'  => __( 'The page colour flows from section to section as a gradient, links and buttons change colour with it, and the site header takes the colour of the section on screen.', 'qaiyo-motion' ),
			),
			array(
				'id'    => 'pointer',
				'title' => __( 'Pointer depth', 'qaiyo-motion' ),
				'text'  => __( 'Follows the pointer with more control: the picture moves with the mouse or against it, sideways or up and down only, the content floats in front of it, and it drifts on scroll too.', 'qaiyo-motion' ),
			),
			array(
				'id'    => 'transitions',
				'title' => __( 'Page transitions, more ways', 'qaiyo-motion' ),
				'text'  => __( 'Push up, zoom, curtain and circle transitions, the way back plays in reverse, and an element such as a hero image glides into its place on the next page.', 'qaiyo-motion' ),
			),
			array(
				'id'    => 'lit',
				'title' => __( 'Text lights up, your way', 'qaiyo-motion' ),
				'text'  => __( 'Text lights up with more control: how dim it starts, letter by letter or line by line, a highlight colour on the words just arriving, and the section holds still until the whole text is lit.', 'qaiyo-motion' ),
			),
			array(
				'id'    => 'frost',
				'title' => __( 'Glass background, directed', 'qaiyo-motion' ),
				'text'  => __( 'Glass background with more control: the glass covers only the side where the text is, the section holds still while it frosts, and the content arrives together with the glass.', 'qaiyo-motion' ),
			),
			array(
				'id'    => 'fog',
				'title' => __( 'Edge fog', 'qaiyo-motion' ),
				'text'  => __( 'The content blurs and fades into the page colour at the bottom edge of the screen (and under the header, if you like), and comes into focus as it scrolls in. Light and dark pages alike.', 'qaiyo-motion' ),
			),
		);
	}
}
