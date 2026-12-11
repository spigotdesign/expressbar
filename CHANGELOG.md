# Changelog

All notable changes to ExpressBar are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.6] - 2026-12-11

### Fixed
- Popups were pushed down by the bar (seen with Popup Maker on MoneyMinder): an open popup sat a bar's height low on phones, with its bottom cut off. The header scan in `exb_find_fixed_headers()` took Popup Maker's overlays for headers, since they are fixed at the top and sit directly in `<body>`. It now skips elements that are hidden (no size) or at least half the window tall, so popup and modal overlays, off-canvas menus and other full-height panels aren't tracked.
- Collapsed, the toggle covered the menu button on phone headers that keep it in the top right corner (on MoneyMinder it sat over the hamburger). After the bar collapses and the page settles, `main.js` looks at what is under the toggle. If it's a link or button, the toggle hangs just below the header holding it and moves with that header as the page scrolls: down with it, and up into the corner once it has scrolled away. It fades in there rather than sliding. With nothing under the corner, as on most desktop headers, the toggle stays where it was. Not used with "Remain at top".

## [1.1.5] - 2026-12-07

### Fixed
- Keyboard users couldn't collapse or reopen the bar. The toggle was an empty `<span>`, which can't take focus. It is now a `<button type="button">` with `aria-controls="expressbar"`, an accessible name ("Announcement bar") and `aria-expanded`, which `main.js` keeps in step with the bar. Enter and Space work because it is a real button. Theme and browser button styles are reset so it looks as before.
- The toggle shows a focus ring when reached by keyboard: a 2px ring in the bar's text colour, drawn inside the toggle so it always sits on the bar's own background.
- The collapsed bar kept its link in the tab order, so keyboard users tabbed onto a link they couldn't see, and screen readers still read it. The closed bar is now `visibility: hidden` as well as out of view. Visibility changes on a delay when closing, so the bar still slides out.
- The bar printed in the footer, so it came last in the tab order and to screen readers although it shows first. It now prints on `wp_body_open`, right after `<body>`, on themes that call it, and falls back to the footer on themes that don't. It prints once either way.

### Changed
- With "reduce motion" set in the visitor's system settings, the bar, page and headers move straight to their place instead of sliding.

## [1.1.4] - 2026-12-07

### Fixed
- The bar and the page could slide at different speeds when the bar opened or closed (reported on MoneyMinder staging). The page, admin bar and headers move by animating `top`, which the browser has to lay out each frame, but the bar slid with a `transform`, which browsers can animate apart from the page. On a heavy page the bar kept its pace while the page fell behind. The bar now animates `top` as well, so every part is computed in the same frame. It still hangs above its `top` with `translateY(-100%)`, so it stays hidden when closed whatever its height. Open, its `top` is `--exb-height`, so its bottom edge meets the top of the page.
- The page offset (`--exb-height`) was only measured on load, on toggle and on window resize, so a bar that changed height while open, from a web font loading late or the countdown switching to the message, overlapped the page or left a gap. A `ResizeObserver` on the bar now keeps it current.
- A fixed header could sit a full bar's height too low, leaving a gap between the bar and the header (reported on MoneyMinder, 2026-12-07). It happened after a resize while the bar was open, when a header that wasn't fixed at the old width became fixed at the new one (Beaver Themer pins its header from 900px up). That header's `top` is `auto`, so the browser reports its place in the page, and the open bar had already pushed the page down. The push was recorded as the header's natural top, and the offset rule added the bar's height on top of it. `exb_find_fixed_headers()` now checks whether a new header's `top` is `auto` and takes off the page's current push before recording it. Headers that set `top` themselves are measured as before.

### Removed
- A rule for an `exb-cover-page` body class that nothing adds.

## [1.1.3] - 2026-12-02

### Fixed
- Logged-in users couldn't see the toggle tab once they collapsed the bar. The tab sat on top of the admin bar with a z-index of 999999, and some plugins raise the admin bar higher: Popup Maker sets it to 2147483647 for logged-in users (seen on MoneyMinder). Logged in, a collapsed bar's tab now hangs just below the admin bar (`--wp-admin--admin-bar--height`), so it shows whatever layer the admin bar is on. Below 600px the admin bar is already moved out of view, so the tab stays at the top there. Logged-out visitors see no change.

### Removed
- The padding that pushed the admin bar's right-hand menu 45px left to make room for the tab. The tab no longer sits on the admin bar.

