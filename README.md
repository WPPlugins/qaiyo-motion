# Qaiyo Motion

> Subtle, well-tuned motion effects for any Bricks Builder element, set with a few clicks. No animation library, no layout shift.

![WordPress](https://img.shields.io/badge/WordPress-6.5%2B-21759b) ![PHP](https://img.shields.io/badge/PHP-8.0%2B-777bb4) ![Bricks](https://img.shields.io/badge/Bricks-2.0%2B-ffd64f) ![License](https://img.shields.io/badge/License-GPL--2.0--or--later-blue) ![Version](https://img.shields.io/badge/version-1.0.0-informational)

**Website:** [qaiyo-plugins.com](https://qaiyo-plugins.com) · **Support:** info@qaiyo-plugins.com

## Why this plugin

Bricks Interactions is a general event engine; add-ons such as Next Bricks ship separate showcase elements. Qaiyo Motion fills the gap between them: **one layer on top of the elements you already use**, with a few restrained presets and a quality guarantee (reduced motion, visible without JavaScript, zero layout shift, builder preview).

Everything is clickable. Users never write CSS, class names or attributes.

## Status

| Milestone | Content | State |
| --- | --- | --- |
| M0 | Bricks integration proof | done |
| M1 | Plugin foundation | 0.1.0 |
| M2 | Reveal + builder Play button | 0.2.0 |
| M3 | Text lines | 0.3.0 |
| M4 | Site-wide defaults, translations | 0.4.0 |
| M5 | Clip reveal, Stagger children, Parallax in frame | 0.5.0 |
| M6 | Free / Pro split: Pro add-on with clip shapes, parallax, words/letters, sequence | 0.6.0 (+ Pro) |
| M7 | Glass: frosted surface, condense, glass header, lift; Pro moving light, tilt, liquid edge, living backdrop | 0.7.0 (+ Pro) |
| M8 | Expand on scroll (free: colour card → full width; Pro: whole section incl. picture/video, hold); builder Play for scroll-driven effects | 0.7.0 (+ Pro) |
| M9 | Pro Image or video window (an image or local video opens onto the whole section, optional hold) | 0.7.0 (+ Pro) |
| M10 | Colour on scroll (free: page colour flows between sections, fade or scroll-linked; Pro: gradient, link/button accent, header) | 0.8.0 (+ Pro) |
| M15 | Page transitions (free: fade, slide, duration, header kept in place; Pro: push up, zoom, curtain, circle, the way back reversed, an element glides to the next page) + redesigned settings screen (tabs, effect catalogue with animated samples) | **0.12.0** (+ Pro) |
| M14 | Text lights up (free: dimmed text lights up word by word with the scroll, WCAG AA contrast floor; Pro: dimness, letters or lines, highlight colour, hold) | **0.11.0** (+ Pro) |
| M13 | Glass background (free: a sheet of glass – blur and tint – comes over the background image or video with the scroll; Pro: one side only, hold, content arrives with the glass) | **0.10.0** (+ Pro) |
| M12 | Follows the pointer (free: background or image moves in its frame with the mouse; Pro: direction, one axis, content in front, drift on scroll) | **0.9.0** (+ Pro) |

## How it works

| Piece | What it does |
| --- | --- |
| `Bricks\Controls` | Adds a **Motion** group to the Style tab of every registered element (`bricks/elements/{name}/control_groups` + `/controls`, subscribed per element on `init` 9999). |
| `Bricks\Glass` | The **Glass** group. The surface (tint, blur, highlight) comes from the controls' own `css` definitions, so Bricks writes it live on the canvas and through global classes. Bricks substitutes the setting into the first `css` rule only (it overwrites the value it compares with), so exactly one rule per control depends on the value. |
| `Bricks\Attributes` | Writes the `data-qaimo-*` attributes on the element root via `bricks/element/set_root_attributes`. Each setting is resolved on its own: the element's value, else its global classes in class order. Defaults are left out. |
| `Assets` | Inline head marker (`html.qaimo-js`, 3 s failsafe), `motion.css` + deferred `motion.js` on the front end and the builder canvas (+ `builder.js`); only `builder-panel.js` (the Play button) in the builder's outer panel; nothing in wp-admin. |
| `Admin\Notice` | Warns when Bricks is missing or older than 2.0; the plugin then stays inactive. |
| `Settings` / `Admin\SettingsPage` | Site-wide defaults in the `qaimo_settings` option (Settings API, clamped to the element limits), printed as a `:root` rule after `motion.css` only when they differ from the shipped tokens. Live preview, reset. |

### Optimiser compatibility

* **WP Rocket** – the marker and `motion.js` are added to `rocket_delay_js_exclusions`.
* **Cloudflare Rocket Loader** – both carry `data-cfasync="false"`.
* If anything still delays the runtime, the failsafe removes `qaimo-js` and the page renders unanimated.

## Free and Pro

| | Free (this plugin) | Pro add-on (`qaiyo-motion-pro`) |
| --- | --- | --- |
| Effects | Reveal, Text lines, Stagger children, Expand on scroll (colour), Follows the pointer, Glass background, Text lights up | Clip reveal (frame, circle, diamond, diagonal), Parallax in frame, Image or video window; Expand on scroll for the whole section (picture, video) and held |
| Text | By line | By word and by letter |
| Timing | Delay, per-effect duration, easing, start point, repeat | Sequence (order numbers) |
| Builder | Motion group, Play button | Pro controls and Play with their unsaved settings |
| Glass | Light or dark glass, tint, blur, condenses on scroll, glass after scrolling (sticky header), lift on hover | Moving light (pointer or scrolling glint), tilt, liquid edge (Chromium), living backdrop |
| Follows the pointer | Background image or image moves in its frame against the mouse; strength, smoothness | With the mouse, one axis only, content floats in front, drift on scroll |
| Page transitions | Fade or slide between pages, duration, Bricks header kept in place (browser View Transitions) | Push up, zoom, curtain, circle; the way back plays in reverse; an element glides into its place on the next page |
| Text lights up | Dimmed text lights up word by word with the scroll; never below WCAG AA contrast | Dimness (20–90 %), letter by letter or line by line, highlight colour, hold the section |
| Glass background | Glass (blur + tint) comes over the background image or video with the scroll; colour, strength, blur | One side only (left, right, bottom), hold the section, content arrives with the glass |
| Colour on scroll | Page colour flows between sections (fade at the middle or follows the scroll), text and heading colour along | Gradient page colour with direction, link and button accent, header follows the colour |
| Site defaults | Duration, distance, step, start point, easing, glass blur, glass header distance | + clip duration, parallax strength, sequence step |

The free plugin contains no Pro code and shows no locked entries: the add-on registers its effects through the catalogue filter with an active licence (Qaiyo SDK); and starts only with a free plugin of at least the version it names (`MIN_FREE_VERSION`). Without a licence nothing is removed: elements keep their Pro settings and are shown without those effects. Without the add-on the settings screen describes Pro in one card with a link.

## Extension points

| Hook | Kind | Purpose |
| --- | --- | --- |
| `qaimo_loaded` | action | The plugin runs with a supported Bricks; add-ons start here. |
| `qaimo_enqueue( $context )` | action | After the plugin's assets: `frontend`, `canvas`, `builder` (outer panel) or `settings`. |
| `qaimo_effects_catalog` | filter | Effect catalogue: label and what each effect uses (add-ons register their effects here). |
| `qaimo_pro_active` | filter | Whether Pro is active (hides the Pro card; shows the add-on's effects in the catalogue). |
| `qaimo_controls` | filter | Bricks controls of the Motion group. |
| `qaimo_attribute_specs` / `qaimo_number_limits` | filter | What each setting writes on the element, and numeric limits. |
| `qaimo_glass_controls` / `qaimo_glass_attribute_specs` | filter | Glass controls, and what they write (`standalone` specs write without a glass surface). |
| `qaimo_shift_controls` / `qaimo_shift_attribute_specs` | filter | Colour on scroll controls, and what they write while the switch is on. |
| `qaimo_setting_specs` / `qaimo_settings_cards` / `qaimo_preview_samples` | filter | Site defaults, their cards and the preview samples on the settings screen. |
| `window.qaimo.register( name, def )` / `.filter( fn )` / `.refresh()` / `.api` | JS | Effect registry, setting filters and shared helpers. `api.modes` holds the text modes. |
| `qaimo_page_transition_styles` / `qaimo_page_transition_css` | PHP filter | Page transitions: add styles (slug => label) and their CSS (inside the reduced-motion guard). |
| `qaimo.api.lit.units` / `.progress` | JS | Text lights up hooks: `units(el, s)` returns `{ units, index, soft }` (or `null` for words), `progress(el, s, box, vh)` an add-on's own progress or `null`. |
| `qaimo.api.frost.progress` | JS | Glass background hook: `progress(el, s, box, vh)` returns an add-on's own progress (unclamped) or `null`. |
| `qaimo.api.pointer.room / .offset / .frame / .rest` | JS | Follows the pointer hooks: extra headroom, an added offset (e.g. a scroll drift), a per-frame callback and its undo. |
| `window.qaimoPanelExtensions`, `window.qaimoAdminPreview` | JS | Builder Play settings and settings-screen preview adjustments. |

## Developer reference

| Hook / attribute | Type | Notes |
| --- | --- | --- |
| `data-qaimo-effect` | HTML attribute | `reveal`, `lines`, `clip`, `stagger`, `parallax`, `pointer`, `expand`, `window` |
| `--qaimo-lit-p` / `--qaimo-lit-i` / `--qaimo-lit-dim` / `--qaimo-lit-soft` | CSS variable | Text lights up: position along the text, a unit's number, opacity of the dimmed text (kept above the WCAG AA floor by the runtime), units a unit takes to light up. |
| `--qaimo-frost-color` / `--qaimo-frost-strength` / `--qaimo-frost-blur` / `--qaimo-frost-k` | CSS variable | Glass background: glass colour (default black), strength 0–100 (default 55), blur (default 18px), and the runtime's progress 0–1 (unset: fully there). |
| `data-qaimo-pointer` / `data-qaimo-follow` | HTML attribute | Follows the pointer: extra size in % (2–20, default 6) / `quick`, `slow` (default: soft) |
| `data-qaimo-with` / `-axis` / `-front` / `-drift` | HTML attribute | Pro: `with` the mouse / `x` or `y` only / content in front in % / `on` = drift on scroll |
| `data-qaimo-strength` / `data-qaimo-small` | HTML attribute | Parallax zoom in % (4–30) / `on` = also under 1024 px |
| `data-qaimo-step` | HTML attribute | ms between lines or items (`lines`, `stagger`; cascade capped at 800 ms) |
| `data-qaimo-trigger` | HTML attribute | `load` (default: scroll into view) |
| `data-qaimo-direction` | HTML attribute | `down`, `left`, `right` (default: `up`) |
| `data-qaimo-ease` | HTML attribute | `smooth`, `standard` (default: `soft`) |
| `data-qaimo-duration` / `-delay` | HTML attribute | milliseconds |
| `data-qaimo-distance` | HTML attribute | pixels |
| `data-qaimo-offset` | HTML attribute | percent of the viewport height from the bottom |
| `data-qaimo-repeat` / `data-qaimo-mobile` | HTML attribute | `true` / `off` |
| `window.qaimo.play( el, settings? )` | JS | Replays an element from its start state (used by the builder Play button). |
| `html.qaimo-js` | class | Set by the head marker; gates every hidden start state. |
| `html.qaimo-ready` | class | Set by `motion.js` when it runs. |
| `html.qaimo-builder` | class | Builder canvas only. |
| `.qaimo-split`, `.qaimo-w > .qaimo-wi` | classes | Text lines while split: the element, each word's mask and its moving part. |

## Translations

English source; Hungarian, German, French, Spanish, Japanese, Portuguese (pt_PT), Italian, Russian, Turkish and Polish catalogues are built in the dev-tools folder (`languages/build-translations.py`, fails on any missing string or placeholder) and ship in the full ZIP. The WordPress.org package carries only the `.pot`.

## Installation

* **ZIP:** Plugins → Add New → Upload, then activate.
* **From source:** clone into `wp-content/plugins/qaiyo-motion`.
* **Requires:** WordPress 6.5+, PHP 8.0+, Bricks Builder 2.0+ as the active theme.

## Standards & security

* WordPress Coding Standards, PHPStan level 10 (0 errors, no ignores), PHPUnit + Brain Monkey.
* Every output escaped; no remote requests; no third-party code.

## Development

Development tooling lives in the sibling folder `qaiyo-motion-dev-tools/` (this folder ships to WordPress.org as-is):

```
composer test      # PHPUnit
composer analyse   # PHPStan level 10
phpcs              # WPCS (phpcs.xml.dist)
```

## License

GPL-2.0-or-later. © Qaiyo
