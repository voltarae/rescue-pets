<?php
/**
 * Sync engine shared by Wagtopia and Petfinder: schedule, add or update pets, copy photos,
 * move pets that left to Happy Tails, and keep everything the source sent.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Is any sync turned on?
 *
 * @return bool
 */
function rpets_any_source_enabled() {
	return '1' === rpets_opt( 'wt_enabled' ) || '1' === rpets_opt( 'pf_enabled' );
}

/**
 * Turn the daily schedule on or off.
 *
 * @param bool $on On.
 */
function rpets_schedule( $on ) {
	$next = wp_next_scheduled( 'rpets_daily_sync' );
	if ( $on && ! $next ) {
		wp_schedule_event( time() + 120, 'daily', 'rpets_daily_sync' );
	} elseif ( ! $on && $next ) {
		wp_clear_scheduled_hook( 'rpets_daily_sync' );
	}
}

/**
 * Daily run: every source that's turned on.
 */
function rpets_daily_sync() {
	if ( '1' === rpets_opt( 'wt_enabled' ) ) {
		rpets_wagtopia_sync();
	}
	if ( '1' === rpets_opt( 'pf_enabled' ) ) {
		rpets_petfinder_sync();
	}
}
add_action( 'rpets_daily_sync', 'rpets_daily_sync' );

/**
 * Save the last result for a source.
 *
 * @param string $source  Source.
 * @param string $message Message.
 * @param bool   $ok      Worked.
 * @return array
 */
function rpets_sync_log( $source, $message, $ok = true ) {
	$log            = (array) get_option( 'rpets_sync_log', array() );
	$log[ $source ] = array(
		'time'    => time(),
		'message' => $message,
		'ok'      => $ok,
	);
	update_option( 'rpets_sync_log', $log, false );
	return $log[ $source ];
}

/**
 * Last result for a source.
 *
 * @param string $source Source.
 * @return array|null
 */
function rpets_sync_last( $source ) {
	$log = (array) get_option( 'rpets_sync_log', array() );
	return $log[ $source ] ?? null;
}

/**
 * Does a species pass the "Only these animals" setting?
 *
 * @param string $species Species.
 * @param string $allowed Comma list.
 * @return bool
 */
function rpets_species_allowed( $species, $allowed ) {
	$allowed = array_filter( array_map( 'strtolower', array_map( 'trim', explode( ',', (string) $allowed ) ) ) );
	if ( ! $allowed ) {
		return true;
	}
	$species = strtolower( trim( (string) $species ) );
	foreach ( $allowed as $a ) {
		if ( $species === $a || rtrim( $a, 's' ) === $species ) {
			return true;
		}
	}
	return false;
}

/**
 * Add or update one pet from a source.
 *
 * @param string $source Source key ("wagtopia" or "petfinder").
 * @param array  $p      name, source_id, species, fields, story, tagline, photos, link, status, raw.
 * @return string "added", "updated" or "kept".
 */
