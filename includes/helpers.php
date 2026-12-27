<?php
/**
 * Shared helpers: settings, pet fields, statuses, queries and icons.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Setting defaults. Nothing here is specific to one rescue.
 *
 * @return array
 */
function rpets_defaults() {
	return array(
		// Rescue.
		'rescue_name'     => '',
		'singular'        => 'Pet',
		'plural'          => 'Pets',
		'archive_slug'    => 'pets',
		'manager_slug'    => 'pet-manager',
		'phone'           => '',
		'email'           => '',
		'location'        => '',
		'service_area'    => '',
		// Links.
		'application_url' => '',
		'foster_url'      => '',
		'instagram'       => '',
		'facebook'        => '',
		'wagtopia_url'    => '',
		'petfinder_url'   => '',
		'adoptapet_url'   => '',
		// Donations.
		'donate_url'      => '',
		'venmo'           => '',
		'paypal'          => '',
		'cashapp'         => '',
		// Display.
		'accent'          => '',
		'show_extra'      => '1',
		'hide_keys'       => '',
		'per_page'        => '48',
		// Wagtopia.
		'wt_enabled'      => '0',
		'wt_shelter'      => '',
		'wt_species'      => '',
		'wt_photos'       => '8',
		// Petfinder.
		'pf_enabled'      => '0',
		'pf_org'          => '',
		'pf_key'          => '',
		'pf_secret'       => '',
		'pf_species'      => '',
		// Housekeeping.
		'delete_data'     => '0',
	);
}

/**
 * Read one setting.
 *
 * @param string $key Key.
 * @return string
 */
function rpets_opt( $key ) {
	$opts = wp_parse_args( (array) get_option( 'rpets_settings', array() ), rpets_defaults() );
	return isset( $opts[ $key ] ) ? (string) $opts[ $key ] : '';
}

/**
 * The rescue's name: the setting, or the site title.
 *
 * @return string
 */
function rpets_rescue_name() {
	$name = rpets_opt( 'rescue_name' );
	return '' !== $name ? $name : get_bloginfo( 'name' );
}

/**
 * "Pet" / "Pets" (or "Dog" / "Dogs") as the rescue calls them.
 *
 * @param bool $plural Plural.
 * @return string
 */
function rpets_label( $plural = false ) {
	$v = rpets_opt( $plural ? 'plural' : 'singular' );
	return '' !== $v ? $v : ( $plural ? __( 'Pets', 'rescue-pets' ) : __( 'Pet', 'rescue-pets' ) );
}

/**
 * Adoption statuses.
 *
 * @return array
 */
function rpets_statuses() {
	return array(
		'available' => __( 'Available', 'rescue-pets' ),
		'pending'   => __( 'Adoption pending', 'rescue-pets' ),
		'soon'      => __( 'Coming soon', 'rescue-pets' ),
		'adopted'   => __( 'Adopted', 'rescue-pets' ),
	);
}

/**
 * Status label.
 *
 * @param string $status Key.
 * @return string
 */
function rpets_status_label( $status ) {
	$s = rpets_statuses();
	return isset( $s[ $status ] ) ? $s[ $status ] : '';
}

/**
 * Species choices.
 *
 * @return array
 */
function rpets_species_list() {
	return apply_filters(
		'rpets_species',
		array(
			''        => '—',
			'Dog'     => __( 'Dog', 'rescue-pets' ),
			'Cat'     => __( 'Cat', 'rescue-pets' ),
			'Rabbit'  => __( 'Rabbit', 'rescue-pets' ),
			'Bird'    => __( 'Bird', 'rescue-pets' ),
			'Horse'   => __( 'Horse', 'rescue-pets' ),
			'Reptile' => __( 'Reptile', 'rescue-pets' ),
			'Small animal' => __( 'Small animal', 'rescue-pets' ),
			'Other'   => __( 'Other', 'rescue-pets' ),
		)
	);
}

/**
 * Pet fields: key => [label, type, options or help]. Stored as _rpets_{key}.
 * The keys match the Sandy & the Crew theme's _sc_ fields, so moved pets keep everything.
 *
 * @return array
 */
