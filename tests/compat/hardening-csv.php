<?php
function gigpress_hardening_csv_snapshot() {
	global $wpdb;
	$state = array();
	foreach (array(GIGPRESS_ARTISTS, GIGPRESS_VENUES, GIGPRESS_TOURS, GIGPRESS_SHOWS) as $table) $state[$table] = $wpdb->get_results('SELECT * FROM ' . $table, ARRAY_A);
	return $state;
}

function gigpress_hardening_csv() {
	global $wpdb, $gpo;
	require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
	$fixture = require __DIR__ . '/fixtures/csv/import-records.php';
	$row = array_replace($fixture['base'], array('Artist' => 'Conflict Band', 'Venue' => 'Conflict Hall', 'City' => 'Vienna', 'Country' => 'AT',
		'Address' => '1 Original Lane', 'Postal code' => '00100', 'Venue phone' => '+00012', 'Tour' => '', 'Date' => '2020-01-02', 'Notes' => 'Original imported notes'));
	$checks = array(); $import = gigpress_csv_import_records(array($row));
	$imported = $import['records']['imported'][0] ?? array(); $id = (int) ($imported['show_id'] ?? 0);
	$checks['baseline_imported'] = $id > 0 && $import['counts']['imported'] === 1;
	$collision = array_replace($row, array('Artist' => 'Not-created Conflict Artist', 'Tour' => 'Not-created Conflict Tour', 'Date' => '2032-05-11', 'Address' => '2 Different Lane', 'Postal code' => '00200'));
	$before = gigpress_hardening_csv_snapshot(); $result = gigpress_csv_import_records(array($collision));
	$conflict = $result['records']['conflict'][0] ?? array();
	$checks['venue_conflict_explicit_and_no_writes'] = ($result['counts']['conflict'] ?? 0) === 1 && $result['counts']['imported'] === 0 && gigpress_hardening_csv_snapshot() === $before;
	$checks['conflict_has_row_identity_fields_and_recovery'] = ($conflict['row'] ?? 0) === 2 && strpos($conflict['identity'] ?? '', 'Not-created Conflict Artist') !== false
		&& ($conflict['field'] ?? '') === 'Address, Postal code'
		&& ($conflict['differences'] ?? null) === array(
			'Address' => array('1 Original Lane', '2 Different Lane'),
			'Postal code' => array('00100', '00200'),
		)
		&& !empty($conflict['reason']) && !empty($conflict['next_step']);
	$duplicate = gigpress_csv_import_records(array(array_replace($row, array('Notes' => 'Changed notes must not overwrite'))));
	$checks['matching_duplicate_unchanged'] = $duplicate['counts']['duplicate'] === 1 && (int) ($duplicate['records']['duplicate'][0]['show_id'] ?? 0) === $id
		&& $wpdb->get_var($wpdb->prepare('SELECT show_notes FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', $id)) === 'Original imported notes';
	$records = array_merge(array_values($import['records']['imported']), array_values($duplicate['records']['duplicate']), array_values($result['records']['conflict'] ?? array()));
	$records[] = array('group' => 'skipped', 'row' => 5, 'identity' => 'Skipped fixture', 'reason' => 'Skipped explicitly', 'next_step' => 'Review row');
	$rendered = gigpress_csv_render_import_result(gigpress_csv_import_result($records)); $xpath = gigpress_hardening_dom($rendered);
	$checks['result_groups_distinguish_skipped_and_conflicts'] = strpos($rendered, 'Conflicts (1)') !== false && strpos($rendered, 'Skipped (1)') !== false && strpos($rendered, 'Duplicates (1)') !== false;
	$edit = $xpath->query('//a[normalize-space(.)="Edit"]'); $view = $xpath->query('//a[normalize-space(.)="View"]');
	$checks['imported_duplicate_direct_record_links'] = $edit->length === 2 && $view->length === 2
		&& strpos($edit->item(0)->getAttribute('href'), 'show_id=' . $id) !== false && strpos($view->item(0)->getAttribute('href'), 'view_show_id=' . $id) !== false;
	$state = gigpress_list_state(array('view_show_id' => (string) $id, 'scope' => 'upcoming'), false); $data = gigpress_list_query($state);
	$checks['view_link_finds_exact_past_record'] = count($data['rows']) === 1 && (int) $data['rows'][0]->show_id === $id;
	$admin = get_current_user_id();
	$subscriber = wp_insert_user(array('user_login' => 'csv-link-subscriber', 'user_pass' => wp_generate_password(), 'role' => 'subscriber'));
	wp_set_current_user($subscriber);
	$denied = gigpress_hardening_dom(gigpress_csv_render_import_result($import));
	$checks['result_links_respect_management_permission'] = $denied->query('//a[normalize-space(.)="Edit" or normalize-space(.)="View"]')->length === 0;
	wp_set_current_user($admin);
	return array('checks' => $checks);
}
