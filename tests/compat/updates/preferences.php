<?php
/** Exercise the published baseline without overwriting the pending import created on 2.4.5. */
require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
$theme_file = get_stylesheet_directory() . '/gigpress-templates/shows-list.php';
$listing_settings = array('scope' => 'all', 'group_artists' => 'no', 'sort' => 'asc');
$listing_nonce = wp_create_nonce(gigpress_listing_presets_key());
$fixture = get_option('gigpress_browser_fixture');
$other = (int) $wpdb->get_var('SELECT MAX(artist_id) FROM ' . GIGPRESS_ARTISTS);
$selection = array('scope' => 'all', 'artist' => $fixture['artist'] . ',' . $other,
	'tour' => (string) $fixture['tour'], 'venue' => (string) $fixture['venue']);
$headers = array('Act', 'Room', 'Day', 'Town', 'Code');
$_SERVER['REQUEST_METHOD'] = 'POST';
$nonce = wp_create_nonce(gigpress_calendar_presets_key());
if ($task === 'save-preferences') {
	$transition = json_decode(file_get_contents('/releases/transition.json'), true, 512, JSON_THROW_ON_ERROR);
	if (GIGPRESS_VERSION !== $transition['previous'] || gigpress_csv_profiles() || gigpress_calendar_presets() || gigpress_listing_presets()) {
		throw new RuntimeException('Expected a clean preference store on the published baseline.');
	}
	$save = gigpress_csv_profile_change('profile-save', '', 'Concert export', array(
		'layout' => gigpress_csv_profile_layout($headers), 'map' => array('Artist', 'Venue', 'Date', 'City', 'Country'),
		'separator' => 'semicolon', 'format' => 'DD/MM/YYYY'));
	$preset = gigpress_calendar_preset_action(array('gp_preset_action' => 'save', 'gp_preset_nonce' => $nonce,
		'gp_preset_name' => 'Concert dates', 'gp_preview' => $selection));
	gigpress_list_state(array('scope' => 'all', 'limit' => '50'), true);
	$form = array('gp_listing_nonce' => wp_create_nonce('gigpress-listing-preview'), 'gp_listing_complete' => 'yes',
		'gp_listing' => $listing_settings + gigpress_listing_defaults());
	$result = gigpress_listing_request($form);
	if (is_wp_error($result) || $result['displayed'] !== 26) throw new RuntimeException('Invalid baseline listing.');
	$listing = gigpress_listing_preset_action(array('gp_listing_preset_action' => 'save', 'gp_listing_name' => 'All concerts',
		'gp_listing_preset_nonce' => $listing_nonce, 'gp_listing_reviewed' => $result['reviewed']) + $form);
	if (empty($save['id']) || empty($preset['id']) || empty($listing['id'])) throw new RuntimeException('Could not save upgrade preferences.');

	// Copy the baseline row to the active theme so a fallback to the new bundled template is observable.
	$template = file_get_contents(WP_PLUGIN_DIR . '/gigpress/templates/shows-list.php');
	$template = str_replace('<tr class="gigpress-row ', '<tr data-upgrade-theme="retained" class="gigpress-row ', $template, $count);
	if ($count !== 1 || file_exists($theme_file) || !wp_mkdir_p(dirname($theme_file))
		|| file_put_contents($theme_file, $template) !== strlen($template)) throw new RuntimeException('Cannot prepare theme override.');
	$block = '<!-- wp:gigpress/shows ' . wp_json_encode(array('listing' => $listing_settings)) . ' /-->';
	foreach (array('block' => $block, 'shortcode' => $result['shortcode']) as $type => $content) {
		$id = wp_insert_post(wp_slash(array('post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'upgrade-' . $type,
			'post_title' => 'Upgrade ' . $type, 'post_content' => $content)), true);
		if (is_wp_error($id) || get_post($id)->post_content !== $content) throw new RuntimeException('Failed to publish original listing.');
	}
}
$profiles = gigpress_csv_profiles();
$presets = gigpress_calendar_presets();
if (count($profiles) !== 1 || count($presets) !== 1) throw new RuntimeException('Missing saved preference.');
$profile = reset($profiles);
$table = gigpress_csv_source(implode(';', $headers) . "\nQuartet;Studio;04/05/2036;Graz;AT", $profile['separator']);
if ($table['error'] || gigpress_csv_profile_layout($table['headers']) !== $profile['layout']
	|| gigpress_csv_mapping_errors($table['headers'], $profile['map'], $profile['format'])) {
	throw new RuntimeException('The saved profile no longer accepts the source layout.');
}
$mapped = gigpress_csv_map_record($table['rows'][0], $profile['map'], $profile['format'], 2);
if (array_intersect_key($mapped, array_flip($profile['map'])) != array('Artist' => 'Quartet', 'Venue' => 'Studio',
	'Date' => '2036-05-04', 'City' => 'Graz', 'Country' => 'AT')) throw new RuntimeException('Incorrect profile mapping.');
