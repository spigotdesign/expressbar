<?php
/**
 * Remove ExpressBar's settings when the plugin is deleted from the Plugins
 * screen. Deactivating the plugin keeps them.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$exb_options = array(
	// Current settings
	'exb_enable',
	'exb_start',
	'exb_end',
	'exb_close',
	'exb_remain_top',
	'exb_responsive_extra_small',
	'exb_responsive_small',
	'exb_responsive_medium',
	'exb_responsive_large',
	'exb_front_page',
	'exb_archives',
	'exb_tags',
	'exb_single_post',
	'exb_single_page',
	'expcd_use',
	'exbcd_time_left',
	'exbcd_link_target',
	'exb_link_target',
	'exb_link_style',
	'exb_bar_text',
	'exb_link_text',
	'exb_link_url',
	'exbcd_text',
	'exbcd_link_text',
	'exbcd_link_url',
	'exb_font_family',
	'exb_background_color',
	'exb_font_color',
	'exb_border_color',
	'exb_link_color',
	'exb_button_color',
	'exb_custom_style',
	'exb_reset_cookie',

	// Settings from earlier versions that may still be stored
	'exp_push_page',
	'exb_show_bottom',
	'exb_background_image',
	'exb_font_size',
);

foreach ( $exb_options as $exb_option ) {
	delete_option( $exb_option );
}

// Per-page settings from each page's ExpressBar box
$exb_meta_keys = array(
	'_exb_mode',
	'_exb_bar_text',
	'_exb_link_text',
	'_exb_link_url',
	'_exb_link_target',
);

foreach ( $exb_meta_keys as $exb_meta_key ) {
	delete_post_meta_by_key( $exb_meta_key );
}
