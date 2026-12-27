<?php
/**
 * Petfinder sync (optional). Needs the rescue's own Petfinder API key and secret.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const RPETS_PF_API = 'https://api.petfinder.com/v2/';

/**
 * Get and cache an access token.
 *
 * @return string|WP_Error
 */
function rpets_pf_token() {
	$token = get_transient( 'rpets_pf_token' );
	if ( $token ) {
		return $token;
	}
	$res = wp_remote_post(
		RPETS_PF_API . 'oauth2/token',
		array(
			'timeout' => 20,
			'body'    => array(
				'grant_type'    => 'client_credentials',
				'client_id'     => rpets_opt( 'pf_key' ),
				'client_secret' => rpets_opt( 'pf_secret' ),
			),
		)
	);
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 !== (int) wp_remote_retrieve_response_code( $res ) || empty( $body['access_token'] ) ) {
		return new WP_Error( 'rpets_pf_auth', __( 'Petfinder didn\'t accept the API key and secret.', 'rescue-pets' ) );
	}
	set_transient( 'rpets_pf_token', $body['access_token'], max( 60, (int) ( $body['expires_in'] ?? 3600 ) - 120 ) );
	return $body['access_token'];
}

/**
 * Fetch every adoptable animal for the organization.
 *
 * @return array|WP_Error
 */
function rpets_pf_fetch() {
	$token = rpets_pf_token();
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$animals = array();
	$page    = 1;
	do {
		$res = wp_remote_get(
			add_query_arg(
				array(
					'organization' => rawurlencode( rpets_opt( 'pf_org' ) ),
					'status'       => 'adoptable',
					'limit'        => 100,
					'page'         => $page,
				),
				RPETS_PF_API . 'animals'
			),
			array(
				'timeout' => 25,
				'headers' => array( 'Authorization' => 'Bearer ' . $token ),
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			/* translators: %d: HTTP status code */
			return new WP_Error( 'rpets_pf_http', sprintf( __( 'Petfinder returned an error (%d).', 'rescue-pets' ), wp_remote_retrieve_response_code( $res ) ) );
		}
		$body    = json_decode( wp_remote_retrieve_body( $res ), true );
		$animals = array_merge( $animals, (array) ( $body['animals'] ?? array() ) );
		$pages   = (int) ( $body['pagination']['total_pages'] ?? 1 );
		$page++;
	} while ( $page <= $pages && $page <= 10 );
	return $animals;
}

/**
 * Map a Petfinder animal.
 *
 * @param array $a Animal.
 * @return array
 */
function rpets_pf_map( $a ) {
	$breed = trim( (string) ( $a['breeds']['primary'] ?? '' ) );
	if ( ! empty( $a['breeds']['secondary'] ) && $a['breeds']['secondary'] !== $breed ) {
		$breed .= ' & ' . $a['breeds']['secondary'];
	} elseif ( ! empty( $a['breeds']['mixed'] ) && $breed ) {
		$breed .= ' mix';
	}
	$sizes   = array( 'Small' => 'Small', 'Medium' => 'Medium', 'Large' => 'Large', 'Extra Large' => 'Extra large' );
	$species = (string) ( $a['type'] ?? '' );
	$ages    = array( 'Baby' => 'Dog' === $species ? 'Puppy' : ( 'Cat' === $species ? 'Kitten' : 'Baby' ), 'Young' => 'Young', 'Adult' => 'Adult', 'Senior' => 'Senior' );
	$photos  = array();
	foreach ( (array) ( $a['photos'] ?? array() ) as $ph ) {
		$photos[] = $ph['full'] ?? $ph['large'] ?? $ph['medium'] ?? '';
	}
	$status = 'adoptable' === ( $a['status'] ?? '' ) ? 'available' : ( 'adopted' === ( $a['status'] ?? '' ) ? 'adopted' : 'pending' );
	$name   = rpets_tidy_name( $a['name'] ?? '' );
	$raw    = $a;
	unset( $raw['_links'], $raw['contact'] );
	return array(
		'source_id' => (string) ( $a['id'] ?? '' ),
		'name'      => $name,
		'species'   => isset( rpets_species_list()[ $species ] ) ? $species : ( $species ? 'Other' : '' ),
		'story'     => wp_kses_post( html_entity_decode( (string) ( $a['description'] ?? '' ), ENT_QUOTES ) ),
		'tagline'   => '',
		'status'    => $status,
		'link'      => (string) ( $a['url'] ?? '' ),
		'photos'    => array_filter( $photos ),
		'raw'       => $raw,
		'fields'    => array(
			'breed'        => $breed,
			'age_group'    => $ages[ $a['age'] ?? '' ] ?? '',
			'sex'          => in_array( $a['gender'] ?? '', array( 'Female', 'Male' ), true ) ? $a['gender'] : '',
			'size'         => $sizes[ $a['size'] ?? '' ] ?? '',
			'color'        => (string) ( $a['colors']['primary'] ?? '' ),
			'good_dogs'    => rpets_yes_no( $a['environment']['dogs'] ?? null ),
			'good_cats'    => rpets_yes_no( $a['environment']['cats'] ?? null ),
			'good_kids'    => rpets_yes_no( $a['environment']['children'] ?? null ),
			'spayed'       => ! empty( $a['attributes']['spayed_neutered'] ) ? '1' : '',
			'vaccinated'   => ! empty( $a['attributes']['shots_current'] ) ? '1' : '',
			'housetrained' => ! empty( $a['attributes']['house_trained'] ) ? '1' : '',
		),
	);
}

/**
 * Run the Petfinder sync.
 *
 * @return array Log entry.
 */
function rpets_petfinder_sync() {
	if ( ! rpets_opt( 'pf_key' ) || ! rpets_opt( 'pf_secret' ) || ! rpets_opt( 'pf_org' ) ) {
		return rpets_sync_log( 'petfinder', __( 'Add the Petfinder organization ID, key and secret first.', 'rescue-pets' ), false );
	}
	$animals = rpets_pf_fetch();
	if ( is_wp_error( $animals ) ) {
		/* translators: %s: error */
		return rpets_sync_log( 'petfinder', sprintf( __( 'Couldn\'t check Petfinder: %s Nothing was changed.', 'rescue-pets' ), $animals->get_error_message() ), false );
	}
	$allowed = rpets_opt( 'pf_species' );
	$counts  = array( 'added' => 0, 'updated' => 0, 'kept' => 0 );
	$seen    = array();
	$found   = 0;
	foreach ( $animals as $a ) {
		$pet = rpets_pf_map( $a );
		if ( '' === $pet['source_id'] || ! rpets_species_allowed( $pet['species'], $allowed ) ) {
			continue;
		}
		$found++;
		$seen[] = $pet['source_id'];
		$counts[ rpets_upsert( 'petfinder', $pet ) ]++;
	}
	$moved = rpets_mark_gone( 'petfinder', $seen, $allowed );
	return rpets_sync_log( 'petfinder', rpets_sync_summary( 'Petfinder', $found, $counts, $moved ) );
}
