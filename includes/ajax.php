<?php
/** Availability AJAX endpoint for the calendar UI. */

if (!defined('ABSPATH')) exit;

add_action('wp_ajax_nopriv_tr_availability', 'tr_ajax_availability');
add_action('wp_ajax_tr_availability', 'tr_ajax_availability');

function tr_ajax_availability() {
	$cal  = isset($_REQUEST['calendar']) ? sanitize_text_field(wp_unslash($_REQUEST['calendar'])) : '';
	$from = isset($_REQUEST['from']) ? sanitize_text_field(wp_unslash($_REQUEST['from'])) : current_time('Y-m-01');

	// from must be a valid date; window = that month + the next one (calendar pages by month).
	$ts = strtotime($from);
	if ($cal === '' || !$ts) {
		wp_send_json_error(array('message' => 'Missing calendar or date.'), 400);
	}

	$from = gmdate('Y-m-d', strtotime(gmdate('Y-m-01', $ts)));
	$to   = gmdate('Y-m-d', strtotime($from . ' +2 months'));

	wp_send_json_success(array(
		'from' => $from,
		'to'   => $to,
		'days' => tr_calendar_day_map($cal, $from, $to),
	));
}