function rpets_fields() {
	$yn = array( '' => __( 'Not sure', 'rescue-pets' ), 'yes' => __( 'Yes', 'rescue-pets' ), 'no' => __( 'No', 'rescue-pets' ) );
	return array(
		'status'       => array( __( 'Status', 'rescue-pets' ), 'select', rpets_statuses() ),
		'species'      => array( __( 'Species', 'rescue-pets' ), 'select', rpets_species_list() ),
		'tagline'      => array( __( 'One-line intro', 'rescue-pets' ), 'text', __( 'Shown on cards and flyers. For example "Sweet, gentle and great on a leash."', 'rescue-pets' ) ),
		'breed'        => array( __( 'Breed', 'rescue-pets' ), 'text', '' ),
		'age'          => array( __( 'Age', 'rescue-pets' ), 'text', __( 'For example "2 years" or "8 months"', 'rescue-pets' ) ),
		'age_group'    => array( __( 'Age group', 'rescue-pets' ), 'select', array( '' => '—', 'Baby' => __( 'Baby', 'rescue-pets' ), 'Puppy' => __( 'Puppy', 'rescue-pets' ), 'Kitten' => __( 'Kitten', 'rescue-pets' ), 'Young' => __( 'Young', 'rescue-pets' ), 'Adult' => __( 'Adult', 'rescue-pets' ), 'Senior' => __( 'Senior', 'rescue-pets' ) ) ),
		'sex'          => array( __( 'Sex', 'rescue-pets' ), 'select', array( '' => '—', 'Female' => __( 'Female', 'rescue-pets' ), 'Male' => __( 'Male', 'rescue-pets' ) ) ),
		'size'         => array( __( 'Size', 'rescue-pets' ), 'select', array( '' => '—', 'Small' => __( 'Small', 'rescue-pets' ), 'Medium' => __( 'Medium', 'rescue-pets' ), 'Large' => __( 'Large', 'rescue-pets' ), 'Extra large' => __( 'Extra large', 'rescue-pets' ) ) ),
		'weight'       => array( __( 'Weight', 'rescue-pets' ), 'text', __( 'For example "45 lbs"', 'rescue-pets' ) ),
		'color'        => array( __( 'Color', 'rescue-pets' ), 'text', '' ),
		'good_dogs'    => array( __( 'Good with dogs', 'rescue-pets' ), 'select', $yn ),
		'good_cats'    => array( __( 'Good with cats', 'rescue-pets' ), 'select', $yn ),
		'good_kids'    => array( __( 'Good with kids', 'rescue-pets' ), 'select', $yn ),
		'spayed'       => array( __( 'Spayed or neutered', 'rescue-pets' ), 'checkbox', '' ),
		'vaccinated'   => array( __( 'Up to date on shots', 'rescue-pets' ), 'checkbox', '' ),
		'microchipped' => array( __( 'Microchipped', 'rescue-pets' ), 'checkbox', '' ),
		'housetrained' => array( __( 'House trained', 'rescue-pets' ), 'checkbox', '' ),
		'fee'          => array( __( 'Adoption fee', 'rescue-pets' ), 'text', __( 'Optional. For example "$250"', 'rescue-pets' ) ),
		'sync'         => array( __( 'Keep this pet updated from Wagtopia or Petfinder', 'rescue-pets' ), 'checkbox', __( 'Turn off to stop the daily sync changing this pet. Text written here is never overwritten either way.', 'rescue-pets' ) ),
	);
}

/**
 * Get all info for a pet, with defaults.
 *
 * @param int $id Post ID.
 * @return array
 */
function rpets_pet( $id = 0 ) {
	$id  = $id ? (int) $id : get_the_ID();
	$out = array();
	foreach ( array_keys( rpets_fields() ) as $key ) {
		$out[ $key ] = (string) get_post_meta( $id, '_rpets_' . $key, true );
	}
	if ( '' === $out['status'] ) {
		$out['status'] = 'available';
	}
	$out['source']     = (string) get_post_meta( $id, '_rpets_source', true );
	$out['source_url'] = (string) get_post_meta( $id, '_rpets_source_url', true );
	return $out;
}

