<?php
/**
 * Printable flyer for one animal.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rp_post  = get_queried_object();
$rp_d     = rpets_pet( $rp_post->ID );
$rp_name  = get_the_title( $rp_post );
$rp_thumb = get_post_thumbnail_id( $rp_post );
$rp_link  = get_permalink( $rp_post );
$rp_site  = wp_parse_url( home_url(), PHP_URL_HOST );
$rp_logo  = get_theme_mod( 'custom_logo' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<?php /* translators: %s: name */ ?>
<title><?php echo esc_html( sprintf( __( '%s, adoption flyer', 'rescue-pets' ), $rp_name ) ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( RPETS_URL . 'assets/css/rescue-pets.css?ver=' . RPETS_VERSION ); ?>">
<?php if ( rpets_opt( 'accent' ) ) : ?><style>:root{--rpets-accent:<?php echo esc_html( sanitize_hex_color( rpets_opt( 'accent' ) ) ); ?>}</style><?php endif; ?>
</head>
<body class="rpets-flyer-body">
<div class="rpets-flyer-tools">
	<button type="button" class="rpets-btn" onclick="window.print()"><?php echo rpets_icon( 'print' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Print or save as PDF', 'rescue-pets' ); ?></button>
	<a class="rpets-btn is-ghost" href="<?php echo esc_url( $rp_link ); ?>"><?php esc_html_e( 'Back to the page', 'rescue-pets' ); ?></a>
</div>
<main class="rpets-flyer">
	<header class="rpets-flyer__top">
		<span class="rpets-flyer__org">
			<?php echo $rp_logo ? wp_get_attachment_image( $rp_logo, 'thumbnail', false, array( 'alt' => '', 'class' => 'rpets-flyer__logo' ) ) : rpets_icon( 'paw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo esc_html( rpets_rescue_name() ); ?>
		</span>
		<?php if ( 'available' !== $rp_d['status'] ) : ?>
			<span class="rpets-status is-<?php echo esc_attr( $rp_d['status'] ); ?>"><?php echo esc_html( rpets_status_label( $rp_d['status'] ) ); ?></span>
		<?php endif; ?>
	</header>
	<div class="rpets-flyer__main">
		<div class="rpets-flyer__photo">
			<?php echo $rp_thumb ? rpets_photo( $rp_thumb, 'rpets-large', $rp_name ) : rpets_no_photo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<div class="rpets-flyer__info">
			<p class="rpets-flyer__kicker"><?php esc_html_e( 'Adopt me!', 'rescue-pets' ); ?></p>
			<h1 class="rpets-flyer__name"><?php echo esc_html( $rp_name ); ?></h1>
			<?php if ( $rp_d['tagline'] ) : ?><p class="rpets-flyer__tagline"><?php echo esc_html( $rp_d['tagline'] ); ?></p><?php endif; ?>
			<?php if ( rpets_short_facts( $rp_d ) ) : ?>
				<ul class="rpets-chips"><?php foreach ( rpets_short_facts( $rp_d ) as $rp_f ) : ?><li><?php echo esc_html( $rp_f ); ?></li><?php endforeach; ?></ul>
			<?php endif; ?>
			<?php echo rpets_good_with( $rp_d ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo rpets_vet_list( $rp_d ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
	</div>
	<p class="rpets-flyer__story"><?php echo esc_html( rpets_flyer_story( $rp_post ) ); ?></p>
	<footer class="rpets-flyer__foot">
		<div class="rpets-flyer__qr" id="rpets-qr" data-url="<?php echo esc_url( $rp_link ); ?>" role="img" aria-label="<?php /* translators: %s: name */ echo esc_attr( sprintf( __( 'QR code for %s\'s page', 'rescue-pets' ), $rp_name ) ); ?>"></div>
		<div class="rpets-flyer__contact">
			<?php /* translators: %s: name */ ?>
			<p class="rpets-flyer__cta"><?php echo esc_html( sprintf( __( 'Scan to meet %s and apply', 'rescue-pets' ), $rp_name ) ); ?></p>
			<p>
				<?php if ( rpets_opt( 'phone' ) ) : ?><?php echo rpets_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( rpets_opt( 'phone' ) ); ?>&nbsp;&nbsp;<?php endif; ?>
				<?php if ( rpets_opt( 'email' ) ) : ?><?php echo rpets_icon( 'envelope' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( rpets_opt( 'email' ) ); ?><?php endif; ?>
			</p>
			<p class="rpets-flyer__site"><?php echo esc_html( $rp_site ); ?><?php if ( $rp_d['fee'] ) : ?> &nbsp;·&nbsp; <?php /* translators: %s: fee */ echo esc_html( sprintf( __( 'Adoption fee %s', 'rescue-pets' ), $rp_d['fee'] ) ); ?><?php endif; ?></p>
		</div>
	</footer>
</main>
<script src="<?php echo esc_url( RPETS_URL . 'assets/js/qrcode.min.js?ver=' . RPETS_VERSION ); ?>"></script>
<script>
(function () {
	var el = document.getElementById('rpets-qr');
	if (!el || typeof qrcode === 'undefined') { return; }
	var qr = qrcode(0, 'M');
	qr.addData(el.getAttribute('data-url'));
	qr.make();
	el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
})();
</script>
</body>
</html>
