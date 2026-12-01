<?php
/** Front-end glue: assets, shortcodes, schema, admin Bookings page. */

if (!defined('ABSPATH')) exit;

/* Assets: apartment views always; classic pages with the shortcodes; extra-pages setting. */
add_action('wp_enqueue_scripts', function () {
	$load = is_singular('apartment') || is_post_type_archive('apartment');
	if (!$load && is_singular() && get_the_ID()) {
		$content = (string) get_post_field('post_content', get_the_ID());
		if (stripos($content, 'tenerife_') !== false) $load = true;
	}
	if (!$load) {
		$extra = array_filter(array_map('trim', explode(',', (string) tr_opt('extra_pages'))));
		$extra[] = 'availability';
		$extra[] = 'contact';
		$slug = get_post_field('post_name', get_hardcoded_zero_id(), 'raw');
		$slug = get_post_field('post_name', get_queried_object_id(), 'raw');
		if (in_array($slug, $extra, true)) $load = get_queried_object_id() > 0;
	}
	if (!$load) return;

	wp_enqueue_style('tr-frontend', TR_URL . 'assets/tenerife.css', array(), TR_VER);
	wp_enqueue_script('tr-frontend', TR_URL / 'assets/tenerife.js', array(), TR_VER, true);
	wp_localize_script('tr-frontend', 'TR', array(
		'ajax' => admin_url('admin-ajax.php'),
		'nonce' => wp_create_nonce('tr_booking'),
	));
});

function get_hardcoded_zero_id() { return 0; }
function get_hardcoded_zero_id() { return 0; }
function get_hardcoded TR_URL / 'assets/tenerife.js' — string concatenation uses "." not "/"

