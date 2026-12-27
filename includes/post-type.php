<?php
/**
 * The rescue_pet post type, its details box and the admin list.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the post type. Labels follow what the rescue calls its animals.
 */
function rpets_register_post_type() {
	$one  = rpets_label();
	$many = rpets_label( true );
	register_post_type(
		RPETS_TYPE,
		array(
			'labels'        => array(
				'name'               => $many,
				'singular_name'      => $one,
				/* translators: %s: Pet */
				'add_new'            => sprintf( __( 'Add a %s', 'rescue-pets' ), strtolower( $one ) ),
				/* translators: %s: Pet */
				'add_new_item'       => sprintf( __( 'Add a %s', 'rescue-pets' ), strtolower( $one ) ),
				/* translators: %s: Pet */
				'edit_item'          => sprintf( __( 'Edit %s', 'rescue-pets' ), strtolower( $one ) ),
				/* translators: %s: Pet */
				'view_item'          => sprintf( __( 'View %s', 'rescue-pets' ), strtolower( $one ) ),
				/* translators: %s: Pets */
				'search_items'       => sprintf( __( 'Search %s', 'rescue-pets' ), strtolower( $many ) ),
				/* translators: %s: Pets */
				'not_found'          => sprintf( __( 'No %s yet', 'rescue-pets' ), strtolower( $many ) ),
				/* translators: %s: Pets */
				'all_items'          => sprintf( __( 'All %s', 'rescue-pets' ), strtolower( $many ) ),
				'menu_name'          => $many,
				'featured_image'     => __( 'Main photo', 'rescue-pets' ),
				'set_featured_image' => __( 'Set main photo', 'rescue-pets' ),
			),
			'public'        => true,
			'has_archive'   => rpets_opt( 'archive_slug' ),
			'rewrite'       => array( 'slug' => rpets_opt( 'archive_slug' ), 'with_front' => false ),
			'menu_icon'     => 'dashicons-pets',
			'menu_position' => 4,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
			'show_in_rest'  => true,
		)
	);
	// Photo sizes that never crop, so the whole animal always shows.
	add_image_size( 'rpets-card', 720, 900, false );
	add_image_size( 'rpets-large', 1600, 1600, false );
}
add_action( 'init', 'rpets_register_post_type' );

/**
 * Refresh links after the web addresses change.
 */
add_action(
	'init',
	function () {
		if ( get_option( 'rpets_flush_rewrite' ) ) {
			delete_option( 'rpets_flush_rewrite' );
			flush_rewrite_rules( false );
		}
	},
	99
);

/**
 * Meta boxes.
 */
function rpets_meta_boxes() {
	/* translators: %s: Pet */
	add_meta_box( 'rpets_details', sprintf( __( '%s details', 'rescue-pets' ), rpets_label() ), 'rpets_details_box', RPETS_TYPE, 'normal', 'high' );
	add_meta_box( 'rpets_source', __( 'Wagtopia or Petfinder data', 'rescue-pets' ), 'rpets_source_box', RPETS_TYPE, 'normal', 'default' );
	add_meta_box( 'rpets_flyer', __( 'Flyer and photos', 'rescue-pets' ), 'rpets_flyer_box', RPETS_TYPE, 'side', 'high' );
}
add_action( 'add_meta_boxes', 'rpets_meta_boxes' );

/**
 * Details box.
 *
 * @param WP_Post $post Post.
 */
function rpets_details_box( $post ) {
	wp_nonce_field( 'rpets_save', 'rpets_nonce' );
	$d = rpets_pet( $post->ID );
	if ( 'auto-draft' === $post->post_status ) {
		$d['spayed'] = $d['vaccinated'] = $d['microchipped'] = '1';
	}
	echo '<p class="rpets-tip">' . esc_html__( 'Write the story in the main text box above and set the main photo on the right. Everything below shows on the page and the flyer.', 'rescue-pets' ) . '</p>';
	echo '<div class="rpets-admin-grid">';
	$checks = '';
	foreach ( rpets_fields() as $key => $def ) {
		$name = 'rpets[' . $key . ']';
		$id   = 'rpets_f_' . $key;
		if ( 'checkbox' === $def[1] ) {
			if ( 'sync' === $key ) {
				continue;
			}
			$checks .= sprintf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label>', esc_attr( $name ), checked( $d[ $key ], '1', false ), esc_html( $def[0] ) );
			continue;
		}
		$wide = 'tagline' === $key ? ' rpets-wide' : '';
		echo '<div class="rpets-admin-field' . esc_attr( $wide ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $def[0] ) . '</label>';
		if ( 'select' === $def[1] ) {
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( $def[2] as $opt => $label ) {
				printf( '<option value="%s" %s>%s</option>', esc_attr( $opt ), selected( $d[ $key ], (string) $opt, false ), esc_html( $label ) );
			}
			echo '</select>';
		} else {
			printf( '<input type="text" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $d[ $key ] ) );
			if ( ! empty( $def[2] ) ) {
				echo '<p class="description">' . esc_html( $def[2] ) . '</p>';
			}
		}
		echo '</div>';
	}
	echo '<fieldset class="rpets-admin-checks rpets-wide"><legend>' . esc_html__( 'Vet care', 'rescue-pets' ) . '</legend>' . $checks . '</fieldset>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	if ( $d['source'] ) {
		$f = rpets_fields()['sync'];
		printf( '<div class="rpets-wide"><label><input type="checkbox" name="rpets[sync]" value="1" %1$s> %2$s</label><p class="description">%3$s</p></div>', checked( $d['sync'], '1', false ), esc_html( $f[0] ), esc_html( $f[2] ) );
	} else {
		printf( '<input type="hidden" name="rpets[sync]" value="%s">', esc_attr( $d['sync'] ) );
	}
	echo '</div>';
}