$opened = gigpress_calendar_preset_action(array('gp_preset_action' => 'open', 'gp_preset_nonce' => $nonce,
	'gp_preset_id' => array_key_first($presets)));
$preview = gigpress_calendar_preview_data($opened['selection'] ?? null);
if (is_wp_error($preview) || $preview['selection'] !== $selection || $preview['total'] !== 26) {
	throw new RuntimeException('The saved calendar no longer resolves the selected shows.');
}
$shows = gigpress_list_state(array());
if ($shows['scope'] !== 'all' || $shows['limit'] !== 50) throw new RuntimeException('Lost Shows preferences.');
$listings = gigpress_listing_presets();
if (count($listings) !== 1) throw new RuntimeException('Missing saved listing.');
$opened = gigpress_listing_preset_action(array('gp_listing_preset_action' => 'open', 'gp_listing_preset_nonce' => $listing_nonce,
	'gp_listing_preset_id' => array_key_first($listings)));
if (empty($opened['settings']) || array_diff_assoc($listing_settings, $opened['settings'])) throw new RuntimeException('Listing preset changed.');
$result = gigpress_listing_result($opened['settings']);
if (is_wp_error($result) || $result['displayed'] !== 26) throw new RuntimeException('Saved listing no longer shows all performances.');
$pages = $published = array();
foreach (array('block', 'shortcode') as $type) {
	$page = get_page_by_path('upgrade-' . $type);
	if (!$page || $page->post_status !== 'publish' || ($type === 'shortcode' && $page->post_content !== $result['shortcode'])) {
		throw new RuntimeException('Missing or changed listing page.');
	}
	$pages[$type] = get_permalink($page);
	$published[$type] = array($page->ID, $page->post_content);
}
if (!is_file($theme_file)) throw new RuntimeException('Theme override missing.');
$ids = array_map('intval', $wpdb->get_col('SELECT show_id FROM ' . GIGPRESS_SHOWS . " WHERE show_publication = 'published' ORDER BY show_date, show_expire, show_time, show_id"));
// Compare the values used by 2.8.0 to recognize unchanged reviews, without making any writes.
$patch = array('show_venue_id' => $fixture['venue'], 'show_tour_id' => $fixture['tour']);
$bulk = gigpress_bulk_snapshot($ids, $patch);
$rows = array(array('state' => 'ready', 'venue' => $fixture['venue'], 'date' => '2037-02-13', 'time' => '19:30:01'));
$schedule = gigpress_schedule_snapshot(array('show_artist_id' => $fixture['artist'], 'show_tour_id' => $fixture['tour'],
	'show_related' => 0), $rows);
$proposal = gigpress_schedule_compare($rows, $schedule, $schedule['signature']);
$reviews = array('destination' => gigpress_bulk_destination($patch, $bulk), 'schedule' => $proposal[0]['stamp'] ?? '');
foreach ($ids as $id) $reviews['show-' . $id] = gigpress_bulk_fingerprint($bulk['shows'][$id], $bulk);
if (in_array('', $reviews, true)) throw new RuntimeException('Missing venue or show review data.');
echo wp_json_encode(array('version' => GIGPRESS_VERSION, 'events' => $preview['total'], 'date' => $mapped['Date'],
	'reviews' => $reviews,
	'pages' => $pages, 'ids' => $ids, 'digest' => hash('sha256', serialize(array($profiles, $presets, $preview['url'],
		$preview['shortcode'], $listings, $published, get_stylesheet(), hash_file('sha256', $theme_file))))));