/**
 * Photo IDs for a pet: main photo first, then the gallery, no repeats.
 *
 * @param int $id Post ID.
 * @return int[]
 */
function rpets_photo_ids( $id ) {
	$ids = array();
	$main = (int) get_post_thumbnail_id( $id );
	if ( $main ) {
		$ids[] = $main;
	}
	foreach ( (array) get_post_meta( $id, '_rpets_gallery', true ) as $gid ) {
		$gid = absint( $gid );
		if ( $gid && ! in_array( $gid, $ids, true ) && wp_attachment_is_image( $gid ) ) {
			$ids[] = $gid;
		}
	}
	return $ids;
}

/**
 * Meta query for statuses. Pets with no status saved count as available.
 *
 * @param array $statuses Status keys.
 * @return array
 */
function rpets_status_meta_query( $statuses ) {
	$q = array(
		'relation' => 'OR',
		array(
			'key'     => '_rpets_status',
			'value'   => $statuses,
			'compare' => 'IN',
		),
	);
	if ( in_array( 'available', $statuses, true ) ) {
		$q[] = array(
			'key'     => '_rpets_status',
			'compare' => 'NOT EXISTS',
		);
	}
	return $q;
}

/**
 * Query pets.
 *
 * @param array  $statuses Status keys.
 * @param int    $limit    Max.
 * @param string $species  Optional species, or comma list.
 * @return WP_Post[]
 */
function rpets_get_pets( $statuses, $limit = -1, $species = '' ) {
	$meta = array( 'relation' => 'AND', rpets_status_meta_query( $statuses ) );
	$species = array_filter( array_map( 'trim', explode( ',', (string) $species ) ) );
	if ( $species ) {
		$meta[] = array(
			'key'     => '_rpets_species',
			'value'   => array_map( 'ucfirst', array_map( 'strtolower', $species ) ),
			'compare' => 'IN',
		);
	}
	return get_posts(
		array(
			'post_type'      => RPETS_TYPE,
			'posts_per_page' => $limit,
			'meta_query'     => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		)
	);
}

/**
 * Short facts for cards and flyers, for example "Female · Adult · Medium".
 *
 * @param array $d Pet.
 * @return array
 */
function rpets_short_facts( $d ) {
	return array_values( array_filter( array( $d['sex'], $d['age'] ? $d['age'] : $d['age_group'], $d['size'], $d['breed'] ) ) );
}

/**
 * Vet checklist items.
 *
 * @param array $d Pet.
 * @return array
 */
function rpets_vet_items( $d ) {
	$fix = 'Female' === $d['sex'] ? __( 'Spayed', 'rescue-pets' ) : ( 'Male' === $d['sex'] ? __( 'Neutered', 'rescue-pets' ) : __( 'Spayed or neutered', 'rescue-pets' ) );
	return array(
		'spayed'       => array( $fix, '1' === $d['spayed'] ),
		'vaccinated'   => array( __( 'Up to date on shots', 'rescue-pets' ), '1' === $d['vaccinated'] ),
		'microchipped' => array( __( 'Microchipped', 'rescue-pets' ), '1' === $d['microchipped'] ),
	);
}

/**
 * True when all three vet items are done.
 *
 * @param array $d Pet.
 * @return bool
 */
function rpets_vet_done( $d ) {
	return '1' === $d['spayed'] && '1' === $d['vaccinated'] && '1' === $d['microchipped'];
}

/**
 * Vet checklist markup.
 *
 * @param array $d Pet.
 * @return string
 */
function rpets_vet_list( $d ) {
	$out = '<ul class="rpets-vet">';
	foreach ( rpets_vet_items( $d ) as $item ) {
		$out .= sprintf(
			'<li class="%1$s">%2$s<span>%3$s%4$s</span></li>',
			$item[1] ? 'is-done' : 'is-todo',
			rpets_icon( $item[1] ? 'check' : 'clock' ),
			esc_html( $item[0] ),
			$item[1] ? '' : ' <small>' . esc_html__( 'before adoption', 'rescue-pets' ) . '</small>'
		);
	}
	if ( '1' === $d['housetrained'] ) {
		$out .= '<li class="is-done">' . rpets_icon( 'check' ) . '<span>' . esc_html__( 'House trained', 'rescue-pets' ) . '</span></li>';
	}
	return $out . '</ul>';
}

