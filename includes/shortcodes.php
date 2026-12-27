<?php
/**
 * Shortcodes. Each also works in a Shortcode block.
 *
 * [rescue_pets status="available,pending,soon" species="dog" limit="6"]  Cards of animals looking for homes.
 * [rescue_happy_tails species="" limit=""]                                Cards of adopted animals.
 * [rescue_apply_button label=""] [rescue_foster_button label=""]          Application buttons.
 * [rescue_donate_buttons]                                                 Donation link, Venmo, PayPal, Cash App.
 * [rescue_contact_info]                                                   Phone, email, city.
 * [rescue_social_feed]                                                    Instagram feed (Smash Balloon) or Facebook posts.
 * [rescue_pet_page] [rescue_pet_list]                                     Used by the page templates.
 *
 * The Sandy & the Crew theme's names keep working too: [dogs] [happy_tails] [apply_button]
 * [foster_button] [donate_buttons] [social_feed] [contact_info].
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cards of animals still looking for homes.
 *
 * @param array $atts Attributes.
 * @return string
 */
function rpets_sc_pets( $atts ) {
	$atts     = shortcode_atts( array( 'status' => 'available,pending,soon', 'species' => '', 'limit' => -1 ), $atts );
	$statuses = array_intersect( array_map( 'sanitize_key', explode( ',', $atts['status'] ) ), array_keys( rpets_statuses() ) );
	/* translators: %s: pets */
	return rpets_grid( rpets_get_pets( $statuses ? $statuses : array( 'available' ), (int) $atts['limit'], $atts['species'] ), sprintf( __( 'All our %s have found homes for now. Check back soon, or follow us for new arrivals.', 'rescue-pets' ), strtolower( rpets_label( true ) ) ) );
}

/**
 * Cards of adopted animals.
 *
 * @param array $atts Attributes.
 * @return string
 */
function rpets_sc_happy_tails( $atts ) {
	$atts = shortcode_atts( array( 'species' => '', 'limit' => -1 ), $atts );
	/* translators: %s: pets */
	return rpets_grid( rpets_get_pets( array( 'adopted' ), (int) $atts['limit'], $atts['species'] ), sprintf( __( 'Adopted %s will show up here.', 'rescue-pets' ), strtolower( rpets_label( true ) ) ) );
}

/**
 * Link button.
 *
 * @param string $url   URL.
 * @param string $label Label.
 * @param string $icon  Icon.
 * @param string $class Extra class.
 * @return string
 */
function rpets_button( $url, $label, $icon, $class = '' ) {
	if ( ! $url ) {
		return '';
	}
	rpets_enqueue();
	return sprintf( '<a class="rpets-btn %1$s" href="%2$s" target="_blank" rel="noopener">%3$s %4$s<span class="rpets-sr"> %5$s</span></a>', esc_attr( $class ), esc_url( $url ), rpets_icon( $icon ), esc_html( $label ), esc_html__( '(opens in a new tab)', 'rescue-pets' ) );
}

/**
 * Apply button.
 *
 * @param array $atts Attributes.
 * @return string
 */
function rpets_sc_apply( $atts ) {
	$atts = shortcode_atts( array( 'label' => __( 'Apply to adopt', 'rescue-pets' ) ), $atts );
	return rpets_button( rpets_opt( 'application_url' ), $atts['label'], 'heart' );
}

/**
 * Foster button.
 *
 * @param array $atts Attributes.
 * @return string
 */
function rpets_sc_foster( $atts ) {
	$atts = shortcode_atts( array( 'label' => __( 'Apply to foster', 'rescue-pets' ) ), $atts );
	return rpets_button( rpets_opt( 'foster_url' ), $atts['label'], 'house', 'is-ghost' );
}

/**
 * Donation options.
 *
 * @return string
 */
function rpets_sc_donate() {
	rpets_enqueue();
	$items = array();
	if ( rpets_opt( 'donate_url' ) ) {
		$items[] = array( rpets_opt( 'donate_url' ), __( 'Donate online', 'rescue-pets' ), wp_parse_url( rpets_opt( 'donate_url' ), PHP_URL_HOST ) );
	}
	if ( rpets_opt( 'venmo' ) ) {
		$items[] = array( 'https://venmo.com/u/' . rawurlencode( rpets_opt( 'venmo' ) ), 'Venmo', '@' . rpets_opt( 'venmo' ) );
	}
	if ( rpets_opt( 'paypal' ) ) {
		$items[] = array( add_query_arg( array( 'business' => rawurlencode( rpets_opt( 'paypal' ) ), 'currency_code' => 'USD' ), 'https://www.paypal.com/donate' ), 'PayPal', rpets_opt( 'paypal' ) );
	}
	if ( rpets_opt( 'cashapp' ) ) {
		$items[] = array( 'https://cash.app/$' . rawurlencode( rpets_opt( 'cashapp' ) ), 'Cash App', '$' . rpets_opt( 'cashapp' ) );
	}
	if ( ! $items ) {
		return '';
	}
	$out = '<ul class="rpets-donate">';
	foreach ( $items as $it ) {
		$out .= sprintf( '<li><a href="%1$s" target="_blank" rel="noopener">%2$s<span class="rpets-donate__label">%3$s</span><span class="rpets-donate__handle">%4$s</span><span class="rpets-sr"> %5$s</span></a></li>', esc_url( $it[0] ), rpets_icon( 'gift' ), esc_html( $it[1] ), esc_html( $it[2] ), esc_html__( '(opens in a new tab)', 'rescue-pets' ) );
	}
	return $out . '</ul>';
}

