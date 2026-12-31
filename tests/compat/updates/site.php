<?php
/** Independent database checks, called only in the disposable container. */
if (PHP_SAPI !== 'cli' || !is_readable('/releases/transition.json')) exit(1);
$base = getenv('COMPAT_BROWSER_URL');
if (!preg_match('~\Ahttp://127\.0\.0\.1:[0-9]+\z~', (string) $base)) exit(1);
$host = substr($base, 7);
$_SERVER['HTTP_HOST'] = $host;
$_SERVER['SERVER_NAME'] = '127.0.0.1';
$_SERVER['SERVER_PORT'] = (string) parse_url($base, PHP_URL_PORT);
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REQUEST_METHOD'] = 'GET';
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$admin = get_user_by('login', 'browser-admin');
wp_set_current_user($admin->ID);
$plugin = 'gigpress/gigpress.php';
require_once __DIR__ . '/tickets.php';
function gigpress_check_upgrade_files(): void {
	$manifest = json_decode(file_get_contents('/releases/gigpress-' . GIGPRESS_VERSION . '.manifest.json'), true, 512, JSON_THROW_ON_ERROR);
	$root = WP_PLUGIN_DIR . '/gigpress/';
	$installed = array();
	foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
		$installed[substr($file->getPathname(), strlen($root))] = hash_file('sha256', $file->getPathname());
	}
	ksort($installed);
	ksort($manifest['contents']);
	if ($manifest['version'] !== GIGPRESS_VERSION || $installed !== $manifest['contents']) throw new RuntimeException('Installed files differ from candidate manifest');
}

