=== Qaiyo Motion ===
Contributors: qaiyo
Tags: bricks, animation, motion, scroll, reveal
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Subtle, well-tuned motion effects for any Bricks Builder element, set with a few clicks. No animation library, no layout shift.

== Description ==

Qaiyo Motion adds a "Motion" panel to every Bricks Builder element: headings, images, sections, containers and third-party elements alike. Pick an effect from a list, and the element moves in gently as it scrolls into view.

* **Clickable, not code.** Everything is set from the Bricks panel. You never write CSS, class names or attributes.
* **Works on what you already have.** No new elements to learn; the effects sit on top of your existing layout, global classes and query loops.
* **Quality first.** Respects "reduce motion", keeps every element visible without JavaScript, and animates only transform, opacity and clip-path, so there is no layout shift.
* **No animation library.** Small vanilla JavaScript and CSS, nothing loaded from a CDN.
* **Cache and optimiser friendly.** WP Rocket's delayed JavaScript and Cloudflare Rocket Loader are handled automatically.

= Reveal =

The element fades in and glides into place. Every setting is a click in the Motion group:

* **Start:** when it scrolls into view, or when the page loads (for hero sections).
* **Direction:** up, down, left or right.
* **Duration, delay, distance:** number fields with sensible limits; leave them empty for the tuned defaults.
* **Easing:** soft finish, smooth in and out, or standard.
* **Start point:** how far above the bottom of the screen it starts.
* **Play every time it scrolls into view**, or just once.
* **Turn off on phones.**
* **Play button** to preview it in the builder; the canvas otherwise shows the finished state, so you can design undisturbed.

= Text lines =

A heading or paragraph rises line by line from behind an invisible mask. The lines are measured in the browser right before they move, so they are always correct, after the web font has loaded and at any screen width.

* **Delay between lines** in milliseconds (the whole cascade is capped, so long paragraphs never drag).
* The same start, duration, delay, easing, start point, repeat and phone settings as Reveal; settings that do not apply (direction, distance) are hidden.
* **Accessible:** the text is never duplicated or hidden from screen readers; links stay real, focusable links, and keep their underline. After a play-once animation the original markup is put back exactly.
* **No jump:** the words end exactly where they stand without the effect.

= Stagger children =

Put it on a container – a card row, a grid, a query loop – and its items rise one after the other. Items with motion of their own are left alone, and the whole cascade is capped so long lists never drag.

= Expand on scroll =

Put it on a section with a background colour: the colour starts as a rounded card the width of the content inside and opens to full width as the page scrolls – or shrinks into a card. Tied to the scroll, so scrolling back plays it backwards; the layout never shifts.

* Start and end points (where the top of the section is on the screen), card inset and corner radius are settings.
* Off below 1024 px unless you switch it on; reduced motion shows the section as designed.
* The builder Play button runs it once.

= Page transitions =

Under Qaiyo Motion → Page transitions pick how the site changes from one page to the next, like slides in a presentation: fade or slide, with a duration. The Bricks header can stay in place while the page changes under it. It uses the browser's own page transitions (Chrome and Edge 126+, Safari 18.2+ – on iPhone and iPad every browser from iOS 18.2 – and Chrome on Android 126+): nothing else on the site is loaded differently, browsers without them (Firefox for now) simply change pages as before, and with reduced motion pages always change at once. A page – or a Bricks template, for every page it shows – can switch the transition off in Bricks: Page settings → Page transition.

= Text lights up =

Put it on a heading or a text. The text is there from the start, dimmed; as the page scrolls it lights up word by word to its full colour, and scrolling back dims it again. Links and bold parts stay what they were, the layout never shifts, and it works on phones too.

The dimmed text is never fainter than the WCAG AA contrast allows: the plugin measures the text colour against the background behind it and keeps 4.5:1 (3:1 for large text). Over a picture, where that cannot be measured, it keeps a safe 60 %. With reduced motion, without JavaScript and in the builder the text is simply fully lit.

= Glass background =

Put it on a section or container with a background image or video. The picture arrives sharp; as the page scrolls, a sheet of glass comes over it – blurred and tinted – so the text on top is easy to read. Scrolling back clears it again. You set the glass colour, its strength and the blur; the layout never shifts, and with reduced motion, without JavaScript and in the builder the glass is simply there.

