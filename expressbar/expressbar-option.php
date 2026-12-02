<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Create the settings page under Settings and register its options
add_action( 'admin_menu', 'exb_create_menu' );
add_action( 'admin_init', 'exb_register_settings' );

function exb_create_menu() {
	add_submenu_page( 'options-general.php', 'ExpressBar', 'ExpressBar', 'manage_options', 'expressbar', 'exb_settings_page' );
}

function exb_register_settings() {
	// Plain text fields (radios, checkboxes, dates) — strip tags, no markup allowed.
	$exb_textfield_array = array(
		//General Setting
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

		//Configure ExpressBar countdown
		'exbcd_time_left',
		'exbcd_link_target',

		//Configure ExpressBar
		'exb_link_target',
		'exb_link_style',

		//Text content
		'exb_bar_text',
		'exb_link_text',
		'exbcd_text',
		'exbcd_link_text',

		//Typography — font-family stack; blank inherits the theme font.
		'exb_font_family',
	);

	$text_args = array(
		'type'              => 'string',
		'sanitize_callback' => 'sanitize_text_field',
		'default'           => NULL,
	);

	foreach ( $exb_textfield_array as $value ) {
		register_setting( 'exb-settings-group', $value, $text_args );
	}

	// Color fields — must be a valid hex color or empty.
	$exb_color_array = array(
		'exb_background_color',
		'exb_font_color',
		'exb_border_color',
		'exb_link_color',
		'exb_button_color',
	);

	$color_args = array(
		'type'              => 'string',
		'sanitize_callback' => 'sanitize_hex_color',
		'default'           => NULL,
	);

	foreach ( $exb_color_array as $value ) {
		register_setting( 'exb-settings-group', $value, $color_args );
	}

	// Link URLs — sanitize_text_field would strip percent-encoded characters
	// (%20, %C3%A9) and break the link.
	$url_args = array(
		'type'              => 'string',
		'sanitize_callback' => 'esc_url_raw',
		'default'           => NULL,
	);
	register_setting( 'exb-settings-group', 'exb_link_url', $url_args );
	register_setting( 'exb-settings-group', 'exbcd_link_url', $url_args );

	// exb_custom_style (custom CSS from older versions) is deliberately not
	// registered: the form has no field for it, and options.php blanks any
	// registered option missing from the form on every save. It is still
	// printed, stripped of tags, by exb_inline_css().
}