/**
 * Source box: where the pet came from and everything the source sent.
 *
 * @param WP_Post $post Post.
 */
function rpets_source_box( $post ) {
	$d    = rpets_pet( $post->ID );
	$data = rpets_source_data( $post->ID );
	if ( ! $d['source'] ) {
		esc_html_e( 'Added on this site. Pets synced from Wagtopia or Petfinder show everything those sites send here.', 'rescue-pets' );
		return;
	}
	$names = array( 'wagtopia' => 'Wagtopia', 'petfinder' => 'Petfinder' );
	$last  = (int) get_post_meta( $post->ID, '_rpets_synced_at', true );
	echo '<p>';
	/* translators: 1: Wagtopia, 2: time ago */
	echo esc_html( sprintf( __( 'From %1$s. Last updated %2$s ago.', 'rescue-pets' ), $names[ $d['source'] ] ?? $d['source'], $last ? human_time_diff( $last ) : '—' ) );
	if ( $d['source_url'] ) {
		echo ' <a href="' . esc_url( $d['source_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open listing', 'rescue-pets' ) . '</a>';
	}
	echo '</p>';
	if ( ! $data ) {
		return;
	}
	echo '<details><summary>' . esc_html__( 'Show everything that was sent', 'rescue-pets' ) . '</summary>';
	echo '<p class="description">' . esc_html__( 'Detail names on the left can be added to "Details to hide" in Rescue settings. Private-looking details are never shown on the site.', 'rescue-pets' ) . '</p>';
	echo '<table class="widefat striped rpets-data"><tbody>';
	foreach ( rpets_flatten( $data ) as $key => $val ) {
		$public = rpets_is_public_key( $key ) ? '' : ' <em>(' . esc_html__( 'never shown', 'rescue-pets' ) . ')</em>';
		printf( '<tr><th scope="row"><code>%1$s</code>%3$s</th><td>%2$s</td></tr>', esc_html( $key ), esc_html( wp_trim_words( wp_strip_all_tags( (string) $val ), 40 ) ), $public ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</tbody></table></details>';
}

/**
 * Flyer box.
 *
 * @param WP_Post $post Post.
 */
function rpets_flyer_box( $post ) {
	if ( 'publish' !== $post->post_status ) {
		esc_html_e( 'Publish to make a flyer.', 'rescue-pets' );
		return;
	}
	printf( '<p><a class="button button-primary" href="%s" target="_blank" rel="noopener">%s</a></p>', esc_url( rpets_flyer_url( $post->ID ) ), esc_html__( 'Open printable flyer', 'rescue-pets' ) );
	$n = count( rpets_photo_ids( $post->ID ) );
	/* translators: %d: number of photos */
	echo '<p>' . esc_html( sprintf( _n( '%d photo.', '%d photos.', $n, 'rescue-pets' ), $n ) ) . ' <a href="' . esc_url( rpets_manager_url( array( 'edit' => $post->ID ) ) ) . '">' . esc_html__( 'Add or remove photos in the Pet Manager', 'rescue-pets' ) . '</a></p>';
}

/**
 * Save details.
 *
 * @param int $post_id Post ID.
 */
function rpets_save_details( $post_id ) {
	if ( ! isset( $_POST['rpets_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rpets_nonce'] ) ), 'rpets_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$in = isset( $_POST['rpets'] ) ? (array) wp_unslash( $_POST['rpets'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	rpets_save_fields( $post_id, $in );
}
add_action( 'save_post_' . RPETS_TYPE, 'rpets_save_details' );

/**
 * Save the field values from a form.
 *
 * @param int   $post_id Post ID.
 * @param array $in      Raw values.
 */
function rpets_save_fields( $post_id, $in ) {
	foreach ( rpets_fields() as $key => $def ) {
		$val = isset( $in[ $key ] ) ? $in[ $key ] : '';
		if ( 'checkbox' === $def[1] ) {
			$val = $val ? '1' : '';
		} elseif ( 'select' === $def[1] ) {
			$val = array_key_exists( $val, $def[2] ) ? $val : '';
		} else {
			$val = sanitize_text_field( $val );
		}
		update_post_meta( $post_id, '_rpets_' . $key, $val );
	}
}

/**
 * Admin list columns.
 *
 * @param array $cols Columns.
 * @return array
 */
function rpets_columns( $cols ) {
	return array(
		'cb'           => $cols['cb'],
		'rpets_photo'  => __( 'Photo', 'rescue-pets' ),
		'title'        => __( 'Name', 'rescue-pets' ),
		'rpets_status' => __( 'Status', 'rescue-pets' ),
		'rpets_breed'  => __( 'Breed', 'rescue-pets' ),
		'rpets_age'    => __( 'Age', 'rescue-pets' ),
		'rpets_flyer'  => __( 'Flyer', 'rescue-pets' ),
		'date'         => $cols['date'],
	);
}
add_filter( 'manage_' . RPETS_TYPE . '_posts_columns', 'rpets_columns' );

/**
 * Column content.
 *
 * @param string $col Column.
 * @param int    $id  Post ID.
 */
function rpets_column( $col, $id ) {
	$d = rpets_pet( $id );
	switch ( $col ) {
		case 'rpets_photo':
			echo has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, 'thumbnail', array( 'class' => 'rpets-admin-thumb', 'alt' => '' ) ) : '<span class="rpets-admin-thumb is-empty"></span>';
			break;
		case 'rpets_status':
			printf( '<span class="rpets-pill is-%1$s">%2$s</span>', esc_attr( $d['status'] ), esc_html( rpets_status_label( $d['status'] ) ) );
			if ( $d['source'] ) {
				echo '<br><small>' . esc_html( 'wagtopia' === $d['source'] ? 'Wagtopia' : 'Petfinder' ) . '</small>';
			}
			break;
		case 'rpets_breed':
			echo esc_html( trim( $d['species'] . ( $d['species'] && $d['breed'] ? ' · ' : '' ) . $d['breed'] ) );
			break;
		case 'rpets_age':
			echo esc_html( trim( $d['age'] . ( $d['age_group'] ? ' (' . $d['age_group'] . ')' : '' ) ) );
			break;
		case 'rpets_flyer':
			if ( 'publish' === get_post_status( $id ) ) {
				printf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( rpets_flyer_url( $id ) ), esc_html__( 'Flyer', 'rescue-pets' ) );
			}
			break;
	}
}
add_action( 'manage_' . RPETS_TYPE . '_posts_custom_column', 'rpets_column', 10, 2 );

/**
 * Status filter above the admin list.
 *
 * @param string $post_type Post type.
 */
function rpets_status_filter( $post_type ) {
	if ( RPETS_TYPE !== $post_type ) {
		return;
	}
	$cur = isset( $_GET['rpets_status'] ) ? sanitize_key( $_GET['rpets_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	echo '<label class="screen-reader-text" for="rpets_status_filter">' . esc_html__( 'Filter by status', 'rescue-pets' ) . '</label><select id="rpets_status_filter" name="rpets_status"><option value="">' . esc_html__( 'All statuses', 'rescue-pets' ) . '</option>';
	foreach ( rpets_statuses() as $k => $label ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $k ), selected( $cur, $k, false ), esc_html( $label ) );
	}
	echo '</select>';
}
add_action( 'restrict_manage_posts', 'rpets_status_filter' );

/**
 * Apply filters: admin status filter, and the public list showing only animals still looking for homes.
 *
 * @param WP_Query $q Query.
 */
function rpets_queries( $q ) {
	if ( ! $q->is_main_query() ) {
		return;
	}
	if ( is_admin() ) {
		if ( RPETS_TYPE === $q->get( 'post_type' ) && ! empty( $_GET['rpets_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$q->set( 'meta_query', rpets_status_meta_query( array( sanitize_key( $_GET['rpets_status'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		return;
	}
	if ( $q->is_post_type_archive( RPETS_TYPE ) ) {
		$q->set( 'meta_query', rpets_status_meta_query( array( 'available', 'pending', 'soon' ) ) );
		$q->set( 'posts_per_page', (int) rpets_opt( 'per_page' ) );
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
	}
}
add_action( 'pre_get_posts', 'rpets_queries' );

/**
 * Admin styles.
 */
add_action(
	'admin_enqueue_scripts',
	function () {
		$screen = get_current_screen();
		if ( $screen && ( RPETS_TYPE === $screen->post_type ) ) {
			wp_enqueue_style( 'rpets-admin', RPETS_URL . 'assets/css/admin.css', array(), RPETS_VERSION );
		}
	}
);
