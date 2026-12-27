<?php
/**
 * One animal's page, for classic themes without their own single-rescue_pet.php.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<main id="main" class="rpets-main">
	<?php
	while ( have_posts() ) :
		the_post();
		echo rpets_render_single( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput
	endwhile;
	?>
</main>
<?php
get_footer();
