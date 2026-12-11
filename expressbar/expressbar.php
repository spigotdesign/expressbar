<?php
/*
Plugin Name: ExpressBar
Plugin URI: https://spigotdesign.com/
Description: A notification bar for the top of your site, with an optional countdown.
Version: 1.1.6
Requires at least: 5.8
Requires PHP: 7.4
Author: Spigot Design
Author URI: https://spigotdesign.com
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html
Text Domain: expressbar
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Skip everything if another copy of the plugin has already loaded.
if ( ! defined( 'EXB_VERSION' ) ) {

	define( 'EXB_VERSION', '1.1.6' );
	define( 'EXB_FOLDER', plugin_dir_path(__FILE__) );
	define( 'EXB_PATH', plugin_dir_url(__FILE__) );

	include_once EXB_FOLDER . 'expressbar-option.php';
	include_once EXB_FOLDER . 'expressbar-page.php';

	if ( ! function_exists( 'exb_get_option' )) {
		function exb_get_option( $option_name, $default = '' ) {
			$options = get_option( $option_name );
			if( $options != '' ) {
				return $options;
			}
			return $default;
		}
	}

	if ( ! function_exists( 'exb_body_class' )) {
		function exb_body_class($classes) {
			if ( exb_get_option('exb_enable') == 'yes' ) {
				$classes[] = 'expressbar-enabled';

				// Screen sizes the bar is hidden on
				$breakpoints = array(
					'exb_responsive_extra_small',
					'exb_responsive_small',
					'exb_responsive_medium',
					'exb_responsive_large',
				);
				foreach ( $breakpoints as $breakpoint ) {
					if ( exb_get_option( $breakpoint ) ) {
						$classes[] = $breakpoint;
					}
				}
			}

			return $classes;
		}
		add_filter('body_class','exb_body_class');
	}

	// Mirror the front-end body class onto the settings page so the live
	// preview is driven by the same body.expressbar-enabled scoped styles.
	if ( ! function_exists( 'exb_admin_body_class' )) {
		function exb_admin_body_class( $classes ) {
			$screen = get_current_screen();
			if ( $screen && $screen->id === 'settings_page_expressbar' ) {
				$classes .= ' expressbar-enabled';
			}
			return $classes;
		}
		add_filter('admin_body_class','exb_admin_body_class');
	}

	// Detect page builder edit/preview contexts where the live front-end footer
	// runs inside the builder canvas. The bar should never render there — it
	// clutters the editor and can sit on top of the builder UI.
	if ( ! function_exists( 'exb_is_builder' )) {
		function exb_is_builder() {
			// Bricks: true in both the builder panel and its preview iframe.
			if ( function_exists( 'bricks_is_builder' ) && bricks_is_builder() ) {
				return true;
			}
			if ( function_exists( 'bricks_is_builder_call' ) && bricks_is_builder_call() ) {
				return true;
			}
			// Beaver Builder: true while its front-end editor is open.
			if ( class_exists( 'FLBuilderModel' ) && method_exists( 'FLBuilderModel', 'is_builder_active' ) && FLBuilderModel::is_builder_active() ) {
				return true;
			}
			return false;
		}
	}

	// The post or page being viewed, including a static blog page. 0 on
	// archives, search results, the default blog home and in wp-admin.
	if ( ! function_exists( 'exb_current_post_id' )) {
		function exb_current_post_id() {
			if ( is_admin() ) {
				return 0;
			}
			$object = get_queried_object();
			return ( $object instanceof WP_Post ) ? (int) $object->ID : 0;
		}
	}

	// The current page's own bar setting from its ExpressBar box: '' follows
	// the site-wide settings, 'custom' shows the page's own message, 'hide'
	// turns the bar off on this page.
	if ( ! function_exists( 'exb_page_mode' )) {
		function exb_page_mode() {
			$post_id = exb_current_post_id();
			if ( ! $post_id ) {
				return '';
			}
			$mode = get_post_meta( $post_id, '_exb_mode', true );

			// Don't reveal a protected post's own message on its password form
			if ( $mode === 'custom' && post_password_required( $post_id ) ) {
				return '';
			}

			return in_array( $mode, array( 'custom', 'hide' ), true ) ? $mode : '';
		}
	}

	// What the bar shows on the current page: the site-wide message and
	// countdown, or the page's own message, which replaces both. A blank
	// page message falls back to the site-wide text; a blank page link text
	// means no link.
	if ( ! function_exists( 'exb_bar_content' )) {
		function exb_bar_content() {
			$content = array(
				'text'                  => exb_get_option('exb_bar_text'),
				'link_text'             => exb_get_option('exb_link_text'),
				'link_url'              => exb_get_option('exb_link_url'),
				'link_target'           => exb_get_option('exb_link_target'),
				'countdown'             => exb_get_option('expcd_use') == 'yes',
				'countdown_text'        => exb_get_option('exbcd_text'),
				'countdown_link_text'   => exb_get_option('exbcd_link_text'),
				'countdown_link_url'    => exb_get_option('exbcd_link_url'),
				'countdown_link_target' => exb_get_option('exbcd_link_target'),
				'countdown_to'          => exb_get_option('exbcd_time_left'),
			);

			if ( exb_page_mode() === 'custom' ) {
				$post_id = exb_current_post_id();
				$text = get_post_meta( $post_id, '_exb_bar_text', true );
				if ( $text != '' ) {
					$content['text'] = $text;
				}
				$content['link_text'] = get_post_meta( $post_id, '_exb_link_text', true );
				$content['link_url'] = get_post_meta( $post_id, '_exb_link_url', true );
				$content['link_target'] = get_post_meta( $post_id, '_exb_link_target', true ) == '_blank' ? '_blank' : '_self';
				$content['countdown'] = false;
			}

			return $content;
		}
	}

	// A short fingerprint of what the bar shows. main.js names the collapse
	// cookie after it, so collapsing one message does not keep a different
	// message closed on another page, and changing a message reopens it.
	if ( ! function_exists( 'exb_message_key' )) {
		function exb_message_key() {
			$content = exb_bar_content();

			// Countdown settings only matter where the countdown shows
			if ( ! $content['countdown'] ) {
				unset(
					$content['countdown_text'],
					$content['countdown_link_text'],
					$content['countdown_link_url'],
					$content['countdown_link_target'],
					$content['countdown_to']
				);
			}

			return substr( md5( wp_json_encode( $content ) ), 0, 10 );
		}
	}

	// Convert a date/time typed in the settings (site's timezone) to a Unix
	// timestamp, for front-end checks that must not depend on when the page
	// was cached. 0 when blank or unreadable.
	if ( ! function_exists( 'exb_local_timestamp' )) {
		function exb_local_timestamp( $value ) {
			if ( $value == '' ) {
				return 0;
			}
			try {
				$date = new DateTime( $value, wp_timezone() );
			} catch ( Exception $e ) {
				return 0;
			}
			return $date->getTimestamp();
		}
	}

	// Whether the bar shows on the current view. A page's own setting wins;
	// otherwise the "Show ExpressBar on" page types decide, and with none
	// ticked the bar shows everywhere.
	if ( ! function_exists( 'exb_show_on_current_page' )) {
		function exb_show_on_current_page() {
			$page_mode = exb_page_mode();
			if ( $page_mode === 'hide' ) {
				return false;
			}
			if ( $page_mode === 'custom' ) {
				return true;
			}

			$is_front_page = exb_get_option('exb_front_page', false);
			$is_archives = exb_get_option('exb_archives', false);
			$is_tags = exb_get_option('exb_tags', false);
			$is_single_post = exb_get_option('exb_single_post', false);
			$is_single_page = exb_get_option('exb_single_page', false);

			return (
				( $is_front_page && is_front_page() ) ||
				( $is_archives && is_archive() ) ||
				( $is_tags && is_tag() ) ||
				( $is_single_post && is_single() ) ||
				( $is_single_page && is_page() ) ||
				( ! $is_front_page && ! $is_archives && ! $is_tags && ! $is_single_post && ! $is_single_page )
			);
		}
	}

	// Whether now falls inside the optional start/stop window. A blank start
	// means the bar has already started; a blank stop means it never stops.
	if ( ! function_exists( 'exb_is_scheduled' )) {
		function exb_is_scheduled() {
			$exb_start = strtotime( exb_get_option('exb_start') );
			$exb_end = strtotime( exb_get_option('exb_end') );
			$exb_now = strtotime( current_time( 'mysql' ) );

			return $exb_start < $exb_now && ( $exb_now < $exb_end || $exb_end === false );
		}
	}

	// Print one of the bar's optional links, escaped at output. Needs both
	// link text and a URL; with no URL the "link" would just reload the page.
	if ( ! function_exists( 'exb_the_link' )) {
		function exb_the_link( $text, $url, $target, $class ) {
			if ( $text == '' || $url == '' ) {
				return;
			}
			printf(
				' <a class="%1$s" href="%2$s" target="%3$s"%4$s>%5$s</a>',
				esc_attr( $class ),
				esc_url( $url ),
				esc_attr( $target ),
				$target === '_blank' ? ' rel="noopener"' : '',
				esc_html( $text )
			);
		}
	}

	// Reduce a stored color to characters a CSS color can contain, so it
	// cannot end the declaration or the <style> element it is printed in.
	if ( ! function_exists( 'exb_css_value' )) {
		function exb_css_value( $value ) {
			return preg_replace( '/[^#a-zA-Z0-9(),.%\s-]/', '', $value );
		}
	}

	// The bar's style settings as CSS custom properties, followed by any
	// custom CSS. Attached after main.css with wp_add_inline_style().
	if ( ! function_exists( 'exb_inline_css' )) {
		function exb_inline_css() {
			$vars = array();

			$exb_font_family = exb_get_option('exb_font_family');
			if ( $exb_font_family != '' ) {
				$exb_font_family = preg_replace( '/[^a-zA-Z0-9 ,\'"\-]/', '', $exb_font_family );
				// An unclosed quote would swallow the declarations after it
				foreach ( array( '"', "'" ) as $quote ) {
					if ( substr_count( $exb_font_family, $quote ) % 2 ) {
						$exb_font_family = str_replace( $quote, '', $exb_font_family );
					}
				}
				$vars[] = '--exb-font-family: ' . $exb_font_family . ';';
			}

			$colors = array(
				'exb_background_color' => '--exb-bg',
				'exb_font_color'       => '--exb-text-color',
				'exb_border_color'     => '--exb-border-color',
				'exb_link_color'       => '--exb-link-color',
				'exb_button_color'     => '--exb-button-bg',
			);
			foreach ( $colors as $option => $property ) {
				$color = exb_get_option( $option );
				if ( $color != '' ) {
					$vars[] = $property . ': ' . exb_css_value( $color ) . ';';
				}
			}

			// No border color means no border
			if ( exb_get_option('exb_border_color') == '' ) {
				$vars[] = '--exb-border-width: 0;';
			}

			// One declaration per line, readable in the page source
			$css = ":root {\n" . implode( "\n", $vars ) . "\n}";

			$exb_custom_style = exb_get_option('exb_custom_style');
			if ( $exb_custom_style != '' ) {
				$css .= "\n" . wp_strip_all_tags( $exb_custom_style );
			}

			return $css;
		}
	}

	function expressbar() {
		if ( exb_is_builder() ) {
			return;
		}
		// The settings-page preview always renders
		if ( ! is_admin() && ! exb_show_on_current_page() ) {
			return;
		}

		$content = exb_bar_content();
		$exb_remain_top = exb_get_option('exb_remain_top');
		$exb_link_style = exb_get_option('exb_link_style');

		// The countdown replaces the message until it reaches zero
		$exbcd_hide = 'hide';
		$exb_hide = '';
		if ( $content['countdown'] ) {
			$exbcd_hide = '';
			$exb_hide = 'hide';
		}

		$exb_bar_text = $content['text'];
		if ( $exb_bar_text == '' ) {
			$exb_bar_text = __('Hello. Add your message here.','expressbar');
		}

		$exbcd_text = $content['countdown_text'];
		if ( $exbcd_text == '' ) {
			$exbcd_text = __('Hello. Add your message here.','expressbar');
		}

		// Always the collapse toggle. A leftover "Allow to close" value from
		// an old version used to swap in a close button that main.js never
		// wires up, leaving an X that did nothing.
		$exb_action_class = 'exb-action';
	?>
		<div id="expressbar" class="exb-bar <?php echo esc_attr( $exb_remain_top ); ?> ">
			<div class="exb-inner">
				<div class="exb-message <?php echo esc_attr( $exb_hide ); ?>">
					<span class="exb-content"><?php echo esc_html( $exb_bar_text ); ?></span>
					<?php exb_the_link( $content['link_text'], $content['link_url'], $content['link_target'], $exb_link_style ); ?>
				</div>

				<?php // Only render countdown markup when in use; the settings
				      // preview always needs it so the toggle works live ?>
				<?php if ( $content['countdown'] || is_admin() ) : ?>
				<div class="exb-countdown <?php echo esc_attr( $exbcd_hide ); ?>">
					<div class="exb-counter"></div>
					<span class="exbcd-content"><?php echo esc_html( $exbcd_text ); ?></span>
					<?php exb_the_link( $content['countdown_link_text'], $content['countdown_link_url'], $content['countdown_link_target'], $exb_link_style ); ?>
				</div>
				<?php endif; ?>
			</div>
		</div>
		<?php // A real button, so it can be reached and pressed from the
		      // keyboard. main.js keeps aria-expanded in step with the bar;
		      // the bar starts closed and opens a moment after load. ?>
		<button type="button" class="<?php echo esc_attr( $exb_action_class ); ?>" aria-controls="expressbar" aria-expanded="false" aria-label="<?php esc_attr_e( 'Announcement bar', 'expressbar' ); ?>"></button>
	<?php
	}

	// Print the bar once, as early in the page as the theme allows. Themes
	// that call wp_body_open() get it right after <body>, so it comes first
	// in the tab order, where it shows. Themes that don't fall back to the
	// footer, where it always printed before.
	function exb_print_bar() {
		static $printed = false;
		if ( $printed ) {
			return;
		}
		$printed = true;
		expressbar();
	}

	// Enqueue front-end scripts and styles
	function exb_scripts() {
		if ( exb_is_builder() || ! exb_show_on_current_page() ) {
			return;
		}

		wp_enqueue_style( 'exb_style', EXB_PATH . 'assets/css/main.css', array(), EXB_VERSION );
		wp_add_inline_style( 'exb_style', exb_inline_css() );
		wp_enqueue_style( 'dashicons' );

		wp_enqueue_script( 'exb_cookie', EXB_PATH . 'assets/js/vendor/jquery.cookie.js', array( 'jquery' ), '1.4.0', true );
		$exb_deps = array(
			'jquery',
			'exb_cookie'
		);

		// The countdown plugin is only needed when this page shows the countdown
		$content = exb_bar_content();
		if ( $content['countdown'] ) {
			wp_enqueue_script( 'exb_countdown', EXB_PATH . 'assets/js/vendor/jquery.countdown.js', array( 'jquery' ), '1.0', true );
			$exb_deps[] = 'exb_countdown';
		}

		wp_enqueue_script(
			'exb_script',
			EXB_PATH . 'assets/js/main.js',
			$exb_deps,
			EXB_VERSION,
			true
		);

		// countdown_end and schedule_end are absolute Unix timestamps so the
		// browser can judge them against its own clock: a cached page would
		// otherwise freeze "seconds left" at the moment it was cached.
		// timeleft stays for pages cached with older markup.
		wp_localize_script( 'exb_script', 'exb', array(
			'timeleft'      => strtotime( $content['countdown_to'] ) - strtotime( current_time( 'mysql' ) ),
			'countdown_end' => exb_local_timestamp( $content['countdown_to'] ),
			'schedule_end'  => exb_local_timestamp( exb_get_option('exb_end') ),
			'reset_cookie'  => get_option( 'exb_reset_cookie', 2 ),
			'message_key'   => exb_message_key(),
		));
	}

	if ( exb_get_option('exb_enable') == 'yes' && exb_is_scheduled() ) {
		add_action( 'wp_footer', 'exb_scripts' );
		add_action( 'wp_body_open', 'exb_print_bar', 5 );
		add_action( 'wp_footer', 'exb_print_bar', 100 );
	}
	add_action( 'exb_preview', 'expressbar' );

	// Enqueue settings-page scripts and styles, on that page only
	function exb_admin_scripts( $hook ) {
		if ( $hook !== 'settings_page_expressbar' ) {
			return;
		}

		// Front-end styles drive the live preview
		wp_enqueue_style( 'exb_style', EXB_PATH . 'assets/css/main.css', array(), EXB_VERSION );

		wp_enqueue_script( 'exb_countdown', EXB_PATH . 'assets/js/vendor/jquery.countdown.js', array( 'jquery' ), '1.0', true );
		wp_localize_script( 'exb_countdown', 'exb', array(
			'timeleft' => strtotime( exb_get_option('exbcd_time_left') ) - strtotime( current_time( 'mysql' ) ),
			'ajax_url' => admin_url( 'admin-ajax.php' ),
		));

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'datetimepicker_jquery', EXB_PATH . 'assets/js/vendor/datetimepicker/jquery.datetimepicker.js', array( 'jquery' ), '1.0.4', true );
		wp_enqueue_style( 'datetimepicker_style', EXB_PATH . 'assets/js/vendor/datetimepicker/jquery.datetimepicker.css', array(), '1.0.4' );

		// After main.css so equal-specificity rules resolve in its favor; the
		// saved style settings go after both
		wp_enqueue_style( 'exb_admin_style', EXB_PATH . 'assets/css/admin.css', array( 'exb_style' ), EXB_VERSION );
		wp_add_inline_style( 'exb_admin_style', exb_inline_css() );

		wp_enqueue_script(
			'exb_admin_script',
			EXB_PATH . 'assets/js/admin.js',
			array(
				'jquery',
				'datetimepicker_jquery',
				'wp-color-picker',
				'exb_countdown'
			),
			EXB_VERSION,
			true
		);
	}
	add_action('admin_enqueue_scripts','exb_admin_scripts');

	/*
	 * Keep WP Rocket's "Remove Unused CSS" from stripping the bar's styles: the
	 * bar is shown by toggling a body class, so RUCSS can wrongly treat its CSS
	 * as unused. We deliberately do NOT exclude the bar's JS from "Delay
	 * JavaScript Execution" — its scripts depend on jQuery, and excluding them
	 * while jQuery stays delayed makes them run before jQuery exists ("$ is not
	 * a function"). Leaving them delayed lets WP Rocket load them alongside
	 * jQuery in dependency order. This filter no-ops when WP Rocket is absent.
	 */
	if ( ! function_exists( 'exb_rocket_rucss_safelist' )) {
		function exb_rocket_rucss_safelist( $safelist ) {
			return array_merge( $safelist, array(
				// Every bar rule is scoped under body.expressbar-enabled, and
				// the rules that open the bar and push the page and sticky
				// headers down use classes main.js adds after load, which
				// RUCSS can't see in the page
				'.expressbar-enabled',
				'.expressbar-open',
				'.exb-tracked',
				'.exb-animating',
				'#expressbar',
				'.exb-bar',
				'.exb-inner',
				'.exb-message',
				'.exb-content',
				'.exb-countdown',
				'.exb-counter',
				'.exb-close',
				'.exb-action',
			) );
		}
		add_filter( 'rocket_rucss_safelist', 'exb_rocket_rucss_safelist' );
	}
}
