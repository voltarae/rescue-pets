<?php
/**
 * Plugin Name:       Rescue Pets
 * Plugin URI:        https://github.com/voltarae/rescue-pets
 * Description:       Adoptable pet listings for any animal rescue. Syncs your pets from Wagtopia (and Petfinder if you like), shows every detail and each pet's whole photo in your theme, and gives staff a simple Pet Manager, printable flyers and Happy Tails.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Volta Rae
 * Author URI:        https://voltarae.com/
 * License:           AGPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/agpl-3.0.html
 * Text Domain:       rescue-pets
 *
 * Rescue Pets, a WordPress plugin. Copyright (C) 2026 Volta Rae.
 * This program is free software: you can redistribute it and/or modify it under the terms of the
 * GNU Affero General Public License as published by the Free Software Foundation, either version 3
 * of the License, or (at your option) any later version. See LICENSE and NOTICE.md.
 *
 * @package rescue-pets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RPETS_VERSION', '1.0.0' );
define( 'RPETS_FILE', __FILE__ );
define( 'RPETS_DIR', plugin_dir_path( __FILE__ ) );
define( 'RPETS_URL', plugin_dir_url( __FILE__ ) );
define( 'RPETS_TYPE', 'rescue_pet' );

require RPETS_DIR . 'includes/helpers.php';
require RPETS_DIR . 'includes/settings.php';
require RPETS_DIR . 'includes/post-type.php';
require RPETS_DIR . 'includes/sync.php';
require RPETS_DIR . 'includes/source-wagtopia.php';
require RPETS_DIR . 'includes/source-petfinder.php';
require RPETS_DIR . 'includes/display.php';
require RPETS_DIR . 'includes/shortcodes.php';
require RPETS_DIR . 'includes/flyer.php';
require RPETS_DIR . 'includes/manager.php';
require RPETS_DIR . 'includes/migrate.php';

/**
 * On activation: register types and links, create the staff role, start the daily sync if it was on.
 */
function rpets_activate() {
	rpets_register_post_type();
	rpets_manager_rewrite();
	rpets_add_role();
	flush_rewrite_rules();
	rpets_schedule( rpets_any_source_enabled() );
}
register_activation_hook( __FILE__, 'rpets_activate' );

/**
 * On deactivation: stop the daily sync. Pets and settings stay.
 */
function rpets_deactivate() {
	wp_clear_scheduled_hook( 'rpets_daily_sync' );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'rpets_deactivate' );
