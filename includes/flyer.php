<?php
/**
 * Printable letter-size flyers: /pets/name/?flyer=1
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flyer URL.
 *
 * @param int $id Post ID.
 * @return string
 */
function rpets_flyer_url( $id ) {
	return add_query_arg( 'flyer', '1', get_permalink( $id ) );
}

/**
 * Serve the flyer instead of the normal page.
 */
function rpets_flyer_route() {
	if ( is_singular( RPETS_TYPE ) && isset( $_GET['flyer'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		include RPETS_DIR . 'templates/flyer.php';
		exit;
	}
}
add_action( 'template_redirect', 'rpets_flyer_route' );

/**
 * Plain-text story trimmed to fit the page.
 *
 * @param WP_Post $post  Post.
 * @param int     $words Max words.
 * @return string
 */
function rpets_flyer_story( $post, $words = 75 ) {
	$text = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
	return wp_trim_words( wp_strip_all_tags( strip_shortcodes( $text ) ), $words, '…' );
}