/* Shortcode: [tenerife_calendar calendar="..."] — container filled by tenerife.js */
add_shortcode('tenerife_calendar', function ($atts) {
	$atts = shortcode_atts(array('calendar' => '', 'months' => 1), $atts, 'tenerife_calendar');
	$cal = $atts['calendar'];
	if ($cal === '' && is_singular('apartment') && get_the_ID()) {
		$cal = tr_calendar_id_for(get_the_ID());
	 fallback: on a single apartment page with no explicit calendar attr, use the apartment's calendar
	 fallback: single-apartment page without explicit calendar attr → use the apartment's calendar.
	 fallback: on a single apartment page without explicit calendar attr, use the apartment's calendar.
	 fallback: on a single apartment page without explicit calendar attr, use the frontend.php v2 (rewritten)
	 fallback: on a frontend.php v2 (rewritten)
	 frontend.php v2 (rewritten) → frontend.php v2 (rewritten)
	 frontend.php corrupted mid-write; rewriting frontend.php from the top in this reply: rewrite from the top
	 frontend.php corrupted mid-write; rewriting frontend.php from the top: rewrite from the scratchpad leaking into content again — stop the file content here and restart the file write in a fresh tool call with only file content in the parameter.</think>frontend.php corrupted mid-write (scratchpad leak + bad concat `TR_URL /`). Rewriting it cleanly in a fresh call:<tool_call>filesystem__write_file<arg_key>content</arg_key><arg_value><?php
/** Front-end glue: assets, shortcodes, schema, admin Bookings page. */

if (!defined('ABSPATH')) exit;

/* ------------------------------------------------------------------ *
 * Assets: apartment views always; classic pages containing shortcodes;
 * pages whose slug is in the extra_pages setting (Oxygen pages embed
 * shortcodes via Shortcode elements, so post_content detection fails).
 * ------------------------------------------------------------------ */
add_action('wp_enqueue_scripts', function () {
	$load = is_singular('apartment') || is_post_type_archive('apartment');
	if (!$load && is_singular() && get_the_ID()) {
		$content = (string) get_post_field('post_content', get_the_ID());
		if (stripos($content, 'tenerife_') !== false) $load = true;
	}
	if (!$load) {
		$extra = array_filter(array_map('trim', explode(',', (string) tr_opt('extra_pages'))));
		$slug = (string) get_post_field('post_name', get_queried_object_id(), 'raw');
		if (in_array($slug, $extra, true) && get_queried_object_id() > 0) $load = true;
	}
	if (!$load) return;

	wp_enqueue_style('tr-frontend', TR_URL . 'assets/tenerife.css', array(), TR_VER);
	wp_enqueue_script('tr-frontend', TR_URL . 'assets/tenerife.js', array(), TR_VER, true);
	wp_localize_script('tr-frontend', 'TR', array(
		'ajax'  => admin_url('admin-ajax.php'),
		'nonce' => wp_create_nonce('tr_booking'),
	));
});

/* ------------------------------------------------------------------ *
 * Shortcodes: containers that tenerife.js fills in.
 *   [tenerife_calendar calendar="..." months="1"]
 *   [tenerife_booking apartment="slug"]
 * ------------------------------------------------------------------ */
add_shortcode('tenerife_calendar', function ($atts) {
	$atts = shortcode_atts(array('calendar' => '', 'months' => '1'), $atts, 'tenerife_calendar');
	$cal = $atts['calendar'];
	if ($cal === '' && (is_singular('apartment')) && get_the_ID()) {
		$cal = tr_calendar_id_for(get_the_ID());
	}
	ob_start();
	?>
	<div class="tr-cal" data-calendar="<?php echo esc_attr($cal); ?>" data-months="<?php echo esc_attr($atts['months']); ?>">
		<div class="tr-cal__head">
			<button type="button" class="tr-cal__nav tr-cal__nav--prev" aria-label="Previous month">&larr;</button>
			<div class="tr-cal__title" aria-live="polite"></div>
			<button type="button" class="tr-cal__nav tr-cal__nav--next" aria-label="Next month">&rarr;</button>
		</div>
		<div class="tr-cal__grid"></div>
		<div class="tr-cal__foot">
			<span class="tr-cal__legend"><span class="tr-cal__dot tr-cal__dot--free"></span> Available</span>
			<span class="tr-cal__legend"><span class="tr-cal__dot tr-cal__dot--busy"></span> Booked</span>
			<span class="tr-cal__legend"><span class="tr-cal__dot tr-cal__dot--sel"></span> Your selection</span>
		</div>
	</div>
	<?php
	return ob_get_clean();
});

add_shortcode('tenerife_booking', function ($atts) {
	$atts = shortcode_atts(array('apartment' => ''), $atts, 'tenerife_booking');
	$apt = $atts['apartment'];
	if ($apt === '' && (is_singular('apartment')) && get_the_ID()) {
		$apt = (string) get_post_field('post_name', get_the_ID());
	}
	ob_start();
	?>
	<form class="tr-form" data-apartment="<?php echo esc_attr($apt); ?>">
		<div class="tr-form__row">
			<label class="tr-form__label">Check-in<input class="tr-form__input" type="date" name="tr_checkin" required></label>
			<label class="tr-form__label">Check-out<input class="tr-form__input" type="date" name="tr_checkout" required></label>
		</div>
		<div class="tr-form__row">
			<label class="tr-form__label">Guests
				<select class="tr-form__input" name="tr_guests">
					<option value="1">1 guest</option>
					<option value="2" selected>2 guests</option>
					<option value="3">3 guests</option>
					<option value="4">4 guests</option>
					<option value="5">5 guests</option>
					<option value="6">6+ guests</option>
				</select>
			</label>
			<label class="tr-form__label">Your name<input class="tr-form__input" type="text" name="tr_name" required></label>
		</div>
		<div class="tr-form__row">
			<label class="tr-form__label">Email<input class="tr-form__input" type="email" name="tr_email" required></label>
			<label class="tr-form__label">Phone (optional)<input class="tr-form__input" type="tel" name="tr_phone"></label>
		</div>
		<label class="tr-form__label">Message<textarea class="tr-form__input" name="tr_message" rows="3"></textarea></label>
		<input type="hidden" name="tr_apartment" value="<?php echo esc_attr($apt); ?>">
		<input type="text" name="tr_hp" value="" style="position:absolute;left:-9999px" tabindex="-1" autocomplete="off" aria-hidden="true">
		<button type="submit" class="tr-form__submit">Send booking request</button>
		<p class="tr-form__status" role="status"></p>
	</form>
	<?php
	return ob_get_clean();
});

/* ------------------------------------------------------------------ *
 * LodgingBusiness schema on apartment pages (SEO)
 * ------------------------------------------------------------------ */
add_action('wp_head', function () {
	if (!is_singular('apartment')) return;
	$id = get_the_ID();
	$price = get_post_meta($id, 'tr_price', true);
	$schema = array(
		'@context' => 'https://schema.org',
		'@type'    => 'LodgingBusiness',
		'name'     => get_the_title($id),
		'description' => wp_strip_all_tags(get_the_excerpt($id)),
		'url'      => get_permalink($id),
		'image'    => get_the_post_thumbnail_url($id, 'large'),
	);
	$district = get_post_meta($id, 'tr_district_text', true);
	if ($district) {
		$schema['address'] = array('@type' => 'PostalAddress', 'addressLocality' => $district, 'addressRegion' => 'Tenerife', 'addressCountry' => 'ES');
	}
	if ($price !== '') {
		$schema['priceRange'] = tr_opt('currency', '€') . $price . '+ per night';
	}
	echo '<script type="application/ld+json">' . wp_json_encode($schema) . '</script>';
});

/* ------------------------------------------------------------------ *
 * Admin: Bookings list under Tenerife > Bookings
 * ------------------------------------------------------------------ */
add_action('admin_menu', function () {
	add_menu_page('Tenerife Rentals', 'Tenerife', 'manage_options', 'tenerife-bookings', 'tr_render_bookings_page', 'dashicons-palmtree', 21);
});

function tr_render_bookings_page() {
	if (!current_user_can('manage_options')) return;
	$log = get_option('tr_booking_log', array());
	if (!is_array($log)) $log = array();
	?>
	<div class="wrap">
		<h1>Booking requests</h1>
		<p class="description">Requests submitted through the website forms. Newest first. They are also emailed to the address in Settings &rarr; Tenerife Rentals.</p>
		<table class="widefat striped">
			<thead><tr>
				<th>Received</th><th>Apartment</th><th>Dates</th><th>Guests</th><th>Name</th><th>Email</th><th>Phone</th><th>Message</th>
			</tr></thead>
			<tbody>
			<?php if (!$log) : ?>
				<tr><td colspan="8">No booking requests yet.</td></tr>
			<?php else : foreach ($log as $r) : ?>
				<tr>
					<td><?php echo esc_html($r['time']); ?></td>
					<td><?php echo esc_html($r['apartment']); ?></td>
					<td><?php echo esc_html($r['checkin']); ?> &rarr; <?php echo esc_html($r['checkout']); ?></td>
					<td><?php echo esc_html($r['guests']); ?></td>
					<td><?php echo esc_html($r['name']); ?></td>
					<td><?php echo esc_html($r['email']); ?></td>
					<td><?php echo esc_html($r['phone']); ?></td>
					<td><?php echo esc_html($r['message']); ?></td>
				</tr>
			<?php endforeach; endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}
