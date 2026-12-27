<?php
/**
 * TEST ONLY: answers Petstablished requests with sample data, and lets photo downloads reach the local server.
 */
add_filter( 'http_request_host_is_external', '__return_true' );
add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) {
		if ( false === strpos( $url, 'petstablished.com/api/v2/public/search/' ) ) {
			return $pre;
		}
		$fx = json_decode( file_get_contents( WP_PLUGIN_DIR . '/rescue-pets/tests/wagtopia.json' ), true );
		if ( get_option( 'rpets_test_fail' ) ) {
			return array( 'response' => array( 'code' => 503, 'message' => 'x' ), 'body' => '', 'headers' => array(), 'cookies' => array() );
		}
		$body = null;
		if ( preg_match( '#shelter_pets/(\d+)#', $url, $m ) ) {
			$list = array();
			foreach ( $fx['pets'] as $p ) {
				if ( in_array( $p['id'], (array) get_option( 'rpets_test_gone', array() ), true ) ) {
					continue;
				}
				$list[] = array( 'id' => $p['id'], 'name' => $p['name'], 'animal' => $p['animal'], 'no_longer_available' => false );
			}
			$body = array( 'pets' => $list, 'total_page' => 1, 'current_page' => 1 );
		} elseif ( preg_match( '#/pet/(\d+)#', $url, $m ) ) {
			foreach ( $fx['pets'] as $p ) {
				if ( (string) $p['id'] === $m[1] ) {
					$body = array( 'pet' => $p );
				}
			}
		}
		return array( 'response' => array( 'code' => $body ? 200 : 404, 'message' => 'OK' ), 'body' => wp_json_encode( $body ), 'headers' => array(), 'cookies' => array() );
	},
	10,
	3
);
