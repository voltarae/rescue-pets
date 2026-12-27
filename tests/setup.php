<?php
define( 'WP_USE_THEMES', false );
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require getenv( 'WP_DIR' ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
wp_set_current_user( 1 );
update_option( 'permalink_structure', '/%postname%/' );
update_option( 'blogname', 'Sample Rescue' );
switch_theme( getenv( 'WP_THEME' ) ? getenv( 'WP_THEME' ) : 'twentytwentyfive' );
// Sandy theme content: three dogs with _sc_ fields, like the October export.
$dogs = array(
	'Nala'   => array( 'square.jpg', array( 'status' => 'available', 'tagline' => 'Playful, loving and cat friendly', 'breed' => 'Shepherd mix', 'age' => 'Young adult', 'age_group' => 'Adult', 'sex' => 'Female', 'good_dogs' => 'yes', 'good_cats' => 'yes', 'pf_url' => 'https://www.petfinder.com/dog/nala-1/', 'pf_sync' => '1', 'spayed' => '1', 'vaccinated' => '1', 'microchipped' => '1' ), 'Nala is a sweet girl who loves belly rubs and gets along with cats.' ),
	'Buster' => array( 'wide2.jpg', array( 'status' => 'available', 'tagline' => 'Quiet, loving and friendly with everyone', 'age' => 'About 1½ years', 'age_group' => 'Young', 'sex' => 'Male', 'good_dogs' => 'yes', 'good_cats' => 'yes', 'pf_sync' => '1', 'spayed' => '1', 'vaccinated' => '1', 'microchipped' => '1' ), 'Buster is calm and gentle and loves everyone he meets.' ),
	'Dustin' => array( 'tall2.jpg', array( 'status' => 'adopted', 'tagline' => 'Very gentle, sweet and great on a leash', 'age' => '2 to 3 years', 'age_group' => 'Adult', 'sex' => 'Male', 'pf_sync' => '1', 'spayed' => '1', 'vaccinated' => '1', 'microchipped' => '1' ), 'Dustin found his family in November.' ),
);
foreach ( $dogs as $name => $d ) {
	$id = wp_insert_post( array( 'post_type' => 'dog', 'post_status' => 'publish', 'post_title' => $name, 'post_content' => $d[2] ) );
	foreach ( $d[1] as $k => $v ) {
		update_post_meta( $id, '_sc_' . $k, $v );
	}
	$tmp = wp_tempnam( $d[0] );
	copy( __DIR__ . '/fixtures/' . $d[0], $tmp );
	$att = media_handle_sideload( array( 'name' => strtolower( $name ) . '.jpg', 'tmp_name' => $tmp ), $id );
	set_post_thumbnail( $id, $att );
}
update_option( 'sc_settings', array( 'application_url' => 'https://example.org/adopt', 'foster_url' => 'https://example.org/foster', 'phone' => '(555) 010-0000', 'email' => 'hello@example.org', 'location' => 'Sampletown, CA', 'service_area' => 'Serving Southern California', 'venmo' => 'samplerescue', 'facebook' => 'https://www.facebook.com/', 'pf_org' => 'CA0000', 'pf_enabled' => '0' ) );
activate_plugin( 'rescue-pets/rescue-pets.php' );
echo "setup ok\n";
