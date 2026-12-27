<?php
/**
 * Wagtopia sync. Wagtopia's listings come from Petstablished, which publishes every pet a rescue
 * has up for adoption with no key or account. Once a day (or on demand) this reads that list,
 * then each pet's full record, and adds or updates the pet here with everything that was sent.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const RPETS_WT_API = 'https://petstablished.com/api/v2/public/search/';

/**
 * GET and decode.
 *
 * @param string $url URL.
 * @return array|WP_Error
 */
function rpets_wt_get( $url ) {
	$res = wp_remote_get(
		$url,
		array(
			'timeout' => 25,
			'headers' => array( 'Accept' => 'application/json' ),
		)
	);
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 !== $code || ! is_array( $body ) ) {
		/* translators: %d: HTTP status code */
		return new WP_Error( 'rpets_wt_http', sprintf( __( 'Wagtopia didn\'t answer as expected (%d).', 'rescue-pets' ), $code ) );
	}
	return $body;
}

/**
 * Fetch every listed pet with its full record.
 *
 * @return array|WP_Error
 */
function rpets_wt_fetch() {
	$shelter = rpets_clean_shelter_id( rpets_opt( 'wt_shelter' ) );
	if ( '' === $shelter ) {
		return new WP_Error( 'rpets_wt_shelter', __( 'Add your Wagtopia shelter ID first.', 'rescue-pets' ) );
	}
	$list  = array();
	$page  = 1;
	$pages = 1;
	do {
		$body = rpets_wt_get( RPETS_WT_API . 'shelter_pets/' . rawurlencode( $shelter ) . '?page=' . $page );
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		$list  = array_merge( $list, (array) ( $body['pets'] ?? $body['data'] ?? array() ) );
		$pages = (int) ( $body['total_page'] ?? $body['total_pages'] ?? $body['pagination']['total_pages'] ?? 1 );
		$page++;
	} while ( $page <= $pages && $page <= 20 );

	$pets = array();
	foreach ( $list as $item ) {
		$id = absint( $item['id'] ?? 0 );
		if ( ! $id || ! empty( $item['no_longer_available'] ) ) {
			continue;
		}
		$detail = rpets_wt_get( RPETS_WT_API . 'pet/' . $id );
		if ( is_wp_error( $detail ) ) {
			return $detail; // Stop rather than risk marking a pet adopted by mistake.
		}
		$pet = (array) ( $detail['pet'] ?? $detail );
		if ( ! empty( $pet['dont_show_in_public_search'] ) ) {
			continue;
		}
		$pets[] = array_merge( (array) $item, $pet );
	}
	return $pets;
}

/**
 * First non-empty value among keys (dot paths allowed).
 *
 * @param array $p    Pet.
 * @param array $keys Keys.
 * @return mixed
 */
function rpets_pick( $p, $keys ) {
	foreach ( $keys as $key ) {
		$v = $p;
		foreach ( explode( '.', $key ) as $part ) {
			if ( ! is_array( $v ) || ! array_key_exists( $part, $v ) ) {
				$v = null;
				break;
			}
			$v = $v[ $part ];
		}
		if ( null !== $v && '' !== $v && array() !== $v ) {
			return $v;
		}
	}
	return null;
}

/**
 * yes / no / '' from true, false, "Yes", "No", "Unknown".
 *
 * @param mixed $v Value.
 * @return string
 */
function rpets_yes_no( $v ) {
	if ( true === $v || 1 === $v ) {
		return 'yes';
	}
	if ( false === $v || 0 === $v ) {
		return 'no';
	}
	$s = strtolower( trim( (string) $v ) );
	if ( in_array( $s, array( 'yes', 'true', 'y', '1', 'good' ), true ) ) {
		return 'yes';
	}
	if ( in_array( $s, array( 'no', 'false', 'n', '0', 'not good' ), true ) ) {
		return 'no';
	}
	return '';
}

/**
 * Tidy a name: "NALA" becomes "Nala".
 *
 * @param string $name Name.
 * @return string
 */
function rpets_tidy_name( $name ) {
	$name = trim( sanitize_text_field( (string) $name ) );
	if ( '' !== $name && strtoupper( $name ) === $name ) {
		$name = ucwords( strtolower( $name ) );
	}
	return $name;
}

/**
 * Every photo URL in a record, in order, from any image-like field.
 *
 * @param mixed  $data Data.
 * @param bool   $in   Inside an image-like field.
 * @return array
 */
