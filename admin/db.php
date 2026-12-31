<?php

// DB structure
$charset_collate = '';
if ( ! empty( $wpdb->charset ) )
	$charset_collate = "DEFAULT CHARACTER SET $wpdb->charset";
if ( ! empty( $wpdb->collate ) )
	$charset_collate .= " COLLATE $wpdb->collate";

global $gp_db;
$gp_db = array();

// Note that the following columns are deprectated as of DB version 1.4,
// but cannot be dropped due to the neccessities of the upgrade process:
// show_address, show_locale, show_country, show_venue, show_venue_url, show_venue_phone
	
$gp_db[] = "CREATE TABLE " . GIGPRESS_SHOWS . " (
show_id INTEGER(4) AUTO_INCREMENT,
show_artist_id INTEGER(4) NOT NULL,
show_venue_id INTEGER(4) NOT NULL,
show_tour_id INTEGER(4) DEFAULT 0,
show_date DATE NOT NULL,
show_multi INTEGER(1),
show_time TIME NOT NULL,
show_expire DATE NOT NULL,
show_price VARCHAR(255),
show_tix_url VARCHAR(255),
show_tix_phone VARCHAR(255),
show_ages VARCHAR(255),
show_notes TEXT,
show_related BIGINT(20) DEFAULT 0,
show_status VARCHAR(32) DEFAULT 'active',
show_external_url VARCHAR(255),
show_tour_restore INTEGER(1) DEFAULT 0,
show_address VARCHAR(255),
show_locale VARCHAR(255),
show_country VARCHAR(2),
show_venue VARCHAR(255),
show_venue_url VARCHAR(255),
show_venue_phone VARCHAR(255),
show_timezone VARCHAR(64) NOT NULL DEFAULT '',
show_publication VARCHAR(12) NOT NULL DEFAULT 'draft',
show_announcement CHAR(32) NOT NULL DEFAULT '',
show_announce_at BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
show_sale_window VARCHAR(160) NOT NULL DEFAULT '',
show_presale_url VARCHAR(255) NOT NULL DEFAULT '',
PRIMARY KEY  (show_id)
) $charset_collate";

$gp_db[] = "CREATE TABLE " . GIGPRESS_ARTISTS . " (
artist_id INTEGER(4) AUTO_INCREMENT,
artist_name VARCHAR(255) NOT NULL,
artist_alpha VARCHAR(255) NOT NULL,
artist_url VARCHAR(255),
artist_order INTEGER(4) DEFAULT 0,
artist_staged TINYINT(1) NOT NULL DEFAULT 0,
PRIMARY KEY  (artist_id)
) $charset_collate";

$gp_db[] = "CREATE TABLE " . GIGPRESS_VENUES . " (
venue_id INTEGER(4) AUTO_INCREMENT,
venue_name VARCHAR(255) NOT NULL,
venue_address VARCHAR(255),
venue_city VARCHAR(255) NOT NULL,
venue_state VARCHAR(255),
venue_postal_code VARCHAR(32),
venue_country VARCHAR(2) NOT NULL,	
venue_url VARCHAR(255),
venue_phone VARCHAR(255),
venue_timezone VARCHAR(64) NOT NULL DEFAULT '',
venue_staged TINYINT(1) NOT NULL DEFAULT 0,
PRIMARY KEY  (venue_id)
) $charset_collate";

$gp_db[] = "CREATE TABLE " . GIGPRESS_TOURS . " (
tour_id INTEGER(4) AUTO_INCREMENT,
tour_name VARCHAR(255) NOT NULL,
tour_status VARCHAR(32) DEFAULT 'active',
tour_staged TINYINT(1) NOT NULL DEFAULT 0,
PRIMARY KEY  (tour_id)
) $charset_collate";


// Default settings
global $default_settings;
$default_settings = array(
	'age_restrictions' => 'All Ages | All Ages/Licensed | No Minors',
	'alternate_clock' => 0,
	'artist_label' => 'Artist',		
	'artist_link' => 1,	
	'autocreate_post' => 0,
	'buy_tickets_label' => 'Buy Tickets',		
	'category_exclude' => 0,
	'country_view' => 'long',
	'date_format_long' => 'l, F jS Y',
	'date_format' => 'm/d/y',
	'db_version' => GIGPRESS_DB_VERSION,
	'default_country' => 'US',
	'default_date' => GIGPRESS_NOW,
	'default_time' => '00:00:01',
	'default_title' => '%artist% in %city% on %date%',
	'default_tour' => '',
	'disable_css' => 0,
	'disable_js' => 0,
	'display_subscriptions' => 1,
	'display_country' => 1,
	'external_link_label' => 'More information',
	'load_jquery' => 1,
	'nopast' => 'No shows in the archive yet.',
	'noupcoming' => 'No shows booked at the moment.',
	'output_schema_json' => 'y',
	'related_category' => 1,
	'related_heading' => 'Related show',
	'related_position' => 'after',
	'related' => 'Related post.',
	'related_date' => 'now',
	'relatedlink_city' => 0,
	'relatedlink_date' => 0,
	'relatedlink_notes' => 1,			
	'rss_head' => 1,
	'rss_limit' => 100,
	'rss_list' => 1,
	'rss_title' => 'Upcoming shows',
	'ical_all_title' => '',
	'ical_all_past_limit' => '',
	'shows_page' => '',
	'sidebar_link' => 0,
	'target_blank' => 0,
	'time_format' => 'g:ia',
	'tour_label' => 'Tour',
	'user_level' => 'edit_posts',
	'uninstall_remove_data' => 0,
	'welcome' => 'yes'
);

global $gpo;
$gpo = array();

/* Upgrade coordination deliberately keeps its journal out of gigpress_settings.
 * A version marker is completion evidence, never a record of attempted SQL. */
function gigpress_db_tables_exist() {
	global $wpdb;
	foreach (array(GIGPRESS_SHOWS, GIGPRESS_ARTISTS, GIGPRESS_VENUES, GIGPRESS_TOURS) as $table) {
		if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) !== $table) {
			return false;
		}
	}
	return true;
}

