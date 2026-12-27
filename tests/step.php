<?php
define( 'WP_USE_THEMES', false );
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require getenv( 'WP_DIR' ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
wp_set_current_user( 1 );
$step = $argv[1];
function dump() {
	foreach ( get_posts( array( 'post_type' => RPETS_TYPE, 'numberposts' => -1, 'post_status' => 'any', 'orderby' => 'ID', 'order' => 'ASC' ) ) as $p ) {
		$d = rpets_pet( $p->ID );
		printf( "%d %s [%s/%s] %s | %s | %s | %s | fee %s | photos %d | src %s:%s sync=%s | %s\n", $p->ID, $p->post_title, $d['species'], $d['status'], $d['breed'], $d['age'] . '/' . $d['age_group'], $d['weight'], $d['sex'] . ' ' . $d['size'], $d['fee'], count( rpets_photo_ids( $p->ID ) ), $d['source'], get_post_meta( $p->ID, '_rpets_source_id', true ), $d['sync'], get_permalink( $p ) );
	}
	echo 'dog posts left: ', count( get_posts( array( 'post_type' => 'dog', 'numberposts' => -1 ) ) ), "\n";
}
if ( 'migrate' === $step ) { echo rpets_migrate_run(), " moved\n"; print_r( array_intersect_key( get_option( 'rpets_settings' ), array_flip( array( 'singular', 'plural', 'archive_slug', 'manager_slug', 'phone', 'application_url', 'pf_org' ) ) ) ); }
if ( 'wt' === $step ) { $s = get_option( 'rpets_settings' ); $s['wt_shelter'] = 'https://www.wagtopia.com/search/org?shelter_id=1234567'; $s['wt_shelter'] = rpets_clean_shelter_id( $s['wt_shelter'] ); $s['wt_enabled'] = '1'; update_option( 'rpets_settings', $s ); echo 'shelter=', rpets_opt( 'wt_shelter' ), "\n"; print_r( rpets_wagtopia_sync() ); }
if ( 'gone' === $step ) { update_option( 'rpets_test_gone', array( 2800002 ) ); print_r( rpets_wagtopia_sync() ); delete_option( 'rpets_test_gone' ); }
if ( 'fail' === $step ) { update_option( 'rpets_test_fail', 1 ); print_r( rpets_wagtopia_sync() ); delete_option( 'rpets_test_fail' ); }
if ( 'extra' === $step ) { $p = get_page_by_title( 'Artie', OBJECT, RPETS_TYPE ); print_r( rpets_extra_details( $p->ID ) ); }
if ( 'undo' === $step ) { echo rpets_migrate_undo_run(), " undone\n"; }
dump();
