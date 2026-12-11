/*
 * ExpressBar front-end.
 *
 * Hardened to survive performance optimizers (WP Rocket "Delay JavaScript
 * Execution", LiteSpeed, Cloudflare Rocket Loader, etc.). Rather than assume
 * jQuery is already present at parse time, we wait for it to appear, and we
 * guard the optional jquery.countdown / jquery.cookie plugins and the localized
 * `exb` data so a missing or late dependency degrades gracefully instead of
 * throwing "$ is not a function" and leaving the bar inert.
 *
 * Fixed-header offsets are pure CSS: each tracked header's natural top is
 * recorded once as --exb-original-top, and the .exb-tracked rule in main.css
 * derives the pushed position from it plus --exb-height. JS never re-measures
 * a header after tracking it — re-measuring an already-pushed or mid-transition
 * header is what used to corrupt the stored offset and stack pushes.
 */
(function() {

	function exb_init($) {
		var exb_data = window.exb || { timeleft: 0, reset_cookie: '2' };
		var exb_has_cookie = typeof $.cookie === 'function';

		// One collapse cookie per message (see exb_message_key()), so
		// collapsing one message doesn't keep a different message closed on
		// another page, and an edited message opens again
		var exb_hide_cookie = exb_data.message_key ? 'exb-hide-' + exb_data.message_key : 'exb-hide';

		// Whether an element's top is auto. getComputedStyle() never says
		// "auto" for a positioned element; it gives the position the browser
		// worked out. So set top to auto for a moment and see whether that
		// changes anything, then put back whatever inline top was there.
		function exb_top_is_auto(el) {
			var inline_top = el.style.getPropertyValue('top');
			var inline_priority = el.style.getPropertyPriority('top');
			var measured = window.getComputedStyle(el).top;
			el.style.setProperty('top', 'auto', 'important');
			var as_auto = window.getComputedStyle(el).top;
			if (inline_top) {
				el.style.setProperty('top', inline_top, inline_priority);
			} else {
				el.style.removeProperty('top');
			}
			return measured === as_auto;
		}

		// Whether a fixed or sticky element can be a header. Popup and modal
		// overlays are fixed at the top too, but they're hidden until opened
		// and fill the window once they are. Pushed down like a header, an
		// opened popup sat a bar's height low with its bottom cut off (Popup
		// Maker on MoneyMinder). Off-canvas menus and other full-height
		// panels are left alone the same way.
		function exb_is_header_like(el) {
			if (!el.offsetWidth && !el.offsetHeight) {
				return false; // display: none, or nothing in it
			}
			return el.getBoundingClientRect().height < window.innerHeight / 2;
		}

		function exb_find_fixed_headers() {
			var adminbar_height = $('.admin-bar #wpadminbar').outerHeight() || 0;
			var threshold = adminbar_height + 5;
			var skip = '#expressbar, #wpadminbar, .exb-action, .exb-close';
			var found = $();

			// Shallow DOM scan: fixed/sticky elements anchored near the top
			$('body > *, body > * > *').not(skip).each(function() {
				var pos = window.getComputedStyle(this).position;
				if ((pos === 'fixed' || pos === 'sticky') && exb_is_header_like(this)) {
					var top = parseFloat(window.getComputedStyle(this).top);
					if (!isNaN(top) && top <= threshold) {
						found = found.add(this);
					}
				}
			});

			// Any <header> element that is fixed or sticky, regardless of depth
			$('header').not(skip).each(function() {
				var pos = window.getComputedStyle(this).position;
				if ((pos === 'fixed' || pos === 'sticky') && exb_is_header_like(this)) {
					found = found.add(this);
				}
			});

			// Record the natural top ONCE, before .exb-tracked is applied, so
			// the offset rule isn't affecting the element yet. A header that
			// sets its own top (top: 0, the Bricks sticky header) measures
			// cleanly at any time. One whose top is auto (Beaver Themer's
			// pinned header) reports its place in the page instead, and while
			// the bar is open the page is pushed down by the bar. Recorded as
			// is, the offset rule adds the bar's height a second time: a
			// header that became fixed on a resize sat a bar's height too low
			// (seen on MoneyMinder). Take off the page's push as it stands
			// right now, which is also right halfway through an animation.
			var page_push = parseFloat(window.getComputedStyle(document.body).top) || 0;
			found.not('.exb-tracked').each(function() {
				var original = parseFloat(window.getComputedStyle(this).top) || 0;
				if (page_push && exb_top_is_auto(this)) {
					// Rounded: the page's push and the header's place round
					// to slightly different fractions of a pixel
					original = Math.round(original - page_push);
				}
				this.style.setProperty('--exb-original-top', original + 'px');
			});

			found.addClass('exb-tracked');
			return found;
		}

		// Briefly enable the top transition on tracked headers while the bar
		// opens or closes (see the .exb-animating rule in main.css). Outside
		// this window headers keep their theme's own transitions — e.g. the
		// Bricks sticky slide-up animates `transform`, which a permanent
		// `transition: top !important` would clobber into an instant snap.
		function exb_animate_tracked() {
			// Re-measure the bar height at the moment of open/close — the
			// document.ready measurement can be stale (webfont swap, late
			// layout) and a wrong --exb-height would offset everything until
			// the next resize.
			var exb_height = $('#expressbar').outerHeight();
			if (exb_height) {
				document.documentElement.style.setProperty('--exb-height', exb_height + 'px');
			}
			var headers = $('.exb-tracked');
			headers.addClass('exb-animating');
			// Apply the closed-position top now (see main.css), before the
			// caller flips the body class: reading the computed style makes
			// the browser settle it, so the flip animates from a number
			// instead of from a theme's top: auto.
			headers.each(function() {
				window.getComputedStyle(this).top;
			});
			setTimeout(function() {
				headers.removeClass('exb-animating');
			}, 600); // --exb-transition-speed (0.5s) + settle buffer
		}

		// Tell assistive technology whether the bar is open. Call after every
		// change to body.expressbar-open.
		function exb_sync_toggle() {
			$('.exb-action').attr('aria-expanded', $('body').hasClass('expressbar-open') ? 'true' : 'false');
		}

		// Keep the collapsed toggle off the page's own controls. It hangs in
		// the top right corner, which on most phone headers is where the menu
		// button is (on MoneyMinder it covered the hamburger). When a link or
		// button is under the corner, the toggle hangs just below the header
		// that holds it instead, and rides with that header as the page
		// scrolls: down with it, and up into the corner once it's gone. With
		// nothing under the corner (most desktop headers) it stays put.
		var exb_control = 'a[href], button, input, select, textarea, summary, label, [role="button"], [role="link"], [tabindex]:not([tabindex="-1"])';
		var exb_own = '#expressbar, .exb-action, .exb-close';
		var exb_toggle_header = null; // the header the collapsed toggle hangs below
		var exb_toggle_corner = 0;    // the toggle's top in its corner

		// The page control under any of five points of a box (corners and
		// middle), ignoring ExpressBar's own elements. Something as wide as
		// half the window is a banner or a wrapper, not a control.
		function exb_control_under(box) {
			var points = [
				[box.left + 2, box.top + 2], [box.right - 2, box.top + 2],
				[box.left + 2, box.bottom - 2], [box.right - 2, box.bottom - 2],
				[(box.left + box.right) / 2, (box.top + box.bottom) / 2]
			];
			var max_width = document.documentElement.clientWidth / 2;
			for (var i = 0; i < points.length; i++) {
				var stack = document.elementsFromPoint(points[i][0], points[i][1]);
				for (var j = 0; j < stack.length; j++) {
					if (stack[j].closest(exb_own)) {
						continue;
					}
					var control = stack[j].closest(exb_control);
					if (control && control !== document.body && control.getBoundingClientRect().width < max_width) {
						return control;
					}
					break; // only what's on top counts
				}
			}
			return null;
		}

		// Keep the toggle just below its header, or in the corner once the
		// header has scrolled away. Runs on every scroll frame while the
		// toggle hangs below a header.
		function exb_follow_header() {
			var toggle = $('.exb-action')[0];
			if (!toggle || !exb_toggle_header) {
				return;
			}
			var bottom = Math.round(exb_toggle_header.getBoundingClientRect().bottom);
			toggle.style.top = Math.max(exb_toggle_corner, bottom) + 'px';
		}

		// Back to the stylesheet's corner (or into the open bar)
		function exb_release_toggle() {
			var toggle = $('.exb-action')[0];
			exb_toggle_header = null;
			if (toggle) {
				toggle.style.top = '';
				toggle.style.transition = '';
				toggle.style.opacity = '';
			}
		}

		// Call whenever the toggle may have landed on something: once the
		// page has settled after the bar collapses, on resize, and when a
		// scroll stops.
		function exb_place_toggle() {
			var toggle = $('.exb-action')[0];
			if (!toggle) {
				return;
			}
			// "Remain at top" scrolls the bar and toggle away with the page,
			// so there's no corner to keep clear
			if ($('body').hasClass('expressbar-open') || $('body').hasClass('exb-remain-top') || !toggle.offsetWidth) {
				exb_release_toggle();
				return;
			}
			// Look under the corner spot, measured without the inline top
			var saved_top = toggle.style.top;
			var saved_transition = toggle.style.transition;
			toggle.style.transition = 'none';
			toggle.style.top = '';
			var corner = toggle.getBoundingClientRect();
			var control = exb_control_under(corner);
			toggle.style.top = saved_top;
			void toggle.offsetWidth;
			toggle.style.transition = saved_transition;

			if (control) {
				exb_toggle_header = control.closest('header, [role="banner"]') || control;
				exb_toggle_corner = Math.round(corner.top);
				// Moves with the header, so no slide; it fades in when it
				// first appears below it
				toggle.style.transition = 'opacity 0.3s';
				exb_follow_header();
			} else if (exb_toggle_header) {
				// The header has scrolled away and freed the corner; keep
				// following it so the toggle comes back down with it
				exb_follow_header();
			}
		}

		// Publish the bar's height for the CSS offset rules
		function exb_fix_height() {
			var exb_height = $('#expressbar').outerHeight();
			if (exb_height) {
				document.documentElement.style.setProperty('--exb-height', exb_height + 'px');
			}
		}

		// Stop offsetting tracked headers that are no longer fixed or sticky
		// at the current size (e.g. sticky on desktop, static on mobile).
		// Left tracked, a position: relative header would be pushed down by
		// the offset rule on top of the body's own push.
		function exb_untrack_unfixed_headers() {
			$('.exb-tracked').each(function() {
				var pos = window.getComputedStyle(this).position;
				if (pos !== 'fixed' && pos !== 'sticky') {
					$(this).removeClass('exb-tracked');
				}
			});
		}

		$(document).ready(function(){
			// wp_localize_script() sends every value as a string, so a blank
			// stop time or countdown date arrives as "0", which is truthy.
			// Read them as numbers; 0 means not set.
			var exb_schedule_end = Number(exb_data.schedule_end) || 0;
			var exb_countdown_to = Number(exb_data.countdown_end) || 0;

			// A page cached before the stop time still carries the bar; drop it
			// once the stop time has passed (schedule_end is a Unix timestamp)
			if (exb_schedule_end > 0 && (new Date()).getTime() >= exb_schedule_end * 1000) {
				$('#expressbar, .exb-action, .exb-close').remove();
				$('body').removeClass('expressbar-enabled expressbar-open');
				return;
			}

			// Countdown — skip if the countdown plugin did not load. Count to
			// the absolute end time when given, so a cached page still shows
			// the right time left; older markup only has seconds-left.
			if (typeof $.fn.countdown === 'function') {
				var exb_countdown_end = exb_countdown_to > 0 ?
					exb_countdown_to * 1000 :
					(new Date()).getTime() + (Number(exb_data.timeleft) || 0) * 1000;
				$('.exb-counter').countdown({
					timestamp : exb_countdown_end,
					callback: function(d, h, m, s){
						if( d === 0 && h === 0 && m === 0 && s === 0 ) {
							$('.exb-message').removeClass('hide');
							$('.exb-countdown').addClass('hide');
						}
					}
				});
			}

			exb_fix_height();

			// The open bar's bottom edge and the page offset both come from
			// --exb-height, so keep it current when the bar's height changes
			// without a window resize: a web font arriving late, or the
			// countdown switching to the message.
			if (window.ResizeObserver && document.getElementById('expressbar')) {
				new ResizeObserver(exb_fix_height).observe(document.getElementById('expressbar'));
			}

			var cookie = exb_has_cookie ? $.cookie(exb_hide_cookie) : undefined;

			// Initial open after page settles
			setTimeout(function(){
				exb_find_fixed_headers();
				if (cookie !== 'exb-hide') {
					// rAF ensures .exb-tracked renders before the body class
					// flips, so the push animates
					requestAnimationFrame(function() {
						exb_animate_tracked();
						$('body').addClass('expressbar-open');
						exb_sync_toggle();
						exb_release_toggle(); // in case a scroll placed it before the bar opened
					});
				} else {
					exb_place_toggle();
				}
			},1000);

			// Toggle — header offsets follow the body class via CSS. Before
			// opening, re-scan for headers that became fixed or sticky since
			// the last scan; while closed the offset rule doesn't apply, so
			// their natural top measures cleanly.
			$('.exb-action').click(function(){
				if (!$('body').hasClass('expressbar-open')) {
					exb_untrack_unfixed_headers();
					exb_find_fixed_headers();
				}
				exb_animate_tracked();
				$('body').toggleClass('expressbar-open');
				exb_sync_toggle();
				if ($('body').hasClass('expressbar-open')) {
					exb_release_toggle(); // back into the bar
				} else {
					// The header is still sliding up with the page, so look
					// under the corner once it has settled. Hidden meanwhile,
					// so it doesn't land on the header and then jump.
					var toggle = this;
					toggle.style.opacity = '0';
					setTimeout(function() {
						exb_place_toggle();
						toggle.style.opacity = '';
					}, 600);
				}
			});

			// Persist open/closed state for the browser session — only when the
			// cookie plugin is available. Bound after the toggle above, so the
			// body class already reflects the new state.
			if ( exb_has_cookie && ! $('body').hasClass('exb-allow-close') ) {
				$('.exb-action').click(function(){
					if ($('body').hasClass('expressbar-open')) {
						$.removeCookie(exb_hide_cookie, {path: '/'});
					} else {
						$.cookie(exb_hide_cookie, 'exb-hide', {path: '/'} );
					}
				});
			}

			// Close Expressbar
			if ( $('body').hasClass('exb-allow-close') ) {
				function remove_expressbar() {
					exb_animate_tracked();
					$('#expressbar, .exb-close').remove();
					$('body').removeClass('exb-cover-page exb-remain-top expressbar-open exb-push-page');
					// Keep .exb-tracked briefly so the header animates back
					// to its natural top before the transition rule goes away
					var headers = $('.exb-tracked');
					setTimeout(function() {
						headers.removeClass('exb-tracked');
					}, 500);
				}

				$('.exb-close').click(function(){
					remove_expressbar();
				});

				// Remember dismissal across page loads — only with the cookie plugin
				if ( exb_has_cookie ) {
					$('.exb-close').click(function(){
						if (cookie === undefined) {
							$.cookie('exb-close', 'exb-close-' + exb_data.reset_cookie, {path: '/'} );
						}
					});

					if ( $.cookie('exb-close') === 'exb-close-' + exb_data.reset_cookie ) {
						remove_expressbar();
					}
				}
			}
		});

		var exb_resize_timer;
		$(window).resize(function(){
			exb_fix_height();
			// The header scans read computed styles across the page, so wait
			// for the resize burst (mobile URL bar, window drag) to settle.
			clearTimeout(exb_resize_timer);
			exb_resize_timer = setTimeout(function() {
				exb_untrack_unfixed_headers();
				// Pick up elements that became fixed/sticky at this viewport
				// size. Already-tracked headers keep their recorded
				// --exb-original-top; the CSS rule re-derives their offset
				// from --exb-height alone.
				if ($('body').hasClass('expressbar-open')) {
					exb_find_fixed_headers();
				}
				// The header may be a different one now (or not in the way)
				exb_release_toggle();
				exb_place_toggle();
			}, 150);
		});

		// While the collapsed toggle hangs below a header, keep it there as
		// the page scrolls. When a scroll stops, look under the corner again:
		// a page opened partway down only finds its header on the way back up.
		var exb_scroll_timer;
		var exb_scroll_frame = 0;
		$(window).on('scroll', function() {
			if ($('body').hasClass('expressbar-open')) {
				return;
			}
			if (exb_toggle_header && !exb_scroll_frame) {
				exb_scroll_frame = requestAnimationFrame(function() {
					exb_scroll_frame = 0;
					exb_follow_header();
				});
			}
			clearTimeout(exb_scroll_timer);
			exb_scroll_timer = setTimeout(exb_place_toggle, 150);
		});
	}

	// Run as soon as jQuery is available. If an optimizer has deferred jQuery,
	// poll briefly until it appears (it loads on first interaction) instead of
	// crashing because $ is undefined at parse time. Gives up after ~20s.
	function exb_boot() {
		if (window.jQuery) {
			exb_init(window.jQuery);
			return;
		}
		var tries = 0;
		var timer = setInterval(function() {
			if (window.jQuery) {
				clearInterval(timer);
				exb_init(window.jQuery);
			} else if (++tries >= 200) {
				clearInterval(timer);
			}
		}, 100);
	}

	exb_boot();

})();
