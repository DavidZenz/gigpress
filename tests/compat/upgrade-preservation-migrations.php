<?php
/* Matrix cases share the probe's disposable database and failure result shape. */
function gigpress_upgrade_preservation_fixture($version) {
    $path = WP_PLUGIN_DIR . '/gigpress/tests/compat/fixtures/upgrade-preservation/' . $version . '.php';
    return is_readable($path) ? require $path : null;
}

function gigpress_upgrade_preservation_schema_columns($columns) {
	$fields = array('Field', 'Type', 'Null', 'Key', 'Default', 'Extra');
	$definitions = array();
	foreach ((array) $columns as $column) {
		$definition = array();
		foreach ($fields as $field) $definition[$field] = array_key_exists($field, $column) ? $column[$field] : null;
		$definitions[$definition['Field']] = $definition;
	}
	ksort($definitions);
	return $definitions;
}

function gigpress_upgrade_preservation_schema_matches($actual, $expected) {
	return gigpress_upgrade_preservation_schema_columns($actual) === gigpress_upgrade_preservation_schema_columns($expected);
}

function gigpress_upgrade_preservation_snapshot() {
    global $wpdb;
    $data = array('prefix' => $wpdb->prefix, 'settings' => get_option('gigpress_settings'));
    foreach (array('shows' => 'show_id', 'artists' => 'artist_id', 'venues' => 'venue_id', 'tours' => 'tour_id') as $kind => $id) {
        $data[$kind] = $wpdb->get_results('SELECT * FROM ' . $wpdb->prefix . 'gigpress_' . $kind . ' ORDER BY ' . $id, ARRAY_A);
		$data['schema'][$kind] = gigpress_upgrade_preservation_schema_columns($wpdb->get_results('SHOW COLUMNS FROM ' . $wpdb->prefix . 'gigpress_' . $kind, ARRAY_A));
    }
	$data['linked_posts'] = array();
	foreach ($data['shows'] as $show) {
		if ((int) $show['show_related'] > 0) {
			$post = get_post((int) $show['show_related'], ARRAY_A);
			$data['linked_posts'][(int) $show['show_id']] = $post ? array('ID' => (int) $post['ID'], 'post_title' => $post['post_title'], 'post_content' => $post['post_content']) : null;
		}
	}
    return $data;
}

function gigpress_upgrade_preservation_expected_value($kind, $field, $value, $row) {
	if ($kind === 'shows' && $field === 'show_expire' && ($row['show_multi'] ?? null) === null) return $row['show_date'];
	if ($kind === 'shows' && $field === 'show_time' && ($value === '' || $value === '00:00:00')) return '00:00:01';
	if (($kind === 'shows' && $field === 'show_status') || ($kind === 'tours' && $field === 'tour_status')) return $value === '' ? 'active' : $value;
	if ($kind === 'venues' && $field === 'venue_city' && preg_match('/,[ ]?([A-Z]{2})$/u', $value)) return preg_replace('/,[ ]?[A-Z]{2}$/u', '', $value);
	if ($kind === 'venues' && $field === 'venue_state' && $value === '' && preg_match('/,[ ]?([A-Z]{2})$/u', $row['venue_city'] ?? '', $matches)) return $matches[1];
	return $value;
}

function gigpress_upgrade_preservation_rows_match($source, $snapshot) {
	$ids = array('shows' => 'show_id', 'artists' => 'artist_id', 'venues' => 'venue_id', 'tours' => 'tour_id');
	foreach ($ids as $kind => $id) {
		$actual = array();
		foreach ($snapshot[$kind] as $row) $actual[(int) $row[$id]] = $row;
		foreach ($source[$kind] as $row) {
			$key = (int) $row[$id];
			if (!isset($actual[$key])) return false;
			foreach ($row as $field => $value) {
				if ($kind === 'shows' && in_array($field, array('show_artist_id', 'show_venue_id'), true)) continue;
				$expected = gigpress_upgrade_preservation_expected_value($kind, $field, $value, $row);
				if (!array_key_exists($field, $actual[$key]) || (string) $actual[$key][$field] !== (string) $expected) return false;
			}
		}
	}
	return true;
}

