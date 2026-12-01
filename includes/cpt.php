<?php
/** Custom post type: apartment (archive at /apartments/, singular /apartments/{slug}/). */

if (!defined('ABSPATH')) exit;

add_action('init', 'tr_register_post_type');
function tr_register_post_type() {
	register_post_type('apartment', array(
		'public'        => true,
		'show_in_rest'  => true,
		'has_archive'   => true,
		'menu_position' => 21,
		'menu_icon'     => 'dashicons-admin-home',
		'supports'      => array('title', 'editor', 'thumbnail', 'excerpt', 'revisions'),
		'rewrite'       => array('slug' => 'apartments', 'with_front' => false),
		'labels'        => array(
			'name'          => 'Apartments',
			'singular_name' => 'Apartment',
			'add_new'       => 'Add New Apartment',
			'add_new_item'  => 'Add New Apartment',
			'edit_item'     => 'Edit Apartment',
			'new_item'      => 'New Apartment',
			'view_item'     => 'View Apartment',
			'search_items'  => 'Search Apartments',
			'not_found'     => 'No apartments found',
			'menu_name'     => 'Apartments',
		),
	));

	// District taxonomy for filtering (Los Cristianos, Las Américas, Costa Adeje...)
	register_taxonomy('district', 'apartment', array(
		'public'            => true,
		'hierarchical'      => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => array('slug' => 'location', 'with_front' => false),
		'labels'            => array(
			'name'          => 'Districts',
			'singular_name' => 'District',
			'menu_name'     => 'Districts',
			'add_new_item'  => 'Add New District',
		),
	));
}

/** All published apartments. */
function tr_get_apartments($args = array()) {
	return get_posts(wp_parse_args($args, array(
		'post_type'      => 'apartment',
		'post_status'    => 'publish',
		'numberposts'    => -1,
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
	)));
}

/** Calendar ID for an apartment: per-apartment meta wins over site setting. */
function tr_calendar_id_for($post_id) {
	$own = get_post_meta($post_id, 'tr_google_calendar_id', true);
	if ($own) return $own;
	$s = tr_settings();
	$slug = get_post_field('post_name', $post_id);
	return isset($s['calendars'][$slug]) ? $s['calendars'][$slug] : '';
}

/** Price for an apartment, formatted. */
function tr_price($post_id) {
	$p = get_post_meta($post_id, 'tr_price', true);
	if ($p === '' || $p === null) return '';
	return tr_opt('currency', '€') . number_format((float) $p, 0);
}

/** Gallery attachment IDs: featured image first, then attached gallery. */
function tr_gallery_ids($post_id, $limit = 12) {
	$ids = array();
	$thumb = get_post_thumbnail_id($post_id);
	if ($thumb) $ids[] = (int) $thumb;
	$meta = get_post_meta($post_id, 'tr_gallery', true);
	if (is_array($meta)) {
		foreach ($meta as $id) { $ids[] = (int) $id; }
	}
	if (!$ids) {
		$attached = get_attached_media('image', $post_id);
		foreach ($attached as $att) { $ids[] = (int) $att->ID; }
	}
	return array_values(array_unique(array_slice($ids, 0, $limit)));
}
