<?php
/**
 * The adoptable list, for classic themes without their own archive-rescue_pet.php.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<main id="main" class="rpets-main">
	<?php echo rpets_render_archive(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</main>
<?php
get_footer();