function gigpress_upgrade_preservation_relationships_match($source, $snapshot) {
	$artists = array(); $venues = array(); $tours = array(); $defaultArtists = array();
	foreach ($snapshot['artists'] as $row) $artists[(int) $row['artist_id']] = $row;
	foreach ($snapshot['venues'] as $row) $venues[(int) $row['venue_id']] = $row;
	foreach ($snapshot['tours'] as $row) $tours[(int) $row['tour_id']] = $row;
	$shows = array(); foreach ($snapshot['shows'] as $row) $shows[(int) $row['show_id']] = $row;
	foreach ($source['shows'] as $sourceShow) {
		$show = $shows[(int) $sourceShow['show_id']] ?? null;
		if (!$show || !isset($artists[(int) $show['show_artist_id']], $venues[(int) $show['show_venue_id']])) return false;
		if ((int) $sourceShow['show_tour_id'] > 0 && ((int) $show['show_tour_id'] !== (int) $sourceShow['show_tour_id'] || !isset($tours[(int) $show['show_tour_id']]))) return false;
		if ((int) $sourceShow['show_artist_id'] > 0 && (int) $show['show_artist_id'] !== (int) $sourceShow['show_artist_id']) return false;
		if ((int) $sourceShow['show_artist_id'] === 0) $defaultArtists[] = (int) $show['show_artist_id'];
		if ((int) $sourceShow['show_venue_id'] > 0 && (int) $show['show_venue_id'] !== (int) $sourceShow['show_venue_id']) return false;
		if ((int) $sourceShow['show_venue_id'] === 0) {
			$venue = $venues[(int) $show['show_venue_id']];
			if ($venue['venue_name'] !== $sourceShow['show_venue'] || $venue['venue_address'] !== $sourceShow['show_address'] || $venue['venue_city'] !== gigpress_upgrade_preservation_expected_value('venues', 'venue_city', $sourceShow['show_locale'], array('venue_city' => $sourceShow['show_locale'])) || $venue['venue_country'] !== $sourceShow['show_country'] || $venue['venue_phone'] !== $sourceShow['show_venue_phone'] || $venue['venue_url'] !== $sourceShow['show_venue_url']) return false;
		}
	}
	return !$defaultArtists || count(array_unique($defaultArtists)) === 1;
}

function gigpress_upgrade_preservation_manifest_matches($fixture, $snapshot, $source = null) {
    $expected = $fixture['expected'];
    $ids = function ($rows, $key) { return array_map('intval', array_column($rows, $key)); };
    $currentSchema = upgrade_preservation_current_schema();
	$schemaMatches = true;
	foreach ($currentSchema as $kind => $columns) {
		$schemaMatches = $schemaMatches && gigpress_upgrade_preservation_schema_matches($snapshot['schema'][$kind] ?? array(), $columns);
	}
	$wrongDefinition = $snapshot['schema'];
	foreach ($wrongDefinition['shows'] ?? array() as $index => $column) {
		if ($column['Field'] === 'show_tour_id') {
			$wrongDefinition['shows'][$index]['Type'] = 'varchar(255)';
			$wrongDefinition['shows'][$index]['Default'] = '';
			break;
		}
	}
    $checks = array(
        'prefix' => $snapshot['prefix'] === $fixture['prefix'],
        'version' => ($snapshot['settings']['db_version'] ?? null) === $expected['version'],
        'show_ids' => $ids($snapshot['shows'], 'show_id') === $expected['show_ids'],
        'artist_ids' => $ids($snapshot['artists'], 'artist_id') === $expected['artist_ids'],
        'venue_ids' => $ids($snapshot['venues'], 'venue_id') === $expected['venue_ids'],
        'tour_ids' => $ids($snapshot['tours'], 'tour_id') === $expected['tour_ids'],
        'artist_alpha' => ($snapshot['artists'][0]['artist_alpha'] ?? null) === $expected['artist_alpha'],
        'venue_city' => ($snapshot['venues'][0]['venue_city'] ?? null) === $expected['venue_city'],
        'venue_state' => ($snapshot['venues'][0]['venue_state'] ?? null) === $expected['venue_state'],
		'journal_removed' => !get_option('gigpress_upgrade_state', false),
		'schema' => $schemaMatches,
		'legacy_show_publication' => array_column($snapshot['shows'], 'show_publication') === array_fill(0, count($snapshot['shows']), 'published'),
		'legacy_unscheduled' => array_column($snapshot['shows'], 'show_announcement') === array_fill(0, count($snapshot['shows']), '')
			&& array_column($snapshot['shows'], 'show_announce_at') === array_fill(0, count($snapshot['shows']), '0'),
		'legacy_show_site_time' => array_column($snapshot['shows'], 'show_timezone') === array_fill(0, count($snapshot['shows']), ''),
		'legacy_venue_site_time' => array_column($snapshot['venues'], 'venue_timezone') === array_fill(0, count($snapshot['venues']), ''),
		'schema_rejects_wrong_type_default' => !gigpress_upgrade_preservation_schema_matches($wrongDefinition['shows'] ?? array(), $currentSchema['shows']),
	);
	if ($source !== null) {
		$checks['source_values'] = gigpress_upgrade_preservation_rows_match($source, $snapshot);
		$checks['relationships'] = gigpress_upgrade_preservation_relationships_match($source, $snapshot);
		$checks['linked_posts'] = $source['linked_posts'] === $snapshot['linked_posts'];
	}
	foreach ($snapshot['artists'] as $artist) $checks['artist_alpha_' . $artist['artist_id']] = $artist['artist_alpha'] === preg_replace('/^the\s+/ui', '', strtolower($artist['artist_name']));
	foreach ($snapshot['venues'] as $venue) $checks['venue_state_' . $venue['venue_id']] = $venue['venue_state'] === gigpress_upgrade_preservation_expected_value('venues', 'venue_state', $venue['venue_state'], $venue);
    foreach ((array) ($expected['settings'] ?? array()) as $key => $value) $checks['setting_' . $key] = array_key_exists($key, $snapshot['settings']) && $snapshot['settings'][$key] === $value;
    return array($checks, !in_array(false, $checks, true));
}