/** Only add absent fields. Never convert or overwrite an unexpected column. */
function gigpress_db_timezone_columns(bool $install = false): bool {
	global $wpdb;
	foreach (array(GIGPRESS_SHOWS => 'show_timezone', GIGPRESS_VENUES => 'venue_timezone') as $table => $name) {
		$sql = $wpdb->prepare("SHOW COLUMNS FROM `$table` WHERE Field = %s", $name);
		$column = $wpdb->get_row($sql, ARRAY_A);
		if ($wpdb->last_error) return false;
		if (!$column && $install) {
			if ($wpdb->query("ALTER TABLE `$table` ADD COLUMN `$name` VARCHAR(64) NOT NULL DEFAULT ''") === false) return false;
			$column = $wpdb->get_row($sql, ARRAY_A);
		}
		if (!$column || $column['Field'] !== $name || strtolower($column['Type']) !== 'varchar(64)'
			|| $column['Null'] !== 'NO' || $column['Default'] !== '' || $column['Extra'] !== '') return false;
		if ($install && $name === 'show_timezone' && gigpress_db_upgrade_should_fail('after_show_timezone')) return false;
	}
	return true;
}

/** Existing rows acquire 'published' only when adding the column. Changing its default
 * is metadata-only and can be retried without rewriting a single saved visibility.
 * Staged reference records first become discoverable through a public booking.
 */
function gigpress_db_publication_columns(bool $install = false): bool {
	global $wpdb;
	foreach (array(GIGPRESS_SHOWS => 'show_publication', GIGPRESS_ARTISTS => 'artist_staged',
		GIGPRESS_VENUES => 'venue_staged', GIGPRESS_TOURS => 'tour_staged') as $table => $name) {
		$shows = $table === GIGPRESS_SHOWS;
		$sql = $wpdb->prepare("SHOW COLUMNS FROM `$table` WHERE Field = %s", $name);
		$column = $wpdb->get_row($sql, ARRAY_A);
		if ($wpdb->last_error) return false;
		if (!$column && $install) {
			$definition = $shows ? "VARCHAR(12) NOT NULL DEFAULT 'published'" : 'TINYINT(1) NOT NULL DEFAULT 0';
			if ($wpdb->query("ALTER TABLE `$table` ADD COLUMN `$name` $definition") === false) return false;
			if ($shows && gigpress_db_upgrade_should_fail('after_publication_add')) return false;
			$column = $wpdb->get_row($sql, ARRAY_A);
		}
		if (!$column || $column['Field'] !== $name || $column['Null'] !== 'NO' || $column['Extra'] !== '') return false;
		$type = strtolower($column['Type']);
		if (!$shows) {
			if (!in_array($type, array('tinyint(1)', 'tinyint'), true) || $column['Default'] !== '0') return false;
			continue;
		}
		if ($type !== 'varchar(12)') return false;
		if ($install && $column['Default'] === 'published') {
			if ($wpdb->query("ALTER TABLE `$table` ALTER COLUMN `$name` SET DEFAULT 'draft'") === false) return false;
			if (gigpress_db_upgrade_should_fail('after_publication_default')) return false;
			$column = $wpdb->get_row($sql, ARRAY_A);
		}
		if (($column['Default'] ?? null) !== 'draft') return false;
	}
	return true;
}

/** The group revision and UTC second are committed together, never backfilled from a performance. */
function gigpress_db_announcement_columns(bool $install = false): bool {
	global $wpdb;
	$table = GIGPRESS_SHOWS;
	foreach (array('show_announcement' => '', 'show_announce_at' => '0') as $name => $initial) {
		$sql = $wpdb->prepare("SHOW COLUMNS FROM `$table` WHERE Field = %s", $name);
		$column = $wpdb->get_row($sql, ARRAY_A);
		if ($wpdb->last_error) return false;
		if (!$column && $install) {
			$definition = $name === 'show_announcement' ? "CHAR(32) NOT NULL DEFAULT ''" : 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0';
			if ($wpdb->query("ALTER TABLE `$table` ADD COLUMN `$name` $definition") === false) return false;
			$column = $wpdb->get_row($sql, ARRAY_A);
		}
		$types = $name === 'show_announcement' ? array('char(32)') : array('bigint(20) unsigned', 'bigint unsigned');
		if (!$column || $column['Field'] !== $name || !in_array(strtolower($column['Type']), $types, true)
			|| $column['Null'] !== 'NO' || $column['Default'] !== $initial || $column['Extra'] !== '') return false;
		if ($install && gigpress_db_upgrade_should_fail('after_' . $name)) return false;
	}
	return true;
}

// The empty value keeps every pre-existing date on the original ticket rules.
function gigpress_db_sale_column(bool $install = false): bool {
	global $wpdb;
	foreach (array('show_sale_window' => 160, 'show_presale_url' => 255) as $name => $size) {
		$sql = "SHOW COLUMNS FROM " . GIGPRESS_SHOWS . " WHERE Field = '$name'";
		$column = $wpdb->get_row($sql, ARRAY_A);
		if ($wpdb->last_error) return false;
		if (!$column && $install) {
			if ($wpdb->query("ALTER TABLE " . GIGPRESS_SHOWS . " ADD COLUMN $name VARCHAR($size) NOT NULL DEFAULT ''") === false
				|| gigpress_db_upgrade_should_fail('after_' . $name)) return false;
			$column = $wpdb->get_row($sql, ARRAY_A);
		}
		if (!$column || strtolower($column['Type']) !== "varchar($size)" || $column['Null'] !== 'NO'
			|| $column['Default'] !== '' || $column['Extra'] !== '') return false;
	}
	return true;
}

function gigpress_db_schema_ready(): bool {
	return gigpress_db_timezone_columns() && gigpress_db_publication_columns() && gigpress_db_announcement_columns() && gigpress_db_sale_column();
}

