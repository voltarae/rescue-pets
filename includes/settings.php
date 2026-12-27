<?php
/**
 * Settings page: Pets → Rescue settings.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings fields by section: key => [label, type, help].
 *
 * @return array
 */
function rpets_settings_fields() {
	return array(
		'rescue'    => array(
			'title'  => __( 'Your rescue', 'rescue-pets' ),
			'fields' => array(
				'rescue_name'  => array( __( 'Rescue name', 'rescue-pets' ), 'text', __( 'Shown on flyers and in the Pet Manager. Leave blank to use the site title.', 'rescue-pets' ) ),
				'singular'     => array( __( 'What you call one animal', 'rescue-pets' ), 'text', __( 'For example Pet, Dog or Cat.', 'rescue-pets' ) ),
				'plural'       => array( __( 'What you call them together', 'rescue-pets' ), 'text', __( 'For example Pets, Dogs or Cats.', 'rescue-pets' ) ),
				'archive_slug' => array( __( 'Web address for the list', 'rescue-pets' ), 'slug', __( 'The list lives at yoursite.com/this-word/ and each animal at yoursite.com/this-word/name/.', 'rescue-pets' ) ),
				'manager_slug' => array( __( 'Web address for the Pet Manager', 'rescue-pets' ), 'slug', __( 'Staff log in at yoursite.com/this-word/.', 'rescue-pets' ) ),
				'phone'        => array( __( 'Phone', 'rescue-pets' ), 'text', '' ),
				'email'        => array( __( 'Email', 'rescue-pets' ), 'email', '' ),
				'location'     => array( __( 'City', 'rescue-pets' ), 'text', __( 'Shown on flyers and with your contact details.', 'rescue-pets' ) ),
				'service_area' => array( __( 'Service area line', 'rescue-pets' ), 'text', __( 'Optional. For example "Serving Southern California".', 'rescue-pets' ) ),
			),
		),
		'links'     => array(
			'title'  => __( 'Applications and links', 'rescue-pets' ),
			'fields' => array(
				'application_url' => array( __( 'Adoption application link', 'rescue-pets' ), 'url', __( 'Every "Apply to adopt" button goes here.', 'rescue-pets' ) ),
				'foster_url'      => array( __( 'Foster application link', 'rescue-pets' ), 'url', '' ),
				'wagtopia_url'    => array( __( 'Your Wagtopia page', 'rescue-pets' ), 'url', '' ),
				'petfinder_url'   => array( __( 'Your Petfinder page', 'rescue-pets' ), 'url', '' ),
				'adoptapet_url'   => array( __( 'Your Adopt-a-Pet page', 'rescue-pets' ), 'url', '' ),
				'instagram'       => array( __( 'Instagram link', 'rescue-pets' ), 'url', '' ),
				'facebook'        => array( __( 'Facebook link', 'rescue-pets' ), 'url', '' ),
			),
		),
		'donations' => array(
			'title'  => __( 'Donations', 'rescue-pets' ),
			'fields' => array(
				'donate_url' => array( __( 'Donation page link', 'rescue-pets' ), 'url', __( 'Optional. Any donation page, like Givebutter or Petstablished.', 'rescue-pets' ) ),
				'venmo'      => array( __( 'Venmo username', 'rescue-pets' ), 'text', __( 'Without the @', 'rescue-pets' ) ),
				'paypal'     => array( __( 'PayPal email', 'rescue-pets' ), 'text', '' ),
				'cashapp'    => array( __( 'Cash App tag', 'rescue-pets' ), 'text', __( 'Without the $', 'rescue-pets' ) ),
			),
		),
		'wagtopia'  => array(
			'title'  => __( 'Sync from Wagtopia', 'rescue-pets' ),
			'intro'  => __( 'Wagtopia listings come from Petstablished, which shares each rescue\'s adoptable pets publicly. No account, key or password is needed.', 'rescue-pets' ),
			'fields' => array(
				'wt_enabled' => array( __( 'Check Wagtopia once a day', 'rescue-pets' ), 'checkbox', __( 'New pets are added with every detail and photo. Pets that leave Wagtopia move to Happy Tails.', 'rescue-pets' ) ),
				'wt_shelter' => array( __( 'Wagtopia shelter ID', 'rescue-pets' ), 'text', __( 'The number Wagtopia uses for your rescue. You can paste a link that contains it.', 'rescue-pets' ) ),
				'wt_species' => array( __( 'Only these animals', 'rescue-pets' ), 'text', __( 'Optional. For example "Dog" or "Dog, Cat". Leave blank for all.', 'rescue-pets' ) ),
				'wt_photos'  => array( __( 'Photos to copy per pet', 'rescue-pets' ), 'number', __( 'Photos are copied into your Media Library so they keep working.', 'rescue-pets' ) ),
			),
		),
		'petfinder' => array(
			'title'  => __( 'Sync from Petfinder (optional)', 'rescue-pets' ),
			'fields' => array(
				'pf_enabled' => array( __( 'Check Petfinder once a day', 'rescue-pets' ), 'checkbox', '' ),
				'pf_org'     => array( __( 'Petfinder organization ID', 'rescue-pets' ), 'text', __( 'For example CA1234.', 'rescue-pets' ) ),
				'pf_key'     => array( __( 'API key', 'rescue-pets' ), 'text', __( 'From petfinder.com/developers, signed in with the rescue\'s Petfinder account.', 'rescue-pets' ) ),
				'pf_secret'  => array( __( 'API secret', 'rescue-pets' ), 'password', '' ),
				'pf_species' => array( __( 'Only these animals', 'rescue-pets' ), 'text', __( 'Optional. For example "Dog". Leave blank for all.', 'rescue-pets' ) ),
			),
		),
		'display'   => array(
			'title'  => __( 'Display', 'rescue-pets' ),
			'fields' => array(
				'accent'     => array( __( 'Accent color', 'rescue-pets' ), 'color', __( 'Optional. Leave blank to use your theme\'s main color.', 'rescue-pets' ) ),
				'per_page'   => array( __( 'Animals per list page', 'rescue-pets' ), 'number', '' ),
				'show_extra' => array( __( 'Show every extra detail Wagtopia or Petfinder sends', 'rescue-pets' ), 'checkbox', __( 'Adds a "More about" list on each animal\'s page. Contact details, addresses and chip numbers are never shown.', 'rescue-pets' ) ),
				'hide_keys'  => array( __( 'Details to hide', 'rescue-pets' ), 'textarea', __( 'Optional. One detail name per line, as shown in the "Wagtopia data" box on each animal.', 'rescue-pets' ) ),
				'delete_data' => array( __( 'Remove settings when the plugin is deleted', 'rescue-pets' ), 'checkbox', __( 'Your animals and photos always stay.', 'rescue-pets' ) ),
			),
		),
	);
}

