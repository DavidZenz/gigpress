<?php
/** Exercise 2.6.0 preferences without overwriting the pending import created on 2.4.5. */
$fixture = get_option('gigpress_browser_fixture');
$other = (int) $wpdb->get_var('SELECT MAX(artist_id) FROM ' . GIGPRESS_ARTISTS);
$selection = array('scope' => 'all', 'artist' => $fixture['artist'] . ',' . $other,
	'tour' => (string) $fixture['tour'], 'venue' => (string) $fixture['venue']);
$headers = array('Act', 'Room', 'Day', 'Town', 'Code');
$_SERVER['REQUEST_METHOD'] = 'POST';
$nonce = wp_create_nonce(gigpress_calendar_presets_key());
if ($task === 'save-preferences') {
	$transition = json_decode(file_get_contents('/releases/transition.json'), true, 512, JSON_THROW_ON_ERROR);
	if (GIGPRESS_VERSION !== $transition['previous'] || gigpress_csv_profiles() || gigpress_calendar_presets()) {
		throw new RuntimeException('Expected a clean preference store on the published baseline.');
	}
	$save = gigpress_csv_profile_change('profile-save', '', 'Concert export', array(
		'layout' => gigpress_csv_profile_layout($headers), 'map' => array('Artist', 'Venue', 'Date', 'City', 'Country'),
		'separator' => 'semicolon', 'format' => 'DD/MM/YYYY'));
	$preset = gigpress_calendar_preset_action(array('gp_preset_action' => 'save', 'gp_preset_nonce' => $nonce,
		'gp_preset_name' => 'Concert dates', 'gp_preview' => $selection));
	if (empty($save['id']) || empty($preset['id'])) throw new RuntimeException('Could not save upgrade preferences.');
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
echo wp_json_encode(array('version' => GIGPRESS_VERSION, 'events' => $preview['total'], 'date' => $mapped['Date'],
	'digest' => hash('sha256', serialize(array($profiles, $presets, $preview['url'], $preview['shortcode'])))));
