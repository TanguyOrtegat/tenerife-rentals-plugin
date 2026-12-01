<?php
/**
 * Plugin Name: Tenerife Rentals Core
 * Description: Apartments CPT with admin fields, Google Calendar availability sync, booking requests emailed to a configurable address and stored in wp-admin. Theme-agnostic.
 * Version:     1.0.0
 * Requires PHP: 7.4
 * Author:      Tanguy Ortegat
 * Text Domain: tenerife-rentals
 */

if (!defined('ABSPATH')) exit;

define('TR_VER', '1.0.0');
define('TR_DIR', plugin_dir_path(__FILE__));
define('TR_URL', plugin_dir_url(__FILE__));

require_once TR_DIR . 'includes/settings.php';
require_once TR_DIR . 'includes/cpt.php';
require_once TR_DIR . 'includes/meta.php';
require_once TR_DIR . 'includes/calendar.php';
require_once TR_DIR . 'includes/booking.php';
require_once TR_DIR . 'includes/ajax.php';
require_once TR_DIR . 'includes/frontend.php';

register_activation_hook(__FILE__, function () {
	tr_register_post_type();
	flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function () {
	flush_rewrite_rules();
});