= Follows the pointer =

The picture moves gently inside its own frame as the mouse moves – a little the other way, so it seems to have depth. Put it on a hero section or container with a background image (only the background moves, the content stays put) or on an image (the whole image moves in its frame). The layout never shifts.

* **Strength:** how much bigger the picture is than its frame, so how far it can move (6 % by default).
* **Follows the mouse:** softly, quickly or very softly.
* It only enlarges once the mouse first moves, and settles back to the centre when the mouse leaves the window.
* Touch screens, reduced motion and the builder show it as designed.

= Glass =

A **Glass** group sits next to Motion on the Style tab: frosted glass on any element, set with clicks.

* **Light or dark glass**, an optional **tint** (any see-through colour) and the **blur** strength. The builder canvas updates as you click.
* **Shows:** always; **condenses** when it scrolls into view (the glass forms from nothing while the element settles into place); or **once the page is scrolled**, for a sticky header that is clear at the top and turns to glass further down.
* **Lift on hover.**
* **Safe:** visitors who ask for less transparency get a solid surface, browsers without backdrop blur get an almost solid one, and nothing is hidden without JavaScript.

Glass needs something colourful behind it – a picture, a gradient or moving content.

= Colour on scroll =

A **Colour on scroll** group on sections, containers, blocks and divs: tick **Page colour on scroll** on the sections that take part, and the page colour flows from one section into the next instead of a hard edge – from a white section into a black one, then into blue.

* **Background, text and heading colour** per section, or simply the section's own Bricks background colour. Text without a colour of its own changes together with the background; headings follow the heading colour.
* **Change:** fades when the section reaches the middle of the screen, or follows the scroll (scrolling back runs it backwards).
* Where no ticked section is at the middle of the screen, the page keeps its own colour – so a single ticked section fades in and out of the rest of the page.
* Works next to a Motion effect on the same section. The builder and pages without JavaScript show each section in its own colour; reduced motion changes the colour without fading.

= Qaiyo Motion Pro =

Qaiyo Motion Pro is a separate add-on, sold on qaiyo-plugins.com. It is not needed for anything described above, and this plugin contains none of its code. Installed next to this plugin, it adds more effects – Clip reveal, Parallax in frame, word-by-word and letter-by-letter text, Sequence, an image or video window, liquid glass, gradients for Colour on scroll, more page transition styles and Edge fog among them. The settings screen lists them in one card with a link to the add-on.

= Site-wide defaults =

**Qaiyo Motion** in the admin menu sets the defaults for the whole site: duration of each effect, distance, delay between lines, easing and start point. An element uses them whenever its own field is empty; a value set on the element always wins. A live preview plays the effects with the values in the form before you save, and one click resets everything to the tuned defaults.

= Translations =

The plugin is fully translatable; translations are provided through translate.wordpress.org.

= Requirements =

* The [Bricks Builder](https://bricksbuilder.io/) theme, version 2.0 or newer. Without Bricks the plugin shows a notice and does nothing else.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate it. Bricks Builder must be the active theme.
3. Open any page in Bricks, select an element and find the **Motion** group on the Style tab.

== Frequently Asked Questions ==

= Does it work without Bricks? =

No. It is built for Bricks Builder only. Without Bricks it shows an admin notice and stays inactive.

= Where do I set the defaults? =

In the admin menu under **Qaiyo Motion**. Values set on an element in Bricks always override them.

= Will my content disappear if JavaScript is blocked or delayed? =

No. Elements are only hidden for their entrance after a small marker confirms that JavaScript runs, and if the effect script has not started within three seconds everything is shown as normal.

= Does it slow my site down? =

The front end gets one small stylesheet and one small deferred script, with no external requests. Nothing is loaded in wp-admin.

= Does it connect to any external service? =

No. The plugin sends no data anywhere and loads nothing from other sites; links to qaiyo-plugins.com on its settings screen only open when you click them.

== Changelog ==

= 1.0.0 =
* First release: Reveal, Text lines, Stagger children, Expand on scroll, Text lights up, Glass background and Follows the pointer in the Bricks Motion group; the Glass and Colour on scroll groups; page transitions (site-wide and per page); site-wide defaults with a live preview; an effect catalogue that says which browsers each effect needs.