/**
 * Menu.
 */
function rpets_settings_menu() {
	add_submenu_page( 'edit.php?post_type=' . RPETS_TYPE, __( 'Rescue settings', 'rescue-pets' ), __( 'Rescue settings', 'rescue-pets' ), 'manage_options', 'rpets-settings', 'rpets_settings_page' );
}
add_action( 'admin_menu', 'rpets_settings_menu' );

/**
 * Register the option.
 */
function rpets_settings_register() {
	register_setting(
		'rpets_settings',
		'rpets_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'rpets_settings_sanitize',
		)
	);
}
add_action( 'admin_init', 'rpets_settings_register' );

/**
 * Pull a Wagtopia shelter number out of whatever was pasted.
 *
 * @param string $val Input.
 * @return string
 */
function rpets_clean_shelter_id( $val ) {
	$val = trim( (string) $val );
	if ( preg_match( '/(?:shelter|org|organization)[^0-9]{0,20}(\d{3,})/i', $val, $m ) ) {
		return $m[1];
	}
	if ( preg_match_all( '/\d{3,}/', $val, $m ) ) {
		usort(
			$m[0],
			function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
		return $m[0][0];
	}
	return '';
}

/**
 * Sanitize.
 *
 * @param array $input Raw.
 * @return array
 */
function rpets_settings_sanitize( $input ) {
	$input = (array) $input;
	$old   = wp_parse_args( (array) get_option( 'rpets_settings', array() ), rpets_defaults() );
	$out   = $old;
	foreach ( rpets_settings_fields() as $section ) {
		foreach ( $section['fields'] as $key => $def ) {
			$val = isset( $input[ $key ] ) ? $input[ $key ] : '';
			switch ( $def[1] ) {
				case 'url':
					$out[ $key ] = esc_url_raw( trim( $val ) );
					break;
				case 'checkbox':
					$out[ $key ] = $val ? '1' : '0';
					break;
				case 'email':
					$out[ $key ] = sanitize_email( $val );
					break;
				case 'slug':
					$out[ $key ] = sanitize_title( $val );
					break;
				case 'number':
					$out[ $key ] = (string) max( 1, min( 100, absint( $val ) ) );
					break;
				case 'color':
					$out[ $key ] = (string) sanitize_hex_color( $val );
					break;
				case 'textarea':
					$out[ $key ] = sanitize_textarea_field( $val );
					break;
				case 'password':
					$val         = sanitize_text_field( $val );
					$out[ $key ] = '' === $val ? $old[ $key ] : $val; // Blank keeps the saved secret.
					break;
				default:
					$out[ $key ] = sanitize_text_field( $val );
			}
		}
	}
	$out['venmo']      = ltrim( $out['venmo'], '@' );
	$out['cashapp']    = ltrim( $out['cashapp'], '$' );
	$out['wt_shelter'] = rpets_clean_shelter_id( $out['wt_shelter'] );
	foreach ( array( 'singular' => 'Pet', 'plural' => 'Pets', 'archive_slug' => 'pets', 'manager_slug' => 'pet-manager' ) as $key => $fallback ) {
		if ( '' === $out[ $key ] ) {
			$out[ $key ] = $fallback;
		}
	}
	if ( $out['archive_slug'] !== $old['archive_slug'] || $out['manager_slug'] !== $old['manager_slug'] ) {
		update_option( 'rpets_flush_rewrite', 1 );
	}
	delete_transient( 'rpets_pf_token' );
	rpets_schedule( '1' === $out['wt_enabled'] || '1' === $out['pf_enabled'] );
	return $out;
}

/**
 * Render one settings field.
 *
 * @param string $key Key.
 * @param array  $def Definition.
 */
function rpets_settings_field( $key, $def ) {
	$id   = 'rpets_' . $key;
	$name = 'rpets_settings[' . $key . ']';
	$val  = rpets_opt( $key );
	$desc = $def[2] ? '<p class="description" id="' . esc_attr( $id ) . '-desc">' . esc_html( $def[2] ) . '</p>' : '';
	$aria = $def[2] ? ' aria-describedby="' . esc_attr( $id ) . '-desc"' : '';
	switch ( $def[1] ) {
		case 'checkbox':
			printf( '<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s%5$s> %4$s</label>', esc_attr( $id ), esc_attr( $name ), checked( $val, '1', false ), esc_html( $def[0] ), $aria ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo $desc; // phpcs:ignore WordPress.Security.EscapeOutput
			return;
		case 'textarea':
			printf( '<textarea class="large-text code" rows="4" id="%1$s" name="%2$s"%4$s>%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $val ), $aria ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;
		case 'password':
			printf( '<input class="regular-text" type="password" autocomplete="new-password" id="%1$s" name="%2$s" value="" %3$s%4$s>', esc_attr( $id ), esc_attr( $name ), $val ? 'placeholder="' . esc_attr__( 'Saved. Leave blank to keep it.', 'rescue-pets' ) . '"' : '', $aria ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;
		case 'number':
			printf( '<input class="small-text" type="number" min="1" max="100" id="%1$s" name="%2$s" value="%3$s"%4$s>', esc_attr( $id ), esc_attr( $name ), esc_attr( $val ), $aria ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;
		case 'color':
			printf( '<input type="text" class="rpets-color" placeholder="#1f6f66" pattern="#[0-9a-fA-F]{6}" id="%1$s" name="%2$s" value="%3$s"%4$s>', esc_attr( $id ), esc_attr( $name ), esc_attr( $val ), $aria ); // phpcs:ignore WordPress.Security.EscapeOutput
			break;
		default:
			$type = 'email' === $def[1] ? 'email' : ( 'url' === $def[1] ? 'url' : 'text' );
			printf( '<input class="regular-text" type="%1$s" id="%2$s" name="%3$s" value="%4$s"%5$s>', esc_attr( $type ), esc_attr( $id ), esc_attr( $name ), esc_attr( $val ), $aria ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo $desc; // phpcs:ignore WordPress.Security.EscapeOutput
}

/**
 * Settings page.
 */
function rpets_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap rpets-settings">
		<h1><?php esc_html_e( 'Rescue settings', 'rescue-pets' ); ?></h1>
		<?php do_action( 'rpets_settings_notices' ); ?>
		<?php do_action( 'rpets_settings_top' ); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'rpets_settings' ); ?>
			<?php foreach ( rpets_settings_fields() as $slug => $section ) : ?>
				<h2 id="rpets-<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $section['title'] ); ?></h2>
				<?php if ( ! empty( $section['intro'] ) ) : ?><p><?php echo esc_html( $section['intro'] ); ?></p><?php endif; ?>
				<table class="form-table" role="presentation">
					<?php foreach ( $section['fields'] as $key => $def ) : ?>
						<tr>
							<th scope="row">
								<?php if ( 'checkbox' !== $def[1] ) : ?>
									<label for="rpets_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $def[0] ); ?></label>
								<?php else : ?>
									<?php echo esc_html( $def[0] ); ?>
								<?php endif; ?>
							</th>
							<td><?php rpets_settings_field( $key, $def ); ?></td>
						</tr>
					<?php endforeach; ?>
				</table>
			<?php endforeach; ?>
			<?php submit_button( __( 'Save settings', 'rescue-pets' ) ); ?>
		</form>
		<?php do_action( 'rpets_settings_bottom' ); ?>
	</div>
	<?php
}