/**
 * "Good with" list markup.
 *
 * @param array $d Pet.
 * @return string
 */
function rpets_good_with( $d ) {
	$good = array(
		'good_dogs' => __( 'Dogs', 'rescue-pets' ),
		'good_cats' => __( 'Cats', 'rescue-pets' ),
		'good_kids' => __( 'Kids', 'rescue-pets' ),
	);
	$out = '<ul class="rpets-goodwith">';
	foreach ( $good as $key => $label ) {
		$v     = $d[ $key ];
		$state = 'yes' === $v ? __( 'yes', 'rescue-pets' ) : ( 'no' === $v ? __( 'no', 'rescue-pets' ) : __( 'not sure yet', 'rescue-pets' ) );
		$out  .= sprintf(
			'<li class="is-%1$s">%2$s<span>%3$s<span class="rpets-sr">: %4$s</span></span></li>',
			esc_attr( $v ? $v : 'unknown' ),
			rpets_icon( 'yes' === $v ? 'check' : ( 'no' === $v ? 'xmark' : 'question' ) ),
			esc_html( $label ),
			esc_html( $state )
		);
	}
	return $out . '</ul>';
}

/**
 * Small solid icons in the Font Awesome style. Decorative: hidden from screen readers.
 *
 * @param string $name Icon.
 * @return string
 */