function gigpress_db_merge_settings($settings) {
	global $default_settings;
	foreach ($default_settings as $key => $value) {
		if (!array_key_exists($key, $settings)) {
			$settings[$key] = $value;
		}
	}
	return $settings;
}

function gigpress_db_upgrade_should_fail($point) {
	return (bool) apply_filters('gigpress_upgrade_failure_point', false, $point);
}

function gigpress_db_snapshot_ids() {
	global $wpdb;
	$ids = array();
	foreach (array('shows' => GIGPRESS_SHOWS, 'artists' => GIGPRESS_ARTISTS, 'venues' => GIGPRESS_VENUES, 'tours' => GIGPRESS_TOURS) as $kind => $table) {
		$id = substr($kind, 0, -1) . '_id';
		$ids[$kind] = array_map('intval', (array) $wpdb->get_col("SELECT {$id} FROM {$table} ORDER BY {$id}"));
	}
	return $ids;
}

function gigpress_db_block($code) {
	global $gpo, $gigpress_db_bootstrap_result;
	$gigpress_db_bootstrap_result = array('status' => 'blocked', 'code' => $code);
	$gpo = is_array($gpo) ? $gpo : array();
	return $gigpress_db_bootstrap_result;
}

function gigpress_db_upgrade_160_verified() {
	global $wpdb, $gpo;
	if (gigpress_db_upgrade_should_fail('before_upgrade_160')) return false;
	foreach ((array) $wpdb->get_results('SELECT artist_id, artist_name FROM ' . GIGPRESS_ARTISTS) as $artist) {
		if (gigpress_db_upgrade_should_fail('before_artist_alpha')) return false;
		$alpha = preg_replace('/^the\s+/ui', '', strtolower($artist->artist_name));
		$result = $wpdb->update(GIGPRESS_ARTISTS, array('artist_alpha' => $alpha), array('artist_id' => $artist->artist_id), array('%s'), array('%d'));
		if ($result === false || $wpdb->get_var($wpdb->prepare('SELECT artist_alpha FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_id = %d', $artist->artist_id)) !== $alpha) return false;
	}
	foreach ((array) $wpdb->get_results('SELECT venue_id, venue_city, venue_state FROM ' . GIGPRESS_VENUES) as $venue) {
		if (preg_match('/,[ ]?([A-Z]{2})$/u', $venue->venue_city, $matches) !== 1) continue;
		if (gigpress_db_upgrade_should_fail('before_venue_state')) return false;
		$values = array('venue_state' => $matches[1], 'venue_city' => preg_replace('/,[ ]?[A-Z]{2}$/u', '', $venue->venue_city));
		$result = $wpdb->update(GIGPRESS_VENUES, $values, array('venue_id' => $venue->venue_id), array('%s', '%s'), array('%d'));
		$actual = $wpdb->get_row($wpdb->prepare('SELECT venue_state, venue_city FROM ' . GIGPRESS_VENUES . ' WHERE venue_id = %d', $venue->venue_id), ARRAY_A);
		if ($result === false || !$actual || $actual['venue_state'] !== $values['venue_state'] || $actual['venue_city'] !== $values['venue_city']) return false;
	}
	if (!array_key_exists('artist_link', $gpo)) $gpo['artist_link'] = 1;
	if (!array_key_exists('external_link_label', $gpo)) $gpo['external_link_label'] = 'More information';
	if (gigpress_db_upgrade_should_fail('after_upgrade_160')) return false;
	return true;
}

function gigpress_db_store_journal(&$journal) {
	update_option('gigpress_upgrade_state', $journal);
	$stored = get_option('gigpress_upgrade_state', false);
	return is_array($stored) && $stored === $journal;
}

function gigpress_db_upgrade_110_verified() {
	global $wpdb;
	if (gigpress_db_upgrade_should_fail('before_upgrade_110')) return false;
	foreach ((array) $wpdb->get_results('SELECT show_id, show_date, show_expire FROM ' . GIGPRESS_SHOWS . ' WHERE show_multi IS NULL') as $show) {
		if (gigpress_db_upgrade_should_fail('before_show_expire')) return false;
		$result = $wpdb->update(GIGPRESS_SHOWS, array('show_expire' => $show->show_date), array('show_id' => $show->show_id), array('%s'), array('%d'));
		$actual = $wpdb->get_var($wpdb->prepare('SELECT show_expire FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', $show->show_id));
		if ($result === false || $actual !== $show->show_date) return false;
	}
	if (gigpress_db_upgrade_should_fail('before_show_time')) return false;
	$result = $wpdb->update(GIGPRESS_SHOWS, array('show_time' => '00:00:01'), array('show_time' => ''), array('%s'), array('%s'));
	if ($result === false || (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . GIGPRESS_SHOWS . " WHERE show_time = ''") !== 0) return false;
	return !gigpress_db_upgrade_should_fail('after_upgrade_110');
}

function gigpress_db_upgrade_120_verified() {
	global $wpdb;
	if (gigpress_db_upgrade_should_fail('before_upgrade_120')) return false;
	$showResult = $wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'active'), array('show_status' => ''), array('%s'), array('%s'));
	$tourResult = $wpdb->update(GIGPRESS_TOURS, array('tour_status' => 'active'), array('tour_status' => ''), array('%s'), array('%s'));
	if ($showResult === false || $tourResult === false) return false;
	if ((int) $wpdb->get_var('SELECT COUNT(*) FROM ' . GIGPRESS_SHOWS . " WHERE show_status = ''") !== 0) return false;
	if ((int) $wpdb->get_var('SELECT COUNT(*) FROM ' . GIGPRESS_TOURS . " WHERE tour_status = ''") !== 0) return false;
	return !gigpress_db_upgrade_should_fail('after_upgrade_120');
}

function gigpress_db_upgrade_130_verified() {
	global $gpo;
	if (gigpress_db_upgrade_should_fail('before_upgrade_130')) return false;
	if (!array_key_exists('date_format_long', $gpo) && array_key_exists('date_format', $gpo)) $gpo['date_format_long'] = $gpo['date_format'];
	return array_key_exists('date_format_long', $gpo) && !gigpress_db_upgrade_should_fail('after_upgrade_130');
}