function gigpress_upgrade_preservation_retry_after_artist_insert_title_change() {
	global $upgrade_preservation_seed, $upgradeFailurePoint, $wpdb;
	$fixture = gigpress_upgrade_preservation_fixture('1.3');
	if (!is_array($fixture)) return array('passed' => false, 'reason' => 'fixture unavailable');
	unset($fixture['settings']['band']);
	$originalTitle = get_option('blogname');
	update_option('blogname', 'Original retry title');
	$seeded = upgrade_preservation_seed($fixture);
	$upgradeFailurePoint = 'after_artist_insert';
	unset($GLOBALS['gigpress_db_bootstrap_result']);
	$blocked = gigpress_db_bootstrap();
	$created = $wpdb->get_row($wpdb->prepare('SELECT artist_id, artist_name FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_name = %s', 'Original retry title'), ARRAY_A);
	update_option('blogname', 'Changed retry title');
	$upgradeFailurePoint = null;
	unset($GLOBALS['gigpress_db_bootstrap_result']);
	$retry = gigpress_db_bootstrap();
	$artistCount = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . GIGPRESS_ARTISTS);
	$changedCount = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_name = %s', 'Changed retry title'));
	$showArtistIds = array_unique(array_map('intval', (array) $wpdb->get_col('SELECT show_artist_id FROM ' . GIGPRESS_SHOWS)));
	update_option('blogname', $originalTitle);
	$passed = $seeded
		&& $blocked['status'] === 'blocked'
		&& is_array($created)
		&& $retry['status'] === 'ready'
		&& $artistCount === 1
		&& $changedCount === 0
		&& $showArtistIds === array((int) $created['artist_id']);
	return array('passed' => $passed, 'blocked' => $blocked, 'retry' => $retry, 'artist_count' => $artistCount, 'changed_count' => $changedCount, 'show_artist_ids' => $showArtistIds);
}

