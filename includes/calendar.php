<?php
/** Google Calendar availability data (fetch + cache). AJAX endpoints live in ajax.php. */

if (!defined('ABSPATH')) exit;

const TR_CAL_TTL = 12 * HOUR_IN_SECONDS;
const TR_CAL_TTL_ERROR = 5 * MINUTE_IN_SECONDS;

/** Fetch busy ranges for one Google calendar. Returns array of {start,end} date strings, [] when no key/calendar. */
function tr_calendar_busy_days($calendar_id) {
	$calendar_id = trim((string) $calendar_id);
	if ($calendar_id === '' || tr_opt('gcal_api_key') === '') return array();

	$cache_key = 'tr_cal_' . md5($calendar_id);
	$cache = get_transient($cache_key);
	if (is_array($cache)) return $cache;

	$now = gmdate('Y-m-d\T00:00:00\Z');
	$until = gmdate('Y-m-d\T00:00:00\Z', strtotime('+15 months'));
	$url = 'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode($calendar_id) . '/events?' . http_build_query(array(
		'key'          => tr_opt('gcal_api_key'),
		'timeMin'      => $now,
		'timeMax'      => $until,
		'singleEvents' => 'true',
		'orderBy'      => 'startTime',
		'maxResults'   => 2500,
	));

	$res = wp_remote_get($url, array('timeout' => 8));
	$code = wp_remote_retrieve_response_code($res);
	if ($code !== 200) {
		set_transient($cache_key, array(), TR_CAL_TTL_ERROR);
		return array();
	}

	$data = json_decode(wp_remote_retrieve_body($res), true);
	$busy = array();
	if (isset($data['items']) && is_array($data['items'])) {
		foreach ($data['items'] as $ev) {
			$start = isset($ev['start']['date']) ? $ev['start']['date'] : (isset($ev['start']['dateTime']) ? substr($ev['start']['dateTime'], 0, 10) : '');
			$end   = isset($ev['end']['date'])   ? $ev['end']['date']   : (isset($ev['end']['dateTime'])   ? substr($ev['end']['dateTime'], 0, 10)   : '');
			if ($start === '') continue;
			$busy[] = array('start' => $start, 'end' => ($end !== '') ? $end : $start);
		}
	}

	set_transient($cache_key, $busy, TR_CAL_TTL);
	return $busy;
}

/** Expand busy ranges into a per-date map over a window. Stay end day = checkout = available. */
function tr_calendar_day_map($calendar_id, $from, $to) {
	$map = array();
	foreach (tr_calendar_busy_days($calendar_id) as $range) {
		$cur = $range['start'];
		$end = $range['end'];
		while ($cur < $end && $cur < $to) {
			if ($cur >= $from) {
				$map[$cur] = true;
			}
			$cur = date('Y-m-d', strtotime($cur . ' +1 day'));
		}
	}
	return $map;
}
