<?php
/*
 * Per-page bar settings: an ExpressBar box on the post and page edit screens
 * that lets each page follow the site-wide bar, show its own message, or
 * hide the bar. Stored as post meta:
 *
 *   _exb_mode         '' (absent) = site-wide, 'custom' or 'hide'
 *   _exb_bar_text     the page's message; blank uses the site-wide text
 *   _exb_link_text    the page's link text; blank means no link
 *   _exb_link_url
 *   _exb_link_target  '_blank' or absent
 *
 * The page's text is kept when it is switched back to the site-wide
 * message, so switching to "Custom message" again restores it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Post types that get the box: every public type except media. Change the
// list with the exb_page_post_types filter.
function exb_page_post_types() {
	$types = get_post_types( array( 'public' => true ) );
	unset( $types['attachment'] );
	return apply_filters( 'exb_page_post_types', array_values( $types ) );
}

// Who can set a page's bar. The bar is site-wide chrome that reviewers won't
// see in the post body, so it takes an editor (or admin), not an author or
// contributor. Change it with the exb_page_capability filter.
function exb_page_capability() {
	return apply_filters( 'exb_page_capability', 'edit_others_posts' );
}

function exb_add_page_meta_box() {
	if ( ! current_user_can( exb_page_capability() ) ) {
		return;
	}
	foreach ( exb_page_post_types() as $type ) {
		add_meta_box( 'exb-page-bar', __( 'ExpressBar', 'expressbar' ), 'exb_render_page_meta_box', $type, 'side' );
	}
}
add_action( 'add_meta_boxes', 'exb_add_page_meta_box' );

function exb_render_page_meta_box( $post ) {
	$mode = get_post_meta( $post->ID, '_exb_mode', true );
	$site_text = get_option( 'exb_bar_text' );
	if ( $site_text == '' ) {
		$site_text = __( 'Hello. Add your message here.', 'expressbar' );
	}

	wp_nonce_field( 'exb_save_page_bar', 'exb_page_bar_nonce' );
	?>
	<fieldset>
		<legend class="screen-reader-text"><?php esc_html_e( 'Bar on this page', 'expressbar' ); ?></legend>
		<label><input type="radio" name="exb_page_mode" value="" <?php checked( ! in_array( $mode, array( 'custom', 'hide' ), true ) ); ?>> <?php esc_html_e( 'Site-wide message', 'expressbar' ); ?></label><br>
		<label><input type="radio" name="exb_page_mode" value="custom" <?php checked( $mode, 'custom' ); ?>> <?php esc_html_e( 'Custom message', 'expressbar' ); ?></label><br>
		<label><input type="radio" name="exb_page_mode" value="hide" <?php checked( $mode, 'hide' ); ?>> <?php esc_html_e( 'Hide the bar', 'expressbar' ); ?></label>
	</fieldset>

	<div class="exb-page-custom">
		<p>
			<label for="exb_page_bar_text"><?php esc_html_e( 'Message', 'expressbar' ); ?></label>
			<input type="text" class="widefat" id="exb_page_bar_text" name="exb_page_bar_text" value="<?php echo esc_attr( get_post_meta( $post->ID, '_exb_bar_text', true ) ); ?>" placeholder="<?php echo esc_attr( $site_text ); ?>">
		</p>
		<p>
			<label for="exb_page_link_text"><?php esc_html_e( 'Link text', 'expressbar' ); ?></label>
			<input type="text" class="widefat" id="exb_page_link_text" name="exb_page_link_text" value="<?php echo esc_attr( get_post_meta( $post->ID, '_exb_link_text', true ) ); ?>">
		</p>
		<p>
			<label for="exb_page_link_url"><?php esc_html_e( 'Link URL', 'expressbar' ); ?></label>
			<input type="text" class="widefat" id="exb_page_link_url" name="exb_page_link_url" value="<?php echo esc_url( get_post_meta( $post->ID, '_exb_link_url', true ) ); ?>" placeholder="https://">
		</p>
		<p>
			<label><input type="checkbox" name="exb_page_link_target" value="_blank" <?php checked( get_post_meta( $post->ID, '_exb_link_target', true ), '_blank' ); ?>> <?php esc_html_e( 'Open link in a new tab', 'expressbar' ); ?></label>
		</p>
		<p class="description"><?php esc_html_e( 'Replaces the site-wide message and countdown on this page, and shows here even if this page type is not ticked under "Show ExpressBar on". Leave the message blank to use the site-wide text. The link shows only when both its text and URL are filled in.', 'expressbar' ); ?></p>
	</div>

	<p class="description exb-page-note"><?php esc_html_e( 'The bar must be turned on in Settings > ExpressBar.', 'expressbar' ); ?></p>
	<?php
}

// Hide the custom-message fields unless "Custom message" is selected.
// Browsers without :has() show them all the time.
function exb_page_meta_box_styles( $hook ) {
	if ( $hook !== 'post.php' && $hook !== 'post-new.php' ) {
		return;
	}
	wp_register_style( 'exb_page_bar', false, array(), EXB_VERSION );
	wp_enqueue_style( 'exb_page_bar' );
	wp_add_inline_style( 'exb_page_bar', '
		#exb-page-bar .exb-page-custom { margin-top: 12px; }
		#exb-page-bar .exb-page-custom label[for] { display: block; margin-bottom: 4px; }
		#exb-page-bar:not(:has(input[name="exb_page_mode"][value="custom"]:checked)) .exb-page-custom { display: none; }
		#exb-page-bar .exb-page-note { margin-top: 12px; }
	' );
}
add_action( 'admin_enqueue_scripts', 'exb_page_meta_box_styles' );

function exb_save_page_meta_box( $post_id ) {
	if ( ! isset( $_POST['exb_page_bar_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['exb_page_bar_nonce'] ) ), 'exb_save_page_bar' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( exb_page_capability() ) ) {
		return;
	}

	// save_post also fires for any other post saved during this request (a
	// menu item auto-added for a new page, a translation, a child post), and
	// $_POST still holds this box's fields. Only save to the post being edited.
	if ( ! isset( $_POST['post_ID'] ) || (int) $_POST['post_ID'] !== (int) $post_id ) {
		return;
	}
	if ( ! in_array( get_post_type( $post_id ), exb_page_post_types(), true ) ) {
		return;
	}

	$mode = isset( $_POST['exb_page_mode'] ) ? sanitize_key( wp_unslash( $_POST['exb_page_mode'] ) ) : '';

	$values = array(
		'_exb_mode'        => in_array( $mode, array( 'custom', 'hide' ), true ) ? $mode : '',
		'_exb_bar_text'    => isset( $_POST['exb_page_bar_text'] ) ? sanitize_text_field( wp_unslash( $_POST['exb_page_bar_text'] ) ) : '',
		'_exb_link_text'   => isset( $_POST['exb_page_link_text'] ) ? sanitize_text_field( wp_unslash( $_POST['exb_page_link_text'] ) ) : '',
		'_exb_link_url'    => isset( $_POST['exb_page_link_url'] ) ? esc_url_raw( wp_unslash( $_POST['exb_page_link_url'] ) ) : '',
		'_exb_link_target' => isset( $_POST['exb_page_link_target'] ) ? '_blank' : '',
	);

	// Store only what is set, so pages without their own setting carry no
	// ExpressBar meta at all
	foreach ( $values as $key => $value ) {
		if ( $value === '' ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
}
add_action( 'save_post', 'exb_save_page_meta_box' );

// Posts and pages that show their own message or hide the bar, for the
// list on the settings page.
function exb_pages_with_own_bar() {
	return get_posts( array(
		'post_type'      => exb_page_post_types(),
		'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
		'meta_key'       => '_exb_mode',
		'posts_per_page' => 200,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	) );
}