function gigpress_upgrade_preservation_run_versions($versions) {
    global $upgrade_preservation_seed, $upgradeFailurePoint;
    $passes = true; $details = array();
    foreach ($versions as $version) {
        $fixture = gigpress_upgrade_preservation_fixture($version);
        $seeded = is_array($fixture) && upgrade_preservation_seed($fixture);
        $passes = $passes && $seeded;
		$source = $seeded ? gigpress_upgrade_preservation_snapshot() : null;
        unset($GLOBALS['gigpress_db_bootstrap_result']);
        $ready = gigpress_db_bootstrap();
        $first = gigpress_upgrade_preservation_snapshot();
        list($checks, $matches) = gigpress_upgrade_preservation_manifest_matches($fixture, $first, $source);
        unset($GLOBALS['gigpress_db_bootstrap_result']);
        $repeat = gigpress_db_bootstrap();
        $second = gigpress_upgrade_preservation_snapshot();
		$failurePoints = array('after_schema');
		$stepFailures = array(
			'1.0' => array('after_upgrade_110', 'after_upgrade_120', 'after_upgrade_130', 'after_upgrade_140', 'after_upgrade_160'),
			'1.1' => array('after_upgrade_120', 'after_upgrade_130', 'after_upgrade_140', 'after_upgrade_160'),
			'1.2' => array('after_upgrade_130', 'after_upgrade_140', 'after_upgrade_160'),
			'1.3' => array('before_artist_insert', 'after_artist_insert', 'before_artist_relationship', 'after_artist_relationship', 'before_venue_insert', 'after_venue_insert', 'before_venue_relationship', 'after_venue_relationship', 'after_upgrade_140', 'after_upgrade_160'),
			'1.5' => array('after_upgrade_160'),
		);
		foreach ($stepFailures[$version] as $point) $failurePoints[] = $point;
		$failurePoints[] = 'before_final_marker';
		$retries = true; $retryFailures = array();
		foreach ($failurePoints as $point) {
			$retries = $retries && upgrade_preservation_seed($fixture);
			$retrySource = $retries ? gigpress_upgrade_preservation_snapshot() : null;
			$upgradeFailurePoint = $point;
			unset($GLOBALS['gigpress_db_bootstrap_result']);
			$blocked = gigpress_db_bootstrap();
			$during = gigpress_upgrade_preservation_snapshot();
			$markerSafe = ($during['settings']['db_version'] ?? null) === $version;
			$journalPresent = is_array(get_option('gigpress_upgrade_state', false));
			$upgradeFailurePoint = null;
			unset($GLOBALS['gigpress_db_bootstrap_result']);
			$retry = gigpress_db_bootstrap();
			$afterRetry = gigpress_upgrade_preservation_snapshot();
			list($retryChecks, $retryMatches) = gigpress_upgrade_preservation_manifest_matches($fixture, $afterRetry, $retrySource);
			$pointPass = $blocked['status'] === 'blocked' && $markerSafe && $journalPresent && $retry['status'] === 'ready' && $retryMatches;
			if (!$pointPass) $retryFailures[$point] = array('blocked' => $blocked, 'marker_safe' => $markerSafe, 'journal_present' => $journalPresent, 'retry' => $retry, 'manifest' => $retryChecks);
			$retries = $retries && $pointPass;
		}
        $passes = $passes && $ready['status'] === 'ready' && $repeat['status'] === 'ready' && $matches && $first === $second && $retries;
        $details[$version] = array('checks' => $checks, 'repeat' => $first === $second, 'retries' => $retries, 'retry_failures' => $retryFailures, 'seeded' => $seeded, 'actual_show_ids' => array_map('intval', array_column($first['shows'], 'show_id')));
    }
	$titleChange = in_array('1.3', $versions, true) ? gigpress_upgrade_preservation_retry_after_artist_insert_title_change() : null;
	$passes = $passes && ($titleChange === null || $titleChange['passed']);
	return array('status' => $passes ? 'PASS' : 'FAIL', 'fixtures' => $details, 'artist_retry_title_change' => $titleChange);
}