## [1.1.2] - 2026-12-02

### Fixed
- A fixed header whose `top` is left as `auto` jumped straight to its open position while the page slid down beneath it. Beaver Themer's pinned header is one such header (seen on MoneyMinder). A transition can't animate from `auto`, so while the bar opens or closes, each tracked header now gets its closed position as a number (`--exb-original-top`), and `main.js` applies it before the body class changes. Headers that set `top` themselves, like the Bricks sticky header, animate as before.

## [1.1.1] - 2026-12-02

### Fixed
- The bar deleted itself on page load whenever no stop time was set. `wp_localize_script()` sends every value as a string, so a blank stop time arrived as `"0"`, which JavaScript treats as true; the stop-time check then read it as a stop time in 1970. A countdown with no date had the same problem. Both values are now read as numbers, and 0 means not set. Introduced in 1.1.0.

## [1.1.0] - 2026-12-02

### Added
- Per-page messages. Posts and pages get an ExpressBar box on their edit screen with three choices: the site-wide message, a custom message (with its own link text, URL and new-tab setting), or hiding the bar. A custom message replaces the site-wide message and countdown on that page and shows even if the page's type isn't ticked under "Show ExpressBar on". A blank custom message uses the site-wide text; blank link text means no link. Stored as `_exb_*` post meta.
- A "Page-Specific Messages" list on the settings page, linking to every page that has its own message or hides the bar.
- The bar stays out of the Beaver Builder editor, as it already did for Bricks.
- `uninstall.php` deletes the plugin's settings and per-page meta when it is deleted from the Plugins screen. Deactivating keeps them.
- Plugin header fields for WordPress.org: `Requires at least`, `Requires PHP`, `License` and `Text Domain`.

### Changed
- The collapse cookie is named after the message (`exb-hide-<key>`), so collapsing one message doesn't keep a different message closed on another page, and editing a message opens it again for visitors who had collapsed it. Existing `exb-hide` cookies are ignored; they were session cookies, so they expire when the browser closes.
- The bar's style settings and custom CSS are attached to the stylesheet with `wp_add_inline_style()` instead of a `<style>` block printed inside the bar.
- Settings-page scripts and styles load only on the ExpressBar settings page, not on every admin screen.
- The jQuery cookie, countdown and datetimepicker scripts now declare jQuery as a dependency and load in the footer with their own version numbers. They were passed `true` where the dependency list belongs.
- All settings-page output is escaped at the point it is printed, and every string uses the `expressbar` text domain.
- Generic function names are prefixed (`register_mysettings()` is now `exb_register_settings()`), and the duplicate registration of the message setting is gone.
- Every PHP file exits when loaded directly, and the plugin skips loading if another copy has already loaded.
- readme.txt: rewritten description, five tags, current requirements, and the missing 1.0.6 entry. `package.json` now matches the plugin's version and GPLv3 license, which is the license DW Promobar was released under.
- Only editors and administrators (`edit_others_posts`) see and can save the per-page ExpressBar box. The bar is site-wide chrome that a reviewer won't see in the post body, so authors and contributors don't get it. Change the capability with the `exb_page_capability` filter.
- The settings-page list of page-specific messages shows each page's link text, or "No link".

### Fixed
- Collapsing and then reopening the bar on the same page left it remembered as collapsed, because the toggle compared against the cookie as it was at page load. It now sets or clears the cookie from the bar's state after each click.
- Link URLs with percent-encoded characters (`%20`, `%C3%A9`) were mangled on save. The two link URL settings are now sanitized as URLs, not text.
- Saving the settings page blanked the custom CSS from older versions, because the option was registered but the form has no field for it. It is no longer registered, so saving leaves it alone.
- On a cached page the countdown froze its "time left" at the moment the page was cached, and the bar kept showing after its stop time. The countdown end and stop time are now passed as absolute timestamps and checked against the visitor's clock.
- A sticky header that turns static at smaller widths stayed offset after a resize, pushed down twice. Headers that stop being fixed or sticky are now released, and headers that become fixed while the bar is collapsed are picked up when it reopens. Resize handling waits for the resize to settle.
- An "Allow to close" setting left over from an old version swapped the toggle for a close button that did nothing. The bar always shows the toggle.
- A link with text but no URL printed an `<a>` that reloaded the page. A link now needs both.
- Editing the countdown settings reopened collapsed bars on pages that don't show the countdown.
- WP Rocket's Remove Unused CSS could strip the rules that open the bar and push the page down, because they use classes added after load. They are now safelisted.

