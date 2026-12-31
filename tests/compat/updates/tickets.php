<?php
/** Pin private rows independently of the 26 legacy records and of the two pending CSV reviews. */
function fixture_upgrade_tickets(): array {
	global $wpdb;
	$transition = json_decode(file_get_contents('/releases/transition.json'), true, 512, JSON_THROW_ON_ERROR);
	if (GIGPRESS_VERSION !== $transition['previous']) throw new RuntimeException('Unexpected ticket baseline');
	$base = $wpdb->get_row('SELECT * FROM ' . GIGPRESS_SHOWS . ' ORDER BY show_id LIMIT 1', ARRAY_A);
	unset($base['show_id']);
	$revision = str_replace('-', '', wp_generate_uuid4());
	$clock = array('date' => '2037-05-01', 'time' => '10:00', 'zone' => 'UTC',
		'offset' => '+00:00', 'at' => strtotime('2037-05-01 10:00 UTC'));
	$rows = array();
	foreach (array('draft', 'scheduled') as $index => $state) {
		$row = array_replace($base, array('show_date' => '2037-06-1' . $index, 'show_expire' => '2037-06-1' . $index,
			'show_tix_url' => 'https://tickets.example.org/private-' . $state, 'show_tix_phone' => '6769910' . $index,
			'show_publication' => $state, 'show_announcement' => $index ? $revision : '',
			'show_announce_at' => $index ? $clock['at'] : 0));
		if ($wpdb->insert(GIGPRESS_SHOWS, $row) !== 1) throw new RuntimeException('Cannot create private ticket fixture');
		$id = (int) $wpdb->insert_id;
		$rows[$id] = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id=%d', $id), ARRAY_A);
		if ($rows[$id] != array('show_id' => $id) + $row) throw new RuntimeException('Invalid private baseline');
	}
	$group = array('version' => 1, 'site' => get_current_blog_id(), 'revision' => $revision,
		'ids' => array($id), 'clock' => $clock);
	if (!add_option('gigpress_announcement_' . $revision, wp_json_encode($group), '', false)
		|| !add_option('gp_fixture_ticket_private', compact('rows', 'group'), '', false)) {
		throw new RuntimeException('Cannot pin private records');
	}
	return array_keys($rows);
}

function fixture_private_rows(): array {
	global $wpdb;
	$pin = get_option('gp_fixture_ticket_private');
	if (!$pin) return array();
	$group = $pin['group'];
	if (get_option('gigpress_announcement_' . $group['revision']) !== wp_json_encode($group)
		|| count($pin['rows']) !== 2) throw new RuntimeException('Lost scheduled group');
	foreach ($pin['rows'] as $id => $saved) {
		$actual = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id=%d', $id), ARRAY_A);
		if (GIGPRESS_DB_VERSION === '1.11') $saved += array('show_sale_window' => '', 'show_presale_url' => '');
		ksort($saved);
		ksort($actual);
		if ($actual !== $saved) throw new RuntimeException('Changed private ticket row');
	}
	return array_keys($pin['rows']);
}