function gigpress_db_upgrade_140_verified(&$journal) {
	global $wpdb, $gpo;
	if (gigpress_db_upgrade_should_fail('before_upgrade_140')) return false;
	$artistJournal = $journal['upgrade_140']['artist'] ?? null;
	if ($artistJournal !== null && (!is_array($artistJournal) || !isset($artistJournal['name'], $artistJournal['id']) || !is_string($artistJournal['name']))) return false;
	if ($artistJournal === null) {
		$artistJournal = array(
			'name' => array_key_exists('band', $gpo) && $gpo['band'] !== '' ? strip_tags($gpo['band']) : get_bloginfo('name'),
			'id' => 0,
		);
		$journal['upgrade_140']['artist'] = $artistJournal;
		if (!gigpress_db_store_journal($journal)) return false;
	}
	$artistName = $artistJournal['name'];
	$artistId = (int) $artistJournal['id'];
	if ($artistId > 0) {
		$storedArtist = $wpdb->get_row($wpdb->prepare('SELECT artist_id, artist_name FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_id = %d', $artistId), ARRAY_A);
		if (!$storedArtist || (int) $storedArtist['artist_id'] !== $artistId || $storedArtist['artist_name'] !== $artistName) return false;
	} else {
		$artistIds = array_map('intval', (array) $wpdb->get_col($wpdb->prepare('SELECT artist_id FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_name = %s', $artistName)));
		if (count($artistIds) > 1) return false;
		if ($artistIds) {
			$artistId = $artistIds[0];
		} else {
		if (gigpress_db_upgrade_should_fail('before_artist_insert')) return false;
		$alpha = preg_replace('/^the\s+/ui', '', strtolower($artistName));
		if ($wpdb->insert(GIGPRESS_ARTISTS, array('artist_name' => $artistName, 'artist_alpha' => $alpha, 'artist_order' => 0), array('%s', '%s', '%d')) === false) return false;
		$artistId = (int) $wpdb->insert_id;
		if ((int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_id = %d AND artist_name = %s', $artistId, $artistName)) !== 1) return false;
		$journal['created_ids']['artists'][$artistName] = $artistId;
		}
		$journal['upgrade_140']['artist']['id'] = $artistId;
		if (!gigpress_db_store_journal($journal) || gigpress_db_upgrade_should_fail('after_artist_insert')) return false;
	}
	$gpo['default_artist'] = $artistId;
	if (gigpress_db_upgrade_should_fail('before_artist_relationship')) return false;
	$result = $wpdb->update(GIGPRESS_SHOWS, array('show_artist_id' => $artistId), array('show_artist_id' => 0), array('%d'), array('%d'));
	if ($result === false || (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . GIGPRESS_SHOWS . ' WHERE show_artist_id = 0') !== 0) return false;
	if (gigpress_db_upgrade_should_fail('after_artist_relationship')) return false;
	$shows = (array) $wpdb->get_results('SELECT show_id, show_venue, show_address, show_locale, show_country, show_venue_phone, show_venue_url FROM ' . GIGPRESS_SHOWS . " WHERE show_venue != '' ORDER BY show_id", ARRAY_A);
	foreach ($shows as $show) {
		$venue = array('venue_name' => $show['show_venue'], 'venue_address' => $show['show_address'], 'venue_city' => $show['show_locale'], 'venue_country' => $show['show_country'], 'venue_phone' => $show['show_venue_phone'], 'venue_url' => $show['show_venue_url']);
		$venueIds = array_map('intval', (array) $wpdb->get_col($wpdb->prepare('SELECT venue_id FROM ' . GIGPRESS_VENUES . ' WHERE venue_name = %s AND venue_address = %s AND venue_city = %s AND venue_country = %s AND venue_phone = %s AND venue_url = %s', $venue['venue_name'], $venue['venue_address'], $venue['venue_city'], $venue['venue_country'], $venue['venue_phone'], $venue['venue_url'])));
		if (count($venueIds) > 1) return false;
		if (!$venueIds) {
			if (gigpress_db_upgrade_should_fail('before_venue_insert')) return false;
			if ($wpdb->insert(GIGPRESS_VENUES, $venue, array('%s', '%s', '%s', '%s', '%s', '%s')) === false) return false;
			$venueIds = array((int) $wpdb->insert_id);
			if ((int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . GIGPRESS_VENUES . ' WHERE venue_id = %d', $venueIds[0])) !== 1) return false;
			$journal['created_ids']['venues'][md5(serialize($venue))] = $venueIds[0];
			if (!gigpress_db_store_journal($journal) || gigpress_db_upgrade_should_fail('after_venue_insert')) return false;
		}
		if (gigpress_db_upgrade_should_fail('before_venue_relationship')) return false;
		$result = $wpdb->update(GIGPRESS_SHOWS, array('show_venue_id' => $venueIds[0]), array('show_id' => $show['show_id']), array('%d'), array('%d'));
		$actual = (int) $wpdb->get_var($wpdb->prepare('SELECT show_venue_id FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', $show['show_id']));
		if ($result === false || $actual !== $venueIds[0] || gigpress_db_upgrade_should_fail('after_venue_relationship')) return false;
	}
	foreach (array('age_restrictions' => 'All Ages | All Ages/Licensed | No Minors', 'artist_label' => 'Artist', 'country_view' => 'short', 'default_title' => '%artist% at %venue% on %date%', 'display_subscriptions' => 1, 'load_jquery' => 1, 'related_date' => 'now', 'widget_feeds' => 1, 'widget_group_by_artist' => 0) as $key => $value) {
		if (!array_key_exists($key, $gpo)) $gpo[$key] = $value;
	}
	return !gigpress_db_upgrade_should_fail('after_upgrade_140');
}

/** A lost response after saving settings may leave a finished journal on disk. */
function gigpress_db_journal_finished($journal, string $version, array $paths): bool {
	if (!is_array($journal) || ($journal['target'] ?? null) !== $version) return false;
	$source = $journal['source'] ?? null;
	if ($source === 'fresh') {
		return $journal === array('source' => 'fresh', 'target' => $version, 'completed' => array());
	}
	if (!is_string($source) || !isset($paths[$source]) || version_compare($source, $version, '>=')
		|| !is_array($journal['pre_mutation_ids'] ?? null) || !is_array($journal['created_ids'] ?? null)
		|| !is_array($journal['completed'] ?? null)) return false;
	$steps = array_merge(array('schema'), $paths[$source]);
	foreach ($steps as $step) {
		if (($journal['completed'][$step] ?? null) !== true) return false;
	}
	return count($journal['completed']) === count($steps);
}

function gigpress_db_clear_journal(): bool {
	if (gigpress_db_upgrade_should_fail('after_final_marker')) return false;
	delete_option('gigpress_upgrade_state');
	return get_option('gigpress_upgrade_state', false) === false;
}

function gigpress_db_additive_journal(array $journal): bool {
	return count($journal) === 5 && ($journal['pre_mutation_ids'] ?? null) === array()
		&& ($journal['created_ids'] ?? null) === array()
		&& in_array($journal['completed'] ?? null, array(array(), array('schema' => true)), true);
}

function gigpress_db_bootstrap() {
	global $gp_db, $gigpress_db_bootstrap_result;
	if (isset($gigpress_db_bootstrap_result)) return $gigpress_db_bootstrap_result;
	$settings = get_option('gigpress_settings', false);
	$recovery = get_option('gigpress_uninstall_state', false);
	$upgrade = is_array($settings) && isset($settings['db_version']) && $settings['db_version'] !== GIGPRESS_DB_VERSION;
	if ($recovery === false && !$upgrade) return gigpress_db_bootstrap_schema($settings);

	// Serialize upgrades with recovery. Two requests must never both add a missing column.
	if (!gigpress_uninstall_lock()) return gigpress_db_block($recovery === false ? 'upgrade_in_progress' : 'uninstall_in_progress');
	try {
		// The preceding request may have finished between the version check and the lock.
		foreach (array('alloptions', 'notoptions', 'gigpress_settings', 'gigpress_upgrade_state', 'gigpress_uninstall_state') as $key) {
			wp_cache_delete($key, 'options');
		}
		$recovery = get_option('gigpress_uninstall_state', false);
		$settings = get_option('gigpress_settings', false);
		if ($recovery !== false) {
			if (!is_array($recovery) || ($recovery['format'] ?? null) !== 1 || ($recovery['tables'] ?? null) !== gigpress_owned_tables()
				|| !is_array($recovery['settings'] ?? null) || !in_array($recovery['settings']['db_version'] ?? null, array('1.6', '1.7', '1.8', '1.9', '1.10', GIGPRESS_DB_VERSION), true)) return gigpress_db_block('unsafe_uninstall_metadata');
			// Only our verified, explicit cleanup journal permits reconstruction.
			// Shows are dropped first during cleanup, so leftover related records remain safe.
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			if (!gigpress_confirmation_epoch_rotate()) return gigpress_db_block('uninstall_recovery_confirmations');
			if (!gigpress_uninstall_auxiliary_cleanup()) return gigpress_db_block('uninstall_recovery_cleanup');
			dbDelta($gp_db);
			if (!gigpress_db_tables_exist() || !gigpress_db_schema_ready()) return gigpress_db_block('uninstall_recovery_schema');
			$settings = gigpress_db_merge_settings($recovery['settings']);
			$settings['db_version'] = GIGPRESS_DB_VERSION;
			$settings['uninstall_remove_data'] = 0;
			update_option('gigpress_settings', $settings);
			if (get_option('gigpress_settings') !== $settings) return gigpress_db_block('uninstall_recovery_settings');
			delete_option('gigpress_uninstall_state');
			if (get_option('gigpress_uninstall_state', false) !== false) return gigpress_db_block('uninstall_recovery_marker');
		}
		return gigpress_db_bootstrap_schema($settings);
	} finally { gigpress_uninstall_lock(true); }
}

/** Existing version upgrades run under the site lock held by gigpress_db_bootstrap(). */
function gigpress_db_bootstrap_schema($settings) {
	global $wpdb, $gp_db, $default_settings, $gpo, $gigpress_db_bootstrap_result;
	$tablesExist = gigpress_db_tables_exist();
	if ($settings === false) {
		// A paused first install can have tables but no settings yet. Require our original intent.
		$fresh = array('source' => 'fresh', 'target' => GIGPRESS_DB_VERSION, 'completed' => array());
		$pending = get_option('gigpress_upgrade_state', false);
		if ($pending === array('source' => 'fresh', 'target' => '1.7', 'completed' => array())
			|| $pending === array('source' => 'fresh', 'target' => '1.8', 'completed' => array())) {
			if (!gigpress_db_store_journal($fresh)) return gigpress_db_block('journal_unproven');
			$pending = $fresh;
		}
		if ($pending !== $fresh) {
			if ($pending !== false || $tablesExist) return gigpress_db_block('unsafe_metadata');
			foreach (gigpress_owned_tables() as $table) {
				if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) !== null || $wpdb->last_error) return gigpress_db_block('unsafe_metadata');
			}
			if (!gigpress_db_store_journal($fresh)) return gigpress_db_block('journal_unproven');
		}
		require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
		if (gigpress_db_upgrade_should_fail('before_schema')) return gigpress_db_block('schema_unproven');
		dbDelta($gp_db);
		if (!gigpress_db_tables_exist() || !gigpress_db_schema_ready() || gigpress_db_upgrade_should_fail('after_schema')) return gigpress_db_block('schema_unproven');
		add_option('gigpress_settings', $default_settings);
		$gpo = get_option('gigpress_settings', array());
		if ($gpo !== $default_settings) return gigpress_db_block('marker_unproven');
		if (!gigpress_db_clear_journal()) return gigpress_db_block('journal_unproven');
		return $gigpress_db_bootstrap_result = array('status' => 'ready', 'code' => 'fresh');
	}
	if (!$tablesExist) return gigpress_db_block('metadata_without_tables');
	if (!is_array($settings) || !isset($settings['db_version']) || !is_string($settings['db_version'])) return gigpress_db_block('unsafe_metadata');
	$version = $settings['db_version'];
	$paths = array(
		'1.0' => array('upgrade_110', 'upgrade_120', 'upgrade_130', 'upgrade_140', 'upgrade_160'),
		'1.1' => array('upgrade_120', 'upgrade_130', 'upgrade_140', 'upgrade_160'),
		'1.2' => array('upgrade_130', 'upgrade_140', 'upgrade_160'),
		'1.3' => array('upgrade_140', 'upgrade_160'),
		'1.4' => array('upgrade_160'),
		'1.5' => array('upgrade_160'),
		'1.6' => array(),
		'1.7' => array(),
		'1.8' => array(),
		'1.9' => array(),
		'1.10' => array(),
	);
	$journal = get_option('gigpress_upgrade_state', false);
	if ($version === GIGPRESS_DB_VERSION && !gigpress_db_schema_ready()) return gigpress_db_block('schema_unproven');
	if (is_array($journal) && ($journal['target'] ?? null) === $version && in_array($version, array('1.6', '1.7', '1.8', '1.9', '1.10', GIGPRESS_DB_VERSION), true)) {
		// The previous release may also have stopped between the marker and cleanup.
		if (!gigpress_db_journal_finished($journal, $version, $paths)) return gigpress_db_block('unsafe_metadata');
		if (!gigpress_db_clear_journal()) return gigpress_db_block('journal_unproven');
		$journal = false;
	}
	if ($version === GIGPRESS_DB_VERSION) {
		if ($journal !== false) return gigpress_db_block('unsafe_metadata');
		$gpo = gigpress_db_merge_settings($settings);
		if ($gpo !== $settings) update_option('gigpress_settings', $gpo);
		return $gigpress_db_bootstrap_result = array('status' => 'ready', 'code' => 'current');
	}
	if (!isset($paths[$version])) return gigpress_db_block('unsafe_metadata');
	if ($journal === false) {
		// Additive upgrades require no large ID snapshot or replacement settings.
		$journal = array('source' => $version, 'target' => GIGPRESS_DB_VERSION, 'completed' => array(),
			'pre_mutation_ids' => !$paths[$version] ? array() : gigpress_db_snapshot_ids(), 'created_ids' => array());
		if (!gigpress_db_store_journal($journal)) return gigpress_db_block('journal_unproven');
	} elseif (!is_array($journal) || ($journal['source'] ?? null) !== $version || !is_array($journal['completed'] ?? null)) {
		return gigpress_db_block('unsafe_metadata');
	} elseif (in_array($journal['target'] ?? null, array('1.6', '1.7', '1.8', '1.9', '1.10'), true)
		&& version_compare($version, $journal['target'], '<')) {
		if (!$paths[$version] && !gigpress_db_additive_journal($journal)) {
			return gigpress_db_block('unsafe_metadata');
		}
		// Continue the old conversion at its last successful step, verifying the new schema first.
		$journal['target'] = GIGPRESS_DB_VERSION;
		unset($journal['completed']['schema']);
		if (!gigpress_db_store_journal($journal)) return gigpress_db_block('journal_unproven');
	} elseif (($journal['target'] ?? null) !== GIGPRESS_DB_VERSION) {
		return gigpress_db_block('unsafe_metadata');
	}
	// A paused additive migration cannot replace settings or convert records.
	if (!$paths[$version] && !gigpress_db_additive_journal($journal)) {
		return gigpress_db_block('unsafe_metadata');
	}
	if (empty($journal['completed']['schema'])) {
		if (gigpress_db_upgrade_should_fail('before_schema') || !gigpress_db_timezone_columns(true) || !gigpress_db_publication_columns(true)
			|| !gigpress_db_announcement_columns(true) || !gigpress_db_sale_column(true)) return gigpress_db_block('schema_unproven');
		if ($paths[$version]) {
			require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
			dbDelta($gp_db);
		}
		if (!gigpress_db_tables_exist() || !gigpress_db_schema_ready() || gigpress_db_upgrade_should_fail('after_schema')) return gigpress_db_block('schema_unproven');
		$journal['completed']['schema'] = true;
		if (!gigpress_db_store_journal($journal)) return gigpress_db_block('journal_unproven');
	} elseif (!gigpress_db_schema_ready()) {
		return gigpress_db_block('schema_unproven');
	}
	$gpo = is_array($journal['settings'] ?? null) ? $journal['settings'] : $settings;
	foreach ($paths[$version] as $step) {
		if (!empty($journal['completed'][$step])) continue;
		$verified = $step === 'upgrade_110' ? gigpress_db_upgrade_110_verified() : ($step === 'upgrade_120' ? gigpress_db_upgrade_120_verified() : ($step === 'upgrade_130' ? gigpress_db_upgrade_130_verified() : ($step === 'upgrade_140' ? gigpress_db_upgrade_140_verified($journal) : gigpress_db_upgrade_160_verified())));
		if (!$verified) return gigpress_db_block('data_unproven');
		$journal['completed'][$step] = true;
		$journal['settings'] = $gpo;
		if (!gigpress_db_store_journal($journal)) return gigpress_db_block('journal_unproven');
	}
	$gpo = gigpress_db_merge_settings($gpo);
	if (gigpress_db_upgrade_should_fail('before_final_marker')) return gigpress_db_block('marker_unproven');
	$gpo['db_version'] = GIGPRESS_DB_VERSION;
	update_option('gigpress_settings', $gpo);
	$stored = get_option('gigpress_settings', array());
	if ($stored !== $gpo) return gigpress_db_block('marker_unproven');
	if (!gigpress_db_clear_journal()) return gigpress_db_block('journal_unproven');
	return $gigpress_db_bootstrap_result = array('status' => 'ready', 'code' => 'upgraded');
}

