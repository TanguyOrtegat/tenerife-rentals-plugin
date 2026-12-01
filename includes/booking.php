<?php
/** Booking requests: validate against the apartment's calendar, email the owner, store the request. */

if (!defined('ABSPATH')) exit;

/** Server-side validation: range sanity + overlap against the busy map. */
function tr_booking_validate($calendar_id, $checkin, $checkout) {
	if ($checkin === '' || $checkout === '') return array('ok' => false, 'error' => 'Please choose both check-in and check-out dates.');
	$d1 = strtotime($checkin);
	$d2 = strtotime($checkout);
	if (!$d1 || !$d2) return array('ok' => false, 'error' => 'Invalid dates.');
	if ($d2 <= $d1) return array('ok' => false, 'error' => 'Check-out must be after check-in.');
	if ($d2 - $d1 > 90 * DAY_IN_SECONDS) return array('ok' => false, 'error' => 'Maximum stay is 90 nights.');
	// back-to-back: checkout day may equal a booked arrival day
	$busy = tr_calendar_busy_days($calendar_id);
	foreach ($busy as $range) {
		$overlap = ($checkin < $range['end']) && ($checkout > $range['start']);
		$back_to_back = ($checkout === $range['start']);
		if ($overlap && !$back_to_back) {
			return array('ok' => false, 'error' => 'Those dates are already booked. Please choose different dates.');
		}
	}
	return array('ok' => true);
}

/** Store the request and email the configured address. Returns {ok, error, id}. */
function tr_booking_submit($data) {
	$apartment_slug = sanitize_title($data['apartment'] ?? '');
	$apartment = get_page_by_path($apartment_slug, OBJECT, 'apartment');
	if (!$apartment || $apartment->post_status !== 'publish') {
		return array('ok' => false, 'error' => 'Unknown apartment.');
	}

	$calendar_id = tr_calendar_id_for($apartment->ID);
	$v = tr_booking_validate($calendar_id, $data['checkin'] ?? '', $data['checkout'] ?? '');
	if (!$v['ok']) return $v;

	$record = array(
		'time'      => current_time('mysql'),
		'apartment' => $apartment->post_title,
		'slug'      => $apartment_slug,
		'checkin'   => sanitize_text_field($data['checkin']),
		'checkout'  => sanitize_text_field($data['checkout']),
		'guests'    => sanitize_text_field($data['guests'] ?? ''),
		'name'      => sanitize_text_field($data['name'] ?? ''),
		'email'     => sanitize_email($data['email'] ?? ''),
		'phone'     => sanitize_text_field($data['phone'] ?? ''),
		'message'   => sanitize_textarea_field($data['message'] ?? ''),
	);

	$log = get_option('tr_booking_log', array());
	if (!is_array($log)) $log = array();
	array_unshift($log, $record);
	$log = array_slice($log, 0, 500);
	update_option('tr_booking_log', $log, false);

	$to = tr_opt('booking_email');
	$subject = 'Booking request: ' . $record['apartment'] . ' - ' . $record['checkin'] . ' to ' . $record['checkout'];
	$body = 'New booking request from the website.' . "\r\n\r\n"
		. 'Apartment: ' . $record['apartment'] . "\r\n"
		. 'Dates: ' . $record['checkin'] . ' to ' . $record['checkout'] . "\r\n"
		. 'Guests: ' . $record['guests'] . "\r\n"
		. 'Name: ' . $record['name'] . "\r\n"
		. 'Email: ' . $record['email'] . "\r\n"
		. 'Phone: ' . $record['phone'] . "\r\n"
		. "\r\n" . 'Message:' . "\r\n" . $record['message'] . "\r\n\r\n"
		. 'Apartment page: ' . get_permalink($apartment) . "\r\n";
	$headers = array(
		'Content-Type: text/plain; charset=UTF-8',
		'From: ' . tr_opt('from_name') . ' <' . tr_opt('from_email') . '>',
	);
	if ($record['email']) $headers[] = 'Reply-To: ' . $record['email'];

	$sent = wp_mail($to, $subject, $body, $headers);
	return array('ok' => true, 'emailed' => $sent, 'id' => count($log));
}

/** AJAX endpoint the booking form posts to. */
add_action('wp_ajax_nopriv_tr_booking', 'tr_ajax_booking');
add_action('wp_ajax_tr_booking', 'tr_ajax_booking');
function tr_ajax_booking() {
	// Honeypot: bots fill it, humans never see it.
	if (!empty($_POST['tr_hp'])) {
		wp_send_json_error(array('message' => 'Spam detected.'), 400);
	}
	// Simple rate limit: max 5 requests per IP per hour.
	$ip = isset($_SERVER['REMOTE_ADDR']) ? preg_replace('/[^0-9a-fA-F:]/', '', $_SERVER['REMOTE_ADDR']) : '';
	$bucket = 'tr_rl_' . md5($ip);
	$hits = (int) get_transient($bucket);
	if ($hits >= 5) {
		wp_send_json_error(array('message' => 'Too many requests. Please try again later.'), 429);
	}
	set_transient($bucket, $hits + 1, HOUR_IN_SECONDS);

	$nonce = isset($_POST['tr_nonce']) ? sanitize_text_field(wp_unslash($_POST['tr_nonce'])) : '';
	if (!wp_verify_nonce($nonce, 'tr_booking')) {
		wp_send_json_error(array('message' => 'Session expired. Please reload the page and try again.'), 403);
	}

	$data = array(
		'apartment' => isset($_POST['tr_apartment']) ? wp_unslash($_POST['tr_apartment']) : '',
		'checkin'   => isset($_POST['tr_checkin']) ? wp_unslash($_POST['tr_checkin']) : '',
		'checkout'  => isset($_POST['tr_checkout']) ? wp_unslash($_POST['tr_checkout']) : '',
		'guests'    => isset($_POST['tr_guests']) ? wp_unslash($_POST['tr_guests']) : '',
		'name'      => isset($_POST['tr_name']) ? wp_unslash($_POST['tr_name']) : '',
		'email'     => isset($_POST['tr_email']) ? wp_unslash($_POST['tr_email']) : '',
		'phone'     => isset($_POST['tr_phone']) ? wp_unslash($_POST['tr_phone']) : '',
		'message'   => isset($_POST['tr_message']) ? wp_unslash($_POST['tr_message']) : '',
	);

	if ($data['name'] === '' || !is_email($data['email'])) {
		wp_send_json_error(array('message' => 'Please provide your name and a valid email address.'), 400);
	}

	$result = tr_booking_submit($data);
	if (!$result['ok']) {
		wp_send_json_error(array('message' => $result['error']), 400);
	}
	wp_send_json_success(array('message' => 'Request sent! We will get back to you shortly at ' . $data['email'] . '.'));
}