/**
 * Contact details.
 *
 * @return string
 */
function rpets_sc_contact() {
	rpets_enqueue();
	$out = '<ul class="rpets-contact">';
	if ( rpets_opt( 'phone' ) ) {
		$out .= sprintf( '<li>%1$s<a href="tel:%2$s">%3$s</a></li>', rpets_icon( 'phone' ), esc_attr( preg_replace( '/[^0-9+]/', '', rpets_opt( 'phone' ) ) ), esc_html( rpets_opt( 'phone' ) ) );
	}
	if ( rpets_opt( 'email' ) ) {
		$out .= sprintf( '<li>%1$s<a href="mailto:%2$s">%2$s</a></li>', rpets_icon( 'envelope' ), esc_html( rpets_opt( 'email' ) ) );
	}
	if ( rpets_opt( 'location' ) ) {
		$out .= sprintf( '<li>%1$s<span>%2$s%3$s</span></li>', rpets_icon( 'location' ), esc_html( rpets_opt( 'location' ) ), rpets_opt( 'service_area' ) ? '<br><small>' . esc_html( rpets_opt( 'service_area' ) ) . '</small>' : '' );
	}
	return $out . '</ul>';
}

/**
 * Instagram feed (via the free Smash Balloon plugin) with a Facebook fallback.
 *
 * @return string
 */
function rpets_sc_social() {
	rpets_enqueue();
	$out = '';
	if ( shortcode_exists( 'instagram-feed' ) ) {
		$out .= '<div class="rpets-ig-feed">' . do_shortcode( '[instagram-feed]' ) . '</div>';
	}
	$links = rpets_button( rpets_opt( 'instagram' ), __( 'Follow on Instagram', 'rescue-pets' ), 'instagram' ) . ' ' . rpets_button( rpets_opt( 'facebook' ), __( 'Follow on Facebook', 'rescue-pets' ), 'facebook', 'is-ghost' );
	if ( trim( $links ) ) {
		$out .= '<p class="rpets-actions">' . $links . '</p>';
	}
	if ( ! shortcode_exists( 'instagram-feed' ) && rpets_opt( 'facebook' ) ) {
		$src  = add_query_arg(
			array(
				'href'         => rawurlencode( rpets_opt( 'facebook' ) ),
				'tabs'         => 'timeline',
				'width'        => 500,
				'height'       => 700,
				'small_header' => 'true',
			),
			'https://www.facebook.com/plugins/page.php'
		);
		$out .= '<div class="rpets-fb-embed"><iframe title="' . esc_attr__( 'Facebook posts', 'rescue-pets' ) . '" src="' . esc_url( $src ) . '" width="500" height="700" loading="lazy" style="border:none;overflow:hidden;max-width:100%" allow="encrypted-media"></iframe></div>';
	}
	return $out;
}

/**
 * Register shortcodes, plus the Sandy & the Crew theme names when nothing else uses them.
 */
function rpets_register_shortcodes() {
	$codes = array(
		'rescue_pets'           => 'rpets_sc_pets',
		'rescue_happy_tails'    => 'rpets_sc_happy_tails',
		'rescue_apply_button'   => 'rpets_sc_apply',
		'rescue_foster_button'  => 'rpets_sc_foster',
		'rescue_donate_buttons' => 'rpets_sc_donate',
		'rescue_contact_info'   => 'rpets_sc_contact',
		'rescue_social_feed'    => 'rpets_sc_social',
		'rescue_pet_page'       => function () {
			return rpets_render_single();
		},
		'rescue_pet_list'       => function () {
			return rpets_render_archive();
		},
	);
	foreach ( $codes as $tag => $cb ) {
		add_shortcode( $tag, $cb );
	}
	$aliases = array(
		'dogs'           => 'rpets_sc_pets',
		'happy_tails'    => 'rpets_sc_happy_tails',
		'apply_button'   => 'rpets_sc_apply',
		'foster_button'  => 'rpets_sc_foster',
		'donate_buttons' => 'rpets_sc_donate',
		'contact_info'   => 'rpets_sc_contact',
		'social_feed'    => 'rpets_sc_social',
	);
	foreach ( $aliases as $tag => $cb ) {
		if ( ! shortcode_exists( $tag ) ) {
			add_shortcode( $tag, $cb );
		}
	}
}
add_action( 'init', 'rpets_register_shortcodes', 30 );