### Security
- The settings-page live preview inserted typed text as HTML. It now inserts it as text.
- A password-protected post's custom message no longer shows above its password form; until the password is entered, the post follows the site-wide bar settings.
- The per-page box saves only to the post being edited, not to other posts WordPress saves in the same request (an auto-added menu item, a translation).
- A font-family value with an unclosed quote could swallow the inline CSS after it. Unpaired quotes are removed.
- Links that open in a new tab get `rel="noopener"`.

### Removed
- The unused 200 KB Google Fonts list (`assets/font/gfonts_v2.txt`).
- Commented-out settings for options that were removed in earlier versions.
- A front-end script block that injected header offsets for a `.exb-push-page` class the plugin never adds.

## [1.0.6] - 2026-08-03

### Changed
- The countdown markup and `jquery.countdown.js` are only output when the countdown is turned on. The settings-page preview still renders the markup so the toggle works live.

## [1.0.5] - 2026-07-14

### Fixed
- The bar now animates out when closed. Its `z-index` used to revert to -1 on the first frame of a close, dropping the bar behind the page content so it appeared to vanish instantly while the page offset animated. The z-index now exits on a delay matching the transition speed, so the closing bar stays on top while it slides up.

## [1.0.4] - 2026-07-14

### Fixed
- Fixed/sticky headers no longer drift or stack their offset when the bar is open ("header breaks sometimes"). The JS used to re-measure each header's `top` on every push; a resize burst (window dragging, mobile URL-bar collapse) or a read during the 0.5s transition could capture an already-pushed or mid-animation value as the "original," compounding the offset for the rest of the session. Each header's natural top is now recorded once as `--exb-original-top`, and the offset is computed by a single CSS rule from `--exb-original-top` + `--exb-height`, so it can never accumulate.
- Tracked headers no longer lose their theme's own transitions. The bar's `transition: top !important` was applied permanently, which replaced the theme's transition list and turned scroll-driven header animations (e.g. the Bricks sticky slide-up, which animates `transform`) into instant snaps. The top transition is now applied only for the brief window while the bar itself opens or closes (`.exb-animating`).

### Changed
- Front-end style and script enqueues now pass the plugin version (`1.0.4`) for cache busting; previously they fell back to the WordPress core version, so plugin updates could be masked by cached assets.

## [1.0.3] - 2026-06-26

### Added
- Font Family setting on the options page: enter a font-family stack to control the bar's typeface, with a live preview. Leave it blank to inherit the theme font.

### Changed
- The bar now inherits the active theme's font by default. Previously the font was hardcoded to a Helvetica Neue stack; the new default (`--exb-font-family: inherit`) also serves as the fallback if an optimizer strips the inline styles.

## [1.0.2] - 2026-06-22

### Fixed
- Wait for jQuery before initializing so the bar survives JavaScript optimizers that defer or delay scripts (e.g. WP Rocket "Delay JavaScript Execution"). Previously the script could run before jQuery loaded and fail silently, leaving the toggle button unresponsive.
- Treat the jQuery countdown and cookie plugins as optional, so a missing or late dependency no longer aborts initialization.

### Added
- Register a WP Rocket "Remove Unused CSS" safelist so the bar's styles are not stripped on optimized sites.

### Changed
- Replace the SCSS build pipeline with hand-maintained CSS driven by custom properties.

## [1.0.1] - 2026-06-03

### Security
- Escape all settings-page output (`esc_attr` / `esc_url`) to prevent stored XSS through saved options.
- Sanitize all saved options on write: text fields via `sanitize_text_field`, color fields via `sanitize_hex_color`, and custom CSS via `wp_strip_all_tags`.
- Add a `manage_options` capability check and harden nonce verification on the cookie-reset AJAX handler.
- Use the `manage_options` capability (instead of the `administrator` role name) for the settings menu.

### Added
- Automatic runtime detection of fixed/sticky headers, which are pushed down while the bar is open.

### Changed
- Smooth the transition when pushing fixed headers so it matches the bar open/close speed.

### Fixed
- Account for the optional bar border height when shifting the body and WordPress admin bar.
- Various bug fixes across JavaScript, PHP, and CSS.

## [1.0.0]

### Added
- The first version of ExpressBar.