function rpets_upsert( $source, $p ) {
	$sid       = (string) $p['source_id'];
	$fill_only = false;
	$statuses = array( 'publish', 'draft', 'pending', 'private' );
	$existing = get_posts(
		array(
			'post_type'   => RPETS_TYPE,
			'post_status' => $statuses,
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => '_rpets_source', 'value' => $source ),
				array( 'key' => '_rpets_source_id', 'value' => $sid ),
			),
		)
	);
	// Not linked yet: match an animal already here with the same name and no source, so nothing is doubled.
	if ( ! $existing && '' !== $p['name'] ) {
		$existing = get_posts(
			array(
				'post_type'   => RPETS_TYPE,
				'post_status' => $statuses,
				'title'       => $p['name'],
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_query'  => array( array( 'key' => '_rpets_source_id', 'compare' => 'NOT EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( $existing ) {
			update_post_meta( $existing[0], '_rpets_sync', '1' );
			$fill_only = true; // First match by name: only fill what's missing, keep what was written here.
		}
	}

	$result = 'updated';
	if ( $existing ) {
		$id = (int) $existing[0];
		if ( '1' !== get_post_meta( $id, '_rpets_sync', true ) ) {
			return 'kept';
		}
		if ( '' === trim( get_post_field( 'post_content', $id ) ) && '' !== $p['story'] ) {
			wp_update_post( array( 'ID' => $id, 'post_content' => $p['story'] ) );
		}
	} else {
		$id = wp_insert_post(
			array(
				'post_type'    => RPETS_TYPE,
				'post_status'  => 'publish',
				'post_title'   => '' !== $p['name'] ? $p['name'] : rpets_label(),
				'post_content' => $p['story'],
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return 'kept';
		}
		update_post_meta( $id, '_rpets_sync', '1' );
		$result = 'added';
	}

	update_post_meta( $id, '_rpets_source', $source );
	update_post_meta( $id, '_rpets_source_id', $sid );
	update_post_meta( $id, '_rpets_source_url', esc_url_raw( (string) $p['link'] ) );
	update_post_meta( $id, '_rpets_synced_at', time() );
	update_post_meta( $id, '_rpets_source_data', wp_slash( wp_json_encode( $p['raw'] ) ) );

	$fields = (array) $p['fields'];
	if ( ! empty( $p['species'] ) ) {
		$fields['species'] = $p['species'];
	}
	foreach ( $fields as $key => $val ) {
		if ( $fill_only && '' !== (string) get_post_meta( $id, '_rpets_' . $key, true ) ) {
			continue;
		}
		if ( '' !== (string) $val ) {
			update_post_meta( $id, '_rpets_' . $key, sanitize_text_field( $val ) );
		}
	}
	if ( ! empty( $p['tagline'] ) && '' === (string) get_post_meta( $id, '_rpets_tagline', true ) ) {
		update_post_meta( $id, '_rpets_tagline', sanitize_text_field( $p['tagline'] ) );
	}

	// Status: a hand-set "pending" or "coming soon" is kept while the source just says available.
	$now = (string) get_post_meta( $id, '_rpets_status', true );
	$new = $p['status'];
	if ( 'available' === $new && in_array( $now, array( 'pending', 'soon' ), true ) ) {
		$new = $now;
	}
	update_post_meta( $id, '_rpets_status', $new );

	rpets_sync_photos( $id, (array) $p['photos'], $p['name'], (int) rpets_opt( 'wt_photos' ) );
	return $result;
}

/**
 * Copy new source photos into the Media Library. The first becomes the main photo if there is none.
 *
 * @param int    $id     Post ID.
 * @param array  $urls   Photo URLs, best first.
 * @param string $name   Pet name, for alt text.
 * @param int    $max    Max photos.
 */
function rpets_sync_photos( $id, $urls, $name, $max ) {
	if ( ! $urls ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$have    = (array) get_post_meta( $id, '_rpets_photo_urls', true );
	$gallery = array_filter( array_map( 'absint', (array) get_post_meta( $id, '_rpets_gallery', true ) ) );
	$count   = count( rpets_photo_ids( $id ) );
	foreach ( array_slice( array_values( array_unique( $urls ) ), 0, max( 1, $max ) ) as $url ) {
		if ( in_array( $url, $have, true ) || $count >= max( 1, $max ) ) {
			continue;
		}
		$att = media_sideload_image( esc_url_raw( $url ), $id, $name, 'id' );
		$have[] = $url; // Don't retry a photo that failed, every day.
		if ( is_wp_error( $att ) ) {
			continue;
		}
		/* translators: %s: pet name */
		update_post_meta( $att, '_wp_attachment_image_alt', sprintf( __( '%s, up for adoption', 'rescue-pets' ), $name ) );
		if ( ! has_post_thumbnail( $id ) ) {
			set_post_thumbnail( $id, $att );
		} else {
			$gallery[] = $att;
		}
		$count++;
	}
	update_post_meta( $id, '_rpets_photo_urls', $have );
	update_post_meta( $id, '_rpets_gallery', array_values( array_unique( $gallery ) ) );
}

/**
 * Synced pets that are no longer listed have been adopted. Only runs when the source answered
 * with at least one pet, so a source outage can never empty the site.
 *
 * @param string $source Source.
 * @param array  $seen   Source IDs still listed.
 * @param array  $species_allowed Comma list from settings; pets of other species are left alone.
 * @return int Moved.
 */
function rpets_mark_gone( $source, $seen, $species_allowed = '' ) {
	if ( ! $seen ) {
		return 0;
	}
	$gone = get_posts(
		array(
			'post_type'   => RPETS_TYPE,
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'AND',
				array( 'key' => '_rpets_source', 'value' => $source ),
				array( 'key' => '_rpets_source_id', 'value' => array_map( 'strval', $seen ), 'compare' => 'NOT IN' ),
				array( 'key' => '_rpets_sync', 'value' => '1' ),
				array( 'key' => '_rpets_status', 'value' => array( 'available', 'pending', 'soon' ), 'compare' => 'IN' ),
			),
		)
	);
	$moved = 0;
	foreach ( $gone as $id ) {
		if ( ! rpets_species_allowed( get_post_meta( $id, '_rpets_species', true ), $species_allowed ) ) {
			continue;
		}
		update_post_meta( $id, '_rpets_status', 'adopted' );
		$moved++;
	}
	return $moved;
}

/**
 * Result line.
 *
 * @param string $site   Wagtopia or Petfinder.
 * @param int    $found  Found.
 * @param array  $counts added, updated, kept.
 * @param int    $moved  Moved to Happy Tails.
 * @return string
 */
function rpets_sync_summary( $site, $found, $counts, $moved ) {
	/* translators: 1: number, 2: Pets, 3: Wagtopia, 4: added, 5: updated, 6: moved */
	return sprintf( __( 'Found %1$d %2$s on %3$s: %4$d added, %5$d updated, %6$d moved to Happy Tails.', 'rescue-pets' ), $found, strtolower( 1 === $found ? rpets_label() : rpets_label( true ) ), $site, $counts['added'], $counts['updated'], $moved );
}

/**
 * The full record a source sent for a pet.
 *
 * @param int $id Post ID.
 * @return array
 */
function rpets_source_data( $id ) {
	$raw = get_post_meta( $id, '_rpets_source_data', true );
	$arr = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
	return is_array( $arr ) ? $arr : array();
}

/**
 * Flatten nested data to "key.sub" => scalar. Lists of plain values are joined.
 *
 * @param array  $data   Data.
 * @param string $prefix Prefix.
 * @return array
 */
function rpets_flatten( $data, $prefix = '' ) {
	$out = array();
	foreach ( (array) $data as $k => $v ) {
		$key = '' === $prefix ? (string) $k : $prefix . '.' . $k;
		if ( is_array( $v ) ) {
			$scalars = array_filter( $v, 'is_scalar' );
			if ( $v && count( $scalars ) === count( $v ) && array_keys( $v ) === range( 0, count( $v ) - 1 ) ) {
				$out[ $key ] = implode( ', ', array_map( 'strval', $v ) );
			} else {
				$out += rpets_flatten( $v, $key );
			}
		} elseif ( is_bool( $v ) ) {
			$out[ $key ] = $v ? 'Yes' : 'No';
		} elseif ( null !== $v ) {
			$out[ $key ] = (string) $v;
		}
	}
	return $out;
}

/**
 * Can this detail be shown on the public site? Contact details, addresses, chip numbers,
 * internal IDs, links and photos never are.
 *
 * @param string $key Flattened key.
 * @return bool
 */
function rpets_is_public_key( $key ) {
	$k = strtolower( $key );
	$private = '/(^|[._])(id|ids|uuid|token|key|secret|slug|url|urls|link|links|href|image|images|photo|photos|picture|pictures|thumb|thumbnail|video|videos|media|email|phone|mobile|cell|address|street|zip|postal|postcode|lat|lng|latitude|longitude|geo|coordinates|microchip_number|microchip_id|chip_number|chip_id|tag_number|license|owner|foster|adopter|intake|surrender|created|updated|modified|deleted|_at|timestamp|shelter|organization|org|internal|notes|private|password|api|status_changed|sort|position|order|rank|score)([._]|$)/';
	if ( preg_match( $private, $k ) ) {
		return false;
	}
	if ( preg_match( '/(_id|_ids|_url|_at|_token|_email|_phone)$/', $k ) ) {
		return false;
	}
	return (bool) apply_filters( 'rpets_is_public_key', true, $key );
}

/**
 * Every extra detail the source sent that isn't already shown, ready to display.
 *
 * @param int   $id    Post ID.
 * @param array $shown Lowercase keys already on the page.
 * @return array label => value
 */
function rpets_extra_details( $id, $shown = array() ) {
	if ( '1' !== rpets_opt( 'show_extra' ) ) {
		return array();
	}
	$hide = array_filter( array_map( 'strtolower', array_map( 'trim', preg_split( '/[\r\n,]+/', rpets_opt( 'hide_keys' ) ) ) ) );
	$skip = array_merge(
		array( 'name', 'description', 'story', 'bio', 'animal', 'species', 'type', 'status', 'no_longer_available', 'dont_show_in_public_search', 'primary_breed', 'secondary_breed', 'breed', 'breeds.primary', 'breeds.secondary', 'mix', 'mixed', 'breeds.mixed', 'age', 'date_of_birth', 'sex', 'gender', 'size', 'weight', 'color', 'colors.primary', 'adoption_fee', 'fee', 'tagline', 'environment.dogs', 'environment.cats', 'environment.children', 'attributes.spayed_neutered', 'attributes.shots_current', 'attributes.house_trained', 'tags', 'good_with_dogs', 'ok_with_dogs', 'dogs_ok', 'good_with_cats', 'ok_with_cats', 'cats_ok', 'good_with_kids', 'good_with_children', 'ok_with_kids', 'kids_ok', 'spayed_neutered', 'spayed', 'neutered', 'altered', 'fixed', 'shots_current', 'vaccinations_up_to_date', 'up_to_date_on_vaccinations', 'vaccinated', 'microchipped', 'is_microchipped', 'has_microchip', 'house_trained', 'housetrained', 'house_broken', 'housebroken', 'age_group', 'age_category', 'age_in_words', 'age_text', 'pet_age', 'weight_unit', 'weight_units', 'primary_color', 'coat_color', 'adoption_status', 'pet_name', 'animal_type', 'size_category', 'current_weight', 'adoption_fees' ),
		$shown,
		$hide
	);
	$out = array();
	foreach ( rpets_flatten( rpets_source_data( $id ) ) as $key => $val ) {
		$val = trim( wp_strip_all_tags( html_entity_decode( (string) $val, ENT_QUOTES ) ) );
		$lk  = strtolower( $key );
		if ( '' === $val || in_array( $lk, $skip, true ) || ! rpets_is_public_key( $key ) || preg_match( '#^https?://#', $val ) ) {
			continue;
		}
		if ( in_array( strtolower( $val ), array( 'unknown', 'n/a', 'null', 'none', '0000-00-00' ), true ) ) {
			continue;
		}
		$label = rpets_humanize( preg_replace( '/^(attributes|environment|details|info|pet)\./', '', $key ) );
		if ( isset( $out[ $label ] ) ) {
			continue;
		}
		if ( 'Yes' === $val || 'No' === $val || 'true' === $val || 'false' === $val ) {
			$val = in_array( $val, array( 'Yes', 'true' ), true ) ? __( 'Yes', 'rescue-pets' ) : __( 'No', 'rescue-pets' );
		}
		$out[ $label ] = wp_trim_words( $val, 60 );
	}
	return apply_filters( 'rpets_extra_details', $out, $id );
}

/**
 * Sync-now buttons and results, shown at the top of Rescue settings.
 */
function rpets_sync_panel() {
	$sources = array(
		'wagtopia'  => array( 'Wagtopia', rpets_opt( 'wt_shelter' ) ),
		'petfinder' => array( 'Petfinder', rpets_opt( 'pf_key' ) && rpets_opt( 'pf_org' ) ),
	);
	echo '<div class="rpets-sync-panel">';
	foreach ( $sources as $key => $s ) {
		$last = rpets_sync_last( $key );
		echo '<section class="rpets-sync-card"><h2>' . esc_html( $s[0] ) . '</h2><p>';
		if ( $last ) {
			/* translators: 1: time ago, 2: message */
			echo esc_html( sprintf( __( 'Last checked %1$s ago. %2$s', 'rescue-pets' ), human_time_diff( $last['time'] ), $last['message'] ) );
		} else {
			esc_html_e( 'Not checked yet.', 'rescue-pets' );
		}
		echo '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="rpets_sync_now"><input type="hidden" name="source" value="' . esc_attr( $key ) . '">';
		wp_nonce_field( 'rpets_sync_now' );
		/* translators: %s: Wagtopia */
		submit_button( sprintf( __( 'Check %s now', 'rescue-pets' ), $s[0] ), 'secondary', 'submit', false, $s[1] ? array() : array( 'disabled' => 'disabled' ) );
		if ( ! $s[1] ) {
			echo '<p class="description">' . esc_html( 'wagtopia' === $key ? __( 'Add your Wagtopia shelter ID below first.', 'rescue-pets' ) : __( 'Add the Petfinder organization ID, key and secret below first.', 'rescue-pets' ) ) . '</p>';
		}
		echo '</form></section>';
	}
	echo '</div>';
}
add_action( 'rpets_settings_top', 'rpets_sync_panel' );

/**
 * Run a sync from a button (settings page or Pet Manager).
 */
function rpets_sync_now() {
	if ( ! rpets_can_manage() ) {
		wp_die( esc_html__( 'Not allowed.', 'rescue-pets' ) );
	}
	check_admin_referer( 'rpets_sync_now' );
	$source = isset( $_POST['source'] ) ? sanitize_key( $_POST['source'] ) : 'wagtopia';
	$result = 'petfinder' === $source ? rpets_petfinder_sync() : rpets_wagtopia_sync();
	$back   = isset( $_POST['back'] ) && 'manager' === $_POST['back'] ? rpets_manager_url( array( 'rpets_msg' => 'synced', 'source' => $source ) ) : admin_url( 'edit.php?post_type=' . RPETS_TYPE . '&page=rpets-settings&rpets_synced=' . $source );
	unset( $result );
	wp_safe_redirect( $back );
	exit;
}
add_action( 'admin_post_rpets_sync_now', 'rpets_sync_now' );

/**
 * Result notice after a sync.
 */
add_action(
	'rpets_settings_notices',
	function () {
		if ( empty( $_GET['rpets_synced'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$last = rpets_sync_last( sanitize_key( $_GET['rpets_synced'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $last ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', $last['ok'] ? 'success' : 'error', esc_html( $last['message'] ) );
		}
	}
);
