<?php
/**
 * Pet Manager page.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.NonceVerification -- read-only view parameters.
$rp_user   = wp_get_current_user();
$rp_first  = $rp_user->first_name ? $rp_user->first_name : $rp_user->display_name;
$rp_edit   = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
$rp_new    = isset( $_GET['new'] );
$rp_show   = isset( $_GET['show'] ) ? sanitize_key( $_GET['show'] ) : 'home';
$rp_msg    = isset( $_GET['rpets_msg'] ) ? sanitize_key( $_GET['rpets_msg'] ) : '';
$rp_msgpet = isset( $_GET['pet'] ) ? absint( $_GET['pet'] ) : 0;
$rp_src    = isset( $_GET['source'] ) ? sanitize_key( $_GET['source'] ) : 'wagtopia';
$rp_rname  = isset( $_GET['name'] ) ? sanitize_text_field( wp_unslash( $_GET['name'] ) ) : '';
// phpcs:enable
$rp_one    = rpets_label();
$rp_many   = rpets_label( true );
$rp_st     = rpets_statuses();
$rp_f      = rpets_fields();
if ( $rp_edit && ( RPETS_TYPE !== get_post_type( $rp_edit ) || ! current_user_can( 'edit_post', $rp_edit ) ) ) {
	$rp_edit = 0;
}
wp_enqueue_style( 'rescue-pets', RPETS_URL . 'assets/css/rescue-pets.css', array(), RPETS_VERSION );
wp_enqueue_script( 'rpets-manager', RPETS_URL . 'assets/js/manager.js', array(), RPETS_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
$rp_last = rpets_sync_last( $rp_src );
$rp_msgs = array(
	/* translators: %s: name */
	'saved'   => $rp_msgpet ? sprintf( __( '%s is saved and live on the website.', 'rescue-pets' ), get_the_title( $rp_msgpet ) ) : __( 'Saved.', 'rescue-pets' ),
	/* translators: 1: name, 2: status */
	'status'  => $rp_msgpet ? sprintf( __( '%1$s is now "%2$s".', 'rescue-pets' ), get_the_title( $rp_msgpet ), rpets_status_label( rpets_pet( $rp_msgpet )['status'] ) ) : __( 'Status updated.', 'rescue-pets' ),
	/* translators: %s: name */
	'removed' => sprintf( __( '%s was removed from the website.', 'rescue-pets' ), $rp_rname ? $rp_rname : $rp_one ),
	/* translators: %s: pet */
	'noname'  => sprintf( __( 'Every %s needs a name before saving.', 'rescue-pets' ), strtolower( $rp_one ) ),
	'error'   => __( 'Something went wrong saving. Please try again.', 'rescue-pets' ),
	'synced'  => $rp_last ? $rp_last['message'] : __( 'Check finished.', 'rescue-pets' ),
);
$rp_select = function ( $key, $d ) use ( $rp_f ) {
	echo '<select class="rpets-mgr-input" id="f_' . esc_attr( $key ) . '" name="rpets[' . esc_attr( $key ) . ']">';
	foreach ( $rp_f[ $key ][2] as $v => $l ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $v ), selected( $d[ $key ], (string) $v, false ), esc_html( '—' === $l ? __( 'Choose…', 'rescue-pets' ) : $l ) );
	}
	echo '</select>';
};
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<?php
add_filter(
	'pre_get_document_title',
	function () use ( $rp_one ) {
		/* translators: 1: Pet, 2: rescue name */
		return sprintf( __( '%1$s Manager · %2$s', 'rescue-pets' ), $rp_one, rpets_rescue_name() );
	}
);
if ( ! current_theme_supports( 'title-tag' ) ) {
	echo '<title>' . esc_html( wp_get_document_title() ) . '</title>';
}
wp_head();
?>
</head>
<body class="rpets-mgr-body">
<a class="rpets-skip" href="#rpets-main"><?php esc_html_e( 'Skip to content', 'rescue-pets' ); ?></a>
<header class="rpets-mgr-bar">
	<div class="rpets-mgr-wrap rpets-mgr-bar__inner">
		<a class="rpets-mgr-brand" href="<?php echo esc_url( rpets_manager_url() ); ?>">
			<span class="rpets-mgr-brand__mark"><?php echo rpets_icon( 'paw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span><strong><?php /* translators: %s: Pet */ echo esc_html( sprintf( __( '%s Manager', 'rescue-pets' ), $rp_one ) ); ?></strong><small><?php echo esc_html( rpets_rescue_name() ); ?></small></span>
		</a>
		<nav class="rpets-mgr-links" aria-label="<?php esc_attr_e( 'Account', 'rescue-pets' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View website', 'rescue-pets' ); ?></a>
			<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Log out', 'rescue-pets' ); ?></a>
		</nav>
	</div>
</header>
<main class="rpets-mgr rpets-mgr-wrap" id="rpets-main">
	<?php if ( $rp_msg && isset( $rp_msgs[ $rp_msg ] ) ) : ?>
		<p class="rpets-mgr-note<?php echo in_array( $rp_msg, array( 'noname', 'error' ), true ) ? ' is-warn' : ''; ?>" role="status"><?php echo esc_html( $rp_msgs[ $rp_msg ] ); ?></p>
	<?php endif; ?>

	<?php if ( $rp_edit || $rp_new ) : ?>
		<?php
		$d       = $rp_edit ? rpets_pet( $rp_edit ) : array_merge( array_fill_keys( array_keys( $rp_f ), '' ), array( 'status' => 'available', 'spayed' => '1', 'vaccinated' => '1', 'microchipped' => '1', 'source' => '' ) );
		$name    = $rp_edit ? get_the_title( $rp_edit ) : '';
		$story   = $rp_edit ? get_post_field( 'post_content', $rp_edit ) : '';
		$thumb   = $rp_edit ? get_the_post_thumbnail_url( $rp_edit, 'rpets-card' ) : '';
		$gallery = $rp_edit ? array_filter( array_map( 'absint', (array) get_post_meta( $rp_edit, '_rpets_gallery', true ) ) ) : array();
		?>
		<p class="rpets-mgr-back"><a href="<?php echo esc_url( rpets_manager_url() ); ?>">&larr; <?php /* translators: %s: Pets */ echo esc_html( sprintf( __( 'All %s', 'rescue-pets' ), strtolower( $rp_many ) ) ); ?></a></p>
		<h1 class="rpets-mgr-title"><?php /* translators: 1: name, 2: pet */ echo esc_html( $rp_edit ? sprintf( __( 'Edit %s', 'rescue-pets' ), $name ) : sprintf( __( 'Add a new %s', 'rescue-pets' ), strtolower( $rp_one ) ) ); ?></h1>
		<?php if ( $d['source'] ) : ?>
			<p class="rpets-mgr-hint"><?php /* translators: %s: Wagtopia */ echo esc_html( sprintf( __( 'This listing comes from %s. Text you write here is kept when it updates.', 'rescue-pets' ), 'wagtopia' === $d['source'] ? 'Wagtopia' : 'Petfinder' ) ); ?></p>
		<?php endif; ?>

		<form class="rpets-mgr-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="rpets_manager_save">
			<input type="hidden" name="pet_id" value="<?php echo esc_attr( $rp_edit ); ?>">
			<?php wp_nonce_field( 'rpets_manager_save' ); ?>
			<div class="rpets-mgr-form__grid">
				<section class="rpets-mgr-photos" aria-labelledby="rp-photos-h">
					<h2 class="rpets-mgr-h" id="rp-photos-h"><?php esc_html_e( 'Photos', 'rescue-pets' ); ?></h2>
					<label class="rpets-mgr-drop" for="pet_photo">
						<img id="rpets-photo-preview" src="<?php echo esc_url( $thumb ); ?>" alt="" <?php echo $thumb ? '' : 'hidden'; ?>>
						<span class="rpets-mgr-drop__text" <?php echo $thumb ? 'hidden' : ''; ?>><?php echo rpets_icon( 'camera' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><strong><?php esc_html_e( 'Add the main photo', 'rescue-pets' ); ?></strong><small><?php esc_html_e( 'The whole photo always shows, nothing is cut off.', 'rescue-pets' ); ?></small></span>
						<span class="rpets-mgr-drop__change" <?php echo $thumb ? '' : 'hidden'; ?>><?php esc_html_e( 'Change main photo', 'rescue-pets' ); ?></span>
					</label>
					<input id="pet_photo" name="pet_photo" type="file" accept="image/*" class="rpets-sr-input">
					<?php if ( $gallery ) : ?>
						<ul class="rpets-mgr-gallery">
							<?php foreach ( $gallery as $gid ) : ?>
								<li><?php echo wp_get_attachment_image( $gid, 'medium', false, array( 'alt' => '' ) ); ?><label><input type="checkbox" name="remove_photo[]" value="<?php echo esc_attr( $gid ); ?>"> <?php esc_html_e( 'Remove', 'rescue-pets' ); ?></label></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<label class="rpets-btn is-ghost is-small" for="pet_more"><?php echo rpets_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Add more photos', 'rescue-pets' ); ?></label>
					<input id="pet_more" name="pet_more[]" type="file" accept="image/*" multiple class="rpets-sr-input">
					<p class="rpets-mgr-hint" id="rpets-more-count" aria-live="polite" hidden></p>
				</section>

				<section class="rpets-mgr-fields">
					<label class="rpets-mgr-label" for="pet_name"><?php esc_html_e( 'Name', 'rescue-pets' ); ?></label>
					<input class="rpets-mgr-input is-big" id="pet_name" name="pet_name" type="text" value="<?php echo esc_attr( $name ); ?>" required autocomplete="off">

					<fieldset class="rpets-mgr-fieldset">
						<legend class="rpets-mgr-label"><?php esc_html_e( 'Status', 'rescue-pets' ); ?></legend>
						<div class="rpets-mgr-pills">
							<?php foreach ( $rp_st as $k => $label ) : ?>
								<label class="rpets-mgr-pill is-<?php echo esc_attr( $k ); ?>"><input type="radio" name="rpets[status]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $d['status'], $k ); ?>><span><?php echo esc_html( $label ); ?></span></label>
							<?php endforeach; ?>
						</div>
					</fieldset>

					<label class="rpets-mgr-label" for="f_tagline"><?php esc_html_e( 'One-line intro', 'rescue-pets' ); ?></label>
					<input class="rpets-mgr-input" id="f_tagline" name="rpets[tagline]" type="text" value="<?php echo esc_attr( $d['tagline'] ); ?>" placeholder="<?php esc_attr_e( 'Sweet, gentle and great on a leash', 'rescue-pets' ); ?>">

					<label class="rpets-mgr-label" for="pet_story"><?php esc_html_e( 'Their story', 'rescue-pets' ); ?></label>
					<textarea class="rpets-mgr-input" id="pet_story" name="pet_story" rows="7"><?php echo esc_textarea( trim( wp_strip_all_tags( preg_replace( array( '#</p>\s*#i', '#<br\s*/?>#i' ), array( "\n\n", "\n" ), $story ) ) ) ); ?></textarea>

					<h2 class="rpets-mgr-h"><?php esc_html_e( 'The basics', 'rescue-pets' ); ?></h2>
					<div class="rpets-mgr-basics">
						<div><label class="rpets-mgr-label" for="f_species"><?php esc_html_e( 'Species', 'rescue-pets' ); ?></label><?php $rp_select( 'species', $d ); ?></div>
						<?php foreach ( array( 'breed', 'age' ) as $k ) : ?>
							<div><label class="rpets-mgr-label" for="f_<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $rp_f[ $k ][0] ); ?></label><input class="rpets-mgr-input" id="f_<?php echo esc_attr( $k ); ?>" name="rpets[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $d[ $k ] ); ?>"></div>
						<?php endforeach; ?>
						<?php foreach ( array( 'age_group', 'sex', 'size' ) as $k ) : ?>
							<div><label class="rpets-mgr-label" for="f_<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $rp_f[ $k ][0] ); ?></label><?php $rp_select( $k, $d ); ?></div>
						<?php endforeach; ?>
						<?php foreach ( array( 'weight', 'color', 'fee' ) as $k ) : ?>
							<div><label class="rpets-mgr-label" for="f_<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $rp_f[ $k ][0] ); ?></label><input class="rpets-mgr-input" id="f_<?php echo esc_attr( $k ); ?>" name="rpets[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $d[ $k ] ); ?>"></div>
						<?php endforeach; ?>
					</div>

					<h2 class="rpets-mgr-h"><?php esc_html_e( 'Gets along with', 'rescue-pets' ); ?></h2>
					<div class="rpets-mgr-along">
						<?php foreach ( array( 'good_dogs' => __( 'Dogs', 'rescue-pets' ), 'good_cats' => __( 'Cats', 'rescue-pets' ), 'good_kids' => __( 'Kids', 'rescue-pets' ) ) as $k => $label ) : ?>
							<fieldset class="rpets-mgr-yn">
								<legend><?php echo esc_html( $label ); ?></legend>
								<?php foreach ( array( 'yes' => __( 'Yes', 'rescue-pets' ), 'no' => __( 'No', 'rescue-pets' ), '' => __( 'Not sure', 'rescue-pets' ) ) as $v => $l ) : ?>
									<label><input type="radio" name="rpets[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $v ); ?>" <?php checked( $d[ $k ], $v ); ?>><span><?php echo esc_html( $l ); ?></span></label>
								<?php endforeach; ?>
							</fieldset>
						<?php endforeach; ?>
					</div>

					<h2 class="rpets-mgr-h"><?php esc_html_e( 'Vet care', 'rescue-pets' ); ?></h2>
					<p class="rpets-mgr-hint"><?php esc_html_e( 'Anything left unticked shows as "before adoption".', 'rescue-pets' ); ?></p>
					<div class="rpets-mgr-toggles">
						<?php foreach ( array( 'spayed', 'vaccinated', 'microchipped', 'housetrained' ) as $k ) : ?>
							<label class="rpets-mgr-toggle"><input type="checkbox" name="rpets[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( $d[ $k ], '1' ); ?>><span><?php echo rpets_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $rp_f[ $k ][0] ); ?></span></label>
						<?php endforeach; ?>
					</div>
					<?php if ( $d['source'] ) : ?>
						<label class="rpets-mgr-toggle is-sync"><input type="checkbox" name="rpets[sync]" value="1" <?php checked( $d['sync'], '1' ); ?>><span><?php echo rpets_icon( 'rotate' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php /* translators: %s: Wagtopia */ echo esc_html( sprintf( __( 'Keep updating from %s', 'rescue-pets' ), 'wagtopia' === $d['source'] ? 'Wagtopia' : 'Petfinder' ) ); ?></span></label>
					<?php else : ?>
						<input type="hidden" name="rpets[sync]" value="<?php echo esc_attr( $d['sync'] ); ?>">
					<?php endif; ?>
				</section>
			</div>
			<div class="rpets-mgr-savebar">
				<button class="rpets-btn rpets-mgr-save" type="submit"><?php /* translators: %s: pet */ echo esc_html( $rp_edit ? __( 'Save changes', 'rescue-pets' ) : sprintf( __( 'Add this %s', 'rescue-pets' ), strtolower( $rp_one ) ) ); ?></button>
				<a class="rpets-mgr-cancel" href="<?php echo esc_url( rpets_manager_url() ); ?>"><?php esc_html_e( 'Cancel', 'rescue-pets' ); ?></a>
			</div>
		</form>

		<?php if ( $rp_edit ) : ?>
			<details class="rpets-mgr-remove">
				<summary><?php /* translators: %s: name */ echo esc_html( sprintf( __( 'Remove %s from the website', 'rescue-pets' ), $name ) ); ?></summary>
				<p><?php esc_html_e( 'Use this for listings added by mistake. For adopted animals, set the status to Adopted instead, so they show on Happy Tails.', 'rescue-pets' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="rpets_manager_remove">
					<input type="hidden" name="pet_id" value="<?php echo esc_attr( $rp_edit ); ?>">
					<?php wp_nonce_field( 'rpets_manager_remove' ); ?>
					<button class="rpets-btn is-danger is-small" type="submit"><?php /* translators: %s: name */ echo esc_html( sprintf( __( 'Yes, remove %s', 'rescue-pets' ), $name ) ); ?></button>
				</form>
			</details>
		<?php endif; ?>

	<?php else : ?>
		<?php
		$counts = array();
		foreach ( array_keys( $rp_st ) as $k ) {
			$counts[ $k ] = count( rpets_get_pets( array( $k ) ) );
		}
		$filters = array(
			'home'    => array( __( 'Looking for homes', 'rescue-pets' ), array( 'available', 'pending', 'soon' ) ),
			'adopted' => array( __( 'Adopted', 'rescue-pets' ), array( 'adopted' ) ),
			/* translators: %s: Pets */
			'all'     => array( sprintf( __( 'All %s', 'rescue-pets' ), strtolower( $rp_many ) ), array_keys( $rp_st ) ),
		);
		if ( ! isset( $filters[ $rp_show ] ) ) {
			$rp_show = 'home';
		}
		$pets = rpets_get_pets( $filters[ $rp_show ][1] );
		?>
		<div class="rpets-mgr-hello">
			<div>
				<h1 class="rpets-mgr-title"><?php /* translators: %s: first name */ echo esc_html( sprintf( __( 'Hi %s!', 'rescue-pets' ), $rp_first ) ); ?></h1>
				<p class="rpets-mgr-sub"><?php esc_html_e( 'Changes show on the website right away.', 'rescue-pets' ); ?></p>
			</div>
			<a class="rpets-btn" href="<?php echo esc_url( rpets_manager_url( array( 'new' => 1 ) ) ); ?>"><?php echo rpets_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php /* translators: %s: pet */ echo esc_html( sprintf( __( 'Add a %s', 'rescue-pets' ), strtolower( $rp_one ) ) ); ?></a>
		</div>
		<ul class="rpets-mgr-stats">
			<?php foreach ( $rp_st as $k => $label ) : ?>
				<li class="is-<?php echo esc_attr( $k ); ?>"><strong><?php echo (int) $counts[ $k ]; ?></strong> <?php echo esc_html( $label ); ?></li>
			<?php endforeach; ?>
		</ul>
		<nav class="rpets-mgr-tabs" aria-label="<?php esc_attr_e( 'Show', 'rescue-pets' ); ?>">
			<?php foreach ( $filters as $k => $fdef ) : ?>
				<a href="<?php echo esc_url( rpets_manager_url( 'home' === $k ? array() : array( 'show' => $k ) ) ); ?>" <?php echo $rp_show === $k ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $fdef[0] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php if ( ! $pets ) : ?>
			<div class="rpets-mgr-empty"><p><?php esc_html_e( 'Nothing here yet.', 'rescue-pets' ); ?></p></div>
		<?php else : ?>
			<div class="rpets-mgr-list">
				<?php foreach ( $pets as $pet ) : ?>
					<?php $pd = rpets_pet( $pet->ID ); ?>
					<article class="rpets-mgr-card is-<?php echo esc_attr( $pd['status'] ); ?>">
						<a class="rpets-mgr-card__photo" href="<?php echo esc_url( rpets_manager_url( array( 'edit' => $pet->ID ) ) ); ?>" tabindex="-1" aria-hidden="true">
							<?php echo has_post_thumbnail( $pet ) ? rpets_photo( get_post_thumbnail_id( $pet ), 'rpets-card', '', array( 'loading' => 'lazy' ) ) : rpets_no_photo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</a>
						<div class="rpets-mgr-card__body">
							<h2><?php echo esc_html( get_the_title( $pet ) ); ?></h2>
							<p class="rpets-mgr-card__facts"><?php echo esc_html( implode( ' · ', array_slice( rpets_short_facts( $pd ), 0, 3 ) ) ); ?><?php echo $pd['source'] ? ' · ' . esc_html( 'wagtopia' === $pd['source'] ? 'Wagtopia' : 'Petfinder' ) : ''; ?></p>
							<form class="rpets-mgr-status" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="rpets_manager_status">
								<input type="hidden" name="pet_id" value="<?php echo esc_attr( $pet->ID ); ?>">
								<input type="hidden" name="back" value="<?php echo esc_attr( 'home' === $rp_show ? '' : $rp_show ); ?>">
								<?php wp_nonce_field( 'rpets_manager_status' ); ?>
								<label class="rpets-sr" for="st-<?php echo esc_attr( $pet->ID ); ?>"><?php /* translators: %s: name */ echo esc_html( sprintf( __( 'Status for %s', 'rescue-pets' ), get_the_title( $pet ) ) ); ?></label>
								<select id="st-<?php echo esc_attr( $pet->ID ); ?>" name="status" class="rpets-mgr-input is-<?php echo esc_attr( $pd['status'] ); ?>">
									<?php foreach ( $rp_st as $k => $label ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $pd['status'], $k ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
								<button type="submit" class="rpets-btn is-small is-ghost rpets-mgr-status__go"><?php esc_html_e( 'Update', 'rescue-pets' ); ?></button>
							</form>
							<p class="rpets-mgr-card__actions">
								<a class="rpets-btn is-small" href="<?php echo esc_url( rpets_manager_url( array( 'edit' => $pet->ID ) ) ); ?>"><?php esc_html_e( 'Edit', 'rescue-pets' ); ?><span class="rpets-sr"> <?php echo esc_html( get_the_title( $pet ) ); ?></span></a>
								<a class="rpets-btn is-small is-ghost" href="<?php echo esc_url( rpets_flyer_url( $pet->ID ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Flyer', 'rescue-pets' ); ?><span class="rpets-sr"> <?php echo esc_html( get_the_title( $pet ) ); ?></span></a>
								<a class="rpets-mgr-view" href="<?php echo esc_url( get_permalink( $pet ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View page', 'rescue-pets' ); ?><span class="rpets-sr"> <?php echo esc_html( get_the_title( $pet ) ); ?></span></a>
							</p>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php foreach ( array( 'wagtopia' => array( 'Wagtopia', rpets_opt( 'wt_shelter' ) ), 'petfinder' => array( 'Petfinder', rpets_opt( 'pf_key' ) && rpets_opt( 'pf_org' ) ) ) as $rp_key => $rp_s ) : ?>
			<?php
			if ( ! $rp_s[1] ) {
				continue;
			}
			$rp_l = rpets_sync_last( $rp_key );
			?>
			<section class="rpets-mgr-sync">
				<div>
					<h2 class="rpets-mgr-h"><?php echo esc_html( $rp_s[0] ); ?></h2>
					<p><?php /* translators: 1: time ago, 2: message */ echo esc_html( $rp_l ? sprintf( __( 'Last checked %1$s ago. %2$s', 'rescue-pets' ), human_time_diff( $rp_l['time'] ), $rp_l['message'] ) : __( 'The website checks once a day for new listings.', 'rescue-pets' ) ); ?></p>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="rpets-mgr-syncform">
					<input type="hidden" name="action" value="rpets_sync_now">
					<input type="hidden" name="source" value="<?php echo esc_attr( $rp_key ); ?>">
					<input type="hidden" name="back" value="manager">
					<?php wp_nonce_field( 'rpets_sync_now' ); ?>
					<button class="rpets-btn is-small is-ghost" type="submit"><?php echo rpets_icon( 'rotate' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php /* translators: %s: Wagtopia */ echo esc_html( sprintf( __( 'Check %s now', 'rescue-pets' ), $rp_s[0] ) ); ?></button>
				</form>
			</section>
		<?php endforeach; ?>
	<?php endif; ?>
</main>
<?php wp_footer(); ?>
</body>
</html>
