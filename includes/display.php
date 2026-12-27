<?php
/**
 * Front end: pet pages and lists inside any theme, block or classic, always showing the whole photo.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Styles and the small photo viewer script.
 */
function rpets_assets() {
	wp_register_style( 'rescue-pets', RPETS_URL . 'assets/css/rescue-pets.css', array(), RPETS_VERSION );
	wp_register_script( 'rescue-pets', RPETS_URL . 'assets/js/rescue-pets.js', array(), RPETS_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	$accent = rpets_opt( 'accent' );
	if ( $accent ) {
		wp_add_inline_style( 'rescue-pets', ':root{--rpets-accent:' . sanitize_hex_color( $accent ) . '}' );
	}
	if ( is_singular( RPETS_TYPE ) || is_post_type_archive( RPETS_TYPE ) ) {
		rpets_enqueue();
	}
}
add_action( 'wp_enqueue_scripts', 'rpets_assets' );

/**
 * Load the styles and script (also called by shortcodes).
 */
function rpets_enqueue() {
	wp_enqueue_style( 'rescue-pets' );
	wp_enqueue_script( 'rescue-pets' );
}

/**
 * Whole-photo frame: the full photo, never cropped, over a soft blurred copy of itself.
 *
 * @param int    $att   Attachment ID.
 * @param string $size  Image size.
 * @param string $alt   Alt text.
 * @param array  $attrs Extra img attributes.
 * @return string
 */
function rpets_photo( $att, $size, $alt, $attrs = array() ) {
	$small = wp_get_attachment_image_url( $att, 'medium' );
	$img   = wp_get_attachment_image( $att, $size, false, array_merge( array( 'alt' => $alt, 'class' => 'rpets-photo__img' ), $attrs ) );
	if ( ! $img ) {
		return '';
	}
	return '<span class="rpets-photo" style="--rpets-bg:url(\'' . esc_url( $small ) . '\')">' . $img . '</span>';
}

/**
 * Empty photo placeholder.
 *
 * @return string
 */
function rpets_no_photo() {
	return '<span class="rpets-photo is-empty">' . rpets_icon( 'paw' ) . '<span class="rpets-sr">' . esc_html__( 'No photo yet', 'rescue-pets' ) . '</span></span>';
}

/**
 * One card.
 *
 * @param WP_Post|int $post    Pet.
 * @param string      $heading Heading tag.
 * @return string
 */
function rpets_card( $post, $heading = 'h3' ) {
	$post  = get_post( $post );
	$d     = rpets_pet( $post->ID );
	$facts = array_slice( rpets_short_facts( $d ), 0, 3 );
	$link  = get_permalink( $post );
	$name  = get_the_title( $post );
	$thumb = get_post_thumbnail_id( $post );
	$tag   = in_array( $heading, array( 'h2', 'h3', 'h4' ), true ) ? $heading : 'h3';
	ob_start();
	?>
	<article class="rpets-card is-<?php echo esc_attr( $d['status'] ); ?>">
		<a class="rpets-card__photo" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
			<?php echo $thumb ? rpets_photo( $thumb, 'rpets-card', '', array( 'loading' => 'lazy' ) ) : rpets_no_photo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php if ( 'available' !== $d['status'] ) : ?>
				<span class="rpets-status is-<?php echo esc_attr( $d['status'] ); ?>"><?php echo esc_html( rpets_status_label( $d['status'] ) ); ?></span>
			<?php endif; ?>
		</a>
		<div class="rpets-card__body">
			<<?php echo esc_html( $tag ); ?> class="rpets-card__name"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $name ); ?><?php if ( 'available' !== $d['status'] ) : ?><span class="rpets-sr">, <?php echo esc_html( rpets_status_label( $d['status'] ) ); ?></span><?php endif; ?></a></<?php echo esc_html( $tag ); ?>>
			<?php $intro = $d['tagline'] ? $d['tagline'] : wp_trim_words( wp_strip_all_tags( strip_shortcodes( has_excerpt( $post ) ? $post->post_excerpt : $post->post_content ) ), 16, '…' ); ?>
			<?php if ( $intro ) : ?><p class="rpets-card__tagline"><?php echo esc_html( $intro ); ?></p><?php endif; ?>
			<?php if ( $facts ) : ?>
				<ul class="rpets-chips"><?php foreach ( $facts as $f ) : ?><li><?php echo esc_html( $f ); ?></li><?php endforeach; ?></ul>
			<?php endif; ?>
			<?php if ( rpets_vet_done( $d ) ) : ?>
				<p class="rpets-card__vet"><?php echo rpets_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Fixed, vaccinated and chipped', 'rescue-pets' ); ?></p>
			<?php endif; ?>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * Grid of cards.
 *
 * @param WP_Post[] $pets    Pets.
 * @param string    $empty   Message when empty.
 * @param string    $heading Card heading tag.
 * @return string
 */
function rpets_grid( $pets, $empty, $heading = 'h3' ) {
	rpets_enqueue();
	if ( ! $pets ) {
		return '<p class="rpets-empty">' . esc_html( $empty ) . '</p>';
	}
	$out = '<div class="rpets-grid">';
	foreach ( $pets as $pet ) {
		$out .= rpets_card( $pet, $heading );
	}
	return $out . '</div>';
}

/**
 * Species filter links for the list, when there's more than one kind of animal.
 *
 * @param string $current Current species.
 * @return string
 */
function rpets_species_filter( $current ) {
	global $wpdb;
	$found = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_rpets_species' AND pm.meta_value <> '' AND p.post_type = %s AND p.post_status = 'publish'", RPETS_TYPE ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( count( $found ) < 2 ) {
		return '';
	}
	sort( $found );
	$base = get_post_type_archive_link( RPETS_TYPE );
	$out  = '<nav class="rpets-filter" aria-label="' . esc_attr__( 'Show', 'rescue-pets' ) . '"><a href="' . esc_url( $base ) . '"' . ( '' === $current ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'All', 'rescue-pets' ) . '</a>';
	foreach ( $found as $s ) {
		$out .= '<a href="' . esc_url( add_query_arg( 'species', rawurlencode( strtolower( $s ) ), $base ) ) . '"' . ( strtolower( $s ) === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $s ) . '</a>';
	}
	return $out . '</nav>';
}

