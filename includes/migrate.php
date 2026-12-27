<?php
/**
 * Bring animals over from the Sandy & the Crew theme (post type "dog", fields "_sc_*").
 *
 * Each dog keeps its post ID, name, story, photos, slug and comments. Every _sc_ field is copied to
 * the matching _rpets_ field and the old fields are left in place, so "Undo" puts everything back.
 * Settings (contact, links, donations, Petfinder and Wagtopia) come over too.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * IDs of theme dogs waiting to come over.
 *
 * @return int[]
 */
function rpets_migrate_candidates() {
	global $wpdb;
	return array_map(
		'intval',
		$wpdb->get_col( "SELECT DISTINCT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE p.post_type = 'dog' AND p.post_status <> 'auto-draft' AND m.meta_key LIKE '\\_sc\\_%'" ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	);
}

/**
 * Panel at the top of Rescue settings.
 */
function rpets_migrate_panel() {
	$ids  = rpets_migrate_candidates();
	$done = (array) get_option( 'rpets_migrated', array() );
	if ( ! $ids && ! $done ) {
		return;
	}
	echo '<div class="rpets-migrate notice notice-info inline">';
	if ( $ids ) {
		/* translators: %d: number of dogs */
		echo '<h2>' . esc_html( sprintf( _n( 'Bring over %d dog from the Sandy & the Crew theme', 'Bring over %d dogs from the Sandy & the Crew theme', count( $ids ), 'rescue-pets' ), count( $ids ) ) ) . '</h2>';
		echo '<p>' . esc_html__( 'Each dog keeps its name, story, photos, details and web address. The theme\'s settings come over too. Nothing is deleted, and you can undo this.', 'rescue-pets' ) . '</p>';
		if ( 'sandy-crew' === get_template() ) {
			echo '<p><strong>' . esc_html__( 'Switch to your new theme first.', 'rescue-pets' ) . '</strong> ' . esc_html__( 'While the Sandy & the Crew theme is active, it shows its own Dogs pages and the moved dogs won\'t appear there.', 'rescue-pets' ) . '</p>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="rpets_migrate">';
		wp_nonce_field( 'rpets_migrate' );
		submit_button( __( 'Bring them over', 'rescue-pets' ), 'primary', 'submit', false );
		echo '</form>';
	} else {
		/* translators: %d: number */
		echo '<p>' . esc_html( sprintf( _n( '%d dog was brought over from the Sandy & the Crew theme.', '%d dogs were brought over from the Sandy & the Crew theme.', count( $done ), 'rescue-pets' ), count( $done ) ) ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="rpets_migrate_undo">';
		wp_nonce_field( 'rpets_migrate_undo' );
		submit_button( __( 'Undo and give them back to the theme', 'rescue-pets' ), 'secondary', 'submit', false );
		echo '</form>';
	}
	echo '</div>';
}
add_action( 'rpets_settings_top', 'rpets_migrate_panel', 5 );

/**
 * Do the move.
 *
 * @return int Moved.
 */
function rpets_migrate_run() {
	global $wpdb;
	$ids   = rpets_migrate_candidates();
	$moved = (array) get_option( 'rpets_migrated', array() );
	foreach ( $ids as $id ) {
		$meta = get_post_meta( $id );
		foreach ( $meta as $key => $values ) {
			if ( 0 !== strpos( $key, '_sc_' ) ) {
				continue;
			}
			$new = '_rpets_' . substr( $key, 4 );
			delete_post_meta( $id, $new );
			foreach ( $values as $v ) {
				add_post_meta( $id, $new, maybe_unserialize( $v ) );
			}
		}
		// Old keep-in-sync flags and source links.
		$pf_id = get_post_meta( $id, '_sc_pf_id', true );
		$wt_id = get_post_meta( $id, '_sc_wt_id', true );
		if ( $wt_id ) {
			update_post_meta( $id, '_rpets_source', 'wagtopia' );
			update_post_meta( $id, '_rpets_source_id', (string) $wt_id );
			update_post_meta( $id, '_rpets_source_url', (string) get_post_meta( $id, '_sc_wt_url', true ) );
			update_post_meta( $id, '_rpets_sync', get_post_meta( $id, '_sc_wt_sync', true ) ? '1' : (string) get_post_meta( $id, '_sc_pf_sync', true ) );
		} elseif ( $pf_id ) {
			update_post_meta( $id, '_rpets_source', 'petfinder' );
			update_post_meta( $id, '_rpets_source_id', (string) $pf_id );
			update_post_meta( $id, '_rpets_source_url', (string) get_post_meta( $id, '_sc_pf_url', true ) );
			update_post_meta( $id, '_rpets_sync', (string) get_post_meta( $id, '_sc_pf_sync', true ) );
		}
		if ( '' === (string) get_post_meta( $id, '_rpets_sync', true ) ) {
			update_post_meta( $id, '_rpets_sync', get_post_meta( $id, '_sc_wt_sync', true ) || get_post_meta( $id, '_sc_pf_sync', true ) ? '1' : '' );
		}
		if ( '' === (string) get_post_meta( $id, '_rpets_species', true ) ) {
			update_post_meta( $id, '_rpets_species', 'Dog' );
		}
		$wpdb->update( $wpdb->posts, array( 'post_type' => RPETS_TYPE ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clean_post_cache( $id );
		$moved[] = $id;
	}
	update_option( 'rpets_migrated', array_values( array_unique( $moved ) ), false );

	// Settings: take the theme's values where ours are still empty.
	$old = (array) get_option( 'sc_settings', array() );
	if ( $old ) {
		$cur = wp_parse_args( (array) get_option( 'rpets_settings', array() ), rpets_defaults() );
		$map = array( 'application_url', 'foster_url', 'phone', 'email', 'location', 'service_area', 'venmo', 'paypal', 'instagram', 'facebook', 'adoptapet_url', 'petfinder_url', 'pf_org', 'pf_key', 'pf_secret', 'pf_enabled', 'wt_enabled' );
		foreach ( $map as $k ) {
			if ( ! empty( $old[ $k ] ) && ( '' === $cur[ $k ] || '0' === $cur[ $k ] ) ) {
				$cur[ $k ] = $old[ $k ];
			}
		}
		foreach ( array( 'wt_org', 'wt_shelter', 'wagtopia_id' ) as $k ) {
			if ( ! empty( $old[ $k ] ) && '' === $cur['wt_shelter'] ) {
				$cur['wt_shelter'] = rpets_clean_shelter_id( $old[ $k ] );
			}
		}
		if ( $ids && 'Pet' === $cur['singular'] ) {
			$cur['singular']     = 'Dog';
			$cur['plural']       = 'Dogs';
			$cur['archive_slug'] = 'dogs';
			$cur['manager_slug'] = 'dog-manager';
		}
		update_option( 'rpets_settings', $cur );
		rpets_schedule( '1' === $cur['wt_enabled'] || '1' === $cur['pf_enabled'] );
	}
	update_option( 'rpets_flush_rewrite', 1 );
	return count( $ids );
}

/**
 * Undo: give the dogs back to the theme. Their _sc_ fields were never touched.
 *
 * @return int
 */
function rpets_migrate_undo_run() {
	global $wpdb;
	$ids = (array) get_option( 'rpets_migrated', array() );
	foreach ( $ids as $id ) {
		if ( RPETS_TYPE === get_post_type( $id ) ) {
			$wpdb->update( $wpdb->posts, array( 'post_type' => 'dog' ), array( 'ID' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			clean_post_cache( $id );
		}
	}
	delete_option( 'rpets_migrated' );
	update_option( 'rpets_flush_rewrite', 1 );
	return count( $ids );
}

add_action(
	'admin_post_rpets_migrate',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'rescue-pets' ) );
		}
		check_admin_referer( 'rpets_migrate' );
		$n = rpets_migrate_run();
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . RPETS_TYPE . '&page=rpets-settings&rpets_moved=' . $n ) );
		exit;
	}
);

add_action(
	'admin_post_rpets_migrate_undo',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'rescue-pets' ) );
		}
		check_admin_referer( 'rpets_migrate_undo' );
		rpets_migrate_undo_run();
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . RPETS_TYPE . '&page=rpets-settings&rpets_undone=1' ) );
		exit;
	}
);

add_action(
	'rpets_settings_notices',
	function () {
		if ( isset( $_GET['rpets_moved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$n = absint( $_GET['rpets_moved'] ); // phpcs:ignore WordPress.Security.NonceVerification
			/* translators: %d: number */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( '%d dog brought over.', '%d dogs brought over.', $n, 'rescue-pets' ), $n ) ) . '</p></div>';
		}
		if ( isset( $_GET['rpets_undone'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Undone. The dogs are back with the theme.', 'rescue-pets' ) . '</p></div>';
		}
	}
);
