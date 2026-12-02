<?php
/*
Plugin Name: ExpressBar
Plugin URI: https://spigotdesign.com/
Description: A notification bar for the top of your site, with an optional countdown.
Version: 1.0.6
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

	define( 'EXB_VERSION', '1.0.6' );
	define( 'EXB_FOLDER', plugin_dir_path(__FILE__) );
	define( 'EXB_PATH', plugin_dir_url(__FILE__) );

	include_once EXB_FOLDER . 'expressbar-option.php';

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
			return false;
		}
	}

	// Whether the "Show ExpressBar on" settings include the current view.
	// With nothing ticked, the bar shows everywhere.
	if ( ! function_exists( 'exb_show_on_current_page' )) {
		function exb_show_on_current_page() {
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

	// Print one of the bar's optional links, escaped at output.
	if ( ! function_exists( 'exb_the_link' )) {
		function exb_the_link( $text, $url, $target, $class ) {
			if ( $text == '' ) {
				return;
			}
			printf(
				' <a class="%1$s" href="%2$s" target="%3$s">%4$s</a>',
				esc_attr( $class ),
				esc_url( $url ),
				esc_attr( $target ),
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
				$vars[] = '--exb-font-family: ' . preg_replace( '/[^a-zA-Z0-9 ,\'"\-]/', '', $exb_font_family ) . ';';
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

			$css = ':root { ' . implode( ' ', $vars ) . ' }';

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

		$exb_remain_top = exb_get_option('exb_remain_top');
		$exb_link_style = exb_get_option('exb_link_style');
		$expcd_use = exb_get_option('expcd_use');

		// The countdown replaces the message until it reaches zero
		$exbcd_hide = 'hide';
		$exb_hide = '';
		if ($expcd_use == 'yes') {
			$exbcd_hide = '';
			$exb_hide = 'hide';
		}

		$exb_bar_text = exb_get_option('exb_bar_text');
		if ( $exb_bar_text == '' ) {
			$exb_bar_text = __('Hello. Add your message here.','expressbar');
		}

		$exbcd_text = exb_get_option('exbcd_text');
		if ( $exbcd_text == '' ) {
			$exbcd_text = __('Hello. Add your message here.','expressbar');
		}

		$exb_action_class = 'exb-action';
		if ( exb_get_option('exb_close') == 'yes' ) {
			$exb_action_class = 'exb-close';
		}
	?>
		<div id="expressbar" class="exb-bar <?php echo esc_attr( $exb_remain_top ); ?> ">
			<div class="exb-inner">
				<div class="exb-message <?php echo esc_attr( $exb_hide ); ?>">
					<span class="exb-content"><?php echo esc_html( $exb_bar_text ); ?></span>
					<?php exb_the_link( exb_get_option('exb_link_text'), exb_get_option('exb_link_url'), exb_get_option('exb_link_target'), $exb_link_style ); ?>
				</div>

				<?php // Only render countdown markup when in use; the settings
				      // preview always needs it so the toggle works live ?>
				<?php if ( $expcd_use == 'yes' || is_admin() ) : ?>
				<div class="exb-countdown <?php echo esc_attr( $exbcd_hide ); ?>">
					<div class="exb-counter"></div>
					<span class="exbcd-content"><?php echo esc_html( $exbcd_text ); ?></span>
					<?php exb_the_link( exb_get_option('exbcd_link_text'), exb_get_option('exbcd_link_url'), exb_get_option('exbcd_link_target'), $exb_link_style ); ?>
				</div>
				<?php endif; ?>
			</div>
		</div>
		<span class="<?php echo esc_attr( $exb_action_class ); ?>"></span>
	<?php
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

		// The countdown plugin is only needed when the countdown mode is on
		if ( exb_get_option('expcd_use') == 'yes' ) {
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

		wp_localize_script( 'exb_script', 'exb', array(
			'timeleft'     => strtotime( exb_get_option('exbcd_time_left') ) - strtotime( current_time( 'mysql' ) ),
			'reset_cookie' => get_option( 'exb_reset_cookie', 2 ),
		));
	}

	if ( exb_get_option('exb_enable') == 'yes' && exb_is_scheduled() ) {
		add_action( 'wp_footer', 'exb_scripts' );
		add_action( 'wp_footer', 'expressbar', 100 );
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
