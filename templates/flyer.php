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
$rp_more  = array_slice( rpets_photo_ids( $rp_post->ID ), 1, 3 );
$rp_facts = array_filter(
	array(
		__( 'Breed', 'rescue-pets' )   => $rp_d['breed'],
		__( 'Age', 'rescue-pets' )     => trim( $rp_d['age'] . ( $rp_d['age'] && $rp_d['age_group'] ? ' (' . $rp_d['age_group'] . ')' : ( $rp_d['age'] ? '' : $rp_d['age_group'] ) ) ),
		__( 'Sex', 'rescue-pets' )     => $rp_d['sex'],
		__( 'Size', 'rescue-pets' )    => $rp_d['size'],
		__( 'Weight', 'rescue-pets' )  => $rp_d['weight'],
		__( 'Color', 'rescue-pets' )   => $rp_d['color'],
		__( 'Species', 'rescue-pets' ) => 'Dog' === $rp_d['species'] && 'Dog' === rpets_label() ? '' : $rp_d['species'],
	)
);
$rp_extra = array_slice( rpets_extra_details( $rp_post->ID ), 0, 8, true );
$rp_story = rpets_flyer_story( $rp_post, $rp_extra ? 85 : 140 );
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
		<span class="rpets-status is-<?php echo esc_attr( $rp_d['status'] ); ?>"><?php echo esc_html( rpets_status_label( $rp_d['status'] ) ); ?></span>
	</header>
	<div class="rpets-flyer__main">
		<div class="rpets-flyer__photos">
			<div class="rpets-flyer__photo">
				<?php echo $rp_thumb ? rpets_photo( $rp_thumb, 'rpets-large', $rp_name, array( 'loading' => 'eager' ) ) : rpets_no_photo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
			<?php if ( $rp_more ) : ?>
				<ul class="rpets-flyer__more-photos">
					<?php foreach ( $rp_more as $rp_pid ) : ?>
						<li><?php echo rpets_photo( $rp_pid, 'medium', '', array( 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<div class="rpets-flyer__info">
			<p class="rpets-flyer__kicker"><?php echo esc_html( 'adopted' === $rp_d['status'] ? __( 'Happy tail!', 'rescue-pets' ) : __( 'Adopt me!', 'rescue-pets' ) ); ?></p>
			<h1 class="rpets-flyer__name"><?php echo esc_html( $rp_name ); ?></h1>
			<?php if ( $rp_d['tagline'] ) : ?><p class="rpets-flyer__tagline"><?php echo esc_html( $rp_d['tagline'] ); ?></p><?php endif; ?>
			<?php if ( $rp_facts ) : ?>
				<dl class="rpets-flyer__facts">
					<?php foreach ( $rp_facts as $rp_label => $rp_val ) : ?>
						<div><dt><?php echo esc_html( $rp_label ); ?></dt><dd><?php echo esc_html( $rp_val ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>
			<h2 class="rpets-flyer__h"><?php esc_html_e( 'Good with', 'rescue-pets' ); ?></h2>
			<?php echo rpets_good_with( $rp_d ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<h2 class="rpets-flyer__h"><?php esc_html_e( 'Vet care', 'rescue-pets' ); ?></h2>
			<?php echo rpets_vet_list( $rp_d ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
	</div>
	<div class="rpets-flyer__lower<?php echo $rp_extra ? '' : ' is-single'; ?>">
		<?php if ( $rp_story ) : ?>
			<section>
				<h2 class="rpets-flyer__h"><?php /* translators: %s: name */ echo esc_html( sprintf( __( 'About %s', 'rescue-pets' ), $rp_name ) ); ?></h2>
				<p class="rpets-flyer__story"><?php echo esc_html( $rp_story ); ?></p>
			</section>
		<?php endif; ?>
		<?php if ( $rp_extra ) : ?>
			<section>
				<h2 class="rpets-flyer__h"><?php /* translators: %s: name */ echo esc_html( sprintf( __( 'More about %s', 'rescue-pets' ), $rp_name ) ); ?></h2>
				<dl class="rpets-flyer__extra">
					<?php foreach ( $rp_extra as $rp_label => $rp_val ) : ?>
						<div><dt><?php echo esc_html( $rp_label ); ?></dt><dd><?php echo esc_html( $rp_val ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			</section>
		<?php endif; ?>
	</div>
	<footer class="rpets-flyer__foot">
		<div class="rpets-flyer__qr" id="rpets-qr" data-url="<?php echo esc_url( $rp_link ); ?>" role="img" aria-label="<?php /* translators: %s: name */ echo esc_attr( sprintf( __( 'QR code for %s\'s page', 'rescue-pets' ), $rp_name ) ); ?>"></div>
		<div class="rpets-flyer__contact">
			<?php /* translators: %s: name */ ?>
			<p class="rpets-flyer__cta"><?php echo esc_html( 'adopted' === $rp_d['status'] ? sprintf( __( 'Scan to read %s\'s story and meet our other animals', 'rescue-pets' ), $rp_name ) : sprintf( __( 'Scan to meet %s and apply', 'rescue-pets' ), $rp_name ) ); ?></p>
			<p class="rpets-flyer__lines">
				<?php if ( rpets_opt( 'phone' ) ) : ?><span><?php echo rpets_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( rpets_opt( 'phone' ) ); ?></span><?php endif; ?>
				<?php if ( rpets_opt( 'email' ) ) : ?><span><?php echo rpets_icon( 'envelope' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( rpets_opt( 'email' ) ); ?></span><?php endif; ?>
				<?php if ( rpets_opt( 'location' ) ) : ?><span><?php echo rpets_icon( 'location' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( rpets_opt( 'location' ) ); ?></span><?php endif; ?>
			</p>
			<p class="rpets-flyer__site"><?php echo esc_html( $rp_site ); ?><?php if ( $rp_d['fee'] && 'adopted' !== $rp_d['status'] ) : ?> &nbsp;·&nbsp; <?php /* translators: %s: fee */ echo esc_html( sprintf( __( 'Adoption fee %s', 'rescue-pets' ), $rp_d['fee'] ) ); ?><?php endif; ?></p>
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
