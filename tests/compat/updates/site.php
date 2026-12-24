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
$task = $argv[1];
if ($task === 'network') {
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
} elseif ($task === 'prepare') {
	if (is_multisite()) {
		grant_super_admin($admin->ID);
		$ok = activate_plugin($plugin, '', true);
		if (is_wp_error($ok) || !is_plugin_active_for_network($plugin)) throw new RuntimeException('Network activation failed');
	}
	$fixture = require '/compat/fixtures/csv/import-records.php';
	gigpress_csv_create_preview(array($fixture['base']), false);
	update_site_option('auto_update_plugins', is_multisite() ? array('other/other.php', $plugin) : array('other/other.php'));
} elseif (in_array($task, array('save-preferences', 'reuse-preferences'), true)) {
	require __DIR__ . '/preferences.php';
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
	$state = array('network'=>is_plugin_active_for_network($plugin), 'active'=>is_plugin_active($plugin),
		'auto'=>get_site_option('auto_update_plugins'), 'settings'=>get_option('gigpress_settings'));
	foreach (array(GIGPRESS_SHOWS,GIGPRESS_VENUES,GIGPRESS_ARTISTS,GIGPRESS_TOURS) as $table) {
		$state[$table] = $wpdb->get_results("SELECT * FROM $table ORDER BY 1", ARRAY_A);
		if (!$state[$table]) throw new RuntimeException('Missing records');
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
