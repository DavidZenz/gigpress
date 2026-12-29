<?php
/** Shared template scope for one group of public rows or one authorized private selection. */
defined('ABSPATH') || exit;

$current_tour = '';
$i = 0;
if ($grouped) {
	$showdata = array(
		'artist' => (!empty($artist_group->artist_url) && !empty($gpo['artist_link'])) ? '<a href="' . esc_url($artist_group->artist_url) . '"' . gigpress_target($artist_group->artist_url) . '>' . gigpress_public_text_fragment($artist_group->artist_name) . '</a>' : gigpress_public_text_fragment($artist_group->artist_name),
		'artist_plain' => wptexturize($artist_group->artist_name),
		'artist_id' => $artist_group->artist_id,
		'artist_url' => !empty($artist_group->artist_url) ? esc_url($artist_group->artist_url) : '',
	);
	include gigpress_template('shows-artist-heading');
}
include $gigpress_list_start_template;
foreach ($shows as $show) {
	$showdata = gigpress_prepare($show, 'public');
	if ($gigpress_private_preview) {
		// Calendar links carry the unpublished time, location and notes in their URL.
		$showdata['gcal'] = $showdata['ical'] = '';
		$showdata['is_upcoming'] = false;
	}
	if ($showdata['tour'] && $showdata['tour'] != $current_tour && !$tour) {
		$current_tour = $showdata['tour'];
		include gigpress_template('shows-tour-heading');
	}
	$class = $showdata['status'];
	$class .= (++$i % 2) ? '' : ' gigpress-alt';
	if (!$showdata['tour'] && $current_tour) {
		$current_tour = '';
		$class .= ' gigpress-divider';
	}
	$class .= ($showdata['tour'] && !$tour) ? ' gigpress-tour' : '';
	include $gigpress_list_body_template;
	if (!$gigpress_private_preview && $gpo['output_schema_json'] === 'y') $shows_markup[] = gigpress_json_ld($showdata);
}
include $gigpress_list_end_template;