/**
 * The species filter applies to the public list.
 *
 * @param WP_Query $q Query.
 */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() || ! $q->is_post_type_archive( RPETS_TYPE ) || empty( $_GET['species'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$meta   = (array) $q->get( 'meta_query' );
		$meta   = array( 'relation' => 'AND', $meta, array( 'key' => '_rpets_species', 'value' => ucfirst( sanitize_key( $_GET['species'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$q->set( 'meta_query', $meta );
	},
	20
);

/**
 * The list page (archive) body.
 *
 * @return string
 */
function rpets_render_archive() {
	global $wp_query;
	rpets_enqueue();
	$current = isset( $_GET['species'] ) ? sanitize_key( $_GET['species'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	/* translators: %s: Pets */
	$title = sprintf( __( 'Adoptable %s', 'rescue-pets' ), strtolower( rpets_label( true ) ) );
	$out   = '<div class="rpets rpets-archive"><header class="rpets-archive__head"><h1 class="rpets-archive__title">' . esc_html( $title ) . '</h1>';
	if ( rpets_opt( 'application_url' ) ) {
		$out .= '<p class="rpets-archive__lead">' . esc_html__( 'Meet someone you love? The application takes about ten minutes.', 'rescue-pets' ) . '</p>';
	}
	$out .= '</header>' . rpets_species_filter( $current );
	/* translators: %s: pets */
	$out .= rpets_grid( $wp_query->posts, sprintf( __( 'All our %s have found homes for now. Check back soon.', 'rescue-pets' ), strtolower( rpets_label( true ) ) ), 'h2' );
	$out .= '<div class="rpets-pager">' . paginate_links( array( 'type' => 'list' ) ) . '</div></div>';
	return $out;
}

/**
 * One pet's page body.
 *
 * @param int $id Post ID.
 * @return string
 */
function rpets_render_single( $id = 0 ) {
	$id = $id ? $id : get_queried_object_id();
	$post = get_post( $id );
	if ( ! $post || RPETS_TYPE !== $post->post_type ) {
		return '';
	}
	rpets_enqueue();
	$d      = rpets_pet( $id );
	$name   = get_the_title( $post );
	$photos = rpets_photo_ids( $id );
	$facts  = array_filter(
		array(
			__( 'Breed', 'rescue-pets' )   => $d['breed'],
			__( 'Age', 'rescue-pets' )     => trim( $d['age'] . ( $d['age'] && $d['age_group'] ? ' (' . $d['age_group'] . ')' : ( $d['age'] ? '' : $d['age_group'] ) ) ),
			__( 'Sex', 'rescue-pets' )     => $d['sex'],
			__( 'Size', 'rescue-pets' )    => $d['size'],
			__( 'Weight', 'rescue-pets' )  => $d['weight'],
			__( 'Color', 'rescue-pets' )   => $d['color'],
			__( 'Adoption fee', 'rescue-pets' ) => $d['fee'],
		)
	);
	$extra    = rpets_extra_details( $id );
	$story    = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
	$source   = array( 'wagtopia' => 'Wagtopia', 'petfinder' => 'Petfinder' );
	ob_start();
	?>
	<article class="rpets rpets-single is-<?php echo esc_attr( $d['status'] ); ?>">
		<div class="rpets-single__top">
			<div class="rpets-gallery" data-rpets-gallery>
				<?php if ( $photos ) : ?>
					<figure class="rpets-gallery__main">
						<a class="rpets-gallery__open" href="<?php echo esc_url( wp_get_attachment_image_url( $photos[0], 'full' ) ); ?>" data-rpets-open="0">
							<?php echo rpets_photo( $photos[0], 'rpets-large', $name, array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(min-width: 900px) 50vw, 100vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<span class="rpets-gallery__zoom"><?php echo rpets_icon( 'expand' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="rpets-sr"><?php /* translators: %s: name */ echo esc_html( sprintf( __( 'See the full photo of %s', 'rescue-pets' ), $name ) ); ?></span></span>
						</a>
					</figure>
					<?php if ( count( $photos ) > 1 ) : ?>
						<ul class="rpets-gallery__thumbs" aria-label="<?php /* translators: %s: name */ echo esc_attr( sprintf( __( 'More photos of %s', 'rescue-pets' ), $name ) ); ?>">
							<?php foreach ( $photos as $i => $pid ) : ?>
								<li>
									<a href="<?php echo esc_url( wp_get_attachment_image_url( $pid, 'full' ) ); ?>" data-rpets-open="<?php echo esc_attr( $i ); ?>" data-rpets-full="<?php echo esc_url( wp_get_attachment_image_url( $pid, 'rpets-large' ) ); ?>" <?php echo 0 === $i ? 'aria-current="true"' : ''; ?>>
										<?php echo rpets_photo( $pid, 'medium', '', array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
										<?php /* translators: 1: photo number, 2: total, 3: name */ ?>
										<span class="rpets-sr"><?php echo esc_html( sprintf( __( 'Photo %1$d of %2$d of %3$s', 'rescue-pets' ), $i + 1, count( $photos ), $name ) ); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				<?php else : ?>
					<figure class="rpets-gallery__main"><?php echo rpets_no_photo(); // phpcs:ignore WordPress.Security.EscapeOutput ?></figure>
				<?php endif; ?>
			</div>

			<div class="rpets-single__info">
				<p class="rpets-status is-<?php echo esc_attr( $d['status'] ); ?>"><?php echo esc_html( rpets_status_label( $d['status'] ) ); ?></p>
				<h1 class="rpets-single__name"><?php echo esc_html( $name ); ?></h1>
				<?php if ( $d['tagline'] ) : ?><p class="rpets-single__tagline"><?php echo esc_html( $d['tagline'] ); ?></p><?php endif; ?>
				<?php if ( $facts ) : ?>
					<dl class="rpets-facts">
						<?php foreach ( $facts as $label => $val ) : ?>
							<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $val ); ?></dd></div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>
				<h2 class="rpets-h3"><?php esc_html_e( 'Good with', 'rescue-pets' ); ?></h2>
				<?php echo rpets_good_with( $d ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<h2 class="rpets-h3"><?php esc_html_e( 'Vet care', 'rescue-pets' ); ?></h2>
				<?php echo rpets_vet_list( $d ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<p class="rpets-actions">
					<?php if ( 'adopted' !== $d['status'] && rpets_opt( 'application_url' ) ) : ?>
						<a class="rpets-btn" href="<?php echo esc_url( rpets_opt( 'application_url' ) ); ?>" target="_blank" rel="noopener"><?php echo rpets_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php /* translators: %s: name */ echo esc_html( sprintf( __( 'Apply to adopt %s', 'rescue-pets' ), $name ) ); ?><span class="rpets-sr"> <?php esc_html_e( '(opens in a new tab)', 'rescue-pets' ); ?></span></a>
					<?php endif; ?>
					<?php if ( 'adopted' !== $d['status'] && rpets_opt( 'foster_url' ) ) : ?>
						<a class="rpets-btn is-ghost" href="<?php echo esc_url( rpets_opt( 'foster_url' ) ); ?>" target="_blank" rel="noopener"><?php echo rpets_icon( 'house' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Foster', 'rescue-pets' ); ?><span class="rpets-sr"> <?php esc_html_e( '(opens in a new tab)', 'rescue-pets' ); ?></span></a>
					<?php endif; ?>
					<a class="rpets-btn is-ghost" href="<?php echo esc_url( rpets_flyer_url( $id ) ); ?>" target="_blank" rel="noopener"><?php echo rpets_icon( 'print' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Printable flyer', 'rescue-pets' ); ?><span class="rpets-sr"> <?php esc_html_e( '(opens in a new tab)', 'rescue-pets' ); ?></span></a>
				</p>
				<?php if ( $d['source_url'] && isset( $source[ $d['source'] ] ) ) : ?>
					<p class="rpets-small"><a href="<?php echo esc_url( $d['source_url'] ); ?>" target="_blank" rel="noopener"><?php /* translators: 1: name, 2: Wagtopia */ echo esc_html( sprintf( __( 'See %1$s on %2$s', 'rescue-pets' ), $name, $source[ $d['source'] ] ) ); ?> <?php echo rpets_icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></p>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( trim( wp_strip_all_tags( $story ) ) ) : ?>
			<section class="rpets-single__story">
				<h2 class="rpets-h2"><?php /* translators: %s: name */ echo esc_html( sprintf( __( 'About %s', 'rescue-pets' ), $name ) ); ?></h2>
				<div class="rpets-prose"><?php echo $story; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			</section>
		<?php endif; ?>

		<?php if ( $extra ) : ?>
			<section class="rpets-single__more">
				<h2 class="rpets-h2"><?php /* translators: %s: name */ echo esc_html( sprintf( __( 'More about %s', 'rescue-pets' ), $name ) ); ?></h2>
				<dl class="rpets-details">
					<?php foreach ( $extra as $label => $val ) : ?>
						<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $val ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			</section>
		<?php endif; ?>

		<?php
		$more = array_values(
			array_filter(
				rpets_get_pets( array( 'available', 'pending', 'soon' ), 4 ),
				function ( $p ) use ( $id ) {
					return $id !== $p->ID;
				}
			)
		);
		if ( 'adopted' !== $d['status'] && $more ) :
			?>
			<section class="rpets-single__others">
				<h2 class="rpets-h2"><?php /* translators: %s: pets */ echo esc_html( sprintf( __( 'More %s to meet', 'rescue-pets' ), strtolower( rpets_label( true ) ) ) ); ?></h2>
				<?php echo rpets_grid( array_slice( $more, 0, 3 ), '', 'h3' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</section>
		<?php endif; ?>

		<dialog class="rpets-viewer" data-rpets-viewer aria-label="<?php /* translators: %s: name */ echo esc_attr( sprintf( __( 'Photos of %s', 'rescue-pets' ), $name ) ); ?>">
			<img class="rpets-viewer__img" alt="" src="data:image/gif;base64,R0lGODlhAQABAAAAACw=">
			<p class="rpets-viewer__count" aria-live="polite"></p>
			<button type="button" class="rpets-viewer__btn is-prev" data-rpets-prev><span aria-hidden="true">&lsaquo;</span><span class="rpets-sr"><?php esc_html_e( 'Previous photo', 'rescue-pets' ); ?></span></button>
			<button type="button" class="rpets-viewer__btn is-next" data-rpets-next><span aria-hidden="true">&rsaquo;</span><span class="rpets-sr"><?php esc_html_e( 'Next photo', 'rescue-pets' ); ?></span></button>
			<button type="button" class="rpets-viewer__btn is-close" data-rpets-close><?php echo rpets_icon( 'xmark' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="rpets-sr"><?php esc_html_e( 'Close', 'rescue-pets' ); ?></span></button>
		</dialog>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * Templates. A theme can override with single-rescue_pet.php / archive-rescue_pet.php,
 * or (block themes) its own single-rescue_pet / archive-rescue_pet templates.
 */
function rpets_register_block_templates() {
	if ( ! function_exists( 'register_block_template' ) || ! wp_is_block_theme() ) {
		return;
	}
	$wrap = function ( $shortcode ) {
		return '<!-- wp:template-part {"slug":"header","tagName":"header"} /--><!-- wp:group {"tagName":"main","layout":{"type":"constrained","contentSize":"1180px"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|60","left":"var:preset|spacing|40","right":"var:preset|spacing|40"}}}} --><main class="wp-block-group" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--60);padding-left:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40)"><!-- wp:shortcode -->' . $shortcode . '<!-- /wp:shortcode --></main><!-- /wp:group --><!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';
	};
	register_block_template(
		'rescue-pets//single-' . RPETS_TYPE,
		array(
			/* translators: %s: Pet */
			'title'       => sprintf( __( 'Single %s', 'rescue-pets' ), rpets_label() ),
			'description' => __( 'One animal\'s page, from Rescue Pets.', 'rescue-pets' ),
			'content'     => $wrap( '[rescue_pet_page]' ),
		)
	);
	register_block_template(
		'rescue-pets//archive-' . RPETS_TYPE,
		array(
			/* translators: %s: Pets */
			'title'       => sprintf( __( '%s list', 'rescue-pets' ), rpets_label( true ) ),
			'description' => __( 'The list of adoptable animals, from Rescue Pets.', 'rescue-pets' ),
			'content'     => $wrap( '[rescue_pet_list]' ),
		)
	);
}
add_action( 'init', 'rpets_register_block_templates', 20 );

/**
 * Classic themes: use the plugin's simple templates unless the theme has its own.
 *
 * @param string $template Template.
 * @return string
 */
function rpets_template_include( $template ) {
	if ( wp_is_block_theme() ) {
		return $template;
	}
	if ( is_singular( RPETS_TYPE ) && ! locate_template( array( 'single-' . RPETS_TYPE . '.php' ) ) ) {
		return RPETS_DIR . 'templates/classic-single.php';
	}
	if ( is_post_type_archive( RPETS_TYPE ) && ! locate_template( array( 'archive-' . RPETS_TYPE . '.php' ) ) ) {
		return RPETS_DIR . 'templates/classic-archive.php';
	}
	return $template;
}
add_filter( 'template_include', 'rpets_template_include', 50 );

/**
 * Body class hook for themes that want it.
 */
add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_singular( RPETS_TYPE ) || is_post_type_archive( RPETS_TYPE ) ) {
			$classes[] = 'rescue-pets-page';
		}
		return $classes;
	}
);
