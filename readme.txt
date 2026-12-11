=== ExpressBar ===
Contributors: Spigot Design, DesignWall
Tags: notification bar, announcement bar, top bar, countdown, promotion
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.6
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

A message bar for the top of your site, with an optional link and countdown, that moves sticky headers down instead of covering them.

== Description ==

ExpressBar adds a message bar to the top of your site. Show an announcement with an optional link or button, or count down to a date and switch to your message when the countdown ends.

* Start and stop the bar on a schedule.
* Show it everywhere, or only on the front page, archives, tag pages, single posts or single pages.
* Give any post or page its own message, or hide the bar there, from a box on its edit screen.
* Hide it on phones, tablets or desktops.
* Match your site with your own colors and font, or inherit the theme's font.
* Fixed and sticky headers move down with the bar instead of being covered by it.
* Keeps working with performance plugins that delay JavaScript or remove unused CSS, such as WP Rocket.

ExpressBar began as a fork of DW Promobar by DesignWall, which is no longer available. It has since had security fixes, a reworked front end and new features.

== Installation ==

1. Upload the `expressbar` folder to the `/wp-content/plugins/` directory, or install the plugin from the Plugins screen.
2. Activate the plugin through the Plugins screen in WordPress.
3. Go to Settings > ExpressBar to write your message and turn the bar on.

== Screenshots ==
1. Back-end settings
2. Front-end appearance

== Changelog ==

= 1.1.6 =
- Fix: popups and other full-screen overlays are no longer pushed down by the bar. An open popup sat a bar's height low with its bottom cut off.
- Collapsed, the toggle no longer covers a menu button in the corner. On headers with a link or button under the toggle (most phone headers), it hangs just below the header and moves with it as the page scrolls.

= 1.1.5 =
- Accessibility: the collapse toggle is now a button that can be reached and pressed from the keyboard, shows a focus ring, and tells screen readers whether the bar is open.
- Accessibility: the collapsed bar's link is no longer in the tab order, and the bar comes first in the page instead of last, on themes that support wp_body_open.
- The bar no longer slides for visitors who have asked their system for reduced motion.

= 1.1.4 =
- Fix: the bar and the page now slide together when the bar opens or closes. On heavy pages the bar could run ahead of the page.
- The page offset follows the bar's height when it changes while open, such as when a web font loads or the countdown switches to the message.
- Fix: after resizing the window, a fixed header could sit a bar's height too low, with a gap above it (seen with Beaver Themer's pinned header).

= 1.1.3 =
- Fix: for logged-in users, the collapsed bar's toggle tab now hangs just below the admin bar instead of on top of it, where plugins that raise the admin bar (such as Popup Maker) hid it.

= 1.1.2 =
- Fix: fixed headers that leave their position to the browser, such as Beaver Themer's pinned header, now slide down with the page when the bar opens instead of jumping.

= 1.1.1 =
- Fix: the bar no longer removes itself on page load when no stop time is set (introduced in 1.1.0).

= 1.1.0 =
- New: give any post or page its own message and link, or hide the bar on it, from the ExpressBar box on its edit screen. The settings page lists every page that has its own setting.
- Collapsing the bar now applies only to that message, so a different message on another page still opens, and an edited message opens again.
- Fix: collapsing and reopening the bar on the same page no longer leaves it remembered as collapsed.
- Keep the bar out of the Beaver Builder editor.
- Only editors and administrators can set a page's own message (filter: exb_page_capability).
- Fix: on cached pages the countdown now shows the right time left, and the bar disappears at its stop time.
- Fix: link URLs with encoded characters (%20) are no longer mangled on save.
- Fix: saving the settings no longer blanks custom CSS from older versions.
- Fix: a sticky header that turns static on smaller screens is no longer pushed down twice after a resize.
- Fix: a leftover "Allow to close" setting no longer shows a close button that does nothing.
- Security: the settings preview inserts typed text as text, a password-protected post's own message stays hidden until the password is entered, and new-tab links get rel="noopener".
- Deleting the plugin now removes its settings.
- Code cleanup for WordPress.org review: output escaping, translation-ready strings, settings-page assets load only on the settings page, and the inline styles use wp_add_inline_style().

= 1.0.6 =
- Only output the countdown markup and script when the countdown is turned on.

= 1.0.5 =
- Fix the bar vanishing instantly when closed: it now stays above the page and slides out, matching the open animation.

= 1.0.4 =
- Fix fixed/sticky headers drifting or double-offsetting while the bar is open. Header offsets are now computed by CSS from a once-recorded natural position instead of re-measured by JavaScript, so resize bursts and mid-transition reads can no longer corrupt them.
- Stop overriding the theme's own header transitions: scroll-driven animations like the Bricks sticky slide-up now animate normally while the bar is present.
- Version the front-end style/script enqueues for reliable cache busting.

= 1.0.3 =
- Add a Font Family setting to control the bar's typeface; leave it blank to inherit the theme's font, or enter a font-family stack to override it.
- The bar now inherits the active theme's font by default instead of a hardcoded Helvetica Neue stack.

= 1.0.2 =
- Resilience: wait for jQuery before initializing so the bar keeps working with JavaScript optimizers (e.g. WP Rocket "Delay JavaScript Execution") instead of failing silently.
- Treat the countdown and cookie plugins as optional so a missing or late dependency no longer breaks the bar.
- Add a WP Rocket "Remove Unused CSS" safelist so the bar's styles are not stripped on optimized sites.
- Replace the SCSS build with hand-maintained CSS driven by custom properties.

= 1.0.1 =
- Security: escape all settings-page output and sanitize all saved options to prevent stored XSS.
- Security: add capability and nonce checks to the cookie-reset AJAX handler.
- Add automatic runtime detection of fixed/sticky headers and push them down when the bar is open.
- Smooth the transition when pushing fixed headers to match the bar open/close speed.
- Account for the optional bar border height when shifting the body and admin bar.
- Various bug fixes across JavaScript, PHP, and CSS.

= 1.0.0 =
- The first version of ExpressBar