function gigpress_install() { gigpress_db_bootstrap(); }

function gigpress_db_upgrade_notice() {
	global $gigpress_db_bootstrap_result;
	if (current_user_can('activate_plugins') && is_array($gigpress_db_bootstrap_result) && $gigpress_db_bootstrap_result['status'] === 'blocked') {
		echo '<div class="notice notice-warning"><p>' . esc_html('GigPress data upgrade is paused (' . $gigpress_db_bootstrap_result['code'] . '). Correct the database condition and reload this page to retry safely.') . '</p></div>';
	}
}


function gigpress_db_upgrade_110() {

	global $wpdb;

	// We need to make sure the current show_dates in the DB are cloned to the show_expire fields
	// Get all shows where the show_multi is NULL
	$getshows = $wpdb->get_results("
		SELECT * FROM " . GIGPRESS_SHOWS . " WHERE show_multi IS NULL
	");
	
	// Update each one's show_expire with its show_date
	if($getshows) {
		foreach($getshows as $show) {
			$wpdb->update(GIGPRESS_SHOWS, array('show_expire' => $show->show_date), array('show_id' => $show->show_id), array('%s'), array('%d'));	
		}
	};
	
	// Now set show_time to NA
	$settime = $wpdb->update(GIGPRESS_SHOWS, array('show_time' => '00:00:01'), array('show_time' => 
''));

}


function gigpress_db_upgrade_120() {

	global $wpdb;

	// Set status for all shows and tours
	$wpdb->update(GIGPRESS_SHOWS, array('show_status' => 'active'), array('show_status' => ''));	
	$wpdb->update(GIGPRESS_TOURS, array('tour_status' => 'active'), array('tour_status' => ''));	
	
}


function gigpress_db_upgrade_130() {
	
	global $gpo;
	$gpo['date_format_long'] = $gpo['date_format'];

}


function gigpress_db_upgrade_140() {

	global $wpdb, $gpo;

	// Add the first artist
	$artist_name = (!empty($gpo['band'])) ? strip_tags($gpo['band']) : get_bloginfo('name');
	$artist = array('artist_name' => $artist_name);
	$wpdb->insert(GIGPRESS_ARTISTS, $artist);
	
	$gpo['default_artist'] = $wpdb->insert_id;
	
	$wpdb->update(GIGPRESS_SHOWS, array('show_artist_id' => $wpdb->insert_id), array('show_artist_id' => 0));
		
	// Find all venues
	$venues = $wpdb->get_results("SELECT DISTINCT show_venue as venue_name, show_address as venue_address, show_locale as venue_city, show_country as venue_country, show_venue_phone as venue_phone, show_venue_url as venue_url FROM " . GIGPRESS_SHOWS . "", ARRAY_A);
	
	// Insert them into the database
	foreach($venues as $venue) {
		$wpdb->insert(GIGPRESS_VENUES, $venue);
		// Now re-associate the shows with their venues
		$where = array(
			"show_venue" => $venue['venue_name'],
			"show_locale" => $venue['venue_city'],
			"show_country" => $venue['venue_country']
		);
		$values = array("show_venue_id" => $wpdb->insert_id);
		$wpdb->update(GIGPRESS_SHOWS, $values, $where);	
	}
	
	$gpo['age_restrictions'] = 'All Ages | All Ages/Licensed | No Minors';
	$gpo['artist_label'] = 'Artist';				
	$gpo['country_view'] = 'short';
	$gpo['default_title'] = '%artist% at %venue% on %date%';
	$gpo['display_subscriptions'] = 1;
	$gpo['load_jquery'] = 1;
	$gpo['related_date'] = 'now';
	$gpo['widget_feeds'] = 1;
	$gpo['widget_group_by_artist'] = 0;
	
}

function gigpress_db_upgrade_160() {
	
	global $wpdb, $gpo;
	$gpo['artist_link'] = 1;
	$gpo['external_link_label'] = 'More information';
	
	// Add alpha values for all existing artists
	$artists = $wpdb->get_results(
		"SELECT * FROM " . GIGPRESS_ARTISTS
	);
	if($artists)
	{
		foreach($artists as $artist)
		{
			$alpha = preg_replace("/^the /uix", "", strtolower($artist->artist_name));
			$new_artist = array(
				'artist_alpha' => $alpha
			);
			$where = array('artist_id' => $artist->artist_id);
			$update = $wpdb->update(GIGPRESS_ARTISTS, $new_artist, $where, array('%s'), array('%d'));
		}
	}

	// Try our darndest to extract states from cities and put them in their own column
	$venues = $wpdb->get_results(
		"SELECT * FROM " . GIGPRESS_VENUES
	);
	if($venues)
	{
		foreach($venues as $venue)
		{
			preg_match("/,[ ]?([A-Z]{2})$/u", $venue->venue_city, $matches);
			if(is_array($matches))
			{
				$new_venue['venue_state'] = $matches[1];
				$new_venue['venue_city'] = preg_replace("/,[ ]?[A-Z]{2}$/u", '', $venue->venue_city);
				$where = array('venue_id' => $venue->venue_id);
				$update = $wpdb->update(GIGPRESS_VENUES, $new_venue, $where, array('%s', '%s'), array('%d'));
			}
		}
	}

}

function gigpress_owned_tables() {
	return array(GIGPRESS_SHOWS, GIGPRESS_TOURS, GIGPRESS_VENUES, GIGPRESS_ARTISTS);
}

/** A random tombstone invalidates confirmations even in non-enumerable object caches. */
function gigpress_confirmation_epoch_rotate() {
	$epoch = wp_generate_uuid4();
	update_option('gigpress_confirmation_epoch', $epoch, false);
	return get_option('gigpress_confirmation_epoch', false) === $epoch;
}

function gigpress_trash_intent_key($token) {
	$epoch = get_option('gigpress_confirmation_epoch', '');
	return 'gigpress_trash_' . $token . ($epoch ? '_' . substr(hash('sha256', (string) $epoch), 0, 16) : '');
}

function gigpress_show_undo_key(int $id): string {
	return 'gigpress_show_undo_' . $id;
}

function gigpress_uninstall_lock_name() {
	global $wpdb;
	return 'gigpress-uninstall-' . substr(hash('sha256', $wpdb->dbname . ':' . $wpdb->prefix), 0, 40);
}

/** Serialize upgrades, removal and repair without blocking a web request. */
function gigpress_uninstall_lock($release = false) {
	global $wpdb;
	$previous = $wpdb->suppress_errors(true);
	try {
		$wpdb->last_error = '';
		$sql = $release ? 'SELECT RELEASE_LOCK(%s)' : 'SELECT GET_LOCK(%s, 0)';
		$result = $wpdb->get_var($wpdb->prepare($sql, gigpress_uninstall_lock_name()));
		return $wpdb->last_error === '' && (int) $result === 1;
	} finally { $wpdb->suppress_errors($previous); }
}

/** Remove site-owned preferences, journals and confirmation records on opt-in uninstall. */
function gigpress_uninstall_auxiliary_cleanup() {
	global $wpdb;
	if (!gigpress_csv_purge_previews()) return false;
	// Uninstall recovery can run before the builders have loaded.
	require_once __DIR__ . '/calendar-presets.php';
	require_once __DIR__ . '/listing-presets.php';
	foreach (array(gigpress_calendar_presets_key(), gigpress_listing_presets_key()) as $key) {
		delete_metadata('user', 0, $key, '', true);
		$remaining = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = %s", $key));
		if ((int) $remaining !== 0 || $wpdb->last_error !== '') return false;
	}
	wp_clear_scheduled_hook('gigpress_permanent_expire');
	if (wp_unschedule_hook('gigpress_bulk_expire') === false) return false;
	$names = array('gigpress_upgrade_state', 'gigpress_tour_restore_map', 'gigpress_tour_conversion_journal', 'gigpress_tour_conversion_lock', 'gigpress_calendar_identity_state');
	$wpdb->last_error = '';
	$prefixes = array(
		$wpdb->esc_like('gigpress_show_undo_') . '%', $wpdb->esc_like('gigpress_bulk_edit_') . '%',
		$wpdb->esc_like('gigpress_bulk_dates_') . '%', $wpdb->esc_like('gigpress_bulk_move_') . '%',
		$wpdb->esc_like('gigpress_bulk_publish_') . '%', $wpdb->esc_like('gigpress_bulk_announce_') . '%',
		$wpdb->esc_like('gigpress_announcement_') . '%',
		$wpdb->esc_like('_transient_gigpress_entry_') . '%', $wpdb->esc_like('_transient_timeout_gigpress_entry_') . '%',
		$wpdb->esc_like('_transient_gigpress_show_selection_') . '%', $wpdb->esc_like('_transient_timeout_gigpress_show_selection_') . '%',
		$wpdb->esc_like('_transient_gigpress_trash_') . '%', $wpdb->esc_like('_transient_timeout_gigpress_trash_') . '%',
		$wpdb->esc_like('_transient_gigpress_tour_conversion_intent_') . '%', $wpdb->esc_like('_transient_timeout_gigpress_tour_conversion_intent_') . '%', $wpdb->esc_like('gigpress_trash_claim_') . '%', $wpdb->esc_like('gigpress_calendar_event_') . '%', $wpdb->esc_like('gigpress_permanent_delete_') . '%');
	$temporary = $wpdb->get_col($wpdb->prepare('SELECT option_name FROM ' . $wpdb->options . ' WHERE '
		. implode(' OR ', array_fill(0, count($prefixes), 'option_name LIKE %s')), $prefixes));
	if ($wpdb->last_error !== '' || !is_array($temporary)) return false;
	foreach (array_merge($names, $temporary) as $name) {
		if (strpos($name, '_transient_') === 0 && strpos($name, '_transient_timeout_') !== 0) delete_transient(substr($name, strlen('_transient_')));
		// delete_transient uses the external cache when enabled; old DB rows may coexist.
		delete_option($name);
		$wpdb->last_error = '';
		$remaining = $wpdb->get_var($wpdb->prepare('SELECT option_name FROM ' . $wpdb->options . ' WHERE option_name = %s', $name));
		if ($remaining !== null || $wpdb->last_error !== '') {
			error_log('GigPress cleanup could not remove owned option: ' . $name);
			return false;
		}
	}
	return true;
}

function gigpress_uninstall() {
	global $wpdb;
	$settings = get_option('gigpress_settings', false);
	if (!is_array($settings) || !in_array($settings['uninstall_remove_data'] ?? 0, array(1, '1'), true)) return true;
	if (!gigpress_uninstall_lock()) return false;
	$previous = $wpdb->suppress_errors(true);
	try {
		// Persist recovery metadata BEFORE destructive SQL. Never touch WordPress posts.
		$journal = array('format' => 1, 'tables' => gigpress_owned_tables(), 'settings' => $settings);
		update_option('gigpress_uninstall_state', $journal, false);
		if (get_option('gigpress_uninstall_state', false) !== $journal) return false;
		if (!gigpress_confirmation_epoch_rotate()) return false;
		foreach (gigpress_owned_tables() as $table) {
			$wpdb->last_error = '';
			if ($wpdb->query('DROP TABLE IF EXISTS `' . str_replace('`', '``', $table) . '`') === false || $wpdb->last_error !== '') return false;
			if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) !== null || $wpdb->last_error !== '') return false;
		}
		if (!gigpress_uninstall_auxiliary_cleanup()) return false;
		$deleted = delete_option('gigpress_settings');
		if (!$deleted || get_option('gigpress_settings', false) !== false) return false;
		delete_option('gigpress_uninstall_state');
		return get_option('gigpress_uninstall_state', false) === false;
	} finally {
		$wpdb->suppress_errors($previous);
		gigpress_uninstall_lock(true);
	}
}