function gigpress_upgrade_preservation_run_current() {
	global $wpdb, $upgradeFailurePoint;
	$fixture = gigpress_upgrade_preservation_fixture('1.6');
	if (!is_array($fixture) || !upgrade_preservation_seed($fixture)) return array('status' => 'FAIL');
	$boot = function () {
		unset($GLOBALS['gigpress_db_bootstrap_result']);
		return gigpress_db_bootstrap();
	};
	// An overlapping request must leave both the old rows and the upgrade journal alone.
	$contended = static function () use ($boot): bool {
		$before = gigpress_upgrade_preservation_snapshot();
		$other = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
		$name = gigpress_uninstall_lock_name();
		$held = (int) $other->get_var($other->prepare('SELECT GET_LOCK(%s, 0)', $name));
		try {
			$result = $boot();
			return $held === 1 && $result === array('status' => 'blocked', 'code' => 'upgrade_in_progress')
				&& !get_option('gigpress_upgrade_state', false) && gigpress_upgrade_preservation_snapshot() === $before;
		} finally {
			$other->get_var($other->prepare('SELECT RELEASE_LOCK(%s)', $name));
			$other->close();
		}
	};
	$timezoneContention = $contended();
	$before = gigpress_upgrade_preservation_snapshot();
	$first = $boot();
	$after = gigpress_upgrade_preservation_snapshot();
	$second = $boot();
	$repeat = gigpress_upgrade_preservation_snapshot();
	list($checks) = gigpress_upgrade_preservation_manifest_matches($fixture, $after, $before);
	// Reseeding creates a different linked WordPress post each time. Compare each site to its own rows.
	$preserved = static function (array $source, array $result): bool {
		foreach (array('shows' => 'show_timezone', 'venues' => 'venue_timezone') as $table => $column) {
			unset($result['schema'][$table][$column]);
			foreach ($result[$table] as $index => $row) {
				if (($row[$column] ?? null) !== '') return false;
				unset($result[$table][$index][$column]);
			}
		}
		foreach (array('shows' => 'show_publication', 'artists' => 'artist_staged', 'venues' => 'venue_staged', 'tours' => 'tour_staged') as $table => $column) {
			unset($result['schema'][$table][$column]);
			foreach ($result[$table] as $index => $row) {
				if (($row[$column] ?? null) !== ($table === 'shows' ? 'published' : '0')) return false;
				unset($result[$table][$index][$column]);
			}
		}
		foreach (array('show_announcement' => '', 'show_announce_at' => '0', 'show_sale_window' => '', 'show_presale_url' => '') as $column => $initial) {
			unset($result['schema']['shows'][$column]);
			foreach ($result['shows'] as $index => $row) {
				if (($row[$column] ?? null) !== $initial) return false;
				unset($result['shows'][$index][$column]);
			}
		}
		if ($result['settings']['db_version'] !== '1.11') return false;
		$result['settings']['db_version'] = $source['settings']['db_version'];
		return $result === $source;
	};
	$checks['timezone_16_contention'] = $timezoneContention;
	$unchanged = $preserved($before, $after);
	$checks['upgraded_once'] = $first['status'] === 'ready' && $first['code'] === 'upgraded'
		&& $second['code'] === 'current' && $unchanged && $after === $repeat;

	// Simulate a request that saw the old marker just before another request finished.
	$stale = wp_load_alloptions();
	$stale['gigpress_settings'] = maybe_serialize($before['settings']);
	wp_cache_set('alloptions', $stale, 'options');
	$checks['upgrade_rereads_marker_after_lock'] = get_option('gigpress_settings') === $before['settings']
		&& $boot()['code'] === 'current' && gigpress_upgrade_preservation_snapshot() === $after
		&& get_option('gigpress_upgrade_state', false) === false;

	foreach (array('before_schema', 'after_show_timezone', 'after_publication_add', 'after_publication_default', 'after_schema', 'before_final_marker') as $point) {
		$seeded = upgrade_preservation_seed($fixture);
		$source = gigpress_upgrade_preservation_snapshot();
		$upgradeFailurePoint = $point;
		$blocked = $boot();
		$during = gigpress_upgrade_preservation_snapshot();
		$journal = get_option('gigpress_upgrade_state', false);
		$upgradeFailurePoint = null;
		$retry = $boot();
		$repaired = gigpress_upgrade_preservation_snapshot();
		$checks['retry_' . $point] = $seeded && $blocked['status'] === 'blocked'
			&& ($during['settings']['db_version'] ?? '') === '1.6' && ($journal['target'] ?? '') === '1.11'
			&& ($point !== 'after_show_timezone' || (isset($during['schema']['shows']['show_timezone']) && !isset($during['schema']['venues']['venue_timezone'])))
			&& $retry['status'] === 'ready' && $repaired['schema'] === $after['schema'] && $preserved($source, $repaired)
			&& $repaired['settings'] === $after['settings'] && $boot()['code'] === 'current'
			&& $repaired === gigpress_upgrade_preservation_snapshot() && !get_option('gigpress_upgrade_state', false);
	}

	// A process may exit after saving the final marker but before deleting its journal.
	upgrade_preservation_seed($fixture);
	$source = gigpress_upgrade_preservation_snapshot();
	$upgradeFailurePoint = 'after_final_marker';
	$pause = $boot();
	$finished = get_option('gigpress_upgrade_state', false);
	$stored = get_option('gigpress_settings');
	$upgradeFailurePoint = null;
	$checks['resume_after_verified_marker'] = $pause['status'] === 'blocked' && $finished
		&& $stored === $after['settings'] && $boot()['code'] === 'current'
		&& get_option('gigpress_settings') === $stored && get_option('gigpress_upgrade_state', false) === false
		&& $preserved($source, gigpress_upgrade_preservation_snapshot());

	// An interrupted 2.8.0 cleanup must not cause any old data converters to run again.
	upgrade_preservation_seed($fixture);
	$source = gigpress_upgrade_preservation_snapshot();
	$previous = array('source' => '1.5', 'target' => '1.6',
		'completed' => array('schema' => true, 'upgrade_160' => true), 'created_ids' => array(),
		'pre_mutation_ids' => gigpress_db_snapshot_ids(), 'settings' => array('db_version' => '1.5'));
	update_option('gigpress_upgrade_state', $previous);
	$upgradeFailurePoint = 'before_upgrade_160';
	$retry = $boot();
	$upgradeFailurePoint = null;
	$checks['resume_after_previous_marker'] = $retry['status'] === 'ready'
		&& $preserved($source, gigpress_upgrade_preservation_snapshot()) && get_option('gigpress_upgrade_state', false) === false;

	// This additive path never stores a replacement settings array. Reject an impossible journal.
	upgrade_preservation_seed($fixture);
	$unexpected = array('source' => '1.6', 'target' => '1.11', 'completed' => array(),
		'pre_mutation_ids' => array(), 'created_ids' => array(), 'settings' => array('db_version' => '1.6'));
	update_option('gigpress_upgrade_state', $unexpected);
	$checks['reject_conflicting_settings'] = $boot()['status'] === 'blocked'
		&& get_option('gigpress_upgrade_state') === $unexpected && get_option('gigpress_settings') === $before['settings'];
	delete_option('gigpress_upgrade_state');

	// An unrelated column with the same name must not be silently converted.
	upgrade_preservation_seed($fixture);
	$wpdb->query('ALTER TABLE ' . GIGPRESS_VENUES . " ADD venue_timezone VARCHAR(12) NOT NULL DEFAULT 'unexpected'");
	$bad = $boot();
	$checks['incompatible_definition_blocks_marker'] = $bad['status'] === 'blocked'
		&& (get_option('gigpress_settings')['db_version'] ?? '') === '1.6'
		&& $wpdb->get_var('SELECT venue_timezone FROM ' . GIGPRESS_VENUES . ' LIMIT 1') === 'unexpected';

	// Resume a journal written by 2.8.0 after its schema step.
	upgrade_preservation_seed(gigpress_upgrade_preservation_fixture('1.5'));
	$upgradeFailurePoint = 'after_upgrade_160';
	$pause = $boot();
	$pending = get_option('gigpress_upgrade_state', false);
	$pending['target'] = '1.6';
	update_option('gigpress_upgrade_state', $pending);
	$upgradeFailurePoint = null;
	$resume = $boot();
	$checks['resume_previous_target'] = $pause['status'] === 'blocked' && $resume['status'] === 'ready'
		&& get_option('gigpress_settings')['db_version'] === '1.11' && !get_option('gigpress_upgrade_state', false);

	upgrade_preservation_seed($fixture);
	$badJournal = array('source' => '1.6', 'target' => '9.0', 'completed' => array());
	update_option('gigpress_upgrade_state', $badJournal);
	$checks['unknown_target_preserved'] = $boot()['status'] === 'blocked' && get_option('gigpress_upgrade_state') === $badJournal;
	delete_option('gigpress_upgrade_state');
	$checks['recovered'] = $boot()['status'] === 'ready';

	// Reconstruct 2.9.0 with a named clock and an earlier deleted record, then
	// interrupt after each new DDL step. A retry must never rewrite visibility.
	foreach (array('after_publication_add', 'after_publication_default', 'after_schema', 'after_final_marker') as $point) {
		$seeded = upgrade_preservation_seed($fixture) && gigpress_db_timezone_columns(true);
		$wpdb->update(GIGPRESS_SHOWS, array('show_timezone' => 'Europe/Vienna', 'show_status' => 'soldout'), array('show_id' => 161));
		$wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'deleted'), array('show_id' => 163));
		$settings = get_option('gigpress_settings');
		$settings['db_version'] = '1.7';
		update_option('gigpress_settings', $settings);
		if ($point === 'after_publication_add') $checks['publication_17_contention'] = $contended();
		$source = gigpress_upgrade_preservation_snapshot();
		$upgradeFailurePoint = $point;
		$pause = $boot();
		$upgradeFailurePoint = null;
		$retry = $boot();
		$repaired = gigpress_upgrade_preservation_snapshot();
		$expected = $source['shows'];
		foreach ($expected as &$show) $show += array('show_publication' => 'published', 'show_announcement' => '', 'show_announce_at' => '0', 'show_sale_window' => '', 'show_presale_url' => '');
		unset($show);
		$checks['publication_17_' . $point] = $seeded && $pause['status'] === 'blocked' && $retry['status'] === 'ready'
			&& ($repaired['settings']['db_version'] ?? '') === '1.11' && $repaired['shows'] === $expected
			&& $source['linked_posts'] === $repaired['linked_posts'] && $boot()['code'] === 'current'
			&& $repaired === gigpress_upgrade_preservation_snapshot() && !get_option('gigpress_upgrade_state', false);
	}
	$wpdb->insert(GIGPRESS_SHOWS, array('show_artist_id' => 61, 'show_venue_id' => 91, 'show_time' => '20:00:00',
		'show_date' => '2032-01-01', 'show_expire' => '2032-01-01'));
	$newId = (int) $wpdb->insert_id;
	$checks['publication_private_default'] = $newId > 0 && $boot()['code'] === 'current'
		&& $wpdb->get_var($wpdb->prepare('SELECT show_publication FROM ' . GIGPRESS_SHOWS . ' WHERE show_id=%d', $newId)) === 'draft';
	$wpdb->query('ALTER TABLE ' . GIGPRESS_SHOWS . " ALTER COLUMN show_publication SET DEFAULT 'published'");
	$checks['publication_unsafe_default_blocked'] = $boot()['status'] === 'blocked';
	$wpdb->query('ALTER TABLE ' . GIGPRESS_SHOWS . " ALTER COLUMN show_publication SET DEFAULT 'draft'");
	$checks['publication_after_recovery'] = $boot()['status'] === 'ready'
		&& $wpdb->get_var($wpdb->prepare('SELECT show_publication FROM ' . GIGPRESS_SHOWS . ' WHERE show_id=%d', $newId)) === 'draft';

	// Interrupt the additive 2.10.0 upgrade with both private and public shows.
	foreach (array('after_show_sale_window', 'after_show_presale_url', 'after_schema', 'after_final_marker') as $point) {
		$wpdb->query('ALTER TABLE ' . GIGPRESS_SHOWS . ' DROP COLUMN show_sale_window, DROP COLUMN show_presale_url');
		$settings = get_option('gigpress_settings');
		$settings['db_version'] = '1.9';
		update_option('gigpress_settings', $settings);
		$source = gigpress_upgrade_preservation_snapshot();
		$upgradeFailurePoint = $point;
		$pause = $boot();
		$upgradeFailurePoint = null;
		$retry = $boot();
		$repaired = gigpress_upgrade_preservation_snapshot();
		foreach ($source['shows'] as &$show) $show += array('show_sale_window' => '', 'show_presale_url' => '');
		unset($show);
		$checks['sale_19_' . $point] = $pause['status'] === 'blocked' && $retry['status'] === 'ready'
			&& $repaired['shows'] === $source['shows'] && $repaired['settings'] === array_replace($settings, array('db_version' => '1.11'))
			&& !get_option('gigpress_upgrade_state', false) && $boot()['code'] === 'current';
	}

	// Recreate an intermediate 1.8 database with both drafts and published shows.
	foreach (array('after_show_announcement', 'after_show_announce_at', 'after_final_marker') as $point) {
		$wpdb->query('ALTER TABLE ' . GIGPRESS_SHOWS . ' DROP COLUMN show_announcement, DROP COLUMN show_announce_at, DROP COLUMN show_sale_window, DROP COLUMN show_presale_url');
		$settings = get_option('gigpress_settings');
		$settings['db_version'] = '1.8';
		update_option('gigpress_settings', $settings);
		$source = gigpress_upgrade_preservation_snapshot();
		$upgradeFailurePoint = $point;
		$pause = $boot();
		$upgradeFailurePoint = null;
		$retry = $boot();
		$repaired = gigpress_upgrade_preservation_snapshot();
		foreach ($source['shows'] as &$show) $show += array('show_announcement' => '', 'show_announce_at' => '0', 'show_sale_window' => '', 'show_presale_url' => '');
		unset($show);
		$checks['announcements_18_' . $point] = $pause['status'] === 'blocked' && $retry['status'] === 'ready'
			&& $source['shows'] === $repaired['shows'] && $source['linked_posts'] === $repaired['linked_posts']
			&& $repaired['settings'] === array_replace($settings, array('db_version' => '1.11'))
			&& $boot()['code'] === 'current' && $repaired === gigpress_upgrade_preservation_snapshot()
			&& !get_option('gigpress_upgrade_state', false);
	}
	$wpdb->query('ALTER TABLE ' . GIGPRESS_SHOWS . ' ALTER COLUMN show_announce_at SET DEFAULT 1');
	$checks['announcement_unsafe_default_blocked'] = $boot()['status'] === 'blocked';

	// The first installation also has to survive a failure between DDL and saving settings.
	foreach (gigpress_owned_tables() as $table) $wpdb->query("DROP TABLE `$table`");
	delete_option('gigpress_settings');
	$upgradeFailurePoint = 'after_schema';
	$freshPause = $boot();
	$freshJournal = get_option('gigpress_upgrade_state', false);
	$upgradeFailurePoint = null;
	$freshRetry = $boot();
	$checks['fresh_resume_before_marker'] = $freshPause['status'] === 'blocked' && ($freshJournal['source'] ?? '') === 'fresh'
		&& $freshRetry['code'] === 'fresh' && $boot()['code'] === 'current' && gigpress_db_timezone_columns()
		&& get_option('gigpress_settings')['db_version'] === '1.11' && !get_option('gigpress_upgrade_state', false);
	$ok = !in_array(false, $checks, true) && !get_option('gigpress_upgrade_state', false);
	return array('status' => $ok ? 'PASS' : 'FAIL', 'checks' => $checks, 'unchanged' => $unchanged, 'repeat' => $after === $repeat, 'journal_absent' => !get_option('gigpress_upgrade_state', false));
}

