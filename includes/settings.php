<?php
/** Settings: booking email + Google Calendar config, editable in wp-admin > Settings > Tenerife Rentals. */

if (!defined('ABSPATH')) exit;

const TR_OPT = 'tenerife_rentals_settings';

function tr_settings() {
	$s = get_option(TR_OPT, array());
	$defaults = array(
		'booking_email' => get_option('admin_email'),
		'from_name'     => 'Tenerife Rentals',
		'from_email'    => 'wordpress@' . (wp_parse_url(home_url(), PHP_URL_HOST) ?: 'tortegat.com'),
		'gcal_api_key'  => '',
		'calendars'     => array(),
		'currency'      => '€',
	);
	return wp_parse_args(is_array($s) ? $s : array(), $defaults);
}

function tr_opt($key, $default = '') {
	$s = tr_settings();
	return (isset($s[$key]) && $s[$key] !== '') ? $s[$key] : $default;
}

add_action('admin_menu', function () {
	add_options_page('Tenerife Rentals', 'Tenerife Rentals', 'manage_options', 'tenerife-rentals', 'tr_render_settings_page');
});

function tr_render_settings_page() {
	if (!current_user_can('manage_options')) return;

	if (isset($_POST['tr_nonce']) && wp_verify_nonce($_POST['tr_nonce'], 'tr_save_settings')) {
		$s = tr_settings();
		$s['booking_email'] = sanitize_email(wp_unslash($_POST['booking_email'] ?? ''));
		$s['from_name']     = sanitize_text_field(wp_unslash($_POST['from_name'] ?? ''));
		$s['from_email']    = sanitize_email(wp_unslash($_POST['from_email'] ?? ''));
		$s['gcal_api_key']  = sanitize_text_field(wp_unslash($_POST['gcal_api_key'] ?? ''));
		$s['currency']      = sanitize_text_field(wp_unslash($_POST['currency'] ?? '€'));

		$cals = array();
		$slugs = isset($_POST['cal_slugs']) ? (array) wp_unslash($_POST['cal_slugs']) : array();
		$ids   = isset($_POST['cal_ids'])   ? (array) wp_unslash($_POST['cal_ids'])   : array();
		foreach ($slugs as $i => $slug) {
			$slug = sanitize_title($slug);
			if ($slug !== '' && isset($ids[$i]) && $ids[$i] !== '') {
				$cals[$slug] = sanitize_text_field($ids[$i]);
			}
		}
		$s['calendars'] = $cals;

		update_option(TR_OPT, $s);
		echo '<div class="notice notice-success"><p>Settings saved.</p></div>';
	}

	$s          = tr_settings();
	$apartments = get_posts(array('post_type' => 'apartment', 'numberposts' => -1, 'post_status' => 'any', 'orderby' => 'title', 'order' => 'ASC'));
	?>
	<div class="wrap">
		<h1>Tenerife Rentals</h1>
		<form method="post">
			<?php wp_nonce_field('tr_save_settings', 'tr_nonce'); ?>
			<table class="form-table">
				<tr><th><label for="booking_email">Booking requests email</label></th><td>
					<input type="email" id="booking_email" name="booking_email" value="<?php echo esc_attr($s['booking_email']); ?>" class="regular-text" required>
					<p class="description">Every booking request submitted on the website is emailed to this address. Requests are also stored in wp-admin under <strong>Tenerife &rarr; Bookings</strong>.</p>
				</td></tr>
				<tr><th><label for="from_name">From name</label></th><td>
					<input type="text" id="from_name" name="from_name" value="<?php echo esc_attr($s['from_name']); ?>" class="regular-text">
				</td></tr>
				<tr><th><label for="from_email">From email</label></th><td>
					<input type="email" id="from_email" name="from_email" value="<?php echo esc_attr($s['from_email']); ?>" class="regular-text">
					<p class="description">Sender shown on the booking-request emails.</p>
				</td></tr>
				<tr><th><label for="gcal_api_key">Google Calendar API key</label></th><td>
					<input type="text" id="gcal_api_key" name="gcal_api_key" value="<?php echo esc_attr($s['gcal_api_key']); ?>" class="regular-text">
					<p class="description">Create it in Google Cloud Console with the Calendar API enabled. Each calendar must be shared publicly (Calendar details &rarr; "Make available to public").</p>
				</td></tr>
				<tr><th><label for="currency">Currency symbol</label></th><td>
					<input type="text" id="currency" name="currency" value="<?php echo esc_attr($s['currency']); ?>" class="small-text">
				</td></tr>
			</table>

			<h2>Apartment Google Calendars</h2>
			<p class="description">Paste each apartment's Google Calendar ID (e.g. <code>appartment1@group.calendar.google.com</code>). Leave blank if the apartment has no availability calendar.</p>
			<table class="widefat striped" style="max-width:720px">
				<thead><tr><th>Apartment</th><th>Google Calendar ID</th></tr></thead>
				<tbody>
				<?php foreach ($apartments as $a) : $slug = $a->post_name; ?>
					<tr>
						<td><?php echo esc_html($a->post_title); ?><input type="hidden" name="cal_slugs[]" value="<?php echo esc_attr($slug); ?>"></td>
						<td><input type="text" name="cal_ids[]" value="<?php echo esc_attr(isset($s['calendars'][$slug]) ? $s['calendars'][$slug] : ''); ?>" class="regular-text" placeholder="appartment1@group.calendar.google.com"></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php submit_button('Save Settings'); ?>
		</form>
	</div>
	<?php
}
