<?php
/** Apartment edit screen fields (price, specs, amenities, calendar id, map). */

if (!defined('ABSPATH')) exit;

add_action('add_meta_boxes', function () {
	add_meta_box('tr_apartment_details', 'Apartment Details', 'tr_render_meta_box', 'apartment', 'normal', 'high');
});

function tr_render_meta_box($post) {
	wp_nonce_field('tr_apartment_meta', 'tr_apartment_nonce');
	$g = function ($key, $default = '') use ($post) {
		$v = get_post_meta($post->ID, $key, true);
		return ($v !== '' && $v !== null) ? $v : $default;
	};
	$amenities = get_post_meta($post->ID, 'tr_amenities', true);
	$amenities_text = '';
	if (is_array($amenities)) {
		foreach ($amenities as $a) {
			$amenities_text .= $a['icon'] . '|' . $a['label'] . "\n";
		}
	} elseif (is_string($amenities)) {
		$amenities_text = $amenities;
	}
	?>
	<table class="form-table">
		<tr><th><label for="tr_short_description">Short description</label></th><td>
			<textarea id="tr_short_description" name="tr_short_description" rows="2" class="large-text" placeholder="One or two lines shown on cards and search results"><?php echo esc_textarea($g('tr_short_description')); ?></textarea>
		</td></tr>
		<tr><th><label for="tr_price">Price per night</label></th><td>
			<input type="number" id="tr_price" step="0.01" min="0" name="tr_price" value="<?php echo esc_attr($g('tr_price')); ?>" class="small-text"> <?php echo esc_html(tr_opt('currency', '€')); ?> / night
		</td></tr>
		<tr><th>Specs</th><td>
			<label>Bedrooms <input type="number" min="0" name="tr_bedrooms" value="<?php echo esc_attr($g('tr_bedrooms')); ?>" class="small-text"></label>
			<label>Bathrooms <input type="number" min="0" step="0.5" name="tr_bathrooms" value="<?php echo esc_attr($g('tr_bathrooms')); ?>" class="small-text"></label>
			<label>Max guests <input type="number" min="1" name="tr_guests" value="<?php echo esc_attr($g('tr_guests')); ?>" class="small-text"></label>
		</td></tr>
		<tr><th>Details</th><td>
			<label>m² <input type="number" min="0" name="tr_size" value="<?php echo esc_attr($g('tr_size')); ?>" class="small-text"></label>
			<label>Floor <input type="text" name="tr_floor" value="<?php echo esc_attr($g('tr_floor')); ?>" class="regular-text"></label>
			<label>View <input type="text" name="tr_view" value="<?php echo esc_attr($g('tr_view')); ?>" class="regular-text"></label>
		</td></tr>
		<tr><th><label for="tr_district">District</label></th><td>
			<input type="text" id="tr_district_display" name="tr_district_text" value="<?php echo esc_attr($g('tr_district_text')); ?>" class="regular-text" placeholder="e.g. Los Cristianos">
		</td></tr>
		<tr><th><label for="tr_google_calendar_id">Google Calendar ID</label></th><td>
			<input type="text" id="tr_google_calendar_id" name="tr_google_calendar_id" value="<?php echo esc_attr($g('tr_google_calendar_id')); ?>" class="regular-text" placeholder="appartment1@group.calendar.google.com">
			<p class="description">Per-apartment override of the site-wide calendar list in Settings. Format: <code>xxx@group.calendar.google.com</code></p>
		</td>
		<tr><th><label for="tr_map_embed">Map embed URL</label></th><td>
			<input type="url" id="tr_map_embed" name="tr_map_embed" value="<?php echo esc_attr($g('tr_map_embed')); ?>" class="large-text">
			<p class="description">Google Maps "Embed a map" URL, shown on the apartment page.</p>
		</td></tr>
		<tr><th><label for="tr_amenities">Amenities</label></th><td>
			<textarea id="tr_amenities" name="tr_amenities" rows="6" class="large-text" placeholder="wifi|Fast WiFi&#10;pool|Private pool&#10;ac|Air conditioning"><?php echo esc_textarea($amenities_text); ?></textarea>
			<p class="description">One per line: <code>icon|Label</code> — icons: wifi, pool, ac, beach, parking, tv, washer, kitchen, coffee, bbq, gym, pets, sea, sun, key, shield.</p>
		</td></tr>
		<tr><th>Gallery</th><td>
			<p class="description">Add images with <strong>Add Media</strong> while editing. Featured image = card cover; attached images form the gallery (auto-recorded on save).</p>
			<?php $gallery = tr_gallery_ids($post->ID); ?>
			<?php if ($gallery) : ?>
				<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
					<?php foreach ($gallery as $id) {
						echo wp_get_attachment_image($id, 'thumbnail');
					} ?>
				</div>
			<?php endif; ?>
		</td></tr>
	</table>
	<?php
}

function tr_save_meta($post_id) {
	if (!isset($_POST['tr_apartment_nonce']) || !wp_verify_nonce($_POST['tr_apartment_nonce'], 'tr_apartment_meta')) return;
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
	if (!current_user_can('edit_post', $post_id)) return;

	$fields = array('tr_short_description', 'tr_price', 'tr_bedrooms', 'tr_bathrooms', 'tr_guests', 'tr_size', 'tr_floor', 'tr_view', 'tr_district_text', 'tr_google_calendar_id', 'tr_map_embed');
	foreach ($fields as $field) {
		if (isset($_POST[$field])) {
			$value = wp_unslash($_POST[$field]);
			if ($field === 'tr_short_description') $value = sanitize_textarea_field($value);
			elseif ($field === 'tr_map_embed')     $value = esc_url_raw($value);
			else                                   $value = sanitize_text_field($value);
			update_post_meta ($post_id, $field, $value);
			update_post_meta ($post_id, $field, $value);
		}
	}

	if (isset($_POST['tr_amenities'])) {
		$list = array();
		foreach (preg_split('/\r\n|\r|\n/', (string) wp_unslash($_POST['tr_amenities'])) as $line) {
			$line = trim($line);
			if ($line === '') continue;
			$parts = array_map('trim', explode('|', $line, 2));
			$list[] = array('icon' => sanitize_key($parts[0]), 'label' => sanitize_text_field(isset($parts[1]) ? $parts[1] : $parts[0]));
		}
		update_post_meta($post_id, 'tr_amenities', $list);
	}

	$attached = get_attached_media('image', $post_id);
	if ($attached) {
		$ids = array();
		foreach ($attached as $att) $ids[] = (int) $att->ID;
		update_post_meta($post_id, 'tr_gallery', $ids);
	}
}
add_action('save_post_apartment', 'tr_save_meta');