function rpets_collect_photos( $data, $in = false ) {
	$out = array();
	if ( is_string( $data ) ) {
		if ( $in && preg_match( '#^https?://\S+$#i', $data ) && ! preg_match( '#\.(mp4|mov|webm|pdf)(\?|$)#i', $data ) ) {
			$out[] = $data;
		}
		return $out;
	}
	if ( ! is_array( $data ) ) {
		return $out;
	}
	// Prefer the biggest version when a photo comes in several sizes.
	foreach ( array( 'original', 'full', 'large', 'url', 'image', 'src' ) as $size ) {
		if ( $in && isset( $data[ $size ] ) && is_string( $data[ $size ] ) && preg_match( '#^https?://#', $data[ $size ] ) ) {
			return array( $data[ $size ] );
		}
	}
	foreach ( $data as $k => $v ) {
		$image_key = is_string( $k ) && preg_match( '/image|photo|picture|thumb|media/i', $k ) && ! preg_match( '/video|count|thumbnail_small/i', $k );
		$out       = array_merge( $out, rpets_collect_photos( $v, $in || $image_key ) );
	}
	return array_values( array_unique( $out ) );
}

/**
 * Map a Petstablished record to this plugin's pet.
 *
 * @param array $p Record.
 * @return array
 */
function rpets_wt_map( $p ) {
	$name = rpets_tidy_name( rpets_pick( $p, array( 'name', 'pet_name' ) ) );

	$primary   = trim( (string) rpets_pick( $p, array( 'primary_breed', 'breed', 'breed_name', 'breeds.primary' ) ) );
	$secondary = trim( (string) rpets_pick( $p, array( 'secondary_breed', 'breeds.secondary' ) ) );
	$breed     = $primary;
	if ( $secondary && strcasecmp( $secondary, $primary ) ) {
		$breed .= ' & ' . $secondary;
	} elseif ( rpets_yes_no( rpets_pick( $p, array( 'mix', 'mixed', 'breeds.mixed' ) ) ) === 'yes' && $breed && false === stripos( $breed, 'mix' ) ) {
		$breed .= ' mix';
	}

	// "1 years, 1 months" reads better as "1 year, 1 month".
	$age = '';
	foreach ( array( 'date_of_birth', 'age_in_words', 'age_text', 'pet_age' ) as $k ) {
		$v = (string) ( $p[ $k ] ?? '' );
		if ( preg_match( '/\d+\s*(year|month|week|day)/i', $v ) ) {
			$age = preg_replace( array( '/\b1 (year|month|week|day)s\b/i', '/\b0 (years|months|weeks|days),?\s*/i' ), array( '1 $1', '' ), $v );
			$age = trim( $age, " ,\t" );
			break;
		}
	}
	$group_raw = (string) rpets_pick( $p, array( 'age', 'age_group', 'age_category' ) );
	$groups    = array( 'baby' => 'Baby', 'puppy' => 'Puppy', 'kitten' => 'Kitten', 'young' => 'Young', 'adult' => 'Adult', 'senior' => 'Senior' );
	$group     = $groups[ strtolower( trim( $group_raw ) ) ] ?? '';

	$sex_raw = strtolower( (string) rpets_pick( $p, array( 'sex', 'gender' ) ) );
	$sex     = 0 === strpos( $sex_raw, 'f' ) ? 'Female' : ( 0 === strpos( $sex_raw, 'm' ) ? 'Male' : '' );

	$size_raw = strtolower( trim( (string) rpets_pick( $p, array( 'size', 'size_category' ) ) ) );
	$sizes    = array( 'small' => 'Small', 'medium' => 'Medium', 'large' => 'Large', 'extra large' => 'Extra large', 'x-large' => 'Extra large', 'xl' => 'Extra large', 'extra-large' => 'Extra large' );
	$size     = $sizes[ $size_raw ] ?? '';

	$weight = rpets_pick( $p, array( 'weight', 'current_weight' ) );
	if ( is_numeric( $weight ) && (float) $weight > 0 ) {
		$unit   = (string) rpets_pick( $p, array( 'weight_unit', 'weight_units' ) );
		$weight = rtrim( rtrim( number_format( (float) $weight, 1, '.', '' ), '0' ), '.' ) . ' ' . ( $unit ? $unit : 'lbs' );
	} else {
		$weight = is_scalar( $weight ) ? (string) $weight : '';
	}

	$fee = rpets_pick( $p, array( 'adoption_fee', 'fee', 'adoption_fees' ) );
	if ( is_numeric( preg_replace( '/[^\d.]/', '', (string) $fee ) ) && '' !== preg_replace( '/[^\d.]/', '', (string) $fee ) ) {
		$num = (float) preg_replace( '/[^\d.]/', '', (string) $fee );
		$fee = $num > 0 ? '$' . ( floor( $num ) == $num ? number_format( $num ) : number_format( $num, 2 ) ) : ''; // phpcs:ignore Universal.Operators.StrictComparisons
	} else {
		$fee = '';
	}

	$tick = function ( $keys ) use ( $p ) {
		return 'yes' === rpets_yes_no( rpets_pick( $p, $keys ) ) ? '1' : '';
	};

	$species = ucfirst( strtolower( trim( (string) rpets_pick( $p, array( 'animal', 'species', 'animal_type', 'type' ) ) ) ) );

	$status_raw = strtolower( (string) rpets_pick( $p, array( 'status', 'adoption_status' ) ) );
	$status     = 'available';
	if ( preg_match( '/pending|hold|reserved/', $status_raw ) ) {
		$status = 'pending';
	} elseif ( preg_match( '/adopted/', $status_raw ) ) {
		$status = 'adopted';
	} elseif ( preg_match( '/coming|soon|not yet/', $status_raw ) ) {
		$status = 'soon';
	}

	$story = (string) rpets_pick( $p, array( 'description', 'story', 'bio', 'about' ) );
	$story = wp_kses_post( wpautop( html_entity_decode( $story, ENT_QUOTES ) ) );

	$sid = (string) absint( $p['id'] ?? 0 );

	return array(
		'source_id' => $sid,
		'name'      => $name,
		'species'   => isset( rpets_species_list()[ $species ] ) ? $species : ( $species ? 'Other' : '' ),
		'story'     => trim( $story ),
		'tagline'   => '',
		'status'    => $status,
		'link'      => add_query_arg( array( 'id' => $sid, 'name' => rawurlencode( $name ) ), 'https://www.wagtopia.com/search/pet' ),
		'photos'    => rpets_collect_photos( $p ),
		'raw'       => $p,
		'fields'    => array(
			'breed'        => $breed,
			'age'          => $age,
			'age_group'    => $group,
			'sex'          => $sex,
			'size'         => $size,
			'weight'       => $weight,
			'color'        => (string) rpets_pick( $p, array( 'color', 'primary_color', 'colors.primary', 'coat_color' ) ),
			'fee'          => $fee,
			'good_dogs'    => rpets_yes_no( rpets_pick( $p, array( 'good_with_dogs', 'ok_with_dogs', 'dogs_ok', 'environment.dogs' ) ) ),
			'good_cats'    => rpets_yes_no( rpets_pick( $p, array( 'good_with_cats', 'ok_with_cats', 'cats_ok', 'environment.cats' ) ) ),
			'good_kids'    => rpets_yes_no( rpets_pick( $p, array( 'good_with_kids', 'good_with_children', 'ok_with_kids', 'kids_ok', 'environment.children' ) ) ),
			'spayed'       => $tick( array( 'spayed_neutered', 'spayed', 'neutered', 'altered', 'fixed', 'attributes.spayed_neutered' ) ),
			'vaccinated'   => $tick( array( 'shots_current', 'vaccinations_up_to_date', 'up_to_date_on_vaccinations', 'vaccinated', 'attributes.shots_current' ) ),
			'microchipped' => $tick( array( 'microchipped', 'is_microchipped', 'has_microchip' ) ),
			'housetrained' => $tick( array( 'house_trained', 'housetrained', 'house_broken', 'housebroken', 'attributes.house_trained' ) ),
		),
	);
}

/**
 * Run the Wagtopia sync.
 *
 * @return array Log entry.
 */
function rpets_wagtopia_sync() {
	$records = rpets_wt_fetch();
	if ( is_wp_error( $records ) ) {
		/* translators: %s: error */
		return rpets_sync_log( 'wagtopia', sprintf( __( 'Couldn\'t check Wagtopia: %s Nothing was changed.', 'rescue-pets' ), $records->get_error_message() ), false );
	}
	$allowed = rpets_opt( 'wt_species' );
	$counts  = array( 'added' => 0, 'updated' => 0, 'kept' => 0 );
	$seen    = array();
	$found   = 0;
	foreach ( $records as $r ) {
		$pet = rpets_wt_map( $r );
		if ( '0' === $pet['source_id'] || ! rpets_species_allowed( $pet['species'], $allowed ) ) {
			continue;
		}
		$found++;
		$seen[] = $pet['source_id'];
		$counts[ rpets_upsert( 'wagtopia', $pet ) ]++;
	}
	$moved = rpets_mark_gone( 'wagtopia', $seen, $allowed );
	return rpets_sync_log( 'wagtopia', rpets_sync_summary( 'Wagtopia', $found, $counts, $moved ) );
}
