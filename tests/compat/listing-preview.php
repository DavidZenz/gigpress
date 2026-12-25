<?php
/** Use the existing Phase 17 show set, including the artist with one show. */
require_once WP_PLUGIN_DIR . '/gigpress/lib/listing-preview.php';

function gigpress_listing_builder_checks(callable $ids): array {
	$checks = array();
	$defaults = gigpress_listing_settings(array());
	$checks['builder_default_shortcode'] = gigpress_listing_shortcode($defaults) === '[gigpress_shows]';
	$input = array('artist' => ['1702', '1701', '1702'], 'tour' => [1702, 1701], 'venue' => '1702,1701',
		'group_artists' => 'no', 'artist_order' => 'alphabetical', 'sort' => 'desc', 'limit' => '2',
		'show_menu' => 'monthly', 'show_menu_count' => 'yes', 'menu_sort' => 'asc', 'menu_title' => 'Pick a month');
	$settings = gigpress_listing_settings($input);
	$code = gigpress_listing_shortcode($settings);
	$attrs = shortcode_parse_atts(substr($code, strlen('[gigpress_shows '), -1));
	$checks['builder_canonical_shortcode'] = $attrs === array(
		'artist' => '1701,1702', 'tour' => '1701,1702', 'venue' => '1701,1702',
		'sort' => 'desc', 'group_artists' => 'no', 'show_menu' => 'monthly', 'show_menu_count' => 'yes',
		'menu_sort' => 'asc', 'limit' => '2', 'menu_title' => 'Pick a month')
		&& gigpress_listing_settings($settings) === $settings
		&& $ids(do_shortcode($code)) === array(17025, 17024)
		&& str_contains(do_shortcode($code), '>Pick a month</label>');
	$checks['builder_rejects_bad_options'] = true;
	foreach (array(null, 'bad', ['random' => true], ['scope' => 'future'], ['sort' => []], ['limit' => true],
		['limit' => '0'], ['limit' => '-1'], ['limit' => '2.1'], ['show_menu' => 'weekly'], ['artist_order' => 'next'],
		['venue' => ''], ['artist' => []], ['artist' => ['1701,1702']], ['artist' => [1701, false]],
		['artist' => [1701, 999999]], ['tour' => [1701, 1704]], ['tour' => [[1701]]],
		['artist' => array_fill(0, 26, 1701)], ['show_menu' => 'yearly', 'menu_title' => 'invalid"]']) as $bad) {
		if (!is_wp_error(gigpress_listing_settings($bad))) $checks['builder_rejects_bad_options'] = false;
	}
	return $checks;
}