function gigpress_upgrade_preservation_run_settings_repeat() {
	global $upgrade_preservation_seed;
	$passes = true; $fixtures = array();
	foreach (array('1.0', '1.1', '1.2', '1.3', '1.4', '1.5', '1.6') as $version) {
		$fixture = gigpress_upgrade_preservation_fixture($version);
		$seeded = is_array($fixture) && upgrade_preservation_seed($fixture);
		$source = $seeded ? gigpress_upgrade_preservation_snapshot() : null;
		unset($GLOBALS['gigpress_db_bootstrap_result']);
		$first = gigpress_db_bootstrap();
		$after = gigpress_upgrade_preservation_snapshot();
		unset($GLOBALS['gigpress_db_bootstrap_result']);
		$second = gigpress_db_bootstrap();
		$repeat = gigpress_upgrade_preservation_snapshot();
		list($checks, $matches) = gigpress_upgrade_preservation_manifest_matches($fixture, $after, $source);
		$stable = $after === $repeat;
		$passes = $passes && $seeded && $first['status'] === 'ready' && $second['status'] === 'ready' && $matches && $stable;
		$fixtures[$version] = array('checks' => $checks, 'repeat' => $stable);
	}
	return array('status' => $passes ? 'PASS' : 'FAIL', 'fixtures' => $fixtures);
}