$task = $argv[1];
if (in_array($task, array('journey-prepare', 'journey-rows', 'journey-verify', 'transfer-rows'), true)) {
	require __DIR__ . '/journey.php';
} elseif ($task === 'network') {
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	// Match wp-admin/network.php before switching the single-site fixture to multisite.
	foreach ($wpdb->tables('ms_global') as $table => $prefixed) $wpdb->$table = $prefixed;
	install_network();
	$network = populate_network(1, $host, $admin->user_email, 'GigPress network', '/', false);
	if (is_wp_error($network)) throw new RuntimeException($network->get_error_message());
	if (!$wpdb->get_var("SELECT blog_id FROM $wpdb->blogs WHERE blog_id = 1")) throw new RuntimeException('Network initialization failed');
	$config = array('MULTISITE'=>true, 'SUBDOMAIN_INSTALL'=>false, 'DOMAIN_CURRENT_SITE'=>$host,
		'PATH_CURRENT_SITE'=>'/', 'SITE_ID_CURRENT_SITE'=>1, 'BLOG_ID_CURRENT_SITE'=>1);
	$php = "<?php\n";
	foreach ($config as $key=>$v) $php .= "define('$key', " . var_export($v, true) . ");\n";
	file_put_contents('/tmp/gigpress-network.php', $php);
} elseif ($task === 'seed-ticket-upgrade') {
	echo wp_json_encode(fixture_upgrade_tickets());
} elseif ($task === 'prepare') {
	if (is_multisite()) {
		grant_super_admin($admin->ID);
		$ok = activate_plugin($plugin, '', true);
		if (is_wp_error($ok) || !is_plugin_active_for_network($plugin)) throw new RuntimeException('Network activation failed');
	}
	// Include a real midnight, a second-accurate performance and the remaining untimed dates.
	update_option('timezone_string', '');
	update_option('gmt_offset', 5.75);
	$seed = get_option('gigpress_browser_fixture');
	foreach (array('00:00:00', '20:00:17') as $index => $time) {
		$values = array('show_time' => $time);
		if (!$index) $values += array('show_tix_url' => 'https://tickets.example.org/legacy', 'show_tix_phone' => '67699199');
		if ($wpdb->update(GIGPRESS_SHOWS, $values, array('show_id' => $seed['ids'][$index])) !== 1) {
			throw new RuntimeException('Cannot seed legacy clocks');
		}
	}
	$fixture = require '/compat/fixtures/csv/import-records.php';
	$legacy = gigpress_csv_create_preview(array($fixture['base']), false);
	if (empty($legacy['token']) || !set_transient('gp_compat_original_review', $legacy['token'], 15 * MINUTE_IN_SECONDS)) {
		throw new RuntimeException('Cannot retain the legacy review in the disposable site');
	}
	update_site_option('auto_update_plugins', is_multisite() ? array('other/other.php', $plugin) : array('other/other.php'));
} elseif (in_array($task, array('begin-pending', 'check-pending', 'finish-pending'), true)) {
	require __DIR__ . '/pending.php';
} elseif ($task === 'legacy-review') {
	require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';
	// Use the original review from the 2.4.5 installation, after both upgrades.
	$token = get_transient('gp_compat_original_review');
	delete_transient('gp_compat_original_review');
	$review = get_user_meta($admin->ID, gigpress_csv_preview_key(), true);
	if (!$token || !$review || isset($review['publication'])) throw new RuntimeException('Missing original CSV review');
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array('gpaction' => 'import-confirm', 'review_token' => $token, '_wpnonce' => wp_create_nonce('gigpress-csv-confirm'),
		'import_publication' => 'published');
	if (empty(gigpress_csv_confirm_preview()['file_error'])) throw new RuntimeException('Old review changed visibility');
	unset($_POST['import_publication']);
	$result = gigpress_csv_confirm_preview();
	$id = (int) ($result['records']['imported'][0]['show_id'] ?? 0);
	if (!$id || ($result['publication'] ?? '') !== 'draft'
		|| $wpdb->get_var($wpdb->prepare('SELECT show_publication FROM ' . GIGPRESS_SHOWS . ' WHERE show_id=%d', $id)) !== 'draft'
		|| empty(gigpress_csv_confirm_preview()['file_error'])) {
		throw new RuntimeException('Legacy import did not produce a single private draft');
	}
	$site_id = get_current_blog_id();
	$preview = gigpress_draft_preview(array(), array($id));
	if (is_wp_error($preview) || !gigpress_draft_preview_allowed($preview) || count($preview['rows']) !== 1) {
		throw new RuntimeException('Private preview not available to the owner');
	}
	$preview['session'] = wp_create_nonce('gigpress-draft-preview-' . ($site_id + 1));
	if (gigpress_draft_preview_allowed($preview)) throw new RuntimeException('Preview credential accepted from another site');
	echo wp_json_encode(array('id' => $id));
} elseif (in_array($task, array('save-preferences', 'reuse-preferences'), true)) {
	require __DIR__ . '/preferences.php';
} elseif ($task === 'identities') {
	$fixture = get_option('gigpress_browser_fixture');
	$events = array();
	foreach ($fixture['ids'] as $id) {
		$show = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', $id));
		$dates = gigpress_event_dates($show);
		$event = gigpress_calendar_decode_state(get_option(gigpress_calendar_state_key($id)));
		$events[] = array_intersect_key($event, array_flip(array('regular_uid', 'all_uid', 'stable_uid', 'sequence', 'modified')))
			+ array('start' => $dates['ical_start'], 'end' => $dates['ical_end']);
	}
	echo wp_json_encode(array('artist' => (int) $fixture['artist'], 'events' => $events));
} elseif ($task === 'cold') {
	delete_site_transient('update_plugins');
	delete_site_transient('gigpress_release_v1');
} elseif ($task === 'deactivate') {
	deactivate_plugins($plugin, true);
} elseif (in_array($task, array('bad-zip','ok','offline','core-offline'), true)) {
	file_put_contents('/tmp/release-mode', $task);
} elseif ($task === 'snapshot') {
	if (!defined('GIGPRESS_VERSION')) throw new RuntimeException('GigPress inactive');
	$transition = json_decode(file_get_contents('/releases/transition.json'), true, 512, JSON_THROW_ON_ERROR);
	if (GIGPRESS_VERSION !== $transition['legacy']) {
		if (!in_array(GIGPRESS_VERSION, array($transition['previous'], $transition['target']), true)) {
			throw new RuntimeException('Unexpected installed version');
		}
		gigpress_check_upgrade_files();
	}
	$state = array('network'=>is_plugin_active_for_network($plugin), 'active'=>is_plugin_active($plugin),
		'auto'=>get_site_option('auto_update_plugins'), 'settings'=>get_option('gigpress_settings'));
	foreach (array(GIGPRESS_SHOWS,GIGPRESS_VENUES,GIGPRESS_ARTISTS,GIGPRESS_TOURS) as $table) {
		$state[$table] = $wpdb->get_results("SELECT * FROM $table ORDER BY 1", ARRAY_A);
		if (!$state[$table]) throw new RuntimeException('Missing records');
	}
	// Compare every original value. Accept exactly the verified schema additions and marker transition.
	$zoned = GIGPRESS_VERSION === $transition['target'] || version_compare(GIGPRESS_VERSION, '2.9.0', '>=');
	$publication = GIGPRESS_VERSION === $transition['target'] || version_compare(GIGPRESS_VERSION, '2.10.0', '>=');
	$sale = GIGPRESS_VERSION === $transition['target'];
	$expected = $sale ? '1.11' : ($publication ? '1.9' : ($zoned ? '1.7' : '1.6'));
	$protected = fixture_private_rows();
	foreach ($state[GIGPRESS_SHOWS] as $i => $row) {
		if ($sale ? ($row['show_sale_window'] ?? null) !== '' : array_key_exists('show_sale_window', $row)) {
			throw new RuntimeException('Unexpected sale timing on an existing row');
		}
		if ($sale ? ($row['show_presale_url'] ?? null) !== '' : array_key_exists('show_presale_url', $row)) {
			throw new RuntimeException('Unexpected presale URL on an existing row');
		}
		unset($state[GIGPRESS_SHOWS][$i]['show_sale_window'], $state[GIGPRESS_SHOWS][$i]['show_presale_url']);
		if (in_array((int) $row['show_id'], $protected, true)) {
			unset($state[GIGPRESS_SHOWS][$i]);
			continue;
		}
		foreach (array('show_announcement' => '', 'show_announce_at' => '0') as $column => $initial) {
			if ($publication ? ($row[$column] ?? null) !== $initial : array_key_exists($column, $row)) {
				throw new RuntimeException('Unexpected announcement on an existing row');
			}
			unset($state[GIGPRESS_SHOWS][$i][$column]);
		}
	}
	foreach (array(GIGPRESS_SHOWS => 'show_publication', GIGPRESS_ARTISTS => 'artist_staged',
		GIGPRESS_VENUES => 'venue_staged', GIGPRESS_TOURS => 'tour_staged') as $table => $column) {
		foreach ($state[$table] as $i => $row) {
			if ($publication ? ($row[$column] ?? null) !== ($table === GIGPRESS_SHOWS ? 'published' : '0') : array_key_exists($column, $row)) {
				throw new RuntimeException('Unexpected publication metadata on an existing row');
			}
			unset($state[$table][$i][$column]);
		}
	}
	if (($state['settings']['db_version'] ?? null) !== $expected || GIGPRESS_DB_VERSION !== $expected
		|| get_option('gigpress_upgrade_state', false) !== false || wp_timezone_string() !== '+05:45') {
		throw new RuntimeException('Unexpected timezone upgrade state');
	}
	unset($state['settings']['db_version']);
	foreach (array(GIGPRESS_SHOWS => 'show_timezone', GIGPRESS_VENUES => 'venue_timezone') as $table => $column) {
		foreach ($state[$table] as $i => $row) {
			if ($zoned ? ($row[$column] ?? null) !== '' : array_key_exists($column, $row)) {
				throw new RuntimeException('Unexpected timezone choice on an existing row');
			}
			unset($state[$table][$i][$column]);
			if ($table === GIGPRESS_SHOWS) $state['starts'][] = gigpress_event_dates((object) $row)['ical_start'];
		}
	}
	if ($state['starts'] !== array_merge(array('20320505T181500Z', '20320506T141517Z'), array_fill(0, 24, '20320506'))) {
		throw new RuntimeException('Original midnight, seconds or date-only semantics changed');
	}
	$review = get_user_meta($admin->ID, gigpress_csv_preview_key(), true);
	if (empty($review['accepted']) || $review['expires'] <= time()) throw new RuntimeException('Missing CSV review');
	$state['review'] = $review;
	$state['identities'] = $wpdb->get_results("SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'gigpress_calendar_event_%' ORDER BY option_name", ARRAY_A);
	if (count($state['identities']) !== 26) throw new RuntimeException('Calendar identity count');
	$digest = hash('sha256', serialize($state));
	echo wp_json_encode(array('version'=>GIGPRESS_VERSION, 'active'=>$state['active'], 'network'=>$state['network'],
		'preservation'=>$digest, 'wordpress'=>get_bloginfo('version'), 'php'=>PHP_VERSION));
} elseif ($task === 'inactive') {
	if (is_plugin_active($plugin) || has_filter('update_plugins_github.com', 'GigPress\Updates\offer')) throw new RuntimeException('Inactive updater');
} else {
	throw new RuntimeException('Unknown test action');
}
