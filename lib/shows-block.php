<?php
/** Native editor entry point. Listing settings are the only saved data. */
require_once __DIR__ . '/listing-preview.php';

function gigpress_register_shows_block(): void {
	$directory = dirname(__DIR__) . '/blocks/shows';
	wp_register_script('gigpress-shows-editor', plugins_url('blocks/shows/editor.js', dirname(__DIR__) . '/gigpress.php'),
		array('wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-api-fetch', 'wp-data'),
		filemtime($directory . '/editor.js'), true);
	wp_set_script_translations('gigpress-shows-editor', 'gigpress');
	wp_add_inline_script('gigpress-shows-editor', 'window.gigpressShows = ' . wp_json_encode(array(
		'choices' => gigpress_listing_choices(), 'defaults' => gigpress_listing_defaults(), 'maxItems' => GIGPRESS_ICAL_FILTER_LIMIT,
	), JSON_HEX_TAG) . ';', 'before');
	register_block_type($directory, array('render_callback' => 'gigpress_render_shows_block'));
}

function gigpress_render_shows_block(array $attributes, string $content, WP_Block $block): string {
	// Count occurrences within each post, including duplicates and temporarily invalid listings.
	static $instances = array();
	$post_id = absint($block->context['postId'] ?? get_the_ID());
	$instances[$post_id] = ($instances[$post_id] ?? 0) + 1;
	$instance = $post_id . '_' . $instances[$post_id];

	// Core drops an attribute with the wrong type. Never turn a broken selection into "all shows".
	if (array_key_exists('listing', $block->parsed_block['attrs']) && !isset($attributes['listing'])) {
		return gigpress_listing_error();
	}
	try {
		$settings = gigpress_listing_settings($attributes['listing'] ?? array());
	} catch (RuntimeException $error) {
		return gigpress_listing_error();
	}
	if (is_wp_error($settings)) return gigpress_listing_error();
	return '<div ' . get_block_wrapper_attributes() . '>' . gigpress_render_shows($settings, null, $instance) . '</div>';
}

/** Read-only editor operations. Authorize the post in the route, never an ID from the body. */
function gigpress_register_shows_routes(): void {
	$base = '/posts/(?P<post_id>[1-9][0-9]*)/shows/';
	$options = array('methods' => WP_REST_Server::CREATABLE, 'permission_callback' => 'gigpress_shows_can_edit');
	register_rest_route('gigpress/v1', $base . 'preview', $options + array('callback' => 'gigpress_shows_preview'));
	register_rest_route('gigpress/v1', $base . '(?P<group>artist|tour|venue)', $options + array('callback' => 'gigpress_shows_names'));
}

function gigpress_shows_can_edit(WP_REST_Request $request): bool {
	$post_id = gigpress_public_id($request->get_url_params()['post_id']);
	return $post_id && current_user_can('edit_post', $post_id);
}

function gigpress_shows_preview(WP_REST_Request $request): array|WP_Error {
	$result = gigpress_listing_preview_data($request->get_json_params()['listing'] ?? null);
	if (is_wp_error($result)) {
		$result->add_data(array('status' => $result->get_error_code() === 'preview_failed' ? 500 : 400));
		return $result;
	}
	return array_intersect_key($result, array_flip(array('total', 'displayed', 'sample')));
}

/** Return a bounded page of names plus selected labels, even when the search changes. */
function gigpress_shows_names(WP_REST_Request $request): array|WP_Error {
	global $wpdb;
	$group = $request->get_url_params()['group'];
	$tables = array('artist' => GIGPRESS_ARTISTS, 'tour' => GIGPRESS_TOURS, 'venue' => GIGPRESS_VENUES);
	$body = $request->get_json_params();
	$search = $body['search'] ?? null;
	$selected = $body['selected'] ?? array();
	$invalid = new WP_Error('invalid_search', __('Check the search and selected names.', 'gigpress'), array('status' => 400));
	if (!isset($tables[$group]) || !is_string($search) || strlen($search) > 400 || !is_array($selected)) return $invalid;
	$filters = $selected ? gigpress_form_filters(array($group => $selected)) : array();
	if ($filters === null) return $invalid;

	$id = $group . '_id';
	$name = $group . '_name';
	$city = $group === 'venue' ? ', venue_city' : '';
	$sql = "SELECT $id AS id, $name AS name$city FROM {$tables[$group]} AS directory WHERE " . gigpress_public_entity_sql($group) . ' AND ';
	if ($group === 'tour') $sql .= "tour_status = 'active' AND ";
	$like = '%' . $wpdb->esc_like(trim($search)) . '%';
	$match = $group === 'venue' ? "($name LIKE %s OR venue_city LIKE %s)" : "$name LIKE %s";
	$params = $group === 'venue' ? array($like, $like) : array($like);
	$label = static function ($row) {
		$text = gigpress_calendar_plain_text($row->name);
		if (!empty($row->venue_city)) $text .= ' — ' . gigpress_calendar_plain_text($row->venue_city);
		return array('value' => (string) $row->id, 'label' => $text);
	};
	try {
		$matches = gigpress_feed_rows($wpdb->prepare($sql . $match . " ORDER BY $name, $id LIMIT 26", $params));
		$chosen = array();
		if ($filters) {
			$slots = gigpress_ical_placeholders($filters[$group]);
			$chosen = gigpress_feed_rows($wpdb->prepare($sql . "$id IN ($slots)", $filters[$group]));
		}
		return array('options' => array_map($label, array_slice($matches, 0, 25)), 'more' => count($matches) > 25,
			'selected' => array_map($label, $chosen));
	} catch (RuntimeException $error) {
		return new WP_Error('search_failed', __('Could not load names. Try again.', 'gigpress'), array('status' => 500));
	}
}