function rpets_icon( $name ) {
	$paths = array(
		'paw'      => 'M7.5 9.6c1.3 0 2.2-1.4 2.2-3.1S8.8 3.4 7.5 3.4 5.3 4.8 5.3 6.5s.9 3.1 2.2 3.1zm9 0c1.3 0 2.2-1.4 2.2-3.1s-.9-3.1-2.2-3.1-2.2 1.4-2.2 3.1.9 3.1 2.2 3.1zM3.9 14.5c1.1 0 2-1.2 2-2.7S5 9.1 3.9 9.1s-2 1.2-2 2.7.9 2.7 2 2.7zm16.2 0c1.1 0 2-1.2 2-2.7s-.9-2.7-2-2.7-2 1.2-2 2.7.9 2.7 2 2.7zM12 11.2c-2.8 0-6.3 4.2-6.3 6.8 0 1.6 1.2 2.6 2.9 2.6 1.4 0 2.3-.8 3.4-.8s2 .8 3.4.8c1.7 0 2.9-1 2.9-2.6 0-2.6-3.5-6.8-6.3-6.8z',
		'heart'    => 'M12 21.2l-1.4-1.3C5.4 15.3 2 12.2 2 8.4 2 5.3 4.4 3 7.5 3c1.7 0 3.4.8 4.5 2.1C13.1 3.8 14.8 3 16.5 3 19.6 3 22 5.3 22 8.4c0 3.8-3.4 6.9-8.6 11.5L12 21.2z',
		'check'    => 'M9 16.6 4.7 12.3 3.3 13.7 9 19.4 20.7 7.7l-1.4-1.4z',
		'xmark'    => 'M18.3 7.1 16.9 5.7 12 10.6 7.1 5.7 5.7 7.1 10.6 12l-4.9 4.9 1.4 1.4 4.9-4.9 4.9 4.9 1.4-1.4-4.9-4.9z',
		'question' => 'M11 18h2v-2h-2v2zm1-14a4 4 0 0 0-4 4h2a2 2 0 1 1 4 0c0 2-3 1.8-3 5h2c0-2.3 3-2.5 3-5a4 4 0 0 0-4-4z',
		'clock'    => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 10.6 3.3 2-1 1.7L11 13.5V7h2v5.6z',
		'phone'    => 'M6.6 10.8a15.2 15.2 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.6 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.6 3.6a1 1 0 0 1-.25 1L6.6 10.8z',
		'envelope' => 'M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm9 7.2L4 7.3V17h16V7.3l-8 4.9zM5.2 7l6.8 4.2L18.8 7H5.2z',
		'location' => 'M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z',
		'print'    => 'M7 3h10v4H7V3zM5 8h14a3 3 0 0 1 3 3v6h-4v4H6v-4H2v-6a3 3 0 0 1 3-3zm3 7v4h8v-4H8zm10-4.5a1 1 0 1 0 0 2 1 1 0 0 0 0-2z',
		'external' => 'M14 3h7v7h-2V6.4l-8.3 8.3-1.4-1.4L17.6 5H14V3zM5 5h6v2H5v12h12v-6h2v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z',
		'house'    => 'M12 3 2 11.5h3V21h5.5v-6h3v6H19v-9.5h3L12 3z',
		'camera'   => 'M9 4 7.2 6H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-3.2L15 4H9zm3 4.5a4.5 4.5 0 1 1 0 9 4.5 4.5 0 0 1 0-9zm0 2a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z',
		'plus'     => 'M11 5h2v6h6v2h-6v6h-2v-6H5v-2h6z',
		'rotate'   => 'M12 4a8 8 0 0 1 7.7 5.9l1.8-1.8.9 4.3-4.3-.9 1.5-1.5A6 6 0 1 0 18 14h2a8 8 0 1 1-8-10z',
		'expand'   => 'M4 4h6v2H7.4l3.3 3.3-1.4 1.4L6 7.4V10H4V4zm10 0h6v6h-2V7.4l-3.3 3.3-1.4-1.4L16.6 6H14V4zM4 14h2v2.6l3.3-3.3 1.4 1.4L7.4 18H10v2H4v-6zm14 0h2v6h-6v-2h2.6l-3.3-3.3 1.4-1.4 3.3 3.3V14z',
		'instagram' => 'M12 7.3A4.7 4.7 0 1 0 16.7 12 4.7 4.7 0 0 0 12 7.3zm0 7.7a3 3 0 1 1 3-3 3 3 0 0 1-3 3zm6-7.9a1.1 1.1 0 1 1-1.1-1.1A1.1 1.1 0 0 1 18 7.1zM21.9 8.2a5.4 5.4 0 0 0-1.5-3.8 5.5 5.5 0 0 0-3.8-1.5c-1.5-.1-7.7-.1-9.2 0a5.5 5.5 0 0 0-3.8 1.5A5.5 5.5 0 0 0 2.1 8.2c-.1 1.5-.1 7.7 0 9.2a5.4 5.4 0 0 0 1.5 3.8 5.5 5.5 0 0 0 3.8 1.5c1.5.1 7.7.1 9.2 0a5.4 5.4 0 0 0 3.8-1.5 5.5 5.5 0 0 0 1.5-3.8c.1-1.5.1-7.7 0-9.2z',
		'facebook' => 'M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9a15 15 0 0 1 2.2.2v2.5h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.3v7A10 10 0 0 0 22 12z',
		'gift'     => 'M20 7h-2.2A3 3 0 0 0 12 4.4 3 3 0 0 0 6.2 7H4a1 1 0 0 0-1 1v3h18V8a1 1 0 0 0-1-1zM9 7a1 1 0 1 1 1-1v1H9zm6 0h-1V6a1 1 0 1 1 1 1zM4 13v7a1 1 0 0 0 1 1h6v-8H4zm9 8h6a1 1 0 0 0 1-1v-7h-7v8z',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="rpets-icon" viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . esc_attr( $paths[ $name ] ) . '"/></svg>';
}

/**
 * Turn a data key into a readable label: "good_with_cats" becomes "Good with cats".
 *
 * @param string $key Key.
 * @return string
 */
function rpets_humanize( $key ) {
	$key = preg_replace( '/([a-z])([A-Z])/', '$1 $2', (string) $key );
	$key = trim( str_replace( array( '_', '-', '.' ), ' ', $key ) );
	$key = preg_replace( '/\s+/', ' ', $key );
	return ucfirst( strtolower( $key ) );
}