function exb_settings_page() {
	$exb_enable = get_option('exb_enable');
	$exb_link_target = get_option('exb_link_target');
	$expcd_use = get_option('expcd_use');
	$exbcd_link_target = get_option('exbcd_link_target');
	$exb_link_style = get_option('exb_link_style');

	// Countdown rows show only while the countdown is on
	$exb_hide = 'hide';
	if ( $expcd_use == 'yes' ) {
		$exb_hide = '';
	}

	// Button color shows only for the button link style
	$exb_button_color_hide = 'hide';
	if ( $exb_link_style != '' ) {
		$exb_button_color_hide = '';
	}

	// Color fields fall back to the bar's default palette
	$exb_background_color = get_option('exb_background_color');
	if ( $exb_background_color == '' ) {
		$exb_background_color = '#3B3B4F';
	}
	$exb_font_color = get_option('exb_font_color');
	if ( $exb_font_color == '' ) {
		$exb_font_color = '#fff';
	}
	$exb_link_color = get_option('exb_link_color');
	if ( $exb_link_color == '' ) {
		$exb_link_color = '#fff';
	}
	$exb_button_color = get_option('exb_button_color');
	if ( $exb_button_color == '' ) {
		$exb_button_color = '#333';
	}
?>
<div class="wrap">
<h2><?php esc_html_e( 'ExpressBar Settings', 'expressbar' ); ?></h2>

<form method="post" action="options.php">
    <?php settings_fields( 'exb-settings-group' ); ?>
    <?php do_settings_sections( 'exb-settings-group' ); ?>

	<?php do_action( 'exb_preview' ); ?>
    <div id="exb-steps">
		<h3><?php esc_html_e( 'General Settings', 'expressbar' ); ?></h3>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable ExpressBar?', 'expressbar' ); ?></th>
				<td>
					<label style="margin-right: 50px;"><input type="radio" name="exb_enable" value="no" <?php checked( $exb_enable !== 'yes' ); ?>><?php esc_html_e( 'No', 'expressbar' ); ?></label>
					<label style="margin-right: 50px;"><input type="radio" name="exb_enable" value="yes" <?php checked( $exb_enable, 'yes' ); ?>><?php esc_html_e( 'Yes', 'expressbar' ); ?></label>
				</td>
			</tr>

			<tr valign="top">
				<th scope="row"><?php esc_html_e( 'Start on', 'expressbar' ); ?></th>
				<td>
					<input class="regular-text exb_time_picker" type="text" name="exb_start" value="<?php echo esc_attr( get_option('exb_start') ); ?>" />
					<span class="description"><?php esc_html_e( 'Leave blank if you want to start the bar immediately!', 'expressbar' ); ?></span>
				</td>
			</tr>

			<tr valign="top">
				<th scope="row"><?php esc_html_e( 'Stop on', 'expressbar' ); ?></th>
				<td>
					<input class="regular-text exb_time_picker" type="text" name="exb_end" value="<?php echo esc_attr( get_option('exb_end') ); ?>" />
					<span class="description"><?php esc_html_e( 'Leave blank if you do not want to close the bar!', 'expressbar' ); ?></span>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php esc_html_e( 'Hide ExpressBar', 'expressbar' ); ?></th>
				<td>
					<label style="margin-right: 50px;"><input type="checkbox" name="exb_responsive_extra_small" value="true" <?php checked( (bool) get_option('exb_responsive_extra_small') ); ?>> <?php esc_html_e( 'Phones < 768px', 'expressbar' ); ?> </label>

					<label style="margin-right: 50px;"><input type="checkbox" name="exb_responsive_small" value="true" <?php checked( (bool) get_option('exb_responsive_small') ); ?>><?php esc_html_e( '768px &le; Tablets < 992px ', 'expressbar' ); ?></label>

					<label style="margin-right: 50px;"><input type="checkbox" name="exb_responsive_medium" value="true" <?php checked( (bool) get_option('exb_responsive_medium') ); ?>><?php esc_html_e( '992 &le; Desktops < 1200 ', 'expressbar' ); ?></label>

					<label style="margin-right: 50px;"><input type="checkbox" name="exb_responsive_large" value="true" <?php checked( (bool) get_option('exb_responsive_large') ); ?>><?php esc_html_e( 'Desktops (≥1200px)', 'expressbar' ); ?></label>
				</td>
			</tr>
			<tr>
				<td style="padding-top: 0; padding-bottom: 0; "></td>
				<td style="padding-top: 0; padding-bottom: 0; "><span class="description"><?php esc_html_e( 'Don\'t select any if you want to display the bar on all devices', 'expressbar' ); ?></span>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php esc_html_e( 'Show ExpressBar on', 'expressbar' ); ?></th>
				<td>
					<label style="margin-right: 50px;"><input type="checkbox" name="exb_front_page" value="true" <?php checked( (bool) get_option('exb_front_page') ); ?>> <?php esc_html_e( 'Front Page', 'expressbar' ); ?> </label>

					<label style="margin-right: 50px;"><input type="checkbox" name="exb_archives" value="true" <?php checked( (bool) get_option('exb_archives') ); ?>><?php esc_html_e( 'Archives', 'expressbar' ); ?></label>

					<label style="margin-right: 50px;"><input type="checkbox" name="exb_tags" value="true" <?php checked( (bool) get_option('exb_tags') ); ?>><?php esc_html_e( 'Tags', 'expressbar' ); ?></label>

					<label style="margin-right: 50px;"><input type="checkbox" name="exb_single_post" value="true" <?php checked( (bool) get_option('exb_single_post') ); ?>><?php esc_html_e( ' Single Posts', 'expressbar' ); ?></label>

					<label style="margin-right: 50px;"><input type="checkbox" name="exb_single_page" value="true" <?php checked( (bool) get_option('exb_single_page') ); ?>><?php esc_html_e( 'Single Pages', 'expressbar' ); ?></label>
				</td>
			</tr>
			<tr>
				<td style="padding-top: 0; padding-bottom: 0; "></td>
				<td style="padding-top: 0; padding-bottom: 0; "><span class="description"><?php esc_html_e( 'Don\'t select any if you want to display the bar on all pages', 'expressbar' ); ?></span>
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Text Message Settings', 'expressbar' ); ?></h3>
		<table class="form-table">
			<tr valign="top">
				<th scope="row"><?php esc_html_e( 'Text Message', 'expressbar' ); ?></th>
				<td>
					<input class="regular-text" type="text" name="exb_bar_text" placeholder="<?php esc_attr_e( 'Hello. Add your message here.', 'expressbar' ); ?>" value="<?php echo esc_attr( get_option('exb_bar_text') ); ?>" />
				</td>
			</tr>

			<tr>
				<th scope="row"><?php esc_html_e( 'Link Text', 'expressbar' ); ?></th>
				<td>
					<input class="regular-text" type="text" name="exb_link_text" placeholder="<?php esc_attr_e( 'Add your link text here.', 'expressbar' ); ?>" value="<?php echo esc_attr( get_option('exb_link_text') ); ?>" />
				</td>
			</tr>

			<tr class="exb-link-url">
				<th scope="row"><?php esc_html_e( 'Link URL', 'expressbar' ); ?></th>
				<td>
					<input class="regular-text" type="text" name="exb_link_url" placeholder="<?php esc_attr_e( 'http://yoursite.com', 'expressbar' ); ?>" value="<?php echo esc_url( get_option('exb_link_url') ); ?>" />
				</td>
			</tr>

			<tr class="exb-link-target">
				<th scope="row"><?php esc_html_e( 'Open link in a new tab?', 'expressbar' ); ?></th>
				<td>
					<label style="margin-right: 50px;"><input type="radio" name="exb_link_target" value="_self" <?php checked( $exb_link_target !== '_blank' ); ?>> <?php esc_html_e( 'No', 'expressbar' ); ?> </label>

					<label style="margin-right: 50px;"><input type="radio" name="exb_link_target" value="_blank" <?php checked( $exb_link_target, '_blank' ); ?>> <?php esc_html_e( 'Yes', 'expressbar' ); ?> </label>
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Page-Specific Messages', 'expressbar' ); ?></h3>
		<p class="description"><?php esc_html_e( 'These pages show their own message or hide the bar. Change them in the ExpressBar box on each page\'s edit screen.', 'expressbar' ); ?></p>
		<?php $exb_pages = exb_pages_with_own_bar(); ?>
		<?php if ( $exb_pages ) : ?>
		<table class="widefat striped exb-page-list">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Page', 'expressbar' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Bar', 'expressbar' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $exb_pages as $exb_page ) : ?>
				<?php
					$exb_page_title = get_the_title( $exb_page );
					if ( $exb_page_title === '' ) {
						$exb_page_title = __( '(no title)', 'expressbar' );
					}
					$exb_page_text = get_post_meta( $exb_page->ID, '_exb_bar_text', true );
					$exb_page_link = get_post_meta( $exb_page->ID, '_exb_link_text', true );
					if ( get_post_meta( $exb_page->ID, '_exb_link_url', true ) == '' ) {
						$exb_page_link = '';
					}
				?>
				<tr>
					<td>
						<a href="<?php echo esc_url( get_edit_post_link( $exb_page->ID, 'raw' ) ); ?>"><?php echo esc_html( $exb_page_title ); ?></a>
						<?php if ( $exb_page->post_status !== 'publish' ) : ?>
							&mdash; <?php echo esc_html( get_post_status_object( $exb_page->post_status )->label ); ?>
						<?php endif; ?>
					</td>
					<td>
						<?php if ( get_post_meta( $exb_page->ID, '_exb_mode', true ) === 'hide' ) : ?>
							<?php esc_html_e( 'Hidden', 'expressbar' ); ?>
						<?php else : ?>
							<?php if ( $exb_page_text !== '' ) : ?>
								<?php echo esc_html( $exb_page_text ); ?>
							<?php else : ?>
								<em><?php esc_html_e( 'Site-wide text', 'expressbar' ); ?></em>
							<?php endif; ?>
							<?php if ( $exb_page_link !== '' ) : ?>
								&middot; <?php
									/* translators: %s: the page's link text */
									printf( esc_html__( 'Link: %s', 'expressbar' ), esc_html( $exb_page_link ) );
								?>
							<?php else : ?>
								&middot; <?php esc_html_e( 'No link', 'expressbar' ); ?>
							<?php endif; ?>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php else : ?>
		<p><?php esc_html_e( 'No pages have their own message yet.', 'expressbar' ); ?></p>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Countdown Settings', 'expressbar' ); ?></h3>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Use Countdown?', 'expressbar' ); ?></th>
				<td>
					<label style="margin-right: 50px;"><input type="radio" name="expcd_use" value="no" <?php checked( $expcd_use !== 'yes' ); ?>> <?php esc_html_e( 'No', 'expressbar' ); ?> </label>

					<label style="margin-right: 50px;"><input type="radio" name="expcd_use" value="yes" <?php checked( $expcd_use, 'yes' ); ?>> <?php esc_html_e( 'Yes', 'expressbar' ); ?> </label>
				</td>
			</tr>

			<tr valign="top" class="exbcd <?php echo esc_attr( $exb_hide ); ?>">
				<th scope="row"><?php esc_html_e( 'Countdown Time to', 'expressbar' ); ?></th>
				<td>
					<input class="regular-text exb_time_picker" type="text" name="exbcd_time_left" value="<?php echo esc_attr( get_option('exbcd_time_left') ); ?>" />
					<span class="description"><?php esc_html_e( 'This time is based on the server time of your site!', 'expressbar' ); ?></span>
				</td>
			</tr>

			<tr valign="top" class="exbcd <?php echo esc_attr( $exb_hide ); ?>">
				<th scope="row"><?php esc_html_e( 'Countdown Text', 'expressbar' ); ?></th>
				<td>
					<input class="regular-text" type="text" name="exbcd_text" placeholder="<?php esc_attr_e( 'Hello. Add your message here.', 'expressbar' ); ?>" value="<?php echo esc_attr( get_option('exbcd_text') ); ?>" />
				</td>
			</tr>

			<tr valign="top" class="exbcd <?php echo esc_attr( $exb_hide ); ?>">
				<th scope="row"><?php esc_html_e( 'Countdown Link Text', 'expressbar' ); ?></th>
				<td>
					<input class="regular-text" type="text" name="exbcd_link_text" placeholder="<?php esc_attr_e( 'Add your link text here.', 'expressbar' ); ?>" value="<?php echo esc_attr( get_option('exbcd_link_text') ); ?>" />
				</td>
			</tr>

			<tr valign="top" class="exbcd <?php echo esc_attr( $exb_hide ); ?>">
				<th scope="row"><?php esc_html_e( 'Countdown Link URL', 'expressbar' ); ?></th>
				<td>
					<input class="regular-text" type="text" name="exbcd_link_url" placeholder="<?php esc_attr_e( 'http://yoursite.com', 'expressbar' ); ?>" value="<?php echo esc_url( get_option('exbcd_link_url') ); ?>" />
				</td>
			</tr>

			<tr class="exb-link-target exbcd <?php echo esc_attr( $exb_hide ); ?>">
				<th scope="row"><?php esc_html_e( 'Open link in a new tab?', 'expressbar' ); ?></th>
				<td>
					<label style="margin-right: 50px;"><input type="radio" name="exbcd_link_target" value="_self" <?php checked( $exbcd_link_target !== '_blank' ); ?>> <?php esc_html_e( 'No', 'expressbar' ); ?> </label>
					<label style="margin-right: 50px;"><input type="radio" name="exbcd_link_target" value="_blank" <?php checked( $exbcd_link_target, '_blank' ); ?>> <?php esc_html_e( 'Yes', 'expressbar' ); ?> </label>
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Style settings', 'expressbar' ); ?></h3>
		<table class="form-table">

			<tr valign="top">
				<th scope="row"><?php esc_html_e( 'Font Family', 'expressbar' ); ?></th>
				<td>
					<input class="regular-text exb_font_family" type="text" name="exb_font_family" value="<?php echo esc_attr( get_option('exb_font_family') ); ?>" placeholder="<?php esc_attr_e( 'Inherit from theme', 'expressbar' ); ?>" />
					<p class="description"><?php echo wp_kses( __( 'Leave blank to use your theme&rsquo;s font. To override, enter a font-family stack, e.g. <code>&quot;Helvetica Neue&quot;, Helvetica, Arial, sans-serif</code>.', 'expressbar' ), array( 'code' => array() ) ); ?></p>
				</td>
			</tr>

			<tr valign="top">
				<th scope="row"><?php esc_html_e( 'Background Color', 'expressbar' ); ?></th>
				<td><input class="regular-text color_picker exb_background_color" type="text" name="exb_background_color" value="<?php echo esc_attr( $exb_background_color ); ?>" /></td>
			</tr>

			<tr valign="top">
				<th scope="row"><?php esc_html_e( 'Text Color', 'expressbar' ); ?></th>
				<td><input class="regular-text color_picker exb_font_color" type="text" name="exb_font_color" value="<?php echo esc_attr( $exb_font_color ); ?>" /></td>
			</tr>

			<tr valign="top">
				<th scope="row"><?php esc_html_e( 'Bar Border Color', 'expressbar' ); ?></th>
				<td><input class="regular-text color_picker exb_border_color" type="text" name="exb_border_color" value="<?php echo esc_attr( get_option('exb_border_color') ); ?>" /></td>
			</tr>

			<tr valign="top" class="exb-link-color">
				<th scope="row"><?php esc_html_e( 'Link Color', 'expressbar' ); ?></th>
				<td><input class="regular-text color_picker exb_link_color" type="text" name="exb_link_color" value="<?php echo esc_attr( $exb_link_color ); ?>" /></td>
			</tr>

			<tr class="exb-link-style">
				<th scope="row"><?php esc_html_e( 'Link style', 'expressbar' ); ?></th>
				<td>
					<label style="margin-right: 50px;"><input type="radio" name="exb_link_style" value="exb-button" <?php checked( $exb_link_style, 'exb-button' ); ?>><?php esc_html_e( 'Button', 'expressbar' ); ?></label>
					<label style="margin-right: 50px;"><input type="radio" name="exb_link_style" value="" <?php checked( $exb_link_style !== 'exb-button' ); ?>><?php esc_html_e( 'Hyperlink', 'expressbar' ); ?></label>
				</td>
			</tr>

			<tr valign="top" class="exb-button-color <?php echo esc_attr( $exb_button_color_hide ); ?>">
				<th scope="row"><?php esc_html_e( 'Button Color', 'expressbar' ); ?></th>
				<td><input class="regular-text color_picker exb_button_color" type="text" name="exb_button_color" value="<?php echo esc_attr( $exb_button_color ); ?>" /></td>
			</tr>
		</table>
	</div>
    <?php submit_button(); ?>
    <p class="submit">
		<input type="button" id="exb_reset_cookie" class="button" value="<?php esc_attr_e( 'Reset Cookie', 'expressbar' ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( '_exb_reset_cookie' ) ); ?>">
		<span class="ajax-load">
			<span><?php esc_html_e( 'Success', 'expressbar' ); ?></span>
			<img src="<?php echo esc_url( EXB_PATH . 'assets/img/ajax-loader.gif' ); ?>" alt="">
		</span>
    </p>
</form>
</div>
<?php }

// Ajax
if( ! function_exists('exb_reset_cookie') ) {
	function exb_reset_cookie() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'You do not have permission to do that.', 'expressbar' ) );
		}

		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if( ! wp_verify_nonce( $nonce, '_exb_reset_cookie' ) ) {
			wp_send_json_error( __( 'Your session expired. Reload the page and try again.', 'expressbar' ) );
		}

		$exb_reset_cookie_value = get_option( 'exb_reset_cookie', 2 );
		if ( $exb_reset_cookie_value >= 2 ) {
			$exb_reset_cookie_value = intval($exb_reset_cookie_value) + 1;
			update_option( 'exb_reset_cookie', $exb_reset_cookie_value );
		}

		wp_send_json_success( $exb_reset_cookie_value );
	}
	add_action( 'wp_ajax_exb-reset-cookie', 'exb_reset_cookie' );
}
