<?php
/**
 * Pet Manager: a simple page for staff to add and update animals without the WordPress dashboard.
 *
 * - "Rescue manager" role: can add, edit and remove animals and upload photos. Logging in lands
 *   on the Pet Manager, and the regular dashboard sends them back there.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pet Manager URL.
 *
 * @param array $args Query args.
 * @return string
 */
function rpets_manager_url( $args = array() ) {
	return add_query_arg( $args, home_url( '/' . rpets_opt( 'manager_slug' ) . '/' ) );
}

/**
 * Can the current user use the Pet Manager?
 *
 * @return bool
 */
function rpets_can_manage() {
	return is_user_logged_in() && current_user_can( 'edit_posts' ) && current_user_can( 'upload_files' );
}

/**
 * Is the current user a rescue manager (and not an admin)?
 *
 * @return bool
 */
function rpets_is_rescue_manager() {
	$u = wp_get_current_user();
	return $u && in_array( 'rescue_manager', (array) $u->roles, true ) && ! current_user_can( 'manage_options' );
}

/**
 * The "Rescue manager" role (same name as the Sandy & the Crew theme's, so existing logins keep working).
 */
function rpets_add_role() {
	if ( get_role( 'rescue_manager' ) ) {
		return;
	}
	add_role(
		'rescue_manager',
		__( 'Rescue manager', 'rescue-pets' ),
		array(
			'read'                   => true,
			'edit_posts'             => true,
			'edit_others_posts'      => true,
			'edit_published_posts'   => true,
			'publish_posts'          => true,
			'delete_posts'           => true,
			'delete_others_posts'    => true,
			'delete_published_posts' => true,
			'upload_files'           => true,
		)
	);
}

/**
 * Link for the Pet Manager.
 */
function rpets_manager_rewrite() {
	add_rewrite_rule( '^' . preg_quote( rpets_opt( 'manager_slug' ), '/' ) . '/?$', 'index.php?rpets_manager=1', 'top' );
}

add_action(
	'init',
	function () {
		rpets_manager_rewrite();
		rpets_add_role();
		if ( get_option( 'rpets_rewrite_version' ) !== RPETS_VERSION ) {
			update_option( 'rpets_flush_rewrite', 1 );
			update_option( 'rpets_rewrite_version', RPETS_VERSION );
		}
	},
	15
);

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'rpets_manager';
		return $vars;
	}
);

/**
 * Serve the Pet Manager; send logged-out visitors to log in.
 */
function rpets_manager_route() {
	if ( ! get_query_var( 'rpets_manager' ) ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( rpets_manager_url() ) );
		exit;
	}
	if ( ! rpets_can_manage() ) {
		wp_die( esc_html__( 'Your account doesn\'t have access to the Pet Manager. Ask the site admin to give you the "Rescue manager" role.', 'rescue-pets' ), '', array( 'response' => 403 ) );
	}
	nocache_headers();
	include RPETS_DIR . 'templates/manager.php';
	exit;
}
add_action( 'template_redirect', 'rpets_manager_route', 1 );

/**
 * Rescue managers land on the Pet Manager after logging in.
 *
 * @param string           $to   Redirect.
 * @param string           $req  Requested.
 * @param WP_User|WP_Error $user User.
 * @return string
 */
function rpets_login_redirect( $to, $req, $user ) {
	if ( $user instanceof WP_User && in_array( 'rescue_manager', (array) $user->roles, true ) && ! $user->has_cap( 'manage_options' ) ) {
		return rpets_manager_url();
	}
	return $to;
}
add_filter( 'login_redirect', 'rpets_login_redirect', 10, 3 );

/**
 * Keep rescue managers out of the dashboard (uploads and background requests still work).
 */
function rpets_keep_out_of_admin() {
	if ( ! rpets_is_rescue_manager() || wp_doing_ajax() ) {
		return;
	}
	$file = basename( isset( $_SERVER['SCRIPT_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) : '' );
	if ( in_array( $file, array( 'admin-post.php', 'async-upload.php', 'profile.php' ), true ) ) {
		return;
	}
	wp_safe_redirect( rpets_manager_url() );
	exit;
}
add_action( 'admin_init', 'rpets_keep_out_of_admin' );

add_filter(
	'show_admin_bar',
	function ( $show ) {
		return rpets_is_rescue_manager() ? false : $show;
	}
);

/**
 * Upload one file and attach it to a pet.
 *
 * @param string $key    Field.
 * @param int    $pet_id Pet.
 * @param int    $index  Index in a multi-file field, or -1.
 * @return int|WP_Error
 */
function rpets_manager_upload( $key, $pet_id, $index = -1 ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	if ( $index >= 0 ) {
		$_FILES['rpets_one'] = array(); // phpcs:ignore WordPress.Security.NonceVerification
		foreach ( array( 'name', 'type', 'tmp_name', 'error', 'size' ) as $f ) {
			$_FILES['rpets_one'][ $f ] = $_FILES[ $key ][ $f ][ $index ]; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		}
		$key = 'rpets_one';
	}
	$att = media_handle_upload( $key, $pet_id, array(), array( 'test_form' => false, 'mimes' => array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif', 'heic' => 'image/heic' ) ) );
	if ( ! is_wp_error( $att ) ) {
		update_post_meta( $att, '_wp_attachment_image_alt', get_the_title( $pet_id ) );
	}
	return $att;
}

/**
 * Save from the Pet Manager form.
 */
function rpets_manager_save() {
	if ( ! rpets_can_manage() ) {
		wp_die( esc_html__( 'Not allowed.', 'rescue-pets' ) );
	}
	check_admin_referer( 'rpets_manager_save' );
	$id   = isset( $_POST['pet_id'] ) ? absint( $_POST['pet_id'] ) : 0;
	$name = isset( $_POST['pet_name'] ) ? sanitize_text_field( wp_unslash( $_POST['pet_name'] ) ) : '';
	if ( '' === $name ) {
		wp_safe_redirect( rpets_manager_url( array( $id ? 'edit' : 'new' => $id ? $id : 1, 'rpets_msg' => 'noname' ) ) );
		exit;
	}
	if ( $id && ( RPETS_TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) ) {
		wp_die( esc_html__( 'Not allowed.', 'rescue-pets' ) );
	}
	$post = array(
		'post_type'    => RPETS_TYPE,
		'post_title'   => $name,
		'post_content' => isset( $_POST['pet_story'] ) ? wp_kses_post( wpautop( wp_unslash( $_POST['pet_story'] ) ) ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		'post_status'  => 'publish',
	);
	if ( $id ) {
		$post['ID'] = $id;
		wp_update_post( $post );
	} else {
		$id = wp_insert_post( $post );
		if ( ! $id || is_wp_error( $id ) ) {
			wp_safe_redirect( rpets_manager_url( array( 'rpets_msg' => 'error' ) ) );
			exit;
		}
	}
	$in = isset( $_POST['rpets'] ) ? (array) wp_unslash( $_POST['rpets'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	rpets_save_fields( $id, $in );

	if ( ! empty( $_FILES['pet_photo']['name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$att = rpets_manager_upload( 'pet_photo', $id );
		if ( ! is_wp_error( $att ) ) {
			set_post_thumbnail( $id, $att );
		}
	}
	$gallery = array_filter( array_map( 'absint', (array) get_post_meta( $id, '_rpets_gallery', true ) ) );
	$remove  = isset( $_POST['remove_photo'] ) ? array_map( 'absint', (array) $_POST['remove_photo'] ) : array();
	$gallery = array_values( array_diff( $gallery, $remove ) );
	if ( ! empty( $_FILES['pet_more']['name'][0] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$count = count( $_FILES['pet_more']['name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		for ( $i = 0; $i < $count && count( $gallery ) < 20; $i++ ) {
			$att = rpets_manager_upload( 'pet_more', $id, $i );
			if ( ! is_wp_error( $att ) ) {
				$gallery[] = $att;
			}
		}
	}
	update_post_meta( $id, '_rpets_gallery', $gallery );
	wp_safe_redirect( rpets_manager_url( array( 'rpets_msg' => 'saved', 'pet' => $id ) ) );
	exit;
}
add_action( 'admin_post_rpets_manager_save', 'rpets_manager_save' );

/**
 * Quick status change.
 */
function rpets_manager_status() {
	if ( ! rpets_can_manage() ) {
		wp_die( esc_html__( 'Not allowed.', 'rescue-pets' ) );
	}
	check_admin_referer( 'rpets_manager_status' );
	$id     = isset( $_POST['pet_id'] ) ? absint( $_POST['pet_id'] ) : 0;
	$status = isset( $_POST['status'] ) ? sanitize_key( $_POST['status'] ) : '';
	if ( $id && RPETS_TYPE === get_post_type( $id ) && current_user_can( 'edit_post', $id ) && array_key_exists( $status, rpets_statuses() ) ) {
		update_post_meta( $id, '_rpets_status', $status );
	}
	$back = isset( $_POST['back'] ) ? sanitize_key( $_POST['back'] ) : '';
	wp_safe_redirect( rpets_manager_url( array_filter( array( 'show' => $back, 'rpets_msg' => 'status', 'pet' => $id ) ) ) );
	exit;
}
add_action( 'admin_post_rpets_manager_status', 'rpets_manager_status' );

/**
 * Remove a pet (to the trash, so an admin can restore it).
 */
function rpets_manager_remove() {
	if ( ! rpets_can_manage() ) {
		wp_die( esc_html__( 'Not allowed.', 'rescue-pets' ) );
	}
	check_admin_referer( 'rpets_manager_remove' );
	$id = isset( $_POST['pet_id'] ) ? absint( $_POST['pet_id'] ) : 0;
	if ( $id && RPETS_TYPE === get_post_type( $id ) && current_user_can( 'delete_post', $id ) ) {
		$name = get_the_title( $id );
		wp_trash_post( $id );
		wp_safe_redirect( rpets_manager_url( array( 'rpets_msg' => 'removed', 'name' => rawurlencode( $name ) ) ) );
		exit;
	}
	wp_safe_redirect( rpets_manager_url() );
	exit;
}
add_action( 'admin_post_rpets_manager_remove', 'rpets_manager_remove' );

/**
 * Login page: the site's name links home, and a short hello.
 */
add_filter(
	'login_headerurl',
	function () {
		return home_url( '/' );
	}
);
add_filter(
	'login_headertext',
	function () {
		return rpets_rescue_name();
	}
);
